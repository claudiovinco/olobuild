<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Olobuild_Woo_Product_Navigation_Tile extends Olobuild_Tile_Base {

    protected $type     = 'woo_product_navigation';
    protected $name     = 'Navigazione Prodotti';
    protected $icon     = 'dashicons-leftright';
    protected $category = 'woocommerce';
    protected $defaults = [
        'show_thumbnail' => true,
        'show_label'     => true,
        'label_prev'     => 'Prodotto precedente',
        'label_next'     => 'Prodotto successivo',
        'text_color'     => '',
        'hover_color'    => '',
        'separator_style' => 'line',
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

        $uid = 'olo-woo-pnav-' . wp_rand( 10000, 99999 );

        // Colors — TOKEN-FIRST: testo neutro, hover col primario brand.
        $text_color  = $this->safe_color_css( $s['text_color'] )  ?: 'var(--olo-color-text, #1f2937)';
        $hover_color = $this->safe_color_css( $s['hover_color'] ) ?: 'var(--olo-color-primary, #e1474f)';

        // Adjacent products (within same category)
        $prev_product = $this->get_adjacent_product( true, $product );
        $next_product = $this->get_adjacent_product( false, $product );

        // Labels
        $label_prev = sanitize_text_field( $s['label_prev'] );
        $label_next = sanitize_text_field( $s['label_next'] );

        // Separator
        $sep_styles = [
            'line'   => 'border-left:1px solid var(--olo-color-border, #E5E7EB)',
            'dotted' => 'border-left:1px dotted var(--olo-color-border, #E5E7EB)',
            'none'   => 'border:none',
        ];
        $sep_style = isset( $sep_styles[ $s['separator_style'] ] ) ? $sep_styles[ $s['separator_style'] ] : $sep_styles['line'];

        $show_thumb = ! empty( $s['show_thumbnail'] );
        $show_label = ! empty( $s['show_label'] );

        ob_start();
        // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- inline CSS below is built exclusively from values sanitized above: $text_color/$hover_color via the safe_color_css() whitelist, $sep_style from a fixed literal map; $uid is internally generated.
        ?>
        <style>
            .<?php echo $uid; ?> {
                display: flex;
                align-items: stretch;
                justify-content: space-between;
                gap: 0;
            }
            .<?php echo $uid; ?> .olo-pnav-item {
                display: flex;
                align-items: center;
                gap: 12px;
                padding: 16px 0;
                text-decoration: none;
                color: <?php echo $text_color; ?>;
                transition: color 0.2s ease;
                flex: 1;
            }
            .<?php echo $uid; ?> .olo-pnav-item:hover {
                color: <?php echo $hover_color; ?>;
            }
            .<?php echo $uid; ?> .olo-pnav-item.olo-pnav-next {
                text-align: right;
                justify-content: flex-end;
                padding-left: 20px;
                <?php echo $sep_style; ?>;
            }
            .<?php echo $uid; ?> .olo-pnav-item.olo-pnav-prev {
                padding-right: 20px;
            }
            .<?php echo $uid; ?> .olo-pnav-thumb {
                width: 56px;
                height: 56px;
                border-radius: 8px;
                object-fit: cover;
                flex-shrink: 0;
            }
            .<?php echo $uid; ?> .olo-pnav-text {
                display: flex;
                flex-direction: column;
                gap: 2px;
            }
            .<?php echo $uid; ?> .olo-pnav-label {
                font-size: 12px;
                text-transform: uppercase;
                letter-spacing: 0.05em;
                opacity: 0.6;
            }
            .<?php echo $uid; ?> .olo-pnav-name {
                font-size: 15px;
                font-weight: 600;
                line-height: 1.3;
            }
            .<?php echo $uid; ?> .olo-pnav-arrow {
                flex-shrink: 0;
                opacity: 0.4;
            }
            .<?php echo $uid; ?> .olo-pnav-empty {
                flex: 1;
            }
        </style>
        <?php // phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        <div class="<?php echo esc_attr( $uid ); ?>">
            <?php if ( $prev_product ) :
                $prev_thumb = get_the_post_thumbnail_url( $prev_product->get_id(), 'thumbnail' );
            ?>
            <a href="<?php echo esc_url( $prev_product->get_permalink() ); ?>" class="olo-pnav-item olo-pnav-prev">
                <span class="olo-pnav-arrow">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
                </span>
                <?php if ( $show_thumb ) : ?>
                    <?php if ( $prev_thumb ) : ?>
                    <img src="<?php echo esc_url( $prev_thumb ); ?>" alt="" class="olo-pnav-thumb" />
                    <?php endif; ?>
                <?php endif; ?>
                <span class="olo-pnav-text">
                    <?php if ( $show_label ) : ?>
                    <span class="olo-pnav-label"><?php echo esc_html( $label_prev ); ?></span>
                    <?php endif; ?>
                    <span class="olo-pnav-name"><?php echo esc_html( $prev_product->get_name() ); ?></span>
                </span>
            </a>
            <?php else : ?>
            <span class="olo-pnav-empty"></span>
            <?php endif; ?>

            <?php if ( $next_product ) :
                $next_thumb = get_the_post_thumbnail_url( $next_product->get_id(), 'thumbnail' );
            ?>
            <a href="<?php echo esc_url( $next_product->get_permalink() ); ?>" class="olo-pnav-item olo-pnav-next">
                <span class="olo-pnav-text">
                    <?php if ( $show_label ) : ?>
                    <span class="olo-pnav-label"><?php echo esc_html( $label_next ); ?></span>
                    <?php endif; ?>
                    <span class="olo-pnav-name"><?php echo esc_html( $next_product->get_name() ); ?></span>
                </span>
                <?php if ( $show_thumb ) : ?>
                    <?php if ( $next_thumb ) : ?>
                    <img src="<?php echo esc_url( $next_thumb ); ?>" alt="" class="olo-pnav-thumb" />
                    <?php endif; ?>
                <?php endif; ?>
                <span class="olo-pnav-arrow">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
                </span>
            </a>
            <?php else : ?>
            <span class="olo-pnav-empty"></span>
            <?php endif; ?>
        </div>
        <?php
                // Border system
        $border_css        = $this->build_border_css( $s['border'] ?? [] );
        $border_hover_css  = $this->build_border_hover_css( ".{$uid}", $s['border'] ?? [], $s['border_hover'] ?? [], intval( $s['border_hover_duration'] ?? 300 ) );
        $border_effect_css = $this->build_border_effect_css( ".{$uid}", $s['border'] ?? [], $s );
        if ( $border_css || $border_hover_css || $border_effect_css ) {
            echo '<style>';
            if ( $border_css ) echo ".{$uid}{{$border_css}}"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS generated by Olobuild_Tile_Base::build_border_css() from sanitized border settings; $uid is internally generated
            echo $border_hover_css . $border_effect_css . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS generated by Olobuild_Tile_Base::build_border_hover_css()/build_border_effect_css() shared helpers
        }
        return ob_get_clean();
    }

    /**
     * Get adjacent product within the same product category.
     *
     * @param bool       $previous True for previous, false for next.
     * @param WC_Product $prodotto Il prodotto mostrato dalla tile.
     * @return WC_Product|null
     */
    private function get_adjacent_product( $previous, $prodotto ) {
        // get_adjacent_post() parte dal post globale: con un prodotto scelto in una pagina di
        // lancio avrebbe cercato i vicini della pagina. Per il tempo della ricerca il post
        // globale è quello del prodotto mostrato, poi torna quello di prima.
        global $post;
        $post_pagina = $post;
        // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- scambio temporaneo, ripristinato subito sotto
        $post = get_post( $prodotto->get_id() );
        $adj  = get_adjacent_post( true, '', $previous, 'product_cat' );
        // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- ripristino del post della pagina
        $post = $post_pagina;
        if ( $adj ) {
            $adj_product = wc_get_product( $adj->ID );
            if ( $adj_product ) {
                if ( $adj_product->is_visible() ) {
                    return $adj_product;
                }
            }
        }
        return null;
    }
}
