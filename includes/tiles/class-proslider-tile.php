<?php
/**
 * ProSlider Tile — Professional slider with animated layers.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Olobuild_ProSlider_Tile extends Olobuild_Tile_Base {

    protected $type     = 'proslider';
    protected $name     = 'Pro Slider';
    protected $icon     = 'dashicons-slides';
    protected $category = 'media';
    protected $defaults = [
        'preset' => 'custom',
        'slides'             => [
            [
                'id'         => 'ps-default-1',
                'background' => [
                    'type'           => 'color',
                    'image'          => '',
                    'video'          => '',
                    'color'          => 'var(--olo-color-dark, #1e293b)',
                    'gradientFrom'   => 'var(--olo-color-dark, #1e293b)',
                    'gradientTo'     => 'var(--olo-color-dark, #0f172a)',
                    'gradientAngle'  => 180,
                    'kenBurns'       => false,
                    'kenBurnsScale'  => 1.2,
                    'kenBurnsDuration' => 8000,
                    'kenBurnsDirection' => 'in',
                    'overlay'        => 'var(--olo-color-dark, #000000)',
                    'overlayOpacity' => 0.3,
                ],
                'duration' => 5000,
                'layers'   => [
                    [
                        'id'             => 'ps-layer-1',
                        'type'           => 'text',
                        'content'        => 'Titolo Slider',
                        'tag'            => 'h2',
                        'imageSrc'       => '',
                        'imageAlt'       => '',
                        'iconName'       => 'star',
                        'buttonUrl'      => '',
                        'buttonTarget'   => '_self',
                        'x'              => 10,
                        'y'              => 30,
                        'width'          => 80,
                        'height'         => 'auto',
                        'fontSize'       => 48,
                        'fontWeight'     => '700',
                        // Chiaro sul fondo scuro della diapositiva: era «dark» con riserva
                        // bianca (una sostituzione meccanica), cioè titolo scuro su scuro.
                        'color'          => 'var(--olo-color-light, #ffffff)',
                        'textAlign'      => 'left',
                        'bgColor'        => '',
                        'borderRadius'   => 0,
                        'padding'        => 0,
                        'opacity'        => 100,
                        'animIn'         => 'fadeInUp',
                        'animInDuration' => 800,
                        'animInDelay'    => 200,
                        'animOut'        => 'fadeOutDown',
                        'animOutDuration' => 600,
                        'animOutDelay'   => 0,
                        'animEasing'     => 'ease',
                    ],
                ],
            ],
        ],
        'height'             => 600,
        'autoplay'           => true,
        'autoplaySpeed'      => 5000,
        'pauseOnHover'       => true,
        'loop'               => true,
        'transition'         => 'fade',
        'transitionDuration' => 800,
        'showArrows'         => true,
        'showDots'           => true,
        'keyboard'           => true,
        'swipe'              => true,
        'globalBackground'   => [
            'type'           => 'color',
            'image'          => '',
            'video'          => '',
            'color'          => 'var(--olo-color-dark)',
            'gradientFrom'   => 'var(--olo-color-dark)',
            'gradientTo'     => 'var(--olo-color-dark)',
            'gradientAngle'  => 180,
            'kenBurns'       => false,
            'kenBurnsScale'  => 1.2,
            'kenBurnsDuration' => 8000,
            'kenBurnsDirection' => 'in',
        ],
            'border'                  => [],
        'border_hover'            => [],
        'border_hover_duration'   => 300,
        'border_effect'           => 'none',
        'border_effect_intensity' => 'medium',
        'border_effect_color2'    => '',
        'border_effect_angle'     => 135,
        'border_effect_speed'     => 4,
    ];

    /**
     * Normalizza un valore altezza nel formato { mode, value }.
     * Backward compat: numeri semplici → array( 'mode' => 'px', 'value' => N )
     */
    /** Stati all'avvio dello slider che si sta disegnando (nome => valore). */
    private $stati_iniziali = [];

    private function normalize_height( $val ) {
        if ( is_array( $val ) && isset( $val['mode'] ) ) {
            return $val;
        }
        if ( is_numeric( $val ) ) {
            return [ 'mode' => 'px', 'value' => absint( $val ) ];
        }
        return null;
    }

    /**
     * Genera CSS inline per un valore altezza.
     * Ritorna anche il valore px approssimativo per il JS.
     */
    private function height_css( $h_obj ) {
        if ( ! $h_obj ) { return [ 'css' => 'height:600px;', 'px' => 600 ]; }
        switch ( $h_obj['mode'] ) {
            case 'vh':
                $v = absint( $h_obj['value'] );
                // px approssimativo per JS layer scaling (assume 900px viewport)
                return [ 'css' => 'height:' . $v . 'vh;', 'px' => intval( $v * 9 ) ];
            case 'ratio':
                $parts = explode( ':', $h_obj['value'] );
                $w     = floatval( $parts[0] ?? 16 );
                $hh    = floatval( $parts[1] ?? 9 );
                if ( $w <= 0 ) { $w = 16; }
                if ( $hh <= 0 ) { $hh = 9; }
                // px approssimativo sulla tela del computer (1440, come l'editor)
                $px = intval( 1440 / $w * $hh );
                return [ 'css' => 'aspect-ratio:' . $w . '/' . $hh . ';height:auto;', 'px' => $px ];
            default:
                // px = altezza sulla tela del computer (1440), che si scala con la larghezza (JS): come rapporto il
                // browser la applica già prima del JS, senza il salto da 640 px fissi all'altezza vera
                $v = absint( $h_obj['value'] ?: 600 );
                return [ 'css' => 'aspect-ratio:1440/' . $v . ';height:auto;', 'px' => $v ];
        }
    }

    public function get_controls() {
        return [];
    }

    public function render( $settings ) {
        $s = wp_parse_args( $settings, $this->defaults );

        $slides = is_array( $s['slides'] ) ? $s['slides'] : [];
        // Slide dagli articoli (1.4.1457): la slide modello diventa una slide per ogni contenuto scelto. Sul sito, senza
        // contenuti e senza altre slide, lo slider non c'è.
        $con_contenuti = ! empty( $s['contenuti']['enabled'] );
        $slides        = $this->slide_dai_contenuti( $slides, $s );
        if ( empty( $slides ) && $con_contenuti && empty( $s['_builder_mode'] ) ) {
            return '';
        }
        if ( empty( $slides ) ) {
            // 1.4.1475: in italiano e tradotta (era «No slides configured — open the Slider Editor»)
            return '<div class="olo-proslider" style="padding:60px;text-align:center;color:var(--olo-color-text-muted, #9CA3AF);">' . esc_html__( 'Nessuna slide ancora: aggiungile con «Apri editor slider».', 'olobuilder' ) . '</div>';
        }

        $uid        = 'mps-' . wp_unique_id();
        $h_obj      = $this->normalize_height( $s['height'] ) ?: [ 'mode' => 'px', 'value' => 600 ];
        $h_info     = $this->height_css( $h_obj );
        $height     = $h_info['px'];
        $valid_transitions = [ 'fade', 'slide', 'zoom', 'crossFade', 'slideOver', 'fadeThroughDark', 'blur', 'flipH', 'flipV', 'cubeH', 'cubeV', 'push', 'pushRight', 'pushDown', 'stack', 'paperCut', 'zoomFade', 'rotateSlide', 'curtain3D', 'slideUp', 'slideDown' ];
        $transition = in_array( $s['transition'], $valid_transitions, true ) ? $s['transition'] : 'fade';
        $trans_dur  = absint( $s['transitionDuration'] );

        // Build config JSON for the frontend JS runtime.
        $config = [
            'autoplay'      => (bool) $s['autoplay'],
            'autoplaySpeed' => absint( $s['autoplaySpeed'] ),
            'pauseOnHover'  => (bool) $s['pauseOnHover'],
            'loop'          => (bool) $s['loop'],
            'transition'    => $transition,
            'transDuration' => $trans_dur,
            'keyboard'      => (bool) $s['keyboard'],
            'swipe'         => (bool) $s['swipe'],
            'total'         => count( $slides ),
            'mouseWheel'    => ! empty( $s['mouseWheel'] ),
            'parallax'      => ! empty( $s['parallax'] ),
            'parallaxType'  => $s['parallaxType'] ?? 'mouse',
            'parallaxIntensity' => absint( $s['parallaxIntensity'] ?? 5 ),
            'scrollEffect'  => $s['scrollEffect'] ?? 'none',
            'carousel'      => ! empty( $s['carousel'] ),
            'carousel3D'    => ! empty( $s['carousel3D'] ),
            'scrollTimeline' => ! empty( $s['scrollTimeline'] ),
            'scrollTimelineDistance' => absint( $s['scrollTimelineDistance'] ?? 2000 ),
            // Il cubo gira insieme allo scorrimento (solo con la timeline a scorrimento e il cubo).
            'scrollScrub'   => ! empty( $s['scrollTimeline'] ) && ! empty( $s['scrollScrub'] ) && in_array( $transition, [ 'cubeH', 'cubeV' ], true ),
            // Una diapositiva per gesto: di serie (spenta solo se scelta).
            'scrollStep'    => ! isset( $s['scrollStep'] ) || ! empty( $s['scrollStep'] ),
        ];

        // Stati all'avvio (interazioni al clic, 1.4.981): «nome=valore; nome=valore». I livelli con «Visibile solo in
        // uno stato» si mostrano quando lo stato ha uno dei loro valori; le azioni «Imposta uno stato» e «Stato
        // successivo» lo cambiano. Uno stato non scritto qui parte vuoto.
        $this->stati_iniziali = self::leggi_stati( $s['stati'] ?? '' );

        // Sizing mode
        $sizing = $s['sizingMode'] ?? 'auto';

        // Global background
        $global_bg = isset( $s['globalBackground'] ) && is_array( $s['globalBackground'] ) ? $s['globalBackground'] : [];

        // Genera CSS @keyframes dinamici per layer con timeline
        $global_layers_arr = isset( $s['globalLayers'] ) && is_array( $s['globalLayers'] ) ? $s['globalLayers'] : [];
        $timeline_css = $this->collect_timeline_css( $slides, $height, $global_layers_arr );

        ob_start();
        $responsive_css = $this->generate_responsive_css( $uid, $s, $slides, $height );
        $all_css = $timeline_css . $responsive_css;
        // Icon SVG: custom properties per fill/stroke + evita doppia ombra con drop-shadow
        $all_css .= '.mps-icon-wrap svg polygon,.mps-icon-wrap svg path,.mps-icon-wrap svg circle,.mps-icon-wrap svg rect,.mps-icon-wrap svg ellipse,.mps-icon-wrap svg polyline,.mps-icon-wrap svg line{fill:var(--icon-fill,currentColor);stroke:var(--icon-stroke,currentColor);stroke-width:var(--icon-stroke-width,inherit);stroke-dasharray:var(--icon-stroke-dash,none)}.mps-icon-wrap>svg,.mps-icon-wrap.olo-custom-icon{width:1em!important;height:1em!important}.mps-icon-wrap.olo-custom-icon>svg{width:100%;height:100%}';
        echo '<style>' . $all_css . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS assembled internally: timeline keyframes from floatval()/absint() values and regex-cleaned layer ids, responsive rules from absint()/floatval() clamps and esc_attr()'d ids, plus a fixed icon-CSS literal

        // Collect and load Google Fonts used by layers
        // Le famiglie in corsivo (1.4.1479): «Stile» corsivo o inclinato, oppure parole in corsivo nel testo. Senza i
        // corsivi veri il browser inclina il tondo (Olobuild_Font_Host::get_font_face_css(), terzo argomento).
        $google_fonts  = [];
        $google_italic = [];
        $livelli_font  = $global_layers_arr;
        foreach ( $slides as $sl ) {
            foreach ( ( $sl['layers'] ?? [] ) as $lay ) { $livelli_font[] = $lay; }
        }
        foreach ( $livelli_font as $lay ) {
            if ( ! is_array( $lay ) ) { continue; }
            $ff = sanitize_text_field( $lay['fontFamily'] ?? '' );
            if ( ! $ff || false !== strpos( $ff, 'var(' ) ) { continue; }
            $google_fonts[ $ff ] = true;
            $stile_ff = strtolower( (string) ( $lay['fontStyle'] ?? '' ) );
            if ( 'italic' === $stile_ff || 'oblique' === $stile_ff || preg_match( '/<(em|i)[\s>]/i', (string) ( $lay['content'] ?? '' ) ) ) {
                $google_italic[ $ff ] = true;
            }
        }
        // I livelli che muovono gli assi del carattere con lo scorrimento: la versione variabile, sotto un nome proprio
        $vf_css = [];
        foreach ( $slides as $sl ) {
            foreach ( ( $sl['layers'] ?? [] ) as $lay ) {
                list( $vf_alias, $vf_face ) = $this->carattere_variabile( $lay );
                if ( '' !== $vf_alias ) { $vf_css[ md5( $vf_face ) ] = $vf_face; }
            }
        }
        if ( $vf_css ) {
            echo '<style class="olo-proslider-vf">' . implode( '', $vf_css ) . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- @font-face generato internamente (Olobuild_Font_Host) con URL locali
        }
        if ( $google_fonts && class_exists( 'Olobuild_Font_Host' ) ) {
            // Self-hosted (Olobuild_Font_Host): nessuna richiesta del visitatore a Google.
            $ff_css = Olobuild_Font_Host::get_font_face_css( array_keys( $google_fonts ), '300;400;500;600;700;800;900', array_keys( $google_italic ) );
            if ( $ff_css ) {
                echo '<style id="olo-proslider-fonts">' . $ff_css . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS @font-face generato internamente con URL locali
            }
        }
        ?>
        <?php
        $container_classes = 'olo-proslider olo-ps-preset-' . esc_attr( sanitize_key( $s['preset'] ?? 'custom' ) );
        if ( $sizing === 'fullwidth' )   { $container_classes .= ' mps-fullwidth'; }
        if ( $sizing === 'fullscreen' )  { $container_classes .= ' mps-fullscreen'; }
        $is_carousel = ! empty( $s['carousel'] );
        if ( $is_carousel ) {
            $container_classes .= ' mps-carousel';
            if ( ! empty( $s['carousel3D'] ) ) { $container_classes .= ' mps-carousel-3d'; }
        }
        $container_style = '--mps-trans-dur:' . $trans_dur . 'ms;--mps-cw:100%;--mps-ch:' . $height . 'px;';
        if ( $is_carousel ) {
            $cw   = absint( $s['carouselWidth'] ?? 80 );
            $cgap = absint( $s['carouselGap'] ?? 10 );
            $css  = floatval( $s['carouselSideScale'] ?? 0.85 );
            $container_style .= '--mps-carousel-width:' . $cw . '%;--mps-carousel-gap:' . $cgap . 'px;--mps-carousel-side-scale:' . $css . ';';
        }
        // Colore frecce e punti: il bianco di sempre sparisce sulle slide chiare (regole .mps-nav-colore nel CSS)
        $nav_color = $this->safe_color_css( $s['navColor'] ?? '' );
        if ( $nav_color ) {
            $container_classes .= ' mps-nav-colore';
            $container_style   .= '--mps-nav:' . $nav_color . ';';
        }
        if ( $sizing === 'fullscreen' ) {
            $container_style .= 'height:100vh;';
        } else {
            $container_style .= $h_info['css'];
        }
        // Sfondo dello slider «Trasparente» (1.4.1483): si vede la sezione sotto. Prima restava il nero di serie del
        // contenitore (.olo-proslider { background: #000 }) e lo slider trasparente era un riquadro nero (Ventaglio).
        if ( 'transparent' === ( $global_bg['type'] ?? '' ) ) {
            $container_style .= 'background:transparent;';
        }
        $scroll_fixed = ! empty( $s['scrollTimeline'] );
        $scroll_dist  = absint( $s['scrollTimelineDistance'] ?? 2000 );
        if ( $scroll_fixed ) {
            echo '<div class="mps-scroll-fixed-wrapper" style="height:' . (int) ( $height + $scroll_dist ) . 'px;" data-scroll-distance="' . (int) $scroll_dist . '">';
        }
        ?>
        <div
            class="<?php echo esc_attr( $container_classes ); ?>"
            id="<?php echo esc_attr( $uid ); ?>"
            data-transition="<?php echo esc_attr( $is_carousel ? 'carousel' : $transition ); // nel carosello il cambio è lo scorrimento delle card: le regole delle transizioni non devono toccarle ?>"
            data-proslider="<?php echo esc_attr( wp_json_encode( $config ) ); ?>"
            <?php foreach ( $this->stati_iniziali as $st_nome => $st_val ) { echo ' data-st-' . esc_attr( $st_nome ) . '="' . esc_attr( $st_val ) . '"'; } ?>
            data-design-width="1440"
            data-design-height="<?php echo (int) $height; ?>"
            data-height-mode="<?php echo esc_attr( $h_obj['mode'] ); ?>"
            data-height-value="<?php echo esc_attr( $h_obj['value'] ); ?>"
            <?php
            $resp_heights = [];
            foreach ( [ 'notebook' => 1240, 'tablet' => 1024, 'mobile' => 640 ] as $rn => $rw ) {
                $rk = 'height' . ucfirst( $rn );
                if ( ! empty( $s[ $rk ] ) ) {
                    $rh = $this->normalize_height( $s[ $rk ] );
                    if ( $rh ) {
                        // Formato: maxWidth:mode:value (es. "1240:vh:75" o "640:px:400" o "1024:ratio:16:9")
                        $resp_heights[] = $rw . ':' . $rh['mode'] . ':' . $rh['value'];
                    }
                }
            }
            if ( $resp_heights ) { echo 'data-responsive-heights="' . esc_attr( implode( ',', $resp_heights ) ) . '"'; }
            ?>
            style="<?php echo esc_attr( $container_style ); ?>"
        >
            <?php if ( ! empty( $global_bg ) && ( $global_bg['type'] ?? 'color' ) !== 'color' || ! empty( $global_bg['color'] ) ) : ?>
                <div class="olo-proslider-global-bg"><?php echo $this->render_bg( $global_bg ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- background HTML built by render_bg() with esc_url()/esc_attr()/safe_color_css()/absint() internally ?></div>
            <?php endif; ?>
            <?php
            // Global layers (back position — behind slides)
            $global_layers = isset( $s['globalLayers'] ) && is_array( $s['globalLayers'] ) ? $s['globalLayers'] : [];
            $back_layers   = array_filter( $global_layers, function( $gl ) { return ( $gl['globalPosition'] ?? 'front' ) === 'back'; } );
            $front_layers  = array_filter( $global_layers, function( $gl ) { return ( $gl['globalPosition'] ?? 'front' ) !== 'back'; } );
            if ( $back_layers ) :
            ?>
                <div class="olo-proslider-global-layers mps-global-back mps-layers-wrap" style="position:absolute;top:0;left:0;z-index:0;pointer-events:none;">
                    <?php foreach ( $back_layers as $gl ) : echo $this->render_layer( $gl ); endforeach; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- layer HTML built by render_layer() with esc_attr()/esc_url()/safe_color_css()/absint()/floatval() internally ?>
                </div>
            <?php endif; ?>

            <div class="olo-proslider-track">
                <?php $this->carosello = $is_carousel; ?>
                <?php foreach ( $slides as $si => $slide ) : ?>
                    <?php echo $this->render_slide( $slide, $si ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- slide HTML built by render_slide()/render_layer() with esc_attr()/esc_url()/safe_color_css()/absint()/floatval() internally ?>
                <?php endforeach; ?>
            </div>

            <?php
            // Global layers (front position — above slides)
            if ( $front_layers ) :
            ?>
                <div class="olo-proslider-global-layers mps-global-front mps-layers-wrap" style="position:absolute;top:0;left:0;z-index:5;pointer-events:none;">
                    <?php foreach ( $front_layers as $gl ) : echo $this->render_layer( $gl ); endforeach; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- layer HTML built by render_layer() with esc_attr()/esc_url()/safe_color_css()/absint()/floatval() internally ?>
                </div>
            <?php endif; ?>

            <?php
            $arrow_style = isset( $s['arrowStyle'] ) && in_array( $s['arrowStyle'], [ 'minimal', 'rounded', 'boxed', 'outline' ], true ) ? $s['arrowStyle'] : 'minimal';
            if ( $s['showArrows'] && count( $slides ) > 1 ) : ?>
                <button class="olo-proslider-arrow olo-proslider-prev mps-arrow-<?php echo esc_attr( $arrow_style ); ?>" aria-label="<?php echo esc_attr( olobuild_t( 'Previous' ) ); ?>"><?php echo esc_html( olobuild_t( '&lsaquo;' ) ); ?></button>
                <button class="olo-proslider-arrow olo-proslider-next mps-arrow-<?php echo esc_attr( $arrow_style ); ?>" aria-label="<?php echo esc_attr( olobuild_t( 'Next' ) ); ?>"><?php echo esc_html( olobuild_t( '&rsaquo;' ) ); ?></button>
            <?php endif; ?>

            <?php
            $dot_style = isset( $s['dotStyle'] ) && in_array( $s['dotStyle'], [ 'circles', 'bars', 'numbers', 'dash' ], true ) ? $s['dotStyle'] : 'circles';
            if ( $s['showDots'] && count( $slides ) > 1 ) : ?>
                <div class="olo-proslider-dots mps-dots-<?php echo esc_attr( $dot_style ); ?>">
                    <?php for ( $d = 0; $d < count( $slides ); $d++ ) : ?>
                        <button class="olo-proslider-dot<?php echo $d === 0 ? ' mps-dot-active' : ''; ?>" data-slide="<?php echo (int) $d; ?>" aria-label="Slide <?php echo (int) ( $d + 1 ); ?>"><?php echo $dot_style === 'numbers' ? (int) ( $d + 1 ) : ''; ?></button>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>

            <?php if ( ! empty( $s['showProgressBar'] ) && count( $slides ) > 1 ) :
                $pb_color  = $this->safe_color_css( $s['progressBarColor'] ?? '' ) ?: 'var(--olo-color-primary, #e1474f)';
                $pb_height = absint( $s['progressBarHeight'] ?? 3 );
                if ( $pb_height < 1 ) { $pb_height = 3; }
            ?>
                <div class="olo-proslider-progressbar" style="height:<?php echo (int) $pb_height; ?>px;">
                    <div class="olo-proslider-progressbar-fill" style="background:<?php echo $pb_color; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- validated by the safe_color_css() whitelist above (may legitimately contain var()/rgba() notation) ?>;"></div>
                </div>
            <?php endif; ?>
        </div>
        <?php
        // Close scroll-fixed wrapper
        if ( $scroll_fixed ) {
            echo '</div>';
        }

        // Thumbnail navigation
        if ( ! empty( $s['showThumbs'] ) && count( $slides ) > 1 ) {
            $thumb_pos   = in_array( $s['thumbPosition'] ?? 'bottom', [ 'bottom', 'top', 'left', 'right' ], true ) ? ( $s['thumbPosition'] ?? 'bottom' ) : 'bottom';
            $thumb_class = 'olo-proslider-thumbs mps-thumbs-' . $thumb_pos;
            echo '<div class="' . esc_attr( $thumb_class ) . '" data-thumbs-for="' . esc_attr( $uid ) . '">';
            foreach ( $slides as $ti => $tslide ) {
                $tbg   = $tslide['background'] ?? [];
                $timg  = '';
                if ( ( $tbg['type'] ?? '' ) === 'image' && ! empty( $tbg['image'] ) ) {
                    $timg = esc_url( $tbg['image'] );
                }
                $tact = $ti === 0 ? ' mps-thumb-active' : '';
                echo '<button class="olo-proslider-thumb' . $tact . '" data-slide="' . (int) $ti . '">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $tact is a fixed ' mps-thumb-active'/'' literal from the ternary above; slide index cast to int
                if ( $timg ) {
                    echo '<img src="' . $timg . '" alt="Slide ' . (int) ( $ti + 1 ) . '" loading="lazy" draggable="false" />'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $timg escaped via esc_url() at assignment above
                } else {
                    echo '<span>' . (int) ( $ti + 1 ) . '</span>';
                }
                echo '</button>';
            }
            echo '</div>';
        }

        // Tab navigation
        if ( ! empty( $s['showTabs'] ) && count( $slides ) > 1 ) {
            $tab_pos   = in_array( $s['tabPosition'] ?? 'bottom', [ 'bottom', 'top' ], true ) ? ( $s['tabPosition'] ?? 'bottom' ) : 'bottom';
            $tab_class = 'olo-proslider-tabs mps-tabs-' . $tab_pos;
            // La barra sta fuori dal contenitore dello slider: il colore di navigazione le arriva qui, con la sua classe.
            $tab_style = '';
            if ( ! empty( $nav_color ) ) {
                $tab_class .= ' mps-tabs-colore';
                $tab_style  = ' style="' . esc_attr( '--mps-nav:' . $nav_color . ';' ) . '"';
            }
            echo '<div class="' . esc_attr( $tab_class ) . '" data-tabs-for="' . esc_attr( $uid ) . '"' . $tab_style . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $tab_style built with esc_attr() above
            foreach ( $slides as $ti => $tslide ) {
                $tlabel = ! empty( $tslide['tabLabel'] ) ? esc_html( $tslide['tabLabel'] ) : 'Slide ' . ( $ti + 1 );
                $tact   = $ti === 0 ? ' mps-tab-active' : '';
                echo '<button class="olo-proslider-tab' . $tact . '" data-slide="' . (int) $ti . '">' . $tlabel . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $tact is a fixed literal from the ternary above; $tlabel is esc_html()'d or a 'Slide N' literal with integer index
            }
            echo '</div>';
        }

        /*
         * Il bordo del tile si costruisce QUI, come in ogni altro tile.
         *
         * Questo blocco stava in fondo a render_layer(), dove ne' $s ne' $uid
         * esistono: leggeva null, quindi il bordo configurato dal docente non
         * compariva mai. Ed era anche il posto sbagliato per un altro motivo:
         * render_layer() gira una volta per ogni strato di ogni diapositiva,
         * quindi lo stesso <style> sarebbe stato ripetuto decine di volte.
         */
        $border_css        = $this->build_border_css( $s['border'] ?? [] );
        $border_hover_css  = $this->build_border_hover_css( "#{$uid}", $s['border'] ?? [], $s['border_hover'] ?? [], intval( $s['border_hover_duration'] ?? 300 ) );
        $border_effect_css = $this->build_border_effect_css( "#{$uid}", $s['border'] ?? [], $s );
        if ( $border_css || $border_hover_css || $border_effect_css ) {
            echo '<style>';
            if ( $border_css ) echo "#{$uid}{{$border_css}}"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS generated by Olobuild_Tile_Base::build_border_css() (integer-forced widths) for the internally generated uid
            echo $border_hover_css . $border_effect_css . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS generated by the Olobuild_Tile_Base::build_border_hover_css()/build_border_effect_css() shared helpers
        }

        return ob_get_clean();
    }

    /* ─── Slide ───────────────────────────────────────────── */

    /** Carosello in corso di render: la prima card nasce al centro, le altre dopo (render_slide). */
    private $carosello = false;

    /**
     * Slide dagli articoli (1.4.1457). Con «Slide dagli articoli» accesa (impostazione `contenuti`: la stessa ricerca
     * della Sorgente dinamica, più `modello`, il numero della slide modello da 1) la slide modello si ripete, al suo
     * posto, una volta per ogni contenuto trovato; le altre slide restano dove sono. In livelli e sfondo i segnaposto di
     * OLObuild ({post_title}, {post_excerpt}, {featured_image}, {post_url}…) prendono i valori di quel contenuto.
     * Senza contenuti la slide modello sul sito non c'è; nel builder resta coi segnaposto, per vederla e modificarla.
     * Con «Senza articoli tieni la slide» (`senza_contenuti` = 'tieni', 1.4.1517) resta invece al suo posto, senza i
     * livelli coi dati dell'articolo: una slide che ha anche altro (la prima di Aurona, col marchio e il riquadro del
     * prossimo spettacolo) non sparisce quando non c'è niente da mostrare.
     *
     * @param array $slides Le slide salvate.
     * @param array $s      Impostazioni della tile.
     * @return array
     */
    private function slide_dai_contenuti( $slides, $s ) {
        $q = isset( $s['contenuti'] ) && is_array( $s['contenuti'] ) ? $s['contenuti'] : [];
        if ( empty( $q['enabled'] ) || empty( $slides ) || ! class_exists( 'Olobuild_Dynamic_Content' ) ) {
            return $slides;
        }
        $slides  = array_values( $slides );
        $modello = max( 0, min( count( $slides ) - 1, absint( $q['modello'] ?? 1 ) - 1 ) );
        $q['source'] = 'posts';
        $trovati = ( new Olobuild_Dynamic_Content() )->resolve_query( $q );
        if ( empty( $trovati ) ) {
            if ( empty( $s['_builder_mode'] ) ) {
                if ( 'tieni' === ( $q['senza_contenuti'] ?? '' ) ) {
                    $slides[ $modello ] = $this->senza_segnaposto( $slides[ $modello ] );
                } else {
                    array_splice( $slides, $modello, 1 );
                }
            }
            return $slides;
        }
        global $post;
        $prima = $post;
        $copie = [];
        foreach ( $trovati as $contenuto ) {
            $post = $contenuto; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- il contenuto della slide, rimesso com'era subito dopo
            setup_postdata( $contenuto );
            $copia       = $this->riempi_segnaposto( $slides[ $modello ], '' );
            $copia['id'] = ( isset( $copia['id'] ) && is_scalar( $copia['id'] ) ? (string) $copia['id'] : 'slide' ) . '-' . $contenuto->ID;
            if ( empty( $s['_builder_mode'] ) ) {
                $copia = $this->senza_dati_vuoti( $slides[ $modello ], $copia );
            }
            $copie[]     = $copia;
        }
        $post = $prima; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- rimesso com'era
        if ( $prima instanceof WP_Post ) {
            setup_postdata( $prima );
        } else {
            wp_reset_postdata();
        }
        array_splice( $slides, $modello, 1, $copie );
        return $slides;
    }

    /**
     * Sul sito un livello fatto solo di un dato del contenuto che resta vuoto non c'è (1.4.1513): il pulsante dei
     * biglietti di uno spettacolo che non li vende, la riga del sottotitolo che manca, una foto senza indirizzo. Conta
     * il risultato: «Ore {spettacolo:ora}» senza l'ora lascia «Ore» e il livello resta. Nel builder restano tutti.
     *
     * @param array $modello La slide modello, coi segnaposto.
     * @param array $copia   La stessa slide riempita.
     * @return array
     */
    private function senza_dati_vuoti( $modello, $copia ) {
        if ( empty( $copia['layers'] ) || ! is_array( $copia['layers'] ) ) {
            return $copia;
        }
        $tenuti = [];
        foreach ( $copia['layers'] as $i => $l ) {
            $o = isset( $modello['layers'][ $i ] ) && is_array( $modello['layers'][ $i ] ) ? $modello['layers'][ $i ] : [];
            if ( ! is_array( $l )
                || $this->dato_vuoto( $o['content'] ?? '', $l['content'] ?? '', true )
                || $this->dato_vuoto( $o['buttonUrl'] ?? '', $l['buttonUrl'] ?? '' )
                || $this->dato_vuoto( $o['imageSrc'] ?? '', $l['imageSrc'] ?? '' )
                || $this->dato_vuoto( $o['action']['url'] ?? '', $l['action']['url'] ?? '' ) ) {
                continue;
            }
            $tenuti[] = $l;
        }
        $copia['layers'] = $tenuti;
        return $copia;
    }

    /**
     * La slide modello quando non ci sono articoli e va tenuta (1.4.1517): via i livelli che hanno un segnaposto
     * (testo, indirizzo del pulsante o dell'azione, foto) e, se sono in un Gruppo, tutto il loro gruppo (il riquadro,
     * il fondo, l'occhiello che stanno coi dati); via la foto o il video dello sfondo se vengono dall'articolo; dal
     * nome della linguetta si tolgono i segnaposto e i separatori rimasti ai bordi.
     *
     * @param array $slide La slide modello.
     * @return array
     */
    private function senza_segnaposto( $slide ) {
        $ha = static function ( $v ) {
            return is_string( $v ) && false !== strpos( $v, '{' )
                && preg_match( '/\{(' . implode( '|', Olobuild_Dynamic_Content::TOKENS ) . ')(?::[^}]+)?\}/', $v );
        };
        if ( ! empty( $slide['layers'] ) && is_array( $slide['layers'] ) ) {
            $coi_dati = static function ( $l ) use ( $ha ) {
                return $ha( $l['content'] ?? '' ) || $ha( $l['buttonUrl'] ?? '' ) || $ha( $l['imageSrc'] ?? '' ) || $ha( $l['action']['url'] ?? '' );
            };
            $gruppi = [];
            foreach ( $slide['layers'] as $l ) {
                $g = is_array( $l ) ? trim( (string) ( $l['gruppo'] ?? '' ) ) : '';
                if ( '' !== $g && $coi_dati( $l ) ) {
                    $gruppi[ $g ] = true;
                }
            }
            $slide['layers'] = array_values( array_filter( $slide['layers'], static function ( $l ) use ( $coi_dati, $gruppi ) {
                return is_array( $l ) && ! $coi_dati( $l ) && ! isset( $gruppi[ trim( (string) ( $l['gruppo'] ?? '' ) ) ] );
            } ) );
        }
        foreach ( [ 'image', 'video' ] as $k ) {
            if ( isset( $slide['background'][ $k ] ) && $ha( $slide['background'][ $k ] ) ) {
                $slide['background'][ $k ] = '';
            }
        }
        if ( isset( $slide['tabLabel'] ) && $ha( $slide['tabLabel'] ) ) {
            $nome = preg_replace( '/\{(' . implode( '|', Olobuild_Dynamic_Content::TOKENS ) . ')(?::[^}]+)?\}/', '', (string) $slide['tabLabel'] );
            $slide['tabLabel'] = (string) preg_replace( '/^[\s·•|–—:-]+|[\s·•|–—:-]+$/u', '', (string) $nome );
        }
        return $slide;
    }

    /** Il valore aveva un segnaposto e, riempito, non dice niente? (il testo senza tag) */
    private function dato_vuoto( $prima, $dopo, $testo = false ) {
        if ( ! is_string( $prima ) || false === strpos( $prima, '{' )
            || ! preg_match( '/\{(' . implode( '|', Olobuild_Dynamic_Content::TOKENS ) . ')(?::[^}]+)?\}/', $prima ) ) {
            return false;
        }
        $dopo = is_string( $dopo ) ? $dopo : '';
        if ( $testo ) {
            $dopo = html_entity_decode( wp_strip_all_tags( $dopo ), ENT_QUOTES, 'UTF-8' );
        }
        return '' === trim( $dopo );
    }

    /**
     * I segnaposto di una slide modello col contenuto corrente. Nel testo dei livelli (`content`, che può avere grassetti
     * e corsivi) il valore va escapato; negli indirizzi, nei nomi e negli attributi resta grezzo: lo escapa chi lo scrive.
     * Si toccano solo i segnaposto riconosciuti: le altre graffe restano com'erano.
     *
     * @param mixed  $v      Valore (anche annidato).
     * @param string $chiave Chiave del valore.
     * @return mixed
     */
    private function riempi_segnaposto( $v, $chiave ) {
        if ( is_array( $v ) ) {
            foreach ( $v as $k => $x ) {
                $v[ $k ] = $this->riempi_segnaposto( $x, is_string( $k ) ? $k : $chiave );
            }
            return $v;
        }
        if ( ! is_string( $v ) || false === strpos( $v, '{' ) ) {
            return $v;
        }
        $nel_testo = 'content' === $chiave;
        $fatto     = preg_replace_callback(
            '/\{(' . implode( '|', Olobuild_Dynamic_Content::TOKENS ) . ')(?::([^}]+))?\}/',
            function ( $m ) use ( $nel_testo ) {
                $valore = Olobuild_Dynamic_Content::valore_segnaposto( $m[1], $m[2] ?? '' );
                if ( null === $valore ) {
                    return $m[0];
                }
                return $nel_testo ? esc_html( $valore ) : $valore;
            },
            $v
        );
        return null === $fatto ? $v : $fatto;
    }

    private function render_slide( $slide, $index ) {
        $bg = isset( $slide['background'] ) && is_array( $slide['background'] ) ? $slide['background'] : [];
        $layers = isset( $slide['layers'] ) && is_array( $slide['layers'] ) ? $slide['layers'] : [];

        $active_class = $index === 0 ? ( $this->carosello ? ' mps-active mps-carousel-active' : ' mps-active' ) : ( $this->carosello ? ' mps-carousel-dopo' : '' );
        $persist_for  = 0;
        if ( ! empty( $slide['persistFor'] ) ) {
            $persist_for = absint( $slide['persistFor'] );
        } elseif ( ! empty( $slide['persistent'] ) ) {
            // Backward compat: boolean persistent → treat as 99
            $persist_for = 99;
        }

        $slide_duration = absint( $slide['duration'] ?? 0 );

        ob_start();
        ?>
        <div class="olo-proslider-slide<?php echo $active_class; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed class literals from the ternary above ?>"
             data-slide-index="<?php echo (int) $index; ?>"
             <?php echo $persist_for > 0 ? 'data-persist-for="' . (int) $persist_for . '"' : ''; ?>
             <?php echo $slide_duration > 0 ? 'data-duration="' . (int) $slide_duration . '"' : ''; ?>
        >
            <!-- Background -->
            <div class="olo-proslider-bg">
                <?php echo $this->render_bg( $bg ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- background HTML built by render_bg() with esc_url()/esc_attr()/safe_color_css()/absint() internally ?>
                <?php
                $bg_type    = $bg['type'] ?? 'color';
                $ov_color   = $this->safe_color_css( $bg['overlay'] ?? 'var(--olo-color-dark, #000000)' );
                $ov_opacity = isset( $bg['overlayOpacity'] ) ? floatval( $bg['overlayOpacity'] ) : 0.3;
                // Sfumata dall'alto e/o dal basso (1.4.943): copre tutta la diapositiva, non solo la tela dei livelli, così
                // nelle finestre più alte del formato non si vede dove finisce il velo (coro Paganella, 2 nov 2026).
                $f_alto  = max( 0, min( 100, (int) ( $bg['overlayFadeTop'] ?? 0 ) ) );
                $f_basso = max( 0, min( 100, (int) ( $bg['overlayFadeBottom'] ?? 0 ) ) );
                $ov_fondo = $ov_color;
                if ( $f_alto || $f_basso ) {
                    $tappe    = [ ( $f_alto ? $ov_color : 'transparent' ) . ' 0%' ];
                    $tappe[]  = $f_alto ? 'transparent ' . $f_alto . '%' : '';
                    $tappe[]  = $f_basso ? 'transparent ' . ( 100 - $f_basso ) . '%' : '';
                    $tappe[]  = ( $f_basso ? $ov_color : 'transparent' ) . ' 100%';
                    $ov_fondo = 'linear-gradient(to bottom,' . implode( ',', array_filter( $tappe ) ) . ')';
                }
                if ( $bg_type !== 'transparent' && $ov_opacity > 0 && $ov_color ) :
                ?>
                    <div class="olo-proslider-overlay" style="background:<?php echo $ov_fondo; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- colour validated by the safe_color_css() whitelist above, stops are int-clamped; opacity is floatval()'d ?>;opacity:<?php echo (float) $ov_opacity; ?>"></div>
                <?php endif; ?>
            </div>

            <!-- Layers (scaled wrapper for proportional responsive) -->
            <?php
            $blend_layers  = [];
            $normal_layers = [];
            foreach ( $layers as $layer ) {
                $bm = $layer['blendMode'] ?? 'normal';
                if ( $bm !== 'normal' ) {
                    $blend_layers[] = $layer;
                } else {
                    $normal_layers[] = $layer;
                }
            }
            ?>
            <div class="mps-layers-wrap">
                <?php foreach ( $normal_layers as $layer ) : ?>
                    <?php echo $this->render_layer( $layer ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- layer HTML built by render_layer() with esc_attr()/esc_url()/safe_color_css()/absint()/floatval() internally ?>
                <?php endforeach; ?>
            </div>
            <?php
            // Blend-mode layers fuori dal wrapper scalato (transform crea stacking context isolato)
            foreach ( $blend_layers as $layer ) :
                echo $this->render_layer( $layer, true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- layer HTML built by render_layer() with esc_attr()/esc_url()/safe_color_css()/absint()/floatval() internally
            endforeach;
            ?>
        </div>
        <?php
        return ob_get_clean();
    }

    /* ─── Background ──────────────────────────────────────── */

    private function render_bg( $bg ) {
        $type = $bg['type'] ?? 'color';

        // Transparent
        if ( $type === 'transparent' ) {
            return '';
        }

        // Image
        if ( $type === 'image' && ! empty( $bg['image'] ) ) {
            $kb       = ! empty( $bg['kenBurns'] );
            $kb_class = '';
            $kb_style = '';
            if ( $kb ) {
                $scale    = floatval( $bg['kenBurnsScale'] ?? 1.2 );
                $dur      = absint( $bg['kenBurnsDuration'] ?? 8000 );
                $kb_dir   = ( $bg['kenBurnsDirection'] ?? 'in' ) === 'out' ? '-out' : '';
                $pan_x    = floatval( $bg['kenBurnsPanX'] ?? 0 );
                $pan_y    = floatval( $bg['kenBurnsPanY'] ?? 0 );
                $blur_s   = floatval( $bg['kenBurnsBlurStart'] ?? 0 );
                $blur_e   = floatval( $bg['kenBurnsBlurEnd'] ?? 0 );
                $has_adv  = ( $pan_x != 0 || $pan_y != 0 || $blur_s > 0 || $blur_e > 0 );

                if ( $has_adv ) {
                    $kb_class = ' olo-proslider-kenburns-adv';
                    $kb_style = '--mps-kb-scale:' . $scale . ';--mps-kb-dur:' . $dur . 'ms;'
                              . '--mps-kb-pan-x:' . $pan_x . '%;--mps-kb-pan-y:' . $pan_y . '%;'
                              . '--mps-kb-blur-start:' . $blur_s . 'px;--mps-kb-blur-end:' . $blur_e . 'px;';
                } else {
                    $kb_class = ' olo-proslider-kenburns' . $kb_dir;
                    $kb_style = '--mps-kb-scale:' . $scale . ';--mps-kb-dur:' . $dur . 'ms;';
                }
            }
            return '<img src="' . esc_url( $bg['image'] ) . '" alt="' . esc_attr__( 'Sfondo della slide', 'olobuilder' ) . '" class="olo-proslider-bg-img' . $kb_class . '" style="' . esc_attr( $kb_style ) . '" draggable="false" loading="lazy" />';
        }

        // Video — self hosted
        if ( $type === 'video' && ! empty( $bg['video'] ) ) {
            $url = $bg['video'];
            if ( preg_match( '/youtube\.com|youtu\.be/i', $url ) ) {
                $vid_id = $this->extract_youtube_id( $url );
                if ( $vid_id ) {
                    return '<iframe src="https://www.youtube-nocookie.com/embed/' . esc_attr( $vid_id ) . '?autoplay=1&mute=1&loop=1&playlist=' . esc_attr( $vid_id ) . '&controls=0&showinfo=0&rel=0&modestbranding=1&playsinline=1" allow="autoplay; encrypted-media" allowfullscreen loading="lazy"></iframe>';
                }
            }
            // Immagine d'attesa: si vede finché il video non parte. Dalla 1.4.1438 anche sul video che va da solo (prima
            // solo con «Segue lo scorrimento»): i 250 video dei temi la portavano e il sito la ignorava.
            $poster = ! empty( $bg['image'] ) ? ' poster="' . esc_url( $bg['image'] ) . '"' : '';
            // «Segue lo scorrimento» (1.4.959): il video non va da solo, lo porta avanti e indietro lo scorrimento (il JS).
            if ( ! empty( $bg['videoScroll'] ) ) {
                return '<video src="' . esc_url( $url ) . '"' . $poster . ' muted playsinline preload="auto" data-video-scorre="1"></video>';
            }
            return '<video src="' . esc_url( $url ) . '"' . $poster . ' autoplay muted loop playsinline></video>';
        }

        // Gradient
        if ( $type === 'gradient' ) {
            $from  = $this->safe_color_css( $bg['gradientFrom'] ?? 'var(--olo-color-dark, #1e293b)' );
            $to    = $this->safe_color_css( $bg['gradientTo'] ?? 'var(--olo-color-dark, #0f172a)' );
            $angle = absint( $bg['gradientAngle'] ?? 180 );
            return '<div style="width:100%;height:100%;background:linear-gradient(' . $angle . 'deg,' . $from . ',' . $to . ');"></div>';
        }

        // Color fallback
        $color = $this->safe_color_css( $bg['color'] ?? 'var(--olo-color-dark, #1e293b)' );
        return '<div style="width:100%;height:100%;background:' . ( $color ?: 'var(--olo-color-dark, #1e293b)' ) . ';"></div>';
    }

    /* ─── Layer ────────────────────────────────────────────── */

    /**
     * Le proporzioni bloccate di un livello («1:1», «16:9», «3:100»…) come larghezza / altezza, 0 se sono libere.
     * Larghezza e altezza sono percentuali della tela, e in uno slider alto quanto lo schermo la tela cambia forma con la
     * finestra: su un tablet in verticale un cerchio diventava una pillola. Con le proporzioni il livello sta nel suo
     * riquadro (larghezza × altezza), il più grande possibile e al centro: .mps-prop in olo-proslider.css.
     */
    private function rapporto_livello( $layer ) {
        $v = $layer['proporzioni'] ?? '';
        if ( ! is_string( $v ) || ! preg_match( '/^(\d{1,5}(?:\.\d{1,3})?):(\d{1,5}(?:\.\d{1,3})?)$/', trim( $v ), $m ) ) {
            return 0;
        }
        if ( ! is_numeric( $layer['width'] ?? null ) || ! is_numeric( $layer['height'] ?? null ) || floatval( $m[1] ) <= 0 || floatval( $m[2] ) <= 0 ) {
            return 0;
        }
        return round( floatval( $m[1] ) / floatval( $m[2] ), 5 );
    }

    private function render_layer( $layer, $outside_wrap = false ) {
        $type = $layer['type'] ?? 'text';
        $has_timeline = $this->layer_has_timeline( $layer );

        // Position style
        $x = floatval( $layer['x'] ?? 10 );
        $y = floatval( $layer['y'] ?? 30 );
        $w = $layer['width'] ?? 'auto';
        $h = $layer['height'] ?? 'auto';

        if ( $has_timeline ) {
            // Timeline layer: position gestita dal keyframe transform
            $style = 'left:0;top:0;';
        } else {
            $style = 'left:' . $x . '%;top:' . $y . '%;';
        }
        // Proporzioni bloccate (1.4.1541): larghezza e altezza passano come numeri, la misura la calcola il foglio di stile.
        $rapporto = $this->rapporto_livello( $layer );
        // For image layers with auto dimensions, default to 100% so the image fills the slide
        if ( $rapporto > 0 ) {
            $style .= '--mps-pw:' . floatval( $w ) . ';--mps-ph:' . floatval( $h ) . ';--mps-pr:' . $rapporto . ';';
        } elseif ( $type === 'image' && $w === 'auto' && $h === 'auto' ) {
            $style .= 'width:100%;height:100%;';
        } else {
            $style .= $w !== 'auto' ? 'width:' . floatval( $w ) . '%;' : '';
            $style .= $h !== 'auto' ? 'height:' . floatval( $h ) . '%;' : '';
        }

        // Animation data attrs
        $anim_attrs = '';
        if ( $has_timeline ) {
            $tl     = $layer['timeline'];
            $lay_id = preg_replace( '/[^a-zA-Z0-9_-]/', '', $layer['id'] ?? 'layer' );
            $anim_attrs .= ' data-timeline-name="mpsKf_' . esc_attr( $lay_id ) . '"';
            $anim_attrs .= ' data-timeline-dur="' . absint( $tl['duration'] ?? 3000 ) . 'ms"';
            $anim_attrs .= ' data-timeline-delay="' . absint( $tl['delay'] ?? 0 ) . 'ms"';
            $anim_attrs .= ' data-timeline-loop="' . ( ! empty( $tl['loop'] ) ? '1' : '0' ) . '"';
            // «Fine con la slide» spento: finita la timeline il livello esce subito (JS), senza aspettare la slide
            if ( isset( $tl['endWithSlide'] ) && false === $tl['endWithSlide'] ) {
                $anim_attrs .= ' data-timeline-end="0"';
            }
            // L'Uscita del livello anche con la linea del tempo (1.4.1472, «Uscita» nella scheda Animazione): effetto,
            // durata, ritardo e andamento. Senza (tutti i livelli fatti prima) esce con la dissolvenza rapida di sempre.
            if ( ! empty( $tl['uscita'] ) ) {
                $anim_attrs .= ' data-anim-out="' . esc_attr( $layer['animOut'] ?? 'fadeOutDown' ) . '"';
                $anim_attrs .= ' data-anim-out-duration="' . absint( $layer['animOutDuration'] ?? 600 ) . '"';
                $anim_attrs .= ' data-anim-out-delay="' . absint( $layer['animOutDelay'] ?? 0 ) . '"';
                $anim_attrs .= ' data-anim-easing="' . esc_attr( $this->easing_to_css( $layer['animEasing'] ?? 'ease' ) ) . '"';
            }
        } else {
            $anim_attrs .= ' data-anim-in="' . esc_attr( $layer['animIn'] ?? 'fadeInUp' ) . '"';
            $anim_attrs .= ' data-anim-in-duration="' . absint( $layer['animInDuration'] ?? 800 ) . '"';
            $anim_attrs .= ' data-anim-in-delay="' . absint( $layer['animInDelay'] ?? 200 ) . '"';
            $anim_attrs .= ' data-anim-out="' . esc_attr( $layer['animOut'] ?? 'fadeOutDown' ) . '"';
            $anim_attrs .= ' data-anim-out-duration="' . absint( $layer['animOutDuration'] ?? 600 ) . '"';
            $anim_attrs .= ' data-anim-out-delay="' . absint( $layer['animOutDelay'] ?? 0 ) . '"';
            // la curva arriva al JS già in CSS: l'editor offre anche le curve della timeline (expo, power, back…)
            $anim_attrs .= ' data-anim-easing="' . esc_attr( $this->easing_to_css( $layer['animEasing'] ?? 'ease' ) ) . '"';

            // Character animation
            if ( ! empty( $layer['charAnim'] ) && is_array( $layer['charAnim'] ) ) {
                $anim_attrs .= ' data-char-anim="1"';
                $anim_attrs .= ' data-char-stagger="' . absint( $layer['charAnim']['stagger'] ?? 30 ) . '"';
                // Partenza delle lettere (spostamento, rotazione, scala, opacità, sfocatura): le misure vanno al
                // livello come variabili e le lettere entrano con mpsCharCustom. Senza, entrano con l'ingresso del
                // livello, come prima. Yoyo: finito l'ingresso le lettere tornano indietro e avanti, sempre.
                $char_vars = $this->char_anim_vars( $layer['charAnim'] );
                if ( $char_vars ) {
                    $anim_attrs .= ' data-char-custom="1"';
                }
                if ( ! empty( $layer['charAnim']['yoyo'] ) ) {
                    $anim_attrs .= ' data-char-yoyo="1"';
                }
            }

            // Loop animation
            $loop_key = $layer['animLoop'] ?? 'none';
            if ( $loop_key !== 'none' ) {
                $anim_attrs .= ' data-anim-loop="' . esc_attr( $loop_key ) . '"';
                $anim_attrs .= ' data-anim-loop-dur="' . absint( $layer['animLoopDuration'] ?? 3000 ) . '"';
                $anim_attrs .= ' data-anim-loop-easing="' . esc_attr( $this->easing_to_css( $layer['animLoopEasing'] ?? 'ease-in-out' ) ) . '"';
            }
        }

        // Layer unique class (used for responsive CSS + hover)
        $lay_id      = preg_replace( '/[^a-zA-Z0-9_-]/', '', $layer['id'] ?? 'layer' );
        $layer_class = ' mps-layer-' . $lay_id . ( $rapporto > 0 ? ' mps-prop' : '' );

        // Hover effect CSS
        $hover_css  = '';
        if ( ! empty( $layer['hover'] ) && is_array( $layer['hover'] ) ) {
            $h         = $layer['hover'];
            $h_dur     = absint( $h['duration'] ?? 300 );
            $h_easing  = in_array( $h['easing'] ?? 'ease', ['ease','ease-in','ease-out','ease-in-out','linear'], true ) ? ( $h['easing'] ?? 'ease' ) : 'ease';
            // Transform. Con la linea del tempo il transform del livello è della sua animazione, che vince sul :hover: scala,
            // rotazione e spostamento vanno sulle proprietà singole (scale, rotate, translate), che si sommano al transform
            // (1.4.1472). Inclinazioni, rotazioni 3D, opacità e filtri lì non agiscono, e l'editor non li mostra.
            $h_parts   = [];
            if ( $has_timeline ) {
                $h_singole = '';
                if ( ( $h['scale'] ?? 1 ) != 1 ) { $h_singole .= 'scale:' . floatval( $h['scale'] ) . ';'; }
                $h_rot = floatval( $h['rotation'] ?? 0 );
                if ( 0.0 !== $h_rot ) {
                    // la «Rotazione» del livello sta già in rotate (in linea, vince sul foglio): si sommano
                    $rot_l = isset( $layer['rotazione'] ) && is_numeric( $layer['rotazione'] ) ? floatval( $layer['rotazione'] ) : 0;
                    $h_singole .= 'rotate:' . ( $rot_l + $h_rot ) . 'deg' . ( 0.0 !== $rot_l ? ' !important' : '' ) . ';';
                }
                if ( ( $h['x'] ?? 0 ) != 0 || ( $h['y'] ?? 0 ) != 0 ) { $h_singole .= 'translate:' . floatval( $h['x'] ?? 0 ) . '% ' . floatval( $h['y'] ?? 0 ) . '%;'; }
                $h_transform = $h_singole;
                $h           = array_merge( $h, [ 'opacity' => 100, 'blur' => 0, 'brightness' => 100, 'grayscale' => 0 ] );
            }
            if ( ! $has_timeline && ( $h['scale'] ?? 1 ) != 1 ) { $h_parts[] = 'scale(' . floatval( $h['scale'] ) . ')'; }
            if ( ! $has_timeline ) {
                if ( ( $h['rotation'] ?? 0 ) != 0 ) { $h_parts[] = 'rotateZ(' . floatval( $h['rotation'] ) . 'deg)'; }
                if ( ( $h['rotateX'] ?? 0 ) != 0 ) { $h_parts[] = 'rotateX(' . floatval( $h['rotateX'] ) . 'deg)'; }
                if ( ( $h['rotateY'] ?? 0 ) != 0 ) { $h_parts[] = 'rotateY(' . floatval( $h['rotateY'] ) . 'deg)'; }
                if ( ( $h['skewX'] ?? 0 ) != 0 ) { $h_parts[] = 'skewX(' . floatval( $h['skewX'] ) . 'deg)'; }
                if ( ( $h['skewY'] ?? 0 ) != 0 ) { $h_parts[] = 'skewY(' . floatval( $h['skewY'] ) . 'deg)'; }
                if ( ( $h['x'] ?? 0 ) != 0 ) { $h_parts[] = 'translateX(' . floatval( $h['x'] ) . '%)'; }
                if ( ( $h['y'] ?? 0 ) != 0 ) { $h_parts[] = 'translateY(' . floatval( $h['y'] ) . '%)'; }
                // 1.4.1477: con una rotazione 3D la prospettiva della linea del tempo (perspective(800px)): senza, la card si
                // stringeva e basta (m34 = 0)
                if ( $h_parts && ( ( $h['rotateX'] ?? 0 ) != 0 || ( $h['rotateY'] ?? 0 ) != 0 ) ) {
                    array_unshift( $h_parts, 'perspective(800px)' );
                }
                $h_transform = $h_parts ? 'transform:' . implode( ' ', $h_parts ) . ';' : '';
            }
            // Opacity
            $h_opacity = ( $h['opacity'] ?? 100 ) != 100 ? 'opacity:' . ( floatval( $h['opacity'] ) / 100 ) . ';' : '';
            // Colors
            $h_color_css = '';
            if ( ! empty( $h['color'] ) ) { $h_color_css .= 'color:' . $this->safe_color_css( $h['color'] ) . ';'; }
            if ( ! empty( $h['bgColor'] ) ) { $h_color_css .= 'background-color:' . $this->safe_color_css( $h['bgColor'] ) . ';'; }
            if ( ! empty( $h['borderColor'] ) ) { $h_color_css .= 'border-color:' . $this->safe_color_css( $h['borderColor'] ) . ';'; }
            if ( $h['borderRadius'] ?? '' !== '' ) {
                $h_br = floatval( $h['borderRadius'] );
                if ( $h_br > 0 ) { $h_color_css .= 'border-radius:' . $h_br . 'px;'; }
            }
            // Filters
            $h_filter_parts = [];
            if ( ( $h['blur'] ?? 0 ) > 0 ) { $h_filter_parts[] = 'blur(' . floatval( $h['blur'] ) . 'px)'; }
            if ( ( $h['brightness'] ?? 100 ) != 100 ) { $h_filter_parts[] = 'brightness(' . floatval( $h['brightness'] ) . '%)'; }
            if ( ( $h['grayscale'] ?? 0 ) > 0 ) { $h_filter_parts[] = 'grayscale(' . floatval( $h['grayscale'] ) . '%)'; }
            $h_filter_css = $h_filter_parts ? 'filter:' . implode( ' ', $h_filter_parts ) . ';' : '';
            // Cursor
            $h_cursor = '';
            if ( ! empty( $h['cursor'] ) ) { $h_cursor = 'cursor:' . esc_attr( $h['cursor'] ) . ';'; }
            // Compose
            $hover_props = $h_transform . $h_opacity . $h_color_css . $h_filter_css . $h_cursor;
            if ( $hover_props ) {
                // Il solo cursore non ha niente da far scorrere (1.4.1421): niente «transition: all», che animerebbe
                // anche il resto del livello.
                $h_transizione = $hover_props !== $h_cursor ? '.mps-layer-' . $lay_id . '{transition:all ' . $h_dur . 'ms ' . $h_easing . ';} ' : '';
                $hover_css     = $h_transizione . '.mps-layer-' . $lay_id . ':hover{' . $hover_props . '}';
            }
        }

        // Action data attribute
        $action_attr = '';
        if ( ! empty( $layer['action'] ) && is_array( $layer['action'] ) ) {
            $act = $layer['action'];
            if ( ( $act['type'] ?? 'none' ) !== 'none' ) {
                $action_attr = ' data-action="' . esc_attr( wp_json_encode( $act ) ) . '"';
            }
        }

        // Parallax depth data attribute
        $parallax_attr = '';
        $pdepth = absint( $layer['parallaxDepth'] ?? 0 );
        if ( $pdepth > 0 ) {
            $parallax_attr = ' data-parallax-depth="' . $pdepth . '"';
        }
        // Movimento con lo scorrimento (scrollMove): lo legge il JS, che muove il livello mentre la pagina scorre.
        $parallax_attr .= $this->scroll_move_attr( $layer );
        // Allineamento verticale del testo nel riquadro (solo con un'altezza): al centro o in fondo.
        $valign = $layer['textValign'] ?? 'top';
        if ( 'text' === $type && 'auto' !== $h && in_array( $valign, [ 'center', 'bottom' ], true ) ) {
            $style .= 'display:flex;flex-direction:column;justify-content:' . ( 'center' === $valign ? 'center' : 'flex-end' ) . ';';
        }

        // Blend mode
        $blend = $layer['blendMode'] ?? 'normal';
        $valid_blends = [ 'normal', 'multiply', 'screen', 'overlay', 'darken', 'lighten', 'color-dodge', 'color-burn', 'hard-light', 'soft-light', 'difference', 'exclusion', 'hue', 'saturation', 'color', 'luminosity' ];
        if ( in_array( $blend, $valid_blends, true ) && $blend !== 'normal' ) {
            $style .= 'mix-blend-mode:' . $blend . ';';
        }

        // L'aspetto del livello (bordo, raggio, sfondo, padding, ombra) si segna qui: col percorso di movimento passa
        // dal contenitore fermo a quello che si muove (più sotto), se no il contenuto correva e il tondo restava lì.
        $aspetto_da = strlen( $style );
        // Border — supporta lati individuali
        $valid_border_styles = [ 'solid', 'dashed', 'dotted', 'double' ];
        $bs = in_array( $layer['borderStyle'] ?? 'solid', $valid_border_styles, true ) ? ( $layer['borderStyle'] ?? 'solid' ) : 'solid';
        $bc = $this->safe_color_css( $layer['borderColor'] ?? '' ) ?: 'var(--olo-color-light, #ffffff)';
        if ( ! empty( $layer['borderWidthLinked'] ) === false && isset( $layer['borderWidthLinked'] ) && $layer['borderWidthLinked'] === false ) {
            $bwt = absint( $layer['borderWidthTop'] ?? 0 );
            $bwr = absint( $layer['borderWidthRight'] ?? 0 );
            $bwb = absint( $layer['borderWidthBottom'] ?? 0 );
            $bwl = absint( $layer['borderWidthLeft'] ?? 0 );
            if ( $bwt > 0 ) { $style .= 'border-top:' . $bwt . 'px ' . $bs . ' ' . $bc . ';'; }
            if ( $bwr > 0 ) { $style .= 'border-right:' . $bwr . 'px ' . $bs . ' ' . $bc . ';'; }
            if ( $bwb > 0 ) { $style .= 'border-bottom:' . $bwb . 'px ' . $bs . ' ' . $bc . ';'; }
            if ( $bwl > 0 ) { $style .= 'border-left:' . $bwl . 'px ' . $bs . ' ' . $bc . ';'; }
        } else {
            $bw = absint( $layer['borderWidth'] ?? 0 );
            if ( $bw > 0 ) {
                $style .= 'border:' . $bw . 'px ' . $bs . ' ' . $bc . ';';
            }
        }

        // Border radius — supporta angoli individuali
        if ( isset( $layer['borderRadiusLinked'] ) && $layer['borderRadiusLinked'] === false ) {
            $rtl = absint( $layer['borderRadiusTL'] ?? 0 );
            $rtr = absint( $layer['borderRadiusTR'] ?? 0 );
            $rbr = absint( $layer['borderRadiusBR'] ?? 0 );
            $rbl = absint( $layer['borderRadiusBL'] ?? 0 );
            if ( $rtl > 0 || $rtr > 0 || $rbr > 0 || $rbl > 0 ) {
                $style .= 'border-radius:' . $this->px_livello( $rtl, $outside_wrap ) . ' ' . $this->px_livello( $rtr, $outside_wrap ) . ' ' . $this->px_livello( $rbr, $outside_wrap ) . ' ' . $this->px_livello( $rbl, $outside_wrap ) . ';overflow:hidden;';
            }
        } else {
            $br = absint( $layer['borderRadius'] ?? 0 );
            if ( $br > 0 ) {
                $style .= 'border-radius:' . $this->px_livello( $br, $outside_wrap ) . ';overflow:hidden;';
            }
        }

        // Background sul wrapper
        $layer_bg = $this->safe_color_css( $layer['bgColor'] ?? '' );
        if ( $type === 'shape' ) {
            if ( ! empty( $layer['shapeGradient'] ) && is_array( $layer['shapeGradient'] ) ) {
                $sg = $layer['shapeGradient'];
                $sg_angle = intval( $sg['angle'] ?? 180 );
                $sg_from = $this->safe_color_css( $sg['from'] ?? '' ) ?: 'var(--olo-color-primary, #e1474f)';
                $sg_to = $this->safe_color_css( $sg['to'] ?? '' ) ?: 'var(--olo-color-accent, #f4a23b)';
                // Inizio sfumatura: il primo colore resta pieno fino a quel punto (velo dal lato del testo)
                $sg_stop = max( 0, min( 95, intval( $sg['fromStop'] ?? 0 ) ) );
                $style .= 'background:linear-gradient(' . $sg_angle . 'deg,' . $sg_from . ( $sg_stop > 0 ? ' ' . $sg_stop . '%' : '' ) . ',' . $sg_to . ');';
            } else {
                $style .= 'background-color:' . ( $layer_bg ?: 'var(--olo-color-primary, #e1474f)' ) . ';';
            }
        } elseif ( $type === 'button' ) {
            // Senza colore il pulsante prendeva un blu fisso (#2563eb) estraneo alla
            // palette: ora il primario del sito, col suo contrasto per il testo
            // (render_layer_content).
            $style .= 'background-color:' . ( $layer_bg ?: 'var(--olo-color-primary, #e1474f)' ) . ';';
        } elseif ( $type === 'text' || $type === 'icon' ) {
            if ( $layer_bg ) { $style .= 'background-color:' . $layer_bg . ';'; }
        }

        // Padding — supporta lati individuali
        if ( ! in_array( $type, [ 'image', 'video' ], true ) ) {
            if ( isset( $layer['paddingLinked'] ) && $layer['paddingLinked'] === false ) {
                $pt = absint( $layer['paddingTop'] ?? 0 );
                $pr = absint( $layer['paddingRight'] ?? 0 );
                $pb = absint( $layer['paddingBottom'] ?? 0 );
                $pl = absint( $layer['paddingLeft'] ?? 0 );
                if ( $pt > 0 || $pr > 0 || $pb > 0 || $pl > 0 ) {
                    $style .= 'padding:' . $this->px_livello( $pt, $outside_wrap ) . ' ' . $this->px_livello( $pr, $outside_wrap ) . ' ' . $this->px_livello( $pb, $outside_wrap ) . ' ' . $this->px_livello( $pl, $outside_wrap ) . ';';
                }
            } else {
                $layer_pad = absint( $layer['padding'] ?? 0 );
                if ( $layer_pad > 0 ) {
                    if ( $type === 'button' ) {
                        $style .= 'padding:' . $this->px_livello( $layer_pad, $outside_wrap ) . ' ' . $this->px_livello( $layer_pad * 2, $outside_wrap ) . ';';
                    } else {
                        $style .= 'padding:' . $this->px_livello( $layer_pad, $outside_wrap ) . ';';
                    }
                }
            }
        }

        // Box shadow — drop-shadow per icone trasparenti (segue forma SVG),
        // box-shadow per tutti gli altri (segue border-radius del div)
        if ( ! empty( $layer['boxShadow'] ) && is_array( $layer['boxShadow'] ) ) {
            $sh = $layer['boxShadow'];
            $sh_x = intval( $sh['x'] ?? 0 );
            $sh_y = intval( $sh['y'] ?? 4 );
            $sh_blur = absint( $sh['blur'] ?? 10 );
            $sh_spread = intval( $sh['spread'] ?? 0 );
            $sh_color = $this->safe_color_css( $sh['color'] ?? '' ) ?: 'color-mix(in srgb, var(--olo-color-dark, #000000) 30%, transparent)'; // (1.4.1455) ripiego dalla palette, non nero fisso
            $is_transparent_icon = ( $type === 'icon' && empty( $layer['bgColor'] ) );
            if ( $is_transparent_icon ) {
                $style .= 'filter:drop-shadow(' . $sh_x . 'px ' . $sh_y . 'px ' . $sh_blur . 'px ' . $sh_color . ');';
            } else {
                $style .= 'box-shadow:' . $sh_x . 'px ' . $sh_y . 'px ' . $sh_blur . 'px ' . $sh_spread . 'px ' . $sh_color . ';';
            }
        }

        $aspetto_a = strlen( $style );

        // CSS filters (image/video; sulle forme la sola sfocatura, 1.4.1462: aloni e macchie di luce di Respiro e Nove lune,
        // prima scritta nei temi ma mai disegnata)
        if ( in_array( $type, [ 'image', 'video', 'shape' ], true ) ) {
            $filter_parts = $this->filtri_livello( $layer, $type );
            if ( $filter_parts ) {
                $style .= 'filter:' . implode( ' ', $filter_parts ) . ';';
            }
        }

        // Backdrop filter (glassmorphism - tutti i tipi)
        $bd_parts = [];
        $bd_blur = floatval( $layer['backdropBlur'] ?? 0 );
        $bd_bright = floatval( $layer['backdropBrightness'] ?? 100 );
        $bd_gray = floatval( $layer['backdropGrayscale'] ?? 0 );
        // Inverti, contrasto, saturazione e rotazione della tinta di ciò che sta dietro (1.4.959): un riquadro che fa da
        // lastra ai raggi X, da negativo, da vetro colorato sopra il video.
        $bd_contrast = floatval( $layer['backdropContrast'] ?? 100 );
        $bd_sat = floatval( $layer['backdropSaturate'] ?? 100 );
        $bd_invert = floatval( $layer['backdropInvert'] ?? 0 );
        $bd_hue = floatval( $layer['backdropHueRotate'] ?? 0 );
        if ( $bd_blur > 0 ) { $bd_parts[] = 'blur(' . $bd_blur . 'px)'; }
        if ( $bd_bright != 100 ) { $bd_parts[] = 'brightness(' . $bd_bright . '%)'; }
        if ( $bd_gray > 0 ) { $bd_parts[] = 'grayscale(' . $bd_gray . '%)'; }
        if ( $bd_contrast != 100 ) { $bd_parts[] = 'contrast(' . $bd_contrast . '%)'; }
        if ( $bd_sat != 100 ) { $bd_parts[] = 'saturate(' . $bd_sat . '%)'; }
        if ( $bd_invert > 0 ) { $bd_parts[] = 'invert(' . $bd_invert . '%)'; }
        if ( $bd_hue > 0 ) { $bd_parts[] = 'hue-rotate(' . $bd_hue . 'deg)'; }
        if ( $bd_parts ) {
            $style .= 'backdrop-filter:' . implode( ' ', $bd_parts ) . ';-webkit-backdrop-filter:' . implode( ' ', $bd_parts ) . ';';
        }

        // Cursor
        $cursor = $layer['cursor'] ?? 'auto';
        if ( $cursor !== 'auto' ) {
            $style .= 'cursor:' . esc_attr( $cursor ) . ';';
        }

        // Initially hidden: layer parte nascosto, mostrabile via action toggleLayer
        if ( ! empty( $layer['initiallyHidden'] ) ) {
            $style .= 'display:none;';
        }

        if ( ! $has_timeline && ! empty( $layer['charAnim'] ) && is_array( $layer['charAnim'] ) ) {
            $style .= $this->char_anim_vars( $layer['charAnim'] );
        }

        // Maschera d'ingresso (clip-path): il livello si svela dal riquadro impostato a tutto il livello, con
        // durata, ritardo e curva dell'ingresso (mpsMaskReveal, letto dal JS). Le timeline hanno la loro maschera
        // nei keyframe. Prima la maschera si salvava e nessuno la leggeva.
        $mask_attr = '';
        if ( ! $has_timeline && ! empty( $layer['mask'] ) && is_array( $layer['mask'] ) ) {
            $mk = $layer['mask'];
            $mt = max( 0, min( 100, floatval( $mk['top'] ?? 0 ) ) );
            $mr = max( 0, min( 100, floatval( $mk['right'] ?? 0 ) ) );
            $mb = max( 0, min( 100, floatval( $mk['bottom'] ?? 0 ) ) );
            $ml = max( 0, min( 100, floatval( $mk['left'] ?? 0 ) ) );
            if ( $mt + $mr + $mb + $ml > 0 ) {
                $style    .= '--mps-m:inset(' . $mt . '% ' . $mr . '% ' . $mb . '% ' . $ml . '%);';
                $mask_attr = ' data-mask="1"';
            }
        }

        // Parallasse del livello (oggetto dell'editor: mouse, scorrimento o entrambi, profondità, inclinazione 3D,
        // velocità): agisce anche senza la parallasse dello slider, che legge solo la profondità numerica.
        $lpx_attr = '';
        if ( ! empty( $layer['parallax'] ) && is_array( $layer['parallax'] ) ) {
            $lp       = $layer['parallax'];
            $lpx      = [
                't' => in_array( $lp['type'] ?? 'mouse', [ 'mouse', 'scroll', 'both' ], true ) ? $lp['type'] : 'mouse',
                'd' => max( 1, min( 20, absint( $lp['depth'] ?? 5 ) ) ),
                'r' => ! empty( $lp['tilt3d'] ) ? 1 : 0,
                's' => max( 0.1, min( 2, floatval( $lp['scrollSpeed'] ?? 0.5 ) ) ),
            ];
            $lpx_attr = ' data-lpx="' . esc_attr( wp_json_encode( $lpx ) ) . '"';
        }

        // Ken Burns del livello immagine: l'immagine si muove dentro la cornice del livello
        if ( $type === 'image' && ! empty( $layer['kenBurns'] ) && is_array( $layer['kenBurns'] ) && false === strpos( $style, 'overflow:hidden' ) ) {
            $style .= 'overflow:hidden;';
        }

        // Percorso di movimento: il contenuto corre lungo un tracciato SVG (in px della tela, dal punto in cui il
        // livello è posato), con durata, ripetizione, curva e rotazione lungo il percorso (JS, Web Animations).
        $mp_open  = '';
        $mp_close = '';
        if ( ! empty( $layer['motionPath'] ) && is_array( $layer['motionPath'] ) ) {
            $mpd = trim( preg_replace( '/[^MmLlHhVvCcSsQqTtAaZz0-9,.\s\-eE]/', '', (string) ( $layer['motionPath']['path'] ?? '' ) ) );
            if ( '' !== $mpd ) {
                $mpc      = [
                    'p' => $mpd,
                    'd' => max( 500, min( 120000, absint( $layer['motionPath']['duration'] ?? 3000 ) ) ),
                    'r' => ! empty( $layer['motionPath']['autoRotate'] ) ? 1 : 0,
                    'l' => ( isset( $layer['motionPath']['loop'] ) && false === $layer['motionPath']['loop'] ) ? 0 : 1,
                    'e' => $this->easing_to_css( $layer['motionPath']['easing'] ?? 'linear' ),
                ];
                // 1.4.1473: dimensione (k, 10–400 % → 0,1–4), «Segue la larghezza dello slider» (a) e ritardo proprio (w, ms).
                // Mancanti = com'era: il tracciato in px della tela, dall'ingresso del livello.
                $mp_o     = $layer['motionPath'];
                $mp_scala = isset( $mp_o['scala'] ) && is_numeric( $mp_o['scala'] ) ? max( 10, min( 400, floatval( $mp_o['scala'] ) ) ) : 100.0;
                if ( 100.0 !== (float) $mp_scala ) {
                    $mpc['k'] = round( $mp_scala / 100, 4 );
                }
                if ( ! empty( $mp_o['adatta'] ) ) {
                    $mpc['a'] = 1;
                }
                $mp_rit = min( 60000, absint( $mp_o['ritardo'] ?? 0 ) );
                if ( $mp_rit > 0 ) {
                    $mpc['w'] = $mp_rit;
                }
                // Il contenitore che corre prende tutto il livello e il suo aspetto (bordo, raggio, sfondo, ombra): prima
                // restavano sul contenitore fermo, e un tondo col bordo restava al suo posto mentre la foto ne usciva.
                $aspetto  = substr( $style, $aspetto_da, $aspetto_a - $aspetto_da );
                $style    = substr( $style, 0, $aspetto_da ) . substr( $style, $aspetto_a );
                $mp_open  = '<div class="mps-mp" data-mp="' . esc_attr( wp_json_encode( $mpc ) ) . '" style="'
                    . esc_attr( 'width:100%;height:100%;box-sizing:border-box;' . $aspetto ) . '">';
                $mp_close = '</div>';
            }
        }

        // SFX block reveal
        $sfx_class = '';
        $sfx_style = '';
        if ( ! empty( $layer['sfx'] ) && is_array( $layer['sfx'] ) ) {
            $sfx        = $layer['sfx'];
            $sfx_effect = $sfx['effect'] ?? 'blockRight';
            $sfx_color  = $this->safe_color_css( $sfx['color'] ?? '#ffffff' ) ?: 'var(--olo-color-light, #ffffff)';
            $sfx_dur    = absint( $sfx['duration'] ?? 800 );
            $sfx_class  = ' mps-sfx-block';
            $sfx_style  = '--mps-sfx-color:' . $sfx_color . ';--mps-sfx-dur:' . $sfx_dur . 'ms;--mps-sfx-effect:' . esc_attr( $sfx_effect ) . ';';
            $style .= $sfx_style;
        }

        ob_start();
        if ( $hover_css ) {
            echo '<style>' . $hover_css . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- hover CSS built above exclusively from floatval()/absint() values, safe_color_css() colours, in_array()-whitelisted easing, esc_attr()'d cursor and the regex-cleaned layer id
        }
        ?>
        <?php
        $custom_class = sanitize_html_class( $layer['customClass'] ?? '' );
        $custom_id = sanitize_html_class( $layer['customId'] ?? '' );
        // «Colore del contorno» dell'azione (1.4.1421): il contorno del livello scelto («Imposta uno stato») e di quello
        // raggiunto con la tastiera. Prima si poteva cambiare solo dal CSS su misura (--mps-attivo).
        if ( $action_attr ) {
            $segno = $this->safe_color_css( (string) ( $layer['action']['segno'] ?? '' ) );
            if ( '' !== $segno ) { $style .= '--mps-attivo:' . $segno . ';'; }
        }
        // I comandi che prima si scrivevano nel CSS su misura (1.4.1430, scripts/temi/css_comandi.py): nello stesso punto
        // dello stile in cui stava il CSS, così la resa resta identica. L'immagine nella forma è scritta in forma breve
        // («background:»), che come prima toglie il colore della forma.
        $origine = trim( (string) ( $layer['origine'] ?? '' ) );
        if ( '' !== $origine && preg_match( '/^[a-z0-9.%\s-]{1,40}$/i', $origine ) ) { $style .= 'transform-origin:' . $origine . ';'; }
        if ( ! empty( $layer['retroNascosto'] ) ) { $style .= 'backface-visibility:hidden;-webkit-backface-visibility:hidden;'; }
        if ( ! empty( $layer['unaRiga'] ) ) { $style .= 'white-space:nowrap;'; }
        $rotazione = isset( $layer['rotazione'] ) && is_numeric( $layer['rotazione'] ) ? floatval( $layer['rotazione'] ) : 0;
        if ( 0.0 !== $rotazione ) { $style .= 'rotate:' . $rotazione . 'deg;'; }
        $forma_img = 'shape' === $type ? trim( (string) ( $layer['shapeImage'] ?? '' ) ) : '';
        if ( '' !== $forma_img && ! preg_match( '/[\s"\'()\\\\<>]/', $forma_img ) ) {
            $fi_pos = trim( (string) ( $layer['shapeImagePos'] ?? '' ) );
            $fi_dim = trim( (string) ( $layer['shapeImageSize'] ?? '' ) );
            // senza valore l'immagine NON si ripete (1.4.1469), come dice la casella «Ripeti come una trama» spenta: prima
            // il CSS ripeteva di serie e la casella mostrava il contrario di quello che si vedeva (Capitonne)
            $fi_rip = in_array( $layer['shapeImageRepeat'] ?? '', [ 'no-repeat', 'repeat', 'repeat-x', 'repeat-y' ], true ) ? $layer['shapeImageRepeat'] : 'no-repeat';
            $fi_pos = preg_match( '/^[a-z0-9.%\s-]{1,40}$/i', $fi_pos ) ? $fi_pos : 'center';
            $fi_dim = preg_match( '/^[a-z0-9.%\s-]{1,40}$/i', $fi_dim ) ? $fi_dim : 'cover';
            $style .= 'background:url("' . esc_attr( $forma_img ) . '") ' . $fi_pos . ' / ' . $fi_dim . ( $fi_rip ? ' ' . $fi_rip : '' ) . ';';
        }
        $style .= $this->comandi_ex_css( $layer, $type );
        $custom_css_inline = sanitize_text_field( $layer['customCSS'] ?? '' );
        if ( $custom_css_inline ) { $style .= $custom_css_inline; }
        ?>
        <?php
        // Un livello che agisce al clic e non è un pulsante si raggiunge anche con la tastiera (Invio o Spazio).
        if ( $action_attr && 'button' !== $type ) {
            $etichetta_az = sanitize_text_field( $layer['action']['label'] ?? '' );
            if ( '' === $etichetta_az ) {
                $etichetta_az = wp_strip_all_tags( (string) ( $layer['imageAlt'] ?? $layer['content'] ?? '' ) );
            }
            $action_attr .= ' role="button" tabindex="0"' . ( '' !== $etichetta_az ? ' aria-label="' . esc_attr( $etichetta_az ) . '"' : '' );
        }
        // Il pulsante che imposta lo stato già in vigore all'avvio parte «premuto».
        if ( $action_attr && 'setState' === ( $layer['action']['type'] ?? '' ) ) {
            $az_n    = sanitize_key( $layer['action']['target'] ?? '' );
            $az_v    = sanitize_text_field( (string) ( $layer['action']['value'] ?? '' ) );
            $premuto = '' !== $az_n && ( $this->stati_iniziali[ $az_n ] ?? '' ) === $az_v;
            $action_attr .= ' aria-pressed="' . ( $premuto ? 'true' : 'false' ) . '"';
            if ( $premuto ) {
                $layer_class .= ' mps-stato-attivo';
            }
        }
        ?>
        <div class="olo-proslider-layer<?php echo esc_attr( $layer_class . $sfx_class . ( $custom_class ? ' ' . $custom_class : '' ) . ( $outside_wrap ? ' mps-blend-layer' : '' ) ); ?>"<?php echo $custom_id ? ' id="' . esc_attr( $custom_id ) . '"' : ''; ?> style="<?php echo esc_attr( $style ); ?>"<?php echo $anim_attrs . $action_attr . $parallax_attr . $mask_attr . $lpx_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attribute strings built above with esc_attr()/absint() around every dynamic value ?><?php echo $sfx_class ? ' data-sfx-effect="' . esc_attr( $layer['sfx']['effect'] ?? 'blockRight' ) . '"' : ''; ?>>
            <?php echo $mp_open . $this->render_layer_content( $layer, $type, $outside_wrap ) . $mp_close; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- content HTML built by render_layer_content() with esc_attr()/esc_url()/esc_html()/safe_richtext_content() internally ?>
        </div>
        <?php
        return $this->avvolgi_stato( $layer, ob_get_clean() );
    }

    /**
     * Il resto dei comandi che nei temi erano CSS su misura (1.4.1431, scripts/temi/css_comandi.py). Utente, 24 nov 2026:
     * «non devono esserci css personalizzati o hardcoded nelle cose fatte con pro slider ma comandi usabili da chiunque».
     * Ogni valore passa da un controllo (colori con safe_color_css, misure con una regola stretta); lo stile esce nello
     * stesso punto in cui stava il CSS, così la resa dei temi resta identica.
     */
    private function comandi_ex_css( $layer, $type ) {
        $out    = '';
        $misura = '/^-?\d*\.?\d+(px|%|em|rem|vw|vh)?$/';
        // Sfumature della forma: una o più, lineari o radiali, anche ripetute, col colore sotto o sul colore della forma
        if ( 'shape' === $type && ! empty( $layer['sfondoForma'] ) && is_array( $layer['sfondoForma'] ) ) {
            $parti = [];
            foreach ( $layer['sfondoForma'] as $g ) {
                $css = is_array( $g ) ? $this->sfumatura_css( $g, $misura ) : '';
                if ( '' !== $css ) { $parti[] = $css; }
            }
            if ( $parti ) {
                if ( ! empty( $layer['sfondoFormaSulColore'] ) ) {
                    $out .= 'background-image:' . implode( ',', $parti ) . ';';
                } else {
                    $col  = $this->safe_color_css( (string) ( $layer['sfondoFormaColore'] ?? '' ) );
                    $out .= 'background:' . implode( ',', $parti ) . ( $col ? ',' . $col : '' ) . ';';
                }
            }
        }
        // Più ombre, anche interne
        if ( ! empty( $layer['ombre'] ) && is_array( $layer['ombre'] ) ) {
            $om = [];
            foreach ( $layer['ombre'] as $o ) {
                if ( ! is_array( $o ) ) { continue; }
                $c = $this->safe_color_css( (string) ( $o['color'] ?? '' ) ) ?: 'color-mix(in srgb, var(--olo-color-dark, #000000) 30%, transparent)';
                $om[] = ( ! empty( $o['inset'] ) ? 'inset ' : '' ) . intval( $o['x'] ?? 0 ) . 'px ' . intval( $o['y'] ?? 0 ) . 'px ' . absint( $o['blur'] ?? 0 ) . 'px ' . intval( $o['spread'] ?? 0 ) . 'px ' . $c;
            }
            if ( $om ) { $out .= 'box-shadow:' . implode( ',', $om ) . ';'; }
        }
        // Ombra che segue la forma (drop-shadow: il contorno visibile, non il riquadro). Sulle immagini si aggiunge ai
        // filtri (luminosità, contrasto…): in CSS vince un solo «filter», e da sola li cancellerebbe.
        if ( ! empty( $layer['ombraForma'] ) && is_array( $layer['ombraForma'] ) ) {
            $o     = $layer['ombraForma'];
            $c     = $this->safe_color_css( (string) ( $o['color'] ?? '' ) ) ?: 'color-mix(in srgb, var(--olo-color-dark, #000000) 40%, transparent)';
            $prima = $this->filtri_livello( $layer, $type );
            $out  .= 'filter:' . ( $prima ? implode( ' ', $prima ) . ' ' : '' ) . 'drop-shadow(' . intval( $o['x'] ?? 0 ) . 'px ' . intval( $o['y'] ?? 0 ) . 'px ' . absint( $o['blur'] ?? 0 ) . 'px ' . $c . ');';
        }
        // Il colore che cambia sfumando (es. quando una scelta lo cambia)
        if ( ! empty( $layer['sfumaColori'] ) ) {
            $out .= 'transition:background-color ' . min( 5000, absint( $layer['sfumaColori'] ) ) . 'ms ease;';
        }
        // Ritaglio a punti
        if ( ! empty( $layer['ritaglio'] ) && is_array( $layer['ritaglio'] ) && count( $layer['ritaglio'] ) >= 3 ) {
            $pt = [];
            foreach ( $layer['ritaglio'] as $p ) {
                if ( is_array( $p ) && 2 === count( $p ) && preg_match( $misura, (string) $p[0] ) && preg_match( $misura, (string) $p[1] ) ) {
                    $pt[] = $p[0] . ' ' . $p[1];
                }
            }
            if ( count( $pt ) >= 3 ) { $out .= 'clip-path:polygon(' . implode( ',', $pt ) . ');'; }
        }
        // Nasce dove si clicca: segue il punto del clic che ha portato lo stato a quel valore
        $segui = sanitize_key( (string) ( $layer['seguiClic'] ?? '' ) );
        if ( '' !== $segui ) { $out .= 'translate:var(--mps-clic-x-' . $segui . ',0px) var(--mps-clic-y-' . $segui . ',0px);'; }
        if ( ! empty( $layer['clicPassanti'] ) ) { $out .= 'pointer-events:none;'; }
        if ( ! empty( $layer['ritaglia'] ) ) { $out .= 'overflow:hidden;'; }
        if ( isset( $layer['fontWdth'] ) && is_numeric( $layer['fontWdth'] ) ) { $out .= 'font-variation-settings:"wdth" ' . floatval( $layer['fontWdth'] ) . ';'; }
        // Bordi sfumati: il livello svanisce verso i bordi, pieno fino a quella percentuale
        if ( ! empty( $layer['bordiSfumati'] ) ) {
            $n    = max( 0, min( 99, absint( $layer['bordiSfumati'] ) ) );
            $m    = 'radial-gradient(closest-side,#000 ' . $n . '%,transparent 100%)';
            $out .= '-webkit-mask-image:' . $m . ';mask-image:' . $m . ';';
        }
        return $out;
    }

    /** I filtri di un'immagine o di un video (luminosità, contrasto, saturazione…), come parti di «filter». */
    /** I filtri di un livello: tutti per immagini e video, la sola sfocatura per le forme (1.4.1462), niente per gli altri. */
    private function filtri_livello( $layer, $type ) {
        if ( in_array( $type, [ 'image', 'video' ], true ) ) {
            return $this->filtri_immagine( $layer );
        }
        $sf = floatval( $layer['filterBlur'] ?? 0 );
        return ( 'shape' === $type && $sf > 0 ) ? [ 'blur(' . $sf . 'px)' ] : [];
    }

    private function filtri_immagine( $layer ) {
        $p   = [];
        $fb  = floatval( $layer['filterBrightness'] ?? 100 );
        $fc  = floatval( $layer['filterContrast'] ?? 100 );
        $fs  = floatval( $layer['filterSaturate'] ?? 100 );
        $fg  = floatval( $layer['filterGrayscale'] ?? 0 );
        $fh  = floatval( $layer['filterHueRotate'] ?? 0 );
        $fbl = floatval( $layer['filterBlur'] ?? 0 );
        $fse = floatval( $layer['filterSepia'] ?? 0 );
        $fin = floatval( $layer['filterInvert'] ?? 0 );
        if ( $fb != 100 ) { $p[] = 'brightness(' . $fb . '%)'; }
        if ( $fc != 100 ) { $p[] = 'contrast(' . $fc . '%)'; }
        if ( $fs != 100 ) { $p[] = 'saturate(' . $fs . '%)'; }
        if ( $fg > 0 ) { $p[] = 'grayscale(' . $fg . '%)'; }
        if ( $fh > 0 ) { $p[] = 'hue-rotate(' . $fh . 'deg)'; }
        if ( $fbl > 0 ) { $p[] = 'blur(' . $fbl . 'px)'; }
        if ( $fse > 0 ) { $p[] = 'sepia(' . $fse . '%)'; }
        if ( $fin > 0 ) { $p[] = 'invert(' . $fin . '%)'; }
        return $p;
    }

    /** Una sfumatura dai comandi: {tipo, ripeti, angolo | forma, dimensione, posizione, tappe: [{colore, da, a}]}. */
    private function sfumatura_css( $g, $misura ) {
        $tappe = [];
        foreach ( (array) ( $g['tappe'] ?? [] ) as $t ) {
            $c = is_array( $t ) ? $this->safe_color_css( (string) ( $t['colore'] ?? '' ) ) : '';
            if ( '' === $c ) { continue; }
            foreach ( [ 'da', 'a' ] as $k ) {
                $v = trim( (string) ( $t[ $k ] ?? '' ) );
                if ( '' !== $v && preg_match( $misura, $v ) ) { $c .= ' ' . $v; }
            }
            $tappe[] = $c;
        }
        if ( count( $tappe ) < 2 ) { return ''; }
        $radiale = 'radiale' === ( $g['tipo'] ?? '' );
        $testa   = '';
        if ( $radiale ) {
            $forma = in_array( $g['forma'] ?? '', [ 'circle', 'ellipse' ], true ) ? $g['forma'] : '';
            $dim   = trim( (string) ( $g['dimensione'] ?? '' ) );
            $dim   = preg_match( '/^[a-z0-9.%\s-]{1,40}$/i', $dim ) ? $dim : '';
            $pos   = trim( (string) ( $g['posizione'] ?? '' ) );
            $pos   = preg_match( '/^[a-z0-9.%\s-]{1,40}$/i', $pos ) ? $pos : '';
            $testa = trim( $forma . ' ' . $dim );
            if ( '' !== $pos ) { $testa = trim( $testa . ' at ' . $pos ); }
        } elseif ( isset( $g['angolo'] ) && is_numeric( $g['angolo'] ) ) {
            $testa = ( floatval( $g['angolo'] ) + 0 ) . 'deg';
        }
        return ( ! empty( $g['ripeti'] ) ? 'repeating-' : '' ) . ( $radiale ? 'radial' : 'linear' ) . '-gradient(' . ( '' !== $testa ? $testa . ',' : '' ) . implode( ',', $tappe ) . ')';
    }

    /** Valori degli stati all'avvio: «luce=spenta; tinta=bianco» → [ 'luce' => 'spenta', 'tinta' => 'bianco' ]. */
    private static function leggi_stati( $testo ) {
        $out = [];
        foreach ( preg_split( '/[;\n]+/', (string) $testo ) as $coppia ) {
            $parti = explode( '=', $coppia, 2 );
            $nome  = sanitize_key( trim( $parti[0] ) );
            if ( '' !== $nome ) {
                $out[ $nome ] = isset( $parti[1] ) ? sanitize_text_field( trim( $parti[1] ) ) : '';
            }
        }
        return $out;
    }

    /** Il valore dello stato è fra quelli della condizione? «a,b» = uno dei due; «!a,b» = nessuno dei due. */
    private static function stato_vale( $condizione, $valore ) {
        $condizione = trim( (string) $condizione );
        $neg        = '' !== $condizione && '!' === $condizione[0];
        $lista      = array_map( 'trim', explode( ',', $neg ? substr( $condizione, 1 ) : $condizione ) );
        $dentro     = in_array( (string) $valore, $lista, true );
        return $neg ? ! $dentro : $dentro;
    }

    /**
     * «Visibile solo in uno stato» (1.4.981): il livello sta in un involucro grande quanto la tela, che si mostra e si
     * nasconde con una dissolvenza (e uno spostamento a scelta) quando lo stato cambia. L'involucro, non il livello,
     * perché il livello ha già le sue animazioni d'ingresso e di scorrimento sull'opacità e sul transform.
     */
    private function avvolgi_stato( $layer, $html ) {
        $st   = isset( $layer['stato'] ) && is_array( $layer['stato'] ) ? $layer['stato'] : [];
        $nome = sanitize_key( $st['nome'] ?? '' );
        if ( '' === $nome ) {
            return $html;
        }
        $vale     = sanitize_text_field( (string) ( $st['vale'] ?? '' ) );
        $effetto  = in_array( $st['effetto'] ?? 'fade', [ 'fade', 'su', 'giu', 'sinistra', 'destra', 'zoom', 'nessuno' ], true ) ? ( $st['effetto'] ?? 'fade' ) : 'fade';
        $durata   = min( 4000, absint( $st['durata'] ?? 600 ) );
        $ritardo  = min( 4000, absint( $st['ritardo'] ?? 0 ) );
        $visibile = self::stato_vale( $vale, $this->stati_iniziali[ $nome ] ?? '' );
        return '<div class="mps-stato' . ( $visibile ? '' : ' mps-stato--via' ) . '" data-stato="' . esc_attr( $nome ) . '" data-stato-vale="'
            . esc_attr( $vale ) . '" data-stato-effetto="' . esc_attr( $effetto ) . '"' . ( $visibile ? '' : ' aria-hidden="true"' )
            . ' style="--st-d:' . $durata . 'ms;--st-r:' . $ritardo . 'ms">' . $html . '</div>';
    }

    /**
     * Misura in px di un livello. I livelli con fusione stanno fuori dalla tela scalata (il transform isolerebbe
     * la fusione): le loro misure si moltiplicano per --mps-k, la scala dello slider (1 dentro la tela).
     */
    private function px_livello( $n, $fuori ) {
        return $fuori ? 'calc(' . $n . 'px * var(--mps-k, 1))' : $n . 'px';
    }

    /**
     * Il carattere più piccolo che un testo può avere SULLO SCHERMO (17 nov 2026). Il Pro Slider riduce la tela col
     * dispositivo (a 820 px la tela del tablet è a 0,8, a 390 quella del telefono a 0,61): i testi disegnati per la
     * tela finivano a 8–12 px. Paragrafi (testi da 40 caratteri, non in maiuscolo) almeno 14 px, le altre scritte e
     * i pulsanti almeno 11. 0 = nessun minimo (altri tipi di livello).
     */
    private function minimo_leggibile( $layer, $type ) {
        if ( 'button' === $type ) {
            return 11;
        }
        if ( 'text' !== $type ) {
            return 0;
        }
        $testo     = trim( wp_strip_all_tags( (string) ( $layer['content'] ?? '' ) ) );
        $maiuscolo = 'uppercase' === ( $layer['textTransform'] ?? '' );
        return ( mb_strlen( $testo ) >= 40 && ! $maiuscolo ) ? 14 : 11;
    }

    /**
     * Il carattere del livello col minimo leggibile: dentro la tela scalata --mps-k vale 1 e --mps-den è la scala
     * (olo-proslider.css: un minimo di 14 px sullo schermo è 14 / scala sulla tela); fuori dalla tela (livelli con
     * fusione) --mps-k è la scala e --mps-den non c'è (1). La scala la scrive il runtime (--mps-scala).
     */
    private function carattere_leggibile( $n, $minimo ) {
        $base = 'calc(' . $n . 'px * var(--mps-k, 1))';
        return $minimo ? 'max(' . $base . ', calc(' . $minimo . 'px / var(--mps-den, 1)))' : $base;
    }

    private function render_layer_content( $layer, $type, $fuori = false ) {
        $font_size   = in_array( $type, [ 'text', 'button' ], true )
            ? $this->carattere_leggibile( absint( $layer['fontSize'] ?? 24 ), $this->minimo_leggibile( $layer, $type ) )
            : $this->px_livello( absint( $layer['fontSize'] ?? 24 ), $fuori );
        $font_weight = esc_attr( $layer['fontWeight'] ?? '700' );
        $font_style  = esc_attr( $layer['fontStyle'] ?? 'normal' );
        $color       = $this->safe_color_css( $layer['color'] ?? 'var(--olo-color-light, #ffffff)' );
        $text_align  = esc_attr( $layer['textAlign'] ?? 'left' );
        $opacity     = isset( $layer['opacity'] ) ? floatval( $layer['opacity'] ) / 100 : 1;

        // Tipografia avanzata
        $line_height    = floatval( $layer['lineHeight'] ?? 1.2 );
        $letter_spacing = floatval( $layer['letterSpacing'] ?? 0 );
        $text_transform = esc_attr( $layer['textTransform'] ?? 'none' );
        $text_decoration = esc_attr( $layer['textDecoration'] ?? 'none' );
        $font_family    = sanitize_text_field( $layer['fontFamily'] ?? '' );
        $text_shadow_css = '';
        if ( ! empty( $layer['textShadow'] ) && is_array( $layer['textShadow'] ) ) {
            $ts = $layer['textShadow'];
            $ts_color = $this->safe_color_css( $ts['color'] ?? '' ) ?: 'var(--olo-color-dark, #000000)';
            $text_shadow_css = 'text-shadow:' . intval( $ts['x'] ?? 2 ) . 'px ' . intval( $ts['y'] ?? 2 ) . 'px ' . absint( $ts['blur'] ?? 4 ) . 'px ' . $ts_color . ';';
        }
        // Text stroke
        $text_stroke_css = '';
        $tsw = floatval( $layer['textStrokeWidth'] ?? 0 );
        if ( $tsw > 0 ) {
            $tsc = $this->safe_color_css( $layer['textStrokeColor'] ?? '' ) ?: 'var(--olo-color-dark, #000000)';
            $text_stroke_css = '-webkit-text-stroke:' . $tsw . 'px ' . $tsc . ';';
        }

        $base_style = 'font-size:' . $font_size . ';font-weight:' . $font_weight . ';color:' . $color . ';text-align:' . $text_align . ';';
        if ( $font_style !== 'normal' ) {
            $base_style .= 'font-style:' . $font_style . ';';
        }
        if ( $font_family && preg_match( '/^var\(--[A-Za-z0-9_-]+\)$/', trim( $font_family ) ) ) {
            // Un ruolo del tema (var(--olo-font-family-heading), …-mono): fra apici il browser lo scartava e il livello
            // restava nel carattere di sistema (20 nov 2026, i testi mono delle aperture dei temi).
            $base_style .= 'font-family:' . trim( $font_family ) . ',sans-serif;';
        } elseif ( $font_family ) {
            $vf_alias = $this->carattere_variabile( $layer )[0];
            $base_style .= 'font-family:' . ( '' !== $vf_alias ? "'" . $vf_alias . "'," : '' ) . "'" . $font_family . "',sans-serif;";
        }
        if ( $line_height != 1.2 ) {
            $base_style .= 'line-height:' . $line_height . ';';
        }
        if ( $letter_spacing != 0 ) {
            $base_style .= 'letter-spacing:' . $this->px_livello( $letter_spacing, $fuori ) . ';';
        }
        if ( $text_transform !== 'none' ) {
            $base_style .= 'text-transform:' . $text_transform . ';';
        }
        if ( $text_decoration !== 'none' ) {
            $base_style .= 'text-decoration:' . $text_decoration . ';';
        }
        $base_style .= $text_shadow_css;
        $base_style .= $text_stroke_css;
        // bg, border-radius e padding sono ora sul wrapper (render_layer) per shadow/border
        if ( $opacity < 1 ) {
            $base_style .= 'opacity:' . $opacity . ';';
        }

        switch ( $type ) {
            case 'text':
                $tag     = in_array( $layer['tag'] ?? 'h2', [ 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'span', 'div' ], true ) ? ( $layer['tag'] ?? 'h2' ) : 'h2';
                $content = $this->safe_richtext_content( $layer['content'] ?? '' );

                // Character animation: split text into spans
                if ( ! empty( $layer['charAnim'] ) && is_array( $layer['charAnim'] ) ) {
                    $content = $this->split_text_for_animation( $content, $layer['charAnim'] );
                }

                $lh = $line_height != 1.2 ? $line_height : 1.2;
                // A capo e spazi come nell'editor (SliderCanvas: pre-wrap + break-word): prima il sito li
                // schiacciava e un titolo su due righe nell'editor usciva su una.
                $text_extra = 'white-space:pre-wrap;word-break:break-word;overflow-wrap:break-word;';
                if ( ! empty( $layer['selectableText'] ) ) {
                    $text_extra .= 'user-select:text;-webkit-user-select:text;';
                }
                return '<' . $tag . ' style="' . esc_attr( $base_style . $text_extra ) . 'margin:0;line-height:' . $lh . ';">' . $content . '</' . $tag . '>';

            case 'image':
                $src = esc_url( $layer['imageSrc'] ?? '' );
                // «Da pulire col puntatore» (1.4.981): l'immagine (o il colore, senza immagine) si disegna su una tela che
                // il puntatore cancella passandoci sopra (il dito sul telefono); pulita la parte scelta, il resto se ne va
                // e lo stato scritto («nome=valore») cambia, così compaiono i livelli di «dopo».
                $pul = isset( $layer['pulisci'] ) && is_array( $layer['pulisci'] ) ? $layer['pulisci'] : [];
                if ( ! empty( $pul['attivo'] ) ) {
                    $dati = [
                        'img' => $src,
                        'c'   => $this->safe_color_css( $pul['colore'] ?? '' ) ?: 'var(--olo-color-dark, #111111)',
                        'p'   => max( 10, min( 400, absint( $pul['pennello'] ?? 70 ) ) ),
                        's'   => max( 5, min( 100, absint( $pul['soglia'] ?? 60 ) ) ),
                        'st'  => sanitize_text_field( (string) ( $pul['stato'] ?? '' ) ),
                        'pos' => sanitize_text_field( (string) ( $layer['objectPosition'] ?? 'center' ) ),
                    ];
                    return '<canvas class="mps-pulisci-tela" data-pulisci="' . esc_attr( wp_json_encode( $dati ) ) . '" aria-hidden="true"'
                        . ' style="display:block;width:100%;height:100%;touch-action:pan-y;"></canvas>';
                }
                if ( ! $src ) return '';
                $obj_fit = esc_attr( $layer['objectFit'] ?? 'cover' );
                $obj_pos = esc_attr( $layer['objectPosition'] ?? 'center' );
                $kb_cls  = '';
                $kb_st   = '';
                if ( ! empty( $layer['kenBurns'] ) && is_array( $layer['kenBurns'] ) ) {
                    $kt     = $layer['kenBurns']['type'] ?? 'zoomIn';
                    $kt     = in_array( $kt, [ 'zoomIn', 'zoomOut', 'panLeft', 'panRight', 'panUp', 'panDown' ], true ) ? $kt : 'zoomIn';
                    $kb_cls = ' class="mps-lkb mps-lkb-' . $kt . '"';
                    $kb_st  = '--mps-lkb-i:' . ( max( 5, min( 50, absint( $layer['kenBurns']['intensity'] ?? 20 ) ) ) / 100 ) . ';--mps-lkb-d:' . max( 1000, min( 20000, absint( $layer['kenBurns']['duration'] ?? 5000 ) ) ) . 'ms;';
                }
                // Il testo alternativo del livello (un logo che fa da titolo, una foto che dice qualcosa); senza, quello di sempre.
                $alt = trim( (string) ( $layer['imageAlt'] ?? '' ) );
                $alt = '' !== $alt ? $alt : __( 'Immagine della slide', 'olobuilder' );
                // «Colori del disegno» (1.4.1433): un disegno SVG coi colori della palette al posto di quelli del file
                if ( ! empty( $layer['coloriDisegno'] ) && is_array( $layer['coloriDisegno'] ) && class_exists( 'Olobuild_Disegni' ) && class_exists( 'Olobuild_Style_System' ) ) {
                    $mappa = [];
                    foreach ( $layer['coloriDisegno'] as $da => $a ) {
                        $a = $this->safe_color_css( (string) $a );
                        if ( preg_match( '/^#[0-9a-fA-F]{3,6}$/', (string) $da ) && '' !== $a ) {
                            $mappa[ (string) $da ] = $a;
                        }
                    }
                    $svg_txt = $mappa ? Olobuild_Disegni::testo( $layer['imageSrc'] ?? '' ) : '';
                    $dato    = '' !== $svg_txt ? Olobuild_Disegni::immagine( $svg_txt, $mappa, Olobuild_Style_System::instance()->valori_colori() ) : '';
                    if ( '' !== $dato ) {
                        $src = esc_attr( $dato );
                    }
                }
                return '<img src="' . $src . '" alt="' . esc_attr( $alt ) . '"' . $kb_cls . ' style="width:100%;height:100%;object-fit:' . $obj_fit . ';object-position:' . $obj_pos . ';' . $kb_st . '" draggable="false" loading="lazy" />';

            case 'button':
                $url    = esc_url( $layer['buttonUrl'] ?? '#' );
                $target = esc_attr( $layer['buttonTarget'] ?? '_self' );
                // «Video in una finestra» (1.4.1492): come il Pulsante, il video si apre sopra la pagina (olo-video-finestra.js)
                $video  = 'video' === $target ? ' data-olo-video="1"' : '';
                if ( $video ) {
                    $target = '_self';
                }
                $label  = esc_html( $layer['content'] ?? __( 'Pulsante', 'olobuilder' ) );
                $btn_style = $base_style . 'display:inline-block;text-decoration:none;cursor:pointer;';
                // Pulsante senza colori: il fondo è il primario (render_layer), il testo il suo
                // contrasto. Senza, `color:;` veniva scartato e restava il colore dei link del tema.
                if ( '' === $color && '' === $this->safe_color_css( $layer['bgColor'] ?? '' ) ) {
                    $btn_style .= 'color:var(--olo-color-primary-contrast, #ffffff);';
                }
                return '<a href="' . $url . '" target="' . $target . '"' . $video . ' style="' . esc_attr( $btn_style ) . '">' . $label . '</a>';

            case 'icon':
                $icon_name = esc_attr( $layer['iconName'] ?? 'star' );
                // 1.4.1475: la grandezza esatta della «Dimensione icona» (prima round(fontSize / 20): a scatti di 20 px, un'icona
                // da 30 usciva da 40). Il disegno è largo 1em della scritta del suo contenitore, così vale anche la grandezza
                // per schermo (regole per dispositivo: font-size sul figlio del livello), che prima non agiva.
                $icon_fs    = max( 4, round( floatval( $layer['fontSize'] ?? 24 ), 1 ) );
                $ratio      = round( $icon_fs / 20, 3 );
                $icon_style = 'color:' . $color . ';display:inline-flex;align-items:center;justify-content:center;font-size:' . $this->px_livello( $icon_fs, $fuori ) . ';line-height:1;';
                // SVG icon custom properties
                $icon_fill = sanitize_text_field( $layer['iconFillColor'] ?? '' );
                $icon_stroke = sanitize_text_field( $layer['iconStrokeColor'] ?? '' );
                $icon_sw = floatval( $layer['iconStrokeWidth'] ?? 0 );
                $icon_sd = floatval( $layer['iconStrokeDash'] ?? 0 );
                if ( $icon_fill ) {
                    $icon_style .= '--icon-fill:' . $this->safe_color_css( $icon_fill ) . ';';
                }
                if ( $icon_stroke ) {
                    $icon_style .= '--icon-stroke:' . $this->safe_color_css( $icon_stroke ) . ';';
                }
                if ( $icon_sw > 0 ) {
                    $icon_style .= '--icon-stroke-width:' . $icon_sw . ';';
                }
                if ( $icon_sd > 0 ) {
                    $icon_style .= '--icon-stroke-dash:' . $icon_sd . ';';
                }
                // bgColor, padding, borderRadius sono ora sul wrapper (render_layer)
                return $this->render_icon_html( (string) ( $layer['iconName'] ?? 'star' ), $ratio, 'class="mps-icon-wrap" style="' . esc_attr( $icon_style ) . '"' );

            case 'video':
                $video_src = $layer['videoSrc'] ?? '';
                if ( empty( $video_src ) ) return '';
                $video_style = 'width:100%;height:100%;object-fit:cover;';
                $autoplay = ! empty( $layer['videoAutoplay'] ) ? ' autoplay' : '';
                $muted    = ! empty( $layer['videoMuted'] ) ? ' muted' : '';
                $loop     = ! empty( $layer['videoLoop'] ) ? ' loop' : '';
                if ( preg_match( '/youtube\.com|youtu\.be/i', $video_src ) ) {
                    $vid_id = $this->extract_youtube_id( $video_src );
                    if ( $vid_id ) {
                        $yt_params = 'autoplay=' . ( ! empty( $layer['videoAutoplay'] ) ? '1' : '0' );
                        $yt_params .= '&mute=' . ( ! empty( $layer['videoMuted'] ) ? '1' : '0' );
                        $yt_params .= '&loop=' . ( ! empty( $layer['videoLoop'] ) ? '1' : '0' );
                        $yt_params .= '&playlist=' . esc_attr( $vid_id ) . '&controls=0&showinfo=0&rel=0&modestbranding=1&playsinline=1';
                        return '<iframe src="https://www.youtube-nocookie.com/embed/' . esc_attr( $vid_id ) . '?' . $yt_params . '" allow="autoplay; encrypted-media" allowfullscreen loading="lazy" style="' . esc_attr( $video_style ) . 'border:0;"></iframe>';
                    }
                }
                return '<video src="' . esc_url( $video_src ) . '"' . $autoplay . $muted . $loop . ' playsinline style="' . esc_attr( $video_style ) . '"></video>';

            case 'shape':
                // bg, border-radius e gradient sono ora sul wrapper (render_layer)
                $shape_style = 'width:100%;height:100%;min-width:40px;min-height:40px;';
                if ( $opacity < 1 ) {
                    $shape_style .= 'opacity:' . $opacity . ';';
                }
                return '<div style="' . esc_attr( $shape_style ) . '"></div>';

            case 'audio':
                $audio_src = $layer['audioSrc'] ?? '';
                if ( empty( $audio_src ) ) return '';
                $a_autoplay = ! empty( $layer['audioAutoplay'] ) ? ' autoplay' : '';
                $a_loop     = ! empty( $layer['audioLoop'] ) ? ' loop' : '';
                return '<audio src="' . esc_url( $audio_src ) . '"' . $a_autoplay . $a_loop . ' preload="auto" style="display:none;"></audio>';

            default:
                return '';
        }
    }

    /* ─── Helpers ──────────────────────────────────────────── */

    private function extract_youtube_id( $url ) {
        if ( preg_match( '/(?:youtu\.be\/|youtube\.com\/(?:embed\/|v\/|watch\?v=|watch\?.+&v=))([^&?\s]{11})/', $url, $m ) ) {
            return $m[1];
        }
        return '';
    }

    /* ─── Timeline Keyframe CSS Generation ─────────────────── */

    /**
     * Il movimento del livello con lo scorrimento, come attributo data-scroll-move: il tratto di scorrimento (inizio e
     * fine, da 0 a 100) e le tappe, ognuna con la posizione nel tratto (p, 0-100) e i valori: x e y in px della tela del
     * computer, scala, allungamento in orizzontale e in verticale (sx, sy: moltiplicano la scala), rotazione (r), rotazione
     * 3D (rx, ry), opacità (o, 0-100) e maschera (mt, mr, mb, ml: quanto del livello resta coperto dall'alto, da destra,
     * dal basso e da sinistra, 0-100: il livello si scopre o si copre mentre si scorre), assi del carattere variabile
     * (wdth, wght: la larghezza e il peso veri del disegno, vedi assi_carattere()). Senza tappe: «da» all'inizio e
     * «a» alla fine. Solo numeri: tutto il resto si scarta.
     */
    private function scroll_move_attr( $layer ) {
        $sm = $layer['scrollMove'] ?? null;
        if ( empty( $sm ) || ! is_array( $sm ) ) {
            return '';
        }
        $chiavi = [ 'x', 'y', 's', 'sx', 'sy', 'r', 'rx', 'ry', 'o', 'mt', 'mr', 'mb', 'ml', 'wdth', 'wght' ];
        $pulisci = function ( $v ) use ( $chiavi ) {
            $o = [];
            foreach ( $chiavi as $k ) {
                if ( isset( $v[ $k ] ) && '' !== $v[ $k ] && is_numeric( $v[ $k ] ) ) {
                    $o[ $k ] = round( floatval( $v[ $k ] ), 3 );
                }
            }
            return $o;
        };
        $tappe = [];
        if ( ! empty( $sm['tappe'] ) && is_array( $sm['tappe'] ) ) {
            foreach ( $sm['tappe'] as $t ) {
                if ( is_array( $t ) ) {
                    $tappe[] = [ 'p' => max( 0, min( 100, floatval( $t['p'] ?? 0 ) ) ), 'v' => $pulisci( $t ) ];
                }
            }
        } else {
            $tappe[] = [ 'p' => 0, 'v' => $pulisci( is_array( $sm['da'] ?? null ) ? $sm['da'] : [] ) ];
            $tappe[] = [ 'p' => 100, 'v' => $pulisci( is_array( $sm['a'] ?? null ) ? $sm['a'] : [] ) ];
        }
        if ( count( $tappe ) < 2 ) {
            return '';
        }
        usort( $tappe, function ( $a, $b ) {
            return $a['p'] <=> $b['p'];
        } );
        $dati = [
            'i' => max( 0, min( 100, floatval( $sm['inizio'] ?? 0 ) ) ),
            'f' => max( 0, min( 100, floatval( $sm['fine'] ?? 100 ) ) ),
            't' => $tappe,
        ];
        // Andamento «costante»: velocità uniforme fra le tappe e scala che cresce in proporzione (uno zoom continuo);
        // senza, «morbido» come prima (parte e arriva piano a ogni tappa). I temi delle agenzie (Torchio, Diaframma,
        // 20 nov 2026) l'avevano salvato come c: true: vale anche quello, finché l'editor non lo riscrive (1.4.1355).
        if ( 'costante' === ( $sm['andamento'] ?? '' ) || ( ! isset( $sm['andamento'] ) && ! empty( $sm['c'] ) ) ) {
            $dati['c'] = 1;
        }
        return ' data-scroll-move="' . esc_attr( wp_json_encode( $dati ) ) . '"';
    }

    /**
     * Gli assi del carattere variabile che il movimento con lo scorrimento del livello usa (wdth, wght), con
     * l'intervallo che serve: [ 'wdth' => [ min, max ], … ]. Vuoto se il livello non li usa.
     */
    private function assi_carattere( $layer ) {
        $sm   = $layer['scrollMove'] ?? null;
        $assi = [];
        if ( ! empty( $sm ) && is_array( $sm ) ) {
            $tappe = ( ! empty( $sm['tappe'] ) && is_array( $sm['tappe'] ) ) ? $sm['tappe'] : [ $sm['da'] ?? [], $sm['a'] ?? [] ];
            foreach ( [ 'wdth', 'wght' ] as $asse ) {
                $vals = [];
                foreach ( $tappe as $t ) {
                    if ( is_array( $t ) && isset( $t[ $asse ] ) && is_numeric( $t[ $asse ] ) ) {
                        $vals[] = floatval( $t[ $asse ] );
                    }
                }
                if ( $vals ) {
                    $assi[ $asse ] = [ min( $vals ), max( $vals ) ];
                }
            }
        }
        // «Larghezza del carattere» fissa (1.4.1431): serve il file variabile anche senza movimento, se no il comando
        // non farebbe niente. Col peso del livello, perché il file con la sola larghezza avrebbe solo il peso normale.
        if ( isset( $layer['fontWdth'] ) && is_numeric( $layer['fontWdth'] ) ) {
            $w            = floatval( $layer['fontWdth'] );
            $assi['wdth'] = isset( $assi['wdth'] ) ? [ min( $assi['wdth'][0], $w ), max( $assi['wdth'][1], $w ) ] : [ $w, $w ];
            if ( ! isset( $assi['wght'] ) && is_numeric( $layer['fontWeight'] ?? '' ) ) {
                $p            = floatval( $layer['fontWeight'] );
                $assi['wght'] = [ $p, $p ];
            }
        }
        return $assi;
    }

    /**
     * La versione variabile del carattere di un livello che muove gli assi con lo scorrimento: il file servito di
     * solito ha solo i pesi fissi, e la larghezza non si muoverebbe. Restituisce [ alias, css @font-face ] o [ '', '' ].
     * Solo per una famiglia vera (non un ruolo o una variabile del tema).
     */
    private function carattere_variabile( $layer ) {
        $ff = trim( sanitize_text_field( $layer['fontFamily'] ?? '' ), " '\"" );
        if ( '' === $ff || false !== strpos( $ff, 'var(' ) || ! class_exists( 'Olobuild_Font_Host' ) ) {
            return [ '', '' ];
        }
        $assi = $this->assi_carattere( $layer );
        if ( ! $assi ) {
            return [ '', '' ];
        }
        $alias = $ff . ' VF';
        $css   = Olobuild_Font_Host::get_variable_css( $ff, $assi, $alias );
        return '' === $css ? [ '', '' ] : [ preg_replace( '/[^A-Za-z0-9 \-]/', '', $alias ), $css ];
    }

    private function layer_has_timeline( $layer ) {
        return ! empty( $layer['timeline'] )
            && is_array( $layer['timeline'] )
            && ! empty( $layer['timeline']['keyframes'] )
            && is_array( $layer['timeline']['keyframes'] )
            && count( $layer['timeline']['keyframes'] ) >= 2;
    }

    private function collect_timeline_css( $slides, $slider_height, $global_layers = [] ) {
        $css = '';
        foreach ( $slides as $slide ) {
            if ( empty( $slide['layers'] ) || ! is_array( $slide['layers'] ) ) continue;
            foreach ( $slide['layers'] as $layer ) {
                if ( $this->layer_has_timeline( $layer ) ) {
                    $css .= $this->generate_timeline_css( $layer, $slider_height );
                }
            }
        }
        // Global layers timeline
        foreach ( $global_layers as $layer ) {
            if ( $this->layer_has_timeline( $layer ) ) {
                $css .= $this->generate_timeline_css( $layer, $slider_height );
            }
        }
        return $css;
    }

    private function generate_timeline_css( $layer, $slider_height ) {
        $tl       = $layer['timeline'];
        $kfs      = $tl['keyframes'];
        $duration = max( 1, absint( $tl['duration'] ?? 3000 ) );
        $lay_id   = preg_replace( '/[^a-zA-Z0-9_-]/', '', $layer['id'] ?? 'layer' );
        $name     = 'mpsKf_' . $lay_id;

        // Sort keyframes by time
        usort( $kfs, function( $a, $b ) {
            return ( $a['time'] ?? 0 ) - ( $b['time'] ?? 0 );
        } );

        $css = '@keyframes ' . $name . " {\n";

        foreach ( $kfs as $kf ) {
            $time = max( 0, min( $duration, absint( $kf['time'] ?? 0 ) ) );
            $pct  = round( ( $time / $duration ) * 100, 2 );
            $p    = isset( $kf['props'] ) && is_array( $kf['props'] ) ? $kf['props'] : [];

            $px  = floatval( $p['x'] ?? 0 );
            $py  = floatval( $p['y'] ?? 0 );
            $s   = floatval( $p['scale'] ?? 1 );
            $r   = floatval( $p['rotation'] ?? 0 );
            $rx  = floatval( $p['rotationX'] ?? 0 );
            $ry  = floatval( $p['rotationY'] ?? 0 );
            $skx = floatval( $p['skewX'] ?? 0 );
            $sky = floatval( $p['skewY'] ?? 0 );
            $o   = floatval( $p['opacity'] ?? 100 ) / 100;
            $b   = floatval( $p['blur'] ?? 0 );
            $ox  = floatval( $p['originX'] ?? 50 );
            $oy  = floatval( $p['originY'] ?? 50 );
            $mkt = max( 0, min( 100, floatval( $p['maskTop'] ?? 0 ) ) );
            $mkr = max( 0, min( 100, floatval( $p['maskRight'] ?? 0 ) ) );
            $mkb = max( 0, min( 100, floatval( $p['maskBottom'] ?? 0 ) ) );
            $mkl = max( 0, min( 100, floatval( $p['maskLeft'] ?? 0 ) ) );
            $bri = floatval( $p['brightness'] ?? 100 );
            $gra = max( 0, min( 100, floatval( $p['grayscale'] ?? 0 ) ) );

            // Build transform (no translate — x/y use left/top for container-relative %)
            $transform = '';
            if ( $rx != 0 || $ry != 0 ) { $transform .= 'perspective(800px) '; }
            $transform .= "scale({$s}) rotate({$r}deg)";
            if ( $rx != 0 ) { $transform .= " rotateX({$rx}deg)"; }
            if ( $ry != 0 ) { $transform .= " rotateY({$ry}deg)"; }
            if ( $skx != 0 ) { $transform .= " skewX({$skx}deg)"; }
            if ( $sky != 0 ) { $transform .= " skewY({$sky}deg)"; }

            $css .= "  {$pct}% {\n";
            $css .= "    left: {$px}%;\n";
            $css .= "    top: {$py}%;\n";
            $css .= "    transform: {$transform};\n";
            $css .= "    transform-origin: {$ox}% {$oy}%;\n";
            $css .= "    opacity: {$o};\n";
            $filtri = [];
            if ( $b > 0 ) { $filtri[] = "blur({$b}px)"; }
            if ( $bri != 100 ) { $filtri[] = "brightness({$bri}%)"; }
            if ( $gra > 0 ) { $filtri[] = "grayscale({$gra}%)"; }
            $css .= $filtri ? '    filter: ' . implode( ' ', $filtri ) . ";\n" : "    filter: none;\n";
            $css .= ( $mkt + $mkr + $mkb + $mkl > 0 ) ? "    clip-path: inset({$mkt}% {$mkr}% {$mkb}% {$mkl}%);\n" : "    clip-path: inset(0 0 0 0);\n";

            // Per-segment easing
            $easing = $kf['easing'] ?? 'ease';
            if ( $easing && $easing !== 'ease' ) {
                $css .= "    animation-timing-function: " . $this->easing_to_css( $easing ) . ";\n";
            }

            $css .= "  }\n";
        }

        $css .= "}\n";
        return $css;
    }

    /**
     * Partenza personalizzata delle lettere come variabili CSS (lette da mpsCharCustom), '' se è quella di
     * sempre (nessuno spostamento, rotazione o sfocatura, scala 1, opacità 0).
     */
    private function char_anim_vars( $ca ) {
        $cx = intval( $ca['offsetX'] ?? 0 );
        $cy = intval( $ca['offsetY'] ?? 0 );
        $cr = intval( $ca['rotation'] ?? 0 );
        $cs = isset( $ca['scale'] ) && '' !== $ca['scale'] ? max( 0, min( 3, floatval( $ca['scale'] ) ) ) : 1;
        $co = isset( $ca['opacity'] ) && '' !== $ca['opacity'] ? max( 0, min( 100, floatval( $ca['opacity'] ) ) ) / 100 : 0;
        $cb = max( 0, min( 20, floatval( $ca['blur'] ?? 0 ) ) );
        if ( ! $cx && ! $cy && ! $cr && 1 == $cs && 0 == $co && 0 == $cb ) {
            return '';
        }
        return '--mps-ca-x:' . $cx . 'px;--mps-ca-y:' . $cy . 'px;--mps-ca-r:' . $cr . 'deg;--mps-ca-s:' . $cs . ';--mps-ca-o:' . $co . ';--mps-ca-b:' . $cb . 'px;';
    }

    /**
     * Split text into individual spans for character/word animation.
     */
    private function split_text_for_animation( $text, $char_anim ) {
        $split_mode = $char_anim['split'] ?? 'chars';
        $direction  = $char_anim['direction'] ?? 'forward';
        $stagger    = absint( $char_anim['stagger'] ?? 30 );

        // Strip HTML tags for splitting, preserve plain text. L'a capo dell'editor è un <br>: diventa «\n» PRIMA di togliere
        // i tag (1.4.1470), se no spariva e le due parole si attaccavano («Il cielo più buiodel», Cielo buio). Il testo
        // usa white-space: pre-wrap, quindi «\n» va a capo come il <br>.
        $plain = wp_strip_all_tags( preg_replace( '/<br\s*\/?>/i', "\n", (string) $text ) );
        if ( empty( $plain ) ) return $text;

        if ( $split_mode === 'words' ) {
            $units = preg_split( '/(\s+)/', $plain, -1, PREG_SPLIT_DELIM_CAPTURE );
        } elseif ( $split_mode === 'lines' ) {
            $units = explode( "\n", $plain );
        } else {
            // chars: split into individual characters preserving spaces
            $units = preg_split( '//u', $plain, -1, PREG_SPLIT_NO_EMPTY );
        }

        if ( count( $units ) === 0 ) return $text;

        // L'ordine conta solo i pezzi veri: gli spazi non prendono un turno (nella divisione per parole lo
        // sfalsamento fra due parole raddoppiava). $indices lavora sulle posizioni dentro $veri.
        $veri = [];
        foreach ( $units as $ui => $uu ) {
            if ( ! preg_match( '/^\s+$/u', $uu ) ) { $veri[] = $ui; }
        }
        $total = count( $veri );
        if ( $total === 0 ) return $text;

        // Build index order based on direction
        $indices = range( 0, $total - 1 );
        switch ( $direction ) {
            case 'backward':
                $indices = array_reverse( $indices );
                break;
            case 'random':
                shuffle( $indices );
                break;
            case 'middletoedge':
                $mid = intval( $total / 2 );
                $ordered = [];
                for ( $i = 0; $i <= $mid; $i++ ) {
                    if ( $mid + $i < $total ) $ordered[] = $mid + $i;
                    if ( $mid - $i >= 0 && $mid - $i !== $mid + $i ) $ordered[] = $mid - $i;
                }
                $indices = $ordered;
                break;
            case 'edgetomiddle':
                // dai due bordi verso il centro (l'editor la offriva, il sito partiva sempre dall'inizio)
                $ordered = [];
                for ( $sx = 0, $dx = $total - 1; $sx <= $dx; $sx++, $dx-- ) {
                    $ordered[] = $sx;
                    if ( $dx !== $sx ) { $ordered[] = $dx; }
                }
                $indices = $ordered;
                break;
        }

        // Map original index → delay order
        $delay_map = array_fill( 0, count( $units ), 0 );
        foreach ( $indices as $order => $pos ) {
            $delay_map[ $veri[ $pos ] ] = $order;
        }

        // Per lettere: le lettere di una parola stanno in un gruppo che non si spezza. Ogni lettera è un
        // inline-block e fra due inline-block il browser può andare a capo: «cadono» usciva «cado / no».
        $html   = '';
        $parola = '';
        foreach ( $units as $idx => $unit ) {
            if ( preg_match( '/^\s+$/u', $unit ) ) {
                if ( $parola !== '' ) {
                    $html  .= '<span class="mps-word" style="display:inline-block;white-space:nowrap">' . $parola . '</span>';
                    $parola = '';
                }
                $html .= $unit;
                continue;
            }
            $delay_ms = $delay_map[ $idx ] * $stagger;
            // per righe ogni riga va a capo (inline-block le metteva in fila sulla stessa riga)
            $span     = '<span class="mps-char" style="display:' . ( $split_mode === 'lines' ? 'block' : 'inline-block' ) . ';animation-delay:' . $delay_ms . 'ms">' . esc_html( $unit ) . '</span>';
            if ( $split_mode === 'chars' ) {
                $parola .= $span;
            } else {
                $html .= $span;
            }
        }
        if ( $parola !== '' ) {
            $html .= '<span class="mps-word" style="display:inline-block;white-space:nowrap">' . $parola . '</span>';
        }

        return $html;
    }

    /**
     * Mappa nome easing (GSAP-style) al valore CSS corrispondente.
     */
    private function easing_to_css( $name ) {
        static $map = [
            'linear'      => 'linear',
            'ease'        => 'ease',
            'ease-in'     => 'ease-in',
            'ease-out'    => 'ease-out',
            'ease-in-out' => 'ease-in-out',
            'power1.in'    => 'cubic-bezier(0.55, 0.085, 0.68, 0.53)',
            'power1.out'   => 'cubic-bezier(0.25, 0.46, 0.45, 0.94)',
            'power1.inOut' => 'cubic-bezier(0.455, 0.03, 0.515, 0.955)',
            'power2.in'    => 'cubic-bezier(0.55, 0.055, 0.675, 0.19)',
            'power2.out'   => 'cubic-bezier(0.215, 0.61, 0.355, 1)',
            'power2.inOut' => 'cubic-bezier(0.645, 0.045, 0.355, 1)',
            'power3.in'    => 'cubic-bezier(0.895, 0.03, 0.685, 0.22)',
            'power3.out'   => 'cubic-bezier(0.165, 0.84, 0.44, 1)',
            'power3.inOut' => 'cubic-bezier(0.77, 0, 0.175, 1)',
            'power4.in'    => 'cubic-bezier(0.755, 0.05, 0.855, 0.06)',
            'power4.out'   => 'cubic-bezier(0.23, 1, 0.32, 1)',
            'power4.inOut' => 'cubic-bezier(0.86, 0, 0.07, 1)',
            'sine.in'      => 'cubic-bezier(0.47, 0, 0.745, 0.715)',
            'sine.out'     => 'cubic-bezier(0.39, 0.575, 0.565, 1)',
            'sine.inOut'   => 'cubic-bezier(0.445, 0.05, 0.55, 0.95)',
            'expo.in'      => 'cubic-bezier(0.95, 0.05, 0.795, 0.035)',
            'expo.out'     => 'cubic-bezier(0.19, 1, 0.22, 1)',
            'expo.inOut'   => 'cubic-bezier(1, 0, 0, 1)',
            'circ.in'      => 'cubic-bezier(0.6, 0.04, 0.98, 0.335)',
            'circ.out'     => 'cubic-bezier(0.075, 0.82, 0.165, 1)',
            'circ.inOut'   => 'cubic-bezier(0.785, 0.135, 0.15, 0.86)',
            'back.in'      => 'cubic-bezier(0.6, -0.28, 0.735, 0.045)',
            'back.out'     => 'cubic-bezier(0.175, 0.885, 0.32, 1.275)',
            'back.inOut'   => 'cubic-bezier(0.68, -0.55, 0.265, 1.55)',
            'elastic.out'  => 'cubic-bezier(0.175, 0.885, 0.32, 1.275)',
            'bounce.out'   => 'cubic-bezier(0.34, 1.56, 0.64, 1)',
        ];
        return $map[ $name ] ?? 'ease';
    }

    /* ─── Responsive Media Queries ───────────────────────── */

    /** La fascia di larghezze di ogni formato, dal più grande (le soglie di generate_responsive_css). */
    private const FASCE_FORMATO = [
        'desktop'  => '(min-width:1240.02px)',
        'notebook' => '(min-width:1024.02px) and (max-width:1240px)',
        'tablet'   => '(min-width:640.02px) and (max-width:1024px)',
        'mobile'   => '(max-width:640px)',
    ];

    /**
     * Il livello si vede in questo formato? Ogni formato eredita dal più grande, come nell'editor (rv() di
     * LayerProperties): il computer è il livello stesso (`visible`), gli altri le sue regole per formato.
     */
    private function visibile_nel_formato( $layer, $formato ) {
        $visibile = ! ( isset( $layer['visible'] ) && false === $layer['visible'] );
        if ( 'desktop' === $formato ) {
            return $visibile;
        }
        $resp = is_array( $layer['responsive'] ?? null ) ? $layer['responsive'] : [];
        foreach ( [ 'notebook', 'tablet', 'mobile' ] as $f ) {
            $ov = $resp[ $f ] ?? null;
            if ( is_array( $ov ) && isset( $ov['visible'] ) && is_bool( $ov['visible'] ) ) {
                $visibile = $ov['visible'];
            }
            if ( $f === $formato ) {
                break;
            }
        }
        return $visibile;
    }

    /**
     * I livelli nascosti, formato per formato, ognuno nella sua sola fascia. Prima il display:none di un formato
     * valeva per tutti quelli più piccoli: un livello nascosto sul tablet e «Visibile su Mobile» si vedeva nell'editor
     * ma non sul sito, e un livello solo per il telefono non si poteva fare (si teneva grande un pixel al computer).
     */
    private function visibilita_css( $uid, $livelli ) {
        $css = '';
        foreach ( self::FASCE_FORMATO as $formato => $fascia ) {
            $sel = [];
            foreach ( $livelli as $layer ) {
                $id = $layer['id'] ?? '';
                if ( $id && ! $this->visibile_nel_formato( $layer, $formato ) ) {
                    $sel[] = '#' . $uid . ' .mps-layer-' . esc_attr( $id );
                }
            }
            if ( $sel ) {
                $css .= '@media' . $fascia . '{' . implode( ',', $sel ) . '{display:none!important}}';
            }
        }
        return $css;
    }

    private function generate_responsive_css( $uid, $settings, $slides, $desktop_height ) {
        $breakpoints = [
            'notebook' => 1240,
            'tablet'   => 1024,
            'mobile'   => 640,
        ];
        $css = '';

        // Valgono anche per i livelli globali, che prima restavano fuori.
        $tutti_livelli = [];
        foreach ( $slides as $slide ) {
            if ( empty( $slide['layers'] ) || ! is_array( $slide['layers'] ) ) continue;
            foreach ( $slide['layers'] as $layer ) { $tutti_livelli[] = $layer; }
        }
        foreach ( ( is_array( $settings['globalLayers'] ?? null ) ? $settings['globalLayers'] : [] ) as $layer ) {
            $tutti_livelli[] = $layer;
        }

        foreach ( $breakpoints as $bp_name => $max_width ) {
            $rules = '';

            // Altezza del formato: la sua o quella del computer (come l'editor e il JS, senza ereditare dal formato
            // più largo). In px è l'altezza sulla tela del formato (notebook 1240, tablet 1024, telefono 640) e si
            // scala con la larghezza: qui diventa un rapporto, lo stesso valore che calcola il JS. Prima era
            // un'altezza fissa con !important che batteva il JS: 1060 per il telefono restava 1060 px su uno
            // schermo di 390. A schermo pieno l'altezza è la finestra: niente regole.
            $height_key = 'height' . ucfirst( $bp_name );
            $rh         = ! empty( $settings[ $height_key ] ) ? $this->normalize_height( $settings[ $height_key ] ) : null;
            $propria    = (bool) $rh;
            if ( ! $rh ) {
                $rh = $this->normalize_height( $settings['height'] ?? null ) ?: [ 'mode' => 'px', 'value' => 600 ];
            }
            if ( ( $settings['sizingMode'] ?? 'auto' ) !== 'fullscreen' ) {
                $rh_info = $this->height_css( $rh );
                $h_css   = '';
                switch ( $rh['mode'] ) {
                    case 'vh':
                        // ereditata dal computer è già nello stile in linea
                        $h_css = $propria ? 'height:' . absint( $rh['value'] ) . 'vh!important;aspect-ratio:auto!important;' : '';
                        break;
                    case 'ratio':
                        $rp    = explode( ':', $rh['value'] );
                        $h_css = $propria ? 'aspect-ratio:' . floatval( $rp[0] ) . '/' . floatval( $rp[1] ?? 9 ) . '!important;height:auto!important;' : '';
                        break;
                    default:
                        $h_css = 'aspect-ratio:' . $max_width . '/' . max( 1, absint( $rh['value'] ) ) . '!important;height:auto!important;';
                }
                if ( $h_css ) {
                    $rules .= '#' . $uid . '{' . $h_css . '--mps-ch:' . $rh_info['px'] . 'px;}';
                }
            }

            // Layer responsive overrides. Posizione e misura del livello sono IN LINEA (render_layer): senza
            // !important nessuna regola per formato le batteva. La dimensione del carattere sta sull'elemento
            // del testo (render_layer_content, in linea anche lei): la regola va lì, non sul contenitore.
            {
                foreach ( $tutti_livelli as $layer ) {
                    $resp = $layer['responsive'] ?? [];
                    $ov   = $resp[ $bp_name ] ?? null;
                    if ( ! $ov || ! is_array( $ov ) ) continue;

                    $layer_id = $layer['id'] ?? '';
                    if ( ! $layer_id ) continue;

                    $props = '';

                    // Nascosto in questo formato (anche per eredità da uno più grande): niente posizione né misura,
                    // il display:none sta nelle regole per fascia di visibilita_css().
                    if ( ! $this->visibile_nel_formato( $layer, $bp_name ) ) continue;
                    {
                        // Proporzioni bloccate: lo schermo cambia il riquadro, non la misura (.mps-prop la ricalcola).
                        $con_rapporto = $this->rapporto_livello( $layer ) > 0;
                        if ( isset( $ov['x'] ) ) {
                            $props .= 'left:' . floatval( $ov['x'] ) . '%!important;';
                        }
                        if ( isset( $ov['y'] ) ) {
                            $props .= 'top:' . floatval( $ov['y'] ) . '%!important;';
                        }
                        if ( isset( $ov['width'] ) ) {
                            if ( $ov['width'] === 'auto' ) {
                                $props .= 'width:auto!important;';
                            } else {
                                $props .= $con_rapporto ? '--mps-pw:' . floatval( $ov['width'] ) . '!important;' : 'width:' . floatval( $ov['width'] ) . '%!important;';
                            }
                        }
                        if ( isset( $ov['height'] ) ) {
                            if ( $ov['height'] === 'auto' ) {
                                $props .= 'height:auto!important;';
                            } else {
                                $props .= $con_rapporto ? '--mps-ph:' . floatval( $ov['height'] ) . '!important;' : 'height:' . floatval( $ov['height'] ) . '%!important;';
                            }
                        }
                    }
                    $fs_ov = ( isset( $ov['fontSize'] ) && ! ( isset( $ov['visible'] ) && $ov['visible'] === false ) ) ? absint( $ov['fontSize'] ) : 0;
                    // Allineamento del testo per dispositivo: un titolo diviso ai lati di una foto sul computer
                    // (a destra quello di sinistra) torna a sinistra sul telefono, dove le righe vanno in colonna.
                    $ta_ov = ( isset( $ov['textAlign'] ) && in_array( $ov['textAlign'], [ 'left', 'center', 'right' ], true ) && ! ( isset( $ov['visible'] ) && $ov['visible'] === false ) ) ? $ov['textAlign'] : '';

                    if ( $props ) {
                        $rules .= '#' . $uid . ' .mps-layer-' . esc_attr( $layer_id ) . '{' . $props . '}';
                    }
                    if ( $fs_ov > 0 ) {
                        $tipo_ov = (string) ( $layer['type'] ?? 'text' );
                        $fs_css  = in_array( $tipo_ov, [ 'text', 'button' ], true )
                            ? $this->carattere_leggibile( $fs_ov, $this->minimo_leggibile( $layer, $tipo_ov ) )
                            : 'calc(' . $fs_ov . 'px * var(--mps-k, 1))';
                        $rules .= '#' . $uid . ' .mps-layer-' . esc_attr( $layer_id ) . '>:is(h1,h2,h3,h4,h5,h6,p,span,div,a),#' . $uid . ' .mps-layer-' . esc_attr( $layer_id ) . '>.mps-mp>:is(h1,h2,h3,h4,h5,h6,p,span,div,a){font-size:' . $fs_css . '!important}';
                    }
                    if ( $ta_ov ) {
                        $rules .= '#' . $uid . ' .mps-layer-' . esc_attr( $layer_id ) . ',#' . $uid . ' .mps-layer-' . esc_attr( $layer_id ) . '>:is(h1,h2,h3,h4,h5,h6,p,span,div,a),#' . $uid . ' .mps-layer-' . esc_attr( $layer_id ) . '>.mps-mp>:is(h1,h2,h3,h4,h5,h6,p,span,div,a){text-align:' . $ta_ov . '!important}';
                    }
                    // Spaziatura delle lettere per dispositivo (1.4.1433): nei temi c'era già (un nome spaziato di 4 px sul
                    // computer, di 1 sul telefono) ma nessuno la leggeva. Come quella di base: px, o scalata se il livello
                    // sta fuori dalla tela (fusione diversa da «normal»).
                    if ( isset( $ov['letterSpacing'] ) && is_numeric( $ov['letterSpacing'] ) && ! ( isset( $ov['visible'] ) && $ov['visible'] === false ) ) {
                        $fuori_ls = ( $layer['blendMode'] ?? 'normal' ) !== 'normal';
                        $rules   .= '#' . $uid . ' .mps-layer-' . esc_attr( $layer_id ) . '>:is(h1,h2,h3,h4,h5,h6,p,span,div,a),#' . $uid . ' .mps-layer-' . esc_attr( $layer_id ) . '>.mps-mp>:is(h1,h2,h3,h4,h5,h6,p,span,div,a){letter-spacing:' . $this->px_livello( floatval( $ov['letterSpacing'] ), $fuori_ls ) . '!important}';
                    }
                }
            }

            if ( $rules ) {
                $css .= '@media(max-width:' . $max_width . 'px){' . $rules . '}';
            }
        }

        return $css . $this->visibilita_css( $uid, $tutti_livelli );
    }
}
