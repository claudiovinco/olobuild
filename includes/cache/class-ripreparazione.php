<?php
/**
 * Olobuild_Ripreparazione — ricostruisce in sottofondo le pagine principali dopo lo svuotamento della cache.
 *
 * Ogni modifica svuota la cache a pagina intera, e la prima visita a ogni pagina aspettava che WordPress la
 * rifacesse (sulla home di olotheme.com fra 5 e 9 secondi). Con «Riprepara le pagine» (Impostazioni → Performance,
 * spenta di base) il sito chiede da solo a sé stesso la home e le pagine del menu in alto, per computer e per telefono, e
 * se si vuole nelle altre lingue: il drop-in le salva come per una visita qualsiasi.
 *
 * Il carico è tenuto basso apposta:
 * - parte dopo un minuto senza modifiche (chi salva dieci volte di fila fa partire un solo giro), e mai due giri a
 *   meno di cinque minuti l'uno dall'altro;
 * - una pagina alla volta, e fra una e l'altra aspetta quanto ci ha messo la pagina: se il server è carico rallenta;
 * - lavora a turni di una ventina di secondi con il cron di WordPress, poi passa la mano a un altro turno;
 * - le copie già pronte non si rifanno: rispondono dalla cache.
 *
 * Il giro si ripete quando le copie scadono (la durata della cache), altrimenti dopo qualche ora si tornerebbe daccapo.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Olobuild_Ripreparazione {

    /** Evento del cron di WordPress: un turno di lavoro. */
    const EVENTO = 'olobuild_fpc_ripreparazione';

    /** Opzione con la coda e l'esito dell'ultimo giro. La scrive solo il turno al lavoro. */
    const CODA_OPT = 'olobuild_fpc_coda';

    /** Opzione che cambia a ogni svuotamento: il turno al lavoro la rilegge e, se è cambiata, smette. */
    const GIRO_OPT = 'olobuild_fpc_giro';

    /** Opzione accesa quando a svuotare è stata una delle nostre stesse richieste (vedi svuotata()). */
    const RIFARE_OPT = 'olobuild_fpc_da_rifare';

    /** Opzione che tiene il turno: un solo processo alla volta. */
    const TURNO_OPT = 'olobuild_fpc_turno';

    /** Intestazione delle nostre richieste. */
    const INTESTAZIONE = 'X-Olo-Riprepara';

    const QUIETE        = 60;   // secondi senza modifiche prima di partire
    const FRA_DUE_GIRI  = 300;  // secondi, al minimo, fra l'inizio di un giro e quello dopo
    const TURNO         = 20;   // secondi di un turno
    const ATTESA_PAGINA = 25;   // secondi concessi a una pagina
    const MAX_PAGINE    = 20;   // pagine del menu, oltre alla home
    const MAX_PASSAGGI  = 3;    // volte che un giro si ripete perché la cache si è svuotata da sola
    const MAX_ERRORI    = 3;    // pagine di fila che non rispondono, poi ci si ferma
    const RIPROVA       = 3600; // secondi prima di riprovare dopo uno stop

    public static function init() {
        add_action( self::EVENTO, [ __CLASS__, 'lavora' ] );
    }

    /** Accesa? Serve la cache a pagina intera. */
    public static function attiva() {
        $o = get_option( Olobuild_FullPage_Cache::OPT, [] );
        return is_array( $o ) && ! empty( $o['full_page_cache'] ) && ! empty( $o['full_page_preload'] );
    }

    /** Anche le pagine nelle altre lingue? */
    private static function con_lingue() {
        $o = get_option( Olobuild_FullPage_Cache::OPT, [] );
        return is_array( $o ) && ! empty( $o['full_page_preload_lang'] );
    }

    /** La richiesta in corso è una delle nostre? */
    public static function e_nostra() {
        return ! empty( $_SERVER['HTTP_X_OLO_RIPREPARA'] );
    }

    /* ── quando partire ────────────────────────────────────── */

    /**
     * La cache è stata svuotata (Olobuild_FullPage_Cache::purge_all()): il giro in corso non vale più e se ne prenota uno.
     *
     * Se a svuotare è una delle nostre richieste (UIkit subset, quando una pagina usa un componente nuovo, rifà il
     * file CSS e svuota le pagine che puntavano a quello vecchio) il giro continua e alla fine si ripete: ripartire
     * da capo a ogni componente nuovo vorrebbe dire non finire mai.
     */
    public static function svuotata() {
        if ( ! self::attiva() ) {
            if ( wp_next_scheduled( self::EVENTO ) ) {
                self::ferma();
            }
            return;
        }
        if ( self::e_nostra() ) {
            update_option( self::RIFARE_OPT, 1, false );
            return;
        }
        update_option( self::GIRO_OPT, uniqid( '', true ), false );
        $coda   = get_option( self::CODA_OPT, [] );
        $inizio = is_array( $coda ) ? (int) ( $coda['inizio'] ?? 0 ) : 0;
        self::prenota( max( time() + self::QUIETE, $inizio + self::FRA_DUE_GIRI ) );
    }

    /** Spenta, o plugin disattivato: niente eventi né coda in giro. */
    public static function ferma() {
        wp_clear_scheduled_hook( self::EVENTO );
        foreach ( [ self::CODA_OPT, self::GIRO_OPT, self::RIFARE_OPT, self::TURNO_OPT ] as $opt ) {
            delete_option( $opt );
        }
    }

    /** Un solo evento alla volta: WordPress ne rifiuta due uguali a meno di dieci minuti, quindi prima si toglie quello che c'è. */
    private static function prenota( $quando ) {
        wp_clear_scheduled_hook( self::EVENTO );
        wp_schedule_single_event( (int) $quando, self::EVENTO );
    }

    /* ── il turno ──────────────────────────────────────────── */

    /** Un turno di lavoro: chiamato dal cron di WordPress. */
    public static function lavora() {
        if ( ! self::attiva() ) {
            self::ferma();
            return;
        }
        if ( ! self::prendi_turno() ) {
            return; // un altro processo è al lavoro, e alla fine prenota lui il turno dopo
        }
        // Se il turno muore a metà (memoria, tempo massimo) il giro riprende da qui.
        self::prenota( time() + self::FRA_DUE_GIRI );

        $giro = (string) self::leggi( self::GIRO_OPT, '' );
        $coda = self::leggi( self::CODA_OPT, [] );
        if ( ! is_array( $coda ) || 'lavora' !== ( $coda['stato'] ?? '' ) || ( $coda['giro'] ?? '' ) !== $giro ) {
            $coda = self::coda_nuova( $giro, 1 );
            update_option( self::CODA_OPT, $coda, false ); // la scheda Performance dice subito «Al lavoro»
        }

        $basta = microtime( true ) + self::TURNO;
        while ( 'lavora' === $coda['stato'] && microtime( true ) < $basta ) {
            $voce = self::prossima( $coda );
            if ( null === $voce ) {
                // Finito. Se intanto la cache si è svuotata da sola, le pagine rifatte prima non ci sono più: si ripassa.
                if ( self::leggi( self::RIFARE_OPT, 0 ) ) {
                    delete_option( self::RIFARE_OPT );
                    if ( $coda['passaggio'] < self::MAX_PASSAGGI ) {
                        $coda = self::coda_nuova( $giro, $coda['passaggio'] + 1, $coda['inizio'] );
                        continue;
                    }
                }
                $coda['stato'] = $coda['pronte'] ? 'finita' : 'ferma';
                break;
            }
            list( $url, $dispositivo, $lingua, $prima ) = $voce;
            $da = microtime( true );
            $r  = self::chiedi( $url, $dispositivo, $lingua );
            if ( (string) self::leggi( self::GIRO_OPT, '' ) !== $giro ) {
                // Il sito è cambiato: il giro nuovo l'ha già prenotato svuotata(), la coda la rifà lui.
                self::lascia_turno();
                return;
            }
            $e_home = $url === $coda['home'];
            if ( 200 === $r['codice'] ) {
                $coda['errori'] = 0;
                if ( $r['salvata'] ) {
                    $coda['pronte']++;
                    if ( $prima ) {
                        self::aggiungi_lingue( $coda, $url, $r['html'] );
                    }
                } else {
                    // Una pagina che la cache non tiene (carrello, area personale, contenuti che cambiano da un
                    // visitatore all'altro, percorsi esclusi): inutile rifarla per il telefono e nelle altre lingue.
                    foreach ( [ 'voci', 'lingue', 'cookie' ] as $k ) {
                        $coda[ $k ] = array_values( array_filter( $coda[ $k ], static function ( $v ) use ( $url ) {
                            return $v[0] !== $url;
                        } ) );
                    }
                }
                if ( $prima && $e_home ) {
                    self::aggiungi_menu( $coda, $r['html'] );
                }
            } elseif ( 0 === $r['codice'] || $r['codice'] >= 500 || $e_home ) {
                // Non risponde. Una pagina che manca (404) o che porta altrove non conta: si passa alla prossima.
                $coda['errori']++;
                if ( $coda['errori'] >= self::MAX_ERRORI || $e_home ) {
                    $coda['stato']  = 'ferma';
                    $coda['motivo'] = $r['motivo'];
                    break;
                }
            }
            if ( ! $r['pronta'] ) {
                usleep( (int) ( 1000000 * min( 5, max( 1, microtime( true ) - $da ) ) ) );
            }
        }

        $coda['fine'] = time();
        if ( 'lavora' !== $coda['stato'] ) {
            $coda['voci'] = $coda['lingue'] = $coda['cookie'] = $coda['viste'] = [];
        }
        update_option( self::CODA_OPT, $coda, false );
        self::lascia_turno();
        // Fra l'ultima pagina e qui il sito può essere cambiato: l'evento prenotato da svuotata() non si tocca.
        if ( (string) self::leggi( self::GIRO_OPT, '' ) !== $giro ) {
            return;
        }
        if ( 'lavora' === $coda['stato'] ) {
            self::prenota( time() );
            self::passa_la_mano();
        } elseif ( 'finita' === $coda['stato'] ) {
            self::prenota( time() + self::durata_cache() + MINUTE_IN_SECONDS );
        } else {
            self::prenota( time() + self::RIPROVA );
        }
    }

    /** Coda di un giro nuovo: si comincia dalla home, le altre pagine le dice lei (aggiungi_menu(), aggiungi_lingue()). */
    private static function coda_nuova( $giro, $passaggio, $inizio = 0 ) {
        delete_option( self::RIFARE_OPT );
        $home = home_url( '/' );
        return [
            'stato'     => 'lavora',
            'motivo'    => '',
            'giro'      => $giro,
            'passaggio' => $passaggio,
            'inizio'    => $inizio ?: time(),
            'fine'      => 0,
            'pronte'    => 0,
            'errori'    => 0,
            'home'      => $home,
            // In quest'ordine: la lingua principale, gli indirizzi delle altre lingue, le copie di chi ha già scelto la lingua.
            // Ogni voce: indirizzo, dispositivo (d/m), lingua del cookie, prima visita alla pagina (se ne legge l'HTML).
            'voci'      => [ [ $home, 'd', '', true ], [ $home, 'm', '', false ] ],
            'lingue'    => [],
            'cookie'    => [],
            'viste'     => [ self::normale( $home ) => 1 ],
        ];
    }

    private static function prossima( array &$coda ) {
        foreach ( [ 'voci', 'lingue', 'cookie' ] as $k ) {
            if ( ! empty( $coda[ $k ] ) ) {
                return array_shift( $coda[ $k ] );
            }
        }
        return null;
    }

    /* ── quali pagine ──────────────────────────────────────── */

    /**
     * Le pagine del menu, lette nella testata della home così com'è resa: vale per ogni tile di menu, per i pulsanti
     * messi accanto e per una testata che non è di Olobuild. Solo pagine di questo sito, senza parametri.
     */
    private static function aggiungi_menu( array &$coda, $html ) {
        $n = 0;
        foreach ( self::collegamenti_testata( $html ) as $href ) {
            $url = self::pagina_del_sito( $href, $coda['home'] );
            if ( '' === $url || isset( $coda['viste'][ self::normale( $url ) ] ) ) {
                continue;
            }
            $coda['viste'][ self::normale( $url ) ] = 1;
            $coda['voci'][]                         = [ $url, 'd', '', true ];
            $coda['voci'][]                         = [ $url, 'm', '', false ];
            if ( ++$n >= self::MAX_PAGINE ) {
                break;
            }
        }
    }

    /**
     * Le altre lingue della pagina, dai suoi stessi <link rel="alternate" hreflang>: gli indirizzi che la pagina
     * dichiara ai motori di ricerca, comunque siano fatti (?lang=xx, /en/…). Con OLOlang e ?lang=xx c'è anche la copia
     * di chi ha già scelto la lingua e apre l'indirizzo senza ?lang (cookie olo_lang).
     */
    private static function aggiungi_lingue( array &$coda, $url, $html ) {
        if ( ! self::con_lingue() || ! preg_match_all( '/<link\b[^>]*\bhreflang\s*=[^>]*>/i', $html, $m ) ) {
            return;
        }
        $olo = Olobuild_FullPage_Cache::lingue_per_indirizzo();
        foreach ( $m[0] as $tag ) {
            $codice = strtolower( self::attributo( $tag, 'hreflang' ) );
            $altro  = self::attributo( $tag, 'href' );
            if ( '' === $codice || 'x-default' === $codice || ! self::stesso_sito( $altro, $coda['home'] ) || isset( $coda['viste'][ self::normale( $altro ) ] ) ) {
                continue;
            }
            $coda['viste'][ self::normale( $altro ) ] = 1;
            $coda['lingue'][]                         = [ $altro, 'd', '', false ];
            $coda['lingue'][]                         = [ $altro, 'm', '', false ];
            parse_str( (string) wp_parse_url( $altro, PHP_URL_QUERY ), $q );
            if ( isset( $q['lang'] ) && in_array( $q['lang'], $olo, true ) ) {
                $coda['cookie'][] = [ $url, 'd', $q['lang'], false ];
                $coda['cookie'][] = [ $url, 'm', $q['lang'], false ];
            }
        }
    }

    /** Gli indirizzi della testata, nell'ordine in cui compaiono. */
    private static function collegamenti_testata( $html ) {
        $pezzi = [];
        if ( preg_match( '/<header\b[^>]*\bolo-site-header\b/i', $html, $m, PREG_OFFSET_CAPTURE ) || preg_match( '/<header\b/i', $html, $m, PREG_OFFSET_CAPTURE ) ) {
            $da      = $m[0][1];
            $a       = stripos( $html, '</header>', $da );
            $pezzi[] = substr( $html, $da, false === $a ? null : $a - $da );
        } elseif ( preg_match_all( '/<nav\b.*?<\/nav>/is', $html, $n ) ) {
            $pezzi = $n[0];
        }
        $href = [];
        foreach ( $pezzi as $pezzo ) {
            // gli script della testata possono contenere pezzi di HTML
            $pezzo = (string) preg_replace( '/<script\b.*?<\/script>/is', '', $pezzo );
            if ( preg_match_all( '/<a\b[^>]*>/i', $pezzo, $a ) ) {
                foreach ( $a[0] as $tag ) {
                    $href[] = self::attributo( $tag, 'href' );
                }
            }
        }
        return $href;
    }

    /** Il collegamento come pagina di questo sito da tenere pronta (indirizzo intero, senza ancora né lingua), o ''. */
    private static function pagina_del_sito( $href, $home ) {
        $href = trim( explode( '#', $href )[0] );
        if ( '' === $href ) {
            return '';
        }
        if ( '/' === $href[0] && 0 !== strpos( $href, '//' ) ) {
            $c    = wp_parse_url( $home );
            $href = $c['scheme'] . '://' . $c['host'] . ( isset( $c['port'] ) ? ':' . $c['port'] : '' ) . $href;
        }
        if ( ! self::stesso_sito( $href, $home ) ) {
            return '';
        }
        $href = remove_query_arg( 'lang', $href );
        $path = (string) wp_parse_url( $href, PHP_URL_PATH );
        // Con altri parametri la cache non lavora; un file (.pdf, .zip) non è una pagina.
        if ( wp_parse_url( $href, PHP_URL_QUERY ) || preg_match( '/\.[a-z0-9]{2,5}$/i', $path ) || preg_match( '#/(wp-admin|wp-json|feed)(/|$)#i', $path ) ) {
            return '';
        }
        // Un altro sito nella stessa cartella (olotheme.com e olotheme.com/olobuild/): la sua cartella esiste davvero.
        $base  = (string) wp_parse_url( $home, PHP_URL_PATH );
        $primo = strtok( ltrim( substr( $path, strlen( $base ) ), '/' ), '/' );
        if ( $primo && is_dir( self::radice() . $primo ) ) {
            return '';
        }
        return user_trailingslashit( $href ); // com'è l'indirizzo vero della pagina: senza, ogni apertura passerebbe da un rinvio
    }

    /** L'indirizzo sta sotto la home di questo sito? */
    private static function stesso_sito( $url, $home ) {
        $u = wp_parse_url( (string) $url );
        $h = wp_parse_url( $home );
        return is_array( $u ) && ! empty( $u['host'] ) && ! empty( $u['scheme'] )
            && strtolower( $u['scheme'] ) === strtolower( $h['scheme'] )
            && strtolower( $u['host'] ) === strtolower( $h['host'] )
            && ( $u['port'] ?? 0 ) === ( $h['port'] ?? 0 )
            && 0 === strpos( trailingslashit( $u['path'] ?? '/' ), trailingslashit( $h['path'] ?? '/' ) );
    }

    /** La cartella del sito sul disco (quella della home, non quella dei file di WordPress se sono in un'altra). */
    private static function radice() {
        $home = (string) wp_parse_url( get_option( 'home' ), PHP_URL_PATH );
        $wp   = (string) wp_parse_url( get_option( 'siteurl' ), PHP_URL_PATH );
        $giu  = trim( substr( $wp, strlen( $home ) ), '/' );
        $dir  = untrailingslashit( ABSPATH );
        return trailingslashit( '' !== $giu && substr( $dir, -strlen( $giu ) ) === $giu ? substr( $dir, 0, -strlen( $giu ) ) : $dir );
    }

    /** Lo stesso indirizzo scritto in due modi conta una volta sola. */
    private static function normale( $url ) {
        $u = wp_parse_url( (string) $url );
        return strtolower( rtrim( rawurldecode( (string) ( $u['path'] ?? '/' ) ), '/' ) ) . '?' . ( $u['query'] ?? '' );
    }

    private static function attributo( $tag, $nome ) {
        return preg_match( '/\s' . $nome . '\s*=\s*(["\'])(.*?)\1/is', $tag, $m ) ? trim( html_entity_decode( $m[2], ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) : '';
    }

    /* ── la richiesta ──────────────────────────────────────── */

    /**
     * Apre una pagina come farebbe un visitatore, da computer o da telefono.
     *
     * @return array{codice:int,html:string,pronta:bool,salvata:bool,motivo:string}
     */
    private static function chiedi( $url, $dispositivo, $lingua ) {
        $testate = [ self::INTESTAZIONE => '1' ];
        if ( '' !== $lingua ) {
            $testate['Cookie'] = 'olo_lang=' . $lingua;
        }
        $r = wp_remote_get( $url, [
            'timeout'     => self::ATTESA_PAGINA,
            'redirection' => 2,
            // «Mobile» decide la copia: la stessa parola la cercano il drop-in e wp_is_mobile(). «olobuild-cache» tiene
            // queste aperture fuori dal contatore visite.
            'user-agent'  => 'm' === $dispositivo ? 'Mozilla/5.0 (Linux; Android 14; Mobile) olobuild-cache' : 'Mozilla/5.0 (X11; Linux x86_64) olobuild-cache',
            'headers'     => $testate,
            // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- filtro di WordPress per le richieste del sito a sé stesso
            'sslverify'   => apply_filters( 'https_local_ssl_verify', false ),
        ] );
        if ( is_wp_error( $r ) ) {
            return [ 'codice' => 0, 'html' => '', 'pronta' => false, 'salvata' => false, 'motivo' => $r->get_error_message() ];
        }
        $codice = (int) wp_remote_retrieve_response_code( $r );
        $html   = (string) wp_remote_retrieve_body( $r );
        $pronta = 'HIT' === wp_remote_retrieve_header( $r, 'x-olo-cache' );
        return [
            'codice'  => $codice,
            'html'    => $html,
            'pronta'  => $pronta,
            // la nota che il drop-in mette in coda quando ha salvato la pagina
            'salvata' => $pronta || false !== strpos( substr( $html, -200 ), 'Olobuild full-page cache: MISS (salvato)' ),
            'motivo'  => 'HTTP ' . $codice,
        ];
    }

    /**
     * Il turno dopo parte subito, senza aspettare che una visita svegli il cron di WordPress: a cache piena le pagine
     * escono dal drop-in e WordPress non parte. A fine richiesta, quando wp-cron.php ha già lasciato il suo blocco.
     */
    private static function passa_la_mano() {
        add_action( 'shutdown', static function () {
            wp_remote_post( site_url( 'wp-cron.php' ), [
                'timeout'   => 0.01,
                'blocking'  => false,
                // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- filtro di WordPress per le richieste del sito a sé stesso
                'sslverify' => apply_filters( 'https_local_ssl_verify', false ),
            ] );
        }, 99 );
    }

    /* ── opzioni lette e scritte fra più processi ──────────── */

    /** Un'opzione letta dal database e non dalla memoria di questa richiesta: la può aver cambiata un altro processo. */
    private static function leggi( $opt, $predefinito ) {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- serve il valore scritto adesso da un altro processo: get_option() darebbe quello letto a inizio richiesta.
        $v = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s LIMIT 1", $opt ) );
        return null === $v ? $predefinito : maybe_unserialize( $v );
    }

    /** Il turno è di chi riesce a creare la riga (come WP_Upgrader::create_lock()); una riga vecchia è di un processo morto. */
    private static function prendi_turno() {
        global $wpdb;
        for ( $i = 0; $i < 2; $i++ ) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- blocco fra processi: INSERT IGNORE è atomico, add_option() no.
            if ( $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')", self::TURNO_OPT, (string) time() ) ) ) {
                return true;
            }
            if ( time() - (int) self::leggi( self::TURNO_OPT, 0 ) < self::TURNO + 2 * self::ATTESA_PAGINA + 10 ) {
                return false;
            }
            self::lascia_turno();
        }
        return false;
    }

    private static function lascia_turno() {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- vedi prendi_turno(): la riga non passa dalla cache delle opzioni.
        $wpdb->delete( $wpdb->options, [ 'option_name' => self::TURNO_OPT ] );
    }

    private static function durata_cache() {
        $o = get_option( Olobuild_FullPage_Cache::OPT, [] );
        return max( 1, (int) ( is_array( $o ) ? ( $o['full_page_ttl'] ?? 8 ) : 8 ) ) * HOUR_IN_SECONDS;
    }

    /* ── per la scheda Performance ─────────────────────────── */

    /**
     * A che punto è: '' (spenta), 'attesa' (prenotato), 'lavora', 'finita', 'ferma'.
     *
     * @return array{stato:string,pronte:int,quando:int,motivo:string}
     */
    public static function stato() {
        $vuoto = [ 'stato' => '', 'pronte' => 0, 'quando' => 0, 'motivo' => '' ];
        if ( ! self::attiva() ) {
            return $vuoto;
        }
        $coda = get_option( self::CODA_OPT, [] );
        if ( ! is_array( $coda ) || empty( $coda['stato'] ) || ( $coda['giro'] ?? '' ) !== (string) get_option( self::GIRO_OPT, '' ) ) {
            return array_merge( $vuoto, [ 'stato' => 'attesa', 'quando' => (int) wp_next_scheduled( self::EVENTO ) ] );
        }
        return [ 'stato' => $coda['stato'], 'pronte' => (int) $coda['pronte'], 'quando' => (int) $coda['fine'], 'motivo' => (string) $coda['motivo'] ];
    }
}
