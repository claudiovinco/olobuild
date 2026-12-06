<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
require_once __DIR__ . '/traits/trait-olobuild-renderer-css.php';
require_once __DIR__ . '/traits/trait-olobuild-renderer-structure.php';
require_once __DIR__ . '/traits/trait-olobuild-renderer-page.php';

class Olobuild_Frontend_Renderer {
    use Olobuild_Renderer_Css_Trait;
    use Olobuild_Renderer_Structure_Trait;
    use Olobuild_Renderer_Page_Trait;

    /**
     * Le soglie (px) dei dispositivi: larghezza massima di ognuno. Fonte unica per
     * i default del renderer, dell'anteprima REST e della scheda «Dispositivi
     * dell'editor». Molto CSS del sito (UIkit @s/@m/@l, frontend.css, tile) usa
     * ancora 1200/960/640 scritti a mano: per questo non sono modificabili.
     */
    const SOGLIE_DISPOSITIVI = [
        'widescreen'       => 1400,
        'tablet_landscape' => 1200,
        'tablet'           => 960,
        'mobile_landscape' => 640,
        'mobile'           => 480,
    ];

    private $fraction_map = [
        '1-1' => 100, '1-2' => 50, '1-3' => 33.33, '2-3' => 66.66,
        '1-4' => 25, '3-4' => 75, '1-5' => 20, '2-5' => 40,
        '3-5' => 60, '4-5' => 80, '1-6' => 16.66, '5-6' => 83.33,
    ];

    // shadow_map and drop_shadow_map moved to Olobuild_CSS_Builder

    private $align_map = [
        'stretch' => 'stretch',
        'start'   => 'flex-start',
        'center'  => 'center',
        'end'     => 'flex-end',
    ];

    /**
     * Builder mode: adds data-olo-tile-id attributes for iframe live preview.
     */
    public $builder_mode = false;

    /**
     * Tile già rese nel template in corso, per maybe_lazy_wrap(): le prime 3 di OGNI
     * template nascono subito. Prima il contatore era statico su tutta la richiesta e
     * contava anche l'header: le tile in cima al contenuto nascevano differite.
     * render_shortcode() lo azzera e lo ripristina (i template incorporati sono annidati).
     *
     * @var int
     */
    private $lazy_contatore = 0;

    /**
     * Vero mentre si rende la PRIMA sezione del template (render_shortcode()): le sue tile nascono tutte subito,
     * non solo le prime 3. Nell'apertura di un tema le prime 3 erano bollino, pulsante e occhiello, e l'H1 restava
     * in un <template> fino al JavaScript: pagina senza titolo per chi non lo esegue, e titolo in ritardo per tutti.
     *
     * @var bool
     */
    private $sezione_in_cima = false;

    /**
     * Chi visita è un motore di ricerca o delle IA (Googlebot, Bingbot, GPTBot, ClaudeBot, PerplexityBot…, e gli
     * assistenti che aprono una pagina per chi chiede: ChatGPT-User, Claude-User, Perplexity-User). Gli si dà la
     * pagina intera, senza tile pigre: lo stesso HTML, già aperto. Le IA non eseguono JavaScript, e dentro un
     * <template> non leggevano niente (19 nov 2026: sulla home del sottosito 173 parole su 1.337).
     * ⚠️ Gemello in includes/cache/advanced-cache.php (la cache tiene per loro una copia a parte): stessa regex.
     */
    const MOTORI = '/bot|crawl|spider|slurp|facebookexternalhit|-User\b|anthropic-ai|cohere-ai|Google-InspectionTool|GoogleOther|meta-externalagent|Diffbot/i';

    /**
     * La visita è di un motore (MOTORI)? Il filtro «olobuild_pagina_intera» decide in ultimo.
     *
     * @return bool
     */
    public static function pagina_intera() {
        static $esito = null;
        if ( null === $esito ) {
            $ua    = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
            $esito = (bool) apply_filters( 'olobuild_pagina_intera', '' !== $ua && (bool) preg_match( self::MOTORI, $ua ), $ua );
        }
        return $esito;
    }

    /** Segna l'inizio e la fine della prima sezione del template (render_shortcode()). */
    public function sezione_in_cima( $si ) {
        $prima                 = $this->sezione_in_cima;
        $this->sezione_in_cima = (bool) $si;
        return $prima;
    }

    /** @var Olobuild_CSS_Builder */
    private $css;

    /** @var Olobuild_Animation_Builder */
    private $anim;

    /** @var array Breakpoint definitions (popolato da render_for_builder). */
    public $breakpoints = [];

    /** @var array Responsive CSS rules collected during render. */
    public $responsive_css_rules = [];

    /**
     * Whitelist of allowed CSS border-style values.
     */
    private static $allowed_border_styles = [ 'none', 'solid', 'dashed', 'dotted', 'double', 'groove', 'ridge', 'inset', 'outset' ];

    public function __construct() {
        $this->css  = new Olobuild_CSS_Builder();
        $this->anim = new Olobuild_Animation_Builder();
        if ( ! has_action( 'wp_footer', [ __CLASS__, 'print_sticky_offset_script' ] ) ) {
            add_action( 'wp_footer', [ __CLASS__, 'print_sticky_offset_script' ], 99 );
        }
    }


    /**
     * Index all tile nodes from a content tree into the static registry.
     * Also collects referenced tile IDs (search_tile_id from navmenu/megamenu).
     */
    private static function index_tiles( $nodes ) {
        if ( ! is_array( $nodes ) ) return;
        foreach ( $nodes as $node ) {
            if ( ! empty( $node['id'] ) && ! empty( $node['type'] ) ) {
                self::$tile_registry[ $node['id'] ] = [
                    'type'     => $node['type'],
                    'settings' => $node['settings'] ?? [],
                ];
                // Collect referenced tile IDs
                $ref_id = $node['settings']['search_tile_id'] ?? '';
                if ( $ref_id !== '' ) {
                    self::$referenced_tile_ids[ $ref_id ] = true;
                }
                // Langswitcher referenziato dal megamenu (lang_tile_id): stessa
                // soppressione in-loco della search tile.
                $lang_ref = $node['settings']['lang_tile_id'] ?? '';
                if ( $lang_ref !== '' ) {
                    self::$referenced_tile_ids[ $lang_ref ] = true;
                }
            }
            if ( ! empty( $node['children'] ) && is_array( $node['children'] ) ) {
                self::index_tiles( $node['children'] );
            }
        }
    }

    /**
     * Find a tile's data by ID from the registry.
     *
     * @param string $tile_id Tile UUID (e.g., "tile-abc123").
     * @return array|null Array with 'type' and 'settings', or null.
     */
    public static function find_tile( $tile_id ) {
        return self::$tile_registry[ $tile_id ] ?? null;
    }

    public function init() {
        add_shortcode( 'olobuild_template', [ $this, 'render_shortcode' ] );
        add_shortcode( 'olo_template', [ $this, 'render_shortcode' ] );       // backward compat (contenuti esistenti)
        add_shortcode( 'mosaic_template', [ $this, 'render_shortcode' ] );    // backward compat (storico)
        add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_frontend_styles' ] );
        add_action( 'template_redirect', [ $this, 'add_security_headers' ] );
    }


    // =========================================================================
    // Migration: legacy flat format → tree (Section > Row > Column > Element)
    // =========================================================================

    /**
     * Check if content is in legacy flat format.
     */
    private function is_legacy_format( $content ) {
        if ( ! is_array( $content ) || empty( $content ) ) return false;
        foreach ( $content as $node ) {
            if ( ( $node['type'] ?? '' ) !== 'section' ) return true;
        }
        return false;
    }

    /**
     * Migrate legacy content to tree format.
     */
    private function maybe_migrate_content( $content ) {
        if ( ! $this->is_legacy_format( $content ) ) {
            return $content;
        }

        $sections = [];
        $layout_widths = [
            '100'         => ['1-1'],
            '50-50'       => ['1-2', '1-2'],
            '33-33-33'    => ['1-3', '1-3', '1-3'],
            '25-50-25'    => ['1-4', '1-2', '1-4'],
            '25-25-25-25' => ['1-4', '1-4', '1-4', '1-4'],
            '66-33'       => ['2-3', '1-3'],
            '33-66'       => ['1-3', '2-3'],
        ];

        foreach ( $content as $tile ) {
            $type = $tile['type'] ?? '';

            if ( $type === 'section' ) {
                $sections[] = $tile;
                continue;
            }

            if ( $type === 'row' ) {
                $settings     = $tile['settings'] ?? [];
                $columns_data = $settings['columns_data'] ?? [];
                $layout       = $settings['layout'] ?? '50-50';
                $widths       = $layout_widths[ $layout ] ?? ['1-2', '1-2'];

                unset( $settings['columns_data'] );

                $columns = [];
                foreach ( $widths as $i => $w ) {
                    $col_data  = $columns_data[ $i ] ?? [ 'tiles' => [] ];
                    $children  = is_array( $col_data['tiles'] ?? null ) ? $col_data['tiles'] : [];
                    $columns[] = [
                        'id'       => $this->css->generate_id(),
                        'type'     => 'column',
                        'settings' => [ 'width_default' => '', 'width_small' => '', 'width_medium' => $w, 'width_large' => '' ],
                        'style'    => [],
                        'advanced' => [],
                        'children' => $children,
                    ];
                }

                $row = [
                    'id'       => $tile['id'] ?? $this->css->generate_id(),
                    'type'     => 'row',
                    'settings' => $settings,
                    'style'    => $tile['style'] ?? [],
                    'advanced' => $tile['advanced'] ?? [],
                    'children' => $columns,
                ];

                $sections[] = [
                    'id'       => $this->css->generate_id(),
                    'type'     => 'section',
                    'settings' => [ 'style' => 'default', 'width' => 'default', 'padding' => 'default' ],
                    'style'    => [],
                    'advanced' => [],
                    'children' => [ $row ],
                ];
            } else {
                // Wrap element in Section > Row > Column(1/1)
                $column = [
                    'id'       => $this->css->generate_id(),
                    'type'     => 'column',
                    'settings' => [ 'width_default' => '', 'width_small' => '', 'width_medium' => '1-1', 'width_large' => '' ],
                    'style'    => [],
                    'advanced' => [],
                    'children' => [ $tile ],
                ];
                $row = [
                    'id'       => $this->css->generate_id(),
                    'type'     => 'row',
                    'settings' => [ 'layout' => '100', 'gap' => '16', 'column_gap' => 'default', 'vertical_align' => 'stretch', 'stack_mobile' => true ],
                    'style'    => [],
                    'advanced' => [],
                    'children' => [ $column ],
                ];
                $sections[] = [
                    'id'       => $this->css->generate_id(),
                    'type'     => 'section',
                    'settings' => [ 'style' => 'default', 'width' => 'default', 'padding' => 'default' ],
                    'style'    => [],
                    'advanced' => [],
                    'children' => [ $row ],
                ];
            }
        }

        return $sections;
    }

    // =========================================================================
    // Recursive rendering
    // =========================================================================

    /**
     * Check conditional visibility rules. Returns false if node should be hidden.
     */
    /**
     * Check element-level conditional visibility (settings-based).
     * Returns true if the element should be rendered.
     */
    private function check_conditions( $settings ) {
        $result = $this->check_conditions_result( $settings );
        // cond_negate: inverte l'esito della condizione (es. "mostra ovunque
        // TRANNE che sulla front page").
        if ( ! empty( $settings['cond_negate'] ) && ( $settings['cond_type'] ?? '' ) !== '' ) {
            return ! $result;
        }
        return $result;
    }

    private function check_conditions_result( $settings ) {
        $cond_type = $settings['cond_type'] ?? '';
        if ( $cond_type === '' ) return true;

        // «Logica condizioni»: con «Almeno una (OR)» basta una delle due, con «Tutte (AND)» servono tutte e due.
        // Fino alla 1.4.1445 con AND la condizione 2 non si leggeva proprio: «Dopo il 1° dicembre» E «Prima del
        // 6 gennaio» mostrava la tile anche a febbraio. Si valutano sempre tutte e due (niente scorciatoia): ognuna
        // deve poter dire alla cache quando cambierà.
        $cond_2_type  = $settings['cond_2_type'] ?? '';
        $first_result = $this->evaluate_single_condition( $cond_type, $settings );
        if ( $cond_2_type === '' ) {
            return $first_result;
        }
        $second_result = $this->evaluate_single_condition( $cond_2_type, $settings, '2' );
        return ( ( $settings['cond_logic'] ?? 'and' ) === 'or' )
            ? ( $first_result || $second_result )
            : ( $first_result && $second_result );
    }

    /* ── condizioni e cache delle pagine (24 nov 2026) ──────────────────────────────────────────────────────────
     * Le condizioni si calcolano quando la pagina viene costruita. Una pagina salvata in cache (quella di OLObuild o
     * LiteSpeed Cache) restava com'era: la «Fascia oraria» decisa all'ora del salvataggio, la «Provenienza» del primo
     * visitatore, l'offerta che doveva finire il 6 gennaio ancora online giorni dopo. Ora le condizioni a tempo dicono
     * alla cache quando la pagina cambierà, e quelle che cambiano da un visitatore all'altro la tengono fuori. */

    /** Il timestamp di una data e ora del fuso del sito («2026-12-06 00:00»); 0 se non si legge. */
    private static function momento( $testo ) {
        $d = date_create_immutable_from_format( '!Y-m-d H:i', (string) $testo, wp_timezone() );
        return $d ? $d->getTimestamp() : 0;
    }

    /** La data scritta in un campo (AAAAMMGG, AAAA-MM-GG, con l'ora, timestamp), nel fuso del sito; null se non si legge. */
    private static function data_di_campo( $v ) {
        $v = is_scalar( $v ) ? trim( (string) $v ) : '';
        if ( '' === $v ) return null;
        $tz = wp_timezone();
        if ( preg_match( '/^\d{8}$/', $v ) ) {
            $d = date_create_immutable_from_format( '!Ymd', $v, $tz );
        } elseif ( preg_match( '/^\d{9,11}$/', $v ) ) {
            $d = ( new DateTimeImmutable( '@' . $v ) )->setTimezone( $tz );
        } else {
            try {
                $d = new DateTimeImmutable( $v, $tz );
            } catch ( Exception $e ) {
                $d = false;
            }
        }
        return $d ?: null;
    }

