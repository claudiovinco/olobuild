<?php
/**
 * Olobuild_FullPage_Cache — full-page cache di OLObuild.
 *
 * Orchestra il drop-in advanced-cache.php (che fa il lavoro vero, prima del bootstrap
 * di WordPress): lo installa/rimuove, gestisce il define WP_CACHE in wp-config.php,
 * scrive la configurazione che il drop-in legge (cache/olobuild/fpc-config.php) e
 * invalida la cache quando un contenuto cambia.
 *
 * Sicurezza: non tocca mai un drop-in di un ALTRO cache plugin (riconosce il proprio
 * dalla firma) e non duplica/altera un WP_CACHE già definito da altri (host/plugin):
 * inserisce e rimuove solo la propria riga marcata.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Olobuild_FullPage_Cache {

    /** Opzione condivisa col pannello Performance. */
    const OPT = 'olobuild_performance';

    /** Opzione che custodisce il salt della cache key. */
    const SALT_OPT = 'olo_fpc_salt';

    /** Firma per riconoscere il NOSTRO advanced-cache.php. */
    const DROPIN_SIG = 'Olobuild Full-Page Cache';

    /** Marcatore della riga WP_CACHE che inseriamo in wp-config.php. */
    const WPCONFIG_MARKER = 'OLOBUILD_FPC';

    /** Opzione con la versione del plugin per cui la cache è valida. */
    const VERSION_OPT = 'olobuild_fpc_version';

    /** Opzione con l'impronta delle lingue scritte in fpc-config.php (vedi allinea_lingue()). */
    const LINGUE_OPT = 'olobuild_fpc_lingue';

    public static function init() {
        // Ogni deploy (bump di OLOBUILD_VERSION) invalida le pagine in cache: gli asset
        // versionati (subset UIkit, CSS pagina) cambiano nome e l'HTML vecchio li
        // referenzierebbe a vuoto (incidente clod.eu 2026-09-04).
        if ( get_option( self::VERSION_OPT ) !== OLOBUILD_VERSION ) {
            self::purge_all();
            // La copia del drop-in in wp-content non si aggiorna col plugin: si ricopiava solo
            // cambiando le impostazioni, e un sito poteva tenere per mesi quella di una versione
            // vecchia. Al cambio di versione si riallinea al sorgente; install_dropin() non tocca
            // il drop-in di un altro plugin di cache e non riscrive una copia già uguale.
            if ( file_exists( self::dropin_path() ) ) {
                self::install_dropin();
            }
            // La copia di wp-config.php che le versioni fino alla 1.4.692 lasciavano accanto
            // all'originale a ogni accensione o spegnimento della cache (vedi ensure_wp_cache()).
            self::remove_wp_config_backup();
            update_option( self::VERSION_OPT, OLOBUILD_VERSION, true );
        }

        // Le lingue di OLOlang stanno in fpc-config.php: se cambiano la configurazione si riscrive.
        add_action( 'init', [ __CLASS__, 'allinea_lingue' ], 20 );

        // Reagisce al cambio delle impostazioni Performance (toggle/ttl/esclusioni).
        add_action( 'update_option_' . self::OPT, [ __CLASS__, 'on_settings_change' ], 10, 2 );
        add_action( 'add_option_' . self::OPT, [ __CLASS__, 'on_settings_add' ], 10, 2 );

        // Invalidazione: ogni modifica di contenuto/struttura svuota la cache, una
        // volta sola a fine richiesta (purge_soon): un import di tema scrive decine
        // di template e una pulizia per ognuno non serviva.
        add_action( 'olo_template_saved', [ __CLASS__, 'purge_soon' ] );
        add_action( 'save_post', [ __CLASS__, 'on_save_post' ], 20, 2 );
        add_action( 'wp_trash_post', [ __CLASS__, 'purge_soon' ] );
        add_action( 'wp_update_nav_menu', [ __CLASS__, 'purge_soon' ] );
        add_action( 'switch_theme', [ __CLASS__, 'purge_soon' ] );
        add_action( 'customize_save_after', [ __CLASS__, 'purge_soon' ] );
        foreach ( [ 'olobuild_active_header', 'olobuild_active_footer', 'olobuild_styles', 'olobuild_cookie_settings' ] as $opt ) {
            add_action( 'update_option_' . $opt, [ __CLASS__, 'purge_soon' ] );
        }
        // Favicon del sito (Impostazioni pagina del builder → wp/v2/settings): ogni pagina
        // in cache ha già scritto il suo <link rel="icon">. Solo il Customizer svuotava.
        add_action( 'update_option_site_icon', [ __CLASS__, 'purge_soon' ] );
        add_action( 'add_option_site_icon', [ __CLASS__, 'purge_soon' ] );
        // Colori globali e set tipografici: generate_css() li scrive inline in ogni
        // pagina (--olo-color-<id>, --olo-font-<id>-*). Un valore cambiato o un colore
        // eliminato si vedevano solo alla scadenza della cache. Il primo è un add_option.
        foreach ( [ 'olobuild_global_colors', 'olobuild_global_typography' ] as $opt ) {
            add_action( 'update_option_' . $opt, [ __CLASS__, 'purge_soon' ] );
            add_action( 'add_option_' . $opt, [ __CLASS__, 'purge_soon' ] );
        }
        // Regole di Assegnazione template: decidono header e footer di ogni pagina, e
        // una regola salvata si vedeva da anonimi solo alla scadenza della cache.
        // La prima regola è un add_option.
        add_action( 'update_option_olobuild_template_conditions', [ __CLASS__, 'purge_soon' ] );
        add_action( 'add_option_olobuild_template_conditions', [ __CLASS__, 'purge_soon' ] );
        // Banner cookie acceso/spento, blocco script e iframe: le pagine in cache li
        // hanno già scritti. Il primo salvataggio dei cookie è un add_option.
        add_action( 'add_option_olobuild_cookie_settings', [ __CLASS__, 'purge_soon' ] );
        // Template assegnati alle pagine WooCommerce (Configurazione → Template WooCommerce):
        // prodotti, shop e categorie sono in cache col layout vecchio. La prima
        // assegnazione di una pagina è un add_option.
        // Attivazione e disattivazione di header, footer, single, archivi, 404:
        // il primo è un add_option, lo spegnimento un delete_option, e prima
        // nessuno dei due svuotava.
        add_action( 'added_option', [ __CLASS__, 'on_option_changed' ] );
        add_action( 'updated_option', [ __CLASS__, 'on_option_changed' ] );
        add_action( 'deleted_option', [ __CLASS__, 'on_option_changed' ] );
        // Elementi globali: compaiono in ogni pagina che li usa.
        add_action( 'olo_global_widget_saved', [ __CLASS__, 'purge_soon' ] );
        foreach ( [ 'product_single', 'product_archive', 'product_category', 'cart', 'checkout', 'myaccount' ] as $woo_page ) {
            add_action( 'update_option_olobuild_woo_tpl_' . $woo_page, [ __CLASS__, 'purge_soon' ] );
            add_action( 'add_option_olobuild_woo_tpl_' . $woo_page, [ __CLASS__, 'purge_soon' ] );
        }
    }

    /* ── stato ─────────────────────────────────────────────── */

    public static function is_enabled() {
        $o = get_option( self::OPT, [] );
        return is_array( $o ) && ! empty( $o['full_page_cache'] );
    }

    /* ── pagine che cambiano da sole ───────────────────────── */

    /**
     * Il momento (timestamp) in cui la pagina che si sta costruendo cambierà da sola: una tile con «Fascia oraria»,
     * una data, un giorno della settimana, i mesi dell'anno o «Mostra dal / fino al» (24 nov 2026). 0 = mai.
     * Il drop-in lo legge salvando la pagina e la fa scadere a quell'ora (advanced-cache.php).
     *
     * @var int
     */
    private static $scadenza = 0;

    /**
     * Una tile dice quando la pagina cambierà: la copia in cache non deve durare oltre. Vale per la cache di OLObuild
     * (il drop-in, vedi scadenza()) e per LiteSpeed Cache, che tiene l'ULTIMA durata ricevuta: per questo le si
     * passa sempre la più vicina, e mai più di un giorno, per non allungare la durata scelta da chi gestisce il sito.
     * Prima nessuna condizione lo diceva e la pagina restava com'era al momento del salvataggio: con LiteSpeed Cache
     * l'offerta di Natale poteva restare online una settimana dopo la fine.
     *
     * @param int    $quando Timestamp del prossimo cambio.
     * @param string $motivo Per il registro di LiteSpeed Cache.
     */
    public static function scade_alle( $quando, $motivo = '' ) {
        $quando = (int) $quando;
        $ora    = time();
        if ( $quando <= $ora || ( self::$scadenza && self::$scadenza <= $quando ) ) {
            return;
        }
        self::$scadenza = $quando;
        if ( $quando - $ora < MINUTE_IN_SECONDS ) {
            self::non_salvare( $motivo ); // cambia fra pochi secondi: salvarla non serve
            return;
        }
        do_action( 'litespeed_control_set_ttl', min( DAY_IN_SECONDS, $quando - $ora ), 'olobuild: ' . $motivo );
    }

    /** Il prossimo cambio della pagina che si sta costruendo (0 = nessuno): lo legge il drop-in. */
    public static function scadenza() {
        return self::$scadenza;
    }

    /**
     * Una tile che cambia da un visitatore all'altro («Provenienza», «Browser», l'ora esatta): la pagina non va in
     * nessuna cache. DONOTCACHEPAGE vale per la cache di OLObuild, LiteSpeed Cache, WP Rocket e W3 Total Cache.
     *
     * @param string $motivo Per il registro di LiteSpeed Cache.
     */
    public static function non_salvare( $motivo = '' ) {
        if ( ! defined( 'DONOTCACHEPAGE' ) ) {
            define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- costante standard dei plugin di cache.
        }
        do_action( 'litespeed_control_set_nocache', 'olobuild: ' . $motivo );
    }

    /* ── lingue di OLOlang ─────────────────────────────────── */

    /**
     * Ciò che il drop-in deve sapere di OLOlang per tenere in cache le pagine ?lang=xx (1.4.1543): le lingue attive,
     * se le lingue hanno quell'indirizzo, e dove si scrive il cookie olo_lang (come Olo_Lang_Cache_Integration::
     * write_cookie()). Senza OLOlang è tutto vuoto e quelle pagine passano a WordPress, come sempre.
     *
     * @return array{lingue:string[],lingua_url:bool,lingua_dominio:string,lingua_copia:string[]}
     */
    private static function dati_lingue() {
        $dati = [ 'lingue' => [], 'lingua_url' => false, 'lingua_dominio' => '', 'lingua_copia' => [] ];
        if ( ! class_exists( 'Olo_Lang_Language' ) || ! method_exists( 'Olo_Lang_Language', 'get_language_codes' ) ) {
            return $dati;
        }
        $dati['lingue'] = array_values( array_filter( (array) Olo_Lang_Language::get_language_codes(), static function ( $c ) {
            return is_string( $c ) && '' !== $c;
        } ) );
        // write_cookie() c'è dalla 3.27.11: con una OLOlang più vecchia il cookie si scriveva in un altro modo.
        $conf = Olo_Lang_Language::get_config();
        if ( 'parameter' !== ( $conf['url_mode'] ?? 'parameter' ) || ! method_exists( 'Olo_Lang_Cache_Integration', 'write_cookie' ) ) {
            return $dati;
        }
        $dati['lingua_url'] = true;
        // Il dominio condiviso com'è scritto: se vale per l'host della richiesta lo decide il drop-in, perché questa
        // configurazione può scriverla anche WP-CLI, dove un host non c'è.
        $dominio = strtolower( ltrim( trim( (string) apply_filters( 'olo_lang_cookie_domain', (string) get_option( 'olo_lang_cookie_domain', '' ) ) ), '.' ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- filtro di OLOlang, letto com'è.
        $dati['lingua_dominio'] = false !== strpos( $dominio, '.' ) ? $dominio : '';
        if ( defined( 'COOKIEPATH' ) && COOKIEPATH && '/' !== COOKIEPATH ) {
            $dati['lingua_copia'] = [ (string) COOKIEPATH, ( defined( 'COOKIE_DOMAIN' ) && COOKIE_DOMAIN ) ? (string) COOKIE_DOMAIN : '' ];
        }
        return $dati;
    }

    /** Le lingue che hanno l'indirizzo ?lang=xx e il cookie olo_lang ([] senza OLOlang o con indirizzi di un altro tipo). */
    public static function lingue_per_indirizzo() {
        $dati = self::dati_lingue();
        return $dati['lingua_url'] ? $dati['lingue'] : [];
    }

    /** Impronta dei dati delle lingue; '' senza OLOlang, come l'opzione che non c'è ancora. */
    private static function impronta_lingue( array $dati ) {
        return $dati['lingue'] ? md5( (string) wp_json_encode( $dati ) ) : '';
    }

    /**
     * Riscrive la configurazione del drop-in quando le lingue non sono più quelle scritte: una lingua accesa o spenta,
     * OLOlang attivata o disattivata, il dominio del cookie cambiato, anche da WP-CLI o con un ripristino. Si guarda a
     * ogni richiesta che arriva a WordPress (un confronto fra due stringhe) invece di inseguire ogni modo di cambiarle.
     * Le pagine si svuotano: selettore e hreflang elencano le lingue di prima.
     */
    public static function allinea_lingue() {
        if ( ! self::is_enabled() || self::impronta_lingue( self::dati_lingue() ) === (string) get_option( self::LINGUE_OPT, '' ) ) {
            return;
        }
        if ( self::write_config( true ) ) {
            self::purge_all();
        }
    }

    /**
     * La pagina chiesta con ?lang=xx si può tenere in cache? Solo se OLOlang l'ha fatta in quella lingua e scrive lui
     * il cookie, perché dalla cache lo scrive il drop-in. Nelle demo dei temi no: la lingua resta quella principale e
     * il cookie non si tocca (Olobuild_Demo_Temi::lascia_il_cookie_della_lingua()).
     *
     * @param string $lingua Codice preso dall'indirizzo.
     * @return bool
     */
    public static function lingua_salvabile( $lingua ) {
        return class_exists( 'Olo_Lang_Language' )
            && Olo_Lang_Language::detect_current_lang() === $lingua
            && false !== has_action( 'init', [ 'Olo_Lang_Cache_Integration', 'ensure_cookie' ] );
    }

    private static function cache_dir()     { return WP_CONTENT_DIR . '/cache/olobuild/'; }
    private static function dropin_path()   { return WP_CONTENT_DIR . '/advanced-cache.php'; }
    private static function dropin_source() { return OLOBUILD_PATH . 'includes/cache/advanced-cache.php'; }
    private static function config_path()   { return self::cache_dir() . 'fpc-config.php'; }

    /* ── reazione al cambio impostazioni ───────────────────── */

    public static function on_settings_change( $old, $new ) {
        self::sync();
    }

    public static function on_settings_add( $option, $value ) {
        self::sync();
    }

    /**
     * Allinea drop-in + WP_CACHE + config allo stato del toggle. Idempotente.
     *
     * @return array{ok:bool,reason?:string}
     */
    public static function sync() {
        if ( self::is_enabled() ) {
            $res = self::install_dropin();
            self::ensure_wp_cache( true );
            self::write_config( true );
            self::purge_all();
            return $res;
        }

        // Disattivato: il drop-in resta ma diventa inerte (config enabled=false →
        // passthrough), così un toggle frequente non riscrive wp-config ogni volta.
        // La rimozione vera avviene alla disattivazione del plugin.
        self::write_config( false );
        self::purge_all();
        return [ 'ok' => true ];
    }

    /* ── drop-in ───────────────────────────────────────────── */

    /**
     * Copia il drop-in in wp-content/advanced-cache.php. NON sovrascrive il drop-in
     * di un altro cache plugin (lo riconosce dalla mancanza della nostra firma).
     *
     * @return array{ok:bool,reason?:string}
     */
    public static function install_dropin() {
        $dest = self::dropin_path();
        if ( file_exists( $dest ) ) {
            $head = (string) @file_get_contents( $dest, false, null, 0, 600 );
            if ( strpos( $head, self::DROPIN_SIG ) === false ) {
                return [ 'ok' => false, 'reason' => 'foreign_dropin' ];
            }
        }
        $src = self::dropin_source();
        if ( ! is_readable( $src ) ) {
            return [ 'ok' => false, 'reason' => 'source_missing' ];
        }
        if ( file_exists( $dest ) && md5_file( $dest ) === md5_file( $src ) ) {
            return [ 'ok' => true ];
        }

        // Copia atomica: il drop-in lo include ogni richiesta, e un file letto a metà della
        // scrittura sarebbe un errore di sintassi per quella richiesta.
        $tmp = $dest . '.' . getmypid() . '.tmp';
        if ( ! @copy( $src, $tmp ) ) {
            return [ 'ok' => false, 'reason' => 'copy_failed' ];
        }
        // phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- sostituzione atomica del drop-in (stesso filesystem): WP_Filesystem non garantisce l'atomicità
        if ( ! @rename( $tmp, $dest ) ) {
            wp_delete_file( $tmp );
            return [ 'ok' => false, 'reason' => 'copy_failed' ];
        }
        return [ 'ok' => true ];
    }

    /** Rimuove il drop-in SOLO se è il nostro. */
    public static function uninstall_dropin() {
        $dest = self::dropin_path();
        if ( file_exists( $dest ) ) {
            $head = (string) @file_get_contents( $dest, false, null, 0, 600 );
            if ( strpos( $head, self::DROPIN_SIG ) !== false ) {
                wp_delete_file( $dest );
            }
        }
    }

    /* ── wp-config: define WP_CACHE ────────────────────────── */

    /**
     * Inserisce o rimuove la NOSTRA riga `define('WP_CACHE', true)` in wp-config.php.
     * Non duplica né rimuove un WP_CACHE definito da altri.
     *
     * Nessuna copia su disco: fino alla 1.4.692 prima di ogni modifica restava accanto
     * a wp-config.php un wp-config.php.olo-bak, cioè le credenziali del database e le
     * chiavi in un file che il server web non esegue come PHP e che, senza regole che
     * lo vietino, consegna come testo. Il contenuto di prima resta in memoria: dopo la
     * scrittura il file si rilegge e, se non è quello atteso, si rimette com'era.
     */
    public static function ensure_wp_cache( $on ) {
        $path = self::wp_config_path();
        if ( $path === '' || ! wp_is_writable( $path ) ) {
            return false;
        }
        $src     = (string) file_get_contents( $path );
        $defined = (bool) preg_match( '/define\(\s*[\'"]WP_CACHE[\'"]\s*,/', $src );
        $ok      = true;

        if ( $on ) {
            // Già presente (nostro o dell'host): non si tocca.
            if ( ! $defined ) {
                $line = "/* " . self::WPCONFIG_MARKER . " */ define( 'WP_CACHE', true ); /* /" . self::WPCONFIG_MARKER . " */\n";
                $new  = preg_replace( '/^(<\?php\s*\n)/', '$1' . $line, $src, 1 );
                $ok   = ( $new !== null && $new !== $src ) ? self::write_wp_config( $path, $src, $new ) : false;
            }
        } else {
            // off: rimuovi SOLO la riga marcata da noi.
            $new = self::without_marker_line( $src );
            if ( $new !== $src ) {
                $ok = self::write_wp_config( $path, $src, $new );
            }
        }

        self::remove_wp_config_backup();
        return $ok;
    }

    /**
     * Scrive wp-config.php e controlla il risultato rileggendolo; se non torna rimette
     * il contenuto di prima, tenuto in memoria dal chiamante.
     */
    private static function write_wp_config( $path, $old, $new ) {
        $scritti = @file_put_contents( $path, $new, LOCK_EX );
        clearstatcache( true, $path );
        if ( strlen( $new ) === $scritti && @file_get_contents( $path ) === $new ) {
            return true;
        }
        @file_put_contents( $path, $old, LOCK_EX );
        return false;
    }

    /** Il contenuto di wp-config.php senza la riga marcata OLOBUILD_FPC. */
    private static function without_marker_line( $src ) {
        $marker = preg_quote( self::WPCONFIG_MARKER, '/' );
        $new    = preg_replace( '/\/\* ' . $marker . ' \*\/.*?\/\* \/' . $marker . ' \*\/\n?/s', '', (string) $src );
        return null === $new ? (string) $src : $new;
    }

    /**
     * Toglie il wp-config.php.olo-bak lasciato dalle versioni fino alla 1.4.692, ma solo
     * se è wp-config.php di adesso a meno della riga marcata: la copia fatta prima di
     * aggiungerla o di toglierla. Una copia diversa (wp-config cambiato dopo, o un
     * file salvato a mano con quel nome) resta dov'è.
     */
    private static function remove_wp_config_backup() {
        $path = self::wp_config_path();
        if ( $path === '' || ! file_exists( $path . '.olo-bak' ) ) {
            return;
        }
        $bak = @file_get_contents( $path . '.olo-bak' );
        $cur = @file_get_contents( $path );
        if ( false === $bak || false === $cur ) {
            return;
        }
        if ( self::without_marker_line( $bak ) === self::without_marker_line( $cur ) ) {
            wp_delete_file( $path . '.olo-bak' );
        }
    }

    /** Trova wp-config.php (in ABSPATH o un livello sopra, come fa WordPress). */
    private static function wp_config_path() {
        if ( file_exists( ABSPATH . 'wp-config.php' ) ) {
            return ABSPATH . 'wp-config.php';
        }
        $parent = dirname( ABSPATH ) . '/wp-config.php';
        if ( file_exists( $parent ) && ! file_exists( dirname( ABSPATH ) . '/wp-settings.php' ) ) {
            return $parent;
        }
        return '';
    }

    /* ── configurazione letta dal drop-in ──────────────────── */

    public static function write_config( $enabled ) {
        $dir = self::cache_dir();
        if ( ! is_dir( $dir ) && ! wp_mkdir_p( $dir ) ) {
            return false;
        }

        $o         = get_option( self::OPT, [] );
        $ttl_hours = isset( $o['full_page_ttl'] ) ? max( 1, (int) $o['full_page_ttl'] ) : 8;

        $exclude = [];
        if ( ! empty( $o['full_page_exclude'] ) ) {
            foreach ( preg_split( '/[\r\n]+/', (string) $o['full_page_exclude'] ) as $line ) {
                $line = trim( $line );
                if ( $line !== '' ) {
                    $exclude[] = $line;
                }
            }
        }

        $salt = get_option( self::SALT_OPT );
        if ( ! $salt ) {
            $salt = wp_generate_password( 24, false );
            update_option( self::SALT_OPT, $salt, false );
        }

        $lingue = self::dati_lingue();
        $cfg    = [
            'enabled'     => (bool) $enabled,
            'ttl'         => $ttl_hours * HOUR_IN_SECONDS,
            'vary_device' => true,
            'exclude_uri' => $exclude,
            'salt'        => (string) $salt,
        ] + $lingue;

        if ( ! file_exists( $dir . 'index.html' ) ) {
            @file_put_contents( $dir . 'index.html', '' );
        }

        // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_var_export -- var_export() serializza l'array di config in un file PHP valido (config del drop-in), non è codice di debug
        $php = "<?php\n// Generato da Olobuild_FullPage_Cache: non modificare a mano.\nreturn " . var_export( $cfg, true ) . ";\n";

        // Sostituzione atomica: dalla 1.4.1543 la configurazione può cambiare mentre il sito è visitato, e il drop-in la
        // include a ogni richiesta (letta a metà sarebbe un errore di sintassi). Il file di passaggio finisce in .php:
        // contiene il salt e, se restasse, il server lo eseguirebbe invece di consegnarlo come testo.
        $dest = self::config_path();
        $tmp  = $dir . 'fpc-config.' . getmypid() . '.php';
        if ( strlen( $php ) !== @file_put_contents( $tmp, $php, LOCK_EX ) ) {
            wp_delete_file( $tmp );
            return false;
        }
        // phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- sostituzione atomica (stesso filesystem): WP_Filesystem non garantisce l'atomicità
        if ( ! @rename( $tmp, $dest ) ) {
            wp_delete_file( $tmp );
            return false;
        }
        if ( function_exists( 'opcache_invalidate' ) ) {
            @opcache_invalidate( $dest, true ); // senza, la copia compilata può restare quella di prima
        }
        update_option( self::LINGUE_OPT, self::impronta_lingue( $lingue ), true );
        return true;
    }

    /* ── invalidazione ─────────────────────────────────────── */

    public static function purge_all() {
        $dir = self::cache_dir();
        if ( ! is_dir( $dir ) ) {
            return 0;
        }
        $n = 0;
        foreach ( (array) glob( $dir . '*.html' ) as $f ) {
            if ( 'index.html' === basename( $f ) ) {
                continue; // segnaposto contro l'elenco della cartella, non una pagina
            }
            wp_delete_file( $f );
            if ( ! file_exists( $f ) ) {
                $n++;
            }
        }
        // le copie compresse in gzip accanto alle pagine (drop-in, dalla 1.4.1340)
        foreach ( (array) glob( $dir . '*.html.gz' ) as $f ) {
            wp_delete_file( $f );
        }
        update_option( 'olo_fpc_last_purge', time(), false );
        // «Riprepara le pagine»: se è accesa, le pagine principali si rifanno da sole in sottofondo.
        if ( class_exists( 'Olobuild_Ripreparazione' ) ) {
            Olobuild_Ripreparazione::svuotata();
        }
        return $n;
    }

    /**
     * Lo stato vero della cache a pagina intera, per la scheda Performance: se è
     * accesa ma non lavora dice perché (un altro plugin di cache ha già il suo
     * advanced-cache.php, wp-config.php non scrivibile, drop-in mancante), quante
     * pagine ci sono e quando è stata svuotata l'ultima volta.
     *
     * @return array{attiva:bool,motivo:string,pagine:int,byte:int,ultimo:int,lingue:int,ripresa:array}
     */
    public static function stato() {
        $head = file_exists( self::dropin_path() ) ? (string) @file_get_contents( self::dropin_path(), false, null, 0, 600 ) : '';
        $mot  = '';
        if ( self::is_enabled() ) {
            if ( '' !== $head && false === strpos( $head, self::DROPIN_SIG ) ) {
                $mot = 'foreign_dropin';
            } elseif ( '' === $head ) {
                $mot = 'dropin_missing';
            } elseif ( ! ( defined( 'WP_CACHE' ) && WP_CACHE ) ) {
                // WP_CACHE si legge all'avvio della richiesta: appena acceso l'interruttore la riga è
                // già in wp-config.php ma vale dalla richiesta dopo. Prima la risposta dell'interruttore
                // diceva «wp-config.php non è scrivibile» proprio mentre l'aveva appena scritto (22 nov
                // 2026, olotheme.com). Avvisa solo se nel file la riga non c'è davvero.
                $cfg = self::wp_config_path();
                $src = '' !== $cfg ? (string) @file_get_contents( $cfg ) : '';
                // senza i commenti: la nostra riga ha «/* OLOBUILD_FPC */» davanti, una riga «// define(…)» non vale
                $src = (string) preg_replace( [ '#/\*.*?\*/#s', '#(^|\s)(//|\#)[^\n]*#' ], ' ', $src );
                if ( ! preg_match( '/define\(\s*[\'"]WP_CACHE[\'"]\s*,\s*true\s*\)/i', $src ) ) {
                    $mot = ( '' !== $cfg && wp_is_writable( $cfg ) ) ? 'wp_cache_missing' : 'wp_cache_off';
                }
            }
        }
        $o   = get_option( self::OPT, [] );
        $ttl = max( 1, (int) ( is_array( $o ) ? ( $o['full_page_ttl'] ?? 8 ) : 8 ) ) * HOUR_IN_SECONDS;
        $n   = 0;
        $b   = 0;
        foreach ( (array) glob( self::cache_dir() . '*.html' ) as $f ) {
            if ( 'index.html' === basename( $f ) ) {
                continue;
            }
            $b += (int) filesize( $f );
            if ( time() - (int) filemtime( $f ) < $ttl ) {
                $n++;
            }
        }
        return [
            'attiva' => self::is_enabled() && '' === $mot,
            'motivo' => $mot,
            'pagine' => $n,
            'byte'   => $b,
            'ultimo' => (int) get_option( 'olo_fpc_last_purge', 0 ),
            'lingue'  => count( self::dati_lingue()['lingue'] ),
            'ripresa' => class_exists( 'Olobuild_Ripreparazione' ) ? Olobuild_Ripreparazione::stato() : [ 'stato' => '' ],
        ];
    }

    /** @var bool Pulizia già prenotata per questa richiesta. */
    private static $in_coda = false;

    /**
     * Svuota la cache a fine richiesta, una volta sola anche se gli avvisi sono molti.
     */
    public static function purge_soon() {
        if ( self::$in_coda ) {
            return;
        }
        self::$in_coda = true;
        if ( did_action( 'shutdown' ) ) {
            self::purge_all();
            return;
        }
        add_action( 'shutdown', [ __CLASS__, 'purge_all' ], 20 );
    }

    public static function on_option_changed( $name ) {
        if ( 0 === strpos( (string) $name, 'olobuild_active_' ) ) {
            self::purge_soon();
        }
    }

    public static function on_save_post( $post_id, $post ) {
        if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
            return;
        }
        if ( is_object( $post ) && isset( $post->post_status ) && $post->post_status === 'auto-draft' ) {
            return;
        }
        self::purge_soon();
    }

    /* ── ciclo di vita del plugin ──────────────────────────── */

    public static function on_plugin_activate() {
        if ( self::is_enabled() ) {
            self::sync();
        }
    }

    public static function on_plugin_deactivate() {
        self::uninstall_dropin();
        self::ensure_wp_cache( false );
        self::write_config( false );
        self::purge_all();
        if ( class_exists( 'Olobuild_Ripreparazione' ) ) {
            Olobuild_Ripreparazione::ferma();
        }
    }
}
