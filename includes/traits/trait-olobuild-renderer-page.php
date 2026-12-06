<?php
/**
 * Olobuild_Renderer_Page_Trait — output di pagina: security headers, enqueue frontend, shortcode principale, srcset.
 *
 * Estratto verbatim da class-frontend-renderer.php (dieta monoliti v1.4.390):
 * stessi metodi, stessa visibilita', zero cambi alle chiamate ($this/self
 * risolvono nella classe che usa il trait).
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

trait Olobuild_Renderer_Page_Trait {
    /**
     * Add security headers on pages that use an Olobuild template.
     * No strict CSP (script-src) to avoid breaking inline scripts and UIkit.
     */
    public function add_security_headers() {
        if ( headers_sent() || is_admin() ) {
            return;
        }

        // Check if current page uses an Olobuild template
        global $post;
        $has_olo = is_a( $post, 'WP_Post' ) && (
            has_shortcode( $post->post_content, 'olo_template' ) ||
            get_post_meta( $post->ID, '_olo_template_id', true )
        );

        // Also check single CPT pages with active single templates
        if ( ! $has_olo && is_singular() && ! is_page() && Olobuild_Single_Integration::template_id() ) {
            $has_olo = true;
        }

        // Also check header/footer templates
        if ( ! $has_olo ) {
            $header_id = (int) get_option( 'olobuild_active_header', 0 );
            $footer_id = (int) get_option( 'olobuild_active_footer', 0 );
            if ( $header_id || $footer_id ) {
                $has_olo = true;
            }
        }

        // Also check archive/404/search templates
        if ( ! $has_olo ) {
            if ( ( is_archive() || is_home() ) && Olobuild_Archive_Integration::template_id() ) {
                $has_olo = true;
            }
            if ( is_404() ) {
                $tpl_id = (int) get_option( 'olobuild_active_404', 0 );
                if ( $tpl_id ) {
                    $has_olo = true;
                }
            }
            if ( is_search() ) {
                $tpl_id = (int) get_option( 'olobuild_active_search', 0 );
                if ( $tpl_id ) {
                    $has_olo = true;
                }
            }
        }

        if ( ! $has_olo ) {
            return;
        }

        header( 'X-Content-Type-Options: nosniff' );
        header( 'X-Frame-Options: SAMEORIGIN' );
        header( 'Referrer-Policy: strict-origin-when-cross-origin' );
    }

    public function enqueue_frontend_styles() {
        global $post;
        $has_olo = is_a( $post, 'WP_Post' ) && (
            has_shortcode( $post->post_content, 'olo_template' ) ||
            get_post_meta( $post->ID, '_olo_template_id', true )
        );

        // Also enqueue for single CPT pages with active single templates
        if ( ! $has_olo && is_singular() && ! is_page() && Olobuild_Single_Integration::template_id() ) {
            $has_olo = true;
        }

        if ( $has_olo ) {
            $safe_mode = get_option( 'olobuild_safe_mode', false );

            if ( $safe_mode ) {
                add_filter( 'body_class', function( $classes ) { $classes[] = 'olo-safe-mode'; return $classes; } );
            }

            if ( ! $safe_mode ) {
                // UIkit 3 (CSS + JS + Icons) - only on frontend, NOT in builder admin
                wp_enqueue_style(
                    'uikit-css',
                    OLOBUILD_URL . 'assets/vendor/uikit/css/uikit.min.css',
                    [],
                    '3.21.16'
                );
                wp_enqueue_script(
                    'uikit-js',
                    OLOBUILD_URL . 'assets/vendor/uikit/js/uikit.min.js',
                    [],
                    '3.21.16',
                    array( 'in_footer' => true, 'strategy' => 'defer' )
                );
                wp_enqueue_script(
                    'uikit-icons-js',
                    OLOBUILD_URL . 'assets/vendor/uikit/js/uikit-icons.min.js',
                    array( 'uikit-js' ),
                    '3.21.16',
                    array( 'in_footer' => true, 'strategy' => 'defer' )
                );
            }

            // Olobuilder custom overrides (loaded after UIkit)
            wp_enqueue_style(
                'olo-frontend-css',
                OLOBUILD_URL . 'assets/css/frontend.css',
                $safe_mode ? [] : [ 'uikit-css' ],
                OLOBUILD_VERSION
            );

            // Print styles (caricato solo per media print)
            wp_enqueue_style(
                'olo-print',
                OLOBUILD_URL . 'assets/css/olo-print.css',
                array( 'olo-frontend-css' ),
                OLOBUILD_VERSION,
                'print'
            );

            // Style System CSS (custom properties + UIkit overrides)
            $style_css = Olobuild_Style_System::instance()->generate_css();
            if ( ! empty( $style_css ) ) {
                wp_add_inline_style( 'olo-frontend-css', $style_css );
            }
        }
    }

    /**
     * Get effective background config for a tile.
     */
    // --- CSS builder and animation builder methods moved to Olobuild_CSS_Builder and Olobuild_Animation_Builder ---


    /**
     * Render gallery background slideshow.
     */
    private function render_bg_gallery( $bg ) {
        $images = $bg['gallery_images'] ?? [];
        if ( empty( $images ) || ! is_array( $images ) ) return '';

        $size       = esc_attr( $bg['image_size'] ?? 'cover' );
        $pos        = esc_attr( $bg['image_position'] ?? 'center center' );
        $loop       = ( $bg['gallery_loop'] ?? true ) !== false;
        $duration   = intval( $bg['gallery_duration'] ?? 5000 );
        $transition = esc_attr( $bg['gallery_transition'] ?? 'fade' );
        $trans_ms   = intval( $bg['gallery_transition_ms'] ?? 500 );
        $lazyload   = ( $bg['gallery_lazyload'] ?? true ) !== false;
        $kenburns   = ! empty( $bg['gallery_kenburns'] );
        $kb_dir     = esc_attr( $bg['gallery_kenburns_dir'] ?? 'in' );

        $config = wp_json_encode( [
            'duration'   => $duration,
            'transition' => $transition,
            'transMs'    => $trans_ms,
            'loop'       => $loop,
            'kenburns'   => $kenburns,
            'kbDir'      => $kb_dir,
        ] );

        $kb_class = $kenburns ? ' olo-bg-gallery--kb-' . $kb_dir : '';
        $kb_dur   = $kenburns ? ( $duration + $trans_ms ) : 0;

        $style_parts = [];
        if ( $kb_dur ) $style_parts[] = '--olo-kb-dur:' . $kb_dur . 'ms';
        $style_parts[] = '--olo-gallery-trans-ms:' . $trans_ms . 'ms';
        $style_attr = ' style="' . implode( ';', $style_parts ) . '"';

        $html = '<div class="olo-bg-gallery' . $kb_class . '" data-olo-bg-gallery=\'' . $config . '\''
              . ' data-transition="' . $transition . '"' . $style_attr . '>';

        foreach ( $images as $i => $img ) {
            $url   = esc_url( $img['url'] ?? '' );
            $alt   = esc_attr( $img['alt'] ?? '' );
            $active = $i === 0 ? ' olo-bg-gallery--active' : '';
            $even   = ( $i % 2 === 0 ) ? '' : ' olo-bg-gallery--even';
            $lazy   = ( $i > 0 ) ? ( $lazyload ? ' loading="lazy"' : '' ) : '';
            $html .= '<img class="olo-bg-gallery-slide' . $active . $even . '" src="' . $url . '" alt="' . $alt . '"'
                   . ' style="object-fit:' . $size . ';object-position:' . $pos . '"' . $lazy . '>';
        }

        $html .= '</div>';

        // Enqueue gallery slideshow script once
        if ( ! self::$gallery_script_enqueued ) {
            self::$gallery_script_enqueued = true;
            add_action( 'wp_footer', [ __CLASS__, 'print_gallery_script' ], 99 );
        }

        return $html;
    }

    private static $gallery_script_enqueued = false;
    public static $needs_sticky_offset_script = false;

    /**
     * Print sticky-offset script in footer.
     *
     * Lo sticky di colonna usa `top: calc(var(--olo-sticky-top-offset, 0px) + Npx)`.
     * Questo script aggiorna la var con l'altezza dell'header sticky:
     * - se l'header non è sticky (es. nel builder) → var = 0 → colonna parte da Npx
     * - se l'header è sticky → var = offsetHeight → colonna si attacca sotto l'header
     *
     * IMPORTANTE — versione precedente usava MutationObserver su class/style
     * dell'header: durante lo scroll lo script dell'header (megamenu/navmenu)
     * muta classe/style continuamente, ogni mutation triggava measure(), che
     * chiamava getBoundingClientRect() forzando un reflow sincrono → freeze
     * del browser. Qui usiamo solo:
     *  - scroll listener throttled via requestAnimationFrame (1 measure/frame)
     *  - getComputedStyle().position (cached, no reflow forzato)
     *  - offsetHeight (1 reflow netto per frame)
     * Niente MutationObserver. Niente cascata.
     */
    public static function print_sticky_offset_script() {
        if ( ! self::$needs_sticky_offset_script ) return;
        ?>
        <script>
        (function(){
          var root = document.documentElement;
          var header = document.querySelector('header.olo-site-header');
          if (!header) return;
          var lastValue = -1;
          var ticking = false;
          function measure(){
            ticking = false;
            // getComputedStyle è cached: legge il valore già calcolato senza forzare reflow.
            var pos = getComputedStyle(header).position;
            var isSticky = (pos === 'sticky' || pos === 'fixed');
            var v = isSticky ? header.offsetHeight : 0;
            if (v === lastValue) return; // no-op se invariato
            lastValue = v;
            root.style.setProperty('--olo-sticky-top-offset', v + 'px');
          }
          function onScroll(){
            if (ticking) return;
            ticking = true;
            requestAnimationFrame(measure);
          }
          window.addEventListener('scroll', onScroll, { passive: true });
          window.addEventListener('resize', onScroll, { passive: true });
          // Initial measures: il primo subito, gli altri dopo che gli script
          // header (megamenu/navmenu) hanno applicato position:sticky.
          measure();
          setTimeout(measure, 100);
          setTimeout(measure, 500);
        })();
        </script>
        <?php
    }

    /**
     * Print gallery background slideshow script in footer (once).
     */
    public static function print_gallery_script() {
        ?>
        <script>
        (function(){
          document.querySelectorAll('[data-olo-bg-gallery]').forEach(function(el){
            var cfg=JSON.parse(el.getAttribute('data-olo-bg-gallery'));
            var slides=el.querySelectorAll('.olo-bg-gallery-slide');
            if(slides.length<2)return;
            var idx=0,dur=cfg.duration||5000,transMs=cfg.transMs||500;
            var loop=cfg.loop!==false,trans=cfg.transition||'fade';
            var hasSlide=trans==='slide'||trans==='slide-up';
            function next(){
              var prev=idx;
              idx=(idx+1)%slides.length;
              if(!loop){if(idx===0)return}
              if(hasSlide){slides[prev].classList.add('olo-bg-gallery--leaving')}
              slides[prev].classList.remove('olo-bg-gallery--active');
              slides[idx].classList.add('olo-bg-gallery--active');
              if(hasSlide){setTimeout(function(){slides[prev].classList.remove('olo-bg-gallery--leaving')},transMs+50)}
            }
            setInterval(next,dur);
          });
        })();
        </script>
        <?php
    }

    /**
     * Shortcode: [olo_template id="123"]
     */
    public function render_shortcode( $atts ) {
        $atts = shortcode_atts( [
            'id' => 0,
        ], $atts, 'olo_template' );

        $id = absint( $atts['id'] );
        if ( ! $id ) {
            return '<!-- Olobuilder: No template ID provided -->';
        }

        $db       = new Olobuild_Database();
        $template = $db->get_template( $id );

        if ( ! $template ) {
            return '<!-- Olobuilder: Template not found -->';
        }

        if ( $template['status'] !== 'published' && $template['status'] !== 'draft' ) {
            return '<!-- Olobuilder: Template not available -->';
        }

        // Fire action after template validation succeeds
        do_action( 'olobuild_template_rendered', $id, $template['title'], $template['type'] );

        $tiles = $template['content'];
        if ( empty( $tiles ) || ! is_array( $tiles ) ) {
            return '<!-- Olobuilder: Empty template -->';
        }

        // Migrate legacy flat content to tree format
        $tiles = $this->maybe_migrate_content( $tiles );

        // Filtro per traduzioni multilingua (usato da Olo Lang)
        $tiles = apply_filters( 'olobuild_template_content', $tiles, $id );

        // Index all tiles for cross-tile lookup (e.g., navmenu → search tile)
        self::index_tiles( $tiles );

        // Page settings
        $page_settings     = $template['settings'] ?? [];
        $page_settings     = apply_filters( 'olobuild_template_settings', $page_settings, $id );
        $content_max_width = intval( $page_settings['content_max_width'] ?? 1200 );
        $page_bg           = $page_settings['page_bg'] ?? [ 'type' => 'none' ];

        // Custom responsive breakpoints
        $this->breakpoints = wp_parse_args( $page_settings['breakpoints'] ?? [], self::SOGLIE_DISPOSITIVI );

        $safe_mode = get_option( 'olobuild_safe_mode', false );

        // Shared utilities (escHtml etc.) — loaded before all olo-*.js scripts
        if ( ! $safe_mode ) {
        wp_enqueue_script(
            'olo-utils',
            OLOBUILD_URL . 'assets/js/olo-utils.js',
            [],
            OLOBUILD_VERSION,
            true
        );
        // Parole intere: una parola più larga della sua colonna si rimpicciolisce invece di andare a capo a metà
        // («Faccia|mo» nei titoli sul telefono, 13 nov 2026).
        wp_enqueue_script(
            'olo-parole-intere',
            OLOBUILD_URL . 'assets/js/olo-parole-intere.js',
            [],
            OLOBUILD_VERSION,
            array( 'in_footer' => true, 'strategy' => 'defer' )
        );
        // «Video o PDF in una finestra» (1.4.1492, i PDF dalla 1.4.1494): un Pulsante o un pulsante del Pro Slider con «Apri in: Video in una
        // finestra» apre YouTube, Vimeo o un mp4 sopra la pagina. Pochi KB, e i pulsanti possono stare anche nella
        // testata o nel piè: sempre accodato.
        wp_enqueue_script(
            'olo-video-finestra',
            OLOBUILD_URL . 'assets/js/olo-video-finestra.js',
            [],
            OLOBUILD_VERSION,
            array( 'in_footer' => true, 'strategy' => 'defer' )
        );
        wp_add_inline_script(
            'olo-video-finestra',
            'window.oloVideoFinestraTesti=' . wp_json_encode( [ 'chiudi' => __( 'Chiudi', 'olobuilder' ), 'nuova' => __( 'Apri in una nuova scheda', 'olobuilder' ) ] ) . ';',
            'before'
        );

        // Una sola visita dell'albero per raccogliere le signature di tutti i tile
        // (vs 12+ visite separate prima). $sig['types'][$type] è O(1) lookup.
        $sig = $this->collect_node_signatures( $tiles );

        // Post Grid detection (recursive)
        if ( ! empty( $sig['types']['postgrid'] ) ) {
            wp_enqueue_script(
                'olo-postgrid-js',
                OLOBUILD_URL . 'assets/js/olo-postgrid.js',
                [ 'olo-utils' ],
                OLOBUILD_VERSION,
                true
            );
        }

        // Row Loop "Load More" pagination (delegated click handler on body).
        if ( $sig['has_row_loop_load_more'] ) {
            wp_enqueue_script(
                'olo-row-loop-js',
                OLOBUILD_URL . 'assets/js/olo-row-loop.js',
                [],
                OLOBUILD_VERSION,
                true
            );
            wp_add_inline_script(
                'olo-row-loop-js',
                'window.oloFrontendData = window.oloFrontendData || {}; window.oloFrontendData.restUrl = "' . esc_js( esc_url_raw( rest_url( 'olobuild/v1' ) ) ) . '";',
                'before'
            );
        }

        // Leaflet map detection (recursive)
        if ( $sig['has_leaflet_map'] ) {
            $vendor_url = OLOBUILD_URL . 'assets/vendor/leaflet/';

            wp_enqueue_style( 'leaflet-css', $vendor_url . 'leaflet.css', [], '1.9.4' );
            wp_enqueue_style( 'leaflet-markercluster-css', $vendor_url . 'leaflet.markercluster.css', [ 'leaflet-css' ], '1.5.3' );
            wp_enqueue_style( 'leaflet-markercluster-default-css', $vendor_url . 'leaflet.markercluster-default.css', [ 'leaflet-markercluster-css' ], '1.5.3' );

            wp_enqueue_script( 'leaflet-js', $vendor_url . 'leaflet.js', [], '1.9.4', true );
            wp_enqueue_script( 'leaflet-markercluster-js', $vendor_url . 'leaflet.markercluster.js', [ 'leaflet-js' ], '1.5.3', true );
            wp_enqueue_script(
                'olo-map-js',
                OLOBUILD_URL . 'assets/js/olo-map.js',
                [ 'olo-utils', 'leaflet-js', 'leaflet-markercluster-js' ],
                OLOBUILD_VERSION,
                true
            );

        }

        // ProSlider detection (recursive)
        if ( ! empty( $sig['types']['proslider'] ) ) {
            wp_enqueue_style(
                'olo-proslider-css',
                OLOBUILD_URL . 'assets/css/olo-proslider.css',
                [],
                OLOBUILD_VERSION
            );
            wp_enqueue_script(
                'olo-proslider-js',
                OLOBUILD_URL . 'assets/js/olo-proslider.js',
                [],
                OLOBUILD_VERSION,
                true
            );
        }

        // LiveSearch detection (recursive)
        if ( ! empty( $sig['types']['livesearch'] ) ) {
            wp_enqueue_style(
                'olo-livesearch-css',
                OLOBUILD_URL . 'assets/css/olo-livesearch.css',
                [],
                OLOBUILD_VERSION
            );
            wp_enqueue_script(
                'olo-livesearch-js',
                OLOBUILD_URL . 'assets/js/olo-livesearch.js',
                [ 'olo-utils' ],
                OLOBUILD_VERSION,
                true
            );
        }

        // ServiceSearch detection (recursive)
        if ( ! empty( $sig['types']['servicesearch'] ) ) {
            wp_enqueue_script(
                'olo-servicesearch-js',
                OLOBUILD_URL . 'assets/js/olo-servicesearch.js',
                [],
                OLOBUILD_VERSION,
                true
            );
        }

        // ServiceResults detection (recursive)
        if ( ! empty( $sig['types']['serviceresults'] ) ) {
            $vendor_url = OLOBUILD_URL . 'assets/vendor/leaflet/';

            wp_enqueue_style( 'leaflet-css', $vendor_url . 'leaflet.css', [], '1.9.4' );
            wp_enqueue_style( 'leaflet-markercluster-css', $vendor_url . 'leaflet.markercluster.css', [ 'leaflet-css' ], '1.5.3' );
            wp_enqueue_style( 'leaflet-markercluster-default-css', $vendor_url . 'leaflet.markercluster-default.css', [ 'leaflet-markercluster-css' ], '1.5.3' );

            wp_enqueue_script( 'leaflet-js', $vendor_url . 'leaflet.js', [], '1.9.4', true );
            wp_enqueue_script( 'leaflet-markercluster-js', $vendor_url . 'leaflet.markercluster.js', [ 'leaflet-js' ], '1.5.3', true );
            wp_enqueue_script(
                'olo-serviceresults-js',
                OLOBUILD_URL . 'assets/js/olo-serviceresults.js',
                [ 'olo-utils', 'leaflet-js', 'leaflet-markercluster-js' ],
                OLOBUILD_VERSION,
                true
            );
        }

        // ProGallery custom lightbox detection (recursive)
        if ( $sig['has_progallery_lightbox'] ) {
            wp_enqueue_script(
                'olo-progallery-lightbox-js',
                OLOBUILD_URL . 'assets/js/olo-progallery-lightbox.js',
                [],
                OLOBUILD_VERSION,
                true
            );
        }

        // PdfViewer detection (recursive)
        if ( ! empty( $sig['types']['pdfviewer'] ) ) {
            wp_enqueue_script(
                'pdfjs',
                OLOBUILD_URL . 'assets/vendor/pdfjs/pdf.min.js',
                [],
                '3.11.174',
                true
            );
            wp_enqueue_script(
                'pageflip-js',
                OLOBUILD_URL . 'assets/vendor/pageflip/page-flip.browser.js',
                [],
                '2.0.7',
                true
            );
            wp_enqueue_style(
                'olo-pdfviewer-css',
                OLOBUILD_URL . 'assets/css/olo-pdfviewer.css',
                [],
                OLOBUILD_VERSION
            );
            wp_enqueue_script(
                'olo-pdfviewer-js',
                OLOBUILD_URL . 'assets/js/olo-pdfviewer.js',
                [ 'pdfjs', 'pageflip-js' ],
                OLOBUILD_VERSION,
                true
            );
            wp_localize_script( 'olo-pdfviewer-js', 'oloPdfViewerData', [
                'workerUrl' => OLOBUILD_URL . 'assets/vendor/pdfjs/pdf.worker.min.js',
            ] );
        }

        // PdfPro detection (recursive) — shares pdfjs/pageflip vendors with PdfViewer
        if ( ! empty( $sig['types']['pdfpro'] ) ) {
            wp_enqueue_script(
                'pdfjs',
                OLOBUILD_URL . 'assets/vendor/pdfjs/pdf.min.js',
                [],
                '3.11.174',
                true
            );
            wp_enqueue_script(
                'pageflip-js',
                OLOBUILD_URL . 'assets/vendor/pageflip/page-flip.browser.js',
                [],
                '2.0.7',
                true
            );
            wp_enqueue_script(
                'olo-pdfpro-js',
                OLOBUILD_URL . 'assets/js/olo-pdfpro.js',
                [ 'pdfjs', 'pageflip-js' ],
                OLOBUILD_VERSION,
                true
            );
            wp_localize_script( 'olo-pdfpro-js', 'oloPdfProData', [
                'workerUrl' => OLOBUILD_URL . 'assets/vendor/pdfjs/pdf.worker.min.js',
            ] );
        }

        // SVG Animator
        if ( ! empty( $sig['types']['svganimator'] ) ) {
            wp_enqueue_style( 'olo-svganimator-css', OLOBUILD_URL . 'assets/css/olo-svganimator.css', [], OLOBUILD_VERSION );
            wp_enqueue_script( 'olo-svganimator-js', OLOBUILD_URL . 'assets/js/olo-svganimator.js', [], OLOBUILD_VERSION, true );
        }

        // Viewer 360
        if ( ! empty( $sig['types']['viewer360'] ) ) {
            wp_enqueue_script( 'olo-viewer360-js', OLOBUILD_URL . 'assets/js/olo-viewer360.js', [], OLOBUILD_VERSION, true );
        }

        // Bezier path scroll animation
        if ( $sig['has_bezier'] ) {
            wp_enqueue_script( 'olo-bezier-parallax-js', OLOBUILD_URL . 'assets/js/olo-bezier-parallax.js', [], OLOBUILD_VERSION, true );
        }
        } // end if ( ! $safe_mode ) — skip tile JS enqueue

        $manager = Olobuild_Tile_Manager::instance();

        $page_bg_css = $this->css->get_bg_inline_css( $page_bg );
        $hover_css_rules = [];
        $this->responsive_css_rules = [];
        $tile_counter = 0;

        // `id="olo-main-content"` (bersaglio di «Vai al contenuto principale», unico per
        // pagina) e `role="main"` spettano solo al template del contenuto. Header, footer,
        // popup, pannelli del mega menu, widget e template incorporati (Template Embed) sono
        // resi dallo stesso metodo: prima ricevevano anche loro id e role, e lo skip link
        // portava all'header (il primo #olo-main-content della pagina).
        $is_widget  = ( $template['type'] ?? '' ) === 'widget';
        $principale = ! in_array( $template['type'] ?? 'page', [ 'header', 'footer', 'popup', 'widget', 'megapanel' ], true )
            && ! ( class_exists( 'Olobuild_Templateembed_Tile' ) && Olobuild_Templateembed_Tile::in_resa() );
        $wrapper_id_attr   = $principale ? ' id="olo-main-content"' : '';
        $wrapper_role_attr = $principale ? ' role="main"' : '';

        ob_start();
        // Il template principale è largo 100vw meno la barra di scorrimento (frontend.css): lo script che la
        // misura viaggia anche qui, per le pagine senza la testata di Olobuild (con la testata gira una volta sola).
        if ( $principale && class_exists( 'Olobuild_Header_Integration' ) ) {
            echo Olobuild_Header_Integration::script_barra(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- script fisso, nessun dato
        }
        // Apertura della pagina (Effetti di pagina): qui solo con un tema classico, dove la testata è
        // già uscita; con un tema a blocchi esce subito dopo <body> (Olobuild_Page_Intro).
        if ( $principale && class_exists( 'Olobuild_Page_Intro' ) ) {
            echo Olobuild_Page_Intro::per_template( $page_settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup assembled by Olobuild_Page_Intro::markup() from escaped values
        }
        ?>
        <div<?php echo $wrapper_id_attr; ?><?php echo $wrapper_role_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed literal id/role attribute strings set above ?> class="olo-template olo-template-<?php echo esc_attr( $id ); ?>"<?php
            if ( ( $page_bg['type'] === 'image' && ! empty( $page_bg['image_url'] ) ) || ( $page_bg['type'] === 'video' && ! empty( $page_bg['video_url'] ) ) ) {
                echo ' style="position: relative; overflow: clip"';
            } elseif ( $page_bg_css ) {
                echo ' style="' . esc_attr( $page_bg_css ) . '"';
            }
        ?>>
            <?php
            // Page background image layer
            if ( $page_bg['type'] === 'image' && ! empty( $page_bg['image_url'] ) ) :
                $pg_size = esc_attr( $page_bg['image_size'] ?? 'cover' );
                $pg_pos  = esc_attr( $page_bg['image_position'] ?? 'center center' );
                // Parallax sfondo pagina: NIENTE uk-parallax qui. Il layer è alto
                // quanto l'intera pagina, quindi UIkit ne diluirebbe il progresso su
                // tutto lo scroll (movimento impercettibile). Lo script dedicato
                // olo-pagebg-parallax.js completa l'animazione sulla prima schermata.
                $pg_par = $page_bg['parallax'] ?? null;
                $pg_par_json = '';
                if ( ! empty( $pg_par ) ) {
                    if ( ! is_array( $pg_par ) ) {
                        // Legacy boolean flat format → converti in stops.
                        $legacy_bgy = intval( $page_bg['parallax_bgy'] ?? -200 );
                        $legacy_bgx = intval( $page_bg['parallax_bgx'] ?? 0 );
                        $pg_par = [ 'nomobile' => ! empty( $page_bg['parallax_nomobile'] ) ];
                        if ( $legacy_bgy !== 0 ) {
                            $pg_par['bgy'] = [ [ 'value' => $legacy_bgy, 'position' => 0 ], [ 'value' => 0, 'position' => 100 ] ];
                        }
                        if ( $legacy_bgx !== 0 ) {
                            $pg_par['bgx'] = [ [ 'value' => $legacy_bgx, 'position' => 0 ], [ 'value' => 0, 'position' => 100 ] ];
                        }
                    }
                    $pg_par_json = wp_json_encode( $pg_par );
                    wp_enqueue_script( 'olo-pagebg-parallax-js', OLOBUILD_URL . 'assets/js/olo-pagebg-parallax.js', [], OLOBUILD_VERSION, true );
                }
            ?>
                <div class="olo-tile-bg"
                    style="background-image: url(<?php echo esc_url( $page_bg['image_url'] ); ?>); background-size: <?php echo $pg_size; ?>; background-position: <?php echo $pg_pos; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $pg_size/$pg_pos esc_attr()'d at assignment above ?>; background-repeat: no-repeat"
                    <?php if ( $pg_par_json ) : ?> data-olo-pagebg-parallax="<?php echo esc_attr( $pg_par_json ); ?>"<?php endif; ?>
                ></div>
            <?php endif; ?>
            <?php
            // Page background video layer
            if ( $page_bg['type'] === 'video' && ! empty( $page_bg['video_url'] ) ) :
                $vid_poster = ! empty( $page_bg['video_poster'] ) ? esc_url( $page_bg['video_poster'] ) : '';
                $vid_pos    = esc_attr( $page_bg['image_position'] ?? 'center center' );
                $vid_fit    = esc_attr( $page_bg['video_fit'] ?? 'cover' );
            ?>
                <video aria-hidden="true" class="olo-tile-bg" style="object-fit: <?php echo $vid_fit; ?>; object-position: <?php echo $vid_pos; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $vid_fit/$vid_pos esc_attr()'d and $vid_poster esc_url()'d at assignment above ?>; pointer-events: none" autoplay muted loop playsinline<?php if ( $vid_poster ) echo ' poster="' . $vid_poster . '"'; ?>><source src="<?php echo esc_url( $page_bg['video_url'] ); ?>" type="<?php echo esc_attr( $this->get_video_mime( $page_bg['video_url'] ) ); ?>"></video>
            <?php endif; ?>
            <?php
            // Page overlay
            if ( $page_bg['type'] !== 'none' && ! empty( $page_bg['overlay_opacity'] ) && intval( $page_bg['overlay_opacity'] ) > 0 ) :
                $ov_color   = esc_attr( $page_bg['overlay_color'] ?? '#000000' );
                $ov_opacity = intval( $page_bg['overlay_opacity'] ) / 100;
            ?>
                <div class="olo-tile-overlay" style="background-color: <?php echo $ov_color; ?>; opacity: <?php echo $ov_opacity; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $ov_color esc_attr()'d at assignment above; $ov_opacity is intval()/100 ?>" aria-hidden="true"></div>
            <?php endif; ?>

            <div class="olo-frontend-grid olo-tile-content" style="--olo-content-width: <?php echo $content_max_width >= 9999 ? '100%' : (int) $content_max_width . 'px'; ?>; --olo-container-max-width: <?php echo $content_max_width >= 9999 ? 'none' : (int) $content_max_width . 'px'; ?>"><?php // per-template override of global container width ?>
                <?php
                // «fetchpriority hero image»: la prima immagine della prima sezione di una
                // pagina (non header, footer o widget) parte subito e con priorità alta.
                $lcp = empty( $is_widget )
                    && ! in_array( $template['type'] ?? 'page', [ 'header', 'footer', 'popup', 'widget', 'megapanel' ], true )
                    && class_exists( 'Olobuild_Performance_Settings' )
                    && ! empty( Olobuild_Performance_Settings::get_option()['fetchpriority'] );
                $prima_sezione = true;
                // Il contatore delle tile «subito» riparte per ogni template e torna com'era
                // dopo (un Template Embed è un template annidato dentro un altro).
                $lazy_prima = $this->lazy_contatore;
                $this->lazy_contatore = 0;
                // Le tile della prima sezione di una pagina nascono tutte subito (maybe_lazy_wrap()): è l'apertura,
                // col titolo H1. Non in testata, piè di pagina, popup e widget, che hanno le loro regole.
                $in_cima_prima = $this->sezione_in_cima( false );
                $apertura      = empty( $is_widget ) && ! in_array( $template['type'] ?? 'page', [ 'header', 'footer', 'popup', 'widget', 'megapanel' ], true );
                foreach ( $tiles as $section ) {
                    Olobuild_Tile_Utils::arma_lcp( $lcp && $prima_sezione );
                    $this->sezione_in_cima( $apertura && $prima_sezione );
                    echo $this->render_node( $section, $manager, $id, $hover_css_rules, $tile_counter ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- section/row/tile HTML assembled by render_node(); escaping is performed by the node renderers and each tile's render()
                    Olobuild_Tile_Utils::arma_lcp( false );
                    $prima_sezione = false;
                }
                $this->sezione_in_cima( $in_cima_prima );
                $this->lazy_contatore = $lazy_prima;
                ?>
            </div>
            <?php
            // Effetti di pagina (CRT / grana): prima venivano emessi solo nella preview
            // builder (render_tiles_array) — ora anche sul frontend reale.
            echo $this->render_page_effects( $page_settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup assembled by render_page_effects() from sanitized settings
            ?>
            <?php if ( ! empty( $hover_css_rules ) || ! empty( $this->responsive_css_rules ) ) :
                $all_css = implode( ' ', $hover_css_rules );
                foreach ( $this->responsive_css_ordinato() as $max_w => $rules ) {
                    $all_css .= ' @media(max-width:' . $max_w . '){' . implode( ' ', $rules ) . '}';
                }
                if ( class_exists( 'Olobuild_Asset_Optimizer' ) ) {
                    echo Olobuild_Asset_Optimizer::serve_css( $all_css, $id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- <link>/<style> markup built by Olobuild_Asset_Optimizer::serve_css() (esc_url internally); CSS collected via collect_hover_css()/collect_responsive_css() (esc_attr/intval) and safe_block_css() for custom CSS
                } else {
                    echo '<style class="olo-hover-styles">' . $all_css . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS collected via collect_hover_css()/collect_responsive_css() (esc_attr/intval-sanitized declarations) and safe_block_css() for custom CSS
                }
            endif; ?>
            <?php
            // Piega: le sezioni salgono dal fondo dello schermo piegate all'indietro (--olo-piega da 1 a 0 mentre la
            // cima della sezione va dal fondo a un terzo dello schermo). Cerniera sul bordo alto, la prospettiva
            // della pagina; a 0 nessuna trasformazione. Con meno movimento: niente.
            $has_any_piega = false;
            foreach ( $tiles as $sec ) {
                if ( 'piega' === ( $sec['settings']['scroll_entrance'] ?? '' ) ) {
                    $has_any_piega = true;
                    break;
                }
            }
            if ( $has_any_piega ) : ?>
                <style>
                .olo-piega{transform-origin:50% 0;transform:perspective(1800px) rotateX(calc(var(--olo-piega,0) * -42deg)) scale(calc(1 - var(--olo-piega,0) * .1));backface-visibility:hidden}
                .olo-piega.olo-piega-piana{transform:none}
                @media (prefers-reduced-motion: reduce){.olo-piega{transform:none}}
                </style>
                <script>
                (function(){
                    if(window.matchMedia('(prefers-reduced-motion: reduce)').matches)return;
                    var els=[].slice.call(document.querySelectorAll('.olo-piega'));
                    if(!els.length)return;
                    var rq=null;
                    function giro(){
                        rq=null;
                        var vh=window.innerHeight;
                        els.forEach(function(el){
                            var r=el.getBoundingClientRect();
                            var p=Math.max(0,Math.min(1,(r.top-vh*0.3)/(vh*0.7)));
                            el.style.setProperty('--olo-piega',p.toFixed(3));
                            el.classList.toggle('olo-piega-piana',p===0);
                        });
                    }
                    function chiedi(){if(!rq)rq=requestAnimationFrame(giro);}
                    window.addEventListener('scroll',chiedi,{passive:true});
                    window.addEventListener('resize',chiedi);
                    giro();
                })();
                </script>
            <?php endif; ?>
            <?php
            // Detect scroll-snap sections
            $has_any_snap = false;
            foreach ( $tiles as $sec ) {
                if ( ! empty( $sec['settings']['scroll_snap'] ) ) {
                    $has_any_snap = true;
                    break;
                }
            }
            ?>
            <?php
            // Sticky Effect: JS for reveal wrappers + horizontal scroll groups
            $has_any_sticky_v = false;
            $has_any_sticky_h = false;
            foreach ( $tiles as $sec ) {
                $eff = $sec['settings']['sticky_effect'] ?? 'none';
                if ( $eff === 'cover' || $eff === 'reveal' ) $has_any_sticky_v = true;
                if ( in_array( $eff, [ 'cover-h', 'reveal-h', 'ruota', 'pagina', 'canali', 'ascensore', 'prismi', 'diaframma', 'mazzo', 'strappo', 'rullo' ], true ) ) $has_any_sticky_h = true;
            }
            if ( $has_any_sticky_v || $has_any_sticky_h ) : ?>
                <script>
                (function(){
                    <?php if ( $has_any_sticky_v ) : ?>
                    function initReveal(){
                        document.querySelectorAll('.olo-reveal-wrapper').forEach(function(wrap){
                            var sec=wrap.querySelector('.olo-sticky-reveal');
                            if(!sec)return;
                            var top=parseInt(wrap.dataset.stickyTop)||0;
                            wrap.style.height='';wrap.style.marginTop='';wrap.style.marginBottom='';
                            var h=sec.offsetHeight;
                            /* (21 nov 2026) Una sezione più bassa dello schermo si ferma in FONDO allo schermo, non in
                               cima: la sezione prima si alza e la scopre dal basso, e quando è scoperta tutta riprende a
                               scorrere con la pagina. Ferma in cima, lo spazio fra il suo fondo e il bordo della sezione
                               prima restava vuoto (la fascia della sandbox nella home di olotheme.com: una striscia rossa
                               e poi bianco). Una sezione alta almeno quanto lo schermo resta in cima, come prima. */
                            var vh=window.innerHeight;
                            sec.style.top=((h<vh-top)?(vh-h):top)+'px';
                            wrap.style.height=(h*2+top)+'px';
                            wrap.style.marginTop='-'+h+'px';
                            if(top)wrap.style.marginBottom='-'+top+'px';
                            /* L'altezza cambia dopo il caricamento (tile pigre che arrivano scorrendo, immagini,
                               caratteri): si rimisura. Misurata troppo presto, il contenitore restava della misura
                               vecchia (418 px invece di 451) e la sezione non si scopriva tutta. */
                            if(!wrap.oloRevealRO){
                                wrap.oloRevealRO=true;
                                if(window.ResizeObserver){
                                    new ResizeObserver(function(){requestAnimationFrame(initReveal);}).observe(sec);
                                }
                            }
                        });
                        if(!window.oloRevealResize){
                            window.oloRevealResize=true;
                            window.addEventListener('resize',function(){requestAnimationFrame(initReveal);});
                        }
                    }
                    <?php endif; ?>
                    <?php if ( $has_any_sticky_h ) : ?>
                    function getSec(el){
                        if(el.classList.contains('uk-section'))return el;
                        return el.querySelector('.uk-section');
                    }
                    function initHGroups(){
                        /* Sotto il breakpoint di stacking delle colonne (uk-width-*@m,
                           960px) i pannelli impilati diventano molto più alti della
                           viewport: il binario orizzontale ne mostrerebbe solo la prima
                           schermata e lo scroll traslerebbe layer enormi. Fallback
                           mobile: niente raggruppamento, sezioni in flusso verticale
                           (la luce di pagina passa all'IntersectionObserver, i pallini
                           coverdots si nascondono da soli senza gruppo). Dalla 1.4.839 il
                           controllo è per gruppo: se ogni pannello sta in una schermata
                           (foto a tutto schermo con due righe) il gruppo resta orizzontale
                           anche sul telefono; basta un pannello più alto e resta verticale. */
                        var stretto=window.matchMedia('(max-width: 959px)').matches;
                        /* Collect all h-markers and group consecutive runs */
                        var markers=Array.from(document.querySelectorAll('.olo-h-marker'));
                        if(!markers.length)return;
                        var runs=[];
                        var currentRun=[];
                        for(var i=0;i<markers.length;i++){
                            var m=markers[i];
                            if(m.dataset.oloHDone)continue;
                            /* Check if this marker is adjacent to the previous one */
                            if(currentRun.length>0){
                                var prev=currentRun[currentRun.length-1];
                                var prevNext=prev.nextElementSibling;
                                /* Skip non-section siblings (text nodes, etc.) */
                                while(prevNext){
                                    if(prevNext===m){break;}
                                    if(prevNext.classList){
                                        if(prevNext.classList.contains('olo-h-marker')){break;}
                                        if(getSec(prevNext)){break;}
                                    }
                                    prevNext=prevNext.nextElementSibling;
                                }
                                if(prevNext===m){
                                    currentRun.push(m);
                                }else{
                                    if(currentRun.length>=2){runs.push(currentRun);}
                                    currentRun=[m];
                                }
                            }else{
                                currentRun=[m];
                            }
                        }
                        if(currentRun.length>=2){runs.push(currentRun);}
                        /* Also support single marker that pairs with next non-h sibling */
                        if(currentRun.length===1){runs.push(currentRun);}
                        runs.forEach(function(run){
                            var stickyTop=parseInt(run[0].dataset.stickyTop)||0;
                            var sections=[];
                            run.forEach(function(m){
                                var sec=getSec(m);
                                if(sec)sections.push({marker:m,sec:sec});
                            });
                            var n=sections.length;
                            if(n<2)return;
                            var viewH=window.innerHeight-stickyTop;
                            /* 21 nov 2026: il controllo vale a ogni larghezza, non solo sotto i 960 px: nei pannelli (alti
                               uno schermo, il resto nascosto) una sezione più alta verrebbe tagliata, e nessun passaggio vale
                               un pulsante che sparisce. Si misura il contenuto senza l'altezza minima (una sezione a tutto
                               schermo sotto una testata fissa non è «alta»); del padding resta quello che serve: tutto quello
                               di sopra se il contenuto sta in alto, un poco se sta al centro o in basso. */
                            if(window.oloIdrata){sections.forEach(function(item){window.oloIdrata(item.sec);});}
                            var alto=false;
                            sections.forEach(function(item){
                                var sec=item.sec,mh=sec.style.getPropertyValue('min-height'),mhp=sec.style.getPropertyPriority('min-height');
                                sec.style.setProperty('min-height','0px','important');
                                var csA=getComputedStyle(sec),pt=parseFloat(csA.paddingTop)||0,pb=parseFloat(csA.paddingBottom)||0;
                                var dentro=sec.offsetHeight-pt-pb,al=item.marker.dataset.hAlign;
                                var serve=(al==='center'||al==='bottom')?(dentro+Math.min(pt+pb,48)):(dentro+pt+Math.min(pb,24));
                                if(mh){sec.style.setProperty('min-height',mh,mhp);}else{sec.style.removeProperty('min-height');}
                                if(serve>viewH+2){alto=true;}
                            });
                            if(alto)return;
                            /* «Reveal orizzontale»: la sezione non arriva spinta da destra, si
                               scopre sopra la precedente (clip-path che si apre da destra, il
                               contenuto che scivola un poco, un filo di luce sul bordo), mentre
                               la precedente arretra e si scurisce. Pannelli impilati, uno sopra
                               l'altro; con sole sezioni «Cover» resta il binario di prima. */
                            var svela=false;
                            sections.forEach(function(item,i){
                                item.svela=(item.marker.dataset.stickyH==='reveal-h');
                                item.dir=item.marker.dataset.hDir||'destra';
                                if(i>0){if(item.svela){svela=true;}}
                            });
                            /* Percorso (18 nov 2026): se una sezione arriva da sinistra, da sotto o da sopra, i pannelli
                               stanno su un piano (ognuno accanto al precedente dalla parte scelta) e la vista ci si sposta
                               sopra, frenando a ogni pannello come su dei gradini. Ruota: i pannelli sul bordo di una
                               ruota col perno sotto lo schermo, a «Angolo» gradi l'uno dall'altro; scorrendo la ruota gira
                               e il pannello di turno arriva dritto in cima. Con meno movimento la Ruota resta verticale. */
                            var ruota=(sections[0].marker.dataset.stickyH==='ruota');
                            /* Pagina, Canali, Ascensore (18 nov 2026, sera): pannelli impilati, un passaggio diverso fra
                               l'uno e l'altro. Pagina: quello di turno gira come la pagina di un libro sul lato opposto a
                               quello da cui arriva il successivo (Destra: il perno a sinistra; Sinistra: a destra; Sotto: in
                               alto, come un calendario; Sopra: in basso) e scopre il successivo. Canali: si cambia canale,
                               con la neve del televisore a metà strada e il numero del canale in alto a destra. Ascensore:
                               le porte si chiudono, la fila dei piani cambia, le porte si riaprono sul pannello dopo.
                               «Etichetta» della sezione = il nome del canale o del piano. Con meno movimento restano una
                               sotto l'altra. */
                            var passo=sections[0].marker.dataset.stickyH;
                            var sfoglia=(passo==='pagina'),canali=(passo==='canali'),ascensore=(passo==='ascensore');
                            /* Prismi, Diaframma, Mazzo, Strappo, Rullo (20 nov 2026): altri cinque passaggi fra pannelli impilati.
                               Prismi: il pannello si divide in strisce verticali che girano una dopo l'altra come i prismi di
                               un cartellone pubblicitario e mostrano il successivo. Diaframma: le lamelle di un obiettivo si
                               chiudono sulla scena e si riaprono sulla successiva. Mazzo: il pannello vola via come una carta
                               scartata col pollice (Sotto: verso l'alto, come le storie) e quello sotto cresce. Strappo: il
                               pannello si strappa come un manifesto e il lembo si ripiega mostrando il retro della carta.
                               Rullo: un rullo inchiostrato passa sulla pagina e la successiva compare solo dove è passato. */
                            var prismi=(passo==='prismi'),diaframma=(passo==='diaframma'),mazzo=(passo==='mazzo'),strappo=(passo==='strappo'),rullo=(passo==='rullo');
                            var nuovi=(prismi||diaframma||mazzo||strappo||rullo);
                            var impilati=(sfoglia||canali||ascensore||nuovi);
                            if(impilati){if(window.matchMedia('(prefers-reduced-motion: reduce)').matches){return;}}
                            sections.forEach(function(item){item.etichetta=item.marker.dataset.hEtichetta||'';});
                            var percorso=false;
                            if(!svela){if(!ruota){if(!impilati){sections.forEach(function(item,i){if(i>0){if(item.dir!=='destra'){percorso=true;}}});}}}
                            if(ruota){if(window.matchMedia('(prefers-reduced-motion: reduce)').matches){return;}}
                            var px=[0],py=[0];
                            for(var k=1;k<n;k++){
                                var dk=sections[k].dir;
                                px[k]=px[k-1]+(dk==='destra'?1:(dk==='sinistra'?-1:0));
                                py[k]=py[k-1]+(dk==='sotto'?1:(dk==='sopra'?-1:0));
                            }
                            var gradi=ruota?(parseFloat(sections[0].marker.dataset.ruotaGradi)||24):0;
                            if(ruota){sections.forEach(function(item){if(item.dir==='sinistra'){gradi=-Math.abs(gradi);}});}
                            var group=document.createElement('div');
                            group.className='olo-h-group';
                            group.style.height=(viewH*n)+'px';
                            /* i passaggi impilati tengono fermo ogni pannello più a lungo: il cambio prende solo una parte
                               della corsa, il resto è per leggere */
                            if(impilati){group.style.height=Math.round(viewH*(1+(n-1)*(ascensore?1.7:(canali?1.35:(nuovi?1.5:1.4)))))+'px';}
                            var viewport=document.createElement('div');
                            viewport.className='olo-h-viewport';
                            viewport.style.top=stickyTop+'px';
                            viewport.style.height=viewH+'px';
                            var track=document.createElement('div');
                            track.className='olo-h-track';
                            track.style.height='100%';
                            /* 27 nov 2026: senza max-width e margini propri. Una sezione larga «large» senza sfondo porta
                               max-width:1400px e margin:auto sulla sezione; nel gruppo, posizionata da sinistra, restava
                               larga 1400 e attaccata a sinistra (Fuliggine a 1920: le testimonianze dello Strappo). Il
                               contenuto si centra lo stesso: lo tiene il suo uk-container, che ha già la sua larghezza. */
                            var panelCSS='flex:0 0 100%;width:100%;max-width:none;margin-left:0;margin-right:0;min-height:'+viewH+'px;box-sizing:border-box;position:relative;overflow:hidden';
                            /* 21 nov 2026: un pannello senza sfondo proprio prende il colore della pagina, altrimenti nei
                               passaggi impilati (e nel Reveal) si vedrebbe attraverso quello che gli sta sotto. */
                            function opaco(c){c=String(c||'');if(!c||c==='transparent'){return false;}var m=/^rgba\(([^)]*)\)$/.exec(c);if(m){var q=m[1].split(/[\s,\/]+/).filter(Boolean);return q.length<4||parseFloat(q[3])>=0.99;}m=/\/\s*([\d.]+)\s*\)$/.exec(c);if(m){return parseFloat(m[1])>=0.99;}return true;}
                            function vuoto(c){c=String(c||'');if(!c||c==='transparent'){return true;}var m=/^rgba\(([^)]*)\)$/.exec(c);if(m){var q=m[1].split(/[\s,\/]+/).filter(Boolean);return q.length>=4&&parseFloat(q[3])===0;}m=/\/\s*([\d.]+)\s*\)$/.exec(c);return !!m&&parseFloat(m[1])===0;}
                            var fondoPag='';
                            for(var anc=sections[0].sec.parentElement;anc&&anc.nodeType===1;anc=anc.parentElement){var cA=getComputedStyle(anc).backgroundColor;if(opaco(cA)){fondoPag=cA;break;}}
                            if(!fondoPag){fondoPag='var(--olo-color-background, #fff)';}
                            /* Move (not clone) the real nodes: JS listeners, form state and
                               media playback inside the panels survive the grouping. */
                            sections.forEach(function(item,i){
                                item.cssOrig=item.sec.style.cssText;
                                item.sec.style.cssText+=';'+panelCSS;
                                if(vuoto(getComputedStyle(item.sec).backgroundColor)){item.sec.style.backgroundColor=fondoPag;}
                                var allinea=item.marker.dataset.hAlign;
                                if(allinea==='center'||allinea==='bottom'){
                                    item.sec.style.display='flex';
                                    item.sec.style.flexDirection='column';
                                    item.sec.style.justifyContent=(allinea==='bottom')?'flex-end':'center';
                                }
                                if(percorso||ruota||impilati){
                                    item.sec.style.setProperty('position','absolute','important');
                                    item.sec.style.left='0';
                                    item.sec.style.top='0';
                                    item.sec.style.height=viewH+'px';
                                }
                                if(impilati){
                                    item.sec.style.zIndex=String(sfoglia?(n-i):(i+1));
                                    if(sfoglia){
                                        var dnx=sections[i+1]?sections[i+1].dir:'destra';
                                        item.sec.style.transformOrigin=(dnx==='sinistra')?'100% 50%':((dnx==='sotto')?'50% 0%':((dnx==='sopra')?'50% 100%':'0% 50%'));
                                    }
                                }
                                if(svela){
                                    /* con «important»: le sezioni con lo sfondo hanno uk-position-relative,
                                       che in UIkit è !important e vincerebbe sullo stile in linea */
                                    item.sec.style.setProperty('position','absolute','important');
                                    item.sec.style.left='0';
                                    item.sec.style.top='0';
                                    item.sec.style.height=viewH+'px';
                                    item.sec.style.zIndex=String(i+1);
                                    item.dentro=item.sec.querySelector(':scope > .uk-container');
                                }
                                track.appendChild(item.sec);
                            });
                            viewport.appendChild(track);
                            var filo=null;
                            if(svela){
                                group.classList.add('olo-h-reveal');
                                track.style.position='relative';
                                filo=document.createElement('div');
                                filo.className='olo-h-edge';
                                filo.setAttribute('aria-hidden','true');
                                viewport.appendChild(filo);
                            }
                            if(percorso){group.classList.add('olo-h-percorso');}
                            if(ruota){group.classList.add('olo-h-ruota');}
                            var neve=null,nctx=null,neveDist=0,neveGiro=false,osd=null,osdNum=null,osdNome=null,osdTimer=0;
                            var portaSx=null,portaDx=null,fila=null,freccia=null,piani=[],anteVid=[],antePc=-1;
                            function figlio(padre,tag,classe){var e=document.createElement(tag);e.className=classe;padre.appendChild(e);return e;}
                            var ombraP=null,irideSvg=null,iridePath=null,irideBordi=null,strSvg=null,strCarta=null,rulloEl=null,fgSvg=null,fgOmbra=null,fgLembo=null,fgG1=null,fgG2=null;
                            function svgFiglio(padre,tag,classe){var e=document.createElementNS('http://www.w3.org/2000/svg',tag);e.setAttribute('class',classe);if(tag==='svg'){e.setAttribute('aria-hidden','true');e.setAttribute('preserveAspectRatio','none');}padre.appendChild(e);return e;}
                            function liscio(x){x=Math.max(0,Math.min(1,x));return x*x*(3-2*x);}
                            /* un numero fra 0 e 1 sempre uguale per lo stesso k: i denti dello strappo e del bordo d'inchiostro non tremano */
                            function rumore(k){var x=Math.sin(k*127.1+311.7)*43758.5453;return x-Math.floor(x);}
                            function pt(x,y){return x.toFixed(1)+'px '+y.toFixed(1)+'px';}
                            if(impilati){
                                group.classList.add('olo-h-'+passo);
                                /* Quanto della cima della finestra copre la testata (per l'etichetta dei Canali): quella sopra il
                                   contenuto (overlay), ma anche quella sticky o fissa, che resta lì mentre il gruppo scorre. Prima
                                   contava solo l'overlay: con una testata sticky il numero e il nome del canale finivano sotto (19 nov 2026). */
                                var hdrO=document.querySelector('.olo-site-header'),copre=0;
                                if(hdrO){
                                    var csH=getComputedStyle(hdrO);
                                    if(hdrO.classList.contains('olo-header-overlay')){copre=hdrO.offsetHeight;}
                                    else if(csH.position==='fixed'){copre=Math.max(0,hdrO.getBoundingClientRect().bottom);}
                                    else if(csH.position==='sticky'){copre=(parseFloat(csH.top)||0)+hdrO.offsetHeight;}
                                }
                                group.style.setProperty('--olo-h-testata',Math.round(copre)+'px');
                                var coloreP=sections[0].marker.dataset.hColore;
                                if(coloreP){group.style.setProperty('--olo-h-colore',coloreP);}
                                if(canali){
                                    neve=figlio(viewport,'canvas','olo-h-neve');neve.width=180;neve.height=100;
                                    neve.setAttribute('aria-hidden','true');nctx=neve.getContext('2d');
                                    osd=figlio(viewport,'div','olo-h-osd');osd.setAttribute('aria-hidden','true');
                                    osdNum=figlio(osd,'span','olo-h-osd-num');osdNome=figlio(osd,'span','olo-h-osd-nome');
                                }
                                if(ascensore){
                                    var porte=figlio(viewport,'div','olo-h-porte');porte.setAttribute('aria-hidden','true');
                                    portaSx=figlio(porte,'span','olo-h-porta olo-h-porta-sx');portaDx=figlio(porte,'span','olo-h-porta olo-h-porta-dx');
                                    /* il sipario (21 nov 2026): una foto o un video diviso a metà fra le due ante, intero quando si chiudono */
                                    var anteFoto=sections[0].marker.dataset.hAnteFoto||'',anteVideo=sections[0].marker.dataset.hAnteVideo||'';
                                    if(anteFoto||anteVideo){
                                        porte.classList.add('olo-h-porte-media');
                                        [[portaSx,'sx'],[portaDx,'dx']].forEach(function(c){
                                            var m;
                                            if(anteVideo){
                                                m=figlio(c[0],'video','olo-h-porta-media olo-h-porta-media-'+c[1]);
                                                m.muted=true;m.loop=true;m.playsInline=true;m.setAttribute('muted','');m.setAttribute('playsinline','');
                                                m.preload='none';if(anteFoto){m.poster=anteFoto;}m.src=anteVideo;anteVid.push(m);
                                            }else{
                                                m=figlio(c[0],'span','olo-h-porta-media olo-h-porta-media-'+c[1]);
                                                m.style.backgroundImage='url("'+anteFoto.replace(/"/g,'%22')+'")';
                                            }
                                        });
                                    }
                                    fila=figlio(viewport,'div','olo-h-piani');fila.setAttribute('aria-hidden','true');
                                    freccia=figlio(fila,'span','olo-h-freccia');
                                    sections.forEach(function(item,i){var pz=figlio(fila,'span','olo-h-piano');pz.textContent=item.etichetta||String(i);piani.push(pz);});
                                }
                                if(prismi){ombraP=figlio(viewport,'div','olo-h-prismi-ombra');ombraP.setAttribute('aria-hidden','true');}
                                if(diaframma){
                                    irideSvg=svgFiglio(viewport,'svg','olo-h-iride');
                                    iridePath=svgFiglio(irideSvg,'path','olo-h-iride-lame');iridePath.setAttribute('fill-rule','evenodd');
                                    irideBordi=svgFiglio(irideSvg,'path','olo-h-iride-bordi');
                                }
                                if(strappo){strSvg=svgFiglio(viewport,'svg','olo-h-lembo');strCarta=svgFiglio(strSvg,'path','olo-h-strappo-carta');}
                                if(sfoglia){
                                    /* la pagina che si sfoglia: l'ombra sulla pagina sotto, vicino alla piega, e il lembo ribaltato col
                                       retro della carta (gradienti per gruppo: gli id non si ripetono se i gruppi sono più d'uno) */
                                    var fgId='olo-fg-'+Math.random().toString(36).slice(2,8);
                                    fgSvg=svgFiglio(viewport,'svg','olo-h-foglio');
                                    var fgDefs=svgFiglio(fgSvg,'defs','');
                                    fgG1=svgFiglio(fgDefs,'linearGradient','');fgG1.setAttribute('id',fgId+'-o');fgG1.setAttribute('gradientUnits','userSpaceOnUse');
                                    [['0','olo-h-foglio-om0'],['1','olo-h-foglio-om1']].forEach(function(st){var e=svgFiglio(fgG1,'stop',st[1]);e.setAttribute('offset',st[0]);});
                                    fgG2=svgFiglio(fgDefs,'linearGradient','');fgG2.setAttribute('id',fgId+'-r');fgG2.setAttribute('gradientUnits','userSpaceOnUse');
                                    [['0','olo-h-foglio-r0'],['0.16','olo-h-foglio-r1'],['0.55','olo-h-foglio-r2'],['1','olo-h-foglio-r3']].forEach(function(st){var e=svgFiglio(fgG2,'stop',st[1]);e.setAttribute('offset',st[0]);});
                                    var fgF=svgFiglio(fgDefs,'filter','');fgF.setAttribute('id',fgId+'-f');fgF.setAttribute('x','-20%');fgF.setAttribute('y','-20%');fgF.setAttribute('width','140%');fgF.setAttribute('height','140%');
                                    var fgDs=svgFiglio(fgF,'feDropShadow','');fgDs.setAttribute('dx','0');fgDs.setAttribute('dy','0');fgDs.setAttribute('stdDeviation','14');fgDs.setAttribute('flood-color','#000');fgDs.setAttribute('flood-opacity','0.38');
                                    fgOmbra=svgFiglio(fgSvg,'path','olo-h-foglio-ombra');fgOmbra.setAttribute('fill','url(#'+fgId+'-o)');
                                    fgLembo=svgFiglio(fgSvg,'path','olo-h-foglio-retro');fgLembo.setAttribute('fill','url(#'+fgId+'-r)');fgLembo.setAttribute('filter','url(#'+fgId+'-f)');
                                }
                                if(rullo){rulloEl=figlio(viewport,'div','olo-h-cilindro');rulloEl.setAttribute('aria-hidden','true');}
                            }
                            /* la neve del televisore: pixel grigi a caso su una tela piccola, ingrandita; gira solo finché si vede */
                            function disegnaNeve(){
                                var w=neve.width,h=neve.height,img=nctx.createImageData(w,h),d=img.data;
                                for(var q=0;q<d.length;q+=4){var v=(Math.random()*255)|0;d[q]=v;d[q+1]=v;d[q+2]=v;d[q+3]=255;}
                                nctx.putImageData(img,0,0);
                            }
                            function giroNeve(){if(neveDist>0.001){disegnaNeve();requestAnimationFrame(giroNeve);}else{neveGiro=false;}}
                            function mostraCanale(ch){
                                var nn=ch+1;osdNum.textContent='CH '+(nn<10?'0':'')+nn;osdNome.textContent=sections[ch].etichetta;
                                osd.classList.add('olo-h-osd-on');clearTimeout(osdTimer);
                                osdTimer=setTimeout(function(){osd.classList.remove('olo-h-osd-on');},2600);
                            }
                            group.appendChild(viewport);
                            /* Insert before the first marker and hide all originals */
                            run[0].parentNode.insertBefore(group,run[0]);
                            run.forEach(function(m){
                                m.dataset.oloHDone='1';
                                m.style.display='none';
                            });
                            /* 21 nov 2026: se dopo il raggruppamento un pannello cresce oltre lo schermo (caratteri, immagini,
                               tile che si disegnano tardi), il gruppo si smonta e le sezioni tornano una sotto l'altra, com'erano:
                               tagliate mai. */
                            var rossa=null;
                            function contenutoDi(sec){var h=0;Array.prototype.forEach.call(sec.children,function(ch){var pp=getComputedStyle(ch).position;if(pp!=='absolute'){if(pp!=='fixed'){h+=ch.offsetHeight;}}});return h;}
                            function smonta(){
                                if(group._oloSmontato){return;}
                                group._oloSmontato=true;
                                if(rossa){rossa.disconnect();}
                                anteVid.forEach(function(v){try{v.pause();}catch(_){}});
                                sections.forEach(function(item){
                                    item.sec.style.cssText=item.cssOrig||'';
                                    if(item.dentro){item.dentro.style.transform='';item.dentro.style.opacity='';}
                                    item.marker.appendChild(item.sec);
                                    item.marker.style.display='contents';
                                });
                                if(group.parentNode){group.parentNode.removeChild(group);}
                            }
                            function controlla(){
                                if(group._oloSmontato){return;}
                                var troppo=false;
                                sections.forEach(function(item){
                                    var csC=getComputedStyle(item.sec),ptC=parseFloat(csC.paddingTop)||0,pbC=parseFloat(csC.paddingBottom)||0,alC=item.marker.dataset.hAlign;
                                    var serveC=contenutoDi(item.sec)+((alC==='center'||alC==='bottom')?Math.min(ptC+pbC,48):(ptC+Math.min(pbC,24)));
                                    if(serveC>viewH+2){troppo=true;}
                                });
                                if(troppo){smonta();}
                            }
                            if(window.ResizeObserver){
                                rossa=new ResizeObserver(function(){requestAnimationFrame(controlla);});
                                sections.forEach(function(item){Array.prototype.forEach.call(item.sec.children,function(ch){rossa.observe(ch);});});
                            }
                            window.addEventListener('load',controlla);
                            /* Scroll-linked translateX: travel across (n-1) panels.
                               Stato esposto per altre tile (pallini, glow, testi):
                               --olo-hp sul gruppo (progresso 0..1), --olo-pp per
                               sezione (1 = pannello centrato), data-olo-active +
                               CustomEvent 'olo:hgroup' al cambio pannello. */
                            group.dataset.oloCount=n;
                            group.dataset.stickyTop=stickyTop;
                            var ticking=false;
                            var maxShift=(n-1)*100;
                            function onScroll(){
                                if(group._oloSmontato){return;}
                                if(!ticking){ticking=true;requestAnimationFrame(function(){
                                    var rect=group.getBoundingClientRect();
                                    var scrolled=-rect.top;
                                    var travel=group.offsetHeight-viewH;
                                    if(travel<=0){ticking=false;return;}
                                    var p=Math.max(0,Math.min(1,scrolled/travel));
                                    var pos=p*(n-1);
                                    if(svela){
                                        var bordo=-1;
                                        sections.forEach(function(item,i){
                                            var q=(i===0)?1:Math.max(0,Math.min(1,pos-(i-1)));
                                            var nx=sections[i+1],qn=0,tx=0,clip='';
                                            if(nx){qn=Math.max(0,Math.min(1,pos-i));}
                                            if(i>0){
                                                if(item.svela){
                                                    clip=(q<1)?'inset(0 0 0 '+((1-q)*100).toFixed(3)+'%)':'';
                                                    if(q>0){if(q<1){bordo=(1-q)*100;}}
                                                    if(item.dentro){item.dentro.style.transform=(q<1)?'translate3d('+((1-q)*14).toFixed(3)+'%,0,0)':'';}
                                                }else{tx+=(1-q)*100;}
                                            }
                                            if(nx){if(nx.svela){tx-=qn*22;}else{tx-=qn*100;}}
                                            item.sec.style.transform=tx?'translate3d('+tx.toFixed(3)+'%,0,0)':'';
                                            item.sec.style.clipPath=clip;
                                            item.sec.style.webkitClipPath=clip;
                                            var buio=0;
                                            if(nx){if(nx.svela){buio=qn;}}
                                            item.sec.style.filter=buio>0.001?'brightness('+(1-buio*0.45).toFixed(3)+')':'';
                                            /* il testo di chi esce sfuma in fretta: non si accavalla con quello che entra */
                                            if(item.dentro){if(nx){if(nx.svela){item.dentro.style.opacity=buio>0.001?Math.max(0,1-buio*1.6).toFixed(3):'';}}}
                                        });
                                        if(filo){
                                            if(bordo>=0){filo.style.left=bordo.toFixed(3)+'%';filo.style.opacity='1';}
                                            else{filo.style.opacity='0';}
                                        }
                                    }else if(impilati){
                                        var j0=Math.min(n-2,Math.floor(pos)),g=pos-j0;
                                        if(sfoglia){
                                            /* 21 nov 2026 (utente: «troppo rigido… a simulare lo sfogliare di un libro, come nei PDF»): la pagina
                                               non gira più tutta d'un pezzo. L'angolo libero si solleva e attraversa la pagina verso il dorso; la
                                               piega è l'asse fra dov'era l'angolo e dov'è adesso. Di qua la pagina resta piatta (clip-path), di là
                                               si scopre quella sotto, in ombra vicino alla piega, e la parte piegata torna sopra ribaltata, col
                                               retro della carta sfumato come carta che si curva. Destra: il dorso a sinistra (come un libro);
                                               Sinistra: a destra; Sotto: in alto (un calendario); Sopra: in basso. Fermo all'inizio e alla fine. */
                                            var W=viewport.clientWidth,H=viewH,A=sections[j0],B=sections[j0+1],dn=B.dir;
                                            var fp=liscio((g-0.08)/0.84);
                                            sections.forEach(function(item,i){
                                                item.sec.style.transform='';item.sec.style.boxShadow='';
                                                if(i!==j0&&i!==j0+1){item.sec.style.visibility='hidden';item.sec.style.clipPath='';item.sec.style.webkitClipPath='';item.sec.style.filter='';}
                                            });
                                            A.sec.style.zIndex='2';B.sec.style.zIndex='1';
                                            B.sec.style.visibility='';B.sec.style.clipPath='';B.sec.style.webkitClipPath='';
                                            B.sec.style.filter=(fp>0&&fp<1)?'brightness('+(0.72+0.28*fp).toFixed(3)+')':'';
                                            if(fp<=0){A.sec.style.visibility='';A.sec.style.clipPath='';A.sec.style.webkitClipPath='';A.sec.style.filter='';fgSvg.style.opacity='0';}
                                            else if(fp>=1){A.sec.style.visibility='hidden';A.sec.style.clipPath='';A.sec.style.webkitClipPath='';fgSvg.style.opacity='0';}
                                            else{
                                                /* i conti col dorso a sinistra: u dal dorso verso il bordo libero (Lw), v lungo il dorso (Lh) */
                                                var vert=(dn==='sotto'||dn==='sopra'),Lw=vert?H:W,Lh=vert?W:H;
                                                var scr=function(u,v){if(dn==='sinistra'){return [W-u,v];}if(dn==='sotto'){return [v,u];}if(dn==='sopra'){return [v,H-u];}return [u,v];};
                                                /* l'angolo in basso del bordo libero: si alza subito (si piega prima l'angolo), poi passa sopra il dorso */
                                                var cu=Lw*(1-2*fp),cv=Lh-Lh*0.46*Math.pow(Math.sin(Math.PI*fp),0.7);
                                                var mu=(Lw+cu)/2,mv=(Lh+cv)/2,nu=Lw-cu,nv=Lh-cv,nl=Math.hypot(nu,nv)||1;nu/=nl;nv/=nl;
                                                var lato=function(q){return (q[0]-mu)*nu+(q[1]-mv)*nv;};
                                                var taglia=function(poly,tenere){
                                                    var out=[];
                                                    for(var q=0;q<poly.length;q++){
                                                        var a1=poly[q],b1=poly[(q+1)%poly.length],da=lato(a1),db=lato(b1),ia=tenere?da<=0:da>0,ib=tenere?db<=0:db>0;
                                                        if(ia){out.push(a1);}
                                                        if(ia!==ib){var tt=da/(da-db);out.push([a1[0]+(b1[0]-a1[0])*tt,a1[1]+(b1[1]-a1[1])*tt]);}
                                                    }
                                                    return out;
                                                };
                                                var foglioP=[[0,0],[Lw,0],[Lw,Lh],[0,Lh]],piatta=taglia(foglioP,true),piega=taglia(foglioP,false);
                                                var lembo=piega.map(function(q){var d=lato(q);return [q[0]-2*d*nu,q[1]-2*d*nv];});
                                                var aSchermo=function(poly){return poly.map(function(q){return scr(q[0],q[1]);});};
                                                var cs=piatta.length>2?'polygon('+aSchermo(piatta).map(function(q){return pt(q[0],q[1]);}).join(',')+')':'polygon(0px 0px,0px 0px,0px 0px)';
                                                A.sec.style.visibility='';A.sec.style.clipPath=cs;A.sec.style.webkitClipPath=cs;A.sec.style.filter='';
                                                var tracciato=function(poly){return poly.length>2?'M'+aSchermo(poly).map(function(q){return q[0].toFixed(1)+' '+q[1].toFixed(1);}).join('L')+'Z':'M0 0Z';};
                                                /* la piega sullo schermo: un suo punto e la normale verso la parte che si piega */
                                                var m0=scr(mu,mv),m1=scr(mu+nu,mv+nv),sx=m1[0]-m0[0],sy=m1[1]-m0[1];
                                                var largo=Math.max(30,Math.min(Lw,Lh)*0.22),lw=1;
                                                lembo.forEach(function(q){lw=Math.max(lw,-lato(q));});
                                                fgSvg.setAttribute('viewBox','0 0 '+W+' '+H);
                                                fgOmbra.setAttribute('d',tracciato(piega));
                                                fgG1.setAttribute('x1',m0[0].toFixed(1));fgG1.setAttribute('y1',m0[1].toFixed(1));
                                                fgG1.setAttribute('x2',(m0[0]+sx*largo).toFixed(1));fgG1.setAttribute('y2',(m0[1]+sy*largo).toFixed(1));
                                                fgLembo.setAttribute('d',tracciato(lembo));
                                                fgG2.setAttribute('x1',m0[0].toFixed(1));fgG2.setAttribute('y1',m0[1].toFixed(1));
                                                fgG2.setAttribute('x2',(m0[0]-sx*lw).toFixed(1));fgG2.setAttribute('y2',(m0[1]-sy*lw).toFixed(1));
                                                fgSvg.style.opacity='1';
                                            }
                                        }else if(canali){
                                            var dist=Math.max(0,1-Math.abs(g-0.5)/0.1),ch=(g<0.5)?j0:(j0+1);
                                            sections.forEach(function(item,i){
                                                var su=(i===ch);
                                                item.sec.style.visibility=su?'':'hidden';
                                                if(su){
                                                    if(dist>0.001){
                                                        item.sec.style.transform='translate3d('+((Math.random()-0.5)*dist*40).toFixed(1)+'px,'+((Math.random()-0.5)*dist*16).toFixed(1)+'px,0) scaleY('+(1+dist*0.05).toFixed(3)+')';
                                                        item.sec.style.filter='contrast('+(1+dist*0.9).toFixed(2)+') saturate('+Math.max(0,1-dist*0.85).toFixed(2)+') brightness('+(1+dist*0.35).toFixed(2)+')';
                                                    }else{item.sec.style.transform='';item.sec.style.filter='';}
                                                }
                                            });
                                            neveDist=dist;neve.style.opacity=(dist*0.94).toFixed(3);
                                            if(dist>0.001){if(!neveGiro){neveGiro=true;requestAnimationFrame(giroNeve);}}
                                            if(group._oloCh!==ch){group._oloCh=ch;mostraCanale(ch);}
                                        }else if(ascensore){
                                            /* aperte, si chiudono, chiuse (si cambia piano), si riaprono, aperte */
                                            var chiude=Math.max(0,Math.min(1,(g-0.16)/0.26)),apre=Math.max(0,Math.min(1,(g-0.58)/0.26));
                                            var pc=(g<0.5)?chiude:(1-apre);pc=pc*pc*(3-2*pc);
                                            var pi=(g<0.5)?j0:(j0+1);
                                            sections.forEach(function(item,i){item.sec.style.visibility=(i===pi)?'':'hidden';});
                                            var scossa=(pc>0.98)?Math.sin(g*140)*1.4:0;
                                            portaSx.style.transform='translate3d('+((pc-1)*100).toFixed(2)+'%,'+scossa.toFixed(2)+'px,0)';
                                            portaDx.style.transform='translate3d('+((1-pc)*100).toFixed(2)+'%,'+scossa.toFixed(2)+'px,0)';
                                            if(anteVid.length&&((pc>0.01)!==(antePc>0.01))){
                                                anteVid.forEach(function(v,k){
                                                    if(pc>0.01){if(k===1&&Math.abs(v.currentTime-anteVid[0].currentTime)>0.08){try{v.currentTime=anteVid[0].currentTime;}catch(_){}}var pr=v.play();if(pr&&pr.catch){pr.catch(function(){});}}
                                                    else{v.pause();}
                                                });
                                            }
                                            antePc=pc;
                                            var giu=(pos>=(group._oloPos||0));group._oloPos=pos;
                                            var sale=(sections[j0+1].dir!=='sotto');
                                            freccia.textContent=(pc>0.5)?((sale===giu)?'▲':'▼'):'';
                                            piani.forEach(function(pz,i){pz.classList.toggle('olo-h-piano-on',i===pi);});
                                        }else if(nuovi){
                                            var W=viewport.clientWidth,H=viewH,A=sections[j0],B=sections[j0+1],dn=B.dir;
                                            sections.forEach(function(item,i){
                                                var su=(i===j0)||(i===j0+1);
                                                item.sec.style.visibility=su?'':'hidden';
                                                item.sec.style.transform='';item.sec.style.filter='';item.sec.style.clipPath='';item.sec.style.webkitClipPath='';
                                                item.sec.style.borderRadius='';item.sec.style.boxShadow='';
                                            });
                                            if(prismi){
                                                /* i prismi del cartellone: ogni striscia gira dopo quella prima; della faccia che se ne va
                                                   resta una parte sempre più stretta, la faccia nuova si allarga; l'ombra sulle facce di
                                                   taglio e un filo di luce sullo spigolo */
                                                var tp=liscio((g-0.1)/0.8),NP=Math.max(6,Math.min(12,Math.round(W/150))),wS=W/NP;
                                                var stag=0.06,durP=1-(NP-1)*stag,verso=(dn==='sinistra')?-1:1;
                                                if(durP<0.3){stag=0.7/(NP-1);durP=0.3;}
                                                A.sec.style.zIndex='2';B.sec.style.zIndex='1';
                                                if(tp<=0){ombraP.style.opacity='0';}
                                                else if(tp>=1){A.sec.style.visibility='hidden';ombraP.style.opacity='0';}
                                                else{
                                                    var pts=[],seg=[],aL0=0;
                                                    for(var kp=0;kp<NP;kp++){
                                                        var ord=(verso>0)?kp:(NP-1-kp),tk=liscio((tp-ord*stag)/durP);
                                                        var x0=kp*wS,x1=x0+wS,wa=wS*(1-tk),aL=(verso>0)?x0:(x1-wa),aR=aL+wa;
                                                        if(kp===0){aL0=aL;}else{pts.push(pt(aL,H));}
                                                        pts.push(pt(aL,0),pt(aR,0),pt(aR,H));
                                                        var ombraA='rgba(0,0,0,'+(tk*0.55).toFixed(3)+')',ombraB='rgba(0,0,0,'+((1-tk)*0.55).toFixed(3)+')';
                                                        var luce='rgba(255,255,255,'+(0.28*Math.sin(tk*Math.PI)).toFixed(3)+')',spigolo=(verso>0)?aR:aL;
                                                        seg.push(['rgba(0,0,0,.35)',x0,x0+1]);
                                                        if(verso>0){seg.push([ombraA,x0+1,spigolo-1],[luce,spigolo-1,spigolo+1],[ombraB,spigolo+1,x1]);}
                                                        else{seg.push([ombraB,x0+1,spigolo-1],[luce,spigolo-1,spigolo+1],[ombraA,spigolo+1,x1]);}
                                                    }
                                                    pts.push(pt(aL0,H));
                                                    var cp='polygon('+pts.join(',')+')';
                                                    A.sec.style.clipPath=cp;A.sec.style.webkitClipPath=cp;
                                                    ombraP.style.background='linear-gradient(90deg,'+seg.map(function(s){return s[0]+' '+Math.max(0,s[1]).toFixed(1)+'px,'+s[0]+' '+Math.max(0,s[2]).toFixed(1)+'px';}).join(',')+')';
                                                    ombraP.style.opacity='1';
                                                }
                                            }else if(diaframma){
                                                /* le lamelle si chiudono girando sulla scena, chiuse si cambia pannello, poi si riaprono */
                                                var chiusa=(g<0.5),ap=chiusa?(1-liscio((g-0.08)/0.4)):liscio((g-0.52)/0.4);
                                                A.sec.style.visibility=chiusa?'':'hidden';B.sec.style.visibility=chiusa?'hidden':'';
                                                var scena=chiusa?A:B;
                                                if(ap<1){scena.sec.style.transform='scale('+(1+(1-ap)*0.06).toFixed(4)+')';scena.sec.style.filter='brightness('+(0.7+0.3*ap).toFixed(3)+')';}
                                                if(ap>=0.999){irideSvg.style.opacity='0';}
                                                else{
                                                    var nL=7,Rm=Math.hypot(W,H)/2/Math.cos(Math.PI/nL)*1.04,ri=ap*Rm,rot=(1-ap)*58+j0*17,cx=W/2,cy=H/2,poli='',bordi='';
                                                    for(var q=0;q<nL;q++){
                                                        var an=(rot+q*360/nL)*Math.PI/180,vx=cx+Math.cos(an)*ri,vy=cy+Math.sin(an)*ri,an2=an+Math.PI/2+0.42;
                                                        poli+=(q?'L':'M')+vx.toFixed(1)+' '+vy.toFixed(1);
                                                        bordi+='M'+vx.toFixed(1)+' '+vy.toFixed(1)+'L'+(vx+Math.cos(an2)*Rm*1.7).toFixed(1)+' '+(vy+Math.sin(an2)*Rm*1.7).toFixed(1);
                                                    }
                                                    irideSvg.setAttribute('viewBox','0 0 '+W+' '+H);
                                                    iridePath.setAttribute('d','M-4 -4H'+(W+4)+'V'+(H+4)+'H-4Z'+((ri>0.5)?(poli+'Z'):''));
                                                    irideBordi.setAttribute('d',bordi);
                                                    irideSvg.style.opacity='1';
                                                }
                                            }else if(mazzo){
                                                /* la carta di sopra vola via ruotando sul pollice, quella sotto cresce e perde gli angoli tondi */
                                                var tm=liscio((g-0.1)/0.8),mx=0,my=0,rz=0;
                                                if(dn==='sinistra'){mx=1;rz=1;}else if(dn==='sotto'){my=-1;}else if(dn==='sopra'){my=1;}else{mx=-1;rz=-1;}
                                                A.sec.style.zIndex='2';B.sec.style.zIndex='1';
                                                if(tm>=1){A.sec.style.visibility='hidden';}
                                                else if(tm>0){
                                                    A.sec.style.transformOrigin='50% 118%';
                                                    A.sec.style.transform='translate3d('+(mx*tm*120).toFixed(2)+'%,'+(my*tm*115-(mx?tm*4:0)).toFixed(2)+'%,0) rotate('+(rz*tm*17).toFixed(2)+'deg) scale('+(1-tm*0.05).toFixed(4)+')';
                                                    A.sec.style.borderRadius=Math.round(Math.min(1,tm*5)*28)+'px';
                                                    A.sec.style.boxShadow='0 30px 80px color-mix(in srgb, var(--olo-color-dark) 45%, transparent)';
                                                }
                                                if(tm<1){
                                                    B.sec.style.transformOrigin='50% 50%';
                                                    B.sec.style.transform='scale('+(0.9+0.1*tm).toFixed(4)+')';
                                                    B.sec.style.borderRadius=Math.round((1-tm)*28)+'px';
                                                    B.sec.style.filter='brightness('+(0.6+0.4*tm).toFixed(3)+')';
                                                }
                                            }else if(strappo){
                                                /* il manifesto si strappa: il bordo a denti avanza, il lembo si ripiega e mostra il retro */
                                                var ts=liscio((g-0.06)/0.86),ux=1,uy=0.32;
                                                if(dn==='sinistra'){ux=-1;}else if(dn==='sotto'){ux=0.28;uy=1;}else if(dn==='sopra'){ux=0.28;uy=-1;}
                                                var ul=Math.hypot(ux,uy);ux/=ul;uy/=ul;
                                                var vx2=-uy,vy2=ux,proj=[0,W*ux,H*uy,W*ux+H*uy],pmin=Math.min.apply(null,proj),pmax=Math.max.apply(null,proj);
                                                var amp=Math.max(10,Math.min(W,H)*0.03),flap=Math.max(70,Math.min(W,H)*0.2)*(0.35+0.65*Math.sin(ts*Math.PI)),Ld=Math.hypot(W,H);
                                                A.sec.style.zIndex='2';B.sec.style.zIndex='1';
                                                if(ts<=0){strSvg.style.opacity='0';}
                                                else if(ts>=1){A.sec.style.visibility='hidden';strSvg.style.opacity='0';}
                                                else{
                                                    var sp=pmin-amp-2+ts*(pmax-pmin+2*amp+flap+4),M=28,E=[],F=[];
                                                    for(var ie=0;ie<=M;ie++){
                                                        var lv=-Ld+2*Ld*ie/M,jag=(rumore(ie+j0*31)-0.5)*2*amp+((ie%2)?amp*0.4:-amp*0.4);
                                                        E.push([ux*(sp+jag)+vx2*lv,uy*(sp+jag)+vy2*lv]);
                                                        var fl=flap*(0.8+0.35*rumore(ie+j0*31+9));
                                                        F.push([ux*(sp+jag+fl)+vx2*lv,uy*(sp+jag+fl)+vy2*lv]);
                                                    }
                                                    var lontano=2*Ld+Math.abs(pmax),pa=E.map(function(p){return pt(p[0],p[1]);});
                                                    pa.push(pt(E[M][0]+ux*lontano,E[M][1]+uy*lontano),pt(E[0][0]+ux*lontano,E[0][1]+uy*lontano));
                                                    var cs='polygon('+pa.join(',')+')';
                                                    A.sec.style.clipPath=cs;A.sec.style.webkitClipPath=cs;
                                                    var dpa='M'+E.map(function(p){return p[0].toFixed(1)+' '+p[1].toFixed(1);}).join('L');
                                                    for(var jf=M;jf>=0;jf--){dpa+='L'+F[jf][0].toFixed(1)+' '+F[jf][1].toFixed(1);}
                                                    strSvg.setAttribute('viewBox','0 0 '+W+' '+H);
                                                    strCarta.setAttribute('d',dpa+'Z');
                                                    strSvg.style.opacity='1';
                                                }
                                            }else if(rullo){
                                                /* il rullo passa e la pagina dopo compare solo dove è passato, col bordo d'inchiostro irregolare */
                                                var tr2=liscio((g-0.08)/0.84),orizz=(dn==='destra')||(dn==='sinistra'),Dd=orizz?W:H,ed=tr2*Dd;
                                                var rt=Math.max(40,Math.min(96,Dd*0.07)),passi=24,pr=[];
                                                B.sec.style.zIndex='2';A.sec.style.zIndex='1';
                                                if(tr2<=0){B.sec.style.visibility='hidden';rulloEl.style.opacity='0';}
                                                else if(tr2>=1){A.sec.style.visibility='hidden';rulloEl.style.opacity='0';}
                                                else{
                                                    for(var ir=0;ir<=passi;ir++){
                                                        var lr=ir/passi*(orizz?H:W),jr=(rumore(ir+j0*17)-0.5)*7;
                                                        if(dn==='destra'){pr.push(pt(W-ed+jr,lr));}
                                                        else if(dn==='sinistra'){pr.push(pt(ed+jr,lr));}
                                                        else if(dn==='sotto'){pr.push(pt(lr,H-ed+jr));}
                                                        else{pr.push(pt(lr,ed+jr));}
                                                    }
                                                    if(dn==='destra'){pr.push(pt(W+4,H+4),pt(W+4,-4));}
                                                    else if(dn==='sinistra'){pr.push(pt(-4,H+4),pt(-4,-4));}
                                                    else if(dn==='sotto'){pr.push(pt(W+4,H+4),pt(-4,H+4));}
                                                    else{pr.push(pt(W+4,-4),pt(-4,-4));}
                                                    var cr='polygon('+pr.join(',')+')';
                                                    B.sec.style.clipPath=cr;B.sec.style.webkitClipPath=cr;
                                                    rulloEl.classList.toggle('olo-h-cilindro-v',orizz);rulloEl.classList.toggle('olo-h-cilindro-o',!orizz);
                                                    rulloEl.style.setProperty('--olo-rullo',rt.toFixed(0)+'px');
                                                    var bordoR=(dn==='destra')?(W-ed):((dn==='sinistra')?ed:((dn==='sotto')?(H-ed):ed));
                                                    if(orizz){rulloEl.style.left=(bordoR-rt/2).toFixed(1)+'px';rulloEl.style.top='';}
                                                    else{rulloEl.style.top=(bordoR-rt/2).toFixed(1)+'px';rulloEl.style.left='';}
                                                    rulloEl.style.opacity='1';
                                                }
                                            }
                                        }
                                    }else if(percorso){
                                        var Wp=viewport.clientWidth,i0=Math.min(n-2,Math.floor(pos)),f=pos-i0;
                                        f=f*f*(3-2*f);
                                        var cx=px[i0]+(px[i0+1]-px[i0])*f,cy=py[i0]+(py[i0+1]-py[i0])*f;
                                        sections.forEach(function(item,i){
                                            item.sec.style.left=(px[i]*Wp)+'px';
                                            item.sec.style.top=(py[i]*viewH)+'px';
                                            item.sec.style.visibility=(Math.abs(i-pos)>1.5)?'hidden':'';
                                        });
                                        track.style.transform='translate3d('+(-cx*Wp).toFixed(1)+'px,'+(-cy*viewH).toFixed(1)+'px,0)';
                                    }else if(ruota){
                                        var Wr=viewport.clientWidth,ar=Math.abs(gradi)*Math.PI/180;
                                        var Rr=Math.max(viewH*1.2,(Wr*0.6)/Math.sin(ar/2));
                                        var orig='50% '+(viewH/2+Rr).toFixed(1)+'px';
                                        track.style.transformOrigin=orig;
                                        sections.forEach(function(item,i){
                                            item.sec.style.transformOrigin=orig;
                                            item.sec.style.transform='rotate('+(i*gradi)+'deg)';
                                            item.sec.style.visibility=(Math.abs(i-pos)>1.6)?'hidden':'';
                                        });
                                        track.style.transform='rotate('+(-pos*gradi).toFixed(3)+'deg)';
                                    }else{
                                        track.style.transform='translateX('+ (-p*maxShift) +'%)';
                                    }
                                    group.style.setProperty('--olo-hp',p.toFixed(4));
                                    sections.forEach(function(item,i){
                                        var pp=1-Math.min(1,Math.abs(pos-i));
                                        item.sec.style.setProperty('--olo-pp',pp.toFixed(4));
                                    });
                                    var active=Math.round(pos);
                                    if(group._oloActive!==active){
                                        group._oloActive=active;
                                        group.dataset.oloActive=active;
                                        try{window.dispatchEvent(new CustomEvent('olo:hgroup',{detail:{group:group,index:active,count:n,progress:p}}));}catch(e){}
                                    }
                                    ticking=false;
                                });}
                            }
                            window.addEventListener('scroll',onScroll,{passive:true});
                            onScroll();
                        });
                        /* Arrivo da un'ALTRA pagina con #anchor dentro un gruppo
                           (es. pallini header in modalità link): il salto nativo del
                           browser avviene prima del raggruppamento e atterra male —
                           qui si corregge sulla posizione calcolata della fermata. */
                        if(location.hash&&!window.__oloHHashDone){
                            var ht=document.getElementById(location.hash.slice(1));
                            var hg=ht?ht.closest('.olo-h-group'):null;
                            if(hg){
                                window.__oloHHashDone=true;
                                var htrk=hg.querySelector('.olo-h-track');
                                var hsecs=htrk?Array.prototype.slice.call(htrk.children):[];
                                var hidx=-1;
                                for(var hi=0;hi<hsecs.length;hi++){
                                    if(hsecs[hi]===ht||hsecs[hi].contains(ht)){hidx=hi;break;}
                                }
                                if(hidx>=0){
                                    var hst=parseInt(hg.dataset.stickyTop)||0;
                                    var hgTop=hg.getBoundingClientRect().top+window.scrollY;
                                    var htr=hg.offsetHeight-(window.innerHeight-hst);
                                    var hcnt=hsecs.length;
                                    window.scrollTo({top:Math.round(hgTop+(hcnt>1?htr*(hidx/(hcnt-1)):0)),behavior:'instant'});
                                }
                            }
                        }
                        /* Link ad anchor dentro sezioni raggruppate: l'anchor sta nel
                           track traslato, lo scroll nativo del browser porterebbe solo
                           all'inizio del gruppo. Qui il click viene rimappato sulla
                           posizione verticale della fermata corrispondente. */
                        if(!window.__oloHAnchorJump){
                            window.__oloHAnchorJump=true;
                            document.addEventListener('click',function(ev){
                                var a=ev.target.closest?ev.target.closest('a[href*="#"]'):null;
                                if(!a)return;
                                var hash=a.hash||'';
                                if(!hash||hash==='#')return;
                                var target=document.getElementById(hash.slice(1));
                                if(!target)return;
                                var grp=target.closest('.olo-h-group');
                                if(!grp)return;
                                var trk=grp.querySelector('.olo-h-track');
                                if(!trk)return;
                                var secs=Array.prototype.slice.call(trk.children);
                                var idx=-1;
                                for(var i=0;i<secs.length;i++){
                                    if(secs[i]===target||secs[i].contains(target)){idx=i;break;}
                                }
                                if(idx<0)return;
                                ev.preventDefault();
                                var st=parseInt(grp.dataset.stickyTop)||0;
                                var gTop=grp.getBoundingClientRect().top+window.scrollY;
                                var tr=grp.offsetHeight-(window.innerHeight-st);
                                var cnt=secs.length;
                                window.scrollTo({top:Math.round(gTop+(cnt>1?tr*(idx/(cnt-1)):0)),behavior:'smooth'});
                            });
                        }
                    }
                    <?php endif; ?>
                    function initAll(){
                        <?php if ( $has_any_sticky_v ) : ?>initReveal();<?php endif; ?>
                        <?php if ( $has_any_sticky_h ) : ?>initHGroups();<?php endif; ?>
                    }
                    if(document.readyState==='loading'){document.addEventListener('DOMContentLoaded',initAll)}
                    else{initAll()}
                    window.addEventListener('load',initAll);
                    <?php if ( $has_any_sticky_h ) : ?>
                    /* Pagina caricata sotto i 960px e poi allargata (rotazione tablet,
                       resize finestra): il raggruppamento è idempotente (oloHDone),
                       si può fare in ritardo. Il percorso inverso (smontare il gruppo)
                       richiederebbe un reload: caso raro, degradazione accettabile. */
                    (function(){
                        var mq=window.matchMedia('(min-width: 960px)');
                        var onCh=function(e){if(e.matches)initHGroups();};
                        if(mq.addEventListener){mq.addEventListener('change',onCh);}
                        else if(mq.addListener){mq.addListener(onCh);}
                    })();
                    <?php endif; ?>
                })();
                </script>
            <?php endif; ?>
            <?php self::accoda_script_runtime(); ?>
            <?php if ( $has_any_snap ) : ?>
            <script>
            (function(){
              var sections = document.querySelectorAll('[data-olo-snap-section]');
              if (!sections.length) return;

              /* Apply scroll-snap-type to the scroll container (html element) */
              var html = document.documentElement;
              html.style.scrollSnapType = 'y proximity';
              html.style.overflowY = 'scroll';
              html.style.height = '100vh';

              /* Make header/footer reachable — give snap-align to non-snap siblings */
              var header = document.querySelector('.olo-header-wrap');
              if (header) { header.style.scrollSnapAlign = 'start'; }
              var footer = document.querySelector('.olo-footer-wrap');
              if (footer) { footer.style.scrollSnapAlign = 'end'; }

              /* Build dots navigation */
              var dotColor = sections[0].dataset.snapDotColor || '#ffffff';
              var dotActive = sections[0].dataset.snapDotActive || '';
              var dotPos = sections[0].dataset.snapDotPos || 'right';

              var nav = document.createElement('div');
              nav.className = 'olo-snap-dots';
              nav.setAttribute('aria-label', 'Navigazione sezioni');
              nav.style.cssText = 'position:fixed;top:50%;transform:translateY(-50%);z-index:9990;display:flex;flex-direction:column;gap:12px;padding:8px;' + dotPos + ':16px';

              var dots = [];
              sections.forEach(function(sec, i) {
                var dot = document.createElement('button');
                dot.type = 'button';
                dot.setAttribute('aria-label', 'Vai alla sezione ' + (i + 1));
                dot.style.cssText = 'width:12px;height:12px;border-radius:50%;border:2px solid ' + dotColor + ';background:transparent;cursor:pointer;padding:0;transition:background 0.3s,transform 0.3s;outline:none';
                dot.addEventListener('click', function() {
                  sec.scrollIntoView({ behavior: 'smooth' });
                });
                nav.appendChild(dot);
                dots.push(dot);
              });

              document.body.appendChild(nav);

              /* IntersectionObserver to highlight active dot */
              var activeIdx = 0;
              function setActive(idx) {
                if (idx === activeIdx) {
                  if (dots[idx]) {
                    /* ensure first load paints correctly */
                  }
                }
                activeIdx = idx;
                dots.forEach(function(d, j) {
                  if (j === idx) {
                    d.style.background = dotActive || dotColor;
                    d.style.borderColor = dotActive || dotColor;
                    d.style.transform = 'scale(1.3)';
                  } else {
                    d.style.background = 'transparent';
                    d.style.borderColor = dotColor;
                    d.style.transform = 'scale(1)';
                  }
                });
              }
              setActive(0);

              var obs = new IntersectionObserver(function(entries) {
                entries.forEach(function(e) {
                  if (e.isIntersecting) {
                    if (e.intersectionRatio >= 0.5) {
                      var idx = Array.prototype.indexOf.call(sections, e.target);
                      if (idx >= 0) setActive(idx);
                    }
                  }
                });
              }, { threshold: 0.5 });

              sections.forEach(function(sec) { obs.observe(sec); });
            })();
            </script>
            <?php endif; ?>
        </div>
        <?php

        // Signal that Olobuild frontend content was rendered (used by a11y scripts)
        do_action( 'olobuild_frontend_rendered', $id );

        $html = ob_get_clean();

        // Post-process: add srcset to images missing it
        $html = $this->add_srcset_to_images( $html );

        return $html;
    }

    /**
     * Post-process HTML: find <img> tags without srcset and add it
     * by resolving the attachment ID from the src URL.
     */
    private function add_srcset_to_images( $html ) {
        if ( ! str_contains( $html, '<img' ) ) {
            return $html;
        }

        return preg_replace_callback( '/<img\b([^>]*?)\/?\s*>/i', function ( $match ) {
            $tag = $match[0];

            // Skip if already has srcset
            if ( stripos( $tag, 'srcset=' ) !== false ) {
                return $tag;
            }

            // Extract src
            if ( ! preg_match( '/\bsrc=["\']([^"\']+)["\']/i', $tag, $src_m ) ) {
                return $tag;
            }

            $src = $src_m[1];

            // Only process local uploads
            if ( ! str_contains( $src, '/wp-content/uploads/' ) ) {
                return $tag;
            }

            $att_id = attachment_url_to_postid( $src );
            if ( ! $att_id ) {
                return $tag;
            }

            $srcset = wp_get_attachment_image_srcset( $att_id, 'full' );
            if ( ! $srcset ) {
                return $tag;
            }

            $sizes = wp_get_attachment_image_sizes( $att_id, 'full' ) ?: '(max-width: 480px) 100vw, (max-width: 768px) 100vw, (max-width: 1200px) 50vw, 33vw';

            // Add width/height if missing
            $extra = '';
            if ( stripos( $tag, 'width=' ) === false ) {
                $meta = wp_get_attachment_metadata( $att_id );
                if ( ! empty( $meta['width'] ) ) {
                    $extra .= ' width="' . intval( $meta['width'] ) . '" height="' . intval( $meta['height'] ) . '"';
                }
            }

            // Insert srcset before closing
            $insert = ' srcset="' . esc_attr( $srcset ) . '" sizes="' . esc_attr( $sizes ) . '"' . $extra;

            return str_replace( '<img', '<img' . $insert, $tag );
        }, $html );
    }

    /**
     * Gli script di servizio della pagina (ingressi, tile pigre, ancore, tilt, giroscopio, torcia, pennellata…)
     * UNA volta per pagina. Prima uscivano interi a ogni template disegnato (pagina, testata, pannelli del Mega Menu,
     * piè): sulla home di olotheme.com cinque copie, circa 250 KB di HTML e cinque compilazioni dello stesso
     * JavaScript (GTmetrix, 22 nov 2026). In una pagina normale vanno nel piè (wp_footer, priorità 20); se si sta già
     * disegnando il piè escono lì, una volta; nelle risposte REST e AJAX (anteprima del builder) restano in linea a
     * ogni template, come prima. Si leggono da soli il DOM (DOMContentLoaded o subito): nel piè lo trovano già intero.
     */
    public static function accoda_script_runtime() {
        static $accodato = false;
        if ( wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
            self::stampa_script_runtime();
            return;
        }
        if ( $accodato ) {
            return;
        }
        $accodato = true;
        if ( doing_action( 'wp_footer' ) || did_action( 'wp_footer' ) ) {
            self::stampa_script_runtime();
            return;
        }
        add_action( 'wp_footer', [ __CLASS__, 'stampa_script_runtime' ], 20 );
    }

    /** Il testo degli script di servizio (vedi accoda_script_runtime). */
    public static function stampa_script_runtime() {
        ?>
            <script>
            (function(){
              if(window.__oloEntranceInit) return;
              window.__oloEntranceInit = true;
              /* Animazione d'ingresso: parte quando la tile ENTRA nello schermo. Il PHP la manda già con
                 olo-visible (senza script niente resta nascosto); qui una tile ancora sotto lo schermo torna
                 in attesa (olo-in-attesa, invisibile) e si anima quando ci arriva. Prima partiva al
                 caricamento o al montaggio a richiesta, 200px prima di vedersi: finiva fuori vista. Le tile
                 già sullo schermo all'apertura non si toccano. Niente doppia e commerciale: WordPress la
                 rovina negli script in linea. */
              var SEL = '[class*="olo-entrance-"]';
              var ridotto = false;
              try { ridotto = window.matchMedia('(prefers-reduced-motion: reduce)').matches; } catch(_){}
              var obs = null;
              /* Stagger figli: il contenitore resta fermo e ogni figlio entra con la STESSA animazione, uno dopo
                 l'altro (frontend.css: olo-stagger-attivo, olo-stagger-figlio, olo-sf-via). Prima il ritardo finiva
                 sui figli, che non avevano nessuna animazione, e si muoveva il contenitore intero: tutto insieme.
                 Figli = per una tile le sue voci (foto, schede, righe dell'elenco); per sezione, riga e colonna i
                 figli veri, saltando i contenitori con un solo figlio e i livelli di sfondo in posizione assoluta. */
              var VOCI = '[uk-grid] > *, .uk-slider-items > *, .uk-accordion > li, .uk-list > li, .olo-tl-item, .olo-postgrid-item, .olo-gal-item, .olo-car-slide, .olo-pl-item, .olo-test-card';
              function figliDi(el){
                if(el.classList.contains('olo-frontend-tile')) return Array.prototype.slice.call(el.querySelectorAll(VOCI));
                var nodo = el;
                for(var giro = 0; giro < 5; giro++){
                  var f = Array.prototype.filter.call(nodo.children, function(c){
                    if(/^(STYLE|SCRIPT|TEMPLATE|NOSCRIPT|LINK)$/.test(c.tagName)) return false;
                    var cs = getComputedStyle(c);
                    if(cs.display === 'none') return false;
                    return cs.position !== 'absolute' ? cs.position !== 'fixed' : false;
                  });
                  if(f.length !== 1) return f;
                  if(f[0].classList.contains('olo-frontend-tile')) return f;
                  nodo = f[0];
                }
                return [];
              }
              function ms(v){ v = String(v || '0'); var n = parseFloat(v) || 0; return v.indexOf('ms') > -1 ? n : n * 1000; }
              /* Lettura e scrittura separate (22 nov 2026): leggiStagger legge soltanto, applicaStagger scrive
                 soltanto, così prepara() legge tutte le tile e poi scrive. Prima si alternavano e ogni lettura
                 dopo una scrittura rifaceva l'impaginazione della pagina intera (sulla home di olotheme.com
                 170 ms di lavoro bloccante a ogni apertura, col processore di un telefono). */
              function leggiStagger(el){
                if(el._oloFigli) return null;
                var cs = getComputedStyle(el);
                var nome = String(cs.animationName || '').split(',')[0].trim();
                if(nome.indexOf('olo-fx-') !== 0) return null;
                // un figlio con un ingresso suo continua a usare quello
                var figli = figliDi(el).filter(function(c){ return !/(^|\s)olo-entrance-/.test(c.className); });
                if(figli.length < 2) return null;
                return { figli: figli, nome: nome, passo: parseInt(cs.getPropertyValue('--olo-stagger-delay')) || 100,
                  dur: String(cs.animationDuration).split(',')[0].trim(),
                  curva: String(cs.animationTimingFunction).split(/,(?![^(]*\))/)[0].trim(),
                  base: ms(String(cs.animationDelay).split(',')[0]) };
              }
              function applicaStagger(el, s){
                if(!s || el._oloFigli) return;
                s.figli.forEach(function(c, i){
                  c.classList.add('olo-stagger-figlio');
                  c.style.setProperty('--olo-sf-anim', s.nome + ' ' + s.dur + ' ' + s.curva + ' ' + Math.round(s.base + i * s.passo) + 'ms');
                });
                el._oloFigli = s.figli;
                el.classList.add('olo-stagger-attivo');
              }
              function preparaStagger(el){ applicaStagger(el, leggiStagger(el)); }
              var giroIniziale = true;
              function entra(el){
                if(el._oloFigli){ el._oloFigli.forEach(function(c){ c.classList.add('olo-sf-via'); }); }
                // Insieme, nello stesso istante: con fill-mode both la posa di partenza vale subito,
                // anche durante il ritardo (nessun lampo della tile ferma prima dell'animazione)
                el.classList.add('olo-visible');
                el.classList.remove('olo-in-attesa');
              }
              if(!ridotto){
                if('IntersectionObserver' in window){
                  obs = new IntersectionObserver(function(entries){
                    entries.forEach(function(e){
                      if(e.isIntersecting){
                        obs.unobserve(e.target);
                        entra(e.target);
                      }
                    });
                  }, { rootMargin: '0px 0px -12% 0px', threshold: 0 });
                }
              }
              function prepara(radice){
                if(!radice) return;
                var els = [];
                if(radice.matches){ if(radice.matches(SEL)) els.push(radice); }
                if(radice.querySelectorAll){ radice.querySelectorAll(SEL).forEach(function(el){ els.push(el); }); }
                if(!els.length) return;
                if(!obs){
                  els.forEach(function(el){ el.classList.add('olo-visible'); el.classList.remove('olo-in-attesa'); });
                  return;
                }
                var vh = window.innerHeight || document.documentElement.clientHeight;
                /* All'apertura della pagina ciò che è già sullo schermo entra SUBITO, con la sua animazione
                   intera e senza cascata (utente, 22 nov 2026): la cascata la prepara questo script, che arriva
                   dopo il caricamento, e le colonne già visibili ripartivano da capo; il titolo dell'apertura
                   compariva per ultimo (LCP 2,4 s invece di 0,8). La cascata resta per ciò che entra scorrendo,
                   per le tile montate a richiesta e nel canvas del builder (una pagina dentro un iframe), dove
                   la si guarda mentre la si imposta. */
                var subito = false;
                if(giroIniziale){
                  if(radice === document){
                    giroIniziale = false;
                    subito = window.self === window.top;
                  }
                }
                // 1) SOLO letture, per tutte le tile del lotto: una sola impaginazione
                var lotto = [];
                els.forEach(function(el){
                  if(el.dataset.oloIngresso) return;
                  // prima di metterlo in attesa: l'animazione del contenitore si legge mentre ce l'ha ancora
                  var st = el.classList.contains('olo-stagger-parent') ? leggiStagger(el) : null;
                  // sotto la zona visibile: in attesa (una tile nascosta, alta 0, non si tocca)
                  var r = el.getBoundingClientRect();
                  lotto.push({ el: el, st: st, sotto: r.height > 0 ? r.top > vh * 0.88 : false });
                });
                // 2) SOLO scritture
                lotto.forEach(function(x){
                  var el = x.el;
                  el.dataset.oloIngresso = '1';
                  if(x.sotto){ applicaStagger(el, x.st); } else if(!subito){ applicaStagger(el, x.st); }
                  if(x.sotto){
                    el.classList.remove('olo-visible');
                    el.classList.add('olo-in-attesa');
                  }
                  // già sullo schermo: i figli partono subito, uno dopo l'altro
                  if(el._oloFigli){ if(!el.classList.contains('olo-in-attesa')) entra(el); }
                  obs.observe(el);
                });
              }
              // Finito l'ingresso si toglie l'animazione (frontend.css, olo-ingresso-finito): la posa
              // finale restava un transform e trasformava la riga nel riferimento dei figli assoluti.
              document.addEventListener('animationend', function(e){
                var el = e.target;
                if(!el || !el.classList || String(e.animationName || '').indexOf('olo-fx-') !== 0) return;
                if(el.classList.contains('olo-visible')) el.classList.add('olo-ingresso-finito');
                else if(el.classList.contains('olo-sf-via')) el.classList.add('olo-ingresso-finito');
              }, true);
              // Tile montate a richiesta (il loro HTML arriva da un template quando ci si avvicina)
              document.addEventListener('olo:lazy-hydrated', function(ev){
                if(ev.detail){ prepara(ev.detail.target); }
              });
              // Anteprima del builder: a ogni modifica l'iframe-bridge rimette l'HTML resa dal PHP e lo annuncia.
              // I nodi nuovi si preparano come al caricamento (lo stagger si vede mentre lo si imposta).
              document.addEventListener('olo:iframe-render', function(){ prepara(document); });
              if(document.readyState === 'loading'){
                document.addEventListener('DOMContentLoaded', function(){ prepara(document); });
              } else {
                prepara(document);
              }
            })();
            </script>
            <script>
            (function(){
              var lazys = document.querySelectorAll('[data-olo-lazy]');
              if(!lazys.length) return;
              function hydrate(target){
                // ":scope > template" matcha SOLO il template figlio DIRETTO.
                // Senza :scope, il querySelector pescherebbe template di
                // data-olo-lazy ANNIDATI (es. widget dentro switcher), inserendo
                // il loro content nel data-olo-lazy padre sbagliato.
                var tpl = target.querySelector(':scope > template');
                if(!tpl) return;
                var ph = target.querySelector('.olo-lazy-ph');
                if(ph) ph.remove();
                var frag = document.importNode(tpl.content, true);
                var scripts = frag.querySelectorAll('script');
                var pending = [];
                scripts.forEach(function(s){ pending.push(s); });
                pending.forEach(function(s){ s.parentNode.removeChild(s); });
                target.appendChild(frag);
                tpl.remove();
                // Riosserva i data-olo-lazy ANNIDATI appena introdotti.
                // L'observer iniziale non li conosceva (erano dentro <template>),
                // quindi senza questo step restano svuoti per sempre.
                target.querySelectorAll('[data-olo-lazy]').forEach(function(nested){
                  if (!nested.dataset.oloLazyObserved) {
                    nested.dataset.oloLazyObserved = '1';
                    obs.observe(nested);
                  }
                });
                // Re-init UIkit components sui nuovi elementi (es. switcher, tab, slider...)
                // — UIkit usa MutationObserver ma a volte salta gli inserimenti via importNode/template.
                // Stesso pattern del builder iframe-bridge.js::reinitUIkit().
                if (window.UIkit && typeof window.UIkit.update === 'function') {
                  try {
                    var ukNames = ['slider','slideshow','lightbox','grid','scrollspy','accordion','tab','switcher','countdown','filter','parallax','sticky','navbar','drop','dropdown'];
                    ukNames.forEach(function(name){
                      target.querySelectorAll('[uk-' + name + '],[data-uk-' + name + ']').forEach(function(el){
                        try { if (UIkit[name]) UIkit[name](el); } catch(_){}
                      });
                    });
                    UIkit.update(target);
                  } catch(_){}
                }
                (function runScripts(list, parent){
                  if(!list.length) return;
                  var old = list.shift();
                  var ns = document.createElement('script');
                  Array.from(old.attributes).forEach(function(a){ ns.setAttribute(a.name, a.value); });
                  if(old.src){
                    ns.onload = ns.onerror = function(){ runScripts(list, parent); };
                    parent.appendChild(ns);
                  } else {
                    ns.textContent = old.textContent;
                    parent.appendChild(ns);
                    runScripts(list, parent);
                  }
                })(pending, target);
                // Le tile appena nate dal <template>: gli script che partono al caricamento
                // della pagina (Pro Slider, Post Grid, Viewer 360, PDF) ascoltano l'evento e
                // avviano le istanze nuove; gli SDK di Facebook, X e Instagram, già caricati,
                // rileggono la parte nuova. Niente && (WordPress lo rovina negli script in linea).
                try { document.dispatchEvent(new CustomEvent('olo:lazy-hydrated', { detail: { target: target } })); } catch(_){}
                try { if (window.FB) { if (window.FB.XFBML) { window.FB.XFBML.parse(target); } } } catch(_){}
                try { if (window.twttr) { if (window.twttr.widgets) { window.twttr.widgets.load(target); } } } catch(_){}
                try { if (window.instgrm) { if (window.instgrm.Embeds) { window.instgrm.Embeds.process(); } } } catch(_){}
              }
              var obs = new IntersectionObserver(function(entries){
                entries.forEach(function(e){
                  if(e.isIntersecting){
                    hydrate(e.target);
                    obs.unobserve(e.target);
                  }
                });
              }, {rootMargin: '200px'});
              lazys.forEach(function(el){ obs.observe(el); });
              /* I passaggi fra le sezioni (21 nov 2026) misurano le loro sezioni prima di raggrupparle: chiedono di
                 disegnare subito le tile pigre che ci stanno dentro, altrimenti misurerebbero i segnaposto da 50px e
                 poi, cresciute, le tile verrebbero tagliate dal pannello. */
              window.oloIdrata = function(root){
                if(!root) return;
                for(var giro = 0; giro < 4; giro++){
                  var fatte = 0;
                  root.querySelectorAll('[data-olo-lazy]').forEach(function(el){
                    if(el.querySelector(':scope > template')){ hydrate(el); obs.unobserve(el); fatte++; }
                  });
                  if(!fatte) break;
                }
              };
              /* Salti a un'ancora della stessa pagina (#sezione). Il browser calcola il
                 punto d'arrivo coi segnaposto da 50px ancora al posto delle tile: appena
                 arrivati, quelle rimaste sopra si idratano, crescono e spingono giu' il
                 bersaglio, e si atterra nel punto sbagliato. Prima si idrata tutto cio'
                 che sta sopra il bersaglio (e il bersaglio stesso), poi si scorre tenendo
                 conto dell'header fisso. Restano al loro gestore i link di UIkit (finestre,
                 schede, interruttori) e le sezioni raggruppate in orizzontale. */
              function idrataFinoA(target){
                for(var giro = 0; giro < 4; giro++){
                  var t = target.getBoundingClientRect().top;
                  var lista = [];
                  document.querySelectorAll('[data-olo-lazy]').forEach(function(el){
                    if(!el.querySelector(':scope > template')) return;
                    if(target.contains(el) || el.contains(target) || el.getBoundingClientRect().top <= t){ lista.push(el); }
                  });
                  if(!lista.length) return;
                  lista.forEach(function(el){ hydrate(el); obs.unobserve(el); });
                }
              }
              function altezzaTesta(){
                var h = 0;
                var pila = document.elementsFromPoint(Math.round(window.innerWidth / 2), 2);
                for(var i = 0; i < pila.length; i++){
                  var e = pila[i];
                  while(e){
                    if(e === document.body) break;
                    var p = getComputedStyle(e).position;
                    if(p === 'fixed' || p === 'sticky'){
                      var r = e.getBoundingClientRect();
                      if(r.top <= 2){ if(r.bottom < window.innerHeight * 0.4){ if(r.bottom > h) h = r.bottom; } }
                      break;
                    }
                    e = e.parentElement;
                  }
                }
                return h;
              }
              function vaiA(target, liscio){
                idrataFinoA(target);
                function distanza(){ return Math.max(altezzaTesta(), parseFloat(getComputedStyle(target).scrollMarginTop) || 0); }
                function posa(come){
                  var y = target.getBoundingClientRect().top + window.scrollY - distanza();
                  window.scrollTo({ top: Math.max(0, Math.round(y)), behavior: come });
                }
                function scarto(){ return Math.abs(target.getBoundingClientRect().top - distanza()); }
                /* Le griglie UIkit e le immagini appena idratate si assestano nei fotogrammi
                   successivi: si parte dopo due fotogrammi e, finito lo scorrimento, se il
                   bersaglio si e' spostato si corregge (non se intanto si scorre da se'). */
                var annullato = false;
                function annulla(){ annullato = true; }
                window.addEventListener('wheel', annulla, { once: true, passive: true });
                window.addEventListener('touchstart', annulla, { once: true, passive: true });
                window.addEventListener('keydown', annulla, { once: true });
                requestAnimationFrame(function(){ requestAnimationFrame(function(){
                  posa(liscio ? 'smooth' : 'auto');
                  var fatto = false;
                  function correggi(){
                    if(fatto) return;
                    fatto = true;
                    if(annullato) return;
                    if(scarto() > 2) posa('auto');
                    setTimeout(function(){ if(!annullato){ if(scarto() > 2) posa('auto'); } }, 400);
                  }
                  if('onscrollend' in window){ window.addEventListener('scrollend', correggi, { once: true }); }
                  setTimeout(correggi, liscio ? 1500 : 120);
                }); });
              }
              /* Per i link che fermano il clic da soli (le ancore nel pannello del Megamenu sul telefono,
                 6 dic 2026): con scrollIntoView arrivavano prima che le tile sopra crescessero e si
                 fermavano sezioni prima. */
              window.oloVaiA = function(target, liscio){ if(target) vaiA(target, liscio !== false); };
              function bersaglioDi(hash){
                if(!hash) return null;
                if(hash === '#') return null;
                var t = null;
                try { t = document.getElementById(decodeURIComponent(hash.slice(1))); } catch(_){ return null; }
                if(!t) return null;
                if(t.closest('.olo-h-group')) return null;
                if(getComputedStyle(t).position === 'fixed') return null;
                return t;
              }
              document.addEventListener('click', function(ev){
                if(ev.defaultPrevented) return;
                var a = ev.target.closest ? ev.target.closest('a[href*="#"]') : null;
                if(!a) return;
                if(a.pathname !== location.pathname) return;
                if(a.host !== location.host) return;
                if(a.hasAttribute('uk-toggle') || a.hasAttribute('data-uk-toggle') || a.hasAttribute('uk-scroll') || a.hasAttribute('aria-controls')) return;
                if(a.closest('.uk-tab, .uk-subnav, .uk-switcher, [uk-tab], [uk-switcher], [uk-accordion]')) return;
                var target = bersaglioDi(a.hash);
                if(!target) return;
                ev.preventDefault();
                vaiA(target, true);
                if(location.hash !== a.hash){ try { history.pushState(null, '', a.hash); } catch(_){} }
              });
              if(location.hash){
                var arrivo = function(){ var t = bersaglioDi(location.hash); if(t) vaiA(t, false); };
                requestAnimationFrame(arrivo);
                window.addEventListener('load', arrivo);
              }
              /* Salti lunghi (trascinamento scrollbar, anchor): i blocchi lazy rimasti
                 SOPRA il viewport non intersecano mai l'observer → resterebbero
                 collassati a 50px, spostando tutto il layout sotto (atterraggi
                 sbagliati, sticky/pin che non agganciano). Allo scroll, idrata
                 subito tutto ciò che è già stato superato. */
              var jtk = false;
              window.addEventListener('scroll', function(){
                if(jtk) return; jtk = true;
                requestAnimationFrame(function(){
                  jtk = false;
                  document.querySelectorAll('[data-olo-lazy]').forEach(function(el){
                    if(!el.querySelector(':scope > template')) return;
                    if(el.getBoundingClientRect().bottom < 0){
                      hydrate(el);
                      obs.unobserve(el);
                    }
                  });
                });
              }, {passive: true});
            })();
            </script>
            <script>
            (function(){
              if(!window.matchMedia('(min-width:960px)').matches) return;
              /* Tilt "per item": [data-olo-tilt-items] sul wrapper (gallerie, griglie)
                 propaga l'attributo a foto e video interni, che entrano nella raccolta
                 sottostante come qualsiasi altro elemento tilt. */
              document.querySelectorAll('[data-olo-tilt-items]').forEach(function(host){
                var v = host.getAttribute('data-olo-tilt-items') || '15';
                host.querySelectorAll('img, video').forEach(function(it){
                  if(!it.hasAttribute('data-olo-tilt')) it.setAttribute('data-olo-tilt', v);
                });
              });
              var tilts = document.querySelectorAll('[data-olo-tilt]');
              var tracks = document.querySelectorAll('[data-olo-track]');
              if(!tilts.length){ if(!tracks.length) return; }
              tilts.forEach(function(el){
                el.style.willChange = 'transform';
                el.style.transition = 'transform 0.15s ease-out';
              });
              tracks.forEach(function(el){
                el.style.willChange = 'transform';
                el.style.transition = 'transform 0.2s ease-out';
              });
              document.addEventListener('mousemove', function(e){
                tilts.forEach(function(el){
                  if(el.__oloGyro) return; /* sui tablet touch col giroscopio acceso lo guida il giroscopio */
                  var rect = el.getBoundingClientRect();
                  var cx = rect.left + rect.width / 2;
                  var cy = rect.top + rect.height / 2;
                  var dx = e.clientX - cx;
                  var dy = e.clientY - cy;
                  if(Math.abs(dx) > rect.width / 2 + 50) return;
                  if(Math.abs(dy) > rect.height / 2 + 50) return;
                  var intensity = parseInt(el.dataset.oloTilt) || 15;
                  var rx = -(dy / (rect.height / 2)) * intensity;
                  var ry = (dx / (rect.width / 2)) * intensity;
                  rx = Math.max(-intensity, Math.min(intensity, rx));
                  ry = Math.max(-intensity, Math.min(intensity, ry));
                  el.style.transform = 'perspective(1000px) rotateX(' + rx + 'deg) rotateY(' + ry + 'deg)';
                });
                tracks.forEach(function(el){
                  var rect = el.getBoundingClientRect();
                  var cx = rect.left + rect.width / 2;
                  var cy = rect.top + rect.height / 2;
                  var dx = e.clientX - cx;
                  var dy = e.clientY - cy;
                  var speed = parseInt(el.dataset.oloTrack) || 3;
                  /* Clamp a ±speed*10px: senza limite, su elementi piccoli con mouse
                     lontano lo spostamento esplodeva a centinaia di px. */
                  var max = speed * 10;
                  var tx = Math.max(-max, Math.min(max, (dx / rect.width) * max));
                  var ty = Math.max(-max, Math.min(max, (dy / rect.height) * max));
                  el.style.transform = 'translate(' + tx + 'px, ' + ty + 'px)';
                });
              });
              document.addEventListener('mouseleave', function(){
                tilts.forEach(function(el){ if(!el.__oloGyro) el.style.transform = 'none'; });
                tracks.forEach(function(el){ el.style.transform = 'none'; });
              });
              tilts.forEach(function(el){
                el.addEventListener('mouseleave', function(){ if(!el.__oloGyro) el.style.transform = 'none'; });
              });
            })();
            </script>
            <script>
            /* Tilt 3D col giroscopio (Effetti mouse → Tilt 3D → «Anche col giroscopio», data-olo-tilt-gyro = ampiezza in
               gradi): su telefoni e tablet l'elemento si inclina al CONTRARIO del dispositivo (telefono inclinato a
               sinistra, elemento inclinato a destra) e un'inclinazione forte lo muove molto: l'ampiezza piena arriva a
               25° di inclinazione. Il «giù» viene dalla gravità nel sistema dello schermo, continua anche col telefono
               dritto o in orizzontale (dove beta e gamma saltano di 180°); avanti/indietro si misura rispetto a come lo
               si tiene, con un riferimento che si adegua piano (~4 s). Fermo con la riduzione del movimento.
               L'ascolto parte SUBITO: dove gli eventi arrivano senza permesso (Android) si muove da sé. Anche Chrome
               ha DeviceOrientationEvent.requestPermission, ma consegna gli eventi lo stesso: aspettare il permesso
               lasciava la tessera ferma su Android. Il permesso si chiede al primo tocco sull'elemento (iPhone:
               Safari manda gli eventi solo dopo il sì). Lo script è stampato con ogni template della pagina: gira
               una volta sola, riprende gli elementi a DOMContentLoaded e quelli delle sezioni pigre appena idratate. */
            (function(){
              if(window.oloGiroscopio) return;
              if(!window.DeviceOrientationEvent) return;
              if(!window.matchMedia('(hover: none) and (pointer: coarse)').matches) return;
              if(window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
              window.oloGiroscopio = 1;
              var R = Math.PI / 180, lr = 0, fb = 0, base = null, letto = false, girando = false, stati = [];
              var chiede = typeof DeviceOrientationEvent.requestPermission === 'function';
              var io = ('IntersectionObserver' in window) ? new IntersectionObserver(function(voci){
                voci.forEach(function(v){ if(v.target.__oloGyroS) v.target.__oloGyroS.visto = v.isIntersecting; });
              }) : null;
              function permesso(){
                if(letto) return;
                try { DeviceOrientationEvent.requestPermission().catch(function(){}); } catch(_){}
              }
              function prendi(radice){
                if(!radice || !radice.querySelectorAll) return;
                radice.querySelectorAll('[data-olo-tilt-items][data-olo-tilt-gyro]').forEach(function(host){
                  var v = host.getAttribute('data-olo-tilt-gyro');
                  host.querySelectorAll('img, video').forEach(function(it){ it.setAttribute('data-olo-tilt-gyro', v); });
                });
                radice.querySelectorAll('[data-olo-tilt-gyro]').forEach(function(el){
                  if(el.__oloGyroS || el.hasAttribute('data-olo-tilt-items')) return;
                  var s = { el: el, max: parseInt(el.getAttribute('data-olo-tilt-gyro'), 10) || 12, rx: 0, ry: 0, visto: true };
                  el.__oloGyroS = s;
                  el.__oloGyro = true;
                  el.style.willChange = 'transform';
                  el.style.transition = 'none';
                  stati.push(s);
                  if(io) io.observe(el);
                  if(chiede) el.addEventListener('click', permesso);
                });
              }
              function angolo(){ var a = (screen.orientation ? screen.orientation.angle : window.orientation) || 0; return ((a % 360) + 360) % 360; }
              function leggi(e){
                if(e.beta == null || e.gamma == null) return;
                var b = e.beta * R, g = e.gamma * R;
                /* gravità nel sistema del dispositivo (x a destra, y verso l'alto, z verso chi guarda), poi in quello
                   dello schermo girato */
                var gx = Math.cos(b) * Math.sin(g), gy = -Math.sin(b), gz = -Math.cos(b) * Math.cos(g);
                var a = angolo(), sx = gx, sy = gy;
                if(a === 90){ sx = -gy; sy = gx; } else if(a === 180){ sx = -gx; sy = -gy; } else if(a === 270){ sx = gy; sy = -gx; }
                lr = Math.asin(Math.max(-1, Math.min(1, sx))) / R; /* positivo: bordo destro più in basso */
                var p = Math.atan2(-sy, -gz) / R;                  /* 0 piatto, 90 dritto */
                if(base === null){ base = p; }
                var d = ((p - base + 540) % 360) - 180;
                base += d * 0.004;
                fb = d;
                letto = true;
                if(!girando){ girando = true; requestAnimationFrame(giro); }
              }
              function giro(){
                stati.forEach(function(s){
                  if(!s.visto) return;
                  var k = s.max / 25;
                  var ty = Math.max(-s.max, Math.min(s.max, -lr * k));
                  var tx = Math.max(-s.max, Math.min(s.max, fb * k));
                  s.ry += (ty - s.ry) * 0.18;
                  s.rx += (tx - s.rx) * 0.18;
                  s.el.style.transform = 'perspective(1000px) rotateX(' + s.rx.toFixed(2) + 'deg) rotateY(' + s.ry.toFixed(2) + 'deg)';
                });
                requestAnimationFrame(giro);
              }
              window.addEventListener('deviceorientation', leggi);
              prendi(document);
              document.addEventListener('DOMContentLoaded', function(){ prendi(document); });
              document.addEventListener('olo:lazy-hydrated', function(e){ prendi(e.detail ? e.detail.target : document); });
            })();
            </script>
            <script>
            /* Torcia (Effetti mouse → Spotlight cursore): un disco segue il puntatore e inverte i colori sotto di
               sé. Ambito (cfg.scope): element = dentro l'elemento · section = in tutta la sezione che lo contiene ·
               page = su tutta la pagina (disco fisso nel body). Il colore, anche un token del tema, si risolve
               dove sta l'elemento: nel body i token del template non valgono. */
            (function(){
              /* Colore del disco con la sua trasparenza: un tema che chiede color-mix(… 28%, transparent)
                 vuole una luce al 28%. Prima l'alfa si perdeva e il disco era pieno: sul testo chiaro, in
                 modalità schermo, copriva tutto (Il Pozzo, Mezzanotte, Teatro Darsena). */
              function rgbDi(host, colore){
                var p = document.createElement('span');
                p.style.cssText = 'position:absolute;width:0;height:0;overflow:hidden;';
                p.style.color = colore;
                host.appendChild(p);
                var c = getComputedStyle(p).color || '';
                host.removeChild(p);
                var m = c.match(/rgba?\(\s*([\d.]+)[,\s]+([\d.]+)[,\s]+([\d.]+)(?:[,\s\/]+([\d.]+))?/);
                if(m) return { rgb: Math.round(+m[1]) + ',' + Math.round(+m[2]) + ',' + Math.round(+m[3]), a: m[4] != null ? +m[4] : 1 };
                // Chrome dà i color-mix() calcolati come color(srgb r g b / a) con valori da 0 a 1
                m = c.match(/color\(srgb\s+([\d.]+)\s+([\d.]+)\s+([\d.]+)(?:\s*\/\s*([\d.]+))?/);
                if(m) return { rgb: Math.round(m[1] * 255) + ',' + Math.round(m[2] * 255) + ',' + Math.round(m[3] * 255), a: m[4] != null ? +m[4] : 1 };
                return { rgb: '255,255,255', a: 1 };
              }
              function setup(host){
                if(host.dataset.oloSpotReady) return;
                var cfg; try { cfg = JSON.parse(host.dataset.oloSpotlight); } catch(e){ return; }
                host.dataset.oloSpotReady = '1';
                var scope = cfg.scope || 'element';
                var size = +cfg.size || 300, soft = (cfg.soft != null ? +cfg.soft : 40);
                var blend = cfg.blend || 'difference', ease = +cfg.ease || 0.22;
                var inner = Math.max(0, 100 - soft), half = size / 2;
                /* Falloff a curva: una rampa lineare verso transparent lascia un bordo
                   percepibile (Mach band) anche a morbidezza 100. Gli stop modulano
                   l'alpha del colore con coda dolce che arriva a 0 a derivata ~0. */
                function grad(col){
                  var C = function(a){ return 'rgba(' + col.rgb + ',' + (Math.round(a * col.a * 1000) / 1000) + ')'; };
                  var core = inner / 100;
                  var exp = 2.0 + (soft / 100) * 1.8;
                  var stops = C(1) + ' 0%';
                  for(var i = 1; i <= 10; i++){
                    var p = i / 10;
                    var a = p <= core ? 1 : Math.pow(1 - (p - core) / (1 - core), exp);
                    if(a < 0.004) a = 0;
                    stops += ', ' + C(+a.toFixed(3)) + ' ' + (p * 100).toFixed(1) + '%';
                  }
                  return 'radial-gradient(circle, ' + stops + ')';
                }
                // dove vive il disco e dove si ascolta il puntatore
                var zona = scope === 'section' ? (host.closest('section') || host) : host;
                var disc = null, tx = 0, ty = 0, cx = 0, cy = 0, running = false, inside = false;
                function build(){          // creazione lazy: solo al primo passaggio con mouse/pen
                  if(disc) return;
                  disc = document.createElement('div');
                  disc.setAttribute('aria-hidden', 'true');
                  var base = 'top:0;left:0;width:' + size + 'px;height:' + size + 'px;border-radius:50%;pointer-events:none;will-change:transform,opacity;opacity:0;transition:opacity .2s ease;background:' + grad(rgbDi(host, cfg.color || '#ffffff')) + ';mix-blend-mode:' + blend + ';';
                  if(scope === 'page'){
                    disc.style.cssText = 'position:fixed;z-index:99990;' + base;
                    document.body.appendChild(disc);
                    return;
                  }
                  if(getComputedStyle(zona).position === 'static') zona.style.position = 'relative';
                  zona.style.isolation = 'isolate';     // confina il mix-blend al contenuto della zona
                  if(zona === host){
                    host.style.overflow = 'hidden';
                    disc.style.cssText = 'position:absolute;z-index:99999;' + base;
                    host.appendChild(disc);
                    return;
                  }
                  // la sezione non si ritaglia (menu e decorazioni possono uscirne): ritaglia uno strato suo
                  var strato = document.createElement('div');
                  strato.setAttribute('aria-hidden', 'true');
                  strato.style.cssText = 'position:absolute;inset:0;overflow:hidden;pointer-events:none;z-index:99999;';
                  disc.style.cssText = 'position:absolute;' + base;
                  strato.appendChild(disc);
                  zona.appendChild(strato);
                }
                function punto(e){
                  if(scope === 'page'){ tx = e.clientX; ty = e.clientY; return; }
                  var r = zona.getBoundingClientRect(); tx = e.clientX - r.left; ty = e.clientY - r.top;
                }
                function frame(){
                  cx += (tx - cx) * ease; cy += (ty - cy) * ease;
                  if(disc) disc.style.transform = 'translate(' + (cx - half) + 'px,' + (cy - half) + 'px)';
                  if(inside || Math.abs(tx - cx) > 0.5 || Math.abs(ty - cy) > 0.5){ requestAnimationFrame(frame); } else { running = false; }
                }
                function start(){ if(!running){ running = true; requestAnimationFrame(frame); } }
                function entra(e){
                  if(e.pointerType === 'touch') return;   // niente torcia su touch (rilevato per-evento, non via media-query)
                  if(window.matchMedia){ if(window.matchMedia('(prefers-reduced-motion: reduce)').matches) return; }
                  build();
                  punto(e); cx = tx; cy = ty;              // compare già sotto il puntatore
                  inside = true; disc.style.opacity = '1'; start();
                }
                if(scope === 'page'){
                  window.addEventListener('pointermove', function(e){
                    if(e.pointerType === 'touch') return;
                    if(!inside){ entra(e); return; }
                    punto(e); start();
                  }, { passive: true });
                  // il puntatore esce dalla finestra: il disco si spegne
                  document.addEventListener('mouseout', function(e){ if(!e.relatedTarget){ inside = false; if(disc) disc.style.opacity = '0'; } });
                  return;
                }
                zona.addEventListener('pointerenter', entra);
                zona.addEventListener('pointermove', function(e){
                  if(e.pointerType === 'touch') return;
                  if(!disc) return;
                  punto(e); start();
                });
                zona.addEventListener('pointerleave', function(){ inside = false; if(disc) disc.style.opacity = '0'; });
              }
              function initSpotlights(){
                var hosts = document.querySelectorAll('[data-olo-spotlight]');
                for(var i = 0; i < hosts.length; i++){ setup(hosts[i]); }
              }
              // init multipli: cattura anche host inseriti/idratati dopo il DOMContentLoaded
              if(document.readyState !== 'loading'){ initSpotlights(); }
              document.addEventListener('DOMContentLoaded', initSpotlights);
              window.addEventListener('load', initSpotlights);
              setTimeout(initSpotlights, 800);
              setTimeout(initSpotlights, 2500);
            })();
            </script>
            <script>
            /* Pennellata al cursore — il puntatore (o il dito, anche mentre la pagina scorre) lascia segni
               di colore che si allargano e svaniscono, confinati all'elemento. I segni stanno in uno strato
               sopra al contenuto che non prende i clic; la fusione «automatica» guarda il fondo: Schermo
               (schiarisce) sui fondi scuri, Moltiplica (tinge) su quelli chiari, così il testo resta leggibile.
               Spenta solo con la riduzione del movimento. Niente && (WordPress lo rovina negli script in linea). */
            (function(){
              function luce(c){
                var s = String(c || '');
                var n = s.match(/-?[\d.]+/g);
                if(!n) return -1;
                if(s.indexOf('color(') === 0){ n = [n[0] * 255, n[1] * 255, n[2] * 255, n.length > 3 ? n[3] : 1]; }
                if(n.length > 3){ if(+n[3] < 0.15) return -1; }
                return (0.2126 * n[0] + 0.7152 * n[1] + 0.0722 * n[2]) / 255;
              }
              // Il fondo di un elemento: -1 se trasparente, altrimenti 1 (scuro) o 0 (chiaro).
              function scuroDi(el){
                var cs = getComputedStyle(el);
                if(String(cs.backgroundImage).indexOf('url(') > -1) return 1;
                var l = luce(cs.backgroundColor);
                if(l >= 0) return l < 0.5 ? 1 : 0;
                var g = String(cs.backgroundImage).match(/(rgba?|color)\([^)]*\)/g);
                if(g){ var somma = 0, quanti = 0; for(var i = 0; i < g.length; i++){ var x = luce(g[i]); if(x >= 0){ somma += x; quanti++; } } if(quanti){ return somma / quanti < 0.5 ? 1 : 0; } }
                return -1;
              }
              function fondoScuro(host){
                // prima l'elemento e ciò che lo riempie (la sezione trasparente con dentro la tile scura)…
                var area = host.offsetWidth * host.offsetHeight, el = host;
                for(var giu = 0; el; giu++){
                  var s = scuroDi(el);
                  if(s >= 0) return s === 1;
                  if(giu > 5) break;
                  var dentro = null, figli = el.children;
                  for(var i = 0; i < figli.length; i++){ if(figli[i].offsetWidth * figli[i].offsetHeight >= area * 0.6){ dentro = figli[i]; break; } }
                  el = dentro;
                }
                // …poi ciò che gli sta dietro
                el = host.parentElement;
                while(el){ var t = scuroDi(el); if(t >= 0) return t === 1; el = el.parentElement; }
                return false;
              }
              function setup(host){
                if(host.dataset.oloSmearReady) return;
                var cfg; try { cfg = JSON.parse(host.dataset.oloSmear); } catch(e){ return; }
                host.dataset.oloSmearReady = '1';
                if(window.matchMedia){ if(window.matchMedia('(prefers-reduced-motion: reduce)').matches) return; }
                var cols = cfg.colors;
                if(!cols){ cols = ['var(--olo-color-primary)']; }
                if(!cols.length){ cols = ['var(--olo-color-primary)']; }
                var size = +cfg.size || 44, life = +cfg.life || 900, blur = (cfg.blur != null ? +cfg.blur : 2);
                var blend = cfg.blend || 'auto', strato = null, ultimo = 0, vivi = 0;
                function crea(){
                  if(strato) return;
                  if(getComputedStyle(host).position === 'static') host.style.position = 'relative';
                  host.style.isolation = 'isolate';
                  if(blend === 'auto'){ blend = fondoScuro(host) ? 'screen' : 'multiply'; }
                  strato = document.createElement('div');
                  strato.className = 'olo-smear-layer';
                  strato.setAttribute('aria-hidden', 'true');
                  strato.style.cssText = 'position:absolute;inset:0;overflow:hidden;pointer-events:none;z-index:99998;mix-blend-mode:' + blend + ';';
                  host.appendChild(strato);
                }
                function segno(x, y){
                  var ora = Date.now();
                  if(ora - ultimo < 34) return;
                  if(vivi > 70) return;
                  ultimo = ora;
                  crea();
                  var r = host.getBoundingClientRect();
                  var b = document.createElement('span');
                  var lato = Math.round(size * (0.6 + Math.random() * 0.9));
                  b.style.cssText = 'position:absolute;left:' + (x - r.left) + 'px;top:' + (y - r.top) + 'px;width:' + lato + 'px;height:' + lato + 'px;border-radius:50%;background:' + cols[Math.floor(Math.random() * cols.length)] + ';opacity:.9;transform:translate(-50%,-50%) scale(1);filter:blur(' + blur + 'px);transition:opacity ' + life + 'ms ease,transform ' + life + 'ms ease;will-change:transform,opacity;';
                  strato.appendChild(b);
                  vivi++;
                  requestAnimationFrame(function(){ requestAnimationFrame(function(){ b.style.opacity = '0'; b.style.transform = 'translate(-50%,-50%) scale(2.2)'; }); });
                  setTimeout(function(){ if(b.parentNode){ b.parentNode.removeChild(b); } vivi--; }, life + 80);
                }
                host.addEventListener('pointermove', function(e){ if(e.pointerType === 'touch') return; segno(e.clientX, e.clientY); });
                // al tocco i pointermove si fermano appena la pagina scorre: i touchmove (passivi) no
                host.addEventListener('touchstart', function(e){ var t = e.touches[0]; if(t){ segno(t.clientX, t.clientY); } }, { passive: true });
                host.addEventListener('touchmove', function(e){ var t = e.touches[0]; if(t){ segno(t.clientX, t.clientY); } }, { passive: true });
              }
              function initSmears(){
                var hosts = document.querySelectorAll('[data-olo-smear]');
                for(var i = 0; i < hosts.length; i++){ setup(hosts[i]); }
              }
              if(document.readyState !== 'loading'){ initSmears(); }
              document.addEventListener('DOMContentLoaded', initSmears);
              document.addEventListener('olo:lazy-hydrated', initSmears);
              window.addEventListener('load', initSmears);
            })();
            </script>
            <script>
            (function(){
              var els = document.querySelectorAll('[data-olo-scroll-fx]');
              if(!els.length) return;
              var ticking = false;
              els.forEach(function(el){ el.style.willChange = 'transform, opacity'; });
              function update(){
                var vh = window.innerHeight || document.documentElement.clientHeight;
                els.forEach(function(el){
                  var rect = el.getBoundingClientRect();
                  var elemH = rect.height;
                  var elemTop = rect.top;
                  var viewportBottom = vh;
                  var denom = viewportBottom + elemH;
                  if(denom === 0) return;
                  var progress = (viewportBottom - elemTop) / denom;
                  if(progress < 0) progress = 0;
                  if(progress > 1) progress = 1;
                  var fx;
                  try { fx = JSON.parse(el.dataset.oloScrollFx); } catch(e){ return; }
                  var transforms = [];
                  if(fx.opacity){
                    var oStart = fx.opacity[0], oEnd = fx.opacity[1];
                    el.style.opacity = oStart + progress * (oEnd - oStart);
                  }
                  if(fx.scale){
                    var sStart = fx.scale[0], sEnd = fx.scale[1];
                    var sv = sStart + progress * (sEnd - sStart);
                    transforms.push('scale(' + sv + ')');
                  }
                  if(fx.rotate){
                    var rStart = fx.rotate[0], rEnd = fx.rotate[1];
                    var rv = rStart + progress * (rEnd - rStart);
                    transforms.push('rotate(' + rv + 'deg)');
                  }
                  if(fx.translatex){
                    var xStart = fx.translatex[0], xEnd = fx.translatex[1];
                    var xv = xStart + progress * (xEnd - xStart);
                    transforms.push('translateX(' + xv + 'px)');
                  }
                  if(fx.fill){
                    var flStart = fx.fill[0], flEnd = fx.fill[1];
                    el.style.height = (flStart + progress * (flEnd - flStart)) + '%';
                  }
                  if(transforms.length){
                    el.style.transform = transforms.join(' ');
                  }
                });
                ticking = false;
              }
              function onScroll(){
                if(!ticking){
                  ticking = true;
                  requestAnimationFrame(update);
                }
              }
              window.addEventListener('scroll', onScroll, {passive: true});
              window.addEventListener('resize', onScroll, {passive: true});
              update();
            })();
            </script>
            <script>
            /* ScrollAssembly — preset Parallax multi-target: piu parti figlie [data-olo-part]
               animate su UN unico progress del genitore [data-olo-assembly]. Additivo: no-op
               senza l'attributo. reduced-motion -> stato finale montato (e=1). */
            (function(){
              var hosts = document.querySelectorAll('[data-olo-assembly]');
              if(!hosts.length) return;
              var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
              var items = [];
              hosts.forEach(function(host){
                var parts = [].slice.call(host.querySelectorAll('[data-olo-part]'));
                parts.forEach(function(el){ el.style.willChange = 'transform,opacity'; });
                items.push({ host: host, parts: parts });
              });
              function frame(){
                var vh = window.innerHeight;
                items.forEach(function(it){
                  var rect = it.host.getBoundingClientRect();
                  var total = (it.host.offsetHeight - vh) || 1;
                  var p = Math.min(1, Math.max(0, (-rect.top) / total));
                  it.parts.forEach(function(el, i){
                    var cfg; try { cfg = JSON.parse(el.dataset.oloPart); } catch(e){ return; }
                    var start = (cfg.start != null ? cfg.start : i * 0.12);
                    var end   = (cfg.end != null ? cfg.end : start + 0.5);
                    var t = Math.min(1, Math.max(0, (p - start) / ((end - start) || 1)));
                    var e = reduce ? 1 : (1 - Math.pow(1 - t, 3));
                    if(cfg.fill != null){ var f0 = cfg.fill[0], f1 = cfg.fill[1]; el.style.height = (f0 + e * (f1 - f0)).toFixed(1) + '%'; return; }
                    var x = (cfg.x || 0) * (1 - e), y = (cfg.y || 0) * (1 - e);
                    var s = 1 + ((cfg.s || 1) - 1) * (1 - e), r = (cfg.r || 0) * (1 - e);
                    el.style.transform = 'translate(' + x + 'px,' + y + 'px) scale(' + s + ') rotate(' + r + 'deg)';
                    if(cfg.fade !== false) el.style.opacity = (0.15 + e * 0.85).toFixed(2);
                  });
                });
              }
              var ticking = false;
              function onScroll(){ if(!ticking){ ticking = true; requestAnimationFrame(function(){ frame(); ticking = false; }); } }
              window.addEventListener('scroll', onScroll, { passive: true });
              window.addEventListener('resize', onScroll, { passive: true });
              frame();
            })();
            </script>
        <?php
    }

}
