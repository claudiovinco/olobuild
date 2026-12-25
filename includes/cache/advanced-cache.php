<?php
/**
 * Olobuild Full-Page Cache — drop-in advanced-cache.php
 *
 * Questo file viene copiato in wp-content/advanced-cache.php da Olobuild_FullPage_Cache.
 * WordPress lo include MOLTO presto (in wp-settings.php, se define('WP_CACHE', true)),
 * PRIMA di caricare plugin, tema e query: qui possiamo servire l'HTML già cachato e
 * uscire, azzerando il costo di rigenerazione della pagina (TTFB).
 *
 * NON usa API di WordPress (non è ancora caricato): solo $_SERVER, $_COOKIE e PHP core.
 * ⚠️ Nemmeno le funzioni di sanificazione: wp-settings.php include questo file PRIMA di
 * wp-includes/formatting.php, quindi sanitize_text_field(), wp_unslash() e sanitize_key()
 * non esistono ancora. Dalla 1.4.300 alla 1.4.689 le chiamava: con la cache accesa ogni
 * richiesta, bacheca compresa, finiva in errore fatale. I valori si ripuliscono qui sotto
 * con PHP puro e servono solo a decidere (confronti) e a comporre la chiave (md5): non
 * finiscono mai in una pagina. Le magic quotes di WordPress non sono ancora applicate.
 *
 * La configurazione (enabled, ttl, esclusioni, lingue di OLOlang) è letta da cache/olobuild/fpc-config.php,
 * scritto da Olobuild_FullPage_Cache. Se manca o enabled=false, il drop-in è inerte.
 * La copia in wp-content si riallinea a questo file a ogni nuova versione del plugin
 * (Olobuild_FullPage_Cache::init()).
 *
 * Sicurezza-prima: in caso di dubbio NON si serve e NON si salva (passthrough a WP).
 */

if ( ! defined( 'ABSPATH' ) ) {
    return;
}

if ( ! defined( 'WP_CONTENT_DIR' ) ) {
    return; // contesto inatteso: non interferire.
}

if ( ! function_exists( 'olobuild_fpc_accetta_gzip' ) ) {
    /**
     * Se l'intestazione Accept-Encoding accetta gzip (e non lo esclude con q=0).
     *
     * @param string $ae Accept-Encoding della richiesta.
     * @return bool
     */
    function olobuild_fpc_accetta_gzip( $ae ) {
        foreach ( explode( ',', strtolower( (string) $ae ) ) as $voce ) {
            $parti = explode( ';', $voce );
            if ( trim( $parti[0] ) !== 'gzip' ) {
                continue;
            }
            foreach ( array_slice( $parti, 1 ) as $p ) {
                if ( preg_match( '/^\s*q\s*=\s*([0-9.]+)\s*$/', $p, $m ) && (float) $m[1] <= 0 ) {
                    return false;
                }
            }
            return true;
        }
        return false;
    }
}

if ( ! function_exists( 'olobuild_fpc_gz' ) ) {
    /**
     * La copia compressa in gzip (livello 9) di una pagina in cache, accanto all'HTML: <chiave>.html.gz.
     * Con $html la scrive (MISS appena salvato); senza, la riusa se è aggiornata rispetto all'HTML e
     * altrimenti la rifà dal file (pagine salvate prima della 1.4.1340). Scrittura atomica come l'HTML.
     *
     * @param string      $file Percorso dell'HTML in cache.
     * @param string|null $html Contenuto appena salvato, o null per leggerlo dal file.
     * @return string Percorso della copia compressa, o '' se non c'è (si serve l'HTML com'è).
     */
    function olobuild_fpc_gz( $file, $html = null ) {
        if ( ! function_exists( 'gzencode' ) ) {
            return '';
        }
        $gz = $file . '.gz';
        if ( $html === null ) {
            if ( is_file( $gz ) && (int) @filemtime( $gz ) >= (int) @filemtime( $file ) ) {
                return $gz;
            }
            $html = @file_get_contents( $file );
            if ( ! is_string( $html ) || $html === '' ) {
                return '';
            }
        }
        $z = gzencode( $html . "\n<!-- Olobuild full-page cache: HIT (gzip) -->", 9 );
        if ( ! is_string( $z ) || $z === '' ) {
            return '';
        }
        $tmp = $gz . '.' . getmypid() . '.tmp';
        if ( false === @file_put_contents( $tmp, $z, LOCK_EX ) ) {
            return '';
        }
        // phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- atomic cache write in the drop-in (pre-bootstrap); WP_Filesystem unavailable
        if ( ! @rename( $tmp, $gz ) ) {
            @unlink( $tmp ); // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- drop-in pre-bootstrap: wp_delete_file() non esiste ancora
            return '';
        }
        return $gz;
    }
}

