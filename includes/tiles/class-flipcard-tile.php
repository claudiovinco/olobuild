<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Olobuild_FlipCard_Tile extends Olobuild_Tile_Base {

    protected $type     = 'flipcard';
    protected $name     = 'FlipCard';
    protected $icon     = 'dashicons-image-flip-horizontal';
    protected $category = 'marketing';
    protected $defaults = [
        'preset' => 'custom',
        // Sfondo unificato per faccia (pannello universale) — precede i campi legacy.
        'front_media'      => [ 'type' => 'none' ],
        'back_media'       => [ 'type' => 'none' ],
        // Fronte
        'front_image'      => '',
        'front_video'      => '',
        'front_icon'       => 'star',
        'front_icon_size'  => '40',
        'front_icon_color' => '',
        'front_title'      => 'Titolo fronte',
        'front_description'=> 'Descrizione della card visibile.',
        'front_bg'         => '',
        'front_overlay'    => '',
        'front_image_fit'      => 'cover',
        'front_image_position' => 'center center',
        'front_image_padding' => '0',
        'front_image_radius'  => '0',
        'front_text_color' => '',
        'front_text_align' => 'center',
        'front_valign'     => 'center',

        // Retro
        'back_image'       => '',
        'back_video'       => '',
        'back_icon'        => '',
        'back_icon_size'   => '40',
        'back_icon_color'  => '',
        'back_title'       => 'Titolo retro',
        'back_description' => 'Contenuto retro con dettagli.',
        'back_bg'          => '',
        'back_overlay'     => '',
        'back_image_fit'       => 'cover',
        'back_image_position'  => 'center center',
        'back_image_padding'  => '0',
        'back_image_radius'   => '0',
        'back_text_color'  => '',
        'back_text_align'  => 'center',
        'back_valign'      => 'center',
        'back_cta_text'    => 'Scopri di più',
        'back_cta_url'     => '',
        'back_cta_target'  => false,
        'back_cta_bg'      => '',
        'back_cta_color'   => '',
        'back_cta_radius'  => '6',

        // Animazione
        'flip_direction'   => 'horizontal',
        'flip_duration'    => '600',
        'flip_trigger'     => 'hover',
        'flip_easing'      => 'ease-in-out',

        // Card
        'card_height'        => '350',
        'card_border_radius' => '12',
        'card_shadow'        => 'md',
        'card_border_width'       => '0',
        'card_border_color'       => '',
        'card_padding'            => '24',
        'card_border'                => [],
        'card_border_hover'          => [],
        'card_border_hover_duration' => 300,
        'border'                  => [],
        'border_hover'            => [],
        'border_hover_duration'   => 300,
        'border_effect'           => 'none',
        'border_effect_intensity' => 'medium',
        'border_effect_color2'    => '',
        'border_effect_angle'     => 135,
        'border_effect_speed'     => 4,

        // Tipografia
        'title_size'   => '22',
        'title_weight' => '600',
        'desc_size'    => '14',
    ];

    public function get_controls() {
        return [];
    }

    public function render( $settings ) {
        $s   = wp_parse_args( $settings, $this->defaults );
        $uid = 'olo-fc-' . wp_rand( 10000, 99999 );

        $dir      = in_array( $s['flip_direction'], [ 'horizontal', 'vertical', 'diagonal', 'cube', 'slide-flip', 'zoom-flip' ] ) ? $s['flip_direction'] : 'horizontal';
        $duration = intval( $s['flip_duration'] ) ?: 600;
        $easing   = esc_attr( $s['flip_easing'] ?: 'ease-in-out' );
        $trigger  = in_array( $s['flip_trigger'], [ 'hover', 'click' ] ) ? $s['flip_trigger'] : 'hover';
        $height   = intval( $s['card_height'] ) ?: 350;
        $radius   = Olobuild_Tile_Utils::border_radius( $s['card_border_radius'] ?? 0 );
        $radius_hover_css = Olobuild_Tile_Utils::radius_force_css( $s['card_border_radius_hover'] ?? null );
        $shadow   = Olobuild_Tile_Utils::shadow_value( $s, 'card_shadow' );
        $bw       = intval( $s['card_border_width'] );
        $bc       = $this->safe_color_css( $s['card_border_color'] ) ?: 'var(--olo-color-border, #E5E7EB)';
        $padding = Olobuild_Tile_Utils::spacing_css( $s['tile_padding'] ?? $s['card_padding'] ?? 24, 24 );
        $halfH    = round( $height / 2 );

        // Sfondo unificato per faccia: pannelli front_media / back_media
        // (immagine/video/gradiente/…) con precedenza sui campi legacy
        // front_image/front_video e back_image/back_video (tenuti come fallback).
        $fm = $this->bg_media_parts( $s['front_media'] ?? null, $uid . '-f' );
        $bm = $this->bg_media_parts( $s['back_media'] ?? null, $uid . '-b' );

        // Tipografia
        $title_size   = intval( $s['title_size'] ) ?: 22;
        $title_weight = intval( $s['title_weight'] ) ?: 600;
        $desc_size    = intval( $s['desc_size'] ) ?: 14;

        // Transforms
        $back_initial  = $this->get_back_transform( $dir, $halfH );
        $flip_transform = $this->get_flip_transform( $dir, $halfH );
        // A riposo: il Cubo arretrato di mezza larghezza (le facce sul piano della card), le altre nessuna.
        $rest_transform = $dir === 'cube' ? 'translateZ(calc(-1 * ' . self::mezzo( $halfH ) . '))' : 'none';

        // Front face — token-first (allineato a flipcard.js + FlipCardTile.vue)
        $front_fg      = $this->safe_color_css( $s['front_text_color'] ) ?: 'var(--olo-color-text, #374151)';
        $front_bg      = $this->safe_color_css( $s['front_bg'] ) ?: 'var(--olo-color-surface-alt, #F3F4F6)';
        $front_align   = in_array( $s['front_text_align'], [ 'left', 'center', 'right' ] ) ? $s['front_text_align'] : 'center';
        $front_valign  = $this->valign_css( $s['front_valign'] );

        // Back face
        $back_fg       = $this->safe_color_css( $s['back_text_color'] ) ?: 'var(--olo-color-on-primary, #FFFFFF)';
        $back_bg       = $this->safe_color_css( $s['back_bg'] ) ?: 'var(--olo-color-primary, #e1474f)';
        $back_align    = in_array( $s['back_text_align'], [ 'left', 'center', 'right' ] ) ? $s['back_text_align'] : 'center';
        $back_valign   = $this->valign_css( $s['back_valign'] );

        // CTA
        $cta_text   = esc_html( wp_strip_all_tags( $s['back_cta_text'] ) );
        $cta_url    = esc_url( $s['back_cta_url'] );
        $cta_target = ! empty( $s['back_cta_target'] ) ? ' target="_blank" rel="noopener"' : '';
        $cta_bg     = $this->safe_color_css( $s['back_cta_bg'] ) ?: 'var(--olo-color-on-primary, #FFFFFF)';
        $cta_color  = $this->safe_color_css( $s['back_cta_color'] ) ?: 'var(--olo-color-primary, #e1474f)';
        $cta_radius = Olobuild_Tile_Utils::border_radius( $s['back_cta_radius'] ?? 0 );
        $cta_radius_hover_css = Olobuild_Tile_Utils::radius_force_css( $s['back_cta_radius_hover'] ?? null );

        // Cube: front needs translateZ, back rotated on side. Il cubo gira attorno all'asse verticale:
        // la profondità è METÀ LARGHEZZA della card (prima metà altezza: con card più alte che larghe il
        // retro stava fuori asse e durante il giro scivolava di lato). La larghezza la misura lo script
        // qui sotto (--olo-fc-mezzo); fino ad allora resta la misura di prima.
        $front_extra = '';
        if ( $dir === 'cube' ) {
            $front_extra = 'transform: translateZ(' . self::mezzo( $halfH ) . ');';
        }

        // Slide-flip: use larger perspective for smoother slide
        $perspective = ( $dir === 'slide-flip' || $dir === 'cube' ) ? 2000 : 1200;

        ob_start();
        ?>
        <?php // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- inline CSS below is built exclusively from values sanitized above: intval()/absint() for all sizes and durations, safe_color_css() whitelist for every colour, in_array() whitelists for direction/trigger/alignments, esc_attr() for easing, Olobuild_Tile_Utils helpers (border_radius/radius_force_css/shadow_value/spacing_css) and fixed transform strings from internal switch maps. ?>
        <style>
            .<?php echo $uid; ?> {
                perspective: <?php echo $perspective; ?>px;
                width: 100%;
                box-sizing: border-box;
                height: <?php echo $height; ?>px;
                <?php // Niente ritaglio sulla radice: tagliava l'ombra delle facce (sta FUORI dalla card) e,
                      // durante il giro, il bordo che si avvicina in prospettiva. Le facce si ritagliano già
                      // da sé. Il Cubo non ne ha più bisogno: è arretrato di mezza larghezza (vedi sotto) e le
                      // facce a riposo stanno sul piano della card, alla loro misura. ?>
                <?php if ( $radius && $radius !== '0px' ) : ?>border-radius: <?php echo $radius; ?>;<?php endif; ?>
                cursor: pointer;
            }
            <?php if ( $radius_hover_css !== '' ) : ?>.<?php echo $uid; ?>{transition:border-radius 400ms cubic-bezier(.4,0,.2,1)}.<?php echo $uid; ?>:hover{border-radius:<?php echo $radius_hover_css; ?> !important}<?php endif; ?>
            <?php
            // Raggio immagine in hover: l'immagine è uno strato SOTTO il contenuto della faccia
            // (non riceve mai :hover da sé), quindi cambia quando si passa sulla card.
            echo Olobuild_Tile_Utils::radius_hover_rules( ".{$uid} .olo-fc-img--front", $s, 'front_image_radius_hover', '', ".{$uid}:hover .olo-fc-img--front" );
            echo Olobuild_Tile_Utils::radius_hover_rules( ".{$uid} .olo-fc-img--back", $s, 'back_image_radius_hover', '', ".{$uid}:hover .olo-fc-img--back" );
            ?>
            .<?php echo $uid; ?> .olo-fc-inner {
                position: relative;
                width: 100%;
                height: 100%;
                transform-style: preserve-3d;
                transition: transform <?php echo $duration; ?>ms <?php echo $easing; ?>;
                <?php if ( $dir === 'cube' ) : ?>
                <?php // Il cubo gira attorno al SUO centro (l'origine predefinita, al centro della card) ed è
                      // arretrato di mezza larghezza: fronte e retro a riposo stanno sul piano della card.
                      // Prima l'origine era mezza profondità DIETRO al centro: il cubo orbitava e il retro
                      // finiva spostato di mezza card. ?>
                transform: <?php echo $rest_transform; ?>;
                <?php endif; ?>
            }
            <?php if ( $trigger === 'hover' ) : ?>
            .<?php echo $uid; ?>:hover .olo-fc-inner {
                transform: <?php echo $flip_transform; ?>;
            }
            <?php else : ?>
            .<?php echo $uid; ?>.olo-fc-flipped .olo-fc-inner {
                transform: <?php echo $flip_transform; ?>;
            }
            <?php endif; ?>

            .<?php echo $uid; ?> .olo-fc-front,
            .<?php echo $uid; ?> .olo-fc-back {
                position: absolute;
                inset: 0;
                backface-visibility: hidden;
                -webkit-backface-visibility: hidden;
                overflow: hidden;
                display: flex;
                flex-direction: column;
                <?php if ( $radius && $radius !== '0px' ) : ?>border-radius: <?php echo $radius; ?>;<?php endif; ?>
                <?php if ( $shadow && $shadow !== 'none' ) : ?>box-shadow: <?php echo $shadow; ?>;<?php endif; ?>
                <?php
                // V3.21: nuovo card_border (4 lati hoverable) ha priorità sul legacy bw/bc.
                $_card_border_css = $this->build_border_css( $s['card_border'] ?? [] );
                if ( $_card_border_css ) {
                    echo $_card_border_css;
                } elseif ( $bw > 0 ) {
                    echo "border:{$bw}px solid {$bc};";
                }
                ?>
            }

            .<?php echo $uid; ?> .olo-fc-front {
                background-color: <?php echo $front_bg; ?>;
                color: <?php echo $front_fg; ?>;
                <?php echo $front_extra; ?>
            }
            .<?php echo $uid; ?> .olo-fc-back {
                background-color: <?php echo $back_bg; ?>;
                color: <?php echo $back_fg; ?>;
                transform: <?php echo $back_initial; ?>;
            }

            .<?php echo $uid; ?> .olo-fc-bg {
                position: absolute;
                inset: 0;
                width: 100%;
                height: 100%;
                object-fit: cover;
                z-index: 0;
            }
            .<?php echo $uid; ?> .olo-fc-overlay {
                position: absolute;
                inset: 0;
                z-index: 1;
            }
            <?php if ( $fm['has'] && $fm['css'] !== '' ) : ?>
            .<?php echo $uid; ?> .olo-fc-front .olo-fc-bg { <?php echo $fm['css']; ?> }
            <?php endif; ?>
            <?php if ( $bm['has'] && $bm['css'] !== '' ) : ?>
            .<?php echo $uid; ?> .olo-fc-back .olo-fc-bg { <?php echo $bm['css']; ?> }
            <?php endif; ?>
            .<?php echo $uid; ?> .olo-fc-content {
                position: relative;
                z-index: 2;
                padding: <?php echo $padding; ?>;
                flex: 1;
                display: flex;
                flex-direction: column;
                justify-content: <?php echo $front_valign; ?>;
                text-align: <?php echo $front_align; ?>;
            }
            .<?php echo $uid; ?> .olo-fc-back .olo-fc-content {
                justify-content: <?php echo $back_valign; ?>;
                text-align: <?php echo $back_align; ?>;
            }
            <?php // Il clic va alla faccia che si vede (1.4.1496): la faccia girata di spalle resta «colpibile» anche
                  // con backface-visibility nascosta, e a scheda girata il fronte si prendeva il clic del link
                  // del retro, che così non portava da nessuna parte. ?>
            .<?php echo $uid; ?> .olo-fc-back { pointer-events: none; }
            .<?php echo $uid; ?>.olo-fc-flipped .olo-fc-front { pointer-events: none; }
            .<?php echo $uid; ?>.olo-fc-flipped .olo-fc-back { pointer-events: auto; }
            <?php if ( $trigger === 'hover' ) : ?>
            .<?php echo $uid; ?>:hover .olo-fc-front { pointer-events: none; }
            .<?php echo $uid; ?>:hover .olo-fc-back { pointer-events: auto; }
            <?php endif; ?>

            .<?php echo $uid; ?> .olo-fc-icon {
                line-height: 1;
                margin-bottom: 12px;
            }
            .<?php echo $uid; ?> .olo-fc-title {
                font-size: <?php echo $title_size; ?>px;
                font-weight: <?php echo $title_weight; ?>;
                margin: 0 0 8px;
                line-height: 1.3;
            }
            .<?php echo $uid; ?> .olo-fc-desc {
                font-size: <?php echo $desc_size; ?>px;
                line-height: 1.5;
                margin: 0;
                opacity: 0.9;
            }

            .<?php echo $uid; ?> .olo-fc-cta {
                display: inline-block;
                margin-top: 16px;
                padding: 10px 24px;
                background: <?php echo $cta_bg; ?>;
                color: <?php echo $cta_color; ?> !important;
                border-radius: <?php echo $cta_radius; ?>;
                text-decoration: none !important;
                font-weight: 600;
                font-size: <?php echo $desc_size; ?>px;
                transition: opacity .2s, transform .2s;
            }
            <?php if ( $cta_radius_hover_css !== '' ) : ?>.<?php echo $uid; ?> .olo-fc-cta{transition:border-radius 400ms cubic-bezier(.4,0,.2,1)}.<?php echo $uid; ?> .olo-fc-cta:hover{border-radius:<?php echo $cta_radius_hover_css; ?> !important}<?php endif; ?>
            .<?php echo $uid; ?> .olo-fc-cta:hover {
                opacity: .85;
                transform: translateY(-1px);
                color: <?php echo $cta_color; ?> !important;
                text-decoration: none !important;
            }
            .<?php echo $uid; ?> .olo-fc-cta:focus-visible {
                outline: none;
                box-shadow: 0 0 0 3px color-mix(in srgb, var(--olo-color-primary, #e1474f) 30%, transparent);
            }

            @media (max-width: 959px) {
                .<?php echo $uid; ?> {
                    height: <?php echo max( 200, round( $height * 0.75 ) ); ?>px;
                }
            }
            @media (max-width: 767px) {
                .<?php echo $uid; ?> {
                    height: <?php echo max( 180, round( $height * 0.6 ) ); ?>px;
                }
                .<?php echo $uid; ?>:hover .olo-fc-inner {
                    transform: <?php echo $rest_transform; ?> !important;
                }
                .<?php echo $uid; ?>.olo-fc-flipped .olo-fc-inner {
                    transform: <?php echo $flip_transform; ?> !important;
                }
                <?php // qui il passaggio del mouse non gira la carta: il clic resta alla faccia che si vede ?>
                .<?php echo $uid; ?>:not(.olo-fc-flipped):hover .olo-fc-front { pointer-events: auto; }
                .<?php echo $uid; ?>:not(.olo-fc-flipped):hover .olo-fc-back { pointer-events: none; }
            }
            <?php
            // L'Altezza per dispositivo (1.4.1498): senza valore restano il 75% (tablet) e il 60% (telefono) qui sopra,
            // che non guardano il testo: un retro lungo perdeva il pulsante, tagliato fuori dalla carta.
            echo $this->css_per_dispositivo( $s, 'card_height', '.' . $uid, static function ( $v ) {
                $v = intval( $v );
                return $v > 0 ? 'height:' . $v . 'px !important;' : '';
            } );
            ?>
            <?php
            // Il disegno che uno stile ha e che non è un valore (16 nov 2026): prima «Vetro», «Neon», «Adesivo» e
            // «Inclinato in 3D» erano solo colori, e «Aurora» due sfumature in esadecimale che il renderer scartava.
            $fc_preset = sanitize_key( $s['preset'] ?? '' );
            if ( 'gradient-aurora' === $fc_preset ) :
                if ( '' === $this->safe_color_css( $s['front_bg'] ?? '' ) ) : ?>
            .<?php echo $uid; ?> .olo-fc-front { background-image: linear-gradient(140deg, var(--olo-color-primary, #e1474f), color-mix(in srgb, var(--olo-color-primary, #e1474f) 45%, var(--olo-color-accent, #f59e0b))); }
            <?php endif; if ( '' === $this->safe_color_css( $s['back_bg'] ?? '' ) ) : ?>
            .<?php echo $uid; ?> .olo-fc-back { background-image: linear-gradient(140deg, var(--olo-color-dark, #16263d), color-mix(in srgb, var(--olo-color-primary, #e1474f) 55%, var(--olo-color-dark, #16263d))); }
            <?php endif; ?>
            <?php elseif ( 'glass-flip' === $fc_preset ) : ?>
            .<?php echo $uid; ?> .olo-fc-front, .<?php echo $uid; ?> .olo-fc-back { -webkit-backdrop-filter: blur(14px) saturate(140%); backdrop-filter: blur(14px) saturate(140%); box-shadow: inset 0 0 0 1px color-mix(in srgb, var(--olo-color-light, #fff) 35%, transparent); }
            <?php elseif ( 'neon-frame' === $fc_preset ) : ?>
            .<?php echo $uid; ?> .olo-fc-front, .<?php echo $uid; ?> .olo-fc-back { box-shadow: inset 0 0 0 1px color-mix(in srgb, var(--olo-color-accent) 55%, transparent), 0 0 30px color-mix(in srgb, var(--olo-color-accent) 22%, transparent); }
            .<?php echo $uid; ?> .olo-fc-title { text-shadow: 0 0 14px color-mix(in srgb, currentColor 60%, transparent); }
            <?php elseif ( 'sticker-flip' === $fc_preset ) : ?>
            .<?php echo $uid; ?> .olo-fc-front, .<?php echo $uid; ?> .olo-fc-back { border: 2px solid var(--olo-color-text, #1f2937); box-shadow: 6px 6px 0 var(--olo-color-text, #1f2937); }
            <?php elseif ( 'tilt-3d' === $fc_preset ) : ?>
            .<?php echo $uid; ?> { transform: perspective(1100px) rotateY(-9deg) rotateX(4deg); transition: transform .5s cubic-bezier(.2,.7,.3,1); }
            .<?php echo $uid; ?>:hover, .<?php echo $uid; ?>:focus-within { transform: none; }
            @media (prefers-reduced-motion: reduce) { .<?php echo $uid; ?> { transition: none; } }
            <?php elseif ( 'retro-poster' === $fc_preset ) : ?>
            .<?php echo $uid; ?> .olo-fc-title { text-transform: uppercase; letter-spacing: .06em; line-height: 1.05; }
            <?php endif; ?>
        </style>
        <?php // phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        <div class="olo-fc <?php echo esc_attr( $uid ); ?> olo-fc-preset-<?php echo esc_attr( sanitize_key( $s['preset'] ?? 'custom' ) ); ?>" data-trigger="<?php echo esc_attr( $trigger ); ?>">
            <div class="olo-fc-inner">
                <div class="olo-fc-front">
                    <?php echo $this->render_face( $s, 'front', $fm ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup generated by render_face() which escapes every value internally (esc_html/esc_attr/esc_url/safe_color_css/Olobuild_Tile_Utils::img_srcset) and by Olobuild_CSS_Builder::get_bg_html_markup() which escapes its own output ?>
                </div>
                <div class="olo-fc-back">
                    <?php echo $this->render_face( $s, 'back', $bm ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup generated by render_face() which escapes every value internally (esc_html/esc_attr/esc_url/safe_color_css/Olobuild_Tile_Utils::img_srcset) and by Olobuild_CSS_Builder::get_bg_html_markup() which escapes its own output ?>
                </div>
            </div>
        </div>
        <script>
        (function(){
            document.querySelectorAll('.<?php echo esc_js( $uid ); ?>').forEach(function(fc){
                var t = fc.dataset.trigger;
                <?php if ( $dir === 'cube' ) : ?>
                /* Profondità del cubo = metà larghezza, anche quando la card cambia misura. */
                var mezzo = function(){ var w = fc.offsetWidth; if (w) { fc.style.setProperty('--olo-fc-mezzo', (w / 2) + 'px'); } };
                mezzo();
                if (window.ResizeObserver) { new ResizeObserver(mezzo).observe(fc); }
                <?php endif; ?>
                if (t === 'click' || ('ontouchstart' in window)) {
                    fc.addEventListener('click', function(e) {
                        if (e.target.closest('a')) return;
                        fc.classList.toggle('olo-fc-flipped');
                    });
                    <?php if ( $trigger === 'hover' ) : ?>
                    if ('ontouchstart' in window) {
                        fc.addEventListener('mouseenter', function(e) { e.preventDefault(); });
                    }
                    <?php endif; ?>
                }
            });
        })();
        </script>
        <?php
        $tfx_css = $this->tfx_css( $s, '.' . $uid );
        if ( $tfx_css ) echo '<style>' . $tfx_css . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS generated by the Olobuild_Text_Effects::css() shared helper from sanitized settings
        $this->tfx_print_script();

        // Border system — wrapper tile
        $border_css        = $this->build_border_css( $s['border'] ?? [] );
        $border_hover_css  = $this->build_border_hover_css( ".{$uid}", $s['border'] ?? [], $s['border_hover'] ?? [], intval( $s['border_hover_duration'] ?? 300 ) );
        $border_effect_css = $this->build_border_effect_css( ".{$uid}", $s['border'] ?? [], $s );

        // Border system — card (front + back)
        $card_border_sel       = ".{$uid} .olo-fc-front, .{$uid} .olo-fc-back";
        $card_border_hover_css = $this->build_border_hover_css( $card_border_sel, $s['card_border'] ?? [], $s['card_border_hover'] ?? [], intval( $s['card_border_hover_duration'] ?? 300 ) );

        // Raggio in hover sulle facce: lo mostrava la radice ritagliandole, e la radice non
        // ritaglia più (l'ombra restava tagliata). La transizione si AGGIUNGE a quella del
        // «Bordo card» in hover, che sta sulle stesse facce ed è scritta prima: ne vince una sola.
        $faces_radius_hover_css = '';
        if ( $radius_hover_css !== '' ) {
            $tr_bordo_card          = Olobuild_Tile_Utils::transizione_di( $card_border_hover_css );
            $faces_radius_hover_css = $card_border_sel . '{transition:' . ( $tr_bordo_card !== '' ? $tr_bordo_card . ', ' : '' ) . 'border-radius 400ms cubic-bezier(.4,0,.2,1)}'
                . ".{$uid}:hover .olo-fc-front, .{$uid}:hover .olo-fc-back{border-radius:{$radius_hover_css} !important}";
        }

        if ( $border_css || $border_hover_css || $border_effect_css || $card_border_hover_css || $faces_radius_hover_css ) {
            echo '<style>';
            if ( $border_css ) echo ".{$uid}{{$border_css}}"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS generated by Olobuild_Tile_Base::build_border_css() (integer-forced widths) for the internally generated uid
            echo $border_hover_css . $border_effect_css; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS generated by Olobuild_Tile_Base::build_border_hover_css()/build_border_effect_css() shared helpers
            echo $card_border_hover_css . $faces_radius_hover_css . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS generated by Olobuild_Tile_Base::build_border_hover_css() shared helper; faces radius from Olobuild_Tile_Utils::radius_force_css() (absint'd corners) and the internal uid
        }

        return ob_get_clean();
    }

    /**
     * Render a single face (front or back).
     *
     * @param array      $s     Settings.
     * @param string     $side  'front' | 'back'.
     * @param array|null $media Parti sfondo unificato (front_media/back_media) da bg_media_parts().
     */
    private function render_face( $s, $side, $media = null ) {
        $prefix = $side . '_';
        $html   = '';

        // Sfondo unificato (pannello *_media): precede i campi legacy immagine/video/overlay.
        // Il CSS (gradiente/colore/immagine) è già nel blocco <style> scoped su .olo-fc-bg;
        // qui esce solo il markup (video/gallery). Il div .olo-fc-bg fa da wrapper posizionato.
        $has_media = is_array( $media ) && ! empty( $media['has'] );
        if ( $has_media ) {
            $html .= '<div class="olo-fc-bg">' . $media['markup'] . '</div>'; // markup escaped internally by Olobuild_CSS_Builder::get_bg_html_markup()
            // Il velo storico («Overlay (su immagine)») va reso anche qui: aprendo il template il
            // builder copia la foto nel pannello Sfondo, e da quel momento questa strada usciva
            // prima del velo, che spariva pur restando salvato e visibile nell'inspector.
            $html .= $this->velo_faccia( $s, $side );
            return $html . $this->render_face_content( $s, $side );
        }

        // Background image
        if ( ! empty( $s[ $prefix . 'image' ] ) ) {
            $img_pad_sides = Olobuild_Tile_Utils::spacing_sides( $s[ $prefix . 'image_padding' ] ?? 0, [], [ 0, 0, 0, 0 ] );
            $img_pad       = array_sum( $img_pad_sides );
            $img_rad = intval( $s[ $prefix . 'image_radius' ] ?? 0 );
            // Con il raggio in hover serve il contenitore anche a raggio 0 (la transizione parte da lì).
            $img_rad_h = Olobuild_Tile_Utils::radius_hover( $s, $side === 'front' ? 'front_image_radius_hover' : 'back_image_radius_hover' );
            $img_fit = in_array( $s[ $prefix . 'image_fit' ] ?? 'cover', [ 'cover', 'contain', 'fill' ] ) ? $s[ $prefix . 'image_fit' ] : 'cover';
            $img_pos = trim( (string) ( $s[ $prefix . 'image_position' ] ?? 'center center' ) );
            if ( $img_pos === '' ) {
                $img_pos = 'center center';
            }
            $img_obj_fit = "object-fit:{$img_fit};";
            $img_obj_fit .= 'object-position:' . esc_attr( $img_pos ) . ';';
            if ( $img_fit === 'contain' ) {
                $img_obj_fit .= 'background:inherit;';
            }
            if ( $img_pad > 0 || $img_rad > 0 || $img_rad_h ) {
                $wrap_style = 'position:absolute;z-index:0;overflow:hidden;';
                if ( $img_pad > 0 ) {
                    $wrap_style .= 'inset:' . Olobuild_Tile_Utils::sides_css( $img_pad_sides ) . ';';
                } else {
                    $wrap_style .= 'inset:0;';
                }
                if ( $img_rad > 0 ) {
                    $wrap_style .= "border-radius:{$img_rad}px;";
                }
                $html .= '<div class="olo-fc-img olo-fc-img--' . esc_attr( $side ) . '" style="' . esc_attr( $wrap_style ) . '">';
                $html .= Olobuild_Tile_Utils::img_srcset( absint( $s[ $prefix . 'image_id' ] ?? 0 ), $s[ $prefix . 'image' ], ucfirst( $side ) . ' side', 'olo-fc-bg', 'full', 'style="position:absolute;inset:0;width:100%;height:100%;' . esc_attr( $img_obj_fit ) . '"' );
                $html .= '</div>';
            } else {
                $html .= Olobuild_Tile_Utils::img_srcset( absint( $s[ $prefix . 'image_id' ] ?? 0 ), $s[ $prefix . 'image' ], ucfirst( $side ) . ' side', 'olo-fc-bg', 'full', 'style="' . esc_attr( $img_obj_fit ) . '"' );
            }
        }

        // Background video
        if ( ! empty( $s[ $prefix . 'video' ] ) ) {
            $html .= '<video class="olo-fc-bg" autoplay muted loop playsinline><source src="' . esc_url( $s[ $prefix . 'video' ] ) . '" type="video/mp4"></video>';
        }

        // Overlay
        $html .= $this->velo_faccia( $s, $side );

        // Content
        $html .= $this->render_face_content( $s, $side );

        return $html;
    }

    /**
     * Velo storico di una faccia (`front_overlay` / `back_overlay`) sopra la foto. Vale quando
     * c'è la foto storica: è la stessa condizione con cui l'inspector mostra il campo, quindi
     * il controllo che si vede agisce sempre, anche dopo che la foto è passata nello Sfondo.
     *
     * @param array  $s    Settings.
     * @param string $side 'front' | 'back'.
     * @return string
     */
    private function velo_faccia( $s, $side ) {
        $overlay = $this->safe_color_css( $s[ $side . '_overlay' ] ?? '' );
        if ( ! $overlay || empty( $s[ $side . '_image' ] ) ) {
            return '';
        }
        return '<div class="olo-fc-overlay" style="background:' . $overlay . '"></div>';
    }

    /**
     * Render the content column (icon/title/description/CTA) wrapped in .olo-fc-content.
     * Condiviso fra il percorso sfondo unificato (*_media) e il fallback legacy.
     */
    private function render_face_content( $s, $side ) {
        $prefix = $side . '_';
        $html   = '<div class="olo-fc-content">';

        // Icon
        $icon = trim( $s[ $prefix . 'icon' ] ?? '' );
        if ( $icon ) {
            $icon_size  = intval( $s[ $prefix . 'icon_size' ] ) ?: 40;
            $icon_color = $this->safe_color_css( $s[ $prefix . 'icon_color' ] );
            $icon_style = "font-size:{$icon_size}px;";
            if ( $icon_color ) {
                $icon_style .= "color:{$icon_color};";
            }
            $html .= '<div class="olo-fc-icon">' . $this->render_icon_html( $icon, $icon_size / 20, 'style="' . esc_attr( $icon_style ) . '"' ) . '</div>';
        }

        // Title
        $title = esc_html( wp_strip_all_tags( $s[ $prefix . 'title' ] ) );
        if ( $title ) {
            list( $tt_cls, $tt_data ) = $this->tfx_attrs( $s, $prefix . 'title', $title );
            $html .= '<div class="olo-fc-title' . $tt_cls . '"' . $tt_data . '>' . $title . '</div>';
        }

        // Description
        $desc_plain = wp_strip_all_tags( $s[ $prefix . 'description' ] );
        $desc = nl2br( esc_html( $desc_plain ) );
        if ( $desc ) {
            list( $td_cls, $td_data ) = $this->tfx_attrs( $s, $prefix . 'description', $desc_plain );
            $html .= '<div class="olo-fc-desc' . $td_cls . '"' . $td_data . '>' . $desc . '</div>';
        }

        // CTA (back only)
        if ( $side === 'back' && ! empty( $s['back_cta_text'] ) ) {
            $url    = esc_url( $s['back_cta_url'] );
            $target = ! empty( $s['back_cta_target'] ) ? ' target="_blank" rel="noopener"' : '';
            $tag    = $url ? 'a' : 'span';
            $href   = $url ? ' href="' . $url . '"' : '';
            $html  .= '<div><' . $tag . ' class="olo-fc-cta"' . $href . $target . '>' . esc_html( wp_strip_all_tags( $s['back_cta_text'] ) ) . '</' . $tag . '></div>';
        }

        $html .= '</div>'; // .olo-fc-content

        return $html;
    }

    /**
     * Get the initial transform for the back face based on direction.
     */
    private function get_back_transform( $dir, $halfH ) {
        switch ( $dir ) {
            case 'vertical':   return 'rotateX(180deg)';
            // Diagonale = mezzo giro attorno all'asse obliquo (1,1,0). Prima era
            // rotateX(180deg) rotateY(180deg), che equivale a rotateZ(180deg): il retro restava
            // rivolto verso chi guarda, capovolto e sopra il fronte già a riposo.
            case 'diagonal':   return 'rotate3d(1, 1, 0, 180deg)';
            case 'cube':       return 'rotateY(-90deg) translateZ(' . self::mezzo( $halfH ) . ')';
            case 'slide-flip': return 'rotateY(180deg)';
            case 'zoom-flip':  return 'rotateY(180deg)';
            default:           return 'rotateY(180deg)'; // horizontal
        }
    }

    /** Profondità del cubo: metà larghezza misurata dallo script, metà altezza come riserva. */
    private static function mezzo( $halfH ) {
        return 'var(--olo-fc-mezzo, ' . (int) $halfH . 'px)';
    }

    /**
     * Get the flip transform for the inner container.
     */
    private function get_flip_transform( $dir, $halfH ) {
        switch ( $dir ) {
            case 'vertical':   return 'rotateX(180deg)';
            // Stesso asse del retro: i due mezzi giri fanno un giro intero e il retro torna dritto.
            case 'diagonal':   return 'rotate3d(1, 1, 0, 180deg)';
            case 'cube':       return 'translateZ(calc(-1 * ' . self::mezzo( $halfH ) . ')) rotateY(90deg)';
            case 'slide-flip': return 'translateX(-10%) rotateY(-180deg)';
            case 'zoom-flip':  return 'scale(1.05) rotateY(180deg)';
            default:           return 'rotateY(180deg)'; // horizontal
        }
    }

    /**
     * Map vertical alignment to CSS justify-content.
     */
    private function valign_css( $val ) {
        $map = [ 'top' => 'flex-start', 'center' => 'center', 'bottom' => 'flex-end' ];
        return $map[ $val ] ?? 'center';
    }

}
