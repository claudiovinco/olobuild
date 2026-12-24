<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Olobuild_Button_Tile extends Olobuild_Tile_Base {

    protected $type     = 'button';
    protected $name     = 'Pulsante';
    protected $icon     = 'dashicons-button';
    protected $category = 'essential';
    protected $defaults = [
        'text'               => 'Clicca qui',
        'url'                => '#',
        'target'             => '_self',
        'alignment'          => 'center',
        'full_width'         => false,
        'bg'                 => [ 'type' => 'none' ],
        'bg_color'           => '',
        'text_color'         => '',
        'border_radius'      => '6',
        'tile_padding'       => [ 'top' => 14, 'right' => 32, 'bottom' => 14, 'left' => 32 ],
        'padding_x'          => '32',
        'padding_y'          => '14',
        'font_size'          => '16',
        'font_weight'        => '600',
        'font_family'        => '',
        'letter_spacing'     => '0',
        'text_transform'     => 'none',
        'icon'               => '',
        'icon_position'      => 'before',
        'icon_spacing'       => '8',
        // Dimensione in px (20 = ratio 1 di uk-icon, la resa storica) e colore
        // ('' = quello del testo, anche in hover). Gemelli: TILE_DEFAULTS.button.
        'icon_size'          => 20,
        'icon_color'         => '',
        'border_width'       => '0',
        'border_color'       => '',
        // Ombra NORMALE: preset (shadow) + custom (shadow_h/v/blur/spread/color/inset)
        'shadow'             => 'none',
        'shadow_h'           => 0,
        'shadow_v'           => 0,
        'shadow_blur'        => 0,
        'shadow_spread'      => 0,
        'shadow_color'       => 'rgba(0,0,0,0.15)',
        'shadow_inset'       => false,
        'hover_bg_color'     => '',
        'hover_text_color'   => '',
        'hover_border_color' => '',
        'hover_effect'       => 'lift',
        'hover_image'        => '',
        'hover_video'        => '',
        // Ombra HOVER: '' = invariata; preset oppure custom (hover_shadow_h/v/blur/spread/color/inset)
        'hover_shadow'        => '',
        'hover_shadow_h'      => 0,
        'hover_shadow_v'      => 0,
        'hover_shadow_blur'   => 0,
        'hover_shadow_spread' => 0,
        'hover_shadow_color'  => 'rgba(0,0,0,0.15)',
        'hover_shadow_inset'  => false,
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

    public function render( $settings, $style = [] ) {
        $s   = wp_parse_args( $settings, $this->defaults );
        // La classe nasce dall'aspetto, non dal caso: due pulsanti uguali (cambiano solo parole e link) hanno la
        // stessa classe e lo stesso <style>, che nella pagina finita resta una volta sola (data-olo-unico,
        // Olobuild_Performance_Hints::stili_unici). Prima ogni copia portava il suo foglio da 1,5 KB.
        $aspetto = array_diff_key( $s, array_flip( [ 'text', 'url', 'target' ] ) );
        $uid     = 'olo-btn-' . substr( md5( (string) wp_json_encode( [ $aspetto, $style['bg'] ?? null ] ) ), 0, 10 );

        // Alignment
        $align_class = 'uk-text-' . ( in_array( $s['alignment'], [ 'left', 'center', 'right' ], true ) ? $s['alignment'] : 'center' );

        // Colors
        $bg = $this->safe_color_css( $s['bg_color'] ) ?: 'var(--olo-color-primary, #e1474f)';
        $fg = $this->safe_color_css( $s['text_color'] ) ?: 'var(--olo-color-on-primary, var(--olo-color-primary-contrast, #ffffff))';

        // Sfondo creativo (bg unificato) — se settato (type !== 'none') sovrascrive il
        // bg_color tinta unita usando lo stesso CSS Builder di section/row/iconbox.
        // Per type 'video' e 'gallery' aggiungiamo anche markup HTML dentro il button.
        $bg_creative_css  = '';
        $bg_creative_html = '';
        // Lo Sfondo del tab Stile (style.bg, lo stesso componente di tutte le
        // tile) vive sul pulsante: il contenitore di una tile atomica resta
        // trasparente. Prima veniva scartato e non compariva. settings.bg resta
        // come ripiego per i pulsanti che l'avevano già.
        $bg_obj = ( is_array( $style['bg'] ?? null ) && ( $style['bg']['type'] ?? 'none' ) !== 'none' )
            ? $style['bg']
            : ( $s['bg'] ?? [ 'type' => 'none' ] );
        if ( is_array( $bg_obj ) && ( $bg_obj['type'] ?? 'none' ) !== 'none' && class_exists( 'Olobuild_CSS_Builder' ) ) {
            $cssb = new Olobuild_CSS_Builder();
            $bg_creative_css = $cssb->get_bg_inline_css( $bg_obj );
            if ( $bg_creative_css && ! str_ends_with( $bg_creative_css, ';' ) ) {
                $bg_creative_css .= ';';
            }
            if ( method_exists( $cssb, 'get_bg_html_markup' ) ) {
                $bg_creative_html = $cssb->get_bg_html_markup( $bg_obj );
            }
            // Sovrapposizione del componente Sfondo: sopra lo sfondo, sotto il testo (z-index 2).
            $ov = intval( $bg_obj['overlay_opacity'] ?? 0 );
            if ( $ov > 0 ) {
                $ov_c = $this->safe_color_css( $bg_obj['overlay_color'] ?? '' ) ?: 'var(--olo-color-dark, #000000)';
                $bg_creative_html .= '<span aria-hidden="true" style="position:absolute;inset:0;z-index:1;pointer-events:none;background-color:' . esc_attr( $ov_c ) . ';opacity:' . ( min( 100, $ov ) / 100 ) . '"></span>';
            }
        }

        // Border radius — l'utente si aspetta che il valore impostato corrisponda alla
        // curvatura INTERNA del bordo (= dove inizia il content). In CSS standard,
        // `border-radius: X` produce curvatura esterna X e interna max(0, X - border_width).
        // Per ottenere interno = X applichiamo (X + border_width) all'elemento col bordo.
        $border_data_for_bw = $this->parse_border( $s['border'] ?? [] );
        $bw_uniform = 0;
        if ( $border_data_for_bw
            && $border_data_for_bw['top'] === $border_data_for_bw['right']
            && $border_data_for_bw['right'] === $border_data_for_bw['bottom']
            && $border_data_for_bw['bottom'] === $border_data_for_bw['left'] ) {
            $bw_uniform = max( 0, intval( $border_data_for_bw['top'] ) );
        }
        // Include anche il border legacy ($border_width definito più sotto) nel calcolo
        $bw_legacy  = absint( $s['border_width'] ?? 0 );
        $bw_compensate = max( $bw_uniform, $bw_legacy );

        $rad_raw = $s['border_radius'];
        if ( is_array( $rad_raw ) ) {
            $rad_css = sprintf( '%dpx %dpx %dpx %dpx',
                absint( $rad_raw['tl'] ?? 0 ) + $bw_compensate,
                absint( $rad_raw['tr'] ?? 0 ) + $bw_compensate,
                absint( $rad_raw['br'] ?? 0 ) + $bw_compensate,
                absint( $rad_raw['bl'] ?? 0 ) + $bw_compensate
            );
        } else {
            $rad_css = ( absint( $rad_raw ) + $bw_compensate ) . 'px';
        }

        // Sfondo in hover scelto senza il testo in hover: se il testo di sempre non si legge sul
        // nuovo fondo, il chiaro o lo scuro della Palette (vale per questo render, non si salva).
        if ( is_string( $s['hover_bg_color'] ?? null ) && '' !== $s['hover_bg_color'] && empty( $s['hover_text_color'] ) && ! empty( $s['text_color'] ) && is_string( $s['text_color'] ) ) {
            $testo_hover = Olobuild_Tile_Utils::testo_su_fondo( $this->safe_color_css( $s['hover_bg_color'] ), $this->safe_color_css( $s['text_color'] ) );
            if ( '' !== $testo_hover ) {
                $s['hover_text_color'] = $testo_hover;
            }
        }

        // Hover CSS dichiarativo — duale dell'helper JS withHover() in _shared.js.
        // Vedi class-tile-base.php::build_hover_css() per il design.
        $hover = $this->build_hover_css( $s, [
            'bg_color'      => [ 'css' => 'background-color', 'hover_key' => 'hover_bg_color',   'important' => true ],
            'text_color'    => [ 'css' => 'color',            'hover_key' => 'hover_text_color', 'important' => true ],
            'border_radius' => 'border-radius',
        ] );

        // Typography preset (global style) — slug whitelist: il valore finisce
        // interpolato nei nomi delle custom property CSS, quindi solo [A-Za-z0-9_-].
        $tp = sanitize_text_field( $s['typography_preset'] ?? '' );
        if ( $tp !== '' && ! preg_match( '/^[A-Za-z0-9_-]+$/', $tp ) ) {
            $tp = '';
        }
        $tp_css = '';
        if ( $tp ) {
            $tp_css .= "font-family: var(--olo-font-{$tp}-family);\n";
            $tp_css .= "font-weight: var(--olo-font-{$tp}-weight);\n";
            $tp_css .= "text-transform: var(--olo-font-{$tp}-transform);\n";
            $tp_css .= "line-height: var(--olo-font-{$tp}-line-height);\n";
            $tp_css .= "letter-spacing: var(--olo-font-{$tp}-letter-spacing);\n";
        }

        // Minimo garantito: la famiglia scelta nel controllo, quando non c'è uno
        // stile collegato (con lo stile la famiglia viene da lì, e l'inspector
        // quella riga non la mostra). Calcolata QUI: subito sotto $tp diventa il padding.
        $btn_ff = $tp ? '' : $this->resolve_font_family( (string) ( $s['font_family'] ?? '' ) );
        if ( $btn_ff === 'inherit' ) {
            $btn_ff = '';
        }

        // Padding: tile_padding (standard spacing object) with backward compat for padding_x/padding_y
        $tp = $s['tile_padding'] ?? null;
        if ( is_array( $tp ) ) {
            $pt = absint( $tp['top'] ?? 14 );
            $pr = absint( $tp['right'] ?? 32 );
            $pb = absint( $tp['bottom'] ?? 14 );
            $pl = absint( $tp['left'] ?? 32 );
        } else {
            $py_val = absint( $s['padding_y'] ?? 14 );
            $px_val = absint( $s['padding_x'] ?? 32 );
            $pt = $pb = $py_val;
            $pr = $pl = $px_val;
        }
        $fs = absint( $s['font_size'] );
        $fw_width = ! empty( $s['full_width'] ) ? 'width: 100%;' : '';
        $font_weight = absint( $s['font_weight'] ) ?: 600;
        $letter_spacing = floatval( $s['letter_spacing'] );
        $text_transform = in_array( $s['text_transform'], [ 'none', 'uppercase', 'lowercase', 'capitalize' ], true ) ? $s['text_transform'] : 'none';

        // Border (legacy)
        $border_width = absint( $s['border_width'] ?? 0 );
        $border_color = $this->safe_color_css( $s['border_color'] ?? '' ) ?: 'var(--olo-color-primary, #e1474f)';

        // Border system — applicato a .olo-btn-link (il pulsante visibile),
        // NON al wrapper .uid (che è solo container con allineamento/padding).
        // Nota: usiamo build_border_hover_props (decoupled) invece di build_border_hover_css
        // per evitare che la transition border generi una regola CSS separata che
        // sovrascriverebbe le transition di border-radius/bg/color (CSS shorthand reset).
        $btn_sel              = ".{$uid} .olo-btn-link";
        $border_css           = $this->build_border_css( $s['border'] ?? [] );
        $border_hover_props   = $this->build_border_hover_props( $s['border'] ?? [], $s['border_hover'] ?? [], intval( $s['border_hover_duration'] ?? 300 ) );
        $border_effect_css    = $this->build_border_effect_css( $btn_sel, $s['border'] ?? [], $s );

        // Shadow — variant 'button' usa ombre più visibili (alpha 18-35%)
        // invece dei valori "standard" troppo deboli (8-15%) per bottoni colorati.
        // shadow_value() gestisce sia i preset (sm/md/lg/xl) sia 'custom' (shadow_h/v/blur/
        // spread/color/inset). Prima si usava shadow() preset-only → l'ombra custom era ignorata.
        $shadow = Olobuild_Tile_Utils::shadow_value( $s, 'shadow', 'button' );

        // Hover colors
        $hover_bg     = $this->safe_color_css( $s['hover_bg_color'] );
        $hover_fg     = $this->safe_color_css( $s['hover_text_color'] );
        $hover_bc     = $this->safe_color_css( $s['hover_border_color'] );
        // Hover shadow: '' = invariata (nessun override al hover). Altrimenti preset o custom
        // (hover_shadow_h/v/blur/spread/color/inset) via shadow_value() con prefix 'hover_shadow'.
        $hover_shadow = ( ( $s['hover_shadow'] ?? '' ) !== '' ) ? Olobuild_Tile_Utils::shadow_value( $s, 'hover_shadow', 'button' ) : '';
        $hover_effect = $s['hover_effect'] ?? 'lift';

        // Hover image/video
        $has_hover_media = ! empty( $s['hover_image'] ) || ! empty( $s['hover_video'] );

        // Determine the hover-transform target:
        // with hover media → .olo-hover-wrap  (so button + media move together)
        // without           → .olo-btn-link
        $transform_sel = $has_hover_media
            ? '.olo-hover-wrap'
            : '.olo-btn-link';

        // Transition properties — quelle hoverable (bg/color/border-radius) sono già
        // generate dall'helper con la durata custom, qui solo il resto del legacy.
        // `transform` va incluso nella stessa regola SOLO se il target è .olo-btn-link;
        // altrimenti il blocco "Transform effects" più sotto applica una transition
        // separata sul wrap (selettore diverso, niente conflitto di overrideing).
        // L'Ombra ha il toggle Normale/Hover: la sua «Durata» (senza chiave 0.25s come sempre).
        $base_transitions = [ 'border-color 0.25s ease', 'box-shadow ' . Olobuild_Tile_Utils::durata_hover( $s, 'shadow_hover_duration', '0.25s' ) . ' ease' ];
        if ( $transform_sel === '.olo-btn-link' ) {
            $base_transitions[] = 'transform 0.25s ease';
        }
        $transitions = array_merge( $base_transitions, $hover['transitions'] );
        // Aggiungi la transition border (con la sua durata custom) al transition shorthand
        // principale, così non collide con border-radius/bg/color.
        if ( $border_hover_props['transition'] !== '' ) {
            $transitions[] = $border_hover_props['transition'];
        }

        // Icona: calcolata prima del <style>, perché l'SVG di un'icona personalizzata
        // deve riempire lo spazio della Dimensione scelta (regola in fondo al <style>).
        $icon_html    = $this->icona_pulsante( $s );
        $icona_custom = $icon_html !== '' && $this->origine_icona( $s['icon'] ) === 'custom';

        ob_start();
        ?>
        <?php // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- inline CSS below is built exclusively from values sanitized above: safe_color_css() whitelist for every colour, absint()/floatval() for sizes, in_array() whitelists for enums, slug-whitelisted typography preset, Olobuild_CSS_Builder/Olobuild_Tile_Utils/Olobuild_Tile_Base shared helpers (sanitized internally), fixed literals from ternaries/switch maps and the internally generated $uid. ?>
        <style data-olo-unico>
            .<?php echo $uid; ?> { overflow: visible; }
            .<?php echo $uid; ?> .olo-btn-link {
                display: inline-block;
                <?php echo $fw_width; ?>
                padding: <?php echo $pt; ?>px <?php echo $pr; ?>px <?php echo $pb; ?>px <?php echo $pl; ?>px;
                position: relative;
                overflow: hidden;
                <?php if ( $bg_creative_css ) : ?>
                <?php echo $bg_creative_css; ?>
                <?php else : ?>
                background-color: <?php echo $bg; ?> !important;
                <?php endif; ?>
                <?php if ( $bg_creative_html ) : ?>
                /* video/gallery bg: testo sopra il video */
                <?php endif; ?>
                color: <?php echo $fg; ?> !important;
                border-radius: <?php echo $rad_css; ?>;
                font-size: <?php echo $fs; ?>px;
                font-weight: <?php echo $font_weight; ?>;
                <?php if ( $btn_ff ) : // resolve_font_family() ammette solo lettere, cifre, spazi, virgole, apici, trattini e var(): niente < > { } ; — in un <style> esc_attr() romperebbe gli apici ?>font-family: <?php echo $btn_ff; ?>;<?php endif; ?>
                <?php if ( $tp_css ) : echo $tp_css; endif; ?>
                text-decoration: none !important;
                text-align: center;
                cursor: pointer;
                position: relative;
                <?php if ( $letter_spacing > 0 ) : ?>letter-spacing: <?php echo $letter_spacing; ?>px;<?php endif; ?>
                <?php if ( $text_transform !== 'none' ) : ?>text-transform: <?php echo $text_transform; ?>;<?php endif; ?>
                <?php if ( $border_width > 0 ) : ?>border: <?php echo $border_width; ?>px solid <?php echo $border_color; ?>;<?php endif; ?>
                <?php if ( $shadow !== 'none' ) : ?>box-shadow: <?php echo $shadow; ?>;<?php endif; ?>
                transition: <?php echo implode( ', ', $transitions ); ?>;
            }
            .<?php echo $uid; ?> .olo-btn-link > .olo-btn-text,
            .<?php echo $uid; ?> .olo-btn-link > span {
                position: relative;
                z-index: 2;
            }
            .<?php echo $uid; ?> .olo-btn-link > .olo-bg-video,
            .<?php echo $uid; ?> .olo-btn-link > [class*="-bggal"] {
                z-index: 0;
            }
            .<?php echo $uid; ?> .olo-btn-link:hover {
                text-decoration: none !important;
                <?php echo $hover['hover_decls']; ?>
                <?php echo $border_hover_props['decls']; ?>
                <?php if ( $hover_bc ) : ?>border-color: <?php echo $hover_bc; ?>;<?php endif; ?>
                <?php if ( $hover_shadow !== '' ) : ?>box-shadow: <?php echo $hover_shadow; ?>;<?php endif; ?>
            }
            <?php if ( $transform_sel !== '.olo-btn-link' ) : ?>
            /* Transform effects — applied to <?php echo $transform_sel; ?> (hover-wrap) so media follows */
            .<?php echo $uid; ?> <?php echo $transform_sel; ?> {
                transition: transform 0.25s ease;
            }
            <?php endif; ?>
            <?php
            $transform_hover_css = '';
            switch ( $hover_effect ) {
                case 'lift':
                    $transform_hover_css = 'transform: translateY(-2px);';
                    break;
                case 'grow':
                    $transform_hover_css = 'transform: scale(1.05);';
                    break;
                case 'shrink':
                    $transform_hover_css = 'transform: scale(0.95);';
                    break;
                case 'glow':
                    $glow_color = $hover_bg ?: $bg;
                    $transform_hover_css = 'box-shadow: 0 0 20px ' . Olobuild_Tile_Utils::con_alfa( $glow_color, '80' ) . ';';
                    break;
            }
            if ( $transform_hover_css ) : ?>
            .<?php echo $uid; ?> <?php echo $transform_sel; ?>:hover {
                <?php echo $transform_hover_css; ?>
            }
            <?php endif; ?>
            .<?php echo $uid; ?> <?php echo $transform_sel; ?>:active {
                transform: translateY(0) scale(1);
            }
            <?php if ( $hover_effect === 'pulse' ) : ?>
            @keyframes olo-btn-pulse-<?php echo $uid; ?> {
                0%, 100% { transform: scale(1); }
                50% { transform: scale(1.04); }
            }
            .<?php echo $uid; ?> <?php echo $transform_sel; ?>:hover {
                animation: olo-btn-pulse-<?php echo $uid; ?> 1s ease-in-out infinite;
            }
            <?php endif; ?>
            <?php if ( $has_hover_media ) : ?>
            .<?php echo $uid; ?> .olo-hover-wrap {
                display: inline-block;
                <?php echo $fw_width; ?>
                position: relative;
                border-radius: <?php echo $rad_css; ?>;
                overflow: hidden;
            }
            .<?php echo $uid; ?> .olo-hover-media {
                position: absolute;
                inset: 0;
                z-index: 1;
                pointer-events: none;
            }
            .<?php echo $uid; ?> .olo-hover-media img,
            .<?php echo $uid; ?> .olo-hover-media video {
                width: 100%;
                height: 100%;
                object-fit: cover;
            }
            .<?php echo $uid; ?> .olo-btn-link {
                z-index: 2;
            }
            .<?php echo $uid; ?> .olo-btn-text {
                position: relative;
                z-index: 2;
            }
            <?php endif; ?>
        <?php if ( $icona_custom ) : ?>.<?php echo $uid; ?> .olo-custom-icon > svg { width: 100%; height: 100%; }<?php endif; ?></style>
        <?php // phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        <?php if ( $border_css || $border_effect_css ) : ?><style data-olo-unico>
        <?php if ( $border_css ) echo "{$btn_sel}{{$border_css}}"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS generated by Olobuild_Tile_Base::build_border_css() (integer-forced widths) for the internally generated uid ?>
        <?php echo $border_effect_css; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS generated by the Olobuild_Tile_Base::build_border_effect_css() shared helper ?>
        </style><?php endif; ?>
        <?php
        // Allineamento per dispositivo (il campo ha il selettore del dispositivo): prima si leggeva solo
        // quello del desktop, e due pulsanti affiancati «destra · sinistra» sul telefono, uno sotto
        // l'altro, restavano sfalsati. Le classi uk-text-* di UIkit sono !important: serve anche qui.
        $align_disp = $this->css_per_dispositivo( $s, 'alignment', '.olo-button.' . $uid, function ( $v ) {
            return in_array( $v, [ 'left', 'center', 'right' ], true ) ? 'text-align:' . $v . ' !important' : '';
        } );
        if ( $align_disp !== '' ) echo '<style data-olo-unico>' . $align_disp . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- in_array() whitelisted values for the internally generated uid
        ?>

        <?php
        // Respiro verticale del wrapper (storico 16px): configurabile per i
        // contesti compatti (header, barre) dove gonfierebbe l'altezza.
        $wrap_pad_css = Olobuild_Tile_Utils::sides_css( Olobuild_Tile_Utils::spacing_sides(
            $s['wrap_padding'] ?? null,
            [ 'y' => $s['wrap_padding_y'] ?? null ],
            [ 16, 0, 16, 0 ]
        ) );
        ?>
        <div class="olo-button <?php echo esc_attr( $align_class ); ?> <?php echo esc_attr( $uid ); ?>" style="padding: <?php echo esc_attr( $wrap_pad_css ); ?>; overflow: visible;">
            <?php
            $target_attr = $s['target'] === '_blank' ? ' target="_blank" rel="noopener noreferrer"' : ' target="_self"';
            // «Video in una finestra» (1.4.1492): YouTube, Vimeo o un mp4 si aprono sopra la pagina (olo-video-finestra.js);
            // un indirizzo che non è un video resta un collegamento nella stessa scheda.
            if ( 'video' === $s['target'] ) {
                $target_attr .= ' data-olo-video="1"';
            }

            $text_html = esc_html( $s['text'] );
            $icon_spacing_px = absint( $s['icon_spacing'] ?? 8 );

            list( $tfx_cls, $tfx_data ) = $this->tfx_attrs( $s, 'text', $s['text'] );
            $text_span_cls = 'olo-btn-text' . $tfx_cls;

            if ( $icon_html ) {
                // Con l'icona l'effetto testo va sulla sola etichetta: sullo span comune il
                // «Gradient animato» (testo trasparente, sfondo ritagliato sulle lettere)
                // rendeva trasparente anche l'icona, che spariva. Senza effetto l'HTML è quello di sempre.
                $label = $tfx_cls !== ''
                    ? '<span class="olo-btn-label' . $tfx_cls . '"' . $tfx_data . '>' . $text_html . '</span>'
                    : $text_html;
                $inner = '<span class="olo-btn-text" style="display:inline-flex;align-items:center;gap:' . $icon_spacing_px . 'px;">'
                    . ( $s['icon_position'] === 'after' ? $label . $icon_html : $icon_html . $label )
                    . '</span>';
            } else {
                $inner = '<span class="' . $text_span_cls . '"' . $tfx_data . '>' . $text_html . '</span>';
            }

            // Per video/gallery bg, inseriamo il markup DENTRO l'anchor con position:absolute.
            // Il testo del button è già in z-index:2 sopra al video.
            $btn_inner_full = $bg_creative_html . $inner;
            $btn_html = '<a href="' . esc_url( $s['url'] ) . '"' . $target_attr . ' class="olo-btn-link" role="button" style="position:relative;overflow:hidden;">' . $btn_inner_full . '</a>';

            if ( $has_hover_media ) {
                echo $this->render_hover_wrap( $btn_html, $s['hover_image'] ?? '', $s['hover_video'] ?? '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $btn_html assembled above from esc_url()/esc_attr()/esc_html()'d parts; render_hover_wrap() escapes hover media URLs internally
            } else {
                echo $btn_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- assembled above from esc_url()/esc_attr()/esc_html()'d parts, absint()'d spacing, internally escaped tfx fragments and Olobuild_CSS_Builder bg markup (escaped internally)
            }
            ?>
        </div>
        <?php
        // Text-effects scoped CSS + runtime script (idempotent)
        $tfx_s = $s;
        if ( ( $s['text_effect'] ?? '' ) === 'gradient-anim' ) {
            // Colori del gradiente non scelti: sul pulsante si parte dal colore del testo, che
            // contrasta già con lo sfondo, e si sfuma verso l'accento. Le riserve del motore
            // (primario → rosa fisso) sparivano sul pulsante primario: metà etichetta invisibile.
            if ( trim( (string) ( $s['text_effect_color'] ?? '' ) ) === '' ) {
                $tfx_s['text_effect_color'] = $fg;
            }
            if ( trim( (string) ( $s['text_effect_color_to'] ?? '' ) ) === '' ) {
                $tfx_s['text_effect_color_to'] = 'color-mix(in srgb, ' . $fg . ' 50%, var(--olo-color-accent, #f4a23b))';
            }
        }
        $tfx_css = $this->tfx_css( $tfx_s, '.' . $uid );
        if ( $tfx_css ) echo '<style data-olo-unico>' . $tfx_css . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS generated by Olobuild_Text_Effects::css() from fixed effect definitions
        $this->tfx_print_script();
        return ob_get_clean();
    }

    /**
     * Nomi che il bundle JS di UIkit (uikit-icons.min.js, 3.21.16: 159 icone) disegna ma
     * che assets/data/uikit-icons.json (131) non elenca, e che Lucide ha con lo stesso nome:
     * origine_icona() li darebbe a Lucide. Il pulsante li ha sempre stampati come uk-icon
     * e UIkit li disegnava: restano uk-icon, stesso glifo e stesso HTML di prima.
     * Gli altri nomi del solo bundle non sono in Lucide: vanno già a uk-icon.
     */
    private const ICONE_UIKIT_SOLO_JS = [ 'apple', 'arrow-up-right', 'server', 'signal', 'tv', 'x' ];

    /**
     * L'icona del pulsante, da qualunque libreria venga.
     *
     * UIkit (anche i nomi di ICONE_UIKIT_SOLO_JS), e un nome che nessuna libreria conosce
     * (render_icon_html() lo affiderebbe comunque a uk-icon), tengono lo span storico
     * attributo per attributo: con Dimensione e Colore ai valori predefiniti l'HTML è quello
     * di sempre. Lucide e le icone personalizzate («custom:») passano da render_icon_html():
     * prima uscivano come uk-icon con un nome che UIkit non conosce, cioè niente, né nel
     * canvas né sul sito.
     *
     * Dimensione in px: 20 = ratio 1 (la resa storica), come l'SVG di Lucide. Colore '' =
     * quello del testo, anche in hover (le icone disegnano in currentColor). Il riempimento
     * arriva ereditato dallo span (fill:currentColor, come .uk-icon): un SVG personalizzato
     * senza fill prende il Colore icona, uno con fill proprio (logo a colori) lo tiene.
     * Gemello: ButtonTile.vue (iconPx, iconStyle, .olo-btn-icon).
     *
     * @param array $s Settings già fusi coi default.
     * @return string '' se non c'è un'icona da mostrare.
     */
    private function icona_pulsante( $s ) {
        if ( empty( $s['icon'] ) || ! is_scalar( $s['icon'] ) ) {
            return '';
        }
        $nome = (string) $s['icon'];

        $v  = $s['icon_size'] ?? null;
        $px = ( is_int( $v ) || is_float( $v ) || is_string( $v ) ) ? intval( $v ) : 0;
        if ( $px < 1 ) {
            $px = (int) $this->defaults['icon_size'];
        }
        $px     = min( $px, 200 );
        $colore = is_scalar( $s['icon_color'] ?? '' ) ? $this->safe_color_css( $s['icon_color'] ?? '' ) : '';

        $origine = in_array( $nome, self::ICONE_UIKIT_SOLO_JS, true ) ? 'uikit' : $this->origine_icona( $nome );
        if ( $origine === 'lucide' || $origine === 'custom' ) {
            $svg = $this->render_icon_html( $nome, $px / 20 );
            if ( $svg === '' ) {
                return ''; // icona personalizzata eliminata: niente icona e niente spazio
            }
            // flex:none: nel testo del pulsante (inline-flex) l'icona si restringeva fino a sparire quando la colonna
            // era stretta (il logo di un negozio in testata: 8 px sul telefono, 0 a 1100 px).
            $stile = 'display:inline-flex;flex:none;fill:currentColor;' . ( $colore !== '' ? 'color:' . $colore . ';' : '' );
            return '<span class="olo-button-icon" aria-hidden="true" style="' . esc_attr( $stile ) . '">' . $svg . '</span>';
        }

        // Ratio con il punto come separatore in ogni locale: 20 → «1», 24 → «1.2».
        $ratio = rtrim( rtrim( number_format( $px / 20, 3, '.', '' ), '0' ), '.' );
        $stile = 'vertical-align: middle; flex: none;' . ( $colore !== '' ? ' color: ' . $colore . ';' : '' );
        return '<span uk-icon="icon: ' . esc_attr( $nome ) . '; ratio: ' . $ratio . '" style="' . esc_attr( $stile ) . '"></span>';
    }
}
