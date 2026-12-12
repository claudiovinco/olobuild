<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Olobuild_Icon_Tile extends Olobuild_Tile_Base {

    protected $type     = 'icon';
    protected $name     = 'Icona';
    protected $icon     = 'dashicons-star-filled';
    protected $category = 'essential';
    protected $defaults = [
        'icon'            => 'star',
        'size'            => 40,
        'color'           => '',
        'view'            => 'default',
        'bg_color'        => '',
        'bg_shape'        => 'circle',
        'padding'         => '20',
        'hover_animation' => 'none',
        'rotation'        => '0',
        'link_url'        => '',
        'link_target'     => '_self',
        'link_label'      => '',
        'alignment'       => 'center',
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
            [ 'key' => 'icon',        'type' => 'text',   'label' => 'Icon Name (UIkit)' ],
            [ 'key' => 'size',        'type' => 'range',  'label' => 'Size (px)', 'min' => 16, 'max' => 120, 'step' => 4 ],
            [ 'key' => 'color',       'type' => 'color',  'label' => 'Color' ],
            [ 'key' => 'link_url',    'type' => 'text',   'label' => 'Link URL' ],
            [ 'key' => 'link_target', 'type' => 'select', 'label' => 'Link Target', 'options' => [
                '_self'  => 'Same Window',
                '_blank' => 'New Window',
            ]],
        ];
    }

    public function render( $settings, $style = [] ) {
        $s = wp_parse_args( $settings, $this->defaults );

        $icon_name = esc_attr( $s['icon'] );
        $size      = absint( $s['size'] );
        $ratio     = $size > 0 ? round( $size / 20, 2 ) : 2;
        $color     = ! empty( $s['color'] ) ? $this->safe_color_css( $s['color'] ) : '';
        $target    = $s['link_target'] === '_blank' ? ' target="_blank" rel="noopener"' : '';

        // Nome accessibile per il link icona-only (4.1.2): usa l'etichetta
        // esplicita se fornita, altrimenti ricade sul nome icona.
        $link_label = trim( (string) ( $s['link_label'] ?? '' ) );
        if ( '' === $link_label ) {
            $link_label = (string) ( $s['icon'] ?? '' );
        }
        $aria_attr = '' !== $link_label ? ' aria-label="' . esc_attr( $link_label ) . '"' : '';

        /* --- wrapper styling --- */
        $view   = $s['view'] ?? 'default';
        $bg_clr = $this->safe_color_css( $s['bg_color'] ) ?: 'var(--olo-color-primary, #e1474f)';
        $shape  = $s['bg_shape'] ?? 'circle';
        $pad = Olobuild_Tile_Utils::spacing_css( $s['tile_padding'] ?? $s['padding'] ?? 16, 16 );
        $rot    = intval( $s['rotation'] ?? 0 );
        $anim   = $s['hover_animation'] ?? 'none';

        // Colore icona token-first (allineato al builder): su sfondo pieno contrasta
        // col primario, altrimenti usa il primario brand. Era ereditato/grigio.
        if ( ! $color ) {
            $color = ( $view === 'stacked' ) ? 'var(--olo-color-on-primary, #ffffff)' : 'var(--olo-color-primary, #e1474f)';
        }

        $radius = $shape === 'circle' ? '50%' : ( $shape === 'rounded' ? '14px' : '0' );
        // Color sul wrapper: propaga via currentColor sia agli SVG Lucide
        // (stroke="currentColor") sia ai <span uk-icon> UIkit.
        $wrapper_style = 'display:inline-flex;align-items:center;justify-content:center;';
        if ( $color ) {
            $wrapper_style .= "color:{$color};";
        }
        if ( $rot !== 0 ) {
            $wrapper_style .= "transform:rotate({$rot}deg);";
        }
        // spacing_css() restituisce già l'unità: con un «px» in più la dichiarazione era «16pxpx», il
        // browser la scartava e le viste «Con sfondo» e «Cornice» stavano strette attorno all'icona.
        if ( $view === 'stacked' ) {
            $wrapper_style .= "background:{$bg_clr};padding:{$pad};border-radius:{$radius};";
        } elseif ( $view === 'framed' ) {
            $wrapper_style .= "border:2px solid {$bg_clr};padding:{$pad};border-radius:{$radius};";
        }
        $wrapper_style .= 'transition:transform 0.3s ease;';

        /* --- hover animation --- */
        $uid = 'olo-icon-' . wp_rand( 10000, 99999 );
        // Sfondo del tab Stile disegnato sull'icona (il contenitore resta trasparente).
        $sfondo = $this->sfondo_elemento( $style, $uid );
        $anim_css = '';
        if ( $anim !== 'none' ) {
            $hover_transform = '';
            switch ( $anim ) {
                case 'grow':
                    $hover_transform = 'transform:scale(1.2);';
                    break;
                case 'shake':
                    $anim_css = "@keyframes olo-shake{0%,100%{transform:translateX(0)}25%{transform:translateX(-4px)}75%{transform:translateX(4px)}}.{$uid}:hover .olo-icon-wrap{animation:olo-shake 0.5s ease;}";
                    break;
                case 'bounce':
                    $anim_css = "@keyframes olo-bounce{0%,100%{transform:translateY(0)}50%{transform:translateY(-8px)}}.{$uid}:hover .olo-icon-wrap{animation:olo-bounce 0.6s ease;}";
                    break;
                case 'spin':
                    $anim_css = "@keyframes olo-spin{from{transform:rotate(0deg)}to{transform:rotate(360deg)}}.{$uid}:hover .olo-icon-wrap{animation:olo-spin 0.8s ease;}";
                    break;
                case 'pulse':
                    $anim_css = "@keyframes olo-pulse{0%,100%{transform:scale(1)}50%{transform:scale(1.15)}}.{$uid}:hover .olo-icon-wrap{animation:olo-pulse 1s ease infinite;}";
                    break;
            }
            if ( $hover_transform ) {
                $anim_css = ".{$uid}:hover .olo-icon-wrap{{$hover_transform}}";
            }
        }

        // Allineamento nella colonna (1.4.1530): prima l'icona era sempre centrata, e un'icona sotto un titolo
        // allineato a sinistra restava in mezzo. Le classi uk-text-* di UIkit sono !important: anche per dispositivo.
        $align       = in_array( $s['alignment'], [ 'left', 'center', 'right' ], true ) ? $s['alignment'] : 'center';
        $align_class = 'uk-text-' . $align;
        $anim_css   .= $this->css_per_dispositivo( $s, 'alignment', '.olo-icon.' . $uid, function ( $v ) {
            return in_array( $v, [ 'left', 'center', 'right' ], true ) ? 'text-align:' . $v . ' !important' : '';
        } );

        ob_start();
        if ( $anim_css ) {
            echo '<style>' . $anim_css . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- keyframe CSS from fixed literals scoped to the internally generated $uid
        }
        ?>
        <div class="olo-icon <?php echo esc_attr( $align_class . ' ' . $uid ); ?>">
            <span class="olo-icon-wrap" style="<?php echo $wrapper_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- inline CSS assembled above from safe_color_css() whitelisted colours, intval()'d rotation, Olobuild_Tile_Utils::spacing_css() integer padding and fixed shape literals ?><?php echo $sfondo['has'] ? ';' . esc_attr( $sfondo['css_con_livelli'] ) : ''; ?>">
            <?php echo $sfondo['markup']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- background layers built by sfondo_elemento() from Olobuild_CSS_Builder::get_bg_html_markup() (esc_url/esc_attr inside) and a safe_color_css()-whitelisted overlay ?>
            <?php if ( ! empty( $s['link_url'] ) ) : ?>
                <a href="<?php echo esc_url( $s['link_url'] ); ?>" style="color:inherit"<?php echo $target; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed ' target="_blank" rel="noopener"' literal from the ternary above ?><?php echo $aria_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- aria-label assembled above with esc_attr() on the accessible name ?>>
                    <?php echo $this->render_icon_html( $icon_name, floatval( $ratio ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon markup built by Olobuild_Tile_Base::render_icon_html() with esc_attr()/sanitized SVG internally ?>
                </a>
            <?php else : ?>
                <?php echo $this->render_icon_html( $icon_name, floatval( $ratio ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon markup built by Olobuild_Tile_Base::render_icon_html() with esc_attr()/sanitized SVG internally ?>
            <?php endif; ?>
            </span>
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
