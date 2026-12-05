<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Olobuild_Woo_Product_Stock_Tile extends Olobuild_Tile_Base {

    protected $type     = 'woo_product_stock';
    protected $name     = 'Stock Prodotto';
    protected $icon     = 'dashicons-archive';
    protected $category = 'woocommerce';
    protected $defaults = [
        'show_quantity'     => true,
        'show_icon'         => true,
        'in_stock_color'    => '',
        'out_of_stock_color' => '',
        'low_stock_color'   => '',
        'low_stock_threshold' => 5,
        'font_size'         => 14,
        'font_weight'       => '500',
        'text_align'        => 'left',
        'icon_size'         => 10,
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

        $uid = 'olo-woo-pstock-' . wp_rand( 10000, 99999 );

        // Stock status
        $stock_status = $product->get_stock_status();
        $stock_qty    = $product->get_stock_quantity();
        $is_in_stock  = $product->is_in_stock();
        $manages_stock = $product->managing_stock();

        // Determine color and text
        $low_threshold = max( 1, absint( $s['low_stock_threshold'] ) );
        // TOKEN-FIRST stati semantici: disponibile=success, esaurito=error, scorte basse=warning.
        $in_stock_color     = $this->safe_color_css( $s['in_stock_color'] )     ?: 'var(--olo-color-success, #15803d)';
        $out_of_stock_color = $this->safe_color_css( $s['out_of_stock_color'] ) ?: 'var(--olo-color-error, #b42318)';
        $low_stock_color    = $this->safe_color_css( $s['low_stock_color'] )    ?: 'var(--olo-color-warning, #b45309)';

        if ( $stock_status === 'onbackorder' ) {
            $status_text  = olobuild_t( 'Disponibile su ordinazione' );
            $status_color = $low_stock_color;
        } elseif ( ! $is_in_stock ) {
            $status_text  = olobuild_t( 'Non disponibile' );
            $status_color = $out_of_stock_color;
        } elseif ( $manages_stock ) {
            if ( $stock_qty !== null ) {
                if ( $stock_qty <= $low_threshold ) {
                    $status_text  = sprintf( olobuild_t( 'Solo %d rimasti' ), $stock_qty );
                    $status_color = $low_stock_color;
                } else {
                    $status_text  = olobuild_t( 'Disponibile' );
                    $status_color = $in_stock_color;
                    if ( ! empty( $s['show_quantity'] ) ) {
                        $status_text .= ' (' . $stock_qty . ')';
                    }
                }
            } else {
                $status_text  = olobuild_t( 'Disponibile' );
                $status_color = $in_stock_color;
            }
        } else {
            $status_text  = olobuild_t( 'Disponibile' );
            $status_color = $in_stock_color;
        }

        // Font
        $font_size   = max( 11, min( 24, absint( $s['font_size'] ) ) );
        $font_weight = in_array( $s['font_weight'], [ '400', '500', '600', '700' ], true ) ? $s['font_weight'] : '500';
        $text_align  = in_array( $s['text_align'], [ 'left', 'center', 'right' ], true ) ? $s['text_align'] : 'left';
        $icon_size   = max( 6, min( 16, absint( $s['icon_size'] ) ) );

        ob_start();
        // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- inline CSS below is built exclusively from values sanitized above: the internally generated $uid, absint()/min()/max() clamped sizes, in_array() whitelisted weight and the safe_color_css()-validated (or fixed var() fallback) status colour.
        ?>
        <style>
            .<?php echo $uid; ?> {
                display: flex;
                align-items: center;
                gap: 8px;
                font-size: <?php echo (int) $font_size; ?>px;
                font-weight: <?php echo $font_weight; ?>;
                color: <?php echo $status_color; ?>;
                <?php if ( $text_align === 'center' ) : ?>
                justify-content: center;
                <?php elseif ( $text_align === 'right' ) : ?>
                justify-content: flex-end;
                <?php endif; ?>
            }
            .<?php echo $uid; ?> .olo-woo-stock-dot {
                width: <?php echo (int) $icon_size; ?>px;
                height: <?php echo (int) $icon_size; ?>px;
                border-radius: 50%;
                background: <?php echo $status_color; ?>;
                flex-shrink: 0;
            }
        </style>
        <?php // phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        <div class="<?php echo esc_attr( $uid ); ?>">
            <?php if ( ! empty( $s['show_icon'] ) ) : ?>
            <span class="olo-woo-stock-dot"></span>
            <?php endif; ?>
            <span><?php echo esc_html( $status_text ); ?></span>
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
