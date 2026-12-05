<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Olobuild_Woo_Related_Tile extends Olobuild_Tile_Base {

    protected $type     = 'woo_related';
    protected $name     = 'Prodotti Correlati';
    protected $icon     = 'dashicons-networking';
    protected $category = 'woocommerce';
    protected $defaults = [
        'posts_per_page'  => 4,
        'columns'         => 4,
        'show_image'      => true,
        'show_title'      => true,
        'show_price'      => true,
        'card_style'      => 'shadow',
        'gap'             => 24,
        'columns_tablet'  => 2,
        'columns_mobile'  => 1,
        'title_color'     => '',
        'price_color'     => '',
        'heading_text'    => 'Prodotti correlati',
        'show_heading'    => true,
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
            return '<div style="padding:20px;text-align:center;color:var(--olo-color-text-muted, #6B7280);font-size:14px;">'
                 . esc_html( olobuild_t( 'Nessun prodotto disponibile in questo contesto' ) )
                 . '</div>';
        }

        $uid          = 'olo-woo-rel-' . wp_rand( 10000, 99999 );
        $cols         = max( 1, min( 6, absint( $s['columns'] ) ) );
        $cols_tablet  = max( 1, min( 4, absint( $s['columns_tablet'] ) ) );
        $cols_mobile  = max( 1, min( 2, absint( $s['columns_mobile'] ) ) );
        $gap          = absint( $s['gap'] );
        $limit        = absint( $s['posts_per_page'] );

        // Colors — vuoti nei default: senza riserva usciva «color: ;», scartato dal browser, e i
        // nomi dei prodotti prendevano il colore dei link del tema. Riserva: il testo del sito (il
        // prezzo restava già di quel colore, ereditandolo). Il titolo della sezione (un h2) teneva
        // il colore dei titoli del tema: per lui niente riserva, il colore si scrive solo se c'è.
        $heading_color = $this->safe_color_css( $s['title_color'] );
        $title_color   = $heading_color ?: 'var(--olo-color-text, #111827)';
        $price_color   = $this->safe_color_css( $s['price_color'] ) ?: 'var(--olo-color-text, #111827)';

        // Card style
        $card_style = $s['card_style'];
        $card_extra = '';
        if ( $card_style === 'shadow' ) {
            $card_extra = 'box-shadow:0 1px 3px rgba(0,0,0,0.1),0 1px 2px rgba(0,0,0,0.06);';
        } elseif ( $card_style === 'border' ) {
            $card_extra = 'border:1px solid var(--olo-color-border, #E5E7EB);';
        }

        // Get related product IDs
        $related_ids = wc_get_related_products( $product->get_id(), $limit );

        if ( empty( $related_ids ) ) {
            return '<div style="padding:20px;text-align:center;color:var(--olo-color-text-muted, #6B7280);font-size:14px;">'
                 . esc_html( olobuild_t( 'Nessun prodotto correlato trovato' ) )
                 . '</div>';
        }

        $related = new WP_Query( [
            'post_type'      => 'product',
            'post__in'       => $related_ids,
            'posts_per_page' => $limit,
            'post_status'    => 'publish',
            'orderby'        => 'rand',
        ] );

        if ( ! $related->have_posts() ) {
            return '<div style="padding:20px;text-align:center;color:var(--olo-color-text-muted, #6B7280);font-size:14px;">'
                 . esc_html( olobuild_t( 'Nessun prodotto correlato trovato' ) )
                 . '</div>';
        }

        ob_start();
        ?>
        <?php // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- inline CSS below is built exclusively from values sanitized above: safe_color_css() whitelist for title/price colours, absint() with min()/max() clamps for columns/gap, fixed literal $card_extra from a whitelisted ternary; $uid is internally generated. ?>
        <style>
            .<?php echo $uid; ?> .olo-related-heading {
                font-size: 22px;
                font-weight: 700;
                <?php if ( $heading_color !== '' ) : ?>color: <?php echo $heading_color; ?>;<?php endif; ?>
                margin: 0 0 20px;
            }
            .<?php echo $uid; ?> .olo-related-grid {
                display: grid;
                grid-template-columns: repeat(<?php echo $cols; ?>, 1fr);
                gap: <?php echo $gap; ?>px;
            }
            .<?php echo $uid; ?> .olo-related-card {
                background: var(--olo-color-background, #fff);
                border-radius: 8px;
                overflow: hidden;
                <?php echo $card_extra; ?>
                transition: box-shadow 0.3s ease;
            }
            .<?php echo $uid; ?> .olo-related-card:hover {
                box-shadow: 0 6px 20px rgba(0,0,0,0.12);
            }
            .<?php echo $uid; ?> .olo-related-img {
                position: relative;
                overflow: hidden;
                padding-top: 100%;
            }
            .<?php echo $uid; ?> .olo-related-img img {
                position: absolute;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                object-fit: cover;
                transition: transform 0.4s ease;
            }
            .<?php echo $uid; ?> .olo-related-card:hover .olo-related-img img {
                transform: scale(1.05);
            }
            .<?php echo $uid; ?> .olo-related-img a.no-thumb {
                position: absolute;
                inset: 0;
                display: flex;
                align-items: center;
                justify-content: center;
                background: var(--olo-color-muted, #F3F4F6);
            }
            .<?php echo $uid; ?> .olo-related-body {
                padding: 12px 14px;
            }
            .<?php echo $uid; ?> .olo-related-title {
                margin: 0 0 6px;
                font-size: 14px;
                font-weight: 600;
                line-height: 1.3;
            }
            .<?php echo $uid; ?> .olo-related-title a {
                color: <?php echo $title_color; ?>;
                text-decoration: none;
            }
            .<?php echo $uid; ?> .olo-related-title a:hover {
                text-decoration: underline;
            }
            .<?php echo $uid; ?> .olo-related-price {
                font-size: 15px;
                font-weight: 700;
                color: <?php echo $price_color; ?>;
            }
            .<?php echo $uid; ?> .olo-related-price del {
                color: var(--olo-color-text-muted, #9CA3AF);
                font-weight: 400;
                font-size: 13px;
                margin-right: 6px;
            }
            .<?php echo $uid; ?> .olo-related-price ins {
                text-decoration: none;
                color: <?php echo $price_color; ?>;
            }
            @media (max-width: 960px) {
                .<?php echo $uid; ?> .olo-related-grid {
                    grid-template-columns: repeat(<?php echo $cols_tablet; ?>, 1fr);
                }
            }
            @media (max-width: 640px) {
                .<?php echo $uid; ?> .olo-related-grid {
                    grid-template-columns: repeat(<?php echo $cols_mobile; ?>, 1fr);
                }
            }
        </style>
        <?php // phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        <div class="<?php echo esc_attr( $uid ); ?>">
            <?php if ( ! empty( $s['show_heading'] ) ) : ?>
            <h2 class="olo-related-heading"><?php echo esc_html( olobuild_t( $s['heading_text'] ) ); ?></h2>
            <?php endif; ?>
            <div class="olo-related-grid">
            <?php
            // Il giro dei correlati (the_post) fa di ognuno il $product globale, e fuori da una
            // scheda (prodotto scelto in una pagina di lancio) wp_reset_postdata() non lo rimette:
            // le tile seguenti avrebbero mostrato l'ultimo correlato. Si riprende dopo il giro.
            $prodotto_pagina = $GLOBALS['product'] ?? null;
            while ( $related->have_posts() ) :
                $related->the_post();
                $rel_product = wc_get_product( get_the_ID() );
                if ( ! $rel_product ) {
                    continue;
                }
                $permalink  = get_permalink();
                $title      = get_the_title();
                $price_html = $rel_product->get_price_html();
                $thumb_id   = get_post_thumbnail_id();
            ?>
                <div class="olo-related-card">
                    <?php if ( ! empty( $s['show_image'] ) ) : ?>
                    <div class="olo-related-img">
                        <?php if ( $thumb_id ) : ?>
                        <a href="<?php echo esc_url( $permalink ); ?>">
                            <?php echo wp_get_attachment_image( $thumb_id, 'woocommerce_thumbnail' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- image markup generated and escaped by WordPress core wp_get_attachment_image() ?>
                        </a>
                        <?php else : ?>
                        <a href="<?php echo esc_url( $permalink ); ?>" class="no-thumb">
                            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="var(--olo-color-border, #D1D5DB)" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg>
                        </a>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                    <div class="olo-related-body">
                        <?php if ( ! empty( $s['show_title'] ) ) : ?>
                        <div class="olo-related-title">
                            <a href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( $title ); ?></a>
                        </div>
                        <?php endif; ?>
                        <?php if ( ! empty( $s['show_price'] ) ) : ?>
                        <div class="olo-related-price"><?php echo $price_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- price HTML generated and escaped by WooCommerce WC_Product::get_price_html() ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endwhile; ?>
            </div>
        </div>
        <?php
        wp_reset_postdata();
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- global $product di WooCommerce, non un global definito da olobuild
        $GLOBALS['product'] = $prodotto_pagina;
                // Border system
        $border_css        = $this->build_border_css( $s['border'] ?? [] );
        $border_hover_css  = $this->build_border_hover_css( ".{$uid}", $s['border'] ?? [], $s['border_hover'] ?? [], intval( $s['border_hover_duration'] ?? 300 ) );
        $border_effect_css = $this->build_border_effect_css( ".{$uid}", $s['border'] ?? [], $s );
        if ( $border_css || $border_hover_css || $border_effect_css ) {
            echo '<style>';
            if ( $border_css ) echo ".{$uid}{{$border_css}}"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS generated by Olobuild_Tile_Base::build_border_css() from sanitized border settings; $uid is internally generated
            echo $border_hover_css . $border_effect_css . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS generated by Olobuild_Tile_Base::build_border_hover_css()/build_border_effect_css() from sanitized border settings
        }
        return ob_get_clean();
    }
}
