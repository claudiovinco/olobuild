<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Olobuild_OverlayGrid_Tile extends Olobuild_Tile_Base {

    protected $type     = 'overlaygrid';
    protected $name     = 'Overlay Grid';
    protected $icon     = 'dashicons-grid-view';
    // Griglia di immagini con didascalia: sta in «Media» con galleria e showcase
    // (prima in «Interattivo», dove non la cercava nessuno).
    protected $category = 'media';
    // Stessi testi di partenza del config (overlaygrid.js): neutri, senza foto.
    protected $defaults = [
        'items' => [
            [ 'id' => 'og-1', 'image' => '', 'title' => 'Servizi', 'subtitle' => 'Cosa possiamo fare per te', 'link' => '' ],
            [ 'id' => 'og-2', 'image' => '', 'title' => 'Progetti', 'subtitle' => 'Alcuni lavori recenti', 'link' => '' ],
            [ 'id' => 'og-3', 'image' => '', 'title' => 'Chi siamo', 'subtitle' => 'Persone, metodo, valori', 'link' => '' ],
        ],
        'columns'             => '3',
        // Fra 960 e 1199 px (UIkit @m–@l, tablet orizzontale); vuoto = come il desktop.
        'columns_laptop'      => '',
        'columns_tablet'      => '',
        'columns_mobile'      => '1',
        'gap'                 => 'medium',
        'height'              => '320',
        'image_ratio'         => 'auto',
        'image_fit'           => 'cover',
        'match_height'        => true,
        'overlay_position'    => 'bottom',
        'overlay_horizontal'  => 'left',
        'overlay_style'       => 'overlay-primary',
        'overlay_padding'     => 'medium',
        'title_size'          => 'h3',
        'hover_effect'        => 'zoom',
        'hover_overlay'       => 'always',
        'ribbon_position'     => 'top-right',
        // Vuoti = colori della palette (primario + il suo contrasto), come il config.
        'ribbon_bg'           => '',
        'ribbon_color'        => '',
        'shadow'              => 'sm',

        // 'custom' come il config: 'editorial-grid' non era fra gli stili e l'inspector mostrava «—».
        'preset'              => 'custom',
        'item_radius'         => 12,
        'overlay_color'       => 'rgba(0,0,0,0.45)',
        'overlay_gradient'    => true,
        'title_color'         => 'var(--olo-color-light, #ffffff)',
        'title_weight'        => '700',
        'title_letter_spacing'=> 0,
        'title_uppercase'     => false,
        'subtitle_color'      => 'rgba(255,255,255,0.85)',
        'subtitle_size'       => 14,
        'show_cta'            => false,
        'cta_text'            => 'Scopri',
        'cta_style'           => 'arrow',

        'effect_color'        => '',
        'effect_intensity'    => 'medium',
        'effect_speed'        => 0,
        'wow_disable'           => false,
        'wow_backdrop_blur'     => 0,
        'wow_backdrop_saturate' => 100,
        'wow_border_style'      => 'solid',
        'wow_font_family'       => 'inherit',
        'wow_rotation'          => 0,
        'wow_perspective'       => 0,
        'wow_tilt_x'            => 0,
        'wow_glow_pulse'        => false,
        'wow_title_glow'        => false,
        'wow_scanlines'         => false,


        'wow_terminal_prompt' => false,

        'border'                  => [],
        'border_hover'            => [],
        'border_hover_duration'   => 300,
        'border_effect'           => 'none',
        'border_effect_intensity' => 'medium',
        'border_effect_color2'    => '',
        'border_effect_angle'     => 135,
        'border_effect_speed'     => 4,
    ];

    public function get_controls() {
        return [];
    }

    private function color_to_rgba( $color, $alpha ) {
        $rgb = $this->color_to_rgb( $color );
        return "rgba({$rgb},{$alpha})";
    }

    /**
     * V3.26.0 — Extra CSS for "audacious" presets.
     */
    private function get_preset_extra_css( $preset_id, $sel, $s = [] ) {
        // @deprecated v1.0.73 — refactor profondo: i preset audaci ora settano direttamente
        // i field standard tramite TILE_PRESETS in BuilderInspector.vue, e i field wow_* via
        // build_wow_effects_css(). Nessun !important, ogni proprieta personalizzabile.
        return '';
    }

    public function render( $settings ) {
        $s = wp_parse_args( $settings, $this->defaults );

        $items = is_array( $s['items'] ) ? $s['items'] : [];
        if ( empty( $items ) ) {
            // L'avviso serve solo a chi costruisce la pagina: ai visitatori niente.
            if ( empty( $s['_builder_mode'] ) ) {
                return '';
            }
            return '<div class="olo-overlaygrid" style="padding:2.5em;text-align:center;color:var(--olo-color-text-muted, #9CA3AF);">' . esc_html( olobuild_t( 'Nessun elemento aggiunto' ) ) . '</div>';
        }

        $columns   = absint( $s['columns'] ) ?: 3;
        $cols_mob  = absint( $s['columns_mobile'] ) ?: 1;
        // Fra 640 e 959 px (UIkit @s); vuoto = come il mobile, cioè com'era prima di questa chiave
        $cols_tab  = min( 6, absint( $s['columns_tablet'] ?? 0 ) );
        // Fra 960 e 1199 px (UIkit @m, con il desktop che passa a @l); vuoto = come il desktop, cioè
        // com'era prima di questa chiave. Quattro schede da 202–262 px a 960 erano troppo strette.
        $cols_lap  = min( 6, absint( $s['columns_laptop'] ?? 0 ) );
        $height    = absint( $s['height'] ) ?: 300;
        $obj_pos   = Olobuild_Tile_Utils::css_pos( $s, 'object_position' );
        $masonry   = ( ( $s['layout_mode'] ?? 'uniform' ) === 'masonry' );
        // «A scorrimento» (5/12/2026): le stesse card in fila in uno slider UIkit (era la tile Overlay Slider).
        $scorre    = ( ( $s['layout_mode'] ?? 'uniform' ) === 'slider' );
        // CORNICE DELLE IMMAGINI. Il punto focale di questa tile sta sulla chiave
        // GLOBALE `object_position` (una per tutte le card) e non su
        // `image_object_position`: si passa come default all'helper, così la chiave
        // salvata resta quella di sempre e il CSS lo compone comunque in un posto solo.
        // Default 'auto' + 'cover' = esattamente l'altezza fissa e l'object-fit che
        // erano cablati qui: chi non tocca i due controlli non vede niente cambiare.
        // Un adattamento vuoto o sconosciuto non e' «nessun adattamento», e' «mai
        // scelto»: ripiega su 'cover', altrimenti l'immagine resterebbe senza object-fit.
        $img_fit   = trim( (string) ( $s['image_fit'] ?? '' ) );
        if ( ! in_array( $img_fit, [ 'cover', 'contain', 'fill', 'none', 'scale-down' ], true ) ) {
            $img_fit = 'cover';
        }
        $img_frame = Olobuild_Tile_Utils::image_frame(
            [
                'image_ratio' => $s['image_ratio'] ?? 'auto',
                'image_fit'   => $img_fit,
            ],
            'image',
            [ 'ratio' => 'auto', 'fit' => 'cover', 'pos' => $obj_pos ]
        );
        // In Masonry l'altezza della cella la impone la griglia (`height:100% !important`
        // più sotto): una proporzione qui verrebbe comunque ignorata dal browser, e
        // toglierebbe l'altezza di ripiego. Meglio non emetterla proprio.
        $img_box   = ( ! $masonry && $img_frame['contenitore'] !== '' )
            ? $img_frame['contenitore']
            : 'height: ' . (int) $height . 'px;';
        $position  = esc_attr( $s['overlay_position'] ?: 'bottom' );
        $style     = in_array( $s['overlay_style'], [ 'overlay-primary', 'overlay-default' ], true ) ? $s['overlay_style'] : 'overlay-primary';

        $preset_id = $s['preset'] ?? 'custom';

        // New granular controls
        // item_radius dual-format: numero legacy O oggetto {tl,tr,br,bl} (type border-radius).
        $item_radius_css = $this->build_border_radius_css( $s['item_radius'] ?? 12 );
        $overlay_clr  = $this->safe_color_css( $s['overlay_color'] ?? 'rgba(0,0,0,0.45)' );
        $overlay_grad = ! empty( $s['overlay_gradient'] );
        $title_clr    = $this->safe_color_css( $s['title_color'] ?? '#ffffff' ) ?: 'var(--olo-color-light, #ffffff)';
        $title_w      = preg_match( '/^[1-9]00$/', (string) ($s['title_weight'] ?? '700') ) ? $s['title_weight'] : '700';
        $title_ls     = floatval( $s['title_letter_spacing'] ?? 0 );
        $title_upper  = ! empty( $s['title_uppercase'] );
        $subtitle_clr = $this->safe_color_css( $s['subtitle_color'] ?? 'rgba(255,255,255,0.85)' ) ?: 'rgba(255,255,255,0.85)';
        $subtitle_sz  = max( 10, intval( $s['subtitle_size'] ?? 14 ) );
        $show_cta     = ! empty( $s['show_cta'] );
        $cta_text     = $s['cta_text'] ?? '';
        $cta_style    = $s['cta_style'] ?? 'arrow';

        // Gap
        $gap = $s['gap'] ?? 'medium';
        $gap_class = 'uk-grid-' . ( $gap === 'collapse' ? 'collapse' : esc_attr( $gap ) );

        // Match height
        $grid_attr = 'uk-grid';
        if ( ! empty( $s['match_height'] ) && ! $masonry ) {
            $grid_attr .= ' uk-height-match';
        }

        // Text alignment
        $text_align = $s['overlay_horizontal'] ?? 'left';
        $text_class = $text_align !== 'left' ? ' uk-text-' . esc_attr( $text_align ) : '';

        // Padding
        $pad = $s['overlay_padding'] ?? 'medium';
        // «Medio» (il default) non aggiungeva nessuna classe: la didascalia aveva padding 0 e il
        // titolo toccava il bordo della card. Ora sta fra Piccolo (15px) e Grande (30-40px).
        $pad_class = ' olo-og-pad';
        if ( $pad === 'small' )  $pad_class = ' uk-padding-small';
        if ( $pad === 'large' )  $pad_class = ' uk-padding';

        // Title tag
        $title_tag = in_array( $s['title_size'] ?? 'h3', [ 'h1', 'h2', 'h3', 'h4' ], true ) ? ( $s['title_size'] ?? 'h3' ) : 'h3';

        // Hover effects
        $hover_effect  = $s['hover_effect'] ?? 'none';
        $hover_overlay = $s['hover_overlay'] ?? 'always';

        $img_class = 'mos-og-img';
        if ( $hover_effect !== 'none' ) {
            $img_class .= ' mos-og-hover-' . esc_attr( $hover_effect );
        }

        $overlay_class = '';
        $needs_toggle  = false;
        if ( $hover_overlay !== 'always' ) {
            $needs_toggle  = true;
            $overlay_class = ' uk-transition-' . esc_attr( $hover_overlay );
        }

        // Ribbon
        $ribbon_position = esc_attr( $s['ribbon_position'] ?? 'top-right' );
        // Vuoto (il default del config) = colori della palette. Prima usciva
        // `background: ;` e il nastrino delle tile nuove restava senza fondo.
        $ribbon_bg       = $this->safe_color_css( $s['ribbon_bg'] ?? '' ) ?: 'var(--olo-color-primary, #e1474f)';
        $ribbon_color    = $this->safe_color_css( $s['ribbon_color'] ?? '' ) ?: 'var(--olo-color-primary-contrast, #ffffff)';

        $uid = 'mos-og-' . wp_rand( 10000, 99999 );

        $wrap_class = 'olo-overlaygrid olo-og--preset-' . esc_attr( $preset_id ) . ( $masonry ? ' olo-og--masonry' : '' ) . ' ' . $uid;

        // Shadow
        $shadow_v = $s['shadow'] ?? 'none';
        $shadow_map = [
            'sm' => '0 1px 2px rgba(16,24,40,.06), 0 6px 16px -10px rgba(16,24,40,.18)',
            'md' => '0 2px 4px rgba(16,24,40,.06), 0 14px 28px -12px rgba(22,38,61,.28)',
            'lg' => '0 8px 24px -6px rgba(16,24,40,.18), 0 18px 40px -12px rgba(22,38,61,.30)',
            'xl' => '0 12px 32px -8px rgba(16,24,40,.20), 0 28px 56px -14px rgba(22,38,61,.34)',
        ];
        $shadow_css = isset( $shadow_map[ $shadow_v ] ) ? 'box-shadow:' . $shadow_map[ $shadow_v ] . ';' : '';

        // CTA classes
        $cta_class_map = [
            'underline' => 'olo-og-cta olo-og-cta--underline',
            'arrow'     => 'olo-og-cta olo-og-cta--arrow',
            'pill'      => 'olo-og-cta olo-og-cta--pill',
            'text'      => 'olo-og-cta olo-og-cta--text',
        ];
        $cta_class = $cta_class_map[ $cta_style ] ?? $cta_class_map['arrow'];

        ob_start();
        ?>
        <?php // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- inline CSS below is built exclusively from values sanitized above: safe_color_css() for every colour, absint()/intval()/floatval() for sizes, preg_match/in_array whitelists for weight and enums, fixed shadow map, build_border_radius_css()/build_wow_effects_css()/Olobuild_Tile_Utils::image_frame() internal helpers (image_frame validates ratio, object-fit and focal point with its own whitelists), internal wp_rand() uid. ?>
        <style>
            .<?php echo $uid; ?> .mos-og-img { transition: transform 0.5s ease, filter 0.5s ease; width: 100%; <?php echo $img_box; ?> <?php echo $img_frame['immagine']; ?> }
            .<?php echo $uid; ?> > div > div > .uk-panel,
            .<?php echo $uid; ?> > div > div > a {
                <?php if ( $item_radius_css ) : ?>border-radius: <?php echo $item_radius_css; ?>;<?php endif; ?>
                <?php echo $shadow_css; ?>
            }
            <?php // Sul telefono non si passa sopra: il testo che «compare al passaggio» restava invisibile (16 nov 2026). ?>
            @media (hover: none) {
                .<?php echo $uid; ?> [class*="uk-transition-fade"], .<?php echo $uid; ?> [class*="uk-transition-slide"] { opacity: 1 !important; transform: none !important; }
            }
            .<?php echo $uid; ?> .mos-og-hover-zoom:hover,
            .<?php echo $uid; ?> .uk-transition-toggle:hover .mos-og-hover-zoom { transform: scale(1.08); }
            .<?php echo $uid; ?> .mos-og-hover-zoom-rotate:hover,
            .<?php echo $uid; ?> .uk-transition-toggle:hover .mos-og-hover-zoom-rotate { transform: scale(1.08) rotate(2deg); }
            .<?php echo $uid; ?> .mos-og-hover-brightness { filter: brightness(0.7); }
            .<?php echo $uid; ?> .mos-og-hover-brightness:hover,
            .<?php echo $uid; ?> .uk-transition-toggle:hover .mos-og-hover-brightness { filter: brightness(1); }
            .<?php echo $uid; ?> .mos-og-hover-desaturate { filter: grayscale(100%); }
            .<?php echo $uid; ?> .mos-og-hover-desaturate:hover,
            .<?php echo $uid; ?> .uk-transition-toggle:hover .mos-og-hover-desaturate { filter: grayscale(0%); }
            .<?php echo $uid; ?> .mos-og-hover-blur-in { filter: blur(3px); }
            .<?php echo $uid; ?> .mos-og-hover-blur-in:hover,
            .<?php echo $uid; ?> .uk-transition-toggle:hover .mos-og-hover-blur-in { filter: blur(0); }

            /* Custom overlay */
            .<?php echo $uid; ?> .uk-overlay-primary,
            .<?php echo $uid; ?> .uk-overlay-default {
                <?php if ( $overlay_grad ) : ?>
                background: linear-gradient(180deg, rgba(0,0,0,0) 0%, <?php echo $overlay_clr; ?> 100%);
                <?php else : ?>
                background: <?php echo $overlay_clr; ?>;
                <?php endif; ?>
                color: <?php echo $title_clr; ?>;
            }
            <?php if ( $overlay_grad ) :
                // Velo sfumato in basso o in alto: pieno dietro al testo, la sfumatura sta FUORI dalla didascalia, verso
                // il centro della foto. Prima cominciava dal bordo della didascalia, cioè dal titolo, che restava sulla
                // foto quasi nuda: su una foto chiara (roccia, un piatto bianco) non si leggeva (16 nov 2026, ep. 31).
                // Solo le didascalie larghe quanto la card (in basso, in alto) sfumano: un riquadro in un angolo o al
                // centro (uk-position-bottom-left, -center…) è un'etichetta, e si riempie e basta; «Su tutta la card»
                // tiene la sfumatura dall'alto. La sfumatura è lunga al massimo
                // metà della didascalia: nelle card basse del mosaico non copre tutta la foto.
                foreach ( [ 'bottom' => [ '::before', 'bottom', '180deg' ], 'top' => [ '::after', 'top', '0deg' ] ] as $lato => $v ) :
                    $sel = '.' . $uid . ' .uk-overlay-primary.uk-position-' . $lato . ', .' . $uid . ' .uk-overlay-default.uk-position-' . $lato;
                    ?>
            <?php echo $sel; ?> { background: <?php echo $overlay_clr; ?>; }
            <?php echo str_replace( ', ', $v[0] . ', ', $sel ) . $v[0]; ?> { content: ''; position: absolute; left: 0; right: 0; <?php echo $v[1]; ?>: 100%; height: min(72px, 50%); background: linear-gradient(<?php echo $v[2]; ?>, rgba(0,0,0,0) 0%, <?php echo $overlay_clr; ?> 100%); pointer-events: none; }
                <?php endforeach; ?>
            .<?php echo $uid; ?> .uk-overlay-primary[class*="uk-position-bottom-"], .<?php echo $uid; ?> .uk-overlay-default[class*="uk-position-bottom-"],
            .<?php echo $uid; ?> .uk-overlay-primary[class*="uk-position-top-"], .<?php echo $uid; ?> .uk-overlay-default[class*="uk-position-top-"],
            .<?php echo $uid; ?> .uk-overlay-primary[class*="uk-position-center"], .<?php echo $uid; ?> .uk-overlay-default[class*="uk-position-center"] { background: <?php echo $overlay_clr; ?>; }
            <?php endif; ?>
            <?php // La didascalia delle card con foto ha la classe uk-overlay-primary/-default, MAI
                  // «uk-overlay»: con `.uk-overlay h3` colore, peso, spaziatura e maiuscolo del
                  // titolo (e colore e corpo del sottotitolo) non arrivavano, e restavano il bianco
                  // e il peso 400 di UIkit. Peso, spaziatura e maiuscolo stanno a (0,2,0): sotto lo
                  // «Stile tipografico» (.olo-typo-x.olo-typo-x h3, 0,2,1), che deve continuare a
                  // vincere come prima. Il colore, che il preset non tocca, sta più in alto per
                  // battere `.uk-section-primary h3` (0,2,1) di UIkit. Il sottotitolo prende solo
                  // colore e corpo: un margine qui avrebbe stretto lo spazio verso la CTA dei
                  // template salvati (da 30 a 10 px). ?>
            .<?php echo $uid; ?> .olo-og-title {
                font-weight: <?php echo $title_w; ?>;
                letter-spacing: <?php echo (float) $title_ls; ?>em;
                <?php if ( $title_upper ) : ?>text-transform: uppercase;<?php endif; ?>
                margin: 0;
            }
            .<?php echo $uid; ?> .uk-overlay-primary > .olo-og-title,
            .<?php echo $uid; ?> .uk-overlay-default > .olo-og-title {
                color: <?php echo $title_clr; ?>;
            }
            .<?php echo $uid; ?> .uk-overlay-primary > p,
            .<?php echo $uid; ?> .uk-overlay-default > p {
                color: <?php echo $subtitle_clr; ?>;
                font-size: <?php echo (int) $subtitle_sz; ?>px;
            }

            /* CTA */
            .<?php echo $uid; ?> .olo-og-cta { display: inline-flex; align-items: center; gap: 6px; font-size: 13px; font-weight: 600; margin-top: 10px; color: <?php echo $title_clr; ?>; transition: all 0.25s ease; }
            .<?php echo $uid; ?> .olo-og-cta--underline { border-bottom: 1.5px solid currentColor; padding-bottom: 2px; }
            .<?php echo $uid; ?> .olo-og-cta--arrow .olo-og-cta__arrow { transition: transform 0.25s ease; }
            .<?php echo $uid; ?> .uk-panel:hover .olo-og-cta--arrow .olo-og-cta__arrow,
            .<?php echo $uid; ?> a:hover .olo-og-cta--arrow .olo-og-cta__arrow { transform: translateX(4px); }
            .<?php echo $uid; ?> .olo-og-cta--pill { background: var(--olo-color-primary, #e1474f); color: var(--olo-color-primary-contrast, #fff); border-radius: 999px; padding: 8px 18px; }
            <?php // Sul velo del colore primario la pillola primaria sparirebbe: si inverte (16 nov 2026). ?>
            <?php if ( false !== strpos( (string) $overlay_clr, 'primary' ) && false === strpos( (string) $overlay_clr, 'primary-contrast' ) ) : ?>
            .<?php echo $uid; ?> .uk-overlay-primary .olo-og-cta--pill, .<?php echo $uid; ?> .uk-overlay-default .olo-og-cta--pill { background: var(--olo-color-primary-contrast, #fff); color: var(--olo-color-primary, #e1474f); }
            <?php endif; ?>
            /* Card con link: il fuoco da tastiera si vede */
            .<?php echo $uid; ?> a.uk-display-block:focus-visible { outline: 2px solid var(--olo-color-primary, #e1474f); outline-offset: 2px; }
            .<?php echo $uid; ?> .olo-og-nav { color: #fff; background: rgba(0,0,0,.35); border-radius: 50%; padding: .625em; }
            .<?php echo $uid; ?> .olo-og-nav:focus-visible, .<?php echo $uid; ?> .olo-og-dots a:focus-visible { outline: 2px solid var(--olo-color-primary, #e1474f); outline-offset: 2px; }

            /* Card non-immagine (text/icon/graphic) — niente placeholder grigio */
            /* Padding «Medio» della didascalia */
            .<?php echo $uid; ?> .olo-og-pad { padding: 1.5rem; }
            .<?php echo $uid; ?> .olo-og-card { display:flex; flex-direction:column; align-items:flex-start; padding:24px; border:1px solid rgba(255,255,255,0.12); box-sizing:border-box; }
            /* Overlay "bare" (card non-immagine): nessun fondo scuro, eredita i colori titolo/sottotitolo */
            .<?php echo $uid; ?> .olo-og-overlay--bare { background:transparent; color: <?php echo $title_clr; ?>; }
            .<?php echo $uid; ?> .olo-og-overlay--bare h1,
            .<?php echo $uid; ?> .olo-og-overlay--bare h2,
            .<?php echo $uid; ?> .olo-og-overlay--bare h3,
            .<?php echo $uid; ?> .olo-og-overlay--bare h4 {
                color: <?php echo $title_clr; ?>;
                font-weight: <?php echo $title_w; ?>;
                letter-spacing: <?php echo (float) $title_ls; ?>em;
                <?php if ( $title_upper ) : ?>text-transform: uppercase;<?php endif; ?>
                margin: 0;
            }
            .<?php echo $uid; ?> .olo-og-overlay--bare p { color: <?php echo $subtitle_clr; ?>; font-size: <?php echo (int) $subtitle_sz; ?>px; margin: 6px 0 0; }
            .<?php echo $uid; ?> .olo-og-card__icon { display:inline-flex; align-items:center; justify-content:center; color:var(--olo-color-accent, #B9FBE7); }
            .<?php echo $uid; ?> .olo-og-card__icon svg { width:32px; height:32px; }
            .<?php echo $uid; ?> .olo-og-card__icon [uk-icon], .<?php echo $uid; ?> .olo-og-card__icon .olo-lucide-icon { color:inherit; }
            .<?php echo $uid; ?> .olo-og-card__graphic { display:grid; grid-template-columns:repeat(4, 1fr); gap:6px; width:120px; }
            .<?php echo $uid; ?> .olo-og-card__graphic > span { display:block; aspect-ratio:1/1; border-radius:3px; background:var(--olo-color-accent, #B9FBE7); }
            .<?php echo $uid; ?> .olo-og-card__graphic > span:nth-child(3n+2) { background:color-mix(in srgb, var(--olo-color-accent, #B9FBE7) 88%, var(--olo-color-dark, #0E1B2E)); }
            .<?php echo $uid; ?> .olo-og-card__graphic > span:nth-child(4n+1) { opacity:0.55; }
            .<?php echo $uid; ?> .olo-og-card__body { color: <?php echo $subtitle_clr; ?>; font-size: <?php echo (int) $subtitle_sz; ?>px; line-height:1.5; margin:6px 0 0; }

            /* Ribbon */
            .<?php echo $uid; ?> .mos-og-ribbon { position: absolute; z-index: 2; font-size: 11px; font-weight: 700; padding: 4px 12px; text-transform: uppercase; letter-spacing: 0.5px; background: <?php echo $ribbon_bg; ?>; color: <?php echo $ribbon_color; ?>; }
            .<?php echo $uid; ?> .mos-og-ribbon--top-right { top: 0; right: 14px; border-radius: 0 0 4px 4px; }
            .<?php echo $uid; ?> .mos-og-ribbon--top-left { top: 0; left: 14px; border-radius: 0 0 4px 4px; }

            <?php
            // V3.26.0 — preset extras
            echo $this->get_preset_extra_css( $preset_id, '.' . $uid, $s );
            // Il selettore del titolo deve esistere nel markup (classe olo-og-title sul
            // titolo di ogni card): con '.olo-grid-title' bagliore e prompt non comparivano.
            echo $this->build_wow_effects_css( $s, '.' . $uid, '.olo-og-title' );
            ?>
            <?php if ( $masonry ) :
                $gap_px = [ 'collapse' => 0, 'small' => 15, 'medium' => 30, 'large' => 40 ];
                $mgap   = $gap_px[ $gap ] ?? 30;
                $mrow_m = max( 140, (int) round( $height * 0.9 ) );
            ?>
            .<?php echo $uid; ?>.olo-og--masonry > div { display:grid !important; grid-template-columns:repeat(<?php echo (int) $columns; ?>,1fr); grid-auto-rows:<?php echo (int) $height; ?>px; grid-auto-flow:dense; gap:<?php echo (int) $mgap; ?>px; margin:0 !important; }
            .<?php echo $uid; ?>.olo-og--masonry > div > div { width:auto !important; padding:0 !important; margin:0 !important; }
            .<?php echo $uid; ?>.olo-og--masonry > div > div.olo-og-tall { grid-row:span 2; }
            .<?php echo $uid; ?>.olo-og--masonry > div > div.olo-og-wide { grid-column:span 2; }
            .<?php echo $uid; ?>.olo-og--masonry > div > div > .uk-panel,
            .<?php echo $uid; ?>.olo-og--masonry > div > div > a { height:100%; display:block; }
            .<?php echo $uid; ?>.olo-og--masonry .mos-og-img { height:100% !important; }
            .<?php echo $uid; ?>.olo-og--masonry .olo-og-ph { height:100% !important; }
            .<?php echo $uid; ?>.olo-og--masonry .olo-og-card { height:100% !important; }
            <?php if ( $cols_lap ) : ?>@media(min-width:960px) and (max-width:1199px){ .<?php echo $uid; ?>.olo-og--masonry > div { grid-template-columns:repeat(<?php echo (int) $cols_lap; ?>,1fr) !important; } }<?php endif; ?>
            <?php if ( $cols_tab ) : ?>@media(min-width:640px) and (max-width:959px){ .<?php echo $uid; ?>.olo-og--masonry > div { grid-template-columns:repeat(<?php echo (int) $cols_tab; ?>,1fr) !important; } }<?php endif; ?>
            @media(max-width:640px){ .<?php echo $uid; ?>.olo-og--masonry > div { grid-template-columns:repeat(<?php echo (int) $cols_mob; ?>,1fr) !important; grid-auto-rows:<?php echo (int) $mrow_m; ?>px; } .<?php echo $uid; ?>.olo-og--masonry > div > div.olo-og-tall, .<?php echo $uid; ?>.olo-og--masonry > div > div.olo-og-wide { grid-row:auto; grid-column:auto; } }
            <?php endif; ?>
            <?php
            // Le colonne seguono la LARGHEZZA DELLA TILE, non solo quella dello schermo: in mezza pagina tre card
            // restavano larghe 130 px e il testo usciva dalla foto (16 nov 2026, episodio 31). Sopra il telefono,
            // per ogni fascia di schermo, la tile toglie colonne finché ogni card ha almeno 220 px. Il telefono
            // tiene le sue colonne. Soglie in px: le unità cq valgono solo dentro un contenitore (audit).
            $fasce = [
                [ 640, 959, $cols_tab ?: $cols_mob ],
                [ 960, $cols_lap ? 1199 : 0, $cols_lap ?: $columns ],
            ];
            if ( $cols_lap ) {
                $fasce[] = [ 1200, 0, $columns ];
            }
            foreach ( $scorre ? [] : $fasce as $fascia ) {
                $n = (int) $fascia[2];
                if ( $n < 2 ) {
                    continue;
                }
                echo '@media (min-width:' . (int) $fascia[0] . 'px)' . ( $fascia[1] ? ' and (max-width:' . (int) $fascia[1] . 'px)' : '' ) . '{';
                for ( $k = $n - 1; $k >= 1; $k-- ) {
                    $soglia = ( $k + 1 ) * 220 - 1;
                    if ( $masonry ) {
                        echo '@container olo-og (max-width:' . $soglia . 'px){.' . $uid . '.olo-og--masonry > div{grid-template-columns:repeat(' . $k . ',1fr) !important}'
                            . ( 1 === $k ? '.' . $uid . '.olo-og--masonry > div > div.olo-og-wide{grid-column:auto}' : '' ) . '}';
                    } else {
                        echo '@container olo-og (max-width:' . $soglia . 'px){.' . $uid . ' > div > div{width:' . round( 100 / $k, 4 ) . '% !important}}';
                    }
                }
                echo '}';
            }
            ?>
            .<?php echo $uid; ?> { container-type: inline-size; container-name: olo-og; }
        </style>
        <?php // phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        <div class="<?php echo $wrap_class; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- class list built above from esc_attr()'d preset id, fixed literals and internal wp_rand() uid. ?>">
            <?php if ( $scorre ) : ?>
            <div class="uk-position-relative uk-visible-toggle" tabindex="-1" uk-slider>
                <div class="uk-slider-container">
            <?php endif; ?>
            <div class="<?php echo $scorre ? 'uk-slider-items uk-grid ' : ''; ?>uk-child-width-1-<?php echo (int) $cols_mob; ?><?php echo $cols_tab ? ' uk-child-width-1-' . (int) $cols_tab . '@s' : ''; ?><?php echo $cols_lap ? ' uk-child-width-1-' . (int) $cols_lap . '@m uk-child-width-1-' . (int) $columns . '@l' : ' uk-child-width-1-' . (int) $columns . '@m'; ?> <?php echo $gap_class; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $gap_class built above from fixed literals + esc_attr(); $grid_attr is a fixed uk-grid literal. ?>" <?php echo $scorre ? '' : $grid_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed literal. ?>>
                <?php foreach ( $items as $item ) :
                    $has_link    = ! empty( $item['link'] );
                    $link_url    = $has_link ? esc_url( $item['link'] ) : '';
                    $toggle_cls  = $needs_toggle ? ' uk-transition-toggle' : '';
                    $wrapper_tag = $has_link ? 'a' : 'div';
                    // Focalizzabile solo la card con link (il link lo è già di suo):
                    // una card senza link non è un comando, il tab non deve fermarcisi.
                    $wrapper_attr = $has_link
                        ? 'href="' . $link_url . '" class="uk-link-reset uk-display-block' . $toggle_cls . '" style="overflow:hidden;position:relative;"'
                        : 'class="uk-panel' . $toggle_cls . '" style="overflow:hidden;position:relative;"';
                    $cell_cls = $masonry ? trim( ( ! empty( $item['tall'] ) ? 'olo-og-tall ' : '' ) . ( ! empty( $item['wide'] ) ? 'olo-og-wide' : '' ) ) : '';
                ?>
                    <div<?php echo $cell_cls ? ' class="' . esc_attr( $cell_cls ) . '"' : ''; ?>>
                        <<?php echo $wrapper_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $wrapper_tag is 'a'|'div' from the fixed ternary above; $wrapper_attr built above from esc_url()'d link + fixed class/style literals. ?> <?php echo $wrapper_attr; ?>>
                            <?php
                            // Tipo card (additivo): 'image' (default) resta IDENTICO; le altre
                            // rendono una card piena con sfondo/icona/grafica (no placeholder grigio).
                            $card_type = in_array( $item['card_type'] ?? 'image', [ 'image', 'text', 'icon', 'graphic' ], true ) ? ( $item['card_type'] ?? 'image' ) : 'image';
                            ?>
                            <?php if ( $card_type === 'image' ) : ?>
                                <?php if ( ! empty( $item['image'] ) ) : ?>
                                    <?php
                                    $og_img = Olobuild_Tile_Utils::img_srcset( absint( $item['image_id'] ?? 0 ), $item['image'], $item['title'] ?? '', $img_class );
                                    echo $this->render_hover_wrap( $og_img, $item['hover_image'] ?? '', $item['hover_video'] ?? '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- <img> HTML from Olobuild_Tile_Utils::img_srcset() and hover wrapper from render_hover_wrap(), both escape internally (esc_url/esc_attr).
                                    ?>
                                <?php else : ?>
                                    <?php // Il segnaposto sta al posto dell'immagine: segue la stessa
                                          // cornice, altrimenti con una proporzione scelta le celle
                                          // senza foto resterebbero alte quanto prima e sfalserebbero
                                          // la griglia. ?>
                                    <div class="olo-og-ph" style="<?php echo esc_attr( $img_box ); ?>background:var(--olo-color-dark, #1F2937);width:100%;"></div>
                                <?php endif; ?>
                            <?php else :
                                // Card piena (text/icon/graphic): sfondo card + contenuto in alto.
                                $card_bg_css = $this->safe_color_css( $item['card_bg'] ?? '' ) ?: 'var(--olo-color-dark, #0E1B2E)';
                            ?>
                                <?php // Anche le card non-immagine seguono la cornice: in una griglia
                                      // mista, se solo le foto prendessero la proporzione le celle
                                      // resterebbero di due altezze diverse. Col default 'auto' qui
                                      // esce la stessa altezza fissa di prima. ?>
                                <div class="olo-og-card olo-og-card--<?php echo esc_attr( $card_type ); ?>" style="<?php echo esc_attr( $img_box ); ?>background:<?php echo esc_attr( $card_bg_css ); ?>;width:100%;">
                                    <?php if ( $card_type === 'icon' && ! empty( $item['icon'] ) ) :
                                        $icon_clr = $this->safe_color_css( $item['icon_color'] ?? '' );
                                        $icon_attr = $icon_clr ? 'style="color:' . esc_attr( $icon_clr ) . ';"' : '';
                                    ?>
                                        <span class="olo-og-card__icon" <?php echo $icon_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- inline color from safe_color_css() + esc_attr() above. ?>><?php echo $this->render_icon_html( $item['icon'], 1.6 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- render_icon_html() escapes/sanitizes icon markup internally. ?></span>
                                    <?php elseif ( $card_type === 'graphic' ) : ?>
                                        <span class="olo-og-card__graphic" aria-hidden="true">
                                            <span></span><span></span><span></span><span></span>
                                            <span></span><span></span><span></span><span></span>
                                            <span></span><span></span><span></span><span></span>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                            <?php if ( ! empty( $item['ribbon'] ) ) : ?>
                                <span class="mos-og-ribbon mos-og-ribbon--<?php echo $ribbon_position; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- esc_attr()'d at assignment above. ?>"><?php echo esc_html( $item['ribbon'] ); ?></span>
                            <?php endif; ?>
                            <?php
                            list( $ogt_cls, $ogt_data ) = $this->tfx_attrs( $s, 'title', $item['title'] ?? '' );
                            list( $ogs_cls, $ogs_data ) = $this->tfx_attrs( $s, 'subtitle', $item['subtitle'] ?? '' );
                            // Override per-item: titolo/sottotitolo possono avere colore custom che batte il globale
                            $item_t_clr = $this->safe_color_css( $item['item_title_color'] ?? '' );
                            $item_s_clr = $this->safe_color_css( $item['item_subtitle_color'] ?? '' );
                            $item_t_style = $item_t_clr ? ' style="color:' . esc_attr( $item_t_clr ) . ' !important;"' : '';
                            $item_s_style = $item_s_clr ? ' style="color:' . esc_attr( $item_s_clr ) . ' !important;"' : '';
                            ?>
                            <?php
                            // Card non-immagine: niente overlay scuro/gradiente (il testo vive
                            // direttamente sulla card_bg). Card immagine: overlay invariato.
                            $ov_bg_class = ( $card_type === 'image' ) ? 'uk-' . esc_attr( $style ) : 'olo-og-overlay--bare';
                            ?>
                            <div class="<?php echo $ov_bg_class; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- 'uk-overlay-primary'|'uk-overlay-default' (esc_attr) for image cards, fixed literal otherwise. ?> uk-position-<?php echo $position; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $position esc_attr()'d at assignment; $text_class/$pad_class/$overlay_class are fixed UIkit class literals (esc_attr()'d parts). ?> uk-panel<?php echo $text_class . $pad_class . $overlay_class; ?>">
                                <<?php echo $title_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $title_tag whitelisted via in_array() above; tfx_attrs() returns internally-built class/data fragments; $item_t_style built with esc_attr() above. ?> class="olo-og-title uk-margin-remove<?php echo $ogt_cls; ?>"<?php echo $ogt_data; ?><?php echo $item_t_style; ?>><?php echo esc_html( $item['title'] ?? '' ); ?></<?php echo $title_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- whitelisted via in_array() above. ?>>
                                <?php if ( ! empty( $item['subtitle'] ) ) : ?>
                                    <p class="uk-margin-small-top<?php echo $ogs_cls; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- tfx_attrs() returns internally-built class/data fragments; $item_s_style built with esc_attr() above. ?>"<?php echo $ogs_data; ?><?php echo $item_s_style; ?>><?php echo esc_html( $item['subtitle'] ); ?></p>
                                <?php endif; ?>
                                <?php if ( $card_type !== 'image' && ! empty( $item['body'] ) ) : ?>
                                    <p class="olo-og-card__body"><?php echo esc_html( $item['body'] ); ?></p>
                                <?php endif; ?>
                                <?php if ( $show_cta && ! empty( $cta_text ) ) : ?>
                                    <span class="<?php echo esc_attr( $cta_class ); ?>"><?php echo esc_html( $cta_text ); ?><?php if ( $cta_style === 'arrow' ) : ?> <span class="olo-og-cta__arrow" aria-hidden="true">&rarr;</span><?php endif; ?></span>
                                <?php endif; ?>
                            </div>
                        </<?php echo $wrapper_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- 'a'|'div' from the fixed ternary above. ?>>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php if ( $scorre ) : ?>
                </div>
                <?php if ( ! isset( $s['show_arrows'] ) || ! empty( $s['show_arrows'] ) ) : ?>
                <a class="olo-og-nav uk-position-center-left uk-position-small" href uk-slidenav-previous uk-slider-item="previous" role="button" aria-label="<?php echo esc_attr( olobuild_t( 'Card precedenti' ) ); ?>"></a>
                <a class="olo-og-nav uk-position-center-right uk-position-small" href uk-slidenav-next uk-slider-item="next" role="button" aria-label="<?php echo esc_attr( olobuild_t( 'Card successive' ) ); ?>"></a>
                <?php endif; ?>
            </div>
            <?php if ( ! isset( $s['show_dots'] ) || ! empty( $s['show_dots'] ) ) : ?>
            <ul class="olo-og-dots uk-slider-nav uk-dotnav uk-flex-center uk-margin" aria-label="<?php echo esc_attr( olobuild_t( 'Scegli le card' ) ); ?>"></ul>
            <?php endif; ?>
            <?php endif; ?>
        </div>
        <?php
        $tfx_css = $this->tfx_css( $s, '.' . $uid );
        if ( $tfx_css ) echo '<style>' . $tfx_css . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- text-effect CSS built by Olobuild_Text_Effects::css() from whitelisted/sanitized settings.
        $this->tfx_print_script();

        $border_css        = $this->build_border_css( $s['border'] ?? [] );
        $border_hover_css  = $this->build_border_hover_css( ".{$uid}", $s['border'] ?? [], $s['border_hover'] ?? [], intval( $s['border_hover_duration'] ?? 300 ) );
        $border_effect_css = $this->build_border_effect_css( ".{$uid}", $s['border'] ?? [], $s );
        if ( $border_css || $border_hover_css || $border_effect_css ) {
            echo '<style>';
            if ( $border_css ) echo ".{$uid}{{$border_css}}"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- border CSS from base-class build_border_css() (intval'd widths, safe_color_css()'d colours), internal wp_rand() uid.
            echo $border_hover_css . $border_effect_css . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- border CSS from base-class build_border_hover_css()/build_border_effect_css() helpers (intval'd values, safe_color_css()'d colours).
        }
        return ob_get_clean();
    }
}
