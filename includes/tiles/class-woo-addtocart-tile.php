<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Olobuild_Woo_Addtocart_Tile extends Olobuild_Tile_Base {

    protected $type     = 'woo_addtocart';
    protected $name     = 'Aggiungi al Carrello';
    protected $icon     = 'dashicons-cart';
    protected $category = 'woocommerce';
    protected $defaults = [
        'button_text'    => 'Aggiungi al carrello',
        'show_quantity'  => true,
        'show_icon'      => true,
        'icon'           => 'cart',
        'style'          => 'filled',
        'size'           => 'medium',
        'full_width'     => false,
        'bg_color'       => '',
        'text_color'     => '',
        'hover_bg'       => '',
        'hover_text'     => '',
        'border_radius'  => 6,
        'quantity_style'  => 'input',
        // Prodotto senza prezzo (non acquistabile): un pulsante di richiesta al posto di «Aggiungi».
        'testo_senza_prezzo'     => 'Richiedi informazioni',
        'link_senza_prezzo'      => '',
        'parametro_senza_prezzo' => 'prodotto',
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

        $uid = 'olo-woo-atc-' . wp_rand( 10000, 99999 );

        // Colors — TOKEN-FIRST: la CTA carrello eredita il brand se l'utente non sceglie.
        $bg_color   = $this->safe_color_css( $s['bg_color'] )   ?: 'var(--olo-color-primary, #e1474f)';
        $text_color = $this->safe_color_css( $s['text_color'] ) ?: 'var(--olo-color-on-primary, #ffffff)';
        $hover_bg   = $this->safe_color_css( $s['hover_bg'] )   ?: 'var(--olo-color-primary, #e1474f)';
        $hover_text = $this->safe_color_css( $s['hover_text'] ) ?: 'var(--olo-color-on-primary, #ffffff)';
        $radius     = Olobuild_Tile_Utils::border_radius( $s['border_radius'] ?? 0 );
        $radius_hover_css = Olobuild_Tile_Utils::radius_force_css( $s['border_radius_hover'] ?? null );
        // Transizione del pulsante con la «Durata» di Sfondo e Colore testo in hover (senza chiave
        // 0.2s come sempre). La regola del Raggio in hover la ripete: in CSS vince UNA sola `transition`.
        $btn_tr = 'background-color ' . Olobuild_Tile_Utils::durata_hover( $s, 'bg_color_hover_duration', '0.2s' ) . ' ease, '
            . 'color ' . Olobuild_Tile_Utils::durata_hover( $s, 'text_color_hover_duration', '0.2s' ) . ' ease, border-color 0.2s ease';

        // Size
        $size_map = [
            'small'  => [ 'py' => 8,  'px' => 16, 'fs' => 13 ],
            'medium' => [ 'py' => 12, 'px' => 24, 'fs' => 15 ],
            'large'  => [ 'py' => 16, 'px' => 32, 'fs' => 17 ],
        ];
        $sz = isset( $size_map[ $s['size'] ] ) ? $size_map[ $s['size'] ] : $size_map['medium'];
        // Il testo del pulsante (controllo «Testo»): vuoto = la misura della Dimensione e peso 600, come prima.
        $btn_fs     = absint( $s['font_size'] ?? 0 );
        $btn_fs     = $btn_fs ? max( 10, min( 28, $btn_fs ) ) : $sz['fs'];
        $btn_peso   = $this->font_weight_css( $s['font_weight'] ?? '' ) ?: '600';
        $btn_maiusc = in_array( $s['text_transform'] ?? '', [ 'uppercase', 'lowercase', 'capitalize', 'none' ], true ) ? $s['text_transform'] : '';
        $btn_spazio = is_numeric( $s['letter_spacing'] ?? '' ) ? max( -2, min( 10, (float) $s['letter_spacing'] ) ) : null;
        $btn_font   = (string) $this->resolve_font_family( (string) ( $s['font_family'] ?? '' ) );

        // Style
        $btn_style = in_array( $s['style'], [ 'filled', 'outline', 'text' ], true ) ? $s['style'] : 'filled';

        // Icon SVGs
        $icon_svgs = [
            'cart' => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 002 1.61h9.72a2 2 0 002-1.61L23 6H6"/></svg>',
            'bag'  => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 01-8 0"/></svg>',
            'plus' => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>',
        ];
        $icon_svg = isset( $icon_svgs[ $s['icon'] ] ) ? $icon_svgs[ $s['icon'] ] : $icon_svgs['cart'];

        $btn_text = esc_html( $s['button_text'] ?: olobuild_t( 'Aggiungi al carrello' ) );
        $full_w   = ! empty( $s['full_width'] );
        $product_id = $product->get_id();

        // Prodotto a varianti (taglie, colori): prima il pulsante diceva «Seleziona opzioni» e portava alla scheda,
        // cioè alla pagina stessa, e la taglia non si sceglieva da nessuna parte. Ora le opzioni sono bottoni sopra il
        // pulsante; scelta la combinazione, il pulsante aggiunge quella variante (WooCommerce accetta l'id della
        // variante come prodotto anche nell'aggiunta con AJAX). Le opzioni senza una variante disponibile sono barrate.
        $varianti  = [];
        $attributi = [];
        if ( $product->is_type( 'variable' ) ) {
            foreach ( $product->get_available_variations( 'objects' ) as $var ) {
                $varianti[] = [
                    'id'     => $var->get_id(),
                    'a'      => $var->get_variation_attributes(),
                    'ok'     => $var->is_in_stock() && $var->is_purchasable(),
                    'prezzo' => wp_strip_all_tags( wc_price( (float) wc_get_price_to_display( $var ) ) ),
                    'scorta' => wp_strip_all_tags( (string) ( $var->get_availability()['availability'] ?? '' ) ),
                    'url'    => add_query_arg( 'add-to-cart', $var->get_id(), $product->get_permalink() ),
                ];
            }
            foreach ( $product->get_variation_attributes() as $nome => $valori ) {
                $voci = [];
                if ( taxonomy_exists( $nome ) ) {
                    // Nell'ordine dei termini (S, M, L…), non in quello alfabetico degli slug.
                    foreach ( wc_get_product_terms( $product_id, $nome, [ 'fields' => 'all' ] ) as $term ) {
                        if ( in_array( $term->slug, $valori, true ) ) {
                            $voci[ $term->slug ] = $term->name;
                        }
                    }
                } else {
                    foreach ( $valori as $v ) {
                        $voci[ $v ] = $v;
                    }
                }
                $attributi[ 'attribute_' . sanitize_title( $nome ) ] = [ 'nome' => wc_attribute_label( $nome, $product ), 'voci' => $voci ];
            }
        }

        ob_start();
        // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- inline CSS below is built exclusively from values sanitized above: colors via the safe_color_css() whitelist (with var() fallbacks), sizes from the fixed internal $size_map, radius via Olobuild_Tile_Utils::border_radius()/radius_force_css() (integer-forced), style from an in_array() whitelist; $uid is internally generated.
        ?>
        <style>
            .<?php echo $uid; ?> {
                display: flex;
                align-items: center;
                gap: 10px;
                flex-wrap: wrap;
            }
            .<?php echo $uid; ?> .olo-atc-btn {
                display: inline-flex;
                align-items: center;
                gap: 8px;
                justify-content: center;
                padding: <?php echo $sz['py']; ?>px <?php echo $sz['px']; ?>px;
                font-size: <?php echo $btn_fs; ?>px;
                font-weight: <?php echo $btn_peso; ?>;
                <?php if ( '' !== $btn_maiusc ) : ?>text-transform: <?php echo $btn_maiusc; ?>;<?php endif; ?>
                <?php if ( null !== $btn_spazio ) : ?>letter-spacing: <?php echo $btn_spazio; ?>px;<?php endif; ?>
                <?php if ( '' !== $btn_font ) : ?>font-family: <?php echo $btn_font; ?>;<?php endif; ?>
                border-radius: <?php echo $radius; ?>;
                cursor: pointer;
                text-decoration: none;
                transition: <?php echo $btn_tr; ?>;
                <?php if ( $full_w ) : ?>width: 100%;<?php endif; ?>
                <?php if ( $btn_style === 'filled' ) : ?>
                background: <?php echo $bg_color; ?>;
                color: <?php echo $text_color; ?>;
                border: none;
                <?php elseif ( $btn_style === 'outline' ) : ?>
                background: transparent;
                color: <?php echo $bg_color; ?>;
                border: 2px solid <?php echo $bg_color; ?>;
                <?php else : ?>
                background: transparent;
                color: <?php echo $bg_color; ?>;
                border: none;
                padding: <?php echo round( $sz['py'] / 2 ); ?>px 4px;
                <?php endif; ?>
            }
            <?php if ( $radius_hover_css !== '' ) : ?>.<?php echo $uid; ?> .olo-atc-btn{transition:<?php echo $btn_tr; ?>, border-radius 400ms cubic-bezier(.4,0,.2,1)}.<?php echo $uid; ?> .olo-atc-btn:hover{border-radius:<?php echo $radius_hover_css; ?> !important}<?php endif; ?>
            .<?php echo $uid; ?> .olo-atc-btn:hover {
                <?php if ( $btn_style === 'filled' ) : ?>
                background: <?php echo $hover_bg; ?>;
                color: <?php echo $hover_text; ?>;
                <?php elseif ( $btn_style === 'outline' ) : ?>
                background: <?php echo $bg_color; ?>;
                color: <?php echo $text_color; ?>;
                <?php else : ?>
                opacity: 0.8;
                <?php endif; ?>
            }
            .<?php echo $uid; ?> .olo-atc-qty-wrap {
                display: flex;
                align-items: center;
            }
            .<?php echo $uid; ?> .olo-atc-qty-input {
                width: 55px;
                height: <?php echo ( $sz['py'] * 2 + $sz['fs'] ); ?>px;
                text-align: center;
                border: 1px solid var(--olo-color-border, #E5E7EB);
                border-radius: <?php echo $radius; ?>;
                font-size: <?php echo $sz['fs']; ?>px;
                padding: 0 4px;
            }
            .<?php echo $uid; ?> .olo-atc-stepper-btn {
                width: <?php echo ( $sz['py'] * 2 + $sz['fs'] ); ?>px;
                height: <?php echo ( $sz['py'] * 2 + $sz['fs'] ); ?>px;
                display: flex;
                align-items: center;
                justify-content: center;
                border: 1px solid var(--olo-color-border, #E5E7EB);
                background: var(--olo-color-muted, #F3F4F6);
                color: var(--olo-color-text, #1f2937); /* senza, il nero predefinito del browser: illeggibile nei temi scuri */
                font-size: <?php echo $sz['fs']; ?>px;
                cursor: pointer;
            }
            .<?php echo $uid; ?> .olo-atc-var {
                flex: 1 1 100%;
                display: flex;
                flex-direction: column;
                gap: .875rem;
                margin-bottom: .25rem;
            }
            .<?php echo $uid; ?> .olo-atc-attr-nome {
                display: block;
                font-size: 13px;
                margin-bottom: .5rem;
                color: var(--olo-color-text-muted, #6b7280);
            }
            .<?php echo $uid; ?> .olo-atc-attr-nome strong { color: var(--olo-color-text, #111827); font-weight: 600; }
            .<?php echo $uid; ?> .olo-atc-opz { display: flex; flex-wrap: wrap; gap: .5rem; }
            .<?php echo $uid; ?> .olo-atc-o {
                min-width: 46px;
                height: 42px;
                padding: 0 .75rem;
                border: 1px solid var(--olo-color-border, #E5E7EB);
                border-radius: <?php echo $radius; ?>;
                background: transparent;
                color: var(--olo-color-text, #111827);
                font: inherit;
                font-size: 14px;
                cursor: pointer;
                transition: border-color 0.15s ease, background-color 0.15s ease, color 0.15s ease;
            }
            .<?php echo $uid; ?> .olo-atc-o:hover { border-color: <?php echo $bg_color; ?>; }
            .<?php echo $uid; ?> .olo-atc-o:focus-visible { outline: 2px solid <?php echo $bg_color; ?>; outline-offset: 2px; }
            .<?php echo $uid; ?> .olo-atc-o[aria-checked="true"] { background: <?php echo $bg_color; ?>; border-color: <?php echo $bg_color; ?>; color: <?php echo $text_color; ?>; }
            .<?php echo $uid; ?> .olo-atc-o.is-esaurita { text-decoration: line-through; opacity: 0.45; }
            .<?php echo $uid; ?> .olo-atc-var-info { margin: 0; font-size: 14px; min-height: 1.4em; color: var(--olo-color-text-muted, #6b7280); }
            .<?php echo $uid; ?> .olo-atc-btn[aria-disabled="true"] { opacity: 0.55; cursor: not-allowed; }
            .<?php echo $uid; ?> .olo-atc-stepper-val {
                width: 36px;
                text-align: center;
                font-size: <?php echo $sz['fs']; ?>px;
                border-top: 1px solid var(--olo-color-border, #E5E7EB);
                border-bottom: 1px solid var(--olo-color-border, #E5E7EB);
                height: <?php echo ( $sz['py'] * 2 + $sz['fs'] ); ?>px;
                line-height: <?php echo ( $sz['py'] * 2 + $sz['fs'] ); ?>px;
            }
        </style>
        <?php // phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        <?php
        // Un prodotto senza prezzo non si compra (opere su richiesta, pezzi su misura): prima il pulsante tentava
        // l'aggiunta con AJAX, WooCommerce la rifiutava e la pagina si ricaricava. Ora, con un link scelto, un
        // pulsante di richiesta che porta il nome del prodotto nel modulo (?prodotto=…, «Valore dall'indirizzo»
        // del campo del Form); senza link, niente pulsante.
        if ( ! $product->is_purchasable() ) :
            $link_rich = trim( (string) ( $s['link_senza_prezzo'] ?? '' ) );
            $param     = substr( (string) preg_replace( '/[^A-Za-z0-9_-]/', '', (string) ( $s['parametro_senza_prezzo'] ?? '' ) ), 0, 40 );
            if ( '' !== $link_rich && '' !== $param ) {
                $link_rich = add_query_arg( $param, rawurlencode( $product->get_name() ), $link_rich );
            }
            if ( '' === $link_rich ) {
                ob_end_clean();
                return '';
            }
            ?>
        <div class="<?php echo esc_attr( $uid ); ?>">
            <a href="<?php echo esc_url( $link_rich ); ?>" class="olo-atc-btn olo-atc-richiesta">
                <span><?php echo esc_html( (string) ( $s['testo_senza_prezzo'] ?? '' ) ?: olobuild_t( 'Richiedi informazioni' ) ); ?></span>
            </a>
        </div>
        <?php
            return ob_get_clean();
        endif;
        ?>
        <div class="<?php echo esc_attr( $uid ); ?>">
            <?php if ( $varianti ) : ?>
            <div class="olo-atc-var" data-olo-varianti="<?php echo esc_attr( wp_json_encode( $varianti ) ); ?>">
                <?php foreach ( $attributi as $chiave => $attr ) : ?>
                <div class="olo-atc-attr" data-attr="<?php echo esc_attr( $chiave ); ?>">
                    <span class="olo-atc-attr-nome"><?php echo esc_html( $attr['nome'] ); ?>: <strong data-scelta></strong></span>
                    <div class="olo-atc-opz" role="radiogroup" aria-label="<?php echo esc_attr( $attr['nome'] ); ?>">
                        <?php foreach ( $attr['voci'] as $slug => $etichetta ) : ?>
                        <button type="button" class="olo-atc-o" role="radio" aria-checked="false" data-val="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $etichetta ); ?></button>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endforeach; ?>
                <p class="olo-atc-var-info" data-info aria-live="polite"></p>
            </div>
            <?php endif; ?>
            <?php if ( ! empty( $s['show_quantity'] ) ) : ?>
            <div class="olo-atc-qty-wrap">
                <?php if ( $s['quantity_style'] === 'stepper' ) : ?>
                <button type="button" class="olo-atc-stepper-btn" data-dir="minus" aria-label="<?php echo esc_attr( olobuild_t( 'Diminuisci' ) ); ?>">-</button>
                <span class="olo-atc-stepper-val" data-qty-val>1</span>
                <button type="button" class="olo-atc-stepper-btn" data-dir="plus" aria-label="<?php echo esc_attr( olobuild_t( 'Aumenta' ) ); ?>">+</button>
                <input type="hidden" name="quantity" value="1" class="olo-atc-qty-hidden" />
                <?php else : ?>
                <input type="number" name="quantity" value="1" min="1" max="<?php echo esc_attr( $product->get_max_purchase_quantity() > 0 ? $product->get_max_purchase_quantity() : '' ); ?>" class="olo-atc-qty-input" />
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <?php if ( $varianti ) : ?>
                <a href="<?php echo esc_url( $product->get_permalink() ); ?>"
                   class="olo-atc-btn ajax_add_to_cart add_to_cart_button"
                   data-product_id=""
                   data-product_sku="<?php echo esc_attr( $product->get_sku() ); ?>"
                   data-quantity="1"
                   data-testo="<?php echo esc_attr( $btn_text ); ?>"
                   data-scegli="<?php echo esc_attr( olobuild_t( 'Scegli' ) . ': ' . implode( ', ', wp_list_pluck( $attributi, 'nome' ) ) ); ?>"
                   data-esaurita="<?php echo esc_attr( olobuild_t( 'Esaurita' ) ); ?>"
                   aria-disabled="true"
                >
                    <?php if ( ! empty( $s['show_icon'] ) ) : ?>
                    <?php echo $icon_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG markup from the hardcoded $icon_svgs map above ?>
                    <?php endif; ?>
                    <span data-etichetta><?php echo esc_html( olobuild_t( 'Scegli' ) . ': ' . implode( ', ', wp_list_pluck( $attributi, 'nome' ) ) ); ?></span>
                </a>
            <?php elseif ( $product->is_type( 'variable' ) ) : ?>
                <a href="<?php echo esc_url( $product->get_permalink() ); ?>" class="olo-atc-btn">
                    <?php if ( ! empty( $s['show_icon'] ) ) : ?>
                    <?php echo $icon_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG markup from the hardcoded $icon_svgs map above ?>
                    <?php endif; ?>
                    <span><?php echo esc_html( olobuild_t( 'Seleziona opzioni' ) ); ?></span>
                </a>
            <?php else : ?>
                <a href="<?php echo esc_url( $product->add_to_cart_url() ); ?>"
                   class="olo-atc-btn ajax_add_to_cart add_to_cart_button"
                   data-product_id="<?php echo absint( $product_id ); ?>"
                   data-product_sku="<?php echo esc_attr( $product->get_sku() ); ?>"
                   data-quantity="1"
                >
                    <?php if ( ! empty( $s['show_icon'] ) ) : ?>
                    <?php echo $icon_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG markup from the hardcoded $icon_svgs map above ?>
                    <?php endif; ?>
                    <span><?php echo $btn_text; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped via esc_html() at assignment above ?></span>
                </a>
            <?php endif; ?>
        </div>
        <?php if ( $varianti ) : ?>
        <script>
        (function(){
            /* Le varianti: scelta ogni opzione, il pulsante prende l'id della variante. Niente «e» logici negli script in linea. */
            var wrap = document.querySelector('.<?php echo $uid; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- internal 'olo-woo-atc-' . wp_rand() identifier ?>');
            if(!wrap){return}
            var box = wrap.querySelector('[data-olo-varianti]');
            var btn = wrap.querySelector('.olo-atc-btn');
            if(!box){return}
            if(!btn){return}
            var varianti = JSON.parse(box.getAttribute('data-olo-varianti') || '[]');
            var gruppi = box.querySelectorAll('[data-attr]');
            var info = box.querySelector('[data-info]');
            var etichetta = btn.querySelector('[data-etichetta]');
            var scelte = {};
            function combacia(v, chiave, valore){
                var a = v.a[chiave];
                if(a === ''){ return true; }
                if(a === undefined){ return true; }
                return a === valore;
            }
            function trova(sc){
                for(var i = 0; i < varianti.length; i++){
                    var v = varianti[i], tutte = true;
                    for(var k in sc){ if(!combacia(v, k, sc[k])){ tutte = false; } }
                    if(tutte){ return v; }
                }
                return null;
            }
            function disponibile(chiave, valore){
                var sc = {};
                for(var k in scelte){ if(k !== chiave){ sc[k] = scelte[k]; } }
                sc[chiave] = valore;
                for(var i = 0; i < varianti.length; i++){
                    var v = varianti[i];
                    if(!v.ok){ continue; }
                    var tutte = true;
                    for(var c in sc){ if(!combacia(v, c, sc[c])){ tutte = false; } }
                    if(tutte){ return true; }
                }
                return false;
            }
            function aggiorna(){
                gruppi.forEach(function(g){
                    var chiave = g.getAttribute('data-attr');
                    g.querySelectorAll('.olo-atc-o').forEach(function(o){
                        var ok = disponibile(chiave, o.getAttribute('data-val'));
                        o.classList.toggle('is-esaurita', !ok);
                    });
                });
                var tutte = Object.keys(scelte).length === gruppi.length;
                var v = tutte ? trova(scelte) : null;
                if(v){ if(v.ok){
                    btn.setAttribute('data-product_id', v.id);
                    btn.setAttribute('href', v.url);
                    btn.removeAttribute('aria-disabled');
                    if(etichetta){ etichetta.textContent = btn.getAttribute('data-testo'); }
                    if(info){ info.textContent = v.prezzo + (v.scorta ? ' · ' + v.scorta : ''); }
                    return;
                } }
                btn.setAttribute('data-product_id', '');
                btn.setAttribute('aria-disabled', 'true');
                if(etichetta){ etichetta.textContent = v ? btn.getAttribute('data-esaurita') : btn.getAttribute('data-scegli'); }
                if(info){ info.textContent = v ? (v.scorta || btn.getAttribute('data-esaurita')) : ''; }
            }
            gruppi.forEach(function(g){
                var chiave = g.getAttribute('data-attr');
                var mostra = g.querySelector('[data-scelta]');
                g.querySelectorAll('.olo-atc-o').forEach(function(o){
                    o.addEventListener('click', function(){
                        g.querySelectorAll('.olo-atc-o').forEach(function(x){ x.setAttribute('aria-checked', 'false'); });
                        o.setAttribute('aria-checked', 'true');
                        scelte[chiave] = o.getAttribute('data-val');
                        if(mostra){ mostra.textContent = o.textContent; }
                        aggiorna();
                    });
                });
            });
            /* Senza una variante scelta il clic non parte: niente aggiunta vuota né salto alla pagina. */
            btn.addEventListener('click', function(e){
                if(btn.getAttribute('aria-disabled') === 'true'){
                    e.preventDefault();
                    e.stopPropagation();
                    var primo = box.querySelector('.olo-atc-o');
                    if(primo){ primo.focus(); }
                }
            });
            aggiorna();
        })();
        </script>
        <?php endif; ?>
        <?php
        // Quantità JS — NO && in inline scripts! Anche la casella numerica: il numero scritto
        // non arrivava al pulsante (data-quantity restava 1) e il carrello ne riceveva sempre uno.
        if ( ! empty( $s['show_quantity'] ) ) :
        ?>
        <script>
        (function(){
            var wrap = document.querySelector('.<?php echo $uid; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- internal 'olo-woo-atc-' . wp_rand() identifier ?>');
            if(!wrap){return}
            var btns = wrap.querySelectorAll('.olo-atc-stepper-btn');
            var valEl = wrap.querySelector('[data-qty-val]');
            var hidden = wrap.querySelector('.olo-atc-qty-hidden');
            var atcBtn = wrap.querySelector('.olo-atc-btn');
            var numero = wrap.querySelector('.olo-atc-qty-input');
            if(numero){
                numero.addEventListener('input', function(){
                    var q = parseInt(numero.value, 10);
                    if(!(q > 0)){ q = 1; }
                    if(atcBtn){ atcBtn.setAttribute('data-quantity', q); }
                });
            }
            btns.forEach(function(btn){
                btn.addEventListener('click', function(){
                    var dir = btn.getAttribute('data-dir');
                    var cur = parseInt(valEl.textContent) || 1;
                    if(dir === 'plus'){
                        cur++;
                    } else {
                        if(cur > 1){ cur--; }
                    }
                    valEl.textContent = cur;
                    if(hidden){ hidden.value = cur; }
                    if(atcBtn){ atcBtn.setAttribute('data-quantity', cur); }
                });
            });
        })();
        </script>
        <?php
        endif;

                // Border system
        $border_css        = $this->build_border_css( $s['border'] ?? [] );
        $border_hover_css  = $this->build_border_hover_css( ".{$uid}", $s['border'] ?? [], $s['border_hover'] ?? [], intval( $s['border_hover_duration'] ?? 300 ) );
        $border_effect_css = $this->build_border_effect_css( ".{$uid}", $s['border'] ?? [], $s );
        if ( $border_css || $border_hover_css || $border_effect_css ) {
            echo '<style>';
            if ( $border_css ) echo ".{$uid}{{$border_css}}"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS generated by Olobuild_Tile_Base::build_border_css() from sanitized border settings; $uid is internally generated
            echo $border_hover_css . $border_effect_css . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS generated by Olobuild_Tile_Base border helpers from sanitized border settings
        }
        return ob_get_clean();
    }
}
