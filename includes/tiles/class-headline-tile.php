<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Olobuild_Headline_Tile extends Olobuild_Tile_Base {
    /** Lo script dei titoli che riempiono la larghezza è già nella pagina. */
    private static $script_riempi = false;


    protected $type     = 'headline';
    protected $name     = 'Titolo';
    protected $icon     = 'dashicons-heading';
    protected $category = 'essential';
    protected $defaults = [
        'heading'           => 'Titolo sezione',
        'accent_text'       => '',
        'accent_color'      => '',
        'accent_italic'     => false,
        'heading_weight'    => '',
        'subtitle'          => '',
        'tag'               => 'h2',
        'alignment'         => 'center',
        'heading_size'      => 'lg',
        'heading_color'     => '',
        'heading_italic'    => false,
        'heading_uppercase' => false,
        'decoration'        => 'line',
        'decoration_color'  => '',
        'subtitle_color'    => '',
        'subtitle_font_family' => '',
        'subtitle_font_weight' => '',
        'text_stroke'       => '0',
        'text_stroke_color' => '',
        'text_shadow'       => '',
        'gradient_text'     => false,
        'gradient_from'     => '',
        'gradient_to'       => '',
        'gradient_angle'    => '90',
        'blend_mode'        => 'normal',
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
        return [
            [ 'key' => 'heading',      'type' => 'text',     'label' => 'Heading' ],
            [ 'key' => 'subtitle',     'type' => 'textarea', 'label' => 'Subtitle' ],
            [ 'key' => 'tag',          'type' => 'select',   'label' => 'Tag' ],
            [ 'key' => 'alignment',    'type' => 'select',   'label' => 'Alignment' ],
            [ 'key' => 'heading_size', 'type' => 'select',   'label' => 'Heading Size' ],
        ];
    }

    public function render( $settings ) {
        $s = wp_parse_args( $settings, $this->defaults );

        // Size classes (UIkit)
        $size_map = [
            'sm' => 'uk-heading-small',
            'md' => 'uk-heading-medium',
            'lg' => 'uk-heading-large',
            'xl' => 'uk-heading-xlarge',
        ];
        $heading_class = $size_map[ $s['heading_size'] ] ?? 'uk-heading-large';
        // «Riempie la larghezza» (1.4.1218): il titolo cresce finché la riga più lunga occupa tutta la colonna — la firma
        // gigante dei piè di pagina, il nome a tutta pagina. La misura la calcola lo script qui sotto.
        $riempi = 'riempi' === $s['heading_size'];
        if ( $riempi ) {
            $heading_class = 'uk-heading-large olo-hl-riempi';
        }

        // Alignment
        $align_class = 'uk-text-' . esc_attr( $s['alignment'] );

        // Tag
        $allowed_tags = [ 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p' ];
        $tag = in_array( $s['tag'], $allowed_tags, true ) ? $s['tag'] : 'h2';

        // Colors
        $hd_clr  = $this->safe_color_css( $s['heading_color'] );
        $dec_clr = $this->safe_color_css( $s['decoration_color'] );
        $sub_clr = $this->safe_color_css( $s['subtitle_color'] );

        // Gradient
        $has_gradient = ! empty( $s['gradient_text'] );

        // Text effects
        $text_effects = '';
        $stroke = absint( $s['text_stroke'] ?? 0 );
        if ( $stroke > 0 ) {
            $stroke_clr = $this->safe_color_css( $s['text_stroke_color'] ) ?: 'var(--olo-color-text, #1f2937)';
            $text_effects .= '-webkit-text-stroke:' . $stroke . 'px ' . $stroke_clr . ';';
        }
        if ( ! empty( $s['text_shadow'] ) ) {
            if ( $s['text_shadow'] === 'custom' ) {
                $ts_h     = intval( $s['text_shadow_h'] ?? 0 );
                $ts_v     = intval( $s['text_shadow_v'] ?? 0 );
                $ts_blur  = intval( $s['text_shadow_blur'] ?? 0 );
                $ts_color = esc_attr( $s['text_shadow_color'] ?? 'rgba(0,0,0,0.3)' );
                $text_effects .= "text-shadow:{$ts_h}px {$ts_v}px {$ts_blur}px {$ts_color};";
            } else {
                $text_effects .= 'text-shadow:' . esc_attr( $s['text_shadow'] ) . ';';
            }
        }
        if ( ! empty( $s['blend_mode'] ) && $s['blend_mode'] !== 'normal' ) {
            $text_effects .= 'mix-blend-mode:' . esc_attr( $s['blend_mode'] ) . ';';
        }

        // Heading inline style
        $heading_style = 'margin:0;font-weight:bold;';

        // Apply global typography preset if set — slug whitelist: il valore finisce
        // interpolato nei nomi delle custom property CSS, quindi solo [A-Za-z0-9_-].
        $tp = sanitize_text_field( $s['typography_preset'] ?? '' );
        if ( $tp !== '' && ! preg_match( '/^[A-Za-z0-9_-]+$/', $tp ) ) {
            $tp = '';
        }
        if ( $tp ) {
            $heading_style .= "font-family:var(--olo-font-{$tp}-family);";
            $heading_style .= "font-weight:var(--olo-font-{$tp}-weight);";
            $heading_style .= "text-transform:var(--olo-font-{$tp}-transform);";
            $heading_style .= "line-height:var(--olo-font-{$tp}-line-height);";
            $heading_style .= "letter-spacing:var(--olo-font-{$tp}-letter-spacing);";
        }

        if ( ! empty( $s['heading_italic'] ) ) {
            $heading_style .= 'font-style:italic;';
        }
        // Peso font esplicito (additivo): vince sul bold di default e sul preset.
        $hd_fw = absint( $s['heading_weight'] ?? 0 );
        if ( $hd_fw >= 100 && $hd_fw <= 900 ) {
            $heading_style .= 'font-weight:' . $hd_fw . ';';
        }
        if ( ! empty( $s['heading_uppercase'] ) ) {
            $heading_style .= 'text-transform:uppercase;letter-spacing:0.05em;';
        }
        // Spaziatura caratteri (controllo «Titolo», in px): vuota = quella di prima, 0,05em col maiuscolo.
        // Le didascalie in maiuscoletto dei temi la vogliono larga (2-3 px), i titoli giganti stretta.
        $hd_ls = $s['heading_letter_spacing'] ?? '';
        if ( $hd_ls !== '' && $hd_ls !== null && is_numeric( $hd_ls ) ) {
            $heading_style .= 'letter-spacing:' . max( -10, min( 40, (float) $hd_ls ) ) . 'px;';
        }
        // Famiglia font: override esplicito (default 'inherit' = font titoli del tema → non settare)
        $hf_legacy = [
            'body'    => "var(--olo-font-family, -apple-system,'Segoe UI',Roboto,sans-serif)",
            'heading' => "var(--olo-font-family-heading, Georgia,'Times New Roman',serif)",
            'serif'   => "Georgia,'Times New Roman',serif",
            'sans'    => "-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif",
            'mono'    => "ui-monospace,'SF Mono',Menlo,Consolas,monospace",
        ];
        $hf = $this->resolve_font_family( $s['heading_font'] ?? 'inherit', $hf_legacy );
        if ( $hf !== '' && $hf !== 'inherit' ) {
            $heading_style .= 'font-family:' . $hf . ' !important;';
        }
        // Font size custom: override del preset uk-heading-* quando > 0
        $hd_fs = absint( $s['heading_font_size'] ?? 0 );
        // Misure per tablet e telefono (selettore del dispositivo nel controllo «Titolo»), vuote = quella
        // del computer. Con una di esse in linea va una variabile, che le regole per dispositivo cambiano
        // sul contenitore: un font-size in linea con !important non lo batterebbe nessuna media query.
        // Una scritta gigante (240 px nei piè di pagina dei temi) sul telefono usciva dallo schermo.
        $hd_fs_t  = absint( $s['heading_font_size_tablet'] ?? 0 );
        $hd_fs_m  = absint( $s['heading_font_size_mobile'] ?? 0 );
        $hd_resp  = $hd_fs_t || $hd_fs_m;
        if ( $hd_fs > 0 ) {
            // !important per battere uk-heading-* che ha font-size molto specifica
            $heading_style .= 'font-size:' . ( $hd_resp ? 'var(--olo-hl-fs,' . $hd_fs . 'px)' : $hd_fs . 'px' ) . ' !important;line-height:1.2;';
        }
        if ( $riempi ) {
            $heading_style .= 'white-space:nowrap;line-height:.92;';
        }
        // Gradient wins over heading_color
        if ( ! $has_gradient && $hd_clr ) {
            $heading_style .= 'color:' . $hd_clr . ';';
        }
        $heading_style .= $text_effects;

        // Unique ID for scoped styles
        $uid = 'olo-hl-' . wp_rand( 10000, 99999 );

        // Regole per dispositivo della misura del titolo (vedi sopra). Senza misura del computer (preset
        // uk-heading-*) la regola dà anche la proprietà, non solo la variabile; il telefono viene dopo e vince.
        $fs_css = '';
        foreach ( [ 960 => $hd_fs_t, 640 => $hd_fs_m ] as $bp => $px ) {
            if ( ! $px ) {
                continue;
            }
            $fs_css .= '@media (max-width:' . $bp . 'px){.' . $uid . '{--olo-hl-fs:' . $px . 'px}'
                . ( $hd_fs > 0 ? '' : '.' . $uid . ' [data-olo-wave]{font-size:var(--olo-hl-fs) !important;line-height:1.2}' ) . '}';
        }

        // Heading text — support multiline via \n or <br>
        $raw = $s['heading'];
        // Convert <br> / <br/> / <br /> to \n before stripping
        $raw = preg_replace( '/<br\s*\/?>/i', "\n", $raw );
        $raw = trim( wp_strip_all_tags( $raw ) );
        $has_nl = str_contains( $raw, "\n" );
        // Testo accento: la PRIMA occorrenza di accent_text nel titolo viene avvolta in uno
        // <span> colorato (es. heading 'clod.eu' + accent_text '.' → clod<span>.</span>eu).
        // Split sulla prima occorrenza, esc_html delle singole parti — MAI kses sull'insieme.
        $acc_txt = trim( (string) ( $s['accent_text'] ?? '' ) );
        $acc_pos = $acc_txt !== '' ? strpos( $raw, $acc_txt ) : false;
        if ( $acc_pos !== false ) {
            $acc_clr = $this->safe_color_css( $s['accent_color'] ?? '' ) ?: 'var(--olo-color-primary, #e1474f)';
            $before  = substr( $raw, 0, $acc_pos );
            $after   = substr( $raw, $acc_pos + strlen( $acc_txt ) );
            $before  = $has_nl ? nl2br( esc_html( $before ) ) : esc_html( $before );
            $after   = $has_nl ? nl2br( esc_html( $after ) ) : esc_html( $after );
            $acc_style = 'color:' . $acc_clr . ';';
            if ( ! empty( $s['accent_italic'] ) ) {
                $acc_style .= 'font-style:italic;';
            }
            $heading_text = $before . '<span style="' . $acc_style . '">' . esc_html( $acc_txt ) . '</span>' . $after;
        } else {
            $heading_text = $has_nl
                ? nl2br( esc_html( $raw ) )
                : esc_html( $raw );
        }
        $heading_extra = $has_gradient ? ' olo-hl-grad' : '';

        // Icona o immagine accanto al titolo (1.4.1524): prima del testo, dopo, o sopra. L'immagine vince sull'icona.
        $hl_img = $s['immagine'] ?? '';
        if ( is_array( $hl_img ) ) {
            $hl_img = $hl_img['url'] ?? '';
        }
        $hl_img   = is_string( $hl_img ) ? trim( $hl_img ) : '';
        $hl_icona = trim( (string) ( $s['icona'] ?? '' ) );
        $hl_pos   = $s['icona_posizione'] ?? 'prima';
        $hl_pos   = in_array( $hl_pos, [ 'prima', 'dopo', 'sopra' ], true ) ? $hl_pos : 'prima';
        $hl_media = '';
        if ( '' !== $hl_img ) {
            $hl_media = '<img class="olo-hl-media" src="' . esc_url( $hl_img ) . '" alt="" loading="lazy" decoding="async">';
        } elseif ( '' !== $hl_icona ) {
            $hl_media = '<span class="olo-hl-media" aria-hidden="true">' . $this->render_icon_html( $hl_icona, 1 ) . '</span>';
        }
        if ( '' !== $hl_media ) {
            $heading_text = 'dopo' === $hl_pos ? $heading_text . $hl_media : $hl_media . $heading_text;
        }

        // Decoration color fallback (token-first sul primario brand)
        $dec_css = $dec_clr ?: 'var(--olo-color-primary, #e1474f)';

        // Subtitle — strip <p> tags (legacy editor), keep inline formatting
        $subtitle_text = '';
        if ( ! empty( $s['subtitle'] ) ) {
            $subtitle_text = esc_html( wp_strip_all_tags( $s['subtitle'] ) );
        }

        // Text effects
        list( $h_tfx_cls, $h_tfx_data ) = $this->tfx_attrs( $s, 'heading', $raw );
        list( $s_tfx_cls, $s_tfx_data ) = $this->tfx_attrs( $s, 'subtitle', $subtitle_text );

        ob_start();

        $is_line     = $s['decoration'] === 'line';
        $needs_style = $has_gradient || $dec_clr || $is_line || '' !== $fs_css;
        if ( $needs_style ) :
        ?>
        <?php // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- inline CSS below is built exclusively from values sanitized above: safe_color_css() whitelist for gradient/decoration colors, absint() for the angle and the per-device sizes, and the internally generated $uid. ?>
        <style>
        <?php echo $fs_css; ?>
        <?php if ( $has_gradient ) :
            $gf = $this->safe_color_css( $s['gradient_from'] ) ?: 'var(--olo-color-primary, #e1474f)';
            $gt = $this->safe_color_css( $s['gradient_to'] ) ?: 'var(--olo-color-accent, #f4a23b)';
            $ga = absint( $s['gradient_angle'] ?? 90 );
        ?>
        .<?php echo $uid; ?> .olo-hl-grad { background: linear-gradient(<?php echo $ga; ?>deg, <?php echo $gf; ?>, <?php echo $gt; ?>); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; }
        <?php endif; ?>
        <?php if ( $is_line ) : // Le linee di UIkit stanno ai lati dello span e .uk-heading-line le ritaglia (overflow:hidden): quando il titolo va a capo lo span prende tutta la larghezza e le linee finivano fuori, sparite. Lo span si ferma prima e lascia a ogni lato almeno max(24px, 4%) di linea, ma mai sotto la parola più lunga: più stretto, sul telefono una parola lunga ne usciva e veniva tagliata (meglio rinunciare alle linee). ?>
        .<?php echo $uid; ?> .uk-heading-line > span { max-width: calc(100% - 2 * (max(24px, 4%) + 5px + .3em)); min-width: min-content; }
        <?php endif; ?>
        <?php if ( $dec_clr ) : ?>
        .<?php echo $uid; ?> .uk-heading-line > span::before, .<?php echo $uid; ?> .uk-heading-line > span::after { border-color: <?php echo $dec_clr; ?>; }
        .<?php echo $uid; ?> .uk-heading-divider { border-color: <?php echo $dec_clr; ?>; }
        <?php endif; ?>
        </style>
        <?php // phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        <?php endif; ?>
        <?php if ( '' !== $hl_media ) :
            $hl_dim = max( 0.5, min( 6, (float) ( $s['icona_dimensione'] ?? 1 ) ) );
            $hl_gap = max( 0, min( 3, (float) ( $s['icona_spazio'] ?? 0.35 ) ) );
            $hl_col = $this->safe_color_css( (string) ( $s['icona_colore'] ?? '' ) );
            $hl_css = '.' . $uid . ' .olo-hl-media{display:inline-block;vertical-align:middle;line-height:0;'
                . ( 'sopra' === $hl_pos ? 'display:block;margin:0 auto ' . $hl_gap . 'em;width:max-content;' : ( 'dopo' === $hl_pos ? 'margin-left:' . $hl_gap . 'em;' : 'margin-right:' . $hl_gap . 'em;' ) )
                . ( $hl_col ? 'color:' . $hl_col . ';' : '' ) . '}'
                . '.' . $uid . ' img.olo-hl-media{height:' . $hl_dim . 'em;width:auto;max-width:100%}'
                . '.' . $uid . ' span.olo-hl-media svg{width:' . $hl_dim . 'em;height:' . $hl_dim . 'em}';
            if ( 'sopra' === $hl_pos && 'left' === ( $s['alignment'] ?? '' ) ) {
                $hl_css .= '.' . $uid . ' .olo-hl-media{margin-left:0}';
            } elseif ( 'sopra' === $hl_pos && 'right' === ( $s['alignment'] ?? '' ) ) {
                $hl_css .= '.' . $uid . ' .olo-hl-media{margin-right:0}';
            }
            echo '<style>' . $hl_css . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS da numeri limitati, posizione da elenco fisso e colore safe_color_css()
        endif; ?>
        <div class="olo-headline <?php echo esc_attr( $uid ); ?> <?php echo $align_class; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- literal prefix + esc_attr()'d alignment, assembled above ?>" style="display:block;width:100%;">
            <?php if ( $s['decoration'] === 'line' ) : ?>
                <?php
                // Con le linee ai lati, gli effetti che rendono il testo inline-block (sottolineatura, evidenziatore,
                // sfumatura animata) vanno sullo span del testo: sul titolo lo stringevano alla sua larghezza, e la
                // larghezza massima dello span (in % del titolo) ricalcolata su quella lo mandava a capo senza motivo
                // (21 nov 2026, «Modern Clean» + «Sottolineatura che cresce»). Il glitch usa ::before/::after come le
                // linee: resta sul titolo, che però torna a tutta larghezza (regola qui sotto).
                $fx_sullo_span = in_array( (string) ( $s['text_effect'] ?? '' ), [ 'underline-grow', 'highlight-grow', 'gradient-anim' ], true ) && '' !== trim( (string) $h_tfx_cls );
                $h_cls_titolo  = $fx_sullo_span ? '' : $h_tfx_cls;
                $h_data_titolo = $fx_sullo_span ? '' : $h_tfx_data;
                ?>
                <?php if ( '' !== trim( (string) $h_tfx_cls ) && ! $fx_sullo_span ) : ?><style>.<?php echo esc_attr( $uid ); ?> .uk-heading-line.olo-tfx{display:block;}</style><?php endif; ?>
                <<?php echo tag_escape( $tag ); ?> class="<?php echo esc_attr( $heading_class ); ?> uk-heading-line<?php echo $heading_extra; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed literal class ternary; tfx_attrs() fragments escaped internally; $heading_style built above from sanitized values (safe_color_css/absint/esc_attr/whitelisted font stack) ?><?php echo $h_cls_titolo; ?>" style="<?php echo $heading_style; ?>"<?php echo $h_data_titolo; ?> data-olo-wave>
                    <span<?php if ( $fx_sullo_span ) : ?> class="<?php echo esc_attr( trim( (string) $h_tfx_cls ) ); ?>"<?php echo $h_tfx_data; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- tfx_attrs() fragments escaped internally ?><?php endif; ?>><?php echo $heading_text; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- parts esc_html()'d above (nl2br only adds <br /> tags; accent span color via safe_color_css() whitelist) ?></span>
                </<?php echo tag_escape( $tag ); ?>>

            <?php elseif ( $s['decoration'] === 'divider' ) : ?>
                <<?php echo tag_escape( $tag ); ?> class="<?php echo esc_attr( $heading_class ); ?> uk-heading-divider<?php echo $heading_extra; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed literal class ternary; tfx_attrs() fragments escaped internally; $heading_style built above from sanitized values (safe_color_css/absint/esc_attr/whitelisted font stack) ?><?php echo $h_tfx_cls; ?>" style="<?php echo $heading_style; ?>"<?php echo $h_tfx_data; ?> data-olo-wave>
                    <?php echo $heading_text; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- parts esc_html()'d above (nl2br only adds <br /> tags; accent span color via safe_color_css() whitelist) ?>
                </<?php echo tag_escape( $tag ); ?>>

            <?php else : ?>
                <?php
                $deco_count   = max( 1, min( 9, absint( $s['decoration_count'] ?? 3 ) ) );
                $deco_spacing = max( 0, min( 20, absint( $s['decoration_spacing'] ?? 6 ) ) );
                $jc_map       = [ 'left' => 'flex-start', 'center' => 'center', 'right' => 'flex-end' ];
                $jc           = $jc_map[ $s['alignment'] ] ?? 'center';
                ?>
                <?php if ( $s['decoration'] === 'dot' ) : ?>
                    <div style="display:flex;justify-content:<?php echo $jc; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed flexbox keyword from literal map; spacing absint()-clamped ?>;gap:<?php echo (int) $deco_spacing; ?>px;margin-bottom:12px;">
                    <?php for ( $di = 0; $di < $deco_count; $di++ ) : ?>
                        <span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:<?php echo $dec_css; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- safe_color_css() whitelisted color or fixed var() fallback ?>;"></span>
                    <?php endfor; ?>
                    </div>
                <?php elseif ( $s['decoration'] === 'star' ) : ?>
                    <div style="display:flex;justify-content:<?php echo $jc; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed flexbox keyword from literal map; spacing absint()-clamped; color via safe_color_css() ?>;gap:<?php echo (int) $deco_spacing; ?>px;font-size:1.5em;margin-bottom:8px;<?php if ( $dec_clr ) echo 'color:' . $dec_clr . ';'; ?>">
                    <?php for ( $di = 0; $di < $deco_count; $di++ ) : ?>
                        <span><?php echo esc_html( olobuild_t( '&#x2605;' ) ); ?></span>
                    <?php endfor; ?>
                    </div>
                <?php endif; ?>
                <<?php echo tag_escape( $tag ); ?> class="<?php echo esc_attr( $heading_class ); ?><?php echo $heading_extra; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed literal class ternary; tfx_attrs() fragments escaped internally; $heading_style built above from sanitized values (safe_color_css/absint/esc_attr/whitelisted font stack) ?><?php echo $h_tfx_cls; ?>" style="<?php echo $heading_style; ?>"<?php echo $h_tfx_data; ?> data-olo-wave>
                    <?php echo $heading_text; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- parts esc_html()'d above (nl2br only adds <br /> tags; accent span color via safe_color_css() whitelist) ?>
                </<?php echo tag_escape( $tag ); ?>>
            <?php endif; ?>

            <?php if ( ! empty( $subtitle_text ) ) : ?>
                <?php
                $sub_fs = absint( $s['subtitle_font_size'] ?? 0 );
                // Minimo garantito: famiglia e peso anche per il sottotitolo, scritti
                // sul <p> stesso (il testo sta lì dentro, non in un figlio).
                $sub_ff = $this->resolve_font_family( (string) ( $s['subtitle_font_family'] ?? '' ) );
                $sub_fw = $this->font_weight_css( $s['subtitle_font_weight'] ?? '' );
                $sub_typo = ( $sub_ff && $sub_ff !== 'inherit' ? 'font-family:' . $sub_ff . ';' : '' ) . ( $sub_fw !== '' ? 'font-weight:' . $sub_fw . ';' : '' );
                ?>
                <p class="olo-hl-subtitle<?php echo $s_tfx_cls; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- tfx_attrs() fragments escaped internally; font-size absint()-built; color via safe_color_css(); family via resolve_font_family() whitelist, weight via font_weight_css(), both esc_attr()'d; subtitle esc_html()'d above ?>" style="margin:12px 0 0;font-size:<?php echo $sub_fs > 0 ? $sub_fs . 'px' : '1em'; ?>;line-height:1.5;<?php if ( $sub_clr ) echo 'color:' . $sub_clr . ';'; ?><?php echo esc_attr( $sub_typo ); ?>"<?php echo $s_tfx_data; ?>><?php echo $subtitle_text; ?></p>
            <?php endif; ?>
        </div>
        <?php
        // Text-effects scoped CSS + runtime script
        $tfx_css = $this->tfx_css( $s, '.' . $uid );
        if ( $tfx_css ) echo '<style>' . $tfx_css . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS generated by Olobuild_Text_Effects::css() from whitelisted effects, sanitized colors and integer timings
        $this->tfx_print_script();
                // Border system
        $border_css        = $this->build_border_css( $s['border'] ?? [] );
        $border_hover_css  = $this->build_border_hover_css( ".{$uid}", $s['border'] ?? [], $s['border_hover'] ?? [], intval( $s['border_hover_duration'] ?? 300 ) );
        $border_effect_css = $this->build_border_effect_css( ".{$uid}", $s['border'] ?? [], $s );
        if ( $border_css || $border_hover_css || $border_effect_css ) {
            echo '<style>';
            if ( $border_css ) echo ".{$uid}{{$border_css}}"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS generated by Olobuild_Tile_Base::build_border_css() from sanitized settings; $uid is internally generated
            echo $border_hover_css . $border_effect_css . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS generated by Olobuild_Tile_Base::build_border_hover_css()/build_border_effect_css() from sanitized settings
        }
        // Una volta per pagina: la misura dei titoli che riempiono la larghezza (niente «&&»: WordPress lo cambierebbe).
        if ( $riempi && ! self::$script_riempi ) {
            self::$script_riempi = true;
            echo '<script>(function(){function va(){document.querySelectorAll(".olo-hl-riempi").forEach(function(h){var box=h.parentElement;if(!box){return;}'
                . 'h.style.setProperty("font-size","100px","important");var r=document.createRange();r.selectNodeContents(h);var w=r.getBoundingClientRect().width;'
                . 'var cw=box.clientWidth;if(w>0){h.style.setProperty("font-size",(100*cw/w*0.99).toFixed(2)+"px","important");}});}'
                . 'if(document.fonts){document.fonts.ready.then(va);}va();window.addEventListener("resize",va);window.addEventListener("load",va);})();</script>';
        }
        return ob_get_clean();
    }
}