/**
 * Esegue il tentativo di cache. Tutta la logica è incapsulata per non sporcare
 * lo scope globale; ritorna senza fare nulla quando la richiesta non è cachabile.
 */
( static function () {

    $dir = WP_CONTENT_DIR . '/cache/olobuild/';

    // --- Config (scritta da OLObuild). Assente o disattivata => inerte. ---
    $cfg = [
        'enabled'      => false,
        'ttl'          => 28800,          // 8 ore
        'exclude_uri'  => [],             // sottostringhe di REQUEST_URI da non cachare
        'vary_device'  => true,           // variante mobile/desktop separata
        'salt'         => defined( 'WP_CACHE_KEY_SALT' ) ? WP_CACHE_KEY_SALT : '',
        'lingue'       => [],             // codici delle lingue attive di OLOlang ([] = OLOlang non c'è)
        'lingua_url'   => false,          // le lingue hanno l'indirizzo ?lang=xx
        'lingua_dominio' => '',           // dominio condiviso del cookie olo_lang, senza punto iniziale
        'lingua_copia' => [],             // [ path, dominio ] della copia del cookie da togliere (sito in sottocartella)
    ];
    $cfg_file = $dir . 'fpc-config.php';
    if ( is_file( $cfg_file ) ) {
        $loaded = include $cfg_file;
        if ( is_array( $loaded ) ) {
            $cfg = array_merge( $cfg, $loaded );
        }
    }
    if ( empty( $cfg['enabled'] ) ) {
        return;
    }

    // Un valore di $_SERVER come stringa senza caratteri di controllo (a capo, tab, NUL).
    $srv = static function ( $k ) {
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- drop-in pre-bootstrap (WP_CACHE): sanitize_text_field()/wp_unslash() non esistono ancora (formatting.php si carica dopo questo file); valore ripulito qui con PHP puro e usato solo per confronti e per la chiave md5, mai stampato.
        $v = ( isset( $_SERVER[ $k ] ) && is_scalar( $_SERVER[ $k ] ) ) ? (string) $_SERVER[ $k ] : '';
        return (string) preg_replace( '/[\x00-\x1F\x7F]/', '', $v );
    };

    // --- Solo GET/HEAD: niente POST/PUT/DELETE (form, checkout, REST mutanti). ---
    $method = strtoupper( $srv( 'REQUEST_METHOD' ) );
    if ( $method === '' ) {
        $method = 'GET';
    }
    if ( $method !== 'GET' && $method !== 'HEAD' ) {
        return;
    }

    $uri = $srv( 'REQUEST_URI' );
    if ( $uri === '' ) {
        $uri = '/';
    }

    // --- Path mai cachabili (admin, login, cron, API, feed, e pagine WooCommerce note). ---
    $blocked = [
        '/wp-admin', '/wp-login.php', '/wp-cron.php', '/xmlrpc.php', '/wp-json',
        '/feed', '/sitemap', '.xml', '.txt',
        '/cart', '/checkout', '/my-account',          // WooCommerce (slug EN)
        '/carrello', '/pagamento', '/account', '/mio-account', // slug IT comuni
    ];
    foreach ( (array) $cfg['exclude_uri'] as $extra ) {
        if ( $extra !== '' ) {
            $blocked[] = $extra;
        }
    }
    $path_only = (string) strtok( $uri, '?' );
    foreach ( $blocked as $needle ) {
        if ( $needle !== '' && stripos( $path_only, $needle ) !== false ) {
            return;
        }
    }

    // --- Query string: si cacha solo l'URL "pulito". I parametri di tracking
    //     vengono ignorati (stessa pagina); qualsiasi altro parametro => no cache.
    //     Fa eccezione ?lang=xx (1.4.1543): è l'indirizzo ufficiale delle pagine nelle altre lingue (canonical e
    //     hreflang di OLOlang), quello di chi arriva da un motore di ricerca o da un collegamento condiviso. Vale
    //     solo se è scritto esattamente come una lingua attiva: con due lettere qualsiasi chiunque riempirebbe
    //     il disco di copie. ---
    $lingue   = array_filter( (array) $cfg['lingue'], 'is_string' );
    $lang_url = '';
    $qs       = $srv( 'QUERY_STRING' );
    if ( $qs !== '' ) {
        parse_str( $qs, $params );
        $tracking = [ 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'gclid', 'fbclid', 'gad_source', 'mc_cid', 'mc_eid', '_ga' ];
        foreach ( $tracking as $t ) {
            unset( $params[ $t ] );
        }
        if ( ! empty( $cfg['lingua_url'] ) && isset( $params['lang'] ) && in_array( $params['lang'], $lingue, true ) ) {
            $lang_url = $params['lang'];
            unset( $params['lang'] );
        }
        if ( ! empty( $params ) ) {
            return; // parametri significativi: contenuto potenzialmente diverso.
        }
    }

    // --- Cookie che indicano una sessione personale: mai servire/salvare. ---
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- drop-in pre-bootstrap (WP_CACHE): nessuna API nonce disponibile, non è elaborazione di form; si confrontano solo i prefissi dei NOMI dei cookie per il passthrough.
    foreach ( array_keys( $_COOKIE ) as $ck ) {
        $ck = (string) $ck;
        if (
            strpos( $ck, 'wordpress_logged_in' ) === 0 ||
            strpos( $ck, 'comment_author' ) === 0 ||
            strpos( $ck, 'wp-postpass' ) === 0 ||
            strpos( $ck, 'woocommerce_items_in_cart' ) === 0 ||
            strpos( $ck, 'woocommerce_cart_hash' ) === 0 ||
            strpos( $ck, 'wp_woocommerce_session' ) === 0
        ) {
            return;
        }
    }

    // --- Chiave di cache: salt + schema + host + path + variante device + lingua. ---
    $https_val = strtolower( $srv( 'HTTPS' ) );
    $xfp_val   = strtolower( $srv( 'HTTP_X_FORWARDED_PROTO' ) );
    $https     = ( $https_val !== '' && $https_val !== 'off' ) || ( $xfp_val === 'https' );
    $scheme    = $https ? 'https' : 'http';
    // nella chiave solo i caratteri di un nome host (con la porta o un indirizzo IPv6)
    $host      = strtolower( (string) preg_replace( '/[^A-Za-z0-9.\-:\[\]]/', '', $srv( 'HTTP_HOST' ) ) );

    $device = '';
    if ( ! empty( $cfg['vary_device'] ) ) {
        $device = preg_match( '/Mobile|Android|iPhone|iPod|Windows Phone|BlackBerry|Opera Mini|IEMobile/i', $srv( 'HTTP_USER_AGENT' ) ) ? 'm' : 'd';
    }

    // Variante per lingua: OLObuild può servire contenuti diversi in base al
    // cookie olo_lang. Includerlo nella chiave evita di servire la lingua sbagliata
    // (su sito monolingua resta un'unica variante). Si legge come lo legge OLOlang
    // (normalize_cookie()): con più cookie olo_lang (la copia del solo host accanto a
    // quella condivisa fra più siti dello stesso dominio, OLOlang 3.27.11) vale
    // l'ULTIMO, altrimenti quello di $_COOKIE.
    $cookie_lang = null;
    $doppio      = false;
    if ( preg_match_all( '/(?:^|;)\s*olo_lang=([^;]*)/', $srv( 'HTTP_COOKIE' ), $m_lang ) > 1 ) {
        $cookie_lang = rawurldecode( (string) end( $m_lang[1] ) );
        $doppio      = true;
    } elseif ( isset( $_COOKIE['olo_lang'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- drop-in pre-bootstrap (WP_CACHE): sola lettura, validato sotto.
        $cookie_lang = is_string( $_COOKIE['olo_lang'] ) ? $_COOKIE['olo_lang'] : '?'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- come sopra: confrontato con l'elenco delle lingue attive o con due lettere, mai stampato.
    }
    $lang = '';
    if ( $lang_url !== '' ) {
        // Una copia a parte da quella del cookie: la pagina può dipendere dall'indirizzo (voce di menu accesa,
        // condizioni «parametro nell'indirizzo» e «l'indirizzo contiene», contenuti dinamici con l'URL).
        $lang = $lang_url . '|?lang';
    } elseif ( $lingue ) {
        // Con OLOlang il cookie deve essere proprio una lingua attiva. Un valore diverso che OLOlang potrebbe
        // capire in un altro modo (EN, pt-br non attivo, una lingua tolta) non si serve e non si salva: fino alla
        // 1.4.1542 «EN» salvava la pagina italiana come copia inglese, e pt-br la portoghese come copia di tutti.
        if ( $cookie_lang !== null && $cookie_lang !== '' ) {
            if ( ! in_array( $cookie_lang, $lingue, true ) ) {
                return;
            }
            $lang = $cookie_lang;
        }
    } elseif ( $cookie_lang !== null ) {
        // Senza OLOlang (o prima che la configurazione sia riscritta): solo due lettere.
        $ultimo = strtolower( trim( $cookie_lang ) );
        $lang   = preg_match( '/^[a-z]{2}$/', $ultimo ) ? $ultimo : '';
    }

    // Variante per i motori di ricerca e delle IA: a loro OLObuild dà la pagina intera, senza tile pigre in
    // <template> (Olobuild_Frontend_Renderer::pagina_intera(), stessa regex di MOTORI: tenerle uguali). Una copia a
    // parte, così le persone non ricevono quella dei motori e i motori non ricevono quella delle persone. Le chiavi
    // delle persone restano quelle di prima.
    $motore = preg_match( '/bot|crawl|spider|slurp|facebookexternalhit|-User\b|anthropic-ai|cohere-ai|Google-InspectionTool|GoogleOther|meta-externalagent|Diffbot/i', $srv( 'HTTP_USER_AGENT' ) ) ? '|motore' : '';

    $key  = md5( $cfg['salt'] . '|' . $scheme . '://' . $host . $path_only . '|' . $device . '|' . $lang . $motore );
    $file = $dir . $key . '.html';

    // --- HIT: file presente e non scaduto => servi ed esci, niente WordPress. ---
    if ( is_file( $file ) ) {
        $age = time() - (int) @filemtime( $file );
        if ( $age >= 0 && $age < (int) $cfg['ttl'] ) {
            // Copia compressa: a chi accetta gzip la pagina va già compressa al massimo (olobuild_fpc_gz()).
            // La compressione al volo del server, quando il browser chiede brotli, può pesare molto di più:
            // su Hostinger (LiteSpeed) la home di olotheme.com arrivava in brotli a 215 KB, in gzip a 131,
            // compressa qui a 115 (22 nov 2026). Una risposta che ha già Content-Encoding il server non la
            // ricomprime. Mai con zlib.output_compression accesa: PHP comprimerebbe una seconda volta.
            $gz = '';
            $zl = strtolower( (string) ini_get( 'zlib.output_compression' ) );
            if ( ( $zl === '' || $zl === '0' || $zl === 'off' ) && function_exists( 'olobuild_fpc_accetta_gzip' ) && olobuild_fpc_accetta_gzip( $srv( 'HTTP_ACCEPT_ENCODING' ) ) ) {
                $gz = olobuild_fpc_gz( $file );
            }
            header( 'Content-Type: text/html; charset=UTF-8' );
            header( 'Vary: Accept-Encoding' );
            header( 'X-Olo-Cache: HIT' );
            header( 'X-Olo-Cache-Age: ' . $age );
            // Da ?lang=xx la lingua va ricordata anche quando risponde la cache: WordPress non parte e nessun altro
            // scriverebbe olo_lang, così al clic dopo (i collegamenti interni non hanno ?lang) il visitatore
            // tornerebbe nella lingua principale. Stessi cookie di Olo_Lang_Cache_Integration::write_cookie(), e solo
            // quando li scriverebbe ensure_cookie(): lingua diversa da quella ricordata, o più copie del cookie.
            if ( $lang_url !== '' && ( $cookie_lang !== $lang_url || $doppio ) && ! headers_sent() ) {
                $solo_host = explode( ':', $host )[0];
                $dominio   = strtolower( ltrim( (string) $cfg['lingua_dominio'], '.' ) );
                $dominio   = ( $dominio !== '' && ( $solo_host === $dominio || substr( $solo_host, -( strlen( $dominio ) + 1 ) ) === '.' . $dominio ) ) ? '.' . $dominio : '';
                $biscotti  = [];
                if ( $dominio !== '' ) {
                    $biscotti[] = [ '', '/', '' ]; // la copia del solo host coprirebbe quella condivisa
                }
                if ( ! empty( $cfg['lingua_copia'][0] ) ) {
                    $biscotti[] = [ '', (string) $cfg['lingua_copia'][0], (string) ( $cfg['lingua_copia'][1] ?? '' ) ];
                }
                $biscotti[] = [ $lang_url, '/', $dominio ];
                foreach ( $biscotti as $b ) {
                    setcookie( 'olo_lang', $b[0], [
                        'expires'  => time() + ( $b[0] === '' ? -31536000 : 31536000 ),
                        'path'     => $b[1],
                        'domain'   => $b[2],
                        'secure'   => $https,
                        'httponly' => false, // lo leggono anche i selettori di lingua in JavaScript
                        'samesite' => 'Lax',
                    ] );
                }
            }
            if ( $gz !== '' ) {
                header( 'Content-Encoding: gzip' );
                header( 'Content-Length: ' . (int) @filesize( $gz ) );
            }
            if ( $method === 'HEAD' ) {
                exit;
            }
            if ( $gz !== '' ) {
                // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile -- full-page cache drop-in: runs before WordPress is loaded (WP_CACHE fast path), WP_Filesystem unavailable; direct I/O required for TTFB
                readfile( $gz );
                exit;
            }
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile -- full-page cache drop-in: runs before WordPress is loaded (WP_CACHE fast path), WP_Filesystem unavailable; direct I/O required for TTFB
            readfile( $file );
            echo "\n<!-- Olobuild full-page cache: HIT (age " . (int) $age . "s) -->";
            exit;
        }
    }

    // --- MISS: bufferizza l'output e, a fine richiesta, salvalo se cachabile. ---
    if ( $method === 'HEAD' ) {
        return; // non generiamo cache da una HEAD.
    }

    $GLOBALS['olobuild_fpc_ctx'] = [ 'dir' => $dir, 'file' => $file, 'ttl' => (int) $cfg['ttl'], 'lingua' => $lang_url ];

    ob_start( static function ( $html ) {
        $ctx = isset( $GLOBALS['olobuild_fpc_ctx'] ) ? $GLOBALS['olobuild_fpc_ctx'] : null;
        if ( ! $ctx || $html === '' ) {
            return $html;
        }

        // Non cachare se: status non 200, un plugin/Woo ha chiesto di non cachare,
        // la risposta ha settato cookie di sessione, o non è una pagina HTML completa.
        $code = function_exists( 'http_response_code' ) ? (int) http_response_code() : 200;
        if ( $code !== 200 ) {
            return $html;
        }
        if ( defined( 'DONOTCACHEPAGE' ) && DONOTCACHEPAGE ) {
            return $html; // WooCommerce la imposta su cart/checkout/account, e altri plugin.
        }

        $is_html = false;
        foreach ( headers_list() as $h ) {
            $hl = strtolower( $h );
            if ( strpos( $hl, 'content-type:' ) === 0 ) {
                $is_html = ( strpos( $hl, 'text/html' ) !== false );
            }
            if ( strpos( $hl, 'set-cookie:' ) === 0 && preg_match( '/(wordpress_logged_in|woocommerce_|wp_woocommerce_session|comment_author|wp-postpass)/i', $h ) ) {
                return $html; // la richiesta ha aperto una sessione: non è cachabile.
            }
        }
        if ( ! $is_html ) {
            return $html;
        }
        if ( stripos( $html, '</html>' ) === false ) {
            return $html; // risposta parziale / non una pagina completa.
        }

        // Da ?lang=xx si salva solo se OLOlang ha davvero fatto la pagina in quella lingua e ne scrive il cookie:
        // nelle demo dei temi, per esempio, no (Olobuild_FullPage_Cache::lingua_salvabile()).
        if ( $ctx['lingua'] !== '' && ! ( class_exists( 'Olobuild_FullPage_Cache', false )
            && method_exists( 'Olobuild_FullPage_Cache', 'lingua_salvabile' )
            && Olobuild_FullPage_Cache::lingua_salvabile( $ctx['lingua'] ) ) ) {
            return $html;
        }

        // Una tile con una condizione a tempo (Fascia oraria, date, giorni, mesi, «Mostra dal / fino al») ha detto
        // quando la pagina cambierà (Olobuild_FullPage_Cache::scade_alle(), 24 nov 2026). Fra meno di un minuto: non
        // la si salva. Prima della scadenza normale: la si salva e se ne arretra la data, così l'età della copia
        // arriva alla durata della cache proprio a quell'ora e la richiesta dopo la ricostruisce. La copia gzip,
        // scritta dopo, resta più recente dell'HTML: si serve finché l'HTML vale.
        $scade = ( class_exists( 'Olobuild_FullPage_Cache', false ) && method_exists( 'Olobuild_FullPage_Cache', 'scadenza' ) )
            ? (int) Olobuild_FullPage_Cache::scadenza() : 0;
        $resta = $scade > 0 ? $scade - time() : 0;
        if ( $scade > 0 && $resta < 60 ) {
            return $html;
        }

        // Scrittura atomica (file temporaneo + rename) per non servire mai un file mezzo scritto.
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_mkdir -- drop-in pre-bootstrap (WP_CACHE), WP_Filesystem/wp_mkdir_p unavailable here
        if ( is_dir( $ctx['dir'] ) || @mkdir( $ctx['dir'], 0755, true ) || is_dir( $ctx['dir'] ) ) {
            $tmp = $ctx['file'] . '.' . getmypid() . '.tmp';
            if ( false !== @file_put_contents( $tmp, $html, LOCK_EX ) ) {
                // phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- atomic cache write in the drop-in (pre-bootstrap); WP_Filesystem unavailable
                if ( @rename( $tmp, $ctx['file'] ) ) {
                    if ( $scade > 0 && $resta < $ctx['ttl'] ) {
                        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_touch -- drop-in pre-bootstrap (WP_CACHE): WP_Filesystem non c'è
                        @touch( $ctx['file'], time() - ( $ctx['ttl'] - $resta ) );
                    }
                    if ( function_exists( 'olobuild_fpc_gz' ) ) {
                        olobuild_fpc_gz( $ctx['file'], $html ); // la copia compressa, pronta per il primo HIT
                    }
                }
            }
        }

        return $html . "\n<!-- Olobuild full-page cache: MISS (salvato) -->";
    } );
} )();
