<?php
/**
 * Olobuild_Spettacoli — gli spettacoli del sito: si scrivono una volta, li legge tutto il sito.
 *
 * Un tipo di contenuto di WordPress (olo_spettacolo, menu «Spettacoli»). Ogni spettacolo ha titolo, autore e
 * compagnia, genere, data e ora (e la data di fine se resta in scena più giorni), orari, luogo, durata, prezzo,
 * disponibilità, etichette, l'incontro col pubblico, la descrizione breve (l'estratto), il testo lungo (l'editor),
 * la foto (l'immagine in evidenza) e i link. Li leggono:
 *  - la tile Cartellone con «Appuntamenti da: Spettacoli del sito», in ogni sua copia (voci_per_cartellone());
 *  - la pagina di ogni spettacolo (/spettacoli/<titolo>/): il template singolo del tipo, scelto come per gli altri
 *    tipi (opzione olobuild_active_single_olo_spettacolo, Olobuild_Single_Integration), coi campi della sorgente
 *    dinamica «Spettacolo» (campo(): fulmine e segnaposto {spettacolo:…}).
 * Le demo dei temi non toccano il database: lì il Cartellone mostra le voci della tile e la pagina di uno
 * spettacolo si disegna con la voce del tema (imposta_demo()). Importando un tema, le voci dei suoi Cartelloni
 * diventano spettacoli (raccogli() + semina()), se il sito non ne ha già.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Olobuild_Spettacoli {

    const TIPO = 'olo_spettacolo';

    /** Prefisso dei campi: col trattino basso non compaiono fra i Campi personalizzati. */
    const META = '_olo_sp_';

    /** I campi di uno spettacolo, come le voci della tile Cartellone (titolo e descrizione stanno nel post). */
    const CAMPI = [ 'sottotitolo', 'genere', 'data', 'ora', 'data_fine', 'orari', 'luogo', 'durata', 'prezzo', 'stato', 'etichette', 'incontro', 'link_biglietti', 'link_info', 'immagine' ];

    /** Stati della disponibilità, gli stessi del Cartellone. */
    const STATI = [ 'ultimi', 'esaurito', 'annullato', 'gratuito', 'prenotazione', 'rinviato' ];

    /** Il menu «Spettacoli» compare dal primo spettacolo (o da quando un tema li ha portati) e poi resta. */
    const OPZIONE_MENU = 'olobuild_spettacoli_menu';

    /** Indirizzo con cui sono state scritte le regole di riscrittura: se cambia (filtro olobuild_spettacoli_slug), si riscrivono. */
    const OPZIONE_REGOLE = 'olobuild_spettacoli_regole';

    /** @var array|null La voce della demo in corso (la pagina di uno spettacolo nella demo di un tema). */
    private static $demo = null;

    /** @var array|null Gli spettacoli pubblicati, come voci del Cartellone, per questa richiesta. */
    private static $voci = null;

    /** Il nome del tipo scelto in Impostazioni › Tipi di contenuto: [ 'nome', 'singolare', 'indirizzo' ] (vuoti = Spettacoli). */
    const OPZIONE_NOMI = 'olobuild_spettacoli_nomi';

    public static function avvia() {
        add_filter( 'olobuild_tipi_di_sistema', [ __CLASS__, 'tipo_redazione' ] );
        add_action( 'init', [ __CLASS__, 'registra' ] );
        add_action( 'wp_loaded', [ __CLASS__, 'regole' ] );
        add_action( 'rest_api_init', [ __CLASS__, 'rotte' ] );
        add_filter( 'rest_pre_serve_request', [ __CLASS__, 'servi_calendario' ], 10, 3 );
        add_action( 'save_post_' . self::TIPO, [ __CLASS__, 'salva' ], 10, 2 );
        if ( is_admin() ) {
            add_action( 'add_meta_boxes_' . self::TIPO, [ __CLASS__, 'riquadri' ] );
            add_filter( 'enter_title_here', [ __CLASS__, 'segnaposto_titolo' ], 10, 2 );
            add_filter( 'manage_' . self::TIPO . '_posts_columns', [ __CLASS__, 'colonne' ] );
            add_action( 'manage_' . self::TIPO . '_posts_custom_column', [ __CLASS__, 'cella' ], 10, 2 );
            add_filter( 'manage_edit-' . self::TIPO . '_sortable_columns', [ __CLASS__, 'ordinabili' ] );
            add_action( 'pre_get_posts', [ __CLASS__, 'ordine_elenco' ] );
            add_action( 'admin_notices', [ __CLASS__, 'avvisi' ] );
        }
    }

    /**
     * Il pezzo d'indirizzo delle pagine degli spettacoli (/spettacoli/<titolo>/). Fisso, non tradotto: cambiando lingua
     * al sito gli indirizzi già condivisi non cambiano. Si può cambiare col filtro olobuild_spettacoli_slug.
     */
    public static function base() {
        $scelto = self::nomi()['indirizzo'];
        $b      = sanitize_title( (string) apply_filters( 'olobuild_spettacoli_slug', '' !== $scelto ? $scelto : 'spettacoli' ) );
        return '' !== $b ? $b : 'spettacoli';
    }

    /** Il nome scelto per il tipo (un coro li chiama Concerti, un cinema Film): [ 'nome', 'singolare', 'indirizzo' ]. */
    public static function nomi() {
        $o = get_option( self::OPZIONE_NOMI, [] );
        $o = is_array( $o ) ? $o : [];
        return [
            'nome'      => (string) ( $o['nome'] ?? '' ),
            'singolare' => (string) ( $o['singolare'] ?? '' ),
            'indirizzo' => (string) ( $o['indirizzo'] ?? '' ),
        ];
    }

    /** Salva il nome scelto (dalle Impostazioni); un indirizzo nuovo riscrive le regole al prossimo caricamento. */
    public static function salva_nomi( $in ) {
        $in    = is_array( $in ) ? $in : [];
        $testo = static function ( $v ) {
            return mb_substr( sanitize_text_field( is_scalar( $v ) ? (string) $v : '' ), 0, 40 );
        };
        $nome      = $testo( $in['nome'] ?? '' );
        $singolare = $testo( $in['singolare'] ?? '' );
        $nomi      = [
            'nome'      => $nome,
            'singolare' => '' !== $singolare ? $singolare : $nome,
            'indirizzo' => substr( sanitize_title( (string) ( $in['indirizzo'] ?? '' ) ), 0, 40 ),
        ];
        if ( '' === $nomi['nome'] && '' === $nomi['indirizzo'] ) {
            delete_option( self::OPZIONE_NOMI );
        } else {
            update_option( self::OPZIONE_NOMI, $nomi );
        }
        return self::nomi();
    }

    /** Le etichette del tipo: quelle degli spettacoli, o costruite dal nome scelto (senza articoli, valgono per ogni nome). */
    private static function etichette() {
        $n = self::nomi();
        if ( '' === $n['nome'] ) {
            return [
                'name'                  => __( 'Spettacoli', 'olobuilder' ),
                'singular_name'         => __( 'Spettacolo', 'olobuilder' ),
                'menu_name'             => __( 'Spettacoli', 'olobuilder' ),
                'all_items'             => __( 'Tutti gli spettacoli', 'olobuilder' ),
                'add_new'               => __( 'Aggiungi spettacolo', 'olobuilder' ),
                'add_new_item'          => __( 'Aggiungi uno spettacolo', 'olobuilder' ),
                'edit_item'             => __( 'Modifica lo spettacolo', 'olobuilder' ),
                'new_item'              => __( 'Nuovo spettacolo', 'olobuilder' ),
                'view_item'             => __( 'Vedi lo spettacolo', 'olobuilder' ),
                'view_items'            => __( 'Vedi gli spettacoli', 'olobuilder' ),
                'search_items'          => __( 'Cerca negli spettacoli', 'olobuilder' ),
                'not_found'             => __( 'Nessuno spettacolo.', 'olobuilder' ),
                'not_found_in_trash'    => __( 'Nessuno spettacolo nel cestino.', 'olobuilder' ),
                'featured_image'        => __( 'Foto dello spettacolo', 'olobuilder' ),
                'set_featured_image'    => __( 'Scegli la foto', 'olobuilder' ),
                'remove_featured_image' => __( 'Togli la foto', 'olobuilder' ),
                'use_featured_image'    => __( 'Usa come foto dello spettacolo', 'olobuilder' ),
                'item_published'        => __( 'Spettacolo pubblicato.', 'olobuilder' ),
                'item_updated'          => __( 'Spettacolo aggiornato.', 'olobuilder' ),
            ];
        }
        $plurale = $n['nome'];
        $uno     = $n['singolare'];
        return [
            'name'                  => $plurale,
            'singular_name'         => $uno,
            'menu_name'             => $plurale,
            'all_items'             => $plurale,
            'add_new'               => __( 'Aggiungi', 'olobuilder' ),
            /* translators: %s: il nome singolare scelto per gli spettacoli (Concerto, Film) */
            'add_new_item'          => sprintf( __( 'Aggiungi: %s', 'olobuilder' ), $uno ),
            /* translators: %s: il nome singolare scelto per gli spettacoli */
            'edit_item'             => sprintf( __( 'Modifica: %s', 'olobuilder' ), $uno ),
            /* translators: %s: il nome singolare scelto per gli spettacoli */
            'new_item'              => sprintf( __( 'Aggiungi: %s', 'olobuilder' ), $uno ),
            /* translators: %s: il nome singolare scelto per gli spettacoli */
            'view_item'             => sprintf( __( 'Vedi: %s', 'olobuilder' ), $uno ),
            /* translators: %s: il nome plurale scelto per gli spettacoli */
            'view_items'            => sprintf( __( 'Vedi: %s', 'olobuilder' ), $plurale ),
            /* translators: %s: il nome plurale scelto per gli spettacoli */
            'search_items'          => sprintf( __( 'Cerca: %s', 'olobuilder' ), $plurale ),
            'not_found'             => __( 'Nessun risultato.', 'olobuilder' ),
            'not_found_in_trash'    => __( 'Nessun risultato nel cestino.', 'olobuilder' ),
            'featured_image'        => __( 'Foto o locandina', 'olobuilder' ),
            'set_featured_image'    => __( 'Scegli la foto', 'olobuilder' ),
            'remove_featured_image' => __( 'Togli la foto', 'olobuilder' ),
            'use_featured_image'    => __( 'Usa come foto', 'olobuilder' ),
            'item_published'        => __( 'Pubblicato.', 'olobuilder' ),
            'item_updated'          => __( 'Aggiornato.', 'olobuilder' ),
        ];
    }

    /**
     * Gli spettacoli nella Redazione di OLObuild: un tipo «di sistema» che registra questo modulo (proprio), coi campi
     * della scheda nelle stesse chiavi di sempre (_olo_sp_*). Solo sui siti che hanno (o hanno avuto) uno spettacolo,
     * come il menu.
     */
    public static function tipo_redazione( $tipi ) {
        if ( ! self::menu_visibile() ) {
            return $tipi;
        }
        $m      = self::META;
        $stati  = [];
        foreach ( self::stati() as $k => $nome ) {
            $stati[] = $k . '|' . $nome;
        }
        $n      = self::nomi();
        $tipi[] = [
            'chiave'    => self::TIPO,
            'nome'      => '' !== $n['nome'] ? $n['nome'] : __( 'Spettacoli', 'olobuilder' ),
            'singolare' => '' !== $n['singolare'] ? $n['singolare'] : __( 'Spettacolo', 'olobuilder' ),
            'indirizzo' => self::base(),
            'archivio'  => false,
            'editor'    => 'semplice',
            'estratto'  => true,
            'immagine'  => true,
            'proprio'   => true,
            'campi'     => [
                [ 'chiave' => $m . 'sottotitolo', 'etichetta' => __( 'Autore, compagnia, interpreti', 'olobuilder' ), 'tipo' => 'testo' ],
                [ 'chiave' => $m . 'genere', 'etichetta' => __( 'Genere', 'olobuilder' ), 'tipo' => 'testo', 'larghezza' => 'meta' ],
                [ 'chiave' => $m . 'luogo', 'etichetta' => __( 'Luogo', 'olobuilder' ), 'tipo' => 'testo', 'larghezza' => 'meta' ],
                [ 'chiave' => $m . 'data', 'etichetta' => __( 'Data', 'olobuilder' ), 'tipo' => 'data', 'larghezza' => 'terzo' ],
                [ 'chiave' => $m . 'ora', 'etichetta' => __( 'Ora', 'olobuilder' ), 'tipo' => 'ora', 'larghezza' => 'terzo' ],
                [ 'chiave' => $m . 'data_fine', 'etichetta' => __( 'Fino al', 'olobuilder' ), 'tipo' => 'data', 'larghezza' => 'terzo', 'dopo' => $m . 'data' ],
                [ 'chiave' => $m . 'orari', 'etichetta' => __( 'Orari', 'olobuilder' ), 'tipo' => 'testo' ],
                [ 'chiave' => $m . 'durata', 'etichetta' => __( 'Durata', 'olobuilder' ), 'tipo' => 'testo', 'larghezza' => 'terzo' ],
                [ 'chiave' => $m . 'prezzo', 'etichetta' => __( 'Prezzo', 'olobuilder' ), 'tipo' => 'testo', 'larghezza' => 'terzo' ],
                [ 'chiave' => $m . 'stato', 'etichetta' => __( 'Disponibilità', 'olobuilder' ), 'tipo' => 'scelta', 'larghezza' => 'terzo', 'opzioni' => implode( "\n", $stati ) ],
                [ 'chiave' => $m . 'etichette', 'etichetta' => __( 'Etichette', 'olobuilder' ), 'tipo' => 'testo' ],
                [ 'chiave' => $m . 'incontro', 'etichetta' => __( 'Incontro col pubblico', 'olobuilder' ), 'tipo' => 'testo' ],
                [ 'chiave' => $m . 'link_biglietti', 'etichetta' => __( 'Link dei biglietti', 'olobuilder' ), 'tipo' => 'link', 'larghezza' => 'meta' ],
                [ 'chiave' => $m . 'link_info', 'etichetta' => __( 'Link della scheda', 'olobuilder' ), 'tipo' => 'link', 'larghezza' => 'meta',
                    'aiuto' => __( 'Vuoto: la pagina dello spettacolo', 'olobuilder' ) ],
            ],
        ];
        return $tipi;
    }

    public static function registra() {
        register_post_type( self::TIPO, [
            'labels'            => self::etichette(),
            'public'            => true,
            'show_ui'           => true,
            'show_in_menu'      => self::menu_visibile(),
            'show_in_nav_menus' => true,
            'menu_position'     => 21,
            'menu_icon'         => 'dashicons-tickets-alt',
            // Il riassunto è la «Descrizione breve» del riquadro dello spettacolo (il riquadro di WordPress si toglie):
            // il supporto serve alla Redazione, che lo scrive come per gli altri tipi.
            'supports'          => [ 'title', 'editor', 'thumbnail', 'revisions', 'excerpt' ],
            'has_archive'       => false,
            'rewrite'           => [ 'slug' => self::base(), 'with_front' => false ],
            // Niente editor a blocchi: titolo, testo lungo, foto e la scheda dei dettagli, come una scheda di sala.
            'show_in_rest'      => false,
        ] );
    }

    /**
     * Le regole di riscrittura si riscrivono una volta sola, quando il tipo nasce o il suo indirizzo cambia. Su
     * wp_loaded, dopo che tutti i plugin hanno registrato i loro tipi: a init le loro pagine sparirebbero.
     */
    public static function regole() {
        $base = self::base();
        if ( get_option( self::OPZIONE_REGOLE ) !== $base ) {
            update_option( self::OPZIONE_REGOLE, $base, false );
            flush_rewrite_rules( false );
        }
    }

    /** Il sito usa gli spettacoli (ne ha o ne ha avuto uno): per le Impostazioni e la Redazione. */
    public static function in_uso() {
        return self::menu_visibile();
    }

    /** Il menu si mostra quando il sito ha (o ha avuto) uno spettacolo: sui siti che non ne usano non ingombra. */
    private static function menu_visibile() {
        if ( get_option( self::OPZIONE_MENU ) ) {
            return true;
        }
        if ( ! is_admin() ) {
            return false;
        }
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- un SELECT con LIMIT 1 sull'indice type_status_date, solo in bacheca e finché il sito non ha spettacoli
        $c = $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s AND post_status NOT IN ('auto-draft','trash') LIMIT 1", self::TIPO ) );
        if ( $c ) {
            update_option( self::OPZIONE_MENU, 1 );
            return true;
        }
        return false;
    }

    /** Etichette della disponibilità, tradotte (le stesse del Cartellone). */
    public static function stati() {
        return [
            'ultimi'       => __( 'Ultimi posti', 'olobuilder' ),
            'esaurito'     => __( 'Esaurito', 'olobuilder' ),
            'annullato'    => __( 'Annullato', 'olobuilder' ),
            'gratuito'     => __( 'Ingresso libero', 'olobuilder' ),
            'prenotazione' => __( 'Su prenotazione', 'olobuilder' ),
            'rinviato'     => __( 'Rinviato', 'olobuilder' ),
        ];
    }

    /* ── Valori ── */

    /** I campi di uno spettacolo ('' se mancano). */
    public static function valori( $post_id ) {
        $out = [];
        foreach ( self::CAMPI as $k ) {
            $out[ $k ] = (string) get_post_meta( (int) $post_id, self::META . $k, true );
        }
        return $out;
    }

    private static function data_valida( $d ) {
        if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', (string) $d, $m ) ) {
            return false;
        }
        return checkdate( (int) $m[2], (int) $m[3], (int) $m[1] );
    }

    /**
     * Campi puliti e controllati. La data di fine mai prima dell'inizio, né senza inizio. $risolvi (facoltativo)
     * trasforma i link prima di pulirli: all'import, i «{{PAGINA:chiave}}» del tema.
     */
    private static function pulisci( $v, $risolvi = null ) {
        $out = [];
        foreach ( self::CAMPI as $k ) {
            $x = ( isset( $v[ $k ] ) && is_scalar( $v[ $k ] ) ) ? trim( (string) $v[ $k ] ) : '';
            switch ( $k ) {
                case 'data':
                case 'data_fine':
                    $x = self::data_valida( $x ) ? $x : '';
                    break;
                case 'ora':
                    $x = preg_match( '/^([01]?\d|2[0-3]):[0-5]\d$/', $x ) ? $x : '';
                    break;
                case 'stato':
                    $x = in_array( $x, self::STATI, true ) ? $x : '';
                    break;
                case 'link_biglietti':
                case 'link_info':
                case 'immagine':
                    if ( is_callable( $risolvi ) ) {
                        $x = (string) call_user_func( $risolvi, $x );
                    }
                    $x = '' !== $x ? esc_url_raw( $x ) : '';
                    break;
                default:
                    $x = sanitize_text_field( $x );
            }
            $out[ $k ] = $x;
        }
        if ( '' !== $out['data_fine'] && ( '' === $out['data'] || $out['data_fine'] < $out['data'] ) ) {
            $out['data_fine'] = '';
        }
        return $out;
    }

    /** Uno spettacolo come voce del Cartellone (stesse chiavi), più il testo lungo per la sua pagina. */
    private static function voce( $p ) {
        $m   = self::valori( $p->ID );
        $img = get_the_post_thumbnail_url( $p, 'large' );
        return [
            'id'             => 'sp-' . $p->ID,
            'titolo'         => (string) $p->post_title,
            'sottotitolo'    => $m['sottotitolo'],
            'genere'         => $m['genere'],
            'data'           => $m['data'],
            'ora'            => $m['ora'],
            'data_fine'      => $m['data_fine'],
            'orari'          => $m['orari'],
            'luogo'          => $m['luogo'],
            'durata'         => $m['durata'],
            'prezzo'         => $m['prezzo'],
            'stato'          => $m['stato'],
            'etichette'      => $m['etichette'],
            'descrizione'    => (string) $p->post_excerpt,
            'incontro'       => $m['incontro'],
            'immagine'       => $img ? (string) $img : $m['immagine'],
            'link_biglietti' => $m['link_biglietti'],
            'link_info'      => '' !== $m['link_info'] ? $m['link_info'] : (string) get_permalink( $p ),
            'contenuto'      => (string) $p->post_content,
        ];
    }

    /** Gli spettacoli pubblicati, come voci del Cartellone (una sola lettura per richiesta, foto comprese). */
    public static function voci() {
        if ( null === self::$voci ) {
            self::$voci = [];
            $q = new WP_Query( [
                'post_type'      => self::TIPO,
                'post_status'    => 'publish',
                'posts_per_page' => 500,
                'orderby'        => 'date',
                'order'          => 'ASC',
                'no_found_rows'  => true,
            ] );
            update_post_thumbnail_cache( $q );
            foreach ( $q->posts as $p ) {
                self::$voci[] = self::voce( $p );
            }
        }
        return self::$voci;
    }

    /** La richiesta è la demo di un tema? (lì niente database: valgono le voci del tema) */
    public static function in_demo() {
        return class_exists( 'Olobuild_Demo_Temi' ) && Olobuild_Demo_Temi::in_corso();
    }

    /** La demo mostra la pagina di questo spettacolo: i campi dinamici leggono la voce del tema. */
    public static function imposta_demo( $voce ) {
        self::$demo = is_array( $voce ) ? $voce : null;
    }

    /** Id (come voce) dello spettacolo di cui si sta mostrando la pagina, '' altrove. */
    private static function corrente() {
        if ( null !== self::$demo ) {
            return (string) ( self::$demo['id'] ?? '' );
        }
        if ( did_action( 'wp' ) && is_singular( self::TIPO ) ) {
            return 'sp-' . (int) get_queried_object_id();
        }
        return '';
    }

    /**
     * Le voci di un Cartellone con «Spettacoli del sito»: gli spettacoli pubblicati; nelle demo dei temi le voci
     * della tile, ognuna con la pagina dello spettacolo nella demo. Sulla pagina di uno spettacolo, senza lui.
     */
    public static function voci_per_cartellone( $voci_tile ) {
        if ( self::in_demo() ) {
            $voci = [];
            foreach ( (array) $voci_tile as $v ) {
                if ( ! is_array( $v ) ) {
                    continue;
                }
                if ( '' === trim( (string) ( $v['link_info'] ?? '' ) ) ) {
                    $ind = Olobuild_Demo_Temi::indirizzo_spettacolo( (string) ( $v['titolo'] ?? '' ) );
                    if ( '' !== $ind ) {
                        $v['link_info'] = $ind;
                    }
                }
                $voci[] = $v;
            }
        } else {
            $voci = self::voci();
        }
        $corrente = self::corrente();
        if ( '' !== $corrente ) {
            $voci = array_values( array_filter( $voci, static function ( $v ) use ( $corrente ) {
                return (string) ( $v['id'] ?? '' ) !== $corrente;
            } ) );
        }
        return $voci;
    }

    /**
     * Gli spettacoli pubblicati non ancora finiti, dal più vicino (1.4.1513: «Solo quelli in arrivo» della Sorgente
     * dinamica, per esempio la slide del prossimo spettacolo nel Pro Slider). La fine si conta come nel Cartellone:
     * l'ultimo giorno della tenitura a fine giornata, o l'inizio più la durata (3 ore se non c'è). La pagina in cache
     * scade quando il primo di quelli trovati finisce, perché lì l'elenco cambia; uno spettacolo salvato la svuota già.
     *
     * @param int $quanti Quanti al massimo.
     * @return WP_Post[]
     */
    public static function in_arrivo( $quanti ) {
        $quanti = max( 1, (int) $quanti );
        // In SQL una prima scrematura larga (da ieri: uno spettacolo di ieri sera può finire dopo mezzanotte), poi l'ora vera.
        $q = new WP_Query( [
            'post_type'      => self::TIPO,
            'post_status'    => 'publish',
            'posts_per_page' => 200,
            'no_found_rows'  => true,
            'meta_query'     => [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- solo gli spettacoli di oggi in poi, volume limitato
                'relation' => 'OR',
                [ 'key' => self::META . 'data', 'value' => wp_date( 'Y-m-d', time() - DAY_IN_SECONDS ), 'compare' => '>=' ],
                [ 'key' => self::META . 'data_fine', 'value' => wp_date( 'Y-m-d' ), 'compare' => '>=' ],
            ],
        ] );
        $adesso = time();
        $lista  = [];
        foreach ( $q->posts as $p ) {
            $m  = self::valori( $p->ID );
            $ts = self::istante( $m['data'], $m['ora'] );
            if ( null === $ts ) {
                continue;
            }
            $fine_d = self::istante( $m['data_fine'], '23:59' );
            $durata = class_exists( 'Olobuild_Cartellone_Tile' ) ? Olobuild_Cartellone_Tile::minuti( $m['durata'] ) : 0;
            $fine   = ( null !== $fine_d && $fine_d > $ts ) ? $fine_d : $ts + 60 * ( $durata > 0 ? $durata : 180 );
            if ( $fine >= $adesso ) {
                $lista[] = [ 'p' => $p, 'ts' => $ts, 'fine' => $fine ];
            }
        }
        usort( $lista, static function ( $a, $b ) {
            return [ $a['ts'], $a['p']->ID ] <=> [ $b['ts'], $b['p']->ID ];
        } );
        $lista = array_slice( $lista, 0, $quanti );
        if ( $lista && class_exists( 'Olobuild_FullPage_Cache' ) ) {
            Olobuild_FullPage_Cache::scade_alle( min( array_column( $lista, 'fine' ) ), 'spettacoli in arrivo' );
        }
        $q->posts = array_column( $lista, 'p' );
        update_post_thumbnail_cache( $q ); // le foto in evidenza dei soli trovati, in una lettura
        return $q->posts;
    }

    /** @var array|null I numeri della stagione per questa richiesta (stagione()). */
    private static $stagione = null;

    /**
     * I numeri della stagione, per i campi dinamici {{stagione_anno}}, {{stagione_appuntamenti}} e {{stagione_periodo}}
     * dell'editor di testo (1.4.1514): «2026», «18 appuntamenti», «dal 18 luglio all’11 dicembre». La stagione è l'anno
     * del prossimo spettacolo; finiti quelli dell'anno, resta l'anno dell'ultimo andato in scena finché non se ne
     * aggiunge uno nuovo. Contano gli spettacoli pubblicati con la data in quell'anno. La pagina in cache scade col
     * prossimo spettacolo (in_arrivo()), e uno spettacolo salvato la svuota.
     *
     * @param string $campo anno | appuntamenti | periodo
     * @return string '' senza spettacoli.
     */
    public static function stagione( $campo ) {
        if ( null === self::$stagione ) {
            self::$stagione = [ 'anno' => '', 'appuntamenti' => '', 'periodo' => '' ];
            $date  = [];
            $prossimo = self::in_arrivo( 1 );
            foreach ( self::voci() as $v ) {
                if ( self::data_valida( $v['data'] ) ) {
                    $date[] = [ $v['data'], self::data_valida( $v['data_fine'] ) && $v['data_fine'] > $v['data'] ? $v['data_fine'] : $v['data'] ];
                }
            }
            if ( $date ) {
                if ( $prossimo ) {
                    $anno = substr( (string) get_post_meta( $prossimo[0]->ID, self::META . 'data', true ), 0, 4 );
                } else {
                    $oggi  = wp_date( 'Y-m-d' );
                    $prima = array_filter( array_column( $date, 0 ), static function ( $d ) use ( $oggi ) {
                        return $d <= $oggi;
                    } );
                    $anno  = substr( $prima ? max( $prima ) : min( array_column( $date, 0 ) ), 0, 4 );
                }
                $dell_anno = array_values( array_filter( $date, static function ( $d ) use ( $anno ) {
                    return 0 === strpos( $d[0], $anno . '-' );
                } ) );
                $n = count( $dell_anno );
                if ( $n ) {
                    $da = self::istante( min( array_column( $dell_anno, 0 ) ), '12:00' );
                    $a  = self::istante( max( array_column( $dell_anno, 1 ) ), '12:00' );
                    // giorno e mese restano sulla stessa riga («all’11 / dicembre» andava a capo)
                    $unito = static function ( $t ) {
                        return str_replace( ' ', "\u{00A0}", $t );
                    };
                    self::$stagione = [
                        'anno'         => $anno,
                        /* translators: %d: number of shows (2 or more) */
                        'appuntamenti' => 1 === $n ? __( '1 appuntamento', 'olobuilder' ) : sprintf( __( '%d appuntamenti', 'olobuilder' ), $n ),
                        'periodo'      => wp_date( 'Y-m-d', $da ) === wp_date( 'Y-m-d', $a )
                            /* translators: %s: day and month */
                            ? sprintf( __( 'il %s', 'olobuilder' ), $unito( self::a_parole( 'j F', $da ) ) )
                            /* translators: 1: first day, 2: last day */
                            : self::elidi( sprintf( __( 'dal %1$s al %2$s', 'olobuilder' ), $unito( self::a_parole( wp_date( 'm', $da ) === wp_date( 'm', $a ) ? 'j' : 'j F', $da ) ), $unito( self::a_parole( 'j F', $a ) ) ) ),
                    ];
                }
            }
        }
        return (string) ( self::$stagione[ $campo ] ?? '' );
    }

    /* ── Campi dinamici (sorgente «Spettacolo»: fulmine e segnaposto {spettacolo:campo}) ── */

    /** I campi offerti dal fulmine. Nomi in italiano come le altre sorgenti: li traduce l'inspector. */
    public static function campi_dinamici() {
        return [
            [ 'key' => 'titolo',         'label' => 'Titolo',                        'type' => 'text' ],
            [ 'key' => 'sottotitolo',    'label' => 'Autore, compagnia, interpreti', 'type' => 'text' ],
            [ 'key' => 'genere',         'label' => 'Genere',                        'type' => 'text' ],
            [ 'key' => 'occhiello',      'label' => 'Genere e date',                 'type' => 'text' ],
            [ 'key' => 'periodo',        'label' => 'Date',                          'type' => 'text' ],
            [ 'key' => 'quando',         'label' => 'Date e orari',                  'type' => 'text' ],
            [ 'key' => 'data_lunga',     'label' => 'Data a parole',                 'type' => 'text' ],
            [ 'key' => 'data_breve',     'label' => 'Data breve',                    'type' => 'text' ],
            // Le parti della data, per un foglio di calendario (1.4.1513): «6», «dicembre», «domenica · ore 14:30».
            [ 'key' => 'giorno',         'label' => 'Giorno del mese',               'type' => 'text' ],
            [ 'key' => 'mese',           'label' => 'Mese',                          'type' => 'text' ],
            [ 'key' => 'giorno_ora',     'label' => 'Giorno della settimana e ora',  'type' => 'text' ],
            // L'anno dello spettacolo (1.4.1515): «La stagione {spettacolo:anno}» nella sua pagina.
            [ 'key' => 'anno',           'label' => 'Anno',                          'type' => 'text' ],
            [ 'key' => 'ora',            'label' => 'Ora',                           'type' => 'text' ],
            [ 'key' => 'orari',          'label' => 'Orari',                         'type' => 'text' ],
            [ 'key' => 'luogo',          'label' => 'Luogo',                         'type' => 'text' ],
            [ 'key' => 'durata',         'label' => 'Durata',                        'type' => 'text' ],
            [ 'key' => 'prezzo',         'label' => 'Prezzo',                        'type' => 'text' ],
            [ 'key' => 'stato',          'label' => 'Disponibilità',                 'type' => 'text' ],
            [ 'key' => 'ingresso',       'label' => 'Prezzo e disponibilità',        'type' => 'text' ],
            [ 'key' => 'etichette',      'label' => 'Etichette',                     'type' => 'text' ],
            [ 'key' => 'incontro',       'label' => 'Incontro col pubblico',         'type' => 'text' ],
            [ 'key' => 'descrizione',    'label' => 'Descrizione breve',             'type' => 'text' ],
            [ 'key' => 'contenuto',      'label' => 'Testo lungo',                   'type' => 'html' ],
            [ 'key' => 'immagine',       'label' => 'Foto dello spettacolo',         'type' => 'image' ],
            [ 'key' => 'link_biglietti', 'label' => 'Link dei biglietti',            'type' => 'url' ],
            [ 'key' => 'cta_biglietti',  'label' => 'Testo del pulsante dei biglietti', 'type' => 'text' ],
            [ 'key' => 'link_info',      'label' => 'Link della scheda',             'type' => 'url' ],
        ];
    }

    /** Timestamp di data + ora nel fuso del sito (null se la data non è valida), come nel Cartellone. */
    private static function istante( $data, $ora ) {
        if ( ! self::data_valida( $data ) ) {
            return null;
        }
        $ora = trim( (string) $ora );
        if ( ! preg_match( '/^\d{1,2}:\d{2}$/', $ora ) ) {
            $ora = '00:00';
        }
        $d = DateTime::createFromFormat( 'Y-m-d H:i', $data . ' ' . $ora, wp_timezone() );
        return $d ? $d->getTimestamp() : null;
    }

    /** Data a parole nella lingua del sito, minuscola dove mesi e giorni si scrivono minuscoli (come nel Cartellone). */
    private static function a_parole( $formato, $ts ) {
        $t   = wp_date( $formato, $ts );
        $loc = strtolower( substr( (string) determine_locale(), 0, 2 ) );
        if ( in_array( $loc, [ 'it', 'es', 'fr', 'pt', 'ca', 'ro', 'nl', 'pl', 'cs', 'sk', 'sv', 'da', 'nb', 'nn', 'fi', 'hu', 'hr', 'sl', 'gl', 'eu' ], true ) ) {
            $t = function_exists( 'mb_strtolower' ) ? mb_strtolower( $t, 'UTF-8' ) : strtolower( $t );
        }
        return $t;
    }

    /** In italiano davanti a 1, 8 e 11 (uno, otto, undici) «dal» e «al» si elidono: «dal 6 all’8 novembre». */
    private static function elidi( $t ) {
        return 'it' === strtolower( substr( (string) determine_locale(), 0, 2 ) ) ? preg_replace( '/\b(d?al) (1|8|11)(?!\d)/u', '$1l’$2', $t ) : $t;
    }

    /** «sabato 24 ottobre 2026», o «dal 24 ottobre al 3 novembre 2026» per chi resta in scena più giorni. */
    private static function periodo( $v ) {
        $ts = self::istante( $v['data'] ?? '', $v['ora'] ?? '' );
        if ( null === $ts ) {
            return '';
        }
        $fine = self::istante( $v['data_fine'] ?? '', '12:00' );
        if ( null !== $fine && $fine > $ts ) {
            // stesso mese: «dal 24 al 25 ottobre 2026»; stesso anno: «dal 24 ottobre al 3 novembre 2026»
            $da = wp_date( 'Y-m', $ts ) === wp_date( 'Y-m', $fine ) ? 'j' : ( wp_date( 'Y', $ts ) === wp_date( 'Y', $fine ) ? 'j F' : 'j F Y' );
            /* translators: 1: primo giorno, 2: ultimo giorno (anno compreso) */
            return self::elidi( sprintf( __( 'dal %1$s al %2$s', 'olobuilder' ), self::a_parole( $da, $ts ), self::a_parole( 'j F Y', $fine ) ) );
        }
        return self::a_parole( 'l j F Y', $ts );
    }

    private static function unisci( $parti ) {
        return implode( ' · ', array_filter( array_map( 'trim', array_map( 'strval', $parti ) ), 'strlen' ) );
    }

    /**
     * Il testo lungo come WordPress scrive il contenuto di un articolo: link di YouTube o Vimeo su una riga e [embed]
     * incorporati, gallerie, [video] e gli altri shortcode, foto adattive. Senza il filtro the_content, che disegna già
     * la scheda (Olobuild_Single_Integration). Si scrive a tile disegnata (Olobuild_Dynamic_Content::CAMPI_HTML).
     */
    private static function corpo( $c ) {
        static $dentro = false;
        $c = trim( (string) $c );
        if ( '' === $c || $dentro ) {
            return ''; // anche uno shortcode che ridisegnerebbe la scheda dentro il suo stesso testo
        }
        $dentro = true;
        // I video incorporati prendono tutta la colonna, nelle proporzioni che dichiara il servizio.
        $media = static function ( $html ) {
            if ( ! preg_match( '/<iframe\b[^>]*>/i', (string) $html, $m ) ) {
                return $html;
            }
            $w = preg_match( '/\swidth=["\']?(\d+)/i', $m[0], $a ) ? max( 1, (int) $a[1] ) : 16;
            $h = preg_match( '/\sheight=["\']?(\d+)/i', $m[0], $b ) ? max( 1, (int) $b[1] ) : 9;
            return '<div class="olo-articolo-media" style="aspect-ratio:' . $w . '/' . $h . '">' . $html . '</div>';
        };
        add_filter( 'embed_oembed_html', $media, 99 );
        add_filter( 'use_default_gallery_style', '__return_false', 99 );
        try {
            global $wp_embed;
            if ( $wp_embed instanceof WP_Embed ) {
                $c = $wp_embed->run_shortcode( $c );
                $c = $wp_embed->autoembed( $c );
            }
            if ( function_exists( 'has_blocks' ) && has_blocks( $c ) ) {
                $c = do_blocks( $c );
            }
            $c = do_shortcode( shortcode_unautop( wpautop( wptexturize( $c ) ) ) );
            if ( function_exists( 'wp_filter_content_tags' ) ) {
                $c = wp_filter_content_tags( $c, 'the_content' );
            }
            $c = convert_smilies( $c );
        } finally {
            remove_filter( 'embed_oembed_html', $media, 99 );
            remove_filter( 'use_default_gallery_style', '__return_false', 99 );
            $dentro = false;
        }
        // Il segnaposto del testo lungo scritto nel testo stesso resta parola (non lo ripete dentro di sé).
        $c = str_replace( '{spettacolo:contenuto}', '&#123;spettacolo:contenuto&#125;', $c );
        // Una galleria di WordPress con le foto collegate al loro file (link="file") le apre grandi nella lightbox del
        // sito, come la tile Immagine, invece di lasciare la pagina per il solo file (1.4.1499).
        $c = preg_replace_callback( '/<div\b[^>]*\bclass=[\'"](?:[^\'"]*\s)?gallery(?=[\s\'"])[^>]*>/i', static function ( $m ) {
            return false === strpos( $m[0], 'uk-lightbox' ) ? substr( $m[0], 0, -1 ) . ' data-uk-lightbox="animation: fade">' : $m[0];
        }, $c );
        return self::stile_corpo() . '<div class="olo-articolo">' . $c . '</div>';
    }

    /** Foto, video e gallerie nella colonna del testo, gli allineamenti e le didascalie di WordPress: una volta per pagina. */
    private static function stile_corpo() {
        static $fatto = false;
        if ( $fatto ) {
            return '';
        }
        $fatto   = true;
        $colonne = '';
        for ( $n = 1; $n <= 9; $n++ ) {
            $colonne .= '.olo-articolo .gallery-columns-' . $n . '{grid-template-columns:repeat(' . $n . ',minmax(0,1fr))}';
        }
        return '<style>.olo-articolo::after,.olo-articolo .gallery::after{content:"";display:table;clear:both}'
            . '.olo-articolo>:first-child{margin-top:0}.olo-articolo>:last-child{margin-bottom:0}'
            . '.olo-articolo img,.olo-articolo video{max-width:100%;height:auto}'
            . '.olo-articolo figure{margin:1.6em 0}.olo-articolo .wp-caption{max-width:100%}.olo-articolo .wp-video{width:100%!important;max-width:100%;clear:both}'
            . '.olo-articolo .aligncenter{display:block;margin-left:auto;margin-right:auto}'
            . '.olo-articolo .alignleft{float:left;margin:.4em 1.6em 1em 0}.olo-articolo .alignright{float:right;margin:.4em 0 1em 1.6em}'
            . '.olo-articolo .wp-caption-text{font-size:.85em;opacity:.75;margin:.5em 0 0}'
            . '.olo-articolo-media{position:relative;margin:1.6em 0;clear:both}'
            // il riquadro del consenso ai cookie e l'iframe che rimette dopo arrivano con larghezza e altezza scritte sull'elemento
            . '.olo-articolo-media>*{position:absolute!important;inset:0;width:100%!important;height:100%!important;margin:0!important;box-sizing:border-box}'
            . '.olo-articolo-media iframe{border:0}'
            // 1.4.1499: le foto della galleria in righe (griglia), non più affiancate coi float: una foto più alta delle
            // vicine fermava la riga dopo a gradini. Intere, nelle loro proporzioni: niente tagli.
            . '.olo-articolo .gallery{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;align-items:start;margin:1.6em 0;clear:both}'
            . '.olo-articolo .gallery-item{margin:0;width:auto;text-align:center}'
            . '.olo-articolo .gallery-item img{display:block;width:100%;height:auto;margin:0}'
            . '.olo-articolo .gallery-item a{display:block;cursor:zoom-in}'
            . '.olo-articolo .gallery-item a:focus-visible{outline:2px solid currentColor;outline-offset:2px}' . $colonne
            . '@media (max-width:640px){.olo-articolo .alignleft,.olo-articolo .alignright{float:none;margin:1em 0}'
            . '.olo-articolo .gallery:not(.gallery-columns-1){grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}}</style>';
    }

    /**
     * Valore di un campo dello spettacolo: quello della pagina in corso (o di $post_id), o della voce della demo.
     * '' se la pagina non è uno spettacolo o il campo non c'è.
     */
    public static function campo( $campo, $post_id = 0 ) {
        $v = self::$demo;
        if ( null === $v ) {
            $post_id = $post_id ? (int) $post_id : (int) get_the_ID();
            $p       = $post_id ? get_post( $post_id ) : null;
            if ( ! $p || self::TIPO !== $p->post_type ) {
                return '';
            }
            $v = self::voce( $p );
        }
        $stati = self::stati();
        $stato = (string) ( $v['stato'] ?? '' );
        $ts    = self::istante( $v['data'] ?? '', $v['ora'] ?? '' );
        switch ( (string) $campo ) {
            case 'periodo':
                return self::periodo( $v );
            case 'quando':
                $orari = trim( (string) ( $v['orari'] ?? '' ) );
                return self::unisci( [ self::periodo( $v ), '' !== $orari ? $orari : (string) ( $v['ora'] ?? '' ) ] );
            case 'occhiello':
                return self::unisci( [ (string) ( $v['genere'] ?? '' ), self::periodo( $v ) ] );
            case 'data_lunga':
                return null !== $ts ? self::a_parole( 'l j F Y', $ts ) : '';
            case 'data_breve':
                return null !== $ts ? self::a_parole( 'j M', $ts ) : '';
            case 'giorno':
                return null !== $ts ? wp_date( 'j', $ts ) : '';
            case 'anno':
                return null !== $ts ? wp_date( 'Y', $ts ) : '';
            case 'mese':
                return null !== $ts ? self::a_parole( 'F', $ts ) : '';
            case 'giorno_ora':
                if ( null === $ts ) {
                    return '';
                }
                $ora = trim( (string) ( $v['ora'] ?? '' ) );
                /* translators: %s: time */
                return self::unisci( [ self::a_parole( 'l', $ts ), '' !== $ora ? sprintf( __( 'ore %s', 'olobuilder' ), $ora ) : '' ] );
            case 'stato':
                return $stati[ $stato ] ?? '';
            case 'ingresso':
                return self::unisci( [ (string) ( $v['prezzo'] ?? '' ), $stati[ $stato ] ?? '' ] );
            case 'etichette':
                return self::unisci( explode( ',', (string) ( $v['etichette'] ?? '' ) ) );
            case 'cta_biglietti':
                // Senza link, o a sala esaurita o con lo spettacolo annullato, il pulsante non c'è.
                return ( '' !== trim( (string) ( $v['link_biglietti'] ?? '' ) ) && ! in_array( $stato, [ 'esaurito', 'annullato' ], true ) )
                    ? __( 'Biglietti', 'olobuilder' ) : '';
            case 'contenuto':
                return self::corpo( (string) ( $v['contenuto'] ?? '' ) );
            case 'titolo':
            case 'sottotitolo':
            case 'genere':
            case 'ora':
            case 'orari':
            case 'luogo':
            case 'durata':
            case 'prezzo':
            case 'incontro':
            case 'descrizione':
            case 'immagine':
            case 'link_biglietti':
            case 'link_info':
            case 'data':
            case 'data_fine':
                return (string) ( $v[ $campo ] ?? '' );
            default:
                return '';
        }
    }

    /* ── Dai temi e dalle voci del Cartellone ── */

    /**
     * Le voci dei Cartelloni con «Spettacoli del sito» in un template (una volta ciascuna), tolte dalla tile:
     * importato il tema, gli appuntamenti stanno negli spettacoli e la tile li legge da lì.
     */
    public static function raccogli( &$nodi ) {
        $voci = [];
        $giro = static function ( &$lista ) use ( &$giro, &$voci ) {
            if ( ! is_array( $lista ) ) {
                return;
            }
            foreach ( $lista as &$n ) {
                if ( ! is_array( $n ) ) {
                    continue;
                }
                if ( 'cartellone' === ( $n['type'] ?? '' ) && 'spettacoli' === ( $n['settings']['fonte'] ?? '' ) && ! empty( $n['settings']['voci'] ) && is_array( $n['settings']['voci'] ) ) {
                    foreach ( $n['settings']['voci'] as $v ) {
                        if ( is_array( $v ) ) {
                            $chiave = (string) ( $v['id'] ?? md5( (string) wp_json_encode( $v ) ) );
                            if ( ! isset( $voci[ $chiave ] ) ) {
                                $voci[ $chiave ] = $v;
                            }
                        }
                    }
                    $n['settings']['voci'] = [];
                }
                if ( ! empty( $n['children'] ) ) {
                    $giro( $n['children'] );
                }
            }
            unset( $n );
        };
        $giro( $nodi );
        return array_values( $voci );
    }

    /** All'import di un tema: le sue voci diventano spettacoli, se il sito non ne ha ancora nessuno. */
    public static function semina( $voci, $risolvi = null ) {
        if ( empty( $voci ) ) {
            return [ 'creati' => 0, 'gia' => 0 ];
        }
        $ci_sono = get_posts( [ 'post_type' => self::TIPO, 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids', 'suppress_filters' => true ] );
        if ( $ci_sono ) {
            return [ 'creati' => 0, 'gia' => count( $voci ) ];
        }
        return self::crea( $voci, $risolvi );
    }

    /**
     * Uno spettacolo pubblicato per voce. Una voce già trasformata (stesso id, nel campo «seme») si salta: il
     * pulsante del Cartellone si può premere due volte senza doppioni. La foto, se è nella Libreria media, diventa
     * l'immagine in evidenza.
     */
    public static function crea( $voci, $risolvi = null ) {
        $creati = 0;
        $gia    = 0;
        foreach ( (array) $voci as $v ) {
            if ( ! is_array( $v ) ) {
                continue;
            }
            $titolo = sanitize_text_field( (string) ( $v['titolo'] ?? '' ) );
            if ( '' === $titolo ) {
                continue;
            }
            $seme = sanitize_key( (string) ( $v['id'] ?? '' ) );
            if ( '' !== $seme ) {
                $esiste = get_posts( [ 'post_type' => self::TIPO, 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids', 'suppress_filters' => true,
                    'meta_key' => self::META . 'seme', 'meta_value' => $seme ] ); // phpcs:ignore WordPress.DB.SlowDBQuery -- una volta per voce, solo quando si trasformano le voci
                if ( $esiste ) {
                    $gia++;
                    continue;
                }
            }
            $id = wp_insert_post( [
                'post_type'    => self::TIPO,
                'post_status'  => 'publish',
                'post_title'   => $titolo,
                'post_excerpt' => sanitize_textarea_field( (string) ( $v['descrizione'] ?? '' ) ),
                'post_content' => '',
            ], true );
            if ( is_wp_error( $id ) || ! $id ) {
                continue;
            }
            $puliti = self::pulisci( $v, $risolvi );
            foreach ( $puliti as $k => $val ) {
                if ( '' !== $val && 'immagine' !== $k ) {
                    update_post_meta( $id, self::META . $k, $val );
                }
            }
            if ( '' !== $puliti['immagine'] ) {
                $foto = attachment_url_to_postid( $puliti['immagine'] );
                if ( $foto ) {
                    set_post_thumbnail( $id, $foto );
                } else {
                    update_post_meta( $id, self::META . 'immagine', $puliti['immagine'] );
                }
            }
            if ( '' !== $seme ) {
                update_post_meta( $id, self::META . 'seme', $seme );
            }
            $creati++;
        }
        if ( $creati ) {
            update_option( self::OPZIONE_MENU, 1 );
            self::$voci = null;
        }
        return [ 'creati' => $creati, 'gia' => $gia ];
    }

    /* ── REST: il pannello «Spettacoli del sito» della tile Cartellone ── */

    public static function rotte() {
        register_rest_route( 'olobuild/v1', '/spettacoli', [
            'methods'             => 'GET',
            'callback'            => [ __CLASS__, 'rest_stato' ],
            'permission_callback' => static function () {
                return current_user_can( 'edit_posts' );
            },
        ] );
        // Il calendario da seguire (iCal): pubblico, come le pagine degli spettacoli.
        register_rest_route( 'olobuild/v1', '/spettacoli/calendario', [
            'methods'             => 'GET',
            'callback'            => [ __CLASS__, 'rest_calendario' ],
            'permission_callback' => '__return_true',
        ] );
        register_rest_route( 'olobuild/v1', '/spettacoli/da-voci', [
            'methods'             => 'POST',
            'callback'            => [ __CLASS__, 'rest_da_voci' ],
            'permission_callback' => static function () {
                return current_user_can( 'publish_posts' );
            },
        ] );
    }

    /** L'indirizzo del calendario iCal degli spettacoli (https; webcal:// per «seguirlo» dalle app del calendario). */
    public static function indirizzo_calendario( $webcal = false ) {
        $u = rest_url( 'olobuild/v1/spettacoli/calendario' );
        return $webcal ? preg_replace( '#^https?://#', 'webcal://', $u ) : $u;
    }

    public static function rest_calendario() {
        $r = new WP_REST_Response( self::calendario_ics() );
        $r->header( 'Content-Type', 'text/calendar; charset=utf-8' );
        $r->header( 'Content-Disposition', 'inline; filename="calendario.ics"' );
        $r->header( 'Cache-Control', 'public, max-age=1800' );
        return $r;
    }

    /** Il calendario esce com'è, non come JSON. */
    public static function servi_calendario( $servito, $risultato, $richiesta ) {
        if ( $servito || ! ( $richiesta instanceof WP_REST_Request ) || '/olobuild/v1/spettacoli/calendario' !== $richiesta->get_route() ) {
            return $servito;
        }
        if ( $risultato instanceof WP_REST_Response && 200 === $risultato->get_status() ) {
            echo (string) $risultato->get_data(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- testo iCal, ogni campo passa da ics_testo()
            return true;
        }
        return $servito;
    }

    /** Un testo per l'iCal: barra rovescia, punto e virgola, virgola e a capo come vuole lo standard. */
    private static function ics_testo( $t ) {
        $t = wp_strip_all_tags( html_entity_decode( (string) $t, ENT_QUOTES, 'UTF-8' ) );
        return str_replace( [ '\\', ';', ',', "\r\n", "\n", "\r" ], [ '\\\\', '\;', '\,', '\n', '\n', '' ], trim( $t ) );
    }

    /** Le righe lunghe vanno a capo ogni 75 byte, col seguito che comincia con uno spazio (senza spezzare le lettere). */
    private static function ics_piega( $riga ) {
        if ( strlen( $riga ) <= 75 || ! function_exists( 'mb_strcut' ) ) {
            return $riga;
        }
        $out = [];
        $max = 75;
        while ( strlen( $riga ) > $max ) {
            $pezzo  = mb_strcut( $riga, 0, $max, 'UTF-8' );
            $out[]  = $pezzo;
            $riga   = substr( $riga, strlen( $pezzo ) );
            $max    = 74;
        }
        $out[] = $riga;
        return implode( "\r\n ", $out );
    }

    /** Tutti gli spettacoli pubblicati come calendario iCal: titolo, orari, luogo, testo breve, pagina, annullati. */
    public static function calendario_ics() {
        $host   = (string) wp_parse_url( home_url(), PHP_URL_HOST );
        $nome   = wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES );
        $adesso = gmdate( 'Ymd\THis\Z' );
        $righe  = [ 'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Olobuild//Spettacoli//IT', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH',
            'X-WR-CALNAME:' . self::ics_testo( $nome ), 'X-WR-TIMEZONE:' . wp_timezone_string(),
            'REFRESH-INTERVAL;VALUE=DURATION:PT6H', 'X-PUBLISHED-TTL:PT6H' ];
        foreach ( self::voci() as $v ) {
            $ini = self::istante( $v['data'], $v['ora'] );
            if ( null === $ini ) {
                continue;
            }
            $ev = [ 'BEGIN:VEVENT', 'UID:' . $v['id'] . '@' . $host, 'DTSTAMP:' . $adesso ];
            if ( ! preg_match( '/^\d{1,2}:\d{2}$/', trim( (string) $v['ora'] ) ) ) {
                // senza ora: l'appuntamento occupa i giorni interi, fino all'ultimo della tenitura
                $ultimo = '' !== $v['data_fine'] ? $v['data_fine'] : $v['data'];
                $dopo   = DateTime::createFromFormat( 'Y-m-d', $ultimo, wp_timezone() );
                $ev[]   = 'DTSTART;VALUE=DATE:' . str_replace( '-', '', $v['data'] );
                $ev[]   = 'DTEND;VALUE=DATE:' . ( $dopo ? $dopo->modify( '+1 day' )->format( 'Ymd' ) : str_replace( '-', '', $ultimo ) );
            } else {
                $fine_d = self::istante( $v['data_fine'], '23:59' );
                $min    = class_exists( 'Olobuild_Cartellone_Tile' ) ? Olobuild_Cartellone_Tile::minuti( $v['durata'] ) : 0;
                $fine   = ( null !== $fine_d && $fine_d > $ini ) ? $fine_d : $ini + 60 * ( $min > 0 ? $min : 120 );
                $ev[]   = 'DTSTART:' . gmdate( 'Ymd\THis\Z', $ini );
                $ev[]   = 'DTEND:' . gmdate( 'Ymd\THis\Z', $fine );
            }
            $ev[] = 'SUMMARY:' . self::ics_testo( $v['titolo'] );
            if ( '' !== trim( (string) $v['luogo'] ) ) {
                $ev[] = 'LOCATION:' . self::ics_testo( $v['luogo'] );
            }
            $testo = trim( implode( "\n\n", array_filter( [ trim( (string) $v['sottotitolo'] ), trim( (string) $v['descrizione'] ) ], 'strlen' ) ) );
            if ( '' !== $testo ) {
                $ev[] = 'DESCRIPTION:' . self::ics_testo( $testo );
            }
            if ( '' !== (string) $v['link_info'] ) {
                $ev[] = 'URL:' . esc_url_raw( (string) $v['link_info'] );
            }
            if ( 'annullato' === $v['stato'] ) {
                $ev[] = 'STATUS:CANCELLED';
            }
            $ev[]  = 'END:VEVENT';
            $righe = array_merge( $righe, $ev );
        }
        $righe[] = 'END:VCALENDAR';
        return implode( "\r\n", array_map( [ __CLASS__, 'ics_piega' ], $righe ) ) . "\r\n";
    }

    public static function rest_stato() {
        $n = wp_count_posts( self::TIPO );
        return rest_ensure_response( [
            'pubblicati' => (int) ( $n->publish ?? 0 ),
            'altri'      => (int) ( $n->draft ?? 0 ) + (int) ( $n->pending ?? 0 ) + (int) ( $n->future ?? 0 ) + (int) ( $n->private ?? 0 ),
            'elenco'     => admin_url( 'edit.php?post_type=' . self::TIPO ),
            'nuovo'      => admin_url( 'post-new.php?post_type=' . self::TIPO ),
        ] );
    }

    public static function rest_da_voci( WP_REST_Request $r ) {
        $voci = $r->get_param( 'voci' );
        if ( ! is_array( $voci ) || ! $voci ) {
            return new WP_Error( 'olobuild_voci', __( 'Nessuna voce da trasformare.', 'olobuilder' ), [ 'status' => 400 ] );
        }
        $esito = self::crea( array_slice( array_values( array_filter( $voci, 'is_array' ) ), 0, 200 ) );
        $n     = wp_count_posts( self::TIPO );
        return rest_ensure_response( $esito + [ 'pubblicati' => (int) ( $n->publish ?? 0 ) ] );
    }

    /* ── Bacheca: scheda dello spettacolo, salvataggio, elenco ── */

    public static function segnaposto_titolo( $testo, $post ) {
        return ( $post && self::TIPO === $post->post_type ) ? __( 'Titolo dello spettacolo', 'olobuilder' ) : $testo;
    }

    public static function riquadri() {
        remove_meta_box( 'postexcerpt', self::TIPO, 'normal' );
        add_meta_box( 'olobuild-spettacolo', __( 'Lo spettacolo', 'olobuilder' ), [ __CLASS__, 'riquadro' ], self::TIPO, 'normal', 'high' );
    }

    /** Generi già usati dagli spettacoli e quelli di un cartellone tipo, per i suggerimenti del campo Genere. */
    private static function generi_suggeriti() {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- solo nella scheda di modifica: i valori distinti di un campo
        $usati = (array) $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT meta_value FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value <> '' LIMIT 60", self::META . 'genere' ) );
        $tipo  = [ __( 'Prosa', 'olobuilder' ), __( 'Lirica', 'olobuilder' ), __( 'Danza', 'olobuilder' ), __( 'Musica', 'olobuilder' ), __( 'Ragazzi', 'olobuilder' ), __( 'Incontri', 'olobuilder' ) ];
        return array_values( array_unique( array_merge( $usati, $tipo ) ) );
    }

    public static function riquadro( $post ) {
        $v = self::valori( $post->ID );
        wp_nonce_field( 'olobuild_spettacolo', 'olobuild_spettacolo_nonce' );
        $campo = static function ( $k, $etichetta, $classe, $tipo = 'text', $segnaposto = '', $extra = '' ) use ( $v ) {
            printf(
                '<p class="%1$s"><label for="olo-sp-%2$s">%3$s</label><input type="%4$s" id="olo-sp-%2$s" name="olo_sp[%2$s]" value="%5$s" placeholder="%6$s"%7$s></p>',
                esc_attr( $classe ),
                esc_attr( $k ),
                esc_html( $etichetta ),
                esc_attr( $tipo ),
                esc_attr( $v[ $k ] ),
                esc_attr( $segnaposto ),
                $extra // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attributi fissi scritti qui sotto
            );
        };
        echo '<style>.olo-sp{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:4px 16px}.olo-sp p{margin:8px 0}.olo-sp label{display:block;font-weight:600;margin:0 0 4px}'
            . '.olo-sp input,.olo-sp select,.olo-sp textarea{width:100%;max-width:none}.olo-sp .c6{grid-column:span 6}.olo-sp .c3{grid-column:span 3}.olo-sp .c2{grid-column:span 2}'
            . '@media (max-width:782px){.olo-sp .c3,.olo-sp .c2{grid-column:span 6}}</style>';
        echo '<div class="olo-sp">';
        $campo( 'sottotitolo', __( 'Autore, compagnia, interpreti', 'olobuilder' ), 'c6', 'text', __( 'di Carlo Goldoni · Compagnia dell\'Arco', 'olobuilder' ) );
        $campo( 'genere', __( 'Genere', 'olobuilder' ), 'c3', 'text', __( 'Prosa', 'olobuilder' ), ' list="olo-sp-generi" autocomplete="off"' );
        $campo( 'luogo', __( 'Luogo', 'olobuilder' ), 'c3', 'text', __( 'Sala grande', 'olobuilder' ) );
        $campo( 'data', __( 'Data', 'olobuilder' ), 'c2', 'date' );
        $campo( 'ora', __( 'Ora', 'olobuilder' ), 'c2', 'time' );
        $campo( 'data_fine', __( 'Fino al', 'olobuilder' ), 'c2', 'date', '', '' !== $v['data'] ? ' min="' . esc_attr( $v['data'] ) . '"' : '' );
        $campo( 'orari', __( 'Orari', 'olobuilder' ), 'c6', 'text', __( 'ven e sab 20:30 · dom 16:00', 'olobuilder' ) );
        $campo( 'durata', __( 'Durata', 'olobuilder' ), 'c2', 'text', __( '2 h 10 min con intervallo', 'olobuilder' ) );
        $campo( 'prezzo', __( 'Prezzo', 'olobuilder' ), 'c2', 'text', __( 'da 14 €', 'olobuilder' ) );
        echo '<p class="c2"><label for="olo-sp-stato">' . esc_html__( 'Disponibilità', 'olobuilder' ) . '</label><select id="olo-sp-stato" name="olo_sp[stato]">';
        echo '<option value="">' . esc_html__( 'Disponibile', 'olobuilder' ) . '</option>';
        foreach ( self::stati() as $k => $etichetta ) {
            echo '<option value="' . esc_attr( $k ) . '"' . selected( $v['stato'], $k, false ) . '>' . esc_html( $etichetta ) . '</option>';
        }
        echo '</select></p>';
        $campo( 'etichette', __( 'Etichette', 'olobuilder' ), 'c6', 'text', __( 'Prima nazionale, Sopratitoli, In LIS', 'olobuilder' ) );
        $campo( 'incontro', __( 'Incontro col pubblico', 'olobuilder' ), 'c6', 'text', __( 'Alle 19:30 incontro con la compagnia nel Ridotto', 'olobuilder' ) );
        // La descrizione breve è l'estratto del post: la salva WordPress (campo «excerpt»).
        echo '<p class="c6"><label for="excerpt">' . esc_html__( 'Descrizione breve', 'olobuilder' ) . '</label><textarea id="excerpt" name="excerpt" rows="3" placeholder="'
            . esc_attr__( 'Due righe per il cartellone. Il testo lungo va nell\'editor qui sopra.', 'olobuilder' ) . '">' . esc_textarea( (string) $post->post_excerpt ) . '</textarea></p>';
        $campo( 'link_biglietti', __( 'Link dei biglietti', 'olobuilder' ), 'c3', 'url', 'https://' );
        $campo( 'link_info', __( 'Link della scheda', 'olobuilder' ), 'c3', 'url', __( 'Vuoto: la pagina dello spettacolo', 'olobuilder' ) );
        echo '</div><datalist id="olo-sp-generi">';
        foreach ( self::generi_suggeriti() as $g ) {
            echo '<option value="' . esc_attr( $g ) . '"></option>';
        }
        echo '</datalist>';
        // La data di fine non può venire prima dell'inizio (il controllo vero è al salvataggio). Niente && (wptexturize).
        echo '<script>(function(){var d=document.getElementById("olo-sp-data"),f=document.getElementById("olo-sp-data_fine");if(!d||!f){return;}'
            . 'var lega=function(){f.min=d.value||"";if(f.value){if(d.value){if(f.value<d.value){f.value="";}}}};d.addEventListener("change",lega);lega();})();</script>';
    }

    public static function salva( $post_id, $post ) {
        $nonce = isset( $_POST['olobuild_spettacolo_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['olobuild_spettacolo_nonce'] ) ) : '';
        if ( '' === $nonce || ! wp_verify_nonce( $nonce, 'olobuild_spettacolo' ) ) {
            return;
        }
        if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }
        $grezzi = [];
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- ogni campo passa da pulisci() qui sotto
        $in = ( isset( $_POST['olo_sp'] ) && is_array( $_POST['olo_sp'] ) ) ? wp_unslash( $_POST['olo_sp'] ) : [];
        foreach ( self::CAMPI as $k ) {
            if ( 'immagine' !== $k && isset( $in[ $k ] ) && is_scalar( $in[ $k ] ) ) {
                $grezzi[ $k ] = (string) $in[ $k ];
            }
        }
        $puliti = self::pulisci( $grezzi );
        if ( '' !== trim( (string) ( $grezzi['data_fine'] ?? '' ) ) && '' === $puliti['data_fine'] ) {
            set_transient( 'olobuild_sp_fine_' . get_current_user_id(), 1, 120 );
        }
        foreach ( $puliti as $k => $val ) {
            if ( 'immagine' === $k ) {
                continue;
            }
            if ( '' === $val ) {
                delete_post_meta( $post_id, self::META . $k );
            } else {
                update_post_meta( $post_id, self::META . $k, $val );
            }
        }
        update_option( self::OPZIONE_MENU, 1 );
    }

    public static function avvisi() {
        $schermo = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
        if ( ! $schermo || self::TIPO !== $schermo->post_type ) {
            return;
        }
        $chiave = 'olobuild_sp_fine_' . get_current_user_id();
        if ( get_transient( $chiave ) ) {
            delete_transient( $chiave );
            echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html__( 'La data di fine veniva prima dell\'inizio: l\'abbiamo tolta. Controlla le date dello spettacolo.', 'olobuilder' ) . '</p></div>';
        }
    }

    public static function colonne( $c ) {
        $nuove = [];
        foreach ( $c as $k => $etichetta ) {
            if ( 'date' === $k ) {
                continue; // la data di pubblicazione: qui conta quella dello spettacolo
            }
            $nuove[ $k ] = $etichetta;
            if ( 'title' === $k ) {
                $nuove['olo_data']   = __( 'Data', 'olobuilder' );
                $nuove['olo_genere'] = __( 'Genere', 'olobuilder' );
                $nuove['olo_luogo']  = __( 'Luogo', 'olobuilder' );
                $nuove['olo_stato']  = __( 'Disponibilità', 'olobuilder' );
            }
        }
        return $nuove;
    }

    public static function cella( $colonna, $post_id ) {
        $m = self::valori( $post_id );
        switch ( $colonna ) {
            case 'olo_data':
                $ts = self::istante( $m['data'], $m['ora'] );
                if ( null === $ts ) {
                    echo '—';
                    break;
                }
                echo esc_html( self::a_parole( 'D j M Y', $ts ) . ( '' !== $m['ora'] ? ' · ' . $m['ora'] : '' ) );
                $fine = self::istante( $m['data_fine'], '12:00' );
                if ( null !== $fine && $fine > $ts ) {
                    /* translators: %s: ultimo giorno in scena */
                    echo '<br><span class="description">' . esc_html( sprintf( __( 'fino al %s', 'olobuilder' ), self::a_parole( 'j M Y', $fine ) ) ) . '</span>';
                }
                break;
            case 'olo_genere':
                echo esc_html( '' !== $m['genere'] ? $m['genere'] : '—' );
                break;
            case 'olo_luogo':
                echo esc_html( '' !== $m['luogo'] ? $m['luogo'] : '—' );
                break;
            case 'olo_stato':
                $stati = self::stati();
                echo esc_html( $stati[ $m['stato'] ] ?? __( 'Disponibile', 'olobuilder' ) );
                break;
        }
    }

    public static function ordinabili( $c ) {
        $c['olo_data'] = 'olo_data';
        return $c;
    }

    /** L'elenco della bacheca in ordine di data dello spettacolo; quelli senza data restano visibili (in cima). */
    public static function ordine_elenco( $q ) {
        if ( ! is_admin() || ! $q->is_main_query() || self::TIPO !== $q->get( 'post_type' ) ) {
            return;
        }
        $ord = $q->get( 'orderby' );
        if ( '' !== $ord && 'olo_data' !== $ord ) {
            return;
        }
        $verso = 'DESC' === strtoupper( (string) $q->get( 'order' ) ) ? 'DESC' : 'ASC';
        $q->set( 'meta_query', [
            'relation' => 'OR',
            'olo_data' => [ 'key' => self::META . 'data', 'compare' => 'EXISTS' ],
            [ 'key' => self::META . 'data', 'compare' => 'NOT EXISTS' ],
        ] );
        $q->set( 'orderby', [ 'olo_data' => $verso, 'title' => 'ASC' ] );
    }
}
