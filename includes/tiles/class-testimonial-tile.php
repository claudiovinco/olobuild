<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Olobuild_Testimonial_Tile extends Olobuild_Tile_Base {

    protected $type     = 'testimonial';
    protected $name     = 'Testimonianza';
    protected $icon     = 'dashicons-format-quote';
    protected $category = 'marketing';
    protected $defaults = [
        'preset' => 'custom',
        'quote'           => 'Un prodotto fantastico!',
        'logo'            => '',
        'author_name'     => 'Mario Rossi',
        'author_role'     => 'CEO',
        'avatar'          => '',
        'rating'          => '5',
        'bg_color'        => '',
        'text_color'      => '',
        'star_color'        => '',
        'author_color'      => '',
        'quote_accent_color' => '',
        'quote_font'        => 'inherit',
        'quote_size'        => 0,
        // Interlinea della citazione: 0 = quella di sempre (1.6 nelle schede, 1.28 nell'Editoriale).
        'quote_line_height' => 0,
        // Allineamento dell'Editoriale e padding della scheda (vuoto = 1.5rem).
        'quote_align'       => 'center',
        'card_padding'      => '',
        // Corsivo della citazione (Singola, Carosello, Griglia): acceso come quando era fisso.
        'quote_italic'      => true,
        'author_uppercase'  => false,
        'layout'          => 'single',
        'autoplay'        => false,
        'autoplay_interval' => 5,
        'slides_to_show'  => 1,
        'show_dots'       => true,
        'show_arrows'     => true,
        'grid_columns'    => 2,
        'items'           => [],
        'show_line'       => true,
        'line_color'      => '',
        'author_position' => 'bottom-left',
        'avatar_size'     => '48',
        'avatar_shape'    => 'circle',
        'avatar_object_position' => 'center center',
        'avatar_radius'      => '6',
        'avatar_shadow'      => 'none',
        'avatar_border_width' => '0',
        'avatar_border_color' => '',
        'avatar_filter'      => 'none',
        'border_radius'      => '12',
        'card_shadow'        => 'none',
        'border_width'            => '0',
        'border_color'            => '',
        'border'                  => [],
        'border_hover'            => [],
        'border_hover_duration'   => 300,
        'card_border'                 => [],
        'card_border_hover'           => [],
        'card_border_hover_duration'  => 300,
        'border_effect'           => 'none',
        'border_effect_intensity' => 'medium',
        'border_effect_color2'    => '',
        'border_effect_angle'     => 135,
        'border_effect_speed'     => 4,
    ];

    public function get_controls() {
        return [];
    }

    public function render( $settings ) {
        $s      = wp_parse_args( $settings, $this->defaults );
        $uid    = 'olo-test-' . wp_rand( 10000, 99999 );
        $layout = in_array( $s['layout'], [ 'single', 'editorial', 'carousel', 'grid' ], true ) ? $s['layout'] : 'single';

        // Preparazione stili comuni
        $bg          = $this->safe_color_css( $s['bg_color'] ) ?: 'var(--olo-color-surface-alt, #F3F4F6)';
        $fg          = $this->safe_color_css( $s['text_color'] ) ?: 'var(--olo-color-text, #374151)';
        $line_col    = $this->safe_color_css( $s['line_color'] ) ?: 'var(--olo-color-primary, #e1474f)';
        $show_line   = filter_var( $s['show_line'], FILTER_VALIDATE_BOOLEAN );
        $valid_pos   = [ 'bottom-left', 'bottom-center', 'bottom-right', 'left', 'right' ];
        $position    = in_array( $s['author_position'], $valid_pos ) ? $s['author_position'] : 'bottom-left';
        $is_bottom   = str_starts_with( $position, 'bottom' );
        $av_size     = intval( $s['avatar_size'] ) ?: 48;
        $is_square   = $s['avatar_shape'] === 'square';
        $av_radius   = $is_square ? ( Olobuild_Tile_Utils::radius_int( $s['avatar_radius'] ) . 'px' ) : '50%';
        $tile_radius = Olobuild_Tile_Utils::border_radius( $s['border_radius'] ?? 0 );
        $tile_radius_hover_css = Olobuild_Tile_Utils::radius_force_css( $s['border_radius_hover'] ?? null );

        $star_color = $this->safe_color_css( $s['star_color'] ?? '' ) ?: 'var(--olo-color-warning, #FBBF24)';
        $star_svg = '<svg width="18" height="18" viewBox="0 0 20 20" fill="' . esc_attr( $star_color ) . '" style="vertical-align:-2px;display:inline-block"><polygon points="10,1.5 12.5,7 18.5,7.6 14,11.5 15.3,17.5 10,14.5 4.7,17.5 6,11.5 1.5,7.6 7.5,7"/></svg>';

        $bottom_jc = 'flex-start';
        if ( $position === 'bottom-center' ) $bottom_jc = 'center';
        if ( $position === 'bottom-right' )  $bottom_jc = 'flex-end';

        ob_start();

        // CSS comune
        $this->render_common_styles( $uid, $bg, $fg, $line_col, $show_line, $is_bottom, $position, $av_size, $av_radius, $tile_radius, $tile_radius_hover_css, $bottom_jc, $s );

        if ( $layout === 'editorial' ) {
            $this->render_editorial( $uid, $s, $star_color );
        } elseif ( $layout === 'single' ) {
            $this->render_single( $uid, $s, $star_svg, $is_bottom, $position );
        } elseif ( $layout === 'carousel' ) {
            $this->render_carousel( $uid, $s, $star_svg, $is_bottom );
        } elseif ( $layout === 'grid' ) {
            $this->render_grid( $uid, $s, $star_svg, $is_bottom );
        }

        $tfx_css = $this->tfx_css( $s, '.' . $uid );
        if ( $tfx_css ) echo '<style>' . $tfx_css . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS generated by Olobuild_Text_Effects::css() from fixed effect definitions
        $this->tfx_print_script();

        // Border system
        $border_css        = $this->build_border_css( $s['border'] ?? [] );
        $border_hover_css  = $this->build_border_hover_css( ".{$uid}", $s['border'] ?? [], $s['border_hover'] ?? [], intval( $s['border_hover_duration'] ?? 300 ) );
        $border_effect_css = $this->build_border_effect_css( ".{$uid}", $s['border'] ?? [], $s );
        // V3.21: hover transitions for the card border (the base CSS is emitted inline above).
        $card_border_hover_css = $this->build_border_hover_css( ".{$uid} .olo-test-card", $s['card_border'] ?? [], $s['card_border_hover'] ?? [], intval( $s['card_border_hover_duration'] ?? 300 ) );
        if ( $border_css || $border_hover_css || $border_effect_css || $card_border_hover_css ) {
            echo '<style>';
            if ( $border_css ) echo ".{$uid}{{$border_css}}"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS generated by Olobuild_Tile_Base::build_border_css() from sanitized border settings; $uid is internally generated
            echo $border_hover_css . $border_effect_css . $card_border_hover_css . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS generated by Olobuild_Tile_Base border helpers from sanitized border settings
        }

        return ob_get_clean();
    }

    private function render_common_styles( $uid, $bg, $fg, $line_col, $show_line, $is_bottom, $position, $av_size, $av_radius, $tile_radius, $tile_radius_hover_css, $bottom_jc, $s ) {
        // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- inline CSS below is built exclusively from values sanitized in render() (safe_color_css() whitelist for colors, intval() ints, resolve_font_family() whitelist for the quote font, Olobuild_Tile_Utils border_radius/radius_force_css/shadow/focal_pos helpers, fixed literal maps/ternaries) and the internally generated $uid.
        ?>
        <style>
            .<?php echo $uid; ?> .olo-test-card {
                background: <?php echo $bg; ?>;
                color: <?php echo $fg; ?>;
                border-radius: <?php echo $tile_radius; ?>;
                padding: <?php echo $this->padding_scheda( $s ); ?>;
                <?php
                // Ombra della scheda (Stile › Forma): «Netta, a timbro» è l'ombra piena spostata del Timbro netto.
                $c_sh = (string) ( $s['card_shadow'] ?? 'none' );
                if ( 'netta' === $c_sh ) {
                    echo 'box-shadow:6px 6px 0 ' . $fg . ';';
                } elseif ( in_array( $c_sh, [ 'sm', 'md', 'lg' ], true ) ) {
                    echo 'box-shadow:' . Olobuild_Tile_Utils::shadow( $c_sh ) . ';';
                }
                ?>
                <?php
                // V3.21: nuovo card_border (4 lati hoverable) ha priorità sul legacy border_width/color.
                $_card_border_css = $this->build_border_css( $s['card_border'] ?? [] );
                if ( $_card_border_css ) {
                    echo $_card_border_css;
                } else {
                    $bw = intval( $s['border_width'] );
                    if ( $bw > 0 ) {
                        $bc = $this->safe_color_css( $s['border_color'] ) ?: 'var(--olo-color-text, #374151)';
                        echo "border:{$bw}px solid {$bc};";
                    }
                }
                ?>
            }
            <?php if ( $tile_radius_hover_css !== '' ) : ?>.<?php echo $uid; ?> .olo-test-card{transition:border-radius 400ms cubic-bezier(.4,0,.2,1)}.<?php echo $uid; ?> .olo-test-card:hover{border-radius:<?php echo $tile_radius_hover_css; ?> !important}<?php endif; ?>
            .<?php echo $uid; ?> .olo-test-logo {
                height: 40px;
                width: auto;
                max-width: 160px;
                object-fit: contain;
                display: block;
                margin-bottom: 1rem;
            }
            .<?php echo $uid; ?> .olo-test-stars {
                margin-bottom: .75rem;
                display: flex;
                gap: 2px;
            }
            <?php
            // Misura, font e maiuscolo della citazione (controllo «Citazione» in Tipografia): li
            // leggeva solo l'Editoriale, qui restavano 1.1em, il font del testo e il minuscolo.
            // 0 / 'inherit' = la resa di sempre.
            $q_size   = intval( $s['quote_size'] ?? 0 );
            $q_family = $this->resolve_font_family( $s['quote_font'] ?? '', $this->font_storici_citazione() );
            // Corsivo (stesso controllo «Citazione»): era fisso, e con un font di cui il tema non carica
            // il corsivo il browser disegnava un obliquo finto (Giroscopio, Outfit). Vuoto = acceso, com'era;
            // spento = dritto, scritto esplicito perché UIkit dà il corsivo a ogni blockquote.
            $q_it_v   = $s['quote_italic'] ?? true;
            $q_italic = ( '' === $q_it_v || null === $q_it_v ) ? true : filter_var( $q_it_v, FILTER_VALIDATE_BOOLEAN );
            // Le parole in evidenza (il corsivo messo col pulsante I nella citazione): prima le leggeva solo
            // l'Editoriale, e solo se si scriveva <em> a mano; nelle schede il tag spariva. Vuoto = il primario.
            $q_accent = $this->safe_color_css( $s['quote_accent_color'] ?? '' ) ?: 'var(--olo-color-primary, #e1474f)';
            ?>
            .<?php echo $uid; ?> blockquote {
                font-size: <?php echo $q_size > 0 ? $q_size . 'px' : '1.1em'; ?>;
                <?php if ( $q_family !== '' && $q_family !== 'inherit' ) : ?>font-family: <?php echo $q_family; ?>;<?php endif; ?>
                <?php if ( ! empty( $s['quote_uppercase'] ) ) : ?>text-transform: uppercase;<?php endif; ?>
                font-style: <?php echo $q_italic ? 'italic' : 'normal'; ?>;
                margin: 0;
                line-height: <?php echo $this->interlinea( $s, 1.6 ); ?>;
                color: <?php echo $fg; ?>;
                <?php if ( $show_line ) : ?>
                border-left: 3px solid <?php echo $line_col; ?>;
                padding-left: 1rem;
                <?php else : ?>
                border-left: none;
                padding-left: 0;
                <?php endif; ?>
            }
            <?php echo $this->css_per_dispositivo( $s, 'quote_size', '.' . $uid . ' blockquote,.' . $uid . ' .olo-test-ed__q', array( $this, 'decl_misura' ) ); ?>
            .<?php echo $uid; ?> blockquote em { font-style: italic; color: <?php echo $q_accent; ?>; }
            .<?php echo $uid; ?> blockquote strong { font-weight: 700; }
            <?php
            // Il disegno che uno stile ha e che non è un valore: i foglietti storti col nastro adesivo, la
            // sfocatura dietro il vetro, il bagliore delle parole al neon.
            $preset = sanitize_key( $s['preset'] ?? '' );
            if ( 'sticky-note' === $preset ) : ?>
            .<?php echo $uid; ?> .olo-test-card { position: relative; transform: rotate(-1.4deg); transition: transform .35s cubic-bezier(.2,.7,.3,1); }
            .<?php echo $uid; ?> .olo-test-grid > *:nth-child(3n+2) .olo-test-card, .<?php echo $uid; ?> .olo-test-grid > .olo-test-card:nth-child(3n+2) { transform: rotate(1.1deg); }
            .<?php echo $uid; ?> .olo-test-grid > *:nth-child(3n) .olo-test-card, .<?php echo $uid; ?> .olo-test-grid > .olo-test-card:nth-child(3n) { transform: rotate(-.6deg); }
            .<?php echo $uid; ?> .olo-test-card:hover { transform: rotate(0deg) translateY(-3px); }
            .<?php echo $uid; ?> .olo-test-card::before { content: ""; position: absolute; top: -11px; left: 50%; width: 84px; height: 24px; transform: translateX(-50%) rotate(-3deg); background: color-mix(in srgb, var(--olo-color-light, #fff) 62%, transparent); box-shadow: 0 1px 2px rgba(16,24,40,.10); }
            @media (prefers-reduced-motion: reduce) { .<?php echo $uid; ?> .olo-test-card { transition: none; } }
            <?php elseif ( 'glass-frosted' === $preset ) : ?>
            .<?php echo $uid; ?> .olo-test-card { -webkit-backdrop-filter: blur(14px) saturate(140%); backdrop-filter: blur(14px) saturate(140%); }
            <?php elseif ( 'neon-quote' === $preset ) : ?>
            .<?php echo $uid; ?> .olo-test-card { box-shadow: 0 0 0 1px color-mix(in srgb, var(--olo-color-accent) 30%, transparent), 0 0 26px color-mix(in srgb, var(--olo-color-accent) 28%, transparent); }
            .<?php echo $uid; ?> blockquote em { text-shadow: 0 0 14px color-mix(in srgb, currentColor 60%, transparent); }
            <?php endif; ?>
            .<?php echo $uid; ?> .olo-test-author img {
                width: <?php echo $av_size; ?>px;
                height: <?php echo $av_size; ?>px;
                border-radius: <?php echo $av_radius; ?>;
                object-fit: cover;
                <?php // Il ritaglio quadrato c'era già, mancava il punto su cui cade. ?>
                object-position: <?php echo Olobuild_Tile_Utils::focal_pos( $s, 'avatar', 'center center' ); ?>;
                <?php
                $av_shadow = Olobuild_Tile_Utils::shadow( $s['avatar_shadow'] ?? 'none', 'photo' );
                if ( $av_shadow !== 'none' ) :
                ?>
                box-shadow: <?php echo $av_shadow; ?>;
                <?php endif; ?>
                <?php
                $abw = intval( $s['avatar_border_width'] );
                if ( $abw > 0 ) :
                    $abc = $this->safe_color_css( $s['avatar_border_color'] ) ?: 'var(--olo-color-on-primary, #FFFFFF)';
                ?>
                <?php echo esc_attr( Olobuild_Tile_Utils::border_css( $s['avatar_border'] ?? null, [ 'width' => $abw, 'color' => $abc ] ) ); ?>
                <?php endif; ?>
                <?php
                $filter_map = [ 'grayscale' => 'grayscale(100%)', 'sepia' => 'sepia(80%)', 'brightness' => 'brightness(1.15)', 'contrast' => 'contrast(1.3)' ];
                if ( isset( $filter_map[ $s['avatar_filter'] ] ) ) :
                ?>
                filter: <?php echo $filter_map[ $s['avatar_filter'] ]; ?>;
                <?php endif; ?>
            }
            <?php // Raggio avatar in hover: vale per l'avatar quadrato, come il raggio base (il tondo resta tondo). ?>
            <?php if ( ( $s['avatar_shape'] ?? '' ) === 'square' ) echo Olobuild_Tile_Utils::radius_hover_rules( ".{$uid} .olo-test-author img", $s, 'avatar_radius_hover' ); ?>
            <?php
            // Colore e maiuscolo dell'autore (controllo «Autore»): come per la citazione, valevano
            // solo nell'Editoriale. Nome e ruolo insieme, come lì; il ruolo resta attenuato.
            $auth_fg    = $this->safe_color_css( $s['author_color'] ?? '' ) ?: $fg;
            $auth_upper = ! empty( $s['author_uppercase'] );
            ?>
            .<?php echo $uid; ?> .olo-test-author-name {
                font-weight: 600;
                color: <?php echo $auth_fg; ?>;
                <?php if ( $auth_upper ) : ?>text-transform: uppercase;<?php endif; ?>
            }
            .<?php echo $uid; ?> .olo-test-author-role {
                font-size: 0.875em;
                opacity: 0.7;
                color: <?php echo $auth_fg; ?>;
                <?php if ( $auth_upper ) : ?>text-transform: uppercase;<?php endif; ?>
            }
            <?php if ( ! $is_bottom ) : ?>
            .<?php echo $uid; ?> .olo-test-layout {
                display: flex;
                gap: 20px;
                align-items: flex-start;
                <?php if ( $position === 'right' ) : ?>flex-direction: row-reverse;<?php endif; ?>
            }
            .<?php echo $uid; ?> .olo-test-author {
                flex-shrink: 0;
                display: flex;
                flex-direction: column;
                align-items: center;
                text-align: center;
                gap: 8px;
            }
            .<?php echo $uid; ?> .olo-test-quote {
                flex: 1;
                min-width: 0;
            }
            <?php else : ?>
            <?php // Lo stacco dalla citazione è padding e non margine: nella Griglia l'autore scende in fondo
                  // alla scheda con margin-top:auto (render_grid) e i 20 px restano come minimo. Altrove il
                  // margine non c'è più e lo stacco è lo stesso di prima. ?>
            .<?php echo $uid; ?> .olo-test-author-wrap {
                display: flex;
                justify-content: <?php echo $bottom_jc; ?>;
                padding-top: 20px;
            }
            .<?php echo $uid; ?> .olo-test-author {
                display: flex;
                align-items: center;
                gap: 12px;
            }
            <?php endif; ?>
        </style>
        <?php
        // phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
    }

    /** Il padding della scheda: quello scelto, se no 1.5rem com'era. */
    private function padding_scheda( $s ) {
        $p = $s['card_padding'] ?? '';
        if ( '' === $p || null === $p || array() === $p ) {
            return '1.5rem';
        }
        return Olobuild_Tile_Utils::sides_css( Olobuild_Tile_Utils::spacing_sides( $p ) );
    }

    /** L'interlinea della citazione: quella scelta, se no quella del layout. */
    private function interlinea( $s, $com_era ) {
        $v = floatval( $s['quote_line_height'] ?? 0 );
        return $v > 0 ? max( 0.8, min( 3, $v ) ) : $com_era;
    }

    /** Per css_per_dispositivo(): la misura della citazione su tablet e telefono (l'Editoriale la scrive in linea). */
    public function decl_misura( $v ) {
        $n = absint( $v );
        return $n > 0 ? 'font-size:' . $n . 'px !important;' : '';
    }

    /* Layout EDITORIALE: centrato — stelle · citazione serif (con <em> accento) · autore "Nome · Ruolo" */
    private function render_editorial( $uid, $s, $star_color ) {
        // Le riserve erano i rosa del tema da cui il layout veniva (#f6e9ec, #e7a0b4): dove un
        // token manca la citazione usciva rosata. Ora sono quelle della Palette: il chiaro
        // (stessa base di --olo-color-light) e il primario del brand. Il ruolo non cambia: senza
        // un colore scelto l'Editoriale resta chiaro, com'è nato (su sezione scura).
        $fg      = $this->safe_color_css( $s['text_color'] ?? '' ) ?: 'var(--olo-color-light, #fdfcfa)';
        $accent  = $this->safe_color_css( $s['quote_accent_color'] ?? '' ) ?: 'var(--olo-color-primary, #e1474f)';
        $authclr = $this->safe_color_css( $s['author_color'] ?? '' ) ?: $accent;
        $rating  = absint( $s['rating'] );
        $qfont   = $s['quote_font'] ?? 'inherit';
        // Valori legacy ('heading'/'body') → stack storici della tile;
        // valori nuovi (type 'font-family') → CSS pronto via resolver condiviso.
        $qfam    = $this->resolve_font_family( $qfont, $this->font_storici_citazione() ) ?: 'inherit';
        $qsize   = intval( $s['quote_size'] ?? 0 );
        $qsize_css = $qsize > 0 ? ( $qsize . 'px' ) : 'clamp(24px,3.4vw,40px)';
        $upper   = ! empty( $s['author_uppercase'] );
        $qupper  = ! empty( $s['quote_uppercase'] );
        $quote   = $this->citazione_html( $s['quote'] ?? '' );
        $name    = esc_html( wp_strip_all_tags( $s['author_name'] ?? '' ) );
        $role    = esc_html( wp_strip_all_tags( $s['author_role'] ?? '' ) );
        $stars   = str_repeat( '★', max( 0, $rating ) );
        // Al centro è una colonna di 840 px, com'è nata; a sinistra e a destra prende tutta la larghezza.
        $verso    = in_array( $s['quote_align'] ?? '', [ 'left', 'right' ], true ) ? $s['quote_align'] : 'center';
        // Il corsivo dei <q> viene da UIkit: «Corsivo» spento lo toglie anche qui (acceso o vuoto = com'era).
        $q_it   = $s['quote_italic'] ?? true;
        $tondo  = ( '' !== $q_it && null !== $q_it && ! filter_var( $q_it, FILTER_VALIDATE_BOOLEAN ) ) ? 'font-style:normal;' : '';
        $riquadro = 'center' === $verso ? 'text-align:center;max-width:840px;margin:0 auto;' : 'text-align:' . $verso . ';';
        ?>
        <div class="olo-testimonial <?php echo esc_attr( $uid ); ?> olo-test-preset-<?php echo esc_attr( sanitize_key( $s['preset'] ?? 'custom' ) ); ?>">
            <div class="olo-test-ed" style="<?php echo esc_attr( $riquadro ); ?>">
                <?php if ( $rating > 0 ) : ?><div class="olo-test-ed__stars" role="img" aria-label="<?php echo esc_attr( sprintf( 'Valutazione: %d su 5', $rating ) ); ?>" style="color:<?php echo esc_attr( $star_color ); ?>;letter-spacing:.2em;font-size:18px;margin-bottom:18px;line-height:1;"><span aria-hidden="true"><?php echo esc_html( $stars ); ?></span></div><?php endif; ?>
                <q class="olo-test-ed__q" style="display:block;font-family:<?php echo $qfam; ?>;font-size:<?php echo $qsize_css; ?>;line-height:<?php echo esc_attr( $this->interlinea( $s, 1.28 ) ); ?>;color:<?php echo esc_attr( $fg ); ?>;quotes:none;margin:0;<?php echo esc_attr( $tondo ); ?><?php echo $qupper ? 'text-transform:uppercase;' : ''; ?>"><?php echo $quote; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $quote filtered via wp_kses() above; font-family from resolve_font_family() whitelist (may contain quotes, esc_attr would break the CSS); size from intval()/fixed clamp() ?></q>
                <?php if ( $name !== '' || $role !== '' ) : ?>
                <div class="olo-test-ed__by" style="margin-top:22px;font-weight:700;font-size:12px;letter-spacing:.1em;color:<?php echo esc_attr( $authclr ); ?>;<?php echo $upper ? 'text-transform:uppercase;' : ''; ?>"><?php echo $name; ?><?php if ( $name !== '' && $role !== '' ) echo ' · '; ?><?php echo $role; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $name and $role escaped via esc_html( wp_strip_all_tags() ) at assignment above ?></div>
                <?php endif; ?>
            </div>
        </div>
        <style>.<?php echo $uid; ?> .olo-test-ed__q em{font-style:italic;color:<?php echo esc_attr( $accent ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $uid is internally generated; color escaped inline ?>;}</style>
        <?php
    }

    private function render_single( $uid, $s, $star_svg, $is_bottom, $position ) {
        $rating      = absint( $s['rating'] );
        $quote       = $this->citazione_html( $s['quote'] ?? '' );
        $author_name = esc_html( wp_strip_all_tags( $s['author_name'] ) );
        $author_role = esc_html( wp_strip_all_tags( $s['author_role'] ) );
        ?>
        <div class="olo-testimonial <?php echo esc_attr( $uid ); ?> olo-test-preset-<?php echo esc_attr( sanitize_key( $s['preset'] ?? 'custom' ) ); ?>">
            <div class="olo-test-card">
                <?php echo $this->render_card_inner( $s, $rating, $star_svg, $quote, $author_name, $author_role, $is_bottom, $position ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML assembled by render_card_inner() from values escaped above (esc_html/esc_url/esc_attr) ?>
            </div>
        </div>
        <?php
    }

    private function render_carousel( $uid, $s, $star_svg, $is_bottom ) {
        $items = $this->parse_items( $s['items'] ?? [] );
        if ( empty( $items ) ) {
            // Fallback: mostra singola card
            $this->render_single( $uid, $s, $star_svg, $is_bottom, $s['author_position'] ?? 'bottom-left' );
            return;
        }

        $autoplay     = filter_var( $s['autoplay'], FILTER_VALIDATE_BOOLEAN );
        $interval     = max( 1, min( 30, absint( $s['autoplay_interval'] ) ) ) * 1000;
        $slides       = max( 1, min( 4, absint( $s['slides_to_show'] ) ) );
        $show_dots    = filter_var( $s['show_dots'], FILTER_VALIDATE_BOOLEAN );
        $show_arrows  = filter_var( $s['show_arrows'], FILTER_VALIDATE_BOOLEAN );

        $autoplay_attr = $autoplay ? 'true' : 'false';
        // Il contenitore dello slider taglia ciò che esce dalla slide: con l'ombra della scheda o coi foglietti
        // storti e il loro nastro serve un po' d'aria sopra e sotto, se no ombra e nastro escono mozzati.
        $aria_li = ( 'none' !== ( $s['card_shadow'] ?? 'none' ) || 'sticky-note' === sanitize_key( $s['preset'] ?? '' ) ) ? '16px 12px 26px' : '0 8px';
        // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- inline CSS below only echoes the internally generated $uid and the fixed $aria_li literals.
        ?>
        <style>
            .<?php echo $uid; ?> .uk-slider-items > li { padding: <?php echo $aria_li; ?>; box-sizing: border-box; }
            .<?php echo $uid; ?> .olo-test-slider-nav { display: flex; justify-content: center; align-items: center; gap: 16px; margin-top: 16px; }
            .<?php echo $uid; ?> .olo-test-slider-nav a { color: inherit; }
            .<?php echo $uid; ?> .uk-dotnav > * > * { background: var(--olo-color-border, #E5E7EB); }
            .<?php echo $uid; ?> .uk-dotnav > .uk-active > * { background: var(--olo-color-primary, #e1474f); }
        </style>
        <?php // phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        <div class="olo-testimonial <?php echo esc_attr( $uid ); ?> olo-test-preset-<?php echo esc_attr( sanitize_key( $s['preset'] ?? 'custom' ) ); ?>"
             uk-slider="autoplay: <?php echo $autoplay_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed 'true'/'false' literal from boolean ternary above ?>; autoplay-interval: <?php echo (int) $interval; ?>">
            <?php // uk-slider-container taglia le slide fuori dalla vista: senza, quelle vicine sbordavano ai lati
            // della colonna (lo slider di UIkit è infinito: la precedente sta a sinistra, la seguente a destra). ?>
            <div class="uk-slider-container">
            <ul class="uk-slider-items uk-child-width-1-<?php echo (int) $slides; ?>@m uk-child-width-1-1">
                <?php foreach ( $items as $item ) : ?>
                <li>
                    <div class="olo-test-card">
                        <?php
                        $rating      = absint( $item['rating'] ?? 0 );
                        $quote       = $this->citazione_html( $item['quote'] ?? '' );
                        $author_name = esc_html( $item['author_name'] ?? '' );
                        $author_role = esc_html( $item['author_role'] ?? '' );
                        $item_s      = array_merge( $s, $item );
                        echo $this->render_card_inner( $item_s, $rating, $star_svg, $quote, $author_name, $author_role, $is_bottom, $s['author_position'] ?? 'bottom-left' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML assembled by render_card_inner() from values escaped above (esc_html/esc_url/esc_attr)
                        ?>
                    </div>
                </li>
                <?php endforeach; ?>
            </ul>
            </div>

            <?php if ( $show_arrows || $show_dots ) : ?>
            <div class="olo-test-slider-nav">
                <?php if ( $show_arrows ) : ?>
                <a href="#" uk-slidenav-previous uk-slider-item="previous" role="button" aria-label="<?php echo esc_attr( olobuild_t( 'Testimonianza precedente' ) ); ?>"></a>
                <?php endif; ?>
                <?php if ( $show_dots ) : ?>
                <ul class="uk-dotnav uk-slider-nav"></ul>
                <?php endif; ?>
                <?php if ( $show_arrows ) : ?>
                <a href="#" uk-slidenav-next uk-slider-item="next" role="button" aria-label="<?php echo esc_attr( olobuild_t( 'Testimonianza successiva' ) ); ?>"></a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
        <?php
    }

    private function render_grid( $uid, $s, $star_svg, $is_bottom ) {
        $items   = $this->parse_items( $s['items'] ?? [] );
        if ( empty( $items ) ) {
            $this->render_single( $uid, $s, $star_svg, $is_bottom, $s['author_position'] ?? 'bottom-left' );
            return;
        }

        $columns = max( 1, min( 4, absint( $s['grid_columns'] ) ) );
        // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- inline CSS below only echoes the internally generated $uid and the absint()-clamped column count.
        ?>
        <style>
            .<?php echo $uid; ?> .olo-test-grid {
                display: grid;
                <?php // Al massimo le colonne scelte, ma mai più strette di 220 px: in una colonna di pagina stretta
                      // tre schede facevano una parola per riga (16 nov 2026). ?>
                grid-template-columns: <?php echo $this->colonne_adattive( $columns, 20, 220 ); ?>;
                gap: 20px;
            }
            <?php // Le schede di una fila sono già alte uguali (la griglia le allunga): da colonne flex, l'autore
                  // scende in fondo e gli autori della fila stanno alla stessa quota anche con citazioni di
                  // lunghezza diversa. Il logo resta largo quanto è (in una colonna flex si allargherebbe a
                  // 160 px e, con object-fit:contain, finirebbe al centro). ?>
            .<?php echo $uid; ?> .olo-test-grid .olo-test-card {
                display: flex;
                flex-direction: column;
            }
            .<?php echo $uid; ?> .olo-test-grid .olo-test-author-wrap { margin-top: auto; }
            .<?php echo $uid; ?> .olo-test-grid .olo-test-logo { align-self: flex-start; }
            @media (max-width: 640px) {
                .<?php echo $uid; ?> .olo-test-grid {
                    grid-template-columns: 1fr;
                }
            }
        </style>
        <?php // phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        <div class="olo-testimonial <?php echo esc_attr( $uid ); ?> olo-test-preset-<?php echo esc_attr( sanitize_key( $s['preset'] ?? 'custom' ) ); ?>">
            <div class="olo-test-grid">
                <?php foreach ( $items as $item ) : ?>
                <div class="olo-test-card">
                    <?php
                    $rating      = absint( $item['rating'] ?? 0 );
                    $quote       = $this->citazione_html( $item['quote'] ?? '' );
                    $author_name = esc_html( $item['author_name'] ?? '' );
                    $author_role = esc_html( $item['author_role'] ?? '' );
                    $item_s      = array_merge( $s, $item );
                    echo $this->render_card_inner( $item_s, $rating, $star_svg, $quote, $author_name, $author_role, $is_bottom, $s['author_position'] ?? 'bottom-left' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML assembled by render_card_inner() from values escaped above (esc_html/esc_url/esc_attr)
                    ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
    }

    private function render_card_inner( $s, $rating, $star_svg, $quote, $author_name, $author_role, $is_bottom, $position ) {
        ob_start();
        // Logo cliente opzionale, in alto nella card (no-op se vuoto). Distinto dall'avatar ritratto.
        if ( ! empty( $s['logo'] ) ) {
            echo '<img class="olo-test-logo" src="' . esc_url( $s['logo'] ) . '" alt="' . esc_attr( wp_strip_all_tags( $s['author_name'] ?? '' ) ) . '" loading="lazy" />';
        }
        if ( ! $is_bottom ) : ?>
            <div class="olo-test-layout">
                <div class="olo-test-author">
                    <?php echo $this->render_author( $s, $author_name, $author_role ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML built by render_author() with esc_url/esc_attr and esc_html()-escaped name/role ?>
                </div>
                <div class="olo-test-quote">
                    <?php echo $this->render_quote( $rating, $star_svg, $quote, $s ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML built by render_quote() from the esc_html()-escaped quote, internal star SVG and tfx_attrs() escaped fragments ?>
                </div>
            </div>
        <?php else : ?>
            <?php echo $this->render_quote( $rating, $star_svg, $quote, $s ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML built by render_quote() from the esc_html()-escaped quote, internal star SVG and tfx_attrs() escaped fragments ?>
            <div class="olo-test-author-wrap">
                <div class="olo-test-author">
                    <?php echo $this->render_author( $s, $author_name, $author_role ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML built by render_author() with esc_url/esc_attr and esc_html()-escaped name/role ?>
                </div>
            </div>
        <?php endif;
        return ob_get_clean();
    }

    /**
     * La citazione pronta da stampare. Dal campo con la barra (corsivo, grassetto) arriva HTML con i paragrafi
     * di TipTap: i paragrafi diventano a capo, restano solo corsivo e grassetto. Il testo semplice dei template
     * di prima (textarea) resta com'era: escape e a capo veri.
     */
    private function citazione_html( $raw ) {
        $raw = trim( (string) $raw );
        if ( '' === $raw ) {
            return '';
        }
        if ( false === strpos( $raw, '<' ) ) {
            return nl2br( esc_html( $raw ) );
        }
        $raw = preg_replace( '#</p>\s*<p[^>]*>#i', '<br>', $raw );
        $raw = preg_replace( '#</?p[^>]*>#i', '', $raw );
        $raw = preg_replace( '#<(/?)b>#i', '<$1strong>', $raw );
        $raw = preg_replace( '#<(/?)i>#i', '<$1em>', $raw );
        return trim( wp_kses( $raw, [ 'em' => [], 'strong' => [], 'br' => [] ] ) );
    }

    private function render_quote( $rating, $star_svg, $quote, $s = [] ) {
        $out = '';
        if ( $rating > 0 ) {
            $out .= '<div class="olo-test-stars" role="img" aria-label="' . esc_attr( sprintf( 'Valutazione: %d su 5', $rating ) ) . '">' . str_repeat( $star_svg, $rating ) . '</div>';
        }
        list( $tq_cls, $tq_data ) = $this->tfx_attrs( $s, 'quote', wp_strip_all_tags( $quote ) );
        $out .= '<blockquote class="' . trim( $tq_cls ) . '"' . $tq_data . '>' . $quote . '</blockquote>';
        return $out;
    }

    private function render_author( $s, $author_name, $author_role ) {
        $out = '';
        if ( ! empty( $s['avatar'] ) ) {
            $out .= '<img src="' . esc_url( $s['avatar'] ) . '" alt="' . esc_attr( wp_strip_all_tags( $s['author_name'] ?? '' ) ) . '" loading="lazy" />';
        }
        $out .= '<div>';
        $out .= '<div class="olo-test-author-name"><cite style="font-style:inherit;">' . $author_name . '</cite></div>';
        if ( ! empty( $author_role ) ) {
            $out .= '<div class="olo-test-author-role">' . $author_role . '</div>';
        }
        $out .= '</div>';
        return $out;
    }

    /**
     * Stack storici della citazione per i valori legacy del font ('heading'/'body'): gli stessi
     * per tutti i layout, così la citazione cambia font allo stesso modo ovunque.
     *
     * @return array
     */
    private function font_storici_citazione() {
        return [
            'heading' => 'var(--olo-font-family-heading, Georgia, serif)',
            'body'    => 'var(--olo-font-family, -apple-system, sans-serif)',
        ];
    }

    private function parse_items( $raw ) {
        if ( ! is_array( $raw ) ) {
            $decoded = json_decode( $raw, true );
            if ( is_array( $decoded ) ) {
                return $decoded;
            }
            return [];
        }
        return $raw;
    }
}
