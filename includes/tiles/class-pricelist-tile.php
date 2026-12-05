<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Olobuild_Pricelist_Tile extends Olobuild_Tile_Base {

    protected $type     = 'pricelist';
    protected $name     = 'Lista prezzi';
    protected $icon     = 'dashicons-list-view';
    protected $category = 'marketing';
    protected $defaults = [
        'items' => [
            [ 'title' => 'Bruschetta', 'description' => 'Pomodoro fresco, basilico e olio EVO', 'price' => '€8', 'image_url' => '', 'highlighted' => false, 'badge' => '' ],
            [ 'title' => 'Risotto ai funghi porcini', 'description' => 'Riso Carnaroli mantecato con porcini freschi', 'price' => '€14', 'image_url' => '', 'highlighted' => false, 'badge' => '' ],
            [ 'title' => 'Tiramisù', 'description' => 'Mascarpone, savoiardi e caffè espresso', 'price' => '€7', 'image_url' => '', 'highlighted' => false, 'badge' => 'Consigliato' ],
        ],
        'separator_style'      => 'dotted',
        'separator_color'      => '',
        'title_color'          => '',
        'price_color'          => '',
        'description_color'    => '',
        'image_size'           => '60',
        'image_border_radius'  => '8',
        'image_object_position' => 'center center',
        'show_image'           => true,
        'price_position'       => 'right',
        'highlighted_bg'       => '',
        'badge_bg'             => '',
        'badge_color'          => '',
        'badge_border_color'   => '',
        'badge_border_width'   => '0',
        'badge_border_style'   => 'solid',
        'badge_border_radius'  => '6',
        'gap'                  => '12',
        'padding'              => '14',
        'card_bg'              => '',
        'card_border_radius'   => '12',
        'card_border_color'    => '',
        'hover_lift'           => true,
        // Dimensioni dei testi (popover Tipografia): '' = misura di sempre.
        'title_size'           => '',
        'description_size'     => '',
        'price_size'           => '',
        'badge_size'           => '',
            'border'                  => [],
        'border_hover'            => [],
        'border_hover_duration'   => 300,
        'border_effect'           => 'none',
        'border_effect_intensity' => 'medium',
        'border_effect_color2'    => '',
        'border_effect_angle'     => 135,
        'border_effect_speed'     => 4,
    ];

    public function get_controls() { return []; }

    public function render( $settings ) {
        $s     = wp_parse_args( $settings, $this->defaults );
        $items = $this->parse_items( $s['items'] );

        if ( empty( $items ) ) {
            return '';
        }

        $uid = 'olo-pl-' . wp_rand( 10000, 99999 );

        $sep_style   = in_array( $s['separator_style'], [ 'dotted', 'dashed', 'solid', 'none' ] ) ? $s['separator_style'] : 'dotted';
        $sep_color   = $this->safe_color_css( $s['separator_color'] ) ?: 'rgba(0, 0, 0, 0.06)';
        $title_clr   = $this->safe_color_css( $s['title_color'] ) ?: 'var(--olo-color-text, #1a1a1a)';
        $price_clr   = $this->safe_color_css( $s['price_color'] ) ?: 'var(--olo-color-primary, #e1474f)';
        $desc_clr    = $this->safe_color_css( $s['description_color'] ) ?: 'var(--olo-color-text-muted, #888)';
        $img_size    = intval( $s['image_size'] ) ?: 60;
        $img_radius  = Olobuild_Tile_Utils::border_radius( $s['image_border_radius'] ?? 0 );
        $img_radius_hover_css = Olobuild_Tile_Utils::radius_force_css( $s['image_border_radius_hover'] ?? null );
        $obj_pos     = trim( (string) ( $s['image_object_position'] ?? 'center center' ) );
        if ( $obj_pos === '' ) { $obj_pos = 'center center'; }
        $show_image  = filter_var( $s['show_image'], FILTER_VALIDATE_BOOLEAN );
        $price_pos   = $s['price_position'] ?: 'right';
        $hl_bg       = $this->safe_color_css( $s['highlighted_bg'] ) ?: 'color-mix(in srgb, var(--olo-color-primary, #e1474f) 6%, transparent)';
        $badge_bg    = $this->safe_color_css( $s['badge_bg'] ) ?: 'var(--olo-color-primary, #e1474f)';
        $badge_clr   = $this->safe_color_css( $s['badge_color'] ) ?: 'var(--olo-color-on-primary, #ffffff)';
        $badge_bw    = intval( $s['badge_border_width'] );
        $badge_bs    = in_array( $s['badge_border_style'], [ 'solid', 'dashed', 'dotted' ] ) ? $s['badge_border_style'] : 'solid';
        $badge_bc    = $this->safe_color_css( $s['badge_border_color'] ) ?: 'var(--olo-color-primary, #e1474f)';
        $badge_border_decl = Olobuild_Tile_Utils::border_css(
            $s['badge_border'] ?? null,
            [ 'width' => $badge_bw, 'style' => $badge_bs, 'color' => $badge_bc ]
        );
        $badge_br    = Olobuild_Tile_Utils::radius_int( $s['badge_border_radius'] ?? 6 );
        $gap         = intval( $s['gap'] ) ?: 12;
        $padding_sides = Olobuild_Tile_Utils::spacing_sides( $s['tile_padding'] ?? $s['padding'] ?? 14, [], [ 14, 14, 14, 14 ] );
        $padding       = Olobuild_Tile_Utils::sides_css( $padding_sides );
        $padding_x     = (int) $padding_sides['left'] . 'px';
        $card_bg     = $this->safe_color_css( $s['card_bg'] ?? '' ) ?: 'color-mix(in srgb, var(--olo-color-background, #ffffff) 80%, transparent)'; // il fondo del tema: col bianco fisso, nei temi scuri il testo chiaro non si leggeva (5/12/2026)
        $card_radius = Olobuild_Tile_Utils::radius_int( $s['card_border_radius'] ?? 12 );
        $card_radius_h = Olobuild_Tile_Utils::radius_hover( $s, 'card_border_radius_hover' );
        $card_border = Olobuild_Tile_Utils::border_color( $s['card_border_color'] ?? null, 'rgba(0, 0, 0, 0.06)' );
        $hover_lift  = filter_var( $s['hover_lift'] ?? true, FILTER_VALIDATE_BOOLEAN );
        // Voce «In evidenza»: il filo è sempre il primario (20%, 35% al passaggio), qualunque sia
        // lo «Sfondo evidenziato». Prima, con uno sfondo scelto, il bordo prendeva il colore dello
        // sfondo e spariva dentro la card: scegliere lo sfondo toglieva l'evidenza.
        // Bordo al passaggio: quello della card spinto verso il colore dei titoli (segue il
        // tema anche sulle scene scure). Era un grigio fisso rgba(0,0,0,.12).
        $hover_border = 'color-mix(in srgb, ' . $card_border . ', ' . $title_clr . ' 18%)';

        // Dimensioni dei testi: i valori di sempre se il popover Tipografia non ne ha una.
        // Carattere di nomi e prezzi (Tipografia «Nome» e «Prezzo»): vuoto = quello del sito.
        $ff_title = $this->resolve_font_family( $s['title_font'] ?? '' );
        $ff_price = $this->resolve_font_family( $s['price_font'] ?? '' );
        $fs_title = absint( $s['title_size'] ?? 0 );
        $fs_desc  = absint( $s['description_size'] ?? 0 );
        $fs_price = absint( $s['price_size'] ?? 0 );
        // Badge: 11 px di partenza (erano 9, sotto la soglia di lettura per un'etichetta in maiuscolo).
        $fs_badge = absint( $s['badge_size'] ?? 0 ) ?: 11;

        // Colonna delle foto solo se almeno una voce ne ha una: le voci senza foto mostravano
        // un quadrato grigio vuoto. Con foto miste resta uno spazio trasparente (allineamento).
        $any_img = false;
        if ( $show_image ) {
            foreach ( $items as $it ) {
                if ( ! empty( $it['image_url'] ) ) { $any_img = true; break; }
            }
        }

        ob_start();
        // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- inline CSS below is built exclusively from values sanitized above (safe_color_css/intval/whitelists/Olobuild_Tile_Utils helpers; $uid is internal).
        ?>
        <style>
            .<?php echo $uid; ?> {
                display: flex;
                flex-direction: column;
                gap: <?php echo (int) $gap; ?>px;
            }
            .<?php echo $uid; ?> .olo-pl-card {
                display: flex;
                align-items: center;
                gap: 14px;
                padding: <?php echo $padding; ?>;
                border-radius: <?php echo (int) $card_radius; ?>px;
                background: <?php echo $card_bg; ?>;
                <?php echo esc_attr( Olobuild_Tile_Utils::border_css( $s['card_border_color'] ?? null, [ 'width' => 1, 'color' => $card_border ] ) ); ?>
                transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease<?php if ( $card_radius_h ) echo ', ' . $card_radius_h['transition']; ?>;
                position: relative;
                overflow: hidden;
            }
            <?php if ( $card_radius_h ) : ?>.<?php echo $uid; ?> .olo-pl-card:hover { border-radius: <?php echo $card_radius_h['css']; ?> !important; }<?php endif; ?>
            <?php if ( $hover_lift ) : ?>
            .<?php echo $uid; ?> .olo-pl-card:hover {
                transform: translateY(-2px);
                box-shadow: 0 6px 20px rgba(0, 0, 0, 0.06);
                border-color: <?php echo $hover_border; ?>;
            }
            <?php endif; ?>
            .<?php echo $uid; ?> .olo-pl-card--hl {
                background: <?php echo $hl_bg; ?>;
                border-color: color-mix(in srgb, var(--olo-color-primary, #e1474f) 20%, transparent);
            }
            <?php if ( $hover_lift ) : ?>
            .<?php echo $uid; ?> .olo-pl-card--hl:hover {
                border-color: color-mix(in srgb, var(--olo-color-primary, #e1474f) 35%, transparent);
            }
            <?php endif; ?>
            <?php if ( $any_img ) : ?>
            .<?php echo $uid; ?> .olo-pl-img {
                width: <?php echo (int) $img_size; ?>px;
                height: <?php echo (int) $img_size; ?>px;
                border-radius: <?php echo $img_radius; ?>;
                overflow: hidden;
                flex-shrink: 0;
                background: rgba(0, 0, 0, 0.03);
            }
            .<?php echo $uid; ?> .olo-pl-img--vuota { background: transparent; }
            <?php if ( $img_radius_hover_css !== '' ) : ?>.<?php echo $uid; ?> .olo-pl-img{transition:border-radius 400ms cubic-bezier(.4,0,.2,1)}.<?php echo $uid; ?> .olo-pl-img:hover{border-radius:<?php echo $img_radius_hover_css; ?> !important}<?php endif; ?>
            .<?php echo $uid; ?> .olo-pl-img img {
                width: 100%;
                height: 100%;
                object-fit: cover;
                object-position: <?php echo esc_attr( $obj_pos ); ?>;
                display: block;
            }
            <?php endif; ?>
            .<?php echo $uid; ?> .olo-pl-body {
                flex: 1;
                min-width: 0;
            }
            .<?php echo $uid; ?> .olo-pl-top {
                display: flex;
                align-items: flex-start;
                justify-content: space-between;
                gap: 12px;
            }
            .<?php echo $uid; ?> .olo-pl-title {
                <?php if ( $ff_title !== '' && $ff_title !== 'inherit' ) : ?>font-family: <?php echo $ff_title; ?>;<?php endif; ?>
                font-weight: 600;
                font-size: <?php echo $fs_title ?: 15; ?>px;
                color: <?php echo $title_clr; ?>;
                display: inline;
                letter-spacing: -0.01em;
            }
            .<?php echo $uid; ?> .olo-pl-desc {
                font-size: <?php echo $fs_desc ?: 13; ?>px;
                color: <?php echo $desc_clr; ?>;
                margin-top: 4px;
                line-height: 1.5;
            }
            .<?php echo $uid; ?> .olo-pl-badge {
                display: inline-flex;
                align-items: center;
                background: <?php echo $badge_bg; ?>;
                color: <?php echo $badge_clr; ?>;
                font-size: <?php echo (int) $fs_badge; ?>px;
                font-weight: 700;
                padding: 3px 7px;
                border-radius: <?php echo (int) $badge_br; ?>px;
                text-transform: uppercase;
                margin-left: 8px;
                vertical-align: middle;
                line-height: 1;
                letter-spacing: 0.04em;
                <?php if ( $badge_bw > 0 ) : ?>
                <?php echo esc_attr( $badge_border_decl ); ?>
                <?php endif; ?>
            }
            <?php // Raggio badge in hover: il badge sta dentro la card e cambia quando si passa sulla card. ?>
            <?php echo Olobuild_Tile_Utils::radius_hover_rules( ".{$uid} .olo-pl-badge", $s, 'badge_border_radius_hover', '', ".{$uid} .olo-pl-card:hover .olo-pl-badge" ); ?>
            .<?php echo $uid; ?> .olo-pl-price {
                <?php if ( $ff_price !== '' && $ff_price !== 'inherit' ) : ?>font-family: <?php echo $ff_price; ?>;<?php endif; ?>
                color: <?php echo $price_clr; ?>;
                font-weight: 700;
                font-size: <?php echo $fs_price ?: 17; ?>px;
                white-space: nowrap;
                flex-shrink: 0;
                letter-spacing: -0.02em;
            }
            .<?php echo $uid; ?> .olo-pl-price--below {
                font-size: <?php echo $fs_price ?: 15; ?>px;
                margin-top: 6px;
            }
            <?php if ( $sep_style !== 'none' ) : ?>
            .<?php echo $uid; ?> .olo-pl-sep {
                position: absolute;
                bottom: 0;
                left: <?php echo esc_attr( $padding_x ); ?>;
                right: <?php echo esc_attr( $padding_x ); ?>;
                border-bottom: 1px <?php echo $sep_style; ?> <?php echo $sep_color; ?>;
                pointer-events: none;
            }
            .<?php echo $uid; ?> .olo-pl-card:last-child .olo-pl-sep {
                display: none;
            }
            <?php endif; ?>
            @media (max-width: 480px) {
                .<?php echo $uid; ?> .olo-pl-top {
                    flex-direction: column;
                    gap: 4px;
                }
                .<?php echo $uid; ?> .olo-pl-card {
                    flex-wrap: wrap;
                }
            }
            <?php
            // Il disegno che uno stile ha e che non è un valore (16 nov 2026): prima «Vetro», «Neon», «Adesivo» e
            // «Inclinato in 3D» erano solo colori, e «Aurora» una sfumatura in esadecimale che il renderer scartava.
            $pl_preset = sanitize_key( $s['preset'] ?? '' );
            if ( 'gradient-aurora' === $pl_preset && '' === $this->safe_color_css( $s['bg_color'] ?? '' ) ) : ?>
            .<?php echo $uid; ?> { background: linear-gradient(140deg, var(--olo-color-primary, #e1474f), color-mix(in srgb, var(--olo-color-primary, #e1474f) 45%, var(--olo-color-accent, #f59e0b))); border-radius: 1rem; padding: 1.1rem; }
            <?php elseif ( 'glass-frosted' === $pl_preset ) : ?>
            .<?php echo $uid; ?> .olo-pl-card { -webkit-backdrop-filter: blur(12px) saturate(140%); backdrop-filter: blur(12px) saturate(140%); box-shadow: inset 0 0 0 1px color-mix(in srgb, var(--olo-color-light, #fff) 30%, transparent); }
            <?php elseif ( 'neon-glow' === $pl_preset ) : ?>
            .<?php echo $uid; ?> .olo-pl-card { box-shadow: inset 0 0 0 1px color-mix(in srgb, var(--olo-color-accent) 45%, transparent), 0 0 22px color-mix(in srgb, var(--olo-color-accent) 18%, transparent); }
            .<?php echo $uid; ?> .olo-pl-price { text-shadow: 0 0 12px color-mix(in srgb, currentColor 60%, transparent); }
            <?php elseif ( 'sticker-fun' === $pl_preset ) : ?>
            .<?php echo $uid; ?> .olo-pl-card { border: 2px solid var(--olo-color-text, #1f2937) !important; box-shadow: 4px 4px 0 var(--olo-color-text, #1f2937); }
            <?php elseif ( 'retro-terminal' === $pl_preset ) : ?>
            .<?php echo $uid; ?> .olo-pl-desc { font-family: var(--olo-font-family-mono, ui-monospace, Menlo, Consolas, monospace); }
            <?php elseif ( 'tilt-3d' === $pl_preset ) : ?>
            .<?php echo $uid; ?> .olo-pl-card { transform: rotate(-0.7deg); transition: transform .35s cubic-bezier(.2,.7,.3,1); }
            .<?php echo $uid; ?> .olo-pl-card:nth-child(even) { transform: rotate(0.6deg); }
            .<?php echo $uid; ?> .olo-pl-card:hover { transform: rotate(0deg) translateY(-2px); }
            @media (prefers-reduced-motion: reduce) { .<?php echo $uid; ?> .olo-pl-card { transition: none; } }
            <?php endif; ?>
        </style>
<?php // phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        <div class="olo-pricelist <?php echo esc_attr( $uid ); ?>">
            <?php foreach ( $items as $item ) :
                $highlighted = filter_var( $item['highlighted'], FILTER_VALIDATE_BOOLEAN );
                $hl_class    = $highlighted ? ' olo-pl-card--hl' : '';
            ?>
            <div class="olo-pl-card<?php echo $hl_class; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed class literal from boolean ternary above ?>">
                <?php if ( $any_img ) : ?>
                    <?php if ( ! empty( $item['image_url'] ) ) : ?>
                <div class="olo-pl-img">
                        <img src="<?php echo esc_url( $item['image_url'] ); ?>" alt="<?php echo esc_attr( $item['title'] ); ?>" loading="lazy" />
                </div>
                    <?php else : ?>
                <div class="olo-pl-img olo-pl-img--vuota" aria-hidden="true"></div>
                    <?php endif; ?>
                <?php endif; ?>

                <div class="olo-pl-body">
                    <div class="olo-pl-top">
                        <div class="olo-pl-info">
                            <?php list( $plt_cls, $plt_data ) = $this->tfx_attrs( $s, "title", $item["title"] ); ?><span class="olo-pl-title<?php echo $plt_cls; ?>"<?php echo $plt_data; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- class/data attrs generated and escaped by Olobuild_Text_Effects helpers ?>><?php echo esc_html( $item["title"] ); ?></span>
                            <?php if ( ! empty( $item['badge'] ) ) : ?>
                                <span class="olo-pl-badge"><?php echo esc_html( $item['badge'] ); ?></span>
                            <?php endif; ?>
                        </div>
                        <?php if ( $price_pos === 'right' ) : ?>
                            <div class="olo-pl-price"><?php echo esc_html( $item['price'] ); ?></div>
                        <?php endif; ?>
                    </div>
                    <?php if ( ! empty( $item['description'] ) ) : ?>
                    <?php list( $pld_cls, $pld_data ) = $this->tfx_attrs( $s, "description", $item["description"] ); ?><div class="olo-pl-desc<?php echo $pld_cls; ?>"<?php echo $pld_data; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- class/data attrs generated and escaped by Olobuild_Text_Effects helpers ?>><?php echo esc_html( $item["description"] ); ?></div>
                    <?php endif; ?>
                    <?php if ( $price_pos === 'below' ) : ?>
                    <div class="olo-pl-price olo-pl-price--below"><?php echo esc_html( $item['price'] ); ?></div>
                    <?php endif; ?>
                </div>

                <?php if ( $sep_style !== 'none' ) : ?>
                <div class="olo-pl-sep"></div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
        <?php
        $tfx_css = $this->tfx_css( $s, '.' . $uid );
        if ( $tfx_css ) echo '<style>' . $tfx_css . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS generated by Olobuild_Text_Effects::css() from fixed effect definitions
        $this->tfx_print_script();
                // Border system
        $border_css        = $this->build_border_css( $s['border'] ?? [] );
        $border_hover_css  = $this->build_border_hover_css( ".{$uid}", $s['border'] ?? [], $s['border_hover'] ?? [], intval( $s['border_hover_duration'] ?? 300 ) );
        $border_effect_css = $this->build_border_effect_css( ".{$uid}", $s['border'] ?? [], $s );
        if ( $border_css || $border_hover_css || $border_effect_css ) {
            echo '<style>';
            if ( $border_css ) echo ".{$uid}{{$border_css}}"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS built by Olobuild_Tile_Base::build_border_css() from sanitized border settings
            echo $border_hover_css . $border_effect_css . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS built by Olobuild_Tile_Base border helpers from sanitized border settings
        }
        return ob_get_clean();
    }

    private function parse_items( $raw ) {
        if ( ! is_array( $raw ) ) {
            return [];
        }
        $items = [];
        foreach ( $raw as $item ) {
            if ( is_array( $item ) ) {
                $items[] = [
                    'title'       => $item['title'] ?? '',
                    'description' => $item['description'] ?? '',
                    'price'       => $item['price'] ?? '',
                    'image_url'   => $item['image_url'] ?? '',
                    'highlighted' => $item['highlighted'] ?? false,
                    'badge'       => $item['badge'] ?? '',
                ];
            }
        }
        return $items;
    }
}