    /** Il timestamp della prossima mezzanotte del sito, o del primo giorno del mese prossimo. */
    private static function prossimo( $quale ) {
        try {
            return ( new DateTimeImmutable( $quale, wp_timezone() ) )->getTimestamp();
        } catch ( Exception $e ) {
            return 0;
        }
    }

    /** La pagina cambierà a quell'ora: la cache non deve tenerla oltre. */
    private static function cache_fino_a( $quando, $motivo ) {
        if ( $quando > 0 && class_exists( 'Olobuild_FullPage_Cache' ) ) {
            Olobuild_FullPage_Cache::scade_alle( $quando, $motivo );
        }
    }

    /** La pagina cambia da un visitatore all'altro: niente cache. */
    private static function cache_mai( $motivo ) {
        if ( class_exists( 'Olobuild_FullPage_Cache' ) ) {
            Olobuild_FullPage_Cache::non_salvare( $motivo );
        }
    }

    /**
     * Evaluate a single condition by type.
     * $prefix is '' for primary condition, '2' for the secondary one.
     */
    private function evaluate_single_condition( $cond_type, $settings, $prefix = '' ) {
        // La condizione 2 ha le sue chiavi (cond_2_date, cond_2_day…), come le mostra l'inspector. Fino alla
        // 1.4.1445 quasi tutti i casi leggevano quelle della condizione 1: «Sabato» O «Domenica» era sabato O sabato.
        // Restano sulle chiavi comuni i casi che l'inspector non offre per la condizione 2 (campi ACF, tassonomie…).
        $val = static function ( $nome ) use ( $settings, $prefix ) {
            $k = '' === $prefix ? 'cond_' . $nome : 'cond_' . $prefix . '_' . $nome;
            return $settings[ $k ] ?? '';
        };

        switch ( $cond_type ) {
            case 'logged_in':
                return is_user_logged_in();
            case 'logged_out':
                return ! is_user_logged_in();
            case 'role':
                $role = $val( 'role' );
                if ( $role === '' ) return true;
                return current_user_can( $role );
            case 'mobile':
            case 'desktop':
                // La cache di OLObuild tiene una copia per i telefoni e una per i computer. LiteSpeed Cache solo se
                // nelle sue impostazioni è acceso «Cache Mobile» (di base è spento): altrimenti niente cache.
                if ( defined( 'LSCWP_V' ) && ! apply_filters( 'litespeed_conf', 'cache-mobile' ) ) {
                    self::cache_mai( 'tile solo mobile o solo desktop' );
                }
                return 'mobile' === $cond_type ? wp_is_mobile() : ! wp_is_mobile();
            case 'date_after':
                $date = $val( 'date' );
                if ( $date === '' ) return true;
                if ( current_time( 'Y-m-d' ) < $date ) {
                    self::cache_fino_a( self::momento( $date . ' 00:00' ), 'Dopo una data' );
                }
                return current_time( 'Y-m-d' ) >= $date;
            case 'date_before':
                $date = $val( 'date' );
                if ( $date === '' ) return true;
                if ( current_time( 'Y-m-d' ) <= $date ) {
                    // l'ultimo giorno è compreso: la tile sparisce alla mezzanotte dopo
                    $giorno = date_create_immutable_from_format( '!Y-m-d', (string) $date, wp_timezone() );
                    self::cache_fino_a( $giorno ? $giorno->modify( '+1 day' )->getTimestamp() : 0, 'Prima di una data' );
                }
                return current_time( 'Y-m-d' ) <= $date;
            case 'has_featured_image':
                return has_post_thumbnail();
            case 'is_front_page':
                return is_front_page();
            case 'is_single':
                return is_single();
            case 'is_page':
                return is_page();
            case 'is_archive':
                return is_archive();
            case 'is_search':
                return is_search();
            case 'is_404':
                return is_404();
            case 'post_type':
                $pt = $val( 'post_type' );
                if ( $pt === '' ) return true;
                return get_post_type() === $pt;
            case 'has_children':
                $children = get_pages( array( 'child_of' => get_the_ID() ) );
                return ( count( $children ) > 0 );
            case 'is_author':
                return is_author();
            case 'url_contains':
                $str = $val( 'url_contains' );
                if ( $str === '' ) return true;
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- lettura read-only per filtro di visibilità (display condition url_contains); nessuna modifica di stato; valore sanitizzato.
                $request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
                return ( str_contains( $request_uri, $str ) );
            case 'day_of_week':
                $cond_day = strtolower( (string) $val( 'day' ) );
                if ( $cond_day === '' ) return true;
                self::cache_fino_a( self::prossimo( 'tomorrow' ), 'Giorno della settimana' );
                // Il giorno in inglese, come i valori salvati (monday…). wp_date( 'l' ) lo traduce nella lingua del
                // sito («martedì»): fino alla 1.4.1445 la condizione su un sito in italiano non era mai vera.
                $today = strtolower( ( new DateTimeImmutable( 'now', wp_timezone() ) )->format( 'l' ) );
                return $today === $cond_day;
            case 'months':
                // 15 nov 2026: «Mesi dell'anno», da un mese a un altro (anche a cavallo d'anno, da novembre a febbraio):
                // una sezione per stagione o per mese che il sito mostra da solo quando è il suo momento.
                $da = (int) $val( 'month_from' );
                $a  = (int) $val( 'month_to' );
                if ( $da < 1 || $da > 12 ) return true;
                if ( $a < 1 || $a > 12 ) $a = $da;
                self::cache_fino_a( self::prossimo( 'first day of next month midnight' ), 'Mesi dell\'anno' );
                $m = (int) wp_date( 'n' );
                return $da <= $a ? ( $m >= $da && $m <= $a ) : ( $m >= $da || $m <= $a );
            case 'time_range':
                $time_from = (string) $val( 'time_from' );
                $time_to   = (string) $val( 'time_to' );
                if ( $time_from === '' || $time_to === '' ) return true;
                $now = wp_date( 'H:i' );
                // La pagina cambia all'inizio della fascia e al minuto dopo la sua fine (fino alle 20:00 vuol dire
                // tutto il minuto 20:00): la cache tiene la pagina fino al primo di questi momenti, oggi o domani.
                $oggi    = wp_date( 'Y-m-d' );
                $domani  = wp_date( 'Y-m-d', self::prossimo( 'tomorrow' ) );
                $cambi   = [];
                foreach ( [ $oggi, $domani ] as $giorno ) {
                    $inizio = self::momento( $giorno . ' ' . $time_from );
                    $fine   = self::momento( $giorno . ' ' . $time_to );
                    if ( $inizio ) $cambi[] = $inizio;
                    if ( $fine ) $cambi[] = $fine + MINUTE_IN_SECONDS;
                }
                $futuri = array_filter( $cambi, static function ( $t ) { return $t > time(); } );
                if ( $futuri ) {
                    self::cache_fino_a( min( $futuri ), 'Fascia oraria' );
                }
                // Una fascia che passa la mezzanotte (dalle 22:00 alle 02:00) prima non si vedeva mai.
                return $time_from <= $time_to
                    ? ( ( $now >= $time_from ) && ( $now <= $time_to ) )
                    : ( ( $now >= $time_from ) || ( $now <= $time_to ) );
            case 'referrer_url':
                $cond_ref = $val( 'referrer' );
                if ( $cond_ref === '' ) return true;
                self::cache_mai( 'Provenienza' );
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- lettura read-only per filtro di visibilità (display condition referrer_url); nessuna modifica di stato; valore sanitizzato.
                $referrer = isset( $_SERVER['HTTP_REFERER'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_REFERER'] ) ) : '';
                return ( str_contains( $referrer, $cond_ref ) );
            case 'browser':
                $cond_browser = strtolower( (string) $val( 'browser' ) );
                if ( $cond_browser === '' ) return true;
                self::cache_mai( 'Browser' );
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- lettura read-only per filtro di visibilità (display condition browser); nessuna modifica di stato; valore sanitizzato.
                $ua = strtolower( isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '' );
                return ( str_contains( $ua, $cond_browser ) );
            case 'woo_cart_empty':
                if ( ! function_exists( 'WC' ) ) return true;
                $wc = WC();
                if ( ! $wc || ! $wc->cart ) return true;
                return $wc->cart->get_cart_contents_count() === 0;
            case 'woo_cart_has_items':
                if ( ! function_exists( 'WC' ) ) return false;
                $wc = WC();
                if ( ! $wc || ! $wc->cart ) return false;
                return $wc->cart->get_cart_contents_count() > 0;
            case 'custom_field_equals':
            case 'custom_field_not_empty':
            case 'custom_field_empty':
            case 'custom_field_contains':
            case 'custom_field_greater':
            case 'custom_field_less':
            case 'custom_field_date_past':
            case 'custom_field_date_future':
            case 'custom_field_date_today':
                // La condizione 2 ha le sue chiavi (cond_2_custom_field_key…): prima leggeva quelle della 1.
                $cf_pre   = 'cond_' . ( '' !== $prefix ? $prefix . '_' : '' );
                $cf_key   = $settings[ $cf_pre . 'custom_field_key' ] ?? ( $settings['cond_custom_field_key'] ?? '' );
                if ( $cf_key === '' ) return true;
                global $post;
                if ( ! is_a( $post, 'WP_Post' ) ) return false;
                $cf_raw = get_post_meta( $post->ID, $cf_key, true );
                $cf_value = (string) ( $settings[ $cf_pre . 'custom_field_value' ] ?? ( $settings['cond_custom_field_value'] ?? '' ) );
                if ( 'custom_field_equals' === $cond_type ) {
                    return $cf_raw === $cf_value;
                }
                if ( 'custom_field_contains' === $cond_type ) {
                    return '' !== $cf_value && is_scalar( $cf_raw ) && false !== mb_stripos( (string) $cf_raw, $cf_value );
                }
                if ( 'custom_field_greater' === $cond_type || 'custom_field_less' === $cond_type ) {
                    if ( ! is_numeric( $cf_raw ) || ! is_numeric( $cf_value ) ) return false;
                    return 'custom_field_greater' === $cond_type ? (float) $cf_raw > (float) $cf_value : (float) $cf_raw < (float) $cf_value;
                }
                // Le date di un campo (la data di un evento, la scadenza di un'offerta): AAAAMMGG di ACF, AAAA-MM-GG,
                // con l'ora, o un timestamp. «Già passata» e «Da venire» cambiano a quell'ora; «Oggi» a mezzanotte.
                if ( 0 === strpos( $cond_type, 'custom_field_date_' ) ) {
                    $quando = self::data_di_campo( $cf_raw );
                    if ( ! $quando ) return false;
                    $ora      = new DateTimeImmutable( 'now', wp_timezone() );
                    $con_ora  = '00:00:00' !== $quando->format( 'H:i:s' );
                    if ( 'custom_field_date_today' === $cond_type ) {
                        self::cache_fino_a( self::prossimo( 'tomorrow' ), 'Campo data: oggi' );
                        return $quando->format( 'Y-m-d' ) === $ora->format( 'Y-m-d' );
                    }
                    // Senza ora, una data è «passata» dal giorno dopo: l'evento di oggi è ancora da venire.
                    $limite = $con_ora ? $quando : $quando->modify( '+1 day' );
                    self::cache_fino_a( $limite->getTimestamp(), 'Campo data' );
                    $passata = $ora >= $limite;
                    return 'custom_field_date_past' === $cond_type ? $passata : ! $passata;
                }
                // «Campo pieno» / «Campo vuoto» (1.4.937): un titolo che si mostra solo se il campo sotto ha qualcosa
                // (l'autore di un canto, le fonti della scheda). Spazi e tag vuoti contano come vuoto.
                $cf_pieno = is_array( $cf_raw ) ? ! empty( array_filter( $cf_raw ) ) : '' !== trim( wp_strip_all_tags( (string) $cf_raw ) );
                return 'custom_field_not_empty' === $cond_type ? $cf_pieno : ! $cf_pieno;
            case 'acf_field_equals':
                $acf_key   = $settings['cond_acf_field'] ?? '';
                $acf_value = $settings['cond_acf_value'] ?? '';
                if ( $acf_key === '' ) return true;
                if ( ! function_exists( 'get_field' ) ) return true;
                return (string) get_field( $acf_key ) === $acf_value;
            case 'acf_field_not_empty':
                $acf_key = $settings['cond_acf_field'] ?? '';
                if ( $acf_key === '' ) return true;
                if ( ! function_exists( 'get_field' ) ) return true;
                $val = get_field( $acf_key );
                return ! empty( $val );
            case 'acf_field_empty':
                $acf_key = $settings['cond_acf_field'] ?? '';
                if ( $acf_key === '' ) return true;
                if ( ! function_exists( 'get_field' ) ) return true;
                $val = get_field( $acf_key );
                return empty( $val );
            case 'acf_field_contains':
                $acf_key   = $settings['cond_acf_field'] ?? '';
                $acf_value = $settings['cond_acf_value'] ?? '';
                if ( $acf_key === '' ) return true;
                if ( ! function_exists( 'get_field' ) ) return true;
                return ( str_contains( (string) get_field( $acf_key ), $acf_value ) );
            case 'acf_field_greater':
                $acf_key   = $settings['cond_acf_field'] ?? '';
                $acf_value = $settings['cond_acf_value'] ?? '';
                if ( $acf_key === '' ) return true;
                if ( ! function_exists( 'get_field' ) ) return true;
                return floatval( get_field( $acf_key ) ) > floatval( $acf_value );
            case 'acf_field_less':
                $acf_key   = $settings['cond_acf_field'] ?? '';
                $acf_value = $settings['cond_acf_value'] ?? '';
                if ( $acf_key === '' ) return true;
                if ( ! function_exists( 'get_field' ) ) return true;
                return floatval( get_field( $acf_key ) ) < floatval( $acf_value );

            // ── Advanced conditions ──────────────────────

            case 'taxonomy_has_term':
                $tax  = $settings['cond_taxonomy'] ?? '';
                $term = $settings['cond_term'] ?? '';
                if ( $tax === '' || $term === '' ) return true;
                global $post;
                if ( ! is_a( $post, 'WP_Post' ) ) return false;
                return has_term( $term, $tax, $post->ID );

            case 'taxonomy_not_has_term':
                $tax  = $settings['cond_taxonomy'] ?? '';
                $term = $settings['cond_term'] ?? '';
                if ( $tax === '' || $term === '' ) return true;
                global $post;
                if ( ! is_a( $post, 'WP_Post' ) ) return true;
                return ! has_term( $term, $tax, $post->ID );

            case 'is_child_of':
                $parent_id = absint( $settings['cond_parent_id'] ?? 0 );
                if ( $parent_id === 0 ) return true;
                global $post;
                if ( ! is_a( $post, 'WP_Post' ) ) return false;
                $ancestors = get_post_ancestors( $post->ID );
                return in_array( $parent_id, $ancestors, false );

            case 'page_template':
                $tpl = $settings['cond_page_template'] ?? '';
                if ( $tpl === '' ) return true;
                return get_page_template_slug() === $tpl;

            case 'is_taxonomy_archive':
                $tax = $settings['cond_taxonomy'] ?? '';
                if ( $tax === '' ) return is_tax() || is_category() || is_tag();
                return is_tax( $tax ) || ( $tax === 'category' ? is_category() : false ) || ( $tax === 'post_tag' ? is_tag() : false );

            case 'woo_product_category':
                if ( ! function_exists( 'is_product' ) ) return true;
                $cat = $settings['cond_woo_category'] ?? '';
                if ( $cat === '' ) return true;
                global $post;
                if ( ! is_a( $post, 'WP_Post' ) ) return false;
                return has_term( $cat, 'product_cat', $post->ID );

            case 'woo_cart_value_above':
                if ( ! function_exists( 'WC' ) ) return true;
                $wc = WC();
                if ( ! $wc || ! $wc->cart ) return true;
                $min = floatval( $settings['cond_cart_value'] ?? 0 );
                return floatval( $wc->cart->get_cart_contents_total() ) > $min;

            case 'woo_cart_value_below':
                if ( ! function_exists( 'WC' ) ) return true;
                $wc = WC();
                if ( ! $wc || ! $wc->cart ) return true;
                $max = floatval( $settings['cond_cart_value'] ?? 0 );
                return floatval( $wc->cart->get_cart_contents_total() ) < $max;

            case 'user_role_is':
                $role = $settings['cond_user_role_exact'] ?? '';
                if ( $role === '' ) return true;
                if ( ! is_user_logged_in() ) return false;
                $user = wp_get_current_user();
                return in_array( $role, $user->roles, true );

            case 'user_role_is_not':
                $role = $settings['cond_user_role_exact'] ?? '';
                if ( $role === '' ) return true;
                if ( ! is_user_logged_in() ) return true;
                $user = wp_get_current_user();
                return ! in_array( $role, $user->roles, true );

            case 'post_has_tag':
                $tag = $settings['cond_tag'] ?? '';
                if ( $tag === '' ) return true;
                return has_tag( $tag );

            case 'query_string_equals':
                $qs_key   = $settings['cond_qs_key'] ?? '';
                $qs_value = $settings['cond_qs_value'] ?? '';
                if ( $qs_key === '' ) return true;
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- lettura read-only per filtro di visibilità (display condition query_string_equals); nessuna modifica di stato; valore sanitizzato.
                $qs_actual = isset( $_GET[ $qs_key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $qs_key ] ) ) : null;
                return ( $qs_actual !== null && $qs_actual === $qs_value );

            default:
                return true;
        }
    }

    private function should_render_node( $node ) {
        // Skip tiles that are referenced by other tiles (rendered inline elsewhere)
        $node_id = $node['id'] ?? '';
        if ( $node_id !== '' && isset( self::$referenced_tile_ids[ $node_id ] ) ) {
            return false;
        }

        $adv = $node['advanced'] ?? [];

        // User role condition
        $role_cond = $adv['cond_user_role'] ?? '';
        if ( $role_cond !== '' ) {
            if ( $role_cond === 'logged_in' && ! is_user_logged_in() ) return false;
            if ( $role_cond === 'logged_out' && is_user_logged_in() ) return false;
            if ( ! in_array( $role_cond, [ 'logged_in', 'logged_out' ], true ) ) {
                // Specific role check
                $user = wp_get_current_user();
                if ( ! in_array( $role_cond, $user->roles ?? [], true ) ) return false;
            }
        }

        // Time-based conditions («Mostra dal» / «Mostra fino al», data e ora). La cache tiene la pagina fino al
        // prossimo dei due momenti (vedi cache_fino_a()).
        $now = current_time( 'mysql' );
        $show_from = $adv['cond_show_from'] ?? '';
        if ( $show_from !== '' ) {
            self::cache_fino_a( self::momento( substr( str_replace( 'T', ' ', $show_from ), 0, 16 ) ), 'Mostra dal' );
        }
        $show_until = $adv['cond_show_until'] ?? '';
        if ( $show_until !== '' ) {
            self::cache_fino_a( self::momento( substr( str_replace( 'T', ' ', $show_until ), 0, 16 ) ), 'Mostra fino al' );
        }
        if ( $show_from !== '' && $now < str_replace( 'T', ' ', $show_from ) ) return false;
        if ( $show_until !== '' && $now > str_replace( 'T', ' ', $show_until ) ) return false;

        // Per-post condition (show only on specific posts)
        $cond_post_ids = $adv['cond_post_ids'] ?? [];
        if ( ! empty( $cond_post_ids ) && is_array( $cond_post_ids ) ) {
            $current_post_id = (string) get_the_ID();
            if ( ! in_array( $current_post_id, $cond_post_ids, true ) ) return false;
        }

        // Taxonomy condition
        $cond_taxonomy = $adv['cond_taxonomy'] ?? '';
        $cond_term     = $adv['cond_term'] ?? '';
        if ( $cond_taxonomy !== '' && $cond_term !== '' ) {
            $pid = get_the_ID();
            if ( $pid ) {
                if ( ! has_term( $cond_term, $cond_taxonomy, $pid ) ) return false;
            }
        }

        // Post type condition
        $cond_post_type = $adv['cond_post_type'] ?? '';
        if ( $cond_post_type !== '' ) {
            if ( get_post_type() !== $cond_post_type ) return false;
        }

        return true;
    }

    /**
     * True se il sottoalbero contiene almeno un tile-leaf (non strutturale).
     * Usato in builder mode per marcare i wrapper vuoti con data-olo-empty="1".
     */
    private function has_leaf_descendant( $node ) {
        static $structural = [ 'section', 'row', 'column', 'inner-columns', 'inner-column' ];
        if ( empty( $node['children'] ) || ! is_array( $node['children'] ) ) return false;
        foreach ( $node['children'] as $child ) {
            $ctype = $child['type'] ?? '';
            if ( $ctype && ! in_array( $ctype, $structural, true ) ) return true;
            if ( $this->has_leaf_descendant( $child ) ) return true;
        }
        return false;
    }

    /**
     * Render a node (recursive dispatcher).
     */
    /** Profondità di annidamento delle chiamate render_node: serve a localizzare i link UNA sola volta (sul nodo radice). */
    private $link_depth = 0;

    private function render_node( $node, $manager, $template_id, &$hover_css_rules, &$tile_counter, $parent_is_grid = false ) {
        if ( ! $this->should_render_node( $node ) ) return '';
        $this->link_depth++;

        $type = $node['type'] ?? '';
        switch ( $type ) {
            case 'section':
                $html = $this->render_section_node( $node, $manager, $template_id, $hover_css_rules, $tile_counter );
                break;
            case 'row':
                $html = $this->render_row_node( $node, $manager, $template_id, $hover_css_rules, $tile_counter );
                break;
            case 'column':
                $html = $this->render_column_node( $node, $manager, $template_id, $hover_css_rules, $tile_counter, $parent_is_grid );
                break;
            case 'inner-columns':
                $html = $this->render_inner_columns_node( $node, $manager, $template_id, $hover_css_rules, $tile_counter );
                break;
            case 'inner-column':
                $html = $this->render_inner_column_node( $node, $manager, $template_id, $hover_css_rules, $tile_counter );
                break;
            case 'floatingpanel':
                $html = $this->render_floatingpanel_node( $node, $manager, $template_id, $hover_css_rules, $tile_counter );
                break;
            default:
                // Una tile del negozio nella pagina: l'avviso «Aggiunto al carrello» va stampato (solo lì).
                if ( 0 === strpos( (string) $type, 'woo_' ) && class_exists( 'Olobuild_Woo_Avviso_Carrello' ) ) {
                    Olobuild_Woo_Avviso_Carrello::serve();
                }
                $html = $this->render_element_node( $node, $manager, $template_id, $hover_css_rules, $tile_counter );
                $adv  = $node['advanced'] ?? [];
                $html = $this->maybe_lazy_wrap( $html, $type, $adv );
                break;
        }

        // In builder mode, inject data-olo-tile-id on the first HTML tag
        if ( $this->builder_mode && ! empty( $node['id'] ) && $html ) {
            $tile_id_attr = ' data-olo-tile-id="' . esc_attr( $node['id'] ) . '" data-olo-tile-type="' . esc_attr( $type ) . '"';
            // Mark structural containers without leaf descendants so the iframe CSS
            // can give them a visible min-height (otherwise they collapse to 0 and
            // are invisible in the canvas).
            $structural_types = [ 'section', 'row', 'column', 'inner-columns', 'inner-column' ];
            if ( in_array( $type, $structural_types, true ) && ! $this->has_leaf_descendant( $node ) ) {
                $tile_id_attr .= ' data-olo-empty="1"';
            }
            $html = preg_replace( '/^(\s*<\w+)/', '$1' . $tile_id_attr, $html, 1 );

            // Add data-olo-editable to text elements for inline editing
            $editable_map = [
                'headline'    => [ 'h1|h2|h3|h4|h5|h6' => 'heading' ],
                'text'        => [ 'p' => 'content' ],
                'button'      => [ 'a|button' => 'text' ],
                'iconbox'     => [ 'h3|h4|h5' => 'title', 'p' => 'description' ],
                'testimonial' => [ 'blockquote|q|p.olo-testi-quote' => 'quote' ],
                'counter'     => [ 'span.olo-counter-label|p' => 'label' ],
                'newsletter'  => [ 'h3' => 'title' ],
            ];
            if ( isset( $editable_map[ $type ] ) ) {
                foreach ( $editable_map[ $type ] as $tags => $field ) {
                    foreach ( explode( '|', $tags ) as $tag ) {
                        // Add data-olo-editable to first matching tag
                        $pattern = '/(<' . preg_quote( $tag, '/' ) . '(?:\s[^>]*)?)>/i';
                        $html = preg_replace( $pattern, '$1 data-olo-editable="' . $field . '">', $html, 1 );
                    }
                }
            }
        }

        $this->link_depth--;
        if ( $this->link_depth === 0 ) {
            $html = $this->localize_internal_links( self::link_privacy( $html ) );
        }

        return $html;
    }

    /**
     * Il link «/privacy-policy/» dei temi e dei blocchi (piè di pagina, menu, testi) porta alla pagina della privacy che
     * il sito ha davvero (Impostazioni → Privacy), che non sempre si chiama così: sul sottosito è /privacy/ e il link
     * finiva su una pagina che non c'è (3 nov 2026). Come il consenso del modulo (Olobuild_Form_Tile). Senza una pagina
     * della privacy pubblicata il link resta com'è. Il risultato è già col percorso del sito: localize_internal_links lo salta.
     */
    private static function link_privacy( $html ) {
        if ( ! is_string( $html ) || false === stripos( $html, 'href="/privacy-policy' ) ) {
            return $html;
        }
        static $dove = null;
        if ( null === $dove ) {
            $url  = function_exists( 'get_privacy_policy_url' ) ? (string) get_privacy_policy_url() : '';
            $dove = '' === $url ? '' : wp_make_link_relative( $url );
        }
        if ( '' === $dove ) {
            return $html;
        }
        return (string) preg_replace( '#\shref="/privacy-policy/?"#i', ' href="' . esc_attr( $dove ) . '"', $html );
    }

    /**
     * Prefissa il base path dell'installazione (es. /olobuild) ai link interni
     * root-relative (href="/...") — necessario quando WordPress è installato in una
     * SOTTOCARTELLA. No-op se il sito è in root. Idempotente: salta i link che già
     * iniziano col base path, gli URL assoluti/protocol-relative, le ancore e mailto/tel.
     */
    private function localize_internal_links( $html ) {
        if ( ! is_string( $html ) || $html === '' ) return $html;
        $base = rtrim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
        if ( $base === '' || $base === '/' ) return $html; // sito in root → nessuna modifica
        return preg_replace_callback(
            '/\shref="(\/(?!\/)[^"]*)"/i',
            function ( $m ) use ( $base ) {
                $url = $m[1];
                if ( strpos( $url, $base . '/' ) === 0 || $url === $base ) return $m[0]; // già col base
                return ' href="' . $base . $url . '"';
            },
            $html
        );
    }

    /**
     * Wrap non-interactive tiles in a lazy container for deferred rendering.
     * The IntersectionObserver script in the footer will move <template> content into the DOM when visible.
     * The first 3 element tiles are rendered immediately (above the fold).
     */
    private function maybe_lazy_wrap( $html, $type, $advanced = [] ) {
        // Builder mode: no lazy loading (iframe needs all tiles visible)
        if ( $this->builder_mode ) return $html;

        // Motori di ricerca e delle IA: la pagina intera, senza <template> (pagina_intera()).
        if ( self::pagina_intera() ) return $html;

        // Types that must NOT be lazy-loaded (interactive, form-based, map, or relying
        // on inline scripts that won't re-run when cloned from <template>).
        static $no_lazy = [
            'form', 'map', 'search', 'livesearch', 'servicesearch', 'booking',
            'bookingpicker', 'calendar', 'loginform', 'scrollprogress',
            'popup', 'megamenu', 'navmenu', 'togglebtn',
            'blendtext', 'textmask', 'shatteredimage', 'svganimator',
            // filmreel (scroll_mode pin): riserva l'altezza della corsa al load — col
            // placeholder lazy da 50px un salto da scrollbar atterra oltre la sezione
            // prima che esista e il pin non aggancia. evonotes: layer globale che si
            // ancora alle sezioni della pagina, deve nascere al load.
            'filmreel', 'evonotes',
            // menuanchor: il punto di ancoraggio deve esistere nel DOM al load,
            // altrimenti i link #anchor (navigazione, salti alle fermate cover-h)
            // non trovano il bersaglio finché la sezione non viene materializzata.
            'menuanchor',
            // bottombar: barra fixed "sempre visibile" (credits). Il position:fixed è
            // inline nel tile (non via advanced.position_mode), quindi il check fixed più
            // sotto non lo intercetta: senza questo apparirebbe solo scrollando fino al
            // footer e poi resterebbe fisso. Deve nascere nel DOM al load.
            'bottombar',
            // marquee: con vskew o drag_scroll il runtime è uno script inline che non
            // ri-gira quando la tile viene clonata dal <template> lazy — nastro senza
            // skew né trascinamento. Tile leggera (testo/loghi): sempre eager.
            'marquee',
            // checkout WooCommerce: checkout.js si aggancia a form.checkout al DOM ready.
            // Un form nato dopo da un <template> resta senza AJAX né validazione e i
            // gateway JS non partono: l'ordine non si completa.
            'woo_checkout', 'woo_checkout_multistep',
        ];
        if ( in_array( $type, $no_lazy, true ) ) {
            return $html;
        }

        // Tile di altri plugin interattive come quelle qui sopra (OLObooking: ricerca, mappa, modulo di
        // prenotazione, che ha anche lo sticky): il plugin le dichiara e nascono subito. Pigre, i loro
        // script all'avvio non le trovavano e lo sticky restava chiuso nel div del segnaposto.
        static $eager_esterne = null;
        if ( null === $eager_esterne ) {
            $eager_esterne = array_values( array_filter( array_map( 'strval', (array) apply_filters( 'olobuild_eager_tiles', [] ) ) ) );
        }
        if ( $eager_esterne && in_array( $type, $eager_esterne, true ) ) {
            return $html;
        }

        // Torna su «Fisso nell'angolo dello schermo» (1.4.762): sta nel piè di pagina ma deve comparire dopo
        // i primi px di scorrimento. Pigro, nasceva solo arrivando al piè di pagina (come la Barra fissa).
        if ( 'totop' === $type && false !== strpos( $html, 'olo-totop--fisso' ) ) {
            return $html;
        }

        // Famiglia OLOX (replica olotheme.com): tile scroll-driven, interattive o
        // fixed con runtime inizializzato al DOMContentLoaded (olox.js) — mai lazy.
        if ( strpos( $type, 'olox' ) === 0 ) {
            return $html;
        }

        // Effetti "tutta la pagina" (overlay fisso, es. ParticleFX/Goo con Ambito=Pagina):
        // devono attivarsi al caricamento, non quando lo scroll raggiunge il tile.
        if ( strpos( $html, '"scope":"page"' ) !== false ) {
            return $html;
        }

        // Fixed/sticky positioned tiles: placeholder won't be in viewport flow.
        // Anche «Scroll fisso» (advanced.sticky, storicamente settings.sticky): lo sticky resta fermo solo
        // dentro il genitore diretto, e il div del lazy è alto quanto la tile → non restava fermo affatto.
        // Il wrapper che porta position: sticky è il primo tag dell'html della tile.
        $pos = $advanced['position_mode'] ?? 'static';
        if ( in_array( $pos, [ 'fixed', 'sticky' ], true ) || ! empty( $advanced['sticky'] )
            || preg_match( '/^\s*<[^>]*\bposition:\s*sticky/', $html ) ) {
            return $html;
        }

        // Effetti con uno script di pagina che raccoglie le tile UNA volta, al caricamento: inclinazione
        // 3D, inseguimento del cursore, torcia, pennellata, effetti allo scorrimento, assemblaggio, test A/B,
        // galleria di sfondo. Una tile nata dopo da un <template> restava senza effetto (6 ott 2026:
        // inclinazione e torcia ferme sulla pagina Opzioni avanzate). Anche quando l'effetto sta su
        // una tile figlia: l'HTML qui contiene tutto il sottoalbero.
        if ( preg_match( '/\sdata-olo-(?:tilt|tilt-items|track|spotlight|smear|scroll-fx|assembly|ab-test|bg-gallery)[\s=>]/', $html ) ) {
            return $html;
        }

        // Le tile della prima sezione e comunque le prime 3 del template nascono subito (sopra la piega).
        $this->lazy_contatore++;
        if ( $this->sezione_in_cima || $this->lazy_contatore <= 3 ) {
            return $html;
        }

        // Il wrapper eredita la larghezza "Contenuto" dell'elemento: senza, un
        // div block romperebbe l'affiancamento delle tile inline (la tile lazy
        // andrebbe a capo da sola anche con tile_width=inline).
        $lazy_class = ( ( $advanced['tile_width'] ?? 'full' ) === 'inline' ) ? ' class="olo-tile-inline"' : '';
        return '<div data-olo-lazy' . $lazy_class . '><template class="olo-lazy-content">' . $html . '</template><div class="olo-lazy-ph" style="min-height:50px"></div></div>';
    }


    /**
     * Tile che montano il controllo «Ombra» condiviso senza renderlo da nessuna
     * parte: per queste l'ombra la disegna il wrapper dell'elemento. Elenco
     * ricavato meccanicamente (il config importa shadowField, il renderer PHP non
     * nomina mai la chiave 'shadow') e verificato dall'audit, non scritto a memoria:
     * `node scripts/audit-ui-standard.mjs` fallisce se diverge dal codice o dal
     * gemello JS in GridCell.vue.
     *
     * @param string $type Slug della tile.
     * @return bool
     */
    private static function tile_ombra_non_resa( $type ) {
        static $elenco = [
            'alert', 'animatedheading', 'audio', 'badge', 'breadcrumbs', 'chart', 'code',
            'counter', 'desclist', 'gallery', 'headline', 'html', 'icon', 'iconlist',
            'lightbox', 'linkinbio', 'livesearch', 'loginform', 'lottie', 'map', 'marquee',
            'nav', 'offcanvas', 'overlay', 'pagetitlebar', 'popover', 'postnavigation',
            'pricelist', 'pricing', 'progress', 'progresstracker', 'quotation', 'readingtime',
            'search', 'shortcode', 'social', 'starrating', 'subnav', 'svganimator', 'table',
            'templateembed', 'textmask', 'toc', 'totop', 'variablespecimen', 'viewer360',
            'woo_cross_sells', 'woo_products', 'woo_product_bundle', 'woo_product_filter',
            'woo_product_gallery_slider', 'woo_quickview', 'woo_recently_viewed',
            'woo_wishlist',
        ];
        return in_array( (string) $type, $elenco, true );
    }

    /**
     * Tile che applicano lo «Stile tipografico» da sé, a un elemento preciso.
     * Per tutte le altre la classe `olo-typo-<id>` sul wrapper porta lo stile a
     * ogni testo: qui no, perché la tile decide cosa prendere dallo stile e cosa
     * tenere di suo. Section Header e Statstrip lo applicano al solo titolo /
     * valore; badge, pulsante e barra in basso ne prendono la famiglia (il
     * pulsante anche il peso) ma tengono maiuscolo e spaziatura propri; headline
     * e finder lo applicano ai propri elementi.
     * ⚠️ Con la classe sul wrapper le regole arrivavano allo <span> del testo e
     * scavalcavano quei valori: i 102 badge e i 35 pulsanti OLOX avevano perso
     * maiuscolo e spaziatura (1.4.457→465).
     * Gemello JS: STILE_TIPOGRAFICO_PROPRIO in GridCell.vue (l'audit li confronta,
     * e controlla che ogni tile dell'elenco legga davvero typography_preset).
     *
     * @param string $type Slug della tile.
     * @return bool
     */
    private static function tile_stile_tipografico_proprio( $type ) {
        static $elenco = [ 'section-header', 'statstrip', 'badge', 'button', 'bottombar', 'finder', 'headline' ];
        return in_array( (string) $type, $elenco, true );
    }

    /**
     * Stile del CONTENITORE di una tile atomica (badge, pulsante, icona, divisore,
     * spaziatore, interruttore). Il wrapper resta trasparente e senza cornice:
     * sfondo, raggio, bordo, effetti bordo, ombra e filtro sfondo si tolgono in ogni
     * stato (anche hover) e per ogni dispositivo, prima di passare lo stile agli
     * helper del wrapper. Prima si toglievano solo i valori base, e un'ombra o un
     * bordo impostati in hover o per il telefono disegnavano ancora un rettangolo
     * attorno al vuoto. Margini, padding, dimensioni, trasformazioni, opacità,
     * ombra del testo e maschera restano: agiscono davvero.
     * Gemello inspector: styleFieldsBase() non mostra quei controlli alle atomiche.
     *
     * @param array $style Stile del nodo.
     * @return array
     */
    private static function stile_contenitore_atomico( array $style ) {
        $pulisci = static function ( array $s ) {
            foreach ( array_keys( $s ) as $k ) {
                $base = preg_replace( '/_(widescreen|tablet_landscape|tablet|mobile_landscape|mobile)$/', '', (string) $k );
                if ( preg_match( '/^(bg|bg_color|border|border_radius|border_hover|border_color|border_width|border_style|border_effect.*|shadow.*|box_shadow_.*|backdrop_.*)$/', $base ) ) {
                    unset( $s[ $k ] );
                }
            }
            return $s;
        };
        $out = $pulisci( $style );
        if ( isset( $style['hover'] ) && is_array( $style['hover'] ) ) {
            $out['hover'] = $pulisci( $style['hover'] );
        }
        return $out;
    }

    private function render_element_node( $node, $manager, $template_id, &$hover_css_rules, &$tile_counter ) {
        // Resolve global widget
        if ( ! empty( $node['global_id'] ) ) {
            global $wpdb;
            $t_widgets = Olobuild_Database::table( 'global_widgets' );
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- tabella custom del plugin (olobuild_global_widgets); nessun equivalente WP_Query; lookup per id su PK, valore passato via $wpdb->prepare con placeholder %d; risultato non cacheabile (può cambiare salvando il widget globale).
            $gw = $wpdb->get_row( $wpdb->prepare(
                "SELECT tile_data FROM {$t_widgets} WHERE id = %d",
                absint( $node['global_id'] )
            ) );
            if ( $gw ) {
                $resolved = json_decode( $gw->tile_data, true );
                if ( is_array( $resolved ) ) {
                    $node = array_merge( $node, $resolved );
                    // Keep the global_id for reference
                    $node['global_id'] = absint( $node['global_id'] );
                }
            }
        }

        $type = $node['type'] ?? '';
        $settings = $node['settings'] ?? [];

        // Legacy tile migration filter: permette ad altri plugin (es. olo-booking)
        // di remappare type+settings di tile legacy ai nuovi equivalenti senza
        // duplicare le classi PHP. Il filter riceve [type, settings] e può
        // restituire la stessa coppia modificata.
        // Esempio in olo-booking:
        //   add_filter( 'olobuild_tile_legacy_migrate', function( $tile, $node ) {
        //       if ( $tile['type'] === 'servicegallery' ) {
        //           $tile['type']     = 'ac-gallery';
        //           $tile['settings'] = $remapped;
        //       }
        //       return $tile;
        //   }, 10, 2 );
        $migrated = apply_filters(
            'olobuild_tile_legacy_migrate',
            [ 'type' => $type, 'settings' => $settings ],
            $node
        );
        if ( is_array( $migrated ) ) {
            if ( isset( $migrated['type'] ) && is_string( $migrated['type'] ) ) {
                $type = $migrated['type'];
            }
            if ( isset( $migrated['settings'] ) && is_array( $migrated['settings'] ) ) {
                $settings = $migrated['settings'];
            }
        }

        $tile_instance = $manager->get_tile( $type );
        if ( ! $tile_instance ) return '';

        $style    = $node['style'] ?? [];
        $advanced = $node['advanced'] ?? [];

        // Builder mode flag: i tile possono leggere $settings['_builder_mode'] per
        // disabilitare comportamenti pesanti durante l'editing (es. video autoplay,
        // form submit, mapJS init, ecc.).
        if ( $this->builder_mode ) {
            $settings['_builder_mode'] = true;
        }

        // Conditional visibility check — skip rendering entirely if condition not met
        if ( ! $this->check_conditions( $settings ) ) {
            return '';
        }

        // A/B Testing: check if this tile has an active test
        $ab_test_data = null;
        $tile_id = $node['id'] ?? '';
        if ( class_exists( 'Olobuild_AB_Testing' ) ) {
            if ( ! empty( $tile_id ) ) {
                if ( ! empty( $template_id ) ) {
                    $ab_test_data = Olobuild_AB_Testing::get_active_test_for_tile( $tile_id, $template_id );
                    if ( $ab_test_data ) {
                        // Override tile settings with the assigned variant settings
                        $variant_settings = $ab_test_data['settings'];
                        if ( is_array( $variant_settings ) ) {
                            $settings = array_merge( $settings, $variant_settings );
                        }
                    }
                }
            }
        }

        // Dynamic content resolution
        $dynamic = $node['dynamic'] ?? [];
        if ( ! empty( $dynamic ) ) {
            $dc = new Olobuild_Dynamic_Content();
            $post_id = get_the_ID();

            // Multi-item query
            if ( ! empty( $dynamic['_query']['enabled'] ) ) {
                // Il ripetitore da riempire lo salva il pannello (items_key, dalla 1.4.583): vale per qualsiasi
                // tile; le query salvate prima usano l'elenco storico di get_items_key().
                $items_key = sanitize_key( (string) ( $dynamic['_query']['items_key'] ?? '' ) );
                if ( '' === $items_key ) {
                    $items_key = $this->get_items_key( $type );
                }
                $item_map = $dynamic['_itemMap'] ?? [];
                if ( 'images' === ( $dynamic['_query']['source'] ?? '' ) ) {
                    // Foto di un campo del post (la galleria, le foto 360°…): una voce per foto. Senza foto
                    // l'elemento non si disegna, né i suoi margini (una baita senza foto 360° non ha un tour
                    // vuoto); nel builder resta il contenuto di esempio, per vederlo e modificarlo.
                    $ids = $dc->image_list_ids( (string) ( $dynamic['_query']['images_key'] ?? '' ), (int) $post_id );
                    $max = absint( $dynamic['_query']['images_max'] ?? 0 );
                    if ( $max > 0 ) {
                        $ids = array_slice( $ids, 0, $max );
                    }
                    if ( empty( $ids ) ) {
                        if ( ! $this->builder_mode ) {
                            return '';
                        }
                    } elseif ( ! empty( $item_map ) ) {
                        $settings[ $items_key ] = $dc->build_items_from_images( $ids, $item_map );
                    }
                } elseif ( 'righe' === ( $dynamic['_query']['source'] ?? '' ) ) {
                    // Righe di un campo del contenuto (le mostre di un'opera, le misure di un prodotto): una voce per
                    // riga. Senza righe l'elemento non si disegna; nel builder resta il contenuto di esempio.
                    $righe = $dc->righe_di_un_campo( (string) ( $dynamic['_query']['righe_key'] ?? '' ), (int) $post_id );
                    $max   = absint( $dynamic['_query']['righe_max'] ?? 0 );
                    if ( $max > 0 ) {
                        $righe = array_slice( $righe, 0, $max );
                    }
                    if ( empty( $righe ) ) {
                        if ( ! $this->builder_mode ) {
                            return '';
                        }
                    } elseif ( ! empty( $item_map ) ) {
                        $settings[ $items_key ] = $dc->build_items_from_righe( $righe, $item_map );
                    }
                } else {
                    $posts = $dc->resolve_query( $dynamic['_query'] );
                    if ( ! empty( $posts ) && ! empty( $item_map ) ) {
                        $settings[ $items_key ] = $dc->build_items_from_query( $posts, $item_map );
                    }
                }
            }

            // Single field bindings
            $vuoti = [];
            foreach ( $dynamic as $field_key => $binding ) {
                if ( ! is_array( $binding ) ) continue;
                if ( str_starts_with( $field_key, '_' ) ) continue; // skip _query, _itemMap
                $source = $binding['source'] ?? '';
                $field  = $binding['field'] ?? '';
                if ( $source && $field ) {
                    // HTML intero (il testo lungo di uno spettacolo, con foto, video e gallerie): la tile ne riceve il
                    // segnaposto e il valore si scrive a tile disegnata (resolve_tokens, in fondo), senza il suo filtro.
                    $segnaposto = Olobuild_Dynamic_Content::segnaposto_html( $source, $field );
                    if ( '' !== $segnaposto && false === strpos( (string) $field_key, '.' ) ) {
                        $settings[ $field_key ] = $segnaposto;
                        continue;
                    }
                    $resolved = $dc->resolve_field( $source, $field, $post_id );
                    if ( is_scalar( $resolved ) && '' === trim( (string) $resolved ) ) {
                        $vuoti[ $field_key ] = true;
                    }
                    if ( $resolved !== null && false !== strpos( (string) $field_key, '.' ) ) {
                        // Campo dentro un oggetto («media_bg.image_url», la foto dello sfondo di una hero): si scrive al
                        // suo posto se l'oggetto c'è, e solo con un valore, così senza foto resta quella del template.
                        $pezzi  = explode( '.', (string) $field_key );
                        $ultimo = array_pop( $pezzi );
                        $ref    = &$settings;
                        $c_e    = true;
                        foreach ( $pezzi as $pezzo ) {
                            // «items.@il-2.link»: la voce del ripetitore con quell'id, non quella in quella posizione,
                            // così il collegamento resta alla sua voce anche se le voci si spostano (17 nov 2026).
                            if ( '' !== $pezzo && '@' === $pezzo[0] && is_array( $ref ) ) {
                                $cercato = substr( $pezzo, 1 );
                                $pezzo   = null;
                                foreach ( $ref as $indice => $voce ) {
                                    if ( is_array( $voce ) && (string) ( $voce['id'] ?? '' ) === $cercato ) {
                                        $pezzo = $indice;
                                        break;
                                    }
                                }
                                if ( null === $pezzo ) {
                                    $c_e = false;
                                    break;
                                }
                            }
                            if ( ! isset( $ref[ $pezzo ] ) || ! is_array( $ref[ $pezzo ] ) ) {
                                $c_e = false;
                                break;
                            }
                            $ref = &$ref[ $pezzo ];
                        }
                        if ( $c_e && '' !== $ultimo && '' !== trim( (string) ( is_scalar( $resolved ) ? $resolved : '' ) ) ) {
                            $ref[ $ultimo ] = $resolved;
                        }
                        unset( $ref );
                    } elseif ( $resolved !== null ) {
                        $settings[ $field_key ] = $resolved;
                    }
                }
            }
            // Un pulsante col testo dinamico vuoto e senza icona non si disegna (i Biglietti di uno spettacolo senza
            // link, esaurito o annullato), come fa la hero col suo: prima restava una pillola vuota. Nel builder resta.
            if ( 'button' === $type && ! empty( $vuoti['text'] ) && empty( $settings['icon'] ) && ! $this->builder_mode ) {
                return '';
            }
            // Né un pulsante col link dinamico vuoto (17 nov 2026, link dinamici): non porterebbe da nessuna parte, come
            // «Negozio successivo» sull'ultimo negozio o «Come arrivare» in un negozio senza mappa. Nel builder resta.
            if ( 'button' === $type && ! empty( $vuoti['url'] ) && ! $this->builder_mode ) {
                return '';
            }
            // Un video col link dinamico vuoto (il contenuto non ha video nel suo campo) e senza file non si disegna: sul
            // sito restava il riquadro scuro «Inserisci un URL video». Nel builder resta.
            if ( 'video' === $type && ( ! empty( $vuoti['video_url'] ) || ! empty( $vuoti['file_url'] ) ) && ! $this->builder_mode
                && '' === trim( (string) ( $settings['video_url'] ?? '' ) ) && '' === trim( (string) ( $settings['file_url'] ?? '' ) ) ) {
                return '';
            }
        }

        // Migrazione legacy hero: prima della v3.55.13 la tile hero aveva il proprio
        // sistema di sfondo nei settings (bg_type/bg_color/bg_image/bg_video/overlay_*).
        // Ora usa style.bg come tutti gli altri tile. Convertiamo on-the-fly i template
        // salvati prima della migrazione, così wrapper e overlay vengono renderizzati.
        if ( $type === 'hero' && empty( $style['bg'] ) && empty( $settings['bg'] ) && ! empty( $settings['bg_type'] ) ) {
            $settings['bg'] = $this->migrate_legacy_hero_bg( $settings );
        }

        // Per element tile il field "bg" (Sfondo creativo) è dichiarato in fields[] del config,
        // quindi viene salvato in node.settings — non in node.style come per le sezioni.
        // Merge: se settings.bg/bg_color è settato e style non lo è, usa quello dei settings.
        $bg_source = $style;
        // Tile che disegnano da sé lo Sfondo dei settings sul proprio elemento (pannello media unico):
        // il contenitore non lo ridipinge. Sotto un elemento arrotondato se ne vedevano gli angoli vivi
        // (CTA Banner), una foto o un velo comparivano due volte e un video di sfondo partiva due volte.
        // Fuori dall'elenco il Trip Finder: la barra copre tutto il suo elemento, e il suo «Sfondo
        // completo» si vede solo nel padding del contenitore.
        $SFONDO_PROPRIO = [ 'announcementbar', 'audiohero', 'beforeafter', 'categoryrail', 'chathero', 'cta-banner', 'featuredstory', 'filmreel', 'glowgallery', 'glowhero', 'imagehero', 'introsplit', 'marquee', 'masthead', 'matchfixtures', 'mediacta', 'northquoteslider', 'northvideohero', 'particlefx', 'photocover', 'productgrid', 'producthero', 'scrubtext', 'searchhero', 'showcasegrid', 'smearhero', 'studiohero', 'terminalhero', 'themedemos' ];
        if ( empty( $bg_source['bg'] ) && ! empty( $settings['bg'] ) && ! in_array( $type, $SFONDO_PROPRIO, true ) ) $bg_source['bg'] = $settings['bg'];
        // Tile in cui bg_color è il colore di un loro elemento, non del contenitore: «Aggiungi al carrello» lo usa per
        // il pulsante, e il riquadro della tile (quantità compresa) si tingeva tutto di quel colore. Lo stesso per le
        // schede (16 nov 2026): con la Testimonianza in griglia e le card del Query Loop il colore riempiva lo spazio
        // fra le schede (sembravano un blocco unico), dietro la scheda arrotondata della Tabella prezzi e dietro la
        // casella della Ricerca si vedevano gli angoli vivi del contenitore.
        // L'Editoriale della Testimonianza non ha schede: lì il colore resta quello del riquadro (un modello della
        // libreria ci conta per il fondo scuro sotto la citazione chiara).
        $BG_COLOR_DELL_ELEMENTO = [ 'woo_addtocart', 'testimonial', 'pricing', 'queryloop', 'search' ];
        $bg_dell_elemento       = in_array( $type, $BG_COLOR_DELL_ELEMENTO, true )
            && ! ( 'testimonial' === $type && 'editorial' === ( $settings['layout'] ?? '' ) );
        if ( empty( $bg_source['bg_color'] ) && ! empty( $settings['bg_color'] ) && ! $bg_dell_elemento ) $bg_source['bg_color'] = $settings['bg_color'];

        // v1.0.55 — Tile ATOMICHE (button/icon/divider/spacer/togglebtn): wrapper SEMPRE
        // trasparente, ignora qualsiasi bg in style/settings (il bg appartiene all'elemento
        // interno, non al wrapper). Specchio della guardia ATOMIC_TILE_TYPES nel JS
        // useBackgroundStyle.js — regola HARD: nessun pulsante colora lo spazio circostante.
        $ATOMIC_TILES = [ 'button', 'icon', 'divider', 'spacer', 'togglebtn', 'badge' ];
        if ( in_array( $type, $ATOMIC_TILES, true ) ) {
            $bg_source = [ 'bg' => [ 'type' => 'none' ] ];
        }

        $tile_bg      = $this->css->get_effective_bg( $bg_source );
        $is_fullwidth = ! empty( $style['full_width'] );
        $has_bg_image   = ( $tile_bg['type'] === 'image' && ! empty( $tile_bg['image_url'] ) );
        $has_bg_video   = ( $tile_bg['type'] === 'video' && ! empty( $tile_bg['video_url'] ) );
        $has_bg_gallery = ( $tile_bg['type'] === 'gallery' && ! empty( $tile_bg['gallery_images'] ) && is_array( $tile_bg['gallery_images'] ) );
        $has_bg_any     = ( $tile_bg['type'] !== 'none' );
        $has_overlay    = ( $has_bg_any && ! empty( $tile_bg['overlay_opacity'] ) && intval( $tile_bg['overlay_opacity'] ) > 0 ) || Olobuild_CSS_Builder::ha_grana( $tile_bg );

        // Build inline styles (custom values that UIkit can't handle)
        $inline_styles = [];

        // Background base (solo se non c'è image/video — quelli sono layer separati)
        if ( ! $has_bg_image && ! $has_bg_video ) {
            $bg_css = $this->css->get_bg_inline_css( $tile_bg );
            if ( $bg_css ) $inline_styles[] = $bg_css;
        }

        // v1.0.55 — Per tile atomiche il wrapper NON eredita text_color/border_radius/shadow:
        // quei valori vanno SOLO sull'elemento interno, non sull'area circostante.
        $is_atomic_tile = in_array( $type, $ATOMIC_TILES, true );

        // Text color (preset stilistici applicano color al wrapper → i discendenti ereditano).
        if ( ! $is_atomic_tile && ! empty( $style['text_color'] ) ) {
            $inline_styles[] = 'color: ' . esc_attr( $style['text_color'] );
        }

        // UIkit shadow class — solo per elementi con sfondo (box-shadow segue border-radius).
        // Per elementi trasparenti, drop-shadow filter viene applicato dopo l'helper.
        $shadow_class = '';
        if ( ! empty( $style['shadow'] ) && $has_bg_any ) {
            $uk_shadow_map = [
                'sm' => 'uk-box-shadow-small',
                'md' => 'uk-box-shadow-medium',
                'lg' => 'uk-box-shadow-large',
                'xl' => 'uk-box-shadow-xlarge',
            ];
            if ( isset( $uk_shadow_map[ $style['shadow'] ] ) ) {
                $shadow_class = $uk_shadow_map[ $style['shadow'] ];
            }
        }

        // $pos_mode è usato anche più sotto (scrollspy_attr, sticky_attr, fixed-position
        // body-mount) — lo calcoliamo qui per averlo disponibile fuori dall'helper.
        $pos_mode = $advanced['position_mode'] ?? 'static';

        // Helper unificato: margin/padding/border-radius/border/opacity/flex/transform/
        // box-shadow inline/text-shadow/backdrop/overflow/dimensions/mask/custom_css/position.
        // `apply_box_shadow=false` per element trasparenti — usano drop-shadow filter sotto.
        // v1.0.55 — Per atomic: passiamo style filtrato, così gli helper applicano al
        // wrapper solo margin/padding/dimensions/flex/transform/etc. Lo stesso stile
        // filtrato va anche a hover e per-dispositivo, più sotto.
        $box_style = $is_atomic_tile ? self::stile_contenitore_atomico( $style ) : $style;
        $this->apply_common_box_styles(
            $inline_styles, $box_style, $settings, $advanced,
            [ 'apply_box_shadow' => (bool) $has_bg_any && ! $is_atomic_tile, 'backdrop_come_variabile' => 'megamenu' === $type ]
        );

        // Drop-shadow filter per element trasparenti (segue forma SVG/icone via clip-path).
        // Non per atomic: il drop-shadow apparirebbe attorno all'area del wrapper.
        if ( ! $has_bg_any && ! $is_atomic_tile ) {
            $drop_shadow = $this->css->build_drop_shadow_css( $style );
            if ( $drop_shadow ) {
                $inline_styles[] = 'filter: ' . $drop_shadow;
            }
        }

        // ── Ombra DELLA TILE (settings['shadow'], dal gruppo condiviso shadowField) ──
        // 110 tile montano quel controllo. 54 non lo disegnano da nessuna parte: si
        // sceglieva «Ombra media» e sulla pagina non succedeva niente. Qui l'ombra
        // viene resa per quelle soltanto — le altre se la disegnano già sul pezzo
        // giusto (la card, il pannello) e toccarle ne farebbe comparire due.
        // La FORMA segue la stessa regola che il prodotto usa già per l'ombra del
        // wrapper, due righe più sopra: box-shadow se c'è uno sfondo (il rettangolo
        // è davvero lì), drop-shadow se il wrapper è trasparente — così l'ombra
        // segue la sagoma visibile (la pillina di un badge, non il suo contenitore).
        if ( self::tile_ombra_non_resa( $node['type'] ?? '' ) ) {
            $ombra_tile = $settings['shadow'] ?? 'none';
            if ( $ombra_tile && $ombra_tile !== 'none' ) {
                if ( $has_bg_any ) {
                    $val = Olobuild_Tile_Utils::shadow_value( $settings, 'shadow' );
                    if ( $val && $val !== 'none' ) {
                        $inline_styles[] = 'box-shadow: ' . $val;
                    }
                } else {
                    $val = $this->css->build_drop_shadow_css( $settings );
                    if ( $val ) {
                        $inline_styles[] = 'filter: ' . $val;
                    }
                }
            }
        }

        // Build classes
        $classes = [ 'olo-frontend-tile' ];
        $typo_class = self::tile_stile_tipografico_proprio( $type ) ? '' : $this->typo_preset_class( $settings );
        if ( $typo_class ) $classes[] = $typo_class;
        if ( $shadow_class ) $classes[] = $shadow_class;
        if ( $is_fullwidth ) $classes[] = 'olo-tile-fullwidth';
        // Larghezza adattata al contenuto (Avanzate → Posizionamento): tile
        // inline-block, più tile "adattate" consecutive si affiancano.
        if ( ( $advanced['tile_width'] ?? 'full' ) === 'inline' ) $classes[] = 'olo-tile-inline';
        if ( $has_bg_image || $has_bg_video || $has_bg_gallery || $has_overlay ) { $classes[] = 'uk-position-relative'; $inline_styles[] = 'overflow: clip'; }
        // NOTA: qui c'era anche un `overflow: clip` per il solo border_radius. Era
        // morto da tempo — veniva aggiunto dopo che l'attributo style era gia'
        // composto — e riattivarlo avrebbe iniziato a tagliare il contenuto di
        // tile arrotondate gia' pubblicate, senza che nessuno l'abbia chiesto.
        // Il canvas (GridCell) clippa per lo SFONDO, non per il raggio: qui si fa
        // lo stesso, cosi' i due render restano d'accordo.
        if ( ! empty( $advanced['css_classes'] ) ) {
            $classes[] = esc_attr( $advanced['css_classes'] );
        }

        // Entrance animation — stesso blocco del telaio. Prima la tile applicava solo
        // la classe: durata, ritardo, curva e intensita' si vedevano nel builder e
        // sparivano sul sito, che e' il modo peggiore in cui un comando puo' mentire.
        $this->apply_entrance_animation( $settings, $classes, $inline_styles );

        // L'attributo style si compone QUI, non prima: sopra ci sono ancora
        // aggiunte a $inline_styles (overflow: clip dello sfondo e del raggio, e
        // le variabili dell'animazione d'ingresso). Componendolo piu' in alto,
        // come faceva prima, quelle dichiarazioni venivano scartate in silenzio:
        // nessun errore, semplicemente non arrivavano in pagina.
        $style_attr = implode( '; ', $inline_styles );

        // Responsive visibility — 5 breakpoints
        if ( isset( $advanced['visible_desktop'] ) && $advanced['visible_desktop'] === false ) {
            $classes[] = 'olo-hidden-desktop';
        }
        if ( isset( $advanced['visible_tablet_landscape'] ) && $advanced['visible_tablet_landscape'] === false ) {
            $classes[] = 'olo-hidden-tablet-landscape';
        }
        if ( isset( $advanced['visible_tablet'] ) && $advanced['visible_tablet'] === false ) {
            $classes[] = 'olo-hidden-tablet';
        }
        if ( isset( $advanced['visible_mobile_landscape'] ) && $advanced['visible_mobile_landscape'] === false ) {
            $classes[] = 'olo-hidden-mobile-landscape';
        }
        if ( isset( $advanced['visible_mobile'] ) && $advanced['visible_mobile'] === false ) {
            $classes[] = 'olo-hidden-mobile';
        }

        // HTML ID
        $tile_counter++;
        $css_id  = ! empty( $advanced['html_id'] ) ? $advanced['html_id'] : 'mt-' . $template_id . '-' . $tile_counter;
        $id_attr = ' id="' . esc_attr( $css_id ) . '"';

        // Hover CSS rules
        $this->collect_hover_css( $box_style, $css_id, $is_fullwidth, $hover_css_rules, $advanced );
        $this->collect_responsive_css( $box_style, $css_id, $advanced );

        // Custom CSS per elemento (campo settings.custom_css)
        $this->collect_custom_css( $settings, $css_id, $hover_css_rules );

        // Infinite/loop animation (Galleggiamento, ecc.) — Avanzate → "Animazione continua".
        // Le sezioni la rendono già; qui la abilitiamo anche per le TILE (es. badge flottante
        // su un'immagine). Usa il builder per-id parametrico (ampiezza/ritardo/reduced-motion).
        $elem_inf_anim_css = $this->css->build_infinite_animation_css( $advanced, $css_id );
        if ( $elem_inf_anim_css ) {
            $hover_css_rules[] = $elem_inf_anim_css;
        }

        // Scrollspy & element parallax attributes (skip for fixed tiles — handled by sentinel JS)
        $elem_scrollspy_attr = ( $pos_mode === 'fixed' ) ? '' : $this->anim->build_scrollspy_attr( $advanced );
        $elem_el_parallax_attr = $this->anim->build_element_parallax_attr( $advanced );

        // Sticky — skip if tile is already fixed-positioned or is a megamenu
        //
        // v3.55.47 — switch da `uk-sticky` JS (sticky GLOBALE, non si sblocca mai)
        // a CSS nativo `position: sticky` che è LIMITATO al parent: quando il
        // container genitore termina, l'elemento si sblocca e torna a scorrere
        // naturalmente. È il comportamento atteso per layout immagine+testo.
        //
        // Requisiti `position: sticky` CSS:
        //  1. align-self: start (no stretch) — sticky non funziona su elementi stretched
        //  2. il parent non deve avere overflow: hidden (clip è ok)
        //  3. il parent deve essere più alto dell'elemento (altrimenti niente range scroll)
        //  4. !important sull'align-self perché UIkit applica `align-self: stretch`
        //     di default a `.uk-grid > *` con specificity più alta dell'inline.
        $elem_sticky_inline_css = '';
        $sticky_on              = ! empty( $advanced['sticky'] ) || ! empty( $settings['sticky'] );
        if ( $sticky_on && $pos_mode !== 'fixed' && $type !== 'megamenu' ) {
            $sticky_pos    = $advanced['sticky_position'] ?? $settings['sticky_position'] ?? 'top';
            $sticky_offset = intval( $advanced['sticky_offset'] ?? $settings['sticky_offset'] ?? 0 );
            $sticky_mobile = $advanced['sticky_on_mobile'] ?? $settings['sticky_on_mobile'] ?? true;
            $pos_prop      = $sticky_pos === 'bottom' ? 'bottom' : 'top';
            $elem_sticky_inline_css = 'position: sticky; ' . $pos_prop . ': ' . $sticky_offset
                . 'px; align-self: start; z-index: 10';
            if ( ! $sticky_mobile ) {
                // CSS in frontend.css → @media (max-width:640px) { .olo-sticky-desktop-only{position:static!important} }
                $classes[] = 'olo-sticky-desktop-only';
            }
        }
        // Append sticky CSS a $style_attr (già assemblato a riga ~2629).
        if ( $elem_sticky_inline_css !== '' ) {
            $style_attr = $style_attr ? $style_attr . '; ' . $elem_sticky_inline_css : $elem_sticky_inline_css;
        }
        // Variabile mantenuta per compatibilità riga 2811, ora sempre vuota.
        $elem_sticky_attr = '';

        // Mouse effects data attributes (leggi da settings OPPURE advanced — il pannello
        // "Effetti mouse" del builder salva in advanced, lo styleField _shared in settings).
        $elem_mouse_attrs = '';
        if ( ! empty( $settings['mouse_tilt'] ) || ! empty( $advanced['mouse_tilt'] ) ) {
            $tilt_intensity = intval( $settings['mouse_tilt_intensity'] ?? $advanced['mouse_tilt_intensity'] ?? 15 );
            // target 'items': il tilt va sulle foto/media INTERNI (gallerie, griglie)
            // invece che sul blocco — il runtime espande l'attr sugli img/video figli.
            $tilt_target = $settings['mouse_tilt_target'] ?? $advanced['mouse_tilt_target'] ?? 'block';
            $tilt_attr   = ( 'items' === $tilt_target ) ? 'data-olo-tilt-items' : 'data-olo-tilt';
            $elem_mouse_attrs .= ' ' . $tilt_attr . '="' . $tilt_intensity . '"';
            $elem_mouse_attrs .= Olobuild_Animation_Builder::gyro_attr( ! empty( $settings['mouse_tilt_gyro'] ) ? $settings : $advanced );
        }
        if ( ! empty( $settings['mouse_track'] ) || ! empty( $advanced['mouse_track'] ) ) {
            $track_speed = intval( $settings['mouse_track_speed'] ?? $advanced['mouse_track_speed'] ?? 3 );
            $elem_mouse_attrs .= ' data-olo-track="' . $track_speed . '"';
        }

        // Spotlight cursore e pennellata — riusabili su section/column/row/element (vedi Olobuild_Animation_Builder::build_spotlight_attr / build_smear_attr)
        $elem_spotlight_attr = $this->anim->build_spotlight_attr( $advanced ) . $this->anim->build_smear_attr( $advanced ) . $this->anim->build_sorpresa_attr( $advanced );

        // Bezier path scroll animation
        $elem_bezier_attr = '';
        if ( ! empty( $advanced['bezier_path'] ) && is_array( $advanced['bezier_path'] ) ) {
            $elem_bezier_attr = " data-olo-bezier-parallax='" . wp_json_encode( $advanced['bezier_path'] ) . "'";
        }

        // Scroll-linked effects data attribute
        $elem_scroll_fx_attr = '';
        $scroll_fx = [];
        if ( ! empty( $settings['scroll_effect_opacity'] ) ) {
            $scroll_fx['opacity'] = [
                intval( $settings['scroll_opacity_start'] ?? 0 ) / 100,
                intval( $settings['scroll_opacity_end'] ?? 100 ) / 100,
            ];
        }
        if ( ! empty( $settings['scroll_effect_scale'] ) ) {
            $scroll_fx['scale'] = [
                intval( $settings['scroll_scale_start'] ?? 80 ) / 100,
                intval( $settings['scroll_scale_end'] ?? 100 ) / 100,
            ];
        }
        if ( ! empty( $settings['scroll_effect_rotate'] ) ) {
            $scroll_fx['rotate'] = [
                intval( $settings['scroll_rotate_start'] ?? -15 ),
                intval( $settings['scroll_rotate_end'] ?? 0 ),
            ];
        }
        if ( ! empty( $settings['scroll_effect_translatex'] ) ) {
            $scroll_fx['translatex'] = [
                intval( $settings['scroll_translatex_start'] ?? -50 ),
                intval( $settings['scroll_translatex_end'] ?? 0 ),
            ];
        }
        if ( ! empty( $settings['scroll_effect_fill'] ) ) {
            $scroll_fx['fill'] = [
                intval( $settings['scroll_fill_start'] ?? 0 ),
                intval( $settings['scroll_fill_end'] ?? 100 ),
            ];
        }
        if ( ! empty( $scroll_fx ) ) {
            $elem_scroll_fx_attr = " data-olo-scroll-fx='" . esc_attr( wp_json_encode( $scroll_fx ) ) . "'";
        }

        // ScrollAssembly (preset Parallax multi-target): genitore (data-olo-assembly) +
        // parti figlie (data-olo-part) che si "montano" su UN unico progress del genitore.
        $elem_assembly_attr = '';
        if ( ! empty( $advanced['scroll_assembly'] ) ) {
            $elem_assembly_attr .= ' data-olo-assembly';
        }
        if ( ! empty( $advanced['assembly_part'] ) ) {
            $part = [
                'x'     => intval( $advanced['assembly_from_x'] ?? 0 ),
                'y'     => intval( $advanced['assembly_from_y'] ?? 0 ),
                's'     => floatval( $advanced['assembly_from_scale'] ?? 1.2 ),
                'r'     => intval( $advanced['assembly_from_rotate'] ?? 0 ),
                'start' => max( 0, min( 1, floatval( $advanced['assembly_start'] ?? 0 ) / 100 ) ),
                'end'   => max( 0, min( 1, floatval( $advanced['assembly_end'] ?? 60 ) / 100 ) ),
            ];
            $elem_assembly_attr .= " data-olo-part='" . esc_attr( wp_json_encode( $part ) ) . "'";
        }

        // A/B test data attributes for frontend tracking
        $ab_test_attrs = '';
        if ( $ab_test_data ) {
            $ab_test_attrs .= ' data-olo-ab-test="' . intval( $ab_test_data['test_id'] ) . '"';
            $ab_test_attrs .= ' data-olo-ab-variant="' . esc_attr( $ab_test_data['variant'] ) . '"';
            $ab_test_attrs .= ' data-olo-ab-goal="' . esc_attr( $ab_test_data['goal_type'] ) . '"';
            if ( ! empty( $ab_test_data['goal_selector'] ) ) {
                $ab_test_attrs .= ' data-olo-ab-goal-selector="' . esc_attr( $ab_test_data['goal_selector'] ) . '"';
            }
        }

        // Developer hook: before tile render
        do_action( 'olobuild_before_tile_render', $node, $settings, $type );

        // SEO & Accessibility attributes
        $seo_attrs = '';
        if ( ! empty( $advanced['aria_label'] ) ) {
            $seo_attrs .= ' aria-label="' . esc_attr( $advanced['aria_label'] ) . '"';
        }
        if ( ! empty( $advanced['aria_role'] ) && $advanced['aria_role'] !== 'none' ) {
            $seo_attrs .= ' role="' . esc_attr( $advanced['aria_role'] ) . '"';
        } elseif ( ! empty( $advanced['aria_role'] ) && $advanced['aria_role'] === 'none' ) {
            $seo_attrs .= ' role="presentation" aria-hidden="true"';
        }
        if ( ! empty( $advanced['data_attrs'] ) ) {
            foreach ( explode( ',', $advanced['data_attrs'] ) as $pair ) {
                $pair = trim( $pair );
                if ( str_contains( $pair, '=' ) ) {
                    list( $dk, $dv ) = array_map( 'trim', explode( '=', $pair, 2 ) );
                    $seo_attrs .= ' data-' . esc_attr( $dk ) . '="' . esc_attr( $dv ) . '"';
                }
            }
        }

        // Schema.org
        if ( ! empty( $advanced['schema_type'] ) ) {
            $seo_attrs .= ' itemscope itemtype="https://schema.org/' . esc_attr( $advanced['schema_type'] ) . '"';
        }

        // Pass loading/fetchpriority to tile via settings override
        if ( ! empty( $advanced['img_loading'] ) && $advanced['img_loading'] !== 'lazy' ) {
            $settings['_img_loading'] = $advanced['img_loading'];
        }
        if ( ! empty( $advanced['fetch_priority'] ) && $advanced['fetch_priority'] !== 'auto' ) {
            $settings['_fetch_priority'] = $advanced['fetch_priority'];
        }
        if ( ! empty( $advanced['link_rel'] ) ) {
            $settings['_link_rel'] = $advanced['link_rel'];
        }
        if ( ! empty( $advanced['link_title'] ) ) {
            $settings['_link_title'] = $advanced['link_title'];
        }

        // Render
        ob_start();
        ?>
        <div class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>"<?php echo $id_attr; ?> style="<?php echo esc_attr( $style_attr ); ?>"<?php echo $elem_scrollspy_attr . $elem_el_parallax_attr . $elem_sticky_attr . $elem_mouse_attrs . $elem_bezier_attr . $elem_scroll_fx_attr . $elem_spotlight_attr . $elem_assembly_attr . $ab_test_attrs . $seo_attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $id_attr esc_attr()'d at assignment; attribute fragments built above with esc_attr()/wp_json_encode()/intval() or by Olobuild_Animation_Builder helpers from clamped numerics ?>>
            <?php if ( $has_bg_image ) :
                $bg_size = esc_attr( $tile_bg['image_size'] ?? 'cover' );
                $bg_pos  = esc_attr( $tile_bg['image_position'] ?? 'center center' );
                $parallax_attr = $this->anim->build_uk_parallax_attr( $tile_bg );
                list( $bg_cls, $bg_css ) = $this->anim->bg_image_layer_props( $tile_bg, $bg_size, $bg_pos );
            ?>
                <div class="uk-position-cover<?php echo $bg_cls; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed class literal from bg_image_layer_props() ?>"
                    style="background-image: url(<?php echo esc_url( $tile_bg['image_url'] ); ?>); <?php echo $bg_css; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built by bg_image_layer_props() from $bg_size/$bg_pos, esc_attr()'d at assignment above ?>; background-repeat: no-repeat"
                    <?php echo $parallax_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- uk-parallax attribute built by Olobuild_Animation_Builder::build_uk_parallax_attr() from intval()/floatval() values ?>
                ></div>
            <?php endif; ?>

            <?php if ( $has_bg_video ) :
                $vid_url    = esc_url( $tile_bg['video_url'] );
                $vid_poster = ! empty( $tile_bg['video_poster'] ) ? esc_url( $tile_bg['video_poster'] ) : '';
                $vid_pos    = esc_attr( $tile_bg['image_position'] ?? 'center center' );
                $vid_fit    = esc_attr( $tile_bg['video_fit'] ?? 'cover' );
            ?>
                <video aria-hidden="true" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; object-fit: <?php echo $vid_fit; ?>; object-position: <?php echo $vid_pos; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $vid_fit/$vid_pos esc_attr()'d and $vid_poster/$vid_url esc_url()'d at assignment above ?>; pointer-events: none" autoplay muted loop playsinline<?php if ( $vid_poster ) echo ' poster="' . $vid_poster . '"'; ?>><source src="<?php echo $vid_url; ?>" type="<?php echo esc_attr( $this->get_video_mime( $vid_url ) ); ?>"></video>
            <?php endif; ?>

            <?php if ( $has_overlay ) :
                $ov_color   = esc_attr( $tile_bg['overlay_color'] ?? '#000000' );
                $ov_opacity = intval( $tile_bg['overlay_opacity'] ) / 100;
            ?>
                <?php if ( $ov_opacity > 0 ) : ?><div class="uk-position-cover" style="background: <?php echo esc_attr( Olobuild_CSS_Builder::velo_fondo( $tile_bg, $ov_color ) ); ?>; opacity: <?php echo $ov_opacity; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $ov_color esc_attr()'d at assignment above; $ov_opacity is intval()/100 ?>; pointer-events: none" aria-hidden="true"></div><?php endif; ?>
                <?php echo Olobuild_CSS_Builder::grana_markup( $tile_bg ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup fisso, intensità numerica ?>
            <?php endif; ?>

            <?php if ( $this->builder_mode ) $settings['_builder_mode'] = true; Olobuild_Tile_Base::$nodo_in_resa = (string) ( $node['id'] ?? '' ); // sulla stessa riga: una riga in più finirebbe come spazi nell'HTML di ogni tile ?>
            <?php if ( $has_bg_image || $has_bg_video || $has_bg_gallery || $has_overlay ) : ?>
                <div class="uk-position-relative" style="z-index: 1">
                    <?php echo Olobuild_Tile_Utils::process_dynamic_tags( $tile_instance->render( $settings, $node['style'] ?? [] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- tile HTML assembled by the tile's own render() (each tile escapes its output); process_dynamic_tags() substitutes sanitized dynamic values ?>
                </div>
            <?php else : ?>
                <?php echo Olobuild_Tile_Utils::process_dynamic_tags( $tile_instance->render( $settings, $node['style'] ?? [] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- tile HTML assembled by the tile's own render() (each tile escapes its output); process_dynamic_tags() substitutes sanitized dynamic values ?>
            <?php endif; ?>
        </div>
        <?php
        $html = ob_get_clean();

        // Fixed-position tiles: move to <body> (escape overflow:clip).
        // Navigation tiles (megamenu, navmenu) are always visible.
        // Other tiles start hidden and appear when scrolling past sentinel.
        if ( $pos_mode === 'fixed' ) {
            $js_id = esc_js( $css_id );
            $always_visible = in_array( $type, [ 'megamenu', 'navmenu', 'togglebtn' ], true );

            if ( $always_visible ) {
                // Menu tiles: just move to body, always visible
                $html .= '<script>(function(){'
                    . 'var el=document.getElementById("' . $js_id . '");'
                    . 'if(el){el.classList.add("olo-tokens");document.body.appendChild(el)}'
                    . '})()</script>';
            } else {
                // Other tiles: sentinel-based scroll show
                $sid = esc_attr( $css_id ) . '-sentinel';
                $html .= '<div id="' . $sid . '" style="height:1px;margin:-1px 0 0 0" aria-hidden="true"></div>';
                $js_sid = esc_js( $sid );
                $spy_anim = $advanced['scrollspy_animation'] ?? '';
                $anim_cls = $spy_anim ? 'uk-animation-' . esc_js( $spy_anim ) : 'uk-animation-fade';
                $spy_repeat = ! empty( $advanced['scrollspy_repeat'] );
                $repeat_js = $spy_repeat ? 'true' : 'false';
                $hide_at = trim( $advanced['position_hide_at'] ?? '' );
                $hide_at_js = $hide_at ? esc_js( ltrim( $hide_at, '#' ) ) : '';
                $html .= '<script>(function(){'
                    . 'var el=document.getElementById("' . $js_id . '");'
                    . 'if(!el)return;'
                    . 'el.style.visibility="hidden";'
                    // Fuori dal template: «olo-tokens» le ridà colori e font del tema (Olobuild_Style_System).
                    . 'el.classList.add("olo-tokens");'
                    . 'document.body.appendChild(el);'
                    . 'var sn=document.getElementById("' . $js_sid . '");'
                    . 'if(!sn)return;'
                    . 'var shown=false;var rep=' . $repeat_js . ';'
                    . 'var cls="' . $anim_cls . '";'
                    . 'var grid=sn.closest(".olo-frontend-grid,.olo-tile-content");'
                    . 'var triggerY=0;'
                    . 'if(grid){'
                    .   'var secs=grid.querySelectorAll(":scope>section");'
                    .   'var mySec=sn.closest("section");'
                    .   'for(var i=0;i<secs.length;i++){'
                    .     'if(secs[i]===mySec)break;'
                    .     'triggerY+=secs[i].scrollHeight'
                    .   '}'
                    . '}'
                    . ( $hide_at_js
                        ? 'var hideTarget=document.getElementById("' . $hide_at_js . '");'
                        : 'var hideTarget=null;' )
                    . 'function check(){'
                    .   'var sy=window.scrollY;'
                    .   'var pastStart=sy>=triggerY;'
                    .   'var pastEnd=false;'
                    .   'if(hideTarget){'
                    .     'var hr=hideTarget.getBoundingClientRect();'
                    .     'pastEnd=hr.top<=window.innerHeight*0.5'
                    .   '}'
                    .   'if(pastStart){if(!pastEnd){'
                    .     'if(!shown){shown=true;el.style.visibility="visible";el.classList.add(cls)}'
                    .   '}else{'
                    .     'if(shown){shown=false;el.style.visibility="hidden";el.classList.remove(cls)}'
                    .   '}}else{'
                    .     'if(shown){if(rep){shown=false;el.style.visibility="hidden";el.classList.remove(cls)}}'
                    .   '}'
                    . '}'
                    . 'check();'
                    . 'window.addEventListener("scroll",check,{passive:true})'
                    . '})()</script>';
            }
        }

        // Custom JS per tile (from advanced settings)
        $custom_js = trim( $advanced['custom_js'] ?? '' );
        if ( $custom_js ) {
            $el_selector = '.olo-el-' . esc_js( $node['id'] );
            $html .= '<script>(function(){var el=document.querySelector("' . $el_selector . '");if(el){' . $custom_js . '}})()</script>';
        }

        // Developer hook: after tile render
        do_action( 'olobuild_after_tile_render', $node, $settings, $type, $html );

        // Accessibility: ARIA enhancements
        $html = apply_filters( 'olobuild_tile_output', $html, $type, $settings );

        // Resolve inline dynamic tokens ({post_title}, {current_year}, etc.)
        $html = Olobuild_Dynamic_Content::resolve_tokens( $html );
        return $html;
    }

    /**
     * Migra i campi legacy bg_type/bg_color/bg_image/bg_video/overlay_* della tile hero
     * (formato pre-v3.55.13) all'oggetto bg unificato di BackgroundControls.
     * Chiamata on-the-fly al render — non modifica il template salvato.
     *
     * @param array $s Settings flat legacy.
     * @return array Bg object: { type, color|gradient_*|image_*|video_*, overlay_* }
     */
    private function migrate_legacy_hero_bg( $s ) {
        $type = $s['bg_type'] ?? 'solid';
        $bg   = [ 'type' => 'none' ];

        switch ( $type ) {
            case 'color':
                $bg = [ 'type' => 'solid', 'color' => $s['bg_color'] ?: '#1F2937' ];
                break;
            case 'gradient':
                $bg = [
                    'type'           => 'gradient',
                    'gradient_from'  => $s['bg_gradient_from'] ?: '#6366F1',
                    'gradient_to'    => $s['bg_gradient_to']   ?: '#8B5CF6',
                    'gradient_angle' => intval( $s['bg_gradient_angle'] ?: 135 ),
                ];
                break;
            case 'image':
                $pos_map = [
                    'center' => 'center center', 'top' => 'top center', 'bottom' => 'bottom center',
                    'left'   => 'center left',   'right' => 'center right',
                ];
                $pos = $s['bg_position'] ?? 'center';
                $bg = [
                    'type'           => 'image',
                    'image_url'      => $s['bg_image'] ?: '',
                    'image_size'     => $s['bg_size']  ?: 'cover',
                    'image_position' => $pos_map[ $pos ] ?? 'center center',
                    'image_parallax' => ! empty( $s['bg_fixed'] ),
                ];
                break;
            case 'video':
                $bg = [
                    'type'       => 'video',
                    'video_url'  => $s['bg_video'] ?: '',
                    'video_size' => $s['bg_size']  ?: 'cover',
                ];
                break;
            default:
                $bg = [ 'type' => 'solid', 'color' => '#1F2937' ];
        }

        if ( ! empty( $s['overlay'] ) ) {
            $bg['overlay_color']   = $s['overlay_color'] ?: '#000000';
            $bg['overlay_opacity'] = intval( $s['overlay_opacity'] ?: 50 );
        }

        return $bg;
    }


    /**
     * Single-pass node tree scan: ritorna tutti i "signature" usati per decidere
     * gli script da enqueue. Sostituisce 7 funzioni `check_*_recursive` che
     * facevano 12+ visite separate dell'albero (ognuna O(N)).
     *
     * Output:
     *   [
     *     'types'          => ['postgrid' => true, 'pdfviewer' => true, ...],
     *     'has_leaflet_map'        => bool (map con mode=locations|services)
     *     'has_row_loop_load_more' => bool
     *     'has_bezier'             => bool (advanced.bezier_path settato su qualsiasi tile)
     *     'has_progallery_lightbox'=> bool (progallery con lightbox_thumbs ∈ bottom/right/left)
     *   ]
     *
     * Costo: 1 visita O(N) invece di 12. Per template con 200 tile: ~200 confronti
     * vs ~2400 con i metodi singoli.
     */
    private function collect_node_signatures( $tiles ) {
        $sig = [
            'types'                   => [],
            'has_leaflet_map'         => false,
            'has_row_loop_load_more'  => false,
            'has_bezier'              => false,
            'has_progallery_lightbox' => false,
        ];
        $this->walk_signatures( $tiles, $sig );
        return $sig;
    }

    private function walk_signatures( $nodes, &$sig ) {
        if ( ! is_array( $nodes ) ) return;
        foreach ( $nodes as $node ) {
            $type = $node['type'] ?? '';
            if ( $type ) $sig['types'][ $type ] = true;

            // map: distingue mode (locations/services richiede leaflet)
            if ( $type === 'map' ) {
                $mode = $node['settings']['mode'] ?? 'single';
                if ( $mode === 'locations' || $mode === 'services' ) {
                    $sig['has_leaflet_map'] = true;
                }
            }

            // row con loop "load more"
            if ( $type === 'row' ) {
                $s = $node['settings'] ?? [];
                if ( ! empty( $s['loop_enabled'] ) && ( $s['loop_pagination'] ?? 'none' ) === 'load_more' ) {
                    $sig['has_row_loop_load_more'] = true;
                }
            }

            // bezier_path è in advanced (qualsiasi tile)
            if ( ! empty( $node['advanced']['bezier_path'] ) ) {
                $sig['has_bezier'] = true;
            }

            // progallery con thumbs custom
            if ( $type === 'progallery' ) {
                $thumbs = $node['settings']['lightbox_thumbs'] ?? 'none';
                if ( $thumbs === 'bottom' || $thumbs === 'right' || $thumbs === 'left' ) {
                    $sig['has_progallery_lightbox'] = true;
                }
            }

            if ( ! empty( $node['children'] ) ) {
                $this->walk_signatures( $node['children'], $sig );
            }
        }
    }

    /**
     * Get video MIME type from URL.
     */
    private function get_video_mime( $url ) {
        $ext = strtolower( pathinfo( wp_parse_url( $url, PHP_URL_PATH ), PATHINFO_EXTENSION ) );
        $map = [ 'mp4' => 'video/mp4', 'webm' => 'video/webm', 'ogg' => 'video/ogg' ];
        return $map[ $ext ] ?? 'video/mp4';
    }

    // =========================================================================
    // Shortcode entry point
    // =========================================================================


    /**
     * Public wrapper for render_node (used by REST API for single tile rendering).
     */
    public function render_node_public( $node, $manager, $template_id, &$hover_css_rules, &$tile_counter, $parent_is_grid = false ) {
        return $this->render_node( $node, $manager, $template_id, $hover_css_rules, $tile_counter, $parent_is_grid );
    }

    /**
     * Render for builder iframe: sets builder_mode and returns HTML + CSS.
     */
    public function render_for_builder( $tiles, $page_settings = [] ) {
        $this->builder_mode = true;

        ob_start();
        $this->render_tiles_array( $tiles, $page_settings );
        $html = ob_get_clean();

        $css_urls = [
            OLOBUILD_URL . 'assets/vendor/uikit/css/uikit.min.css',
            OLOBUILD_URL . 'assets/css/frontend.css?v=' . OLOBUILD_VERSION,
            OLOBUILD_URL . 'assets/css/olo-proslider.css?v=' . OLOBUILD_VERSION,
        ];

        $inline_css = '';
        if ( class_exists( 'Olobuild_Style_System' ) ) {
            $inline_css = Olobuild_Style_System::instance()->generate_css();
        }

        $this->builder_mode = false;

        return [
            'html'       => $html,
            'css'        => $css_urls,
            'inline_css' => $inline_css,
        ];
    }

    /**
     * Render an array of tiles (used for builder preview of header/footer).
     * Outputs HTML directly (use with ob_start/ob_get_clean).
     */
    /**
     * Effetti di pagina (Impostazioni Pagina → Effetti di pagina): decoratori
     * full-viewport renderizzati DOPO il grid. Unico punto di verità, chiamato
     * sia dal render frontend del template sia da render_tiles_array (preview).
     *
     *   - page_crt_*   → Overlay CRT (scanline + vignetta), Olobuild_Crtoverlay_Tile::render()
     *   - page_grain_* → Grana pellicola, Olobuild_Crtoverlay_Tile::render_grain()
     *
     * @param array $page_settings
     * @return string HTML ('' se nessun effetto attivo)
     */
    private function render_page_effects( $page_settings ) {
        // Il cursore di questa pagina (Effetti di pagina → Cursore): lo disegna il footer.
        if ( is_array( $page_settings ) && ! empty( $page_settings['page_cursor'] ) && class_exists( 'Olobuild_Magnetic_Cursor' ) ) {
            Olobuild_Magnetic_Cursor::$pagina = sanitize_key( (string) $page_settings['page_cursor'] );
        }
        if ( ! is_array( $page_settings ) || ! class_exists( 'Olobuild_Crtoverlay_Tile' ) ) {
            return '';
        }
        $out = self::scorrimento_rovescia( $page_settings, $this->builder_mode ) . self::sonno( $page_settings, $this->builder_mode );

        if ( ! empty( $page_settings['page_crt_enabled'] ) ) {
            $out .= ( new Olobuild_Crtoverlay_Tile() )->render( [
                'scanline_opacity' => intval( $page_settings['page_crt_scanline_opacity'] ?? 50 ),
                'scanline_gap'     => intval( $page_settings['page_crt_scanline_gap'] ?? 3 ),
                'vignette'         => intval( $page_settings['page_crt_vignette'] ?? 55 ),
                'blend_mode'       => $page_settings['page_crt_blend_mode'] ?? 'overlay',
                'flicker'          => ! empty( $page_settings['page_crt_flicker'] ),
                'flicker_speed'    => intval( $page_settings['page_crt_flicker_speed'] ?? 8 ),
                'z_index'          => intval( $page_settings['page_crt_z_index'] ?? 200 ),
                '_builder_mode'    => $this->builder_mode,
            ] );
        }

        if ( ! empty( $page_settings['page_grain_enabled'] ) ) {
            $out .= Olobuild_Crtoverlay_Tile::render_grain( [
                'opacity' => intval( $page_settings['page_grain_opacity'] ?? 7 ),
                'size'    => intval( $page_settings['page_grain_size'] ?? 240 ),
                'z_index' => intval( $page_settings['page_grain_z_index'] ?? 95 ),
                'animate' => array_key_exists( 'page_grain_animate', $page_settings ) ? ! empty( $page_settings['page_grain_animate'] ) : true,
                'mobile'  => ! empty( $page_settings['page_grain_mobile'] ),
                '_builder_mode' => $this->builder_mode,
            ] );
        }

        return $out;
    }

    /**
     * Scorrimento alla rovescia (Effetti di pagina, page_rovescia): la pagina parte dal fondo e si legge salendo. Le
     * sezioni si dispongono dal basso verso l'alto (column-reverse: nel builder e per chi legge con lo screen reader
     * l'ordine resta quello scritto), la testata sta in fondo allo schermo e il piè di pagina in cima; la rotella e i
     * tasti vanno al contrario, così il gesto di sempre fa salire la pagina (page_rovescia_rotella, acceso se manca).
     * Sul telefono si trascina in giù. La classe sull'html arriva subito (prima che il piè di pagina sia letto), il
     * resto lo fa assets/js/olo-rovescia.js. Nel builder niente: le sezioni restano nell'ordine della struttura.
     */
    private static function scorrimento_rovescia( $page_settings, $builder ) {
        if ( empty( $page_settings['page_rovescia'] ) || $builder ) {
            return '';
        }
        static $fatto = false;
        if ( $fatto ) {
            return '';
        }
        $fatto   = true;
        $rotella = ! array_key_exists( 'page_rovescia_rotella', $page_settings ) || ! empty( $page_settings['page_rovescia_rotella'] );
        wp_enqueue_script( 'olobuild-rovescia', OLOBUILD_URL . 'assets/js/olo-rovescia.js', [], OLOBUILD_VERSION, true );
        $css = 'html.olo-rovescia .wp-site-blocks{display:flex;flex-direction:column-reverse}'
            . 'html.olo-rovescia .wp-site-blocks>main,html.olo-rovescia .olo-frontend-grid{display:flex;flex-direction:column-reverse}'
            . 'html.olo-rovescia .olo-frontend-grid>*{flex:0 0 auto}'
            // la testata «mostra salendo» o fissa in cima scatterebbe sempre (qui si sale): resta in fondo
            . 'html.olo-rovescia .olo-site-header{position:sticky!important;top:auto!important;bottom:0;z-index:90;transform:none!important}'
            . 'html.olo-rovescia .olo-totop-btn svg{transform:rotate(180deg)}'
            . 'html.olo-rovescia-attesa .wp-site-blocks{opacity:0;animation:olo-rovescia-mostra 0s linear 1.6s forwards}'
            . '@keyframes olo-rovescia-mostra{to{opacity:1}}';
        return '<style id="olo-rovescia-css">' . $css . '</style>'
            . '<script>document.documentElement.classList.add("olo-rovescia","olo-rovescia-attesa");'
            . 'document.documentElement.setAttribute("data-rovescia-rotella","' . ( $rotella ? '1' : '0' ) . '");'
            . 'document.documentElement.setAttribute("data-rovescia-inizio",' . wp_json_encode( olobuild_t( 'Torna all’inizio' ) ) . ');</script>';
    }

    /**
     * Il sito si addormenta (Effetti di pagina, page_sonno): dopo page_sonno_secondi senza un movimento scende un velo
     * scuro con le Z che salgono e la scritta page_sonno_testo; al primo movimento il sito si sveglia. Il velo non
     * riceve i click. Lo pilota assets/js/olo-sonno.js. Nel builder niente.
     */
    private static function sonno( $page_settings, $builder ) {
        if ( empty( $page_settings['page_sonno'] ) || $builder ) {
            return '';
        }
        static $fatto = false;
        if ( $fatto ) {
            return '';
        }
        $fatto   = true;
        $secondi = max( 3, min( 120, intval( $page_settings['page_sonno_secondi'] ?? 15 ) ) );
        $testo   = trim( (string) ( $page_settings['page_sonno_testo'] ?? '' ) );
        if ( '' === $testo ) {
            $testo = olobuild_t( 'Il sito si è addormentato: basta muovere il mouse per svegliarlo.' );
        }
        wp_enqueue_script( 'olobuild-sonno', OLOBUILD_URL . 'assets/js/olo-sonno.js', [], OLOBUILD_VERSION, true );
        $css = '.olo-sonno{position:fixed;inset:0;z-index:99980;pointer-events:none;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;'
            . 'color:var(--olo-color-light,#fff);opacity:0;visibility:hidden;transition:opacity .35s ease,visibility 0s linear .35s;'
            . 'background:radial-gradient(120% 90% at 50% 42%,color-mix(in srgb,var(--olo-color-dark,#0b1020) 58%,transparent),color-mix(in srgb,var(--olo-color-dark,#0b1020) 86%,transparent))}'
            . '.olo-sonno.olo-sonno--dorme{opacity:1;visibility:visible;transition:opacity 1.8s ease,visibility 0s}'
            . '.olo-sonno-zzz{position:relative;width:140px;height:130px}'
            . '.olo-sonno-zzz span{position:absolute;left:46%;bottom:0;font-family:var(--olo-font-family-heading,inherit);font-weight:600;line-height:1;opacity:0;animation:olo-zzz 3.6s ease-in infinite;animation-play-state:paused}'
            . '.olo-sonno--dorme .olo-sonno-zzz span{animation-play-state:running}'
            . '.olo-sonno-zzz span:nth-child(1){font-size:26px}.olo-sonno-zzz span:nth-child(2){font-size:40px;animation-delay:1.2s}.olo-sonno-zzz span:nth-child(3){font-size:58px;animation-delay:2.4s}'
            . '@keyframes olo-zzz{0%{transform:translate(-50%,0) rotate(-10deg);opacity:0}18%{opacity:1}100%{transform:translate(30%,-118px) rotate(14deg);opacity:0}}'
            . '.olo-sonno p{margin:20px 16px 0;max-width:30ch;font-family:var(--olo-font-family,inherit);font-size:16px;line-height:1.5;letter-spacing:.02em}'
            . '@media (prefers-reduced-motion:reduce){.olo-sonno-zzz{height:auto;width:auto}.olo-sonno-zzz span{position:static;display:inline-block;animation:none;opacity:1;margin:0 4px}}';
        return '<style id="olo-sonno-css">' . $css . '</style>'
            . '<div class="olo-sonno" data-secondi="' . (int) $secondi . '" aria-hidden="true" hidden>'
            . '<div class="olo-sonno-zzz"><span>z</span><span>Z</span><span>Z</span></div>'
            . '<p>' . esc_html( $testo ) . '</p></div>';
    }

    public function render_tiles_array( $tiles, $page_settings = [] ) {
        if ( empty( $tiles ) || ! is_array( $tiles ) ) {
            return;
        }

        $tiles = $this->maybe_migrate_content( $tiles );

        // Le tile richiamate da un'altra (il Selettore lingua o la Ricerca nella barra del Mega Menu) si trovano solo
        // se il registro le conosce: render_shortcode() lo riempie, l'anteprima del builder passa da qui e non lo
        // faceva, così il selettore restava sotto la testata invece di entrare nella barra (1.4.1271).
        self::index_tiles( $tiles );

        $content_max_width = intval( $page_settings['content_max_width'] ?? 1200 );

        $this->breakpoints = wp_parse_args( $page_settings['breakpoints'] ?? [], self::SOGLIE_DISPOSITIVI );

        $manager = Olobuild_Tile_Manager::instance();
        $hover_css_rules = [];
        $this->responsive_css_rules = [];
        $tile_counter = 0;

        echo '<div class="olo-frontend-grid olo-tile-content" style="--olo-content-width: ' . ( $content_max_width >= 9999 ? '100%' : (int) $content_max_width . 'px' ) . '; --olo-container-max-width: ' . ( $content_max_width >= 9999 ? 'none' : (int) $content_max_width . 'px' ) . '">';
        foreach ( $tiles as $section ) {
            echo $this->render_node( $section, $manager, 0, $hover_css_rules, $tile_counter ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- section/row/tile HTML assembled by render_node(); escaping is performed by the node renderers and each tile's render()
        }
        echo '</div>';

        // Effetti di pagina (Impostazioni Pagina → Effetti di pagina).
        echo $this->render_page_effects( $page_settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup assembled by render_page_effects() from sanitized settings

        if ( ! empty( $hover_css_rules ) || ! empty( $this->responsive_css_rules ) ) {
            $all_css = implode( ' ', $hover_css_rules );
            foreach ( $this->responsive_css_ordinato() as $max_w => $rules ) {
                $all_css .= ' @media(max-width:' . $max_w . '){' . implode( ' ', $rules ) . '}';
            }
            echo '<style class="olo-hover-styles">' . $all_css . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS collected via collect_hover_css()/collect_responsive_css() (esc_attr/intval-sanitized declarations) and safe_block_css() for custom CSS
        }
    }

}
