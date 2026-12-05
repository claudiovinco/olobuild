<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Olobuild_Woo_Product_Description_Tile extends Olobuild_Tile_Base {

    protected $type     = 'woo_product_description';
    protected $name     = 'Descrizione Prodotto';
    protected $icon     = 'dashicons-text-page';
    protected $category = 'woocommerce';
    protected $defaults = [
        'content_type' => 'full',
        'text_color'   => '',
        'font_size'    => 16,
        'line_height'  => '1.6',
        'text_align'   => 'left',
        'max_lines'    => 0,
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

    public function render( $settings ) {
        if ( ! class_exists( 'WooCommerce' ) ) {
            return '<div style="padding:40px;text-align:center;color:var(--olo-color-warning, #b45309);background:color-mix(in srgb, var(--olo-color-warning, #b45309) 12%, #fff);border:1px solid var(--olo-color-warning, #b45309);border-radius:8px;">'
                 . esc_html( olobuild_t( 'WooCommerce non attivo. Installa e attiva WooCommerce per utilizzare questo elemento.' ) )
                 . '</div>';
        }

        $s = wp_parse_args( $settings, $this->defaults );

        // Il prodotto: quello di «ID prodotto», se no quello della pagina (vuoto o 0, come prima).
        // Senza il campo la tile funzionava solo nella scheda di un prodotto: in una pagina di
        // lancio non c'era modo di dirle quale. Il prodotto scelto resta una variabile della tile:
        // il $product globale è quello della pagina e serve alle tile che seguono.
        $pid     = absint( $s['product_id'] ?? 0 );
        $product = $pid ? wc_get_product( $pid ) : null;
        if ( ! $product ) {
            global $product;
            if ( ! is_a( $product, 'WC_Product' ) ) {
                // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- global $product di WooCommerce, non un global definito da olobuild
                $product = wc_get_product( get_the_ID() );
            }
        }
        if ( ! $product && ! empty( $s['_builder_mode'] ) ) {
            // Nel builder, fuori dalla scheda di un prodotto: un prodotto di prova, perché la tile appena trascinata
            // mostri com'è fatta invece dell'avviso (5/12/2026). Il visitatore non vede niente, come prima.
            $product = Olobuild_Tile_Utils::prodotto_di_prova();
        }
        if ( ! $product ) {
            // L'avviso è per chi costruisce la pagina (canvas del builder, utenti che possono
            // modificare): il visitatore se lo trovava scritto in pagina. A lui, niente.
            if ( empty( $s['_builder_mode'] ) && ! current_user_can( 'edit_posts' ) ) {
                return '';
            }
            return '<div style="padding:20px;text-align:center;color:var(--olo-color-text-muted, #9CA3AF);font-size:14px;">'
                 . esc_html( olobuild_t( 'Nessun prodotto disponibile in questo contesto' ) )
                 . '</div>';
        }

        $uid = 'olo-woo-pdesc-' . wp_rand( 10000, 99999 );

        // Get content
        $content_type = in_array( $s['content_type'], [ 'full', 'short' ], true ) ? $s['content_type'] : 'full';
        if ( $content_type === 'short' ) {
            $content = $product->get_short_description();
        } else {
            $content = $product->get_description();
        }

        if ( empty( $content ) ) {
            $label = $content_type === 'short'
                ? olobuild_t( 'Nessuna descrizione breve disponibile' )
                : olobuild_t( 'Nessuna descrizione disponibile' );
            return '<div style="padding:20px;text-align:center;color:var(--olo-color-text-muted, #9CA3AF);font-size:14px;font-style:italic;">'
                 . esc_html( $label )
                 . '</div>';
        }

        // Apply wptexturize and wpautop for proper formatting
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- hook di terze parti (WooCommerce / WordPress core / OLOlang), non un hook di olobuild
        $content = apply_filters( 'the_content', $content );

        // Colors and styles
        $text_color  = $this->safe_color_css( $s['text_color'] );
        $font_size   = max( 12, min( 32, absint( $s['font_size'] ) ) );
        $text_align  = in_array( $s['text_align'], [ 'left', 'center', 'right', 'justify' ], true ) ? $s['text_align'] : 'left';
        $line_height = in_array( $s['line_height'], [ '1.2', '1.4', '1.5', '1.6', '1.8', '2' ], true ) ? $s['line_height'] : '1.6';
        $max_lines   = absint( $s['max_lines'] );

        ob_start();
        // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- inline CSS below is built exclusively from values sanitized above: the internally generated $uid, safe_color_css() colour, absint()/min()/max() clamped size, in_array() whitelisted line-height/align and the absint()'d line clamp.
        ?>
        <style>
            .<?php echo $uid; ?> {
                color: <?php echo $text_color; ?>;
                font-size: <?php echo (int) $font_size; ?>px;
                line-height: <?php echo $line_height; ?>;
                text-align: <?php echo $text_align; ?>;
            }
            .<?php echo $uid; ?> p {
                margin: 0 0 1em;
            }
            .<?php echo $uid; ?> p:last-child {
                margin-bottom: 0;
            }
            <?php if ( $max_lines > 0 ) : ?>
            .<?php echo $uid; ?> {
                display: -webkit-box;
                -webkit-line-clamp: <?php echo (int) $max_lines; ?>;
                -webkit-box-orient: vertical;
                overflow: hidden;
            }
            <?php endif; ?>
        </style>
        <?php // phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        <div class="<?php echo esc_attr( $uid ); ?>">
            <?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce product description run through the core 'the_content' filters (post content, kses-sanitized on save) ?>
        </div>
        <?php
                // Border system
        $border_css        = $this->build_border_css( $s['border'] ?? [] );
        $border_hover_css  = $this->build_border_hover_css( ".{$uid}", $s['border'] ?? [], $s['border_hover'] ?? [], intval( $s['border_hover_duration'] ?? 300 ) );
        $border_effect_css = $this->build_border_effect_css( ".{$uid}", $s['border'] ?? [], $s );
        if ( $border_css || $border_hover_css || $border_effect_css ) {
            echo '<style>';
            if ( $border_css ) echo ".{$uid}{{$border_css}}"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS generated by Olobuild_Tile_Base::build_border_css() from sanitized settings; $uid is internally generated
            echo $border_hover_css . $border_effect_css . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS generated by Olobuild_Tile_Base::build_border_hover_css()/build_border_effect_css() from sanitized settings
        }
        return ob_get_clean();
    }
}
