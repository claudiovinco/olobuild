<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Olobuild_MegaMenu_Tile extends Olobuild_Tile_Base {

    protected $type     = 'megamenu';
    protected $name     = 'Mega Menu';
    protected $icon     = 'dashicons-menu-alt3';
    protected $category = 'navigation';
    protected $defaults = [
        // Menu
        'menu_id'            => 0,
        // Panel templates mapping { "menu_item_id": template_id }
        'panel_templates'    => [],
        // Logo
        'logo_image'         => '',
        'logo_text'          => '',
        'logo_text_with_image' => false,
        'logo_dot'           => false,
        'logo_dot_color'     => '',
        'logo_dot_position'  => 'before',
        'logo_text_color'    => '',
        'logo_text_size'     => '19',
        // Carattere, peso, maiuscolo e spaziatura del nome: vuoti = titoli del tema, 700, -0.02em.
        'logo_text_font'      => '',
        'logo_text_weight'    => '',
        'logo_text_transform' => '',
        'logo_text_spacing'   => '',
        'logo_crest'         => '',
        'logo_crest_bg'      => '',
        'logo_crest_color'   => '',
        'logo_mark'          => '',
        'logo_mark_color'    => '',
        'logo_mark_size'     => 24,
        'logo_mark_stroke'   => 2,
        'logo_mark_bg'       => '',
        'logo_mark_shape'    => 'circle',
        'nav_phone'          => '',
        'nav_phone_url'      => '',
        'nav_phone_color'    => '',
        'logo_width'         => '140',
        'logo_min_height'    => '0',
        'logo_position'      => 'left',
        'logo_gap'           => '4',
        'logo_link'          => '',
        'logo_sticky'        => '',
        // Navbar
        'layout'             => 'left',
        'nav_bg'             => '',
        'nav_height'         => '0',
        'text_color'         => '',
        'hover_color'        => '',
        'active_color'       => '',
        'font_size'          => '15',
        'font_weight'        => 'normal',
        'text_transform'     => 'none',
        'letter_spacing'     => '0',
        'item_gap'           => '15',
        // Bar Spacing
        'bar_width'          => 'full',
        'bar_padding'        => [ 'top' => 16, 'right' => 16, 'bottom' => 16, 'left' => 16 ],
        'bar_gap'            => '20',
        'logo_margin_right'  => [ 'top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0 ],
        // Hover Effects
        'hover_effect'       => 'none',
        'hover_effect_color' => '',
        'hover_effect_height'=> '2',
        'hover_effect_padding'=> [ 'top' => 8, 'right' => 8, 'bottom' => 8, 'left' => 8 ],
        // Mega Panel
        'mega_mode'          => 'auto',
        'panel_width'        => 'container',
        'panel_columns'      => '4',
        'panel_bg'           => '#FFFFFF',
        'panel_shadow'       => 'md',
        'panel_radius'       => [ 'tl' => 8, 'tr' => 8, 'br' => 8, 'bl' => 8 ],
        'panel_padding'      => [ 'top' => 32, 'right' => 32, 'bottom' => 32, 'left' => 32 ],
        'panel_border_top'   => '3',
        'panel_border_color' => '',
        'panel_animation'    => 'fade',
        'panel_max_width'    => '900',
        'panel_offset_top'   => '0',
        'panel_origin'       => 'nav',
        'panel_size'         => 'auto',
        'panel_open_animation' => 'fade',
        'show_dividers'      => false,
        // Panel Typography
        'heading_color'      => '',
        'heading_size'       => '14',
        'heading_weight'     => '600',
        'heading_transform'  => 'uppercase',
        'link_color'         => '',
        'link_hover_color'   => '',
        'link_size'          => '14',
        'link_spacing'       => '8',
        'show_descriptions'  => false,
        'desc_color'         => '',
        // Buttons
        'button_mode'        => 'none',
        'btn_bg'             => '',
        'btn_color'          => '',
        'btn_radius'         => [ 'tl' => 6, 'tr' => 6, 'br' => 6, 'bl' => 6 ],
        'btn_hover_bg'       => '',
        // NB: 'btn_padding' (unificato, 4 lati) NON va nei default: se assente il
        // render lo ricompone dai legacy btn_padding_v/h (template già salvati).
        'btn_padding_v'      => [ 'top' => 8, 'right' => 0, 'bottom' => 8, 'left' => 0 ],
        'btn_padding_h'      => [ 'top' => 0, 'right' => 20, 'bottom' => 0, 'left' => 20 ],
        'btn_margin_left'    => [ 'top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0 ],
        'btn_margin_right'   => [ 'top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0 ],
        'btn_border_width'   => '0',
        'btn_border_color'   => '',
        'btn_font_size'      => '0',
        'btn_font_weight'    => '600',
        'btn_transform'      => 'none',
        'btn_letter_spacing' => '0',
        'btn_hover_color'    => '',
        'btn_shadow'         => 'none',
        'btn_hover_effect'   => 'lift',
        // Search
        'search_icon'        => true,
        'search_position'    => 'navbar',
        'search_style'       => 'expand',
        'search_icon_style'  => 'lens',
        // Lingua — tile langswitcher referenziata (stesso pattern della search tile
        // del navmenu): la tile vive nel template, il megamenu la rende nella barra.
        'lang_tile_id'       => '',
        // Nel menu mobile: come appare (inline = la tile in linea, come prima) e dove.
        'mobile_lang_format' => 'inline',
        // Sottomenu nel pannello mobile: accordion (fisarmonica) | drill (a pannelli) | open.
        'mobile_submenu'      => 'accordion',
        // Voce genitore: toggle = apre il sottomenu (la pagina è la prima voce), link = porta
        // alla pagina e la freccia apre.
        'mobile_parent_click' => 'toggle',
        'mobile_open_current' => true,
        // Pannello: larghezza dell'Off-canvas laterale (px), fondo dietro (colore, sfocatura).
        'mobile_panel_width'   => 320,
        'mobile_overlay_color' => '',
        'mobile_overlay_blur'  => 0,
        // Pulsanti (link extra) fissi in fondo al pannello.
        'mobile_btn_sticky'    => false,
        // Hamburger: etichetta accanto all'icona e fondo (none | circle | square | pill).
        'hamburger_label'      => '',
        'hamburger_box'        => 'none',
        'hamburger_box_bg'     => '',
        // Voci del menu mobile: peso ('' = quello dello stile).
        'mobile_link_weight'   => '',
        // Solo nell'anteprima del builder: il pannello mobile si vede aperto.
        'mobile_preview_open'  => false,
        'mobile_lang_pos'    => 'top',
        // Mobile
        'mobile_breakpoint'  => '1024',
        'mobile_nav_height'  => '',
        'mobile_style'       => 'offcanvas',
        'mobile_side'        => 'left',
        'mobile_slide_direction' => 'left',
        'offcanvas_fullscreen'   => false,
        'fullscreen_animation'   => 'fade',
        'menu_items_animation'   => 'none',
        'menu_items_stagger'     => '80',
        // Disegno del pannello mobile (dalla 1.4.916): '' = com'era prima, nessuna regola né markup in più.
        'mobile_look'            => '',
        'mobile_deco'            => '',
        'mobile_foot_look'       => '',
        'hamburger_style'    => 'classic',
        'hamburger_side'     => 'right',
        'hamburger_size'     => '28',
        'hamburger_color'    => '',
        'mobile_bg'          => 'var(--olo-color-dark, #1e1e2e)',
        'mobile_text_color'  => '#FFFFFF',
        'mobile_heading_color' => '',
        'mobile_accent_color'  => '',
        'mob_separator_style' => 'line',
        'mob_toggle_style'   => 'chevron',
        'mob_toggle_position'=> 'right',
        'mob_toggle_size'    => '20',
        'mob_toggle_color'   => '',
        'mobile_font_size'   => '17',
        'mobile_link_font'   => 'inherit',
        'mobile_link_size'   => 0,
        'mobile_numbers'     => false,
        'mobile_footer_text' => '',
        'mobile_footer_cta_text' => '',
        'mobile_footer_cta_url'  => '',
        'mobile_item_padding'=> [ 'top' => 16, 'right' => 16, 'bottom' => 16, 'left' => 16 ],
        'mobile_logo'        => '',
        'mobile_logo_height' => '36',
        'mobile_bar_logo'    => true,
        'mobile_bar_cta'     => true,
        'mobile_search'      => true,
        'mobile_search_overlay' => false,
        // Pulsanti dei link extra nel menu mobile (Stile › «Menu mobile — Pulsanti»)
        'mobile_btn_font_size' => '16',
        'mobile_btn_gap'       => '12',
        'mobile_btn_width'     => 'full',
        // Social Icons
        // Extra links
        'extra_link_1_label' => '',
        'extra_link_1_url'   => '',
        'extra_link_2_label' => '',
        'extra_link_2_url'   => '',
        'extra_link_3_label' => '',
        'extra_link_3_url'   => '',
        'extra_link_4_label' => '',
        'extra_link_4_url'   => '',
        'extra_link_1_blank' => false,
        'extra_link_2_blank' => false,
        'extra_link_3_blank' => false,
        'extra_link_4_blank' => false,
        'extra_link_1_button' => false,
        'extra_link_2_button' => false,
        // Voce = carrello WooCommerce: URL automatico + conteggio articoli "(n)" live
        'extra_link_1_cart'  => false,
        'extra_link_2_cart'  => false,
        'extra_link_3_cart'  => false,
        'extra_link_4_cart'  => false,
        'extra_links_right'  => false,
        // Timecode & progresso scroll ("sala di regia") — default off = barra invariata.
        'show_timecode'      => false,
        'timecode_duration'  => 90,
        'timecode_color'     => '',
        'scroll_progress'    => false,
        'progress_color'     => '',
        'progress_height'    => 2,
        // Social Icons
        // Predefiniti '#' SOLO sui principali (FB/IG/X/LinkedIn) come punto di partenza;
        // gli altri vuoti (nessuna icona finché non si inserisce l'URL).
        'social_facebook'    => '#',
        'social_instagram'   => '#',
        'social_x'           => '#',
        'social_linkedin'    => '#',
        'social_youtube'     => '',
        'social_tiktok'      => '',
        'social_pinterest'   => '',
        'social_whatsapp'    => '',
        'social_position'    => 'bar-right+mobile-bottom',
        'social_in_navbar'   => true,
        'social_navbar_side' => 'right',
        'social_in_topbar'   => false,
        'social_topbar_side' => 'right',
        'social_in_mobile'   => true,
        'social_mobile_pos'  => 'bottom',
        'social_size'        => '20',
        'social_color'       => '',
        'social_hover_color' => '',
        'social_style'       => 'plain',
        // Header
        'header_mode'        => 'overlay',
        'sticky'             => false,
        'sticky_show_on_up'  => false,
        'sticky_bg'          => '',
        'sticky_shadow'      => true,
        'sticky_shrink'      => false,
        'sticky_text_color'  => '',
        // Top Bar
        'topbar_enabled'       => false,
        // Token-first (v1.4.11): superficie scura "decisa" → dark; testo su scuro → light.
        // Hex storici come fallback → resa identica se il token non è definito.
        'topbar_bg'            => 'var(--olo-color-dark, #1F2937)',
        'topbar_text_color'    => 'var(--olo-color-light, #9CA3AF)',
        'topbar_link_color'    => 'var(--olo-color-light, #FFFFFF)',
        'topbar_height'        => '40',
        'topbar_font_size'     => '13',
        'topbar_hide_mobile'   => true,
        'topbar_hide_sticky'   => true,
        'topbar_left_content'  => 'none',
        'topbar_left_text'     => '',
        'topbar_left_menu_id'  => 0,
        'topbar_ticker_items'  => '',
        'topbar_ticker_label'  => 'TRENDING:',
        'topbar_ticker_speed'  => '5',
        'topbar_right_social'  => true,
        'topbar_right_search'  => true,
        'topbar_right_cart'    => false,
        'topbar_right_text'    => '',
        'topbar_right_cta_label' => '',
        'topbar_right_cta_url'  => '',
        'topbar_right_cta_bg'   => '',
        'topbar_right_cta_color'=> 'var(--olo-color-light, #FFFFFF)',
        'topbar_border_bottom' => true,
        'topbar_border_color'  => '',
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
        $s = wp_parse_args( $settings, $this->defaults );

        $menu_id = absint( $s['menu_id'] );
        if ( ! $menu_id && ! empty( $s['_builder_mode'] ) ) {
            $menu_id = Olobuild_Tile_Utils::menu_di_prova(); // nel builder: un menu del sito, finché non se ne sceglie uno (5/12/2026)
        }
        if ( ! $menu_id ) {
            return '<div class="olo-megamenu"><p style="text-align:center;color:#999;padding:20px 0">' . esc_html( olobuild_t( 'Seleziona un menu nell\'Inspector.' ) ) . '</p></div>';
        }

        $items = wp_get_nav_menu_items( $menu_id );
        if ( ! $items || ! is_array( $items ) ) {
            return '<div class="olo-megamenu"><p style="text-align:center;color:#999;padding:20px 0">' . esc_html( olobuild_t( 'Menu vuoto o non trovato.' ) ) . '</p></div>';
        }

        // Build 3-level hierarchy
        $tree          = [];
        $children      = [];
        $grandchildren = [];
        $top_ids       = [];
        $child_ids     = [];

        foreach ( $items as $item ) {
            if ( (int) $item->menu_item_parent === 0 ) {
                $tree[]               = $item;
                $top_ids[ $item->ID ] = true;
            }
        }
        foreach ( $items as $item ) {
            $pid = (int) $item->menu_item_parent;
            if ( $pid !== 0 && isset( $top_ids[ $pid ] ) ) {
                $children[ $pid ][]     = $item;
                $child_ids[ $item->ID ] = true;
            }
        }
        foreach ( $items as $item ) {
            $pid = (int) $item->menu_item_parent;
            if ( $pid !== 0 && ! isset( $top_ids[ $pid ] ) && isset( $child_ids[ $pid ] ) ) {
                $grandchildren[ $pid ][] = $item;
            }
        }

        $uid = 'olo-mm-' . wp_rand( 10000, 99999 );

        ob_start();
        $this->calcola_piu_precisa( $tree, $children, $grandchildren );
        $this->render_css( $s, $uid );
        $this->render_html( $tree, $children, $grandchildren, $s, $uid );
        $this->render_js( $s, $uid );
        $this->render_scroll_fx_js( $s, $uid );
                // Border system
        $border_css        = $this->build_border_css( $s['border'] ?? [] );
        $border_hover_css  = $this->build_border_hover_css( ".{$uid}", $s['border'] ?? [], $s['border_hover'] ?? [], intval( $s['border_hover_duration'] ?? 300 ) );
        $border_effect_css = $this->build_border_effect_css( ".{$uid}", $s['border'] ?? [], $s );
        if ( $border_css || $border_hover_css || $border_effect_css ) {
            echo '<style>';
            if ( $border_css ) echo ".{$uid}{{$border_css}}"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS generated by Olobuild_Tile_Base::build_border_css() from intval'd widths and structured border settings; $uid is internally generated
            echo $border_hover_css . $border_effect_css . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS generated by Olobuild_Tile_Base::build_border_hover_css()/build_border_effect_css() helpers
        }
        return ob_get_clean();
    }

    /* ─── CSS ─── */

    /**
     * Normalizza un valore "spacing" in array {top,right,bottom,left}.
     * Accetta:
     *   - array { top, right, bottom, left }
     *   - scalar (es. '16') → uniform su tutti i lati
     *   - vuoto → default uniforme su tutti i lati
     */
    private function pad_obj( $value, $default = 0 ) {
        if ( is_array( $value ) ) {
            return [
                'top'    => intval( $value['top']    ?? $default ),
                'right'  => intval( $value['right']  ?? $default ),
                'bottom' => intval( $value['bottom'] ?? $default ),
                'left'   => intval( $value['left']   ?? $default ),
            ];
        }
        $v = ( $value === '' || $value === null ) ? $default : intval( $value );
        return [ 'top' => $v, 'right' => $v, 'bottom' => $v, 'left' => $v ];
    }

    /**
     * Restituisce un singolo intero da un setting "spacing" o scalare.
     * Strategia per shorthand legacy: prende il valore "top" (= scalar legacy se
     * uniformemente impostato).
     */
    private function pad_int( $value, $default = 0 ) {
        $obj = $this->pad_obj( $value, $default );
        return $obj['top'];
    }

    private function render_css( $s, $uid ) {
        $bp          = intval( $s['mobile_breakpoint'] ) ?: 1024;
        $nav_bg      = $this->safe_color( $s['nav_bg'] );
        $nav_h       = intval( $s['nav_height'] );
        $tc          = $this->safe_color( $s['text_color'] ) ?: 'inherit';
        $hc          = $this->safe_color( $s['hover_color'] );
        $ac          = $this->safe_color( $s['active_color'] );
        $fs          = intval( $s['font_size'] ) ?: 15;
        $fw          = esc_attr( $s['font_weight'] ?: 'normal' );
        $tt          = esc_attr( $s['text_transform'] ?: 'none' );
        $ls          = floatval( $s['letter_spacing'] );
        $gap         = intval( $s['item_gap'] ) ?: 15;

        // Panel
        $p_bg        = $this->safe_color( $s['panel_bg'] ) ?: 'var(--olo-color-background, #ffffff)';
        $p_cols      = max( 2, min( 6, intval( $s['panel_columns'] ) ) );
        $p_radius    = Olobuild_Tile_Utils::radius_int( $s['panel_radius'] );
        $p_pad       = $this->pad_int( $s['panel_padding'] ?? null, 32 ) ?: 32;
        $p_bt        = intval( $s['panel_border_top'] );
        $p_bc        = $this->safe_color( $s['panel_border_color'] ) ?: 'var(--olo-color-primary, #e1474f)';
        $p_anim      = $s['panel_animation'] === 'slide-down' ? 'slide' : 'fade';
        $p_shadow    = Olobuild_Tile_Utils::shadow( $s['panel_shadow'] ?? 'none', 'panel' );
        $dividers    = ! empty( $s['show_dividers'] );

        // Panel typography — neutri nudi → token tema
        $h_color     = $this->safe_color( $s['heading_color'] ) ?: 'var(--olo-color-text, #111827)';
        $h_size      = intval( $s['heading_size'] ) ?: 14;
        $h_weight    = intval( $s['heading_weight'] ) ?: 600;
        $h_tt        = esc_attr( $s['heading_transform'] ?: 'none' );
        $l_color     = $this->safe_color( $s['link_color'] ) ?: 'var(--olo-color-text, #4B5563)';
        $l_hcolor    = $this->safe_color( $s['link_hover_color'] ) ?: 'var(--olo-color-primary, #e1474f)';
        $l_size      = intval( $s['link_size'] ) ?: 14;
        $l_spacing   = intval( $s['link_spacing'] ) ?: 8;
        $desc_color  = $this->safe_color( $s['desc_color'] ) ?: 'var(--olo-color-text-faint, #9CA3AF)';

        // Buttons
        $btn_bg      = $this->safe_color( $s['btn_bg'] ) ?: 'var(--olo-color-primary, #e1474f)';
        $btn_color   = $this->safe_color( $s['btn_color'] ) ?: 'var(--olo-color-primary-contrast, #FFFFFF)';
        // 4 angoli reali (prima radius_int appiattiva al massimo) — coerenza col canvas.
        $btn_radius  = Olobuild_Tile_Utils::border_radius( $s['btn_radius'] ) ?: '0px';
        $btn_rad_h   = Olobuild_Tile_Utils::radius_hover( $s, 'btn_radius_hover' );
        $btn_hbg     = $this->safe_color( $s['btn_hover_bg'] );
        // Hover senza «Sfondo pulsante» in hover: schiariva sempre del 10%, e col testo chiaro su un fondo medio
        // (arancio, verde petrolio) scendeva sotto 4,5:1. Testo chiaro → il fondo scurisce; testo scuro → schiarisce.
        $btn_txt_l   = Olobuild_Tile_Utils::luminanza( $btn_color );
        $btn_hfilter = ( null !== $btn_txt_l && $btn_txt_l > 0.4 ) ? 'brightness(.9)' : 'brightness(1.1)';
        // «Durata» dello stato Hover di «Sfondo pulsante» (withHover, btn_bg_hover_duration).
        // Non salvata = la transizione di sempre, «.2s».
        $btn_bg_dur  = ( ( $s['btn_bg_hover_duration'] ?? '' ) === '' ) ? '.2s' : max( 0, intval( $s['btn_bg_hover_duration'] ) ) . 'ms';
        // Padding interno: chiave unificata btn_padding (4 lati); fallback per i
        // template salvati con i legacy btn_padding_v/h — di cui pad_int leggeva
        // solo 'top', azzerando di fatto il padding orizzontale.
        if ( is_array( $s['btn_padding'] ?? null ) ) {
            $btn_pad = $this->pad_obj( $s['btn_padding'], 8 );
        } else {
            $pv      = $this->pad_obj( $s['btn_padding_v'] ?? null, 8 );
            $ph      = $this->pad_obj( $s['btn_padding_h'] ?? null, 20 );
            $btn_pad = [ 'top' => $pv['top'], 'right' => $ph['right'], 'bottom' => $pv['bottom'], 'left' => $ph['left'] ];
        }
        $btn_ml      = $this->pad_int( $s['btn_margin_left'] ?? null, 0 );
        $btn_mr      = $this->pad_int( $s['btn_margin_right'] ?? null, 0 );
        $btn_bw      = intval( $s['btn_border_width'] ?? 0 );
        $btn_bc      = $this->safe_color( $s['btn_border_color'] ?? '' );
        $btn_fs      = intval( $s['btn_font_size'] ?? 0 );
        $btn_fw      = esc_attr( $s['btn_font_weight'] ?? '600' ) ?: '600';
        $btn_tt      = esc_attr( $s['btn_transform'] ?? 'none' ) ?: 'none';
        $btn_lsp     = floatval( $s['btn_letter_spacing'] ?? 0 );
        $btn_hc      = $this->safe_color( $s['btn_hover_color'] ?? '' );
        $btn_sh      = Olobuild_Tile_Utils::shadow( $s['btn_shadow'] ?? 'none', 'button' );
        $btn_hfx     = $s['btn_hover_effect'] ?? 'lift';

        // Mobile
        $mob_side    = $s['mobile_side'] === 'right' ? 'right' : 'left';
        $ham_color   = $this->safe_color( $s['hamburger_color'] ) ?: $tc;
        $mob_bg      = $this->safe_color( $s['mobile_bg'] ) ?: 'var(--olo-color-dark, #1e1e2e)';
        $mob_tc      = $this->safe_color( $s['mobile_text_color'] ) ?: 'var(--olo-color-light, #ffffff)';
        $mob_hc      = $this->safe_color( $s['mobile_heading_color'] ) ?: 'rgba(255,255,255,.5)';
        $mob_acc     = $this->safe_color( $s['mobile_accent_color'] ) ?: 'var(--olo-color-primary, #e1474f)';
        $mob_logo_h  = intval( $s['mobile_logo_height'] ) ?: 36;
        // «Dimensione voci» di Off-canvas e Dropdown (il Fullscreen legge mobile_link_size).
        $mob_fs      = intval( $s['mobile_font_size'] ?? 17 ) ?: 17;
        // Pulsanti dei link extra nel menu mobile: le regole si emettono solo se ce ne sono.
        $mob_btns    = $this->has_mobile_buttons( $s );
        $mob_btn_fs  = intval( $s['mobile_btn_font_size'] ?? 16 ) ?: 16;
        $mob_btn_gr  = $s['mobile_btn_gap'] ?? '';
        $mob_btn_gap = ( $mob_btn_gr === '' || $mob_btn_gr === null ) ? 12 : max( 0, intval( $mob_btn_gr ) );
        $mob_btn_w   = ( ( $s['mobile_btn_width'] ?? 'full' ) === 'auto' ) ? 'auto' : 'full';
        $has_lang    = trim( (string) ( $s['lang_tile_id'] ?? '' ) ) !== '';

        // Toggle sottomenu
        $tgl_style   = $s['mob_toggle_style'] ?? 'chevron';
        // Aperto: chevron (∨→∧) e parentesi (〉→〈) girano di 180°, freccia e triangolo di 90° (→↓, ▸▾).
        $tgl_rot     = in_array( $tgl_style, [ 'chevron', 'bracket' ], true ) ? 180 : 90;
        $tgl_pos     = $s['mob_toggle_position'] ?? 'right';
        $tgl_size    = intval( $s['mob_toggle_size'] ?? 20 );
        $tgl_color   = $this->safe_color( $s['mob_toggle_color'] ?? '' );
        $sep_style   = $s['mob_separator_style'] ?? 'line';

        // Bar spacing. Fino alla 1.4.621 del Padding barra si leggeva il solo «sopra», messo ai lati (sopra e
        // sotto 0): le testate salvate così, temi compresi, restano identiche. I quattro lati valgono quando
        // il campo è stato toccato dalla 1.4.622 (l'inspector scrive `bar_padding_4lati` insieme al valore).
        $bar_po = $this->pad_obj( $s['bar_padding'] ?? null, 16 );
        if ( empty( $s['bar_padding_4lati'] ) ) {
            $bar_po = [ 'top' => 0, 'right' => $bar_po['top'], 'bottom' => 0, 'left' => $bar_po['top'] ];
        }
        $bar_po      = array_map( function ( $n ) { return max( 0, $n ); }, $bar_po );
        $bar_gap_val = intval( $s['bar_gap'] ?? 20 );
        $logo_mr     = $this->pad_int( $s['logo_margin_right'] ?? null, 0 );

        // Panel extras
        $p_max_w     = intval( $s['panel_max_width'] ?? 900 );
        $p_offset    = intval( $s['panel_offset_top'] ?? 0 );
        $p_origin    = $s['panel_origin'] ?? 'nav';
        $p_size      = $s['panel_size'] ?? 'auto';
        $p_open_anim = $s['panel_open_animation'] ?? 'fade';

        // Fullscreen animation
        $fs_anim     = $s['fullscreen_animation'] ?? 'fade';

        // Menu items stagger
        $items_anim    = $s['menu_items_animation'] ?? 'none';
        $items_stagger = intval( $s['menu_items_stagger'] ?? 80 );

        // Offcanvas extras
        $mob_slide_dir   = $s['mobile_slide_direction'] ?? 'left';
        $oc_fullscreen   = ! empty( $s['offcanvas_fullscreen'] );
        // Fullscreen menu: tipografia link + numeri + footer (pixel-perfect overlay temi)
        $mob_link_font   = $s['mobile_link_font'] ?? 'inherit';
        // Valori legacy ('heading'/'body') → stack storici della tile; 'inherit' = non
        // settare font-family (ramo font-weight 600); valori nuovi (type 'font-family')
        // → CSS pronto via resolver condiviso.
        $mob_font_legacy = [ 'heading' => 'var(--olo-font-family-heading, Georgia, serif)', 'body' => 'var(--olo-font-family, -apple-system, sans-serif)' ];
        $mob_link_fam    = ( $mob_link_font === 'inherit' ) ? '' : $this->resolve_font_family( $mob_link_font, $mob_font_legacy );
        $mob_link_size   = intval( $s['mobile_link_size'] ?? 0 );
        $mob_numbers     = ! empty( $s['mobile_numbers'] );
        $mob_foot_text   = trim( (string) ( $s['mobile_footer_text'] ?? '' ) );
        $mob_foot_cta    = trim( (string) ( $s['mobile_footer_cta_text'] ?? '' ) );
        $mob_foot_url    = trim( (string) ( $s['mobile_footer_cta_url'] ?? '' ) );

        // Social
        $soc_size    = intval( $s['social_size'] ?? 20 );
        $soc_color   = $this->safe_color( $s['social_color'] ) ?: 'inherit';
        $soc_hcolor  = $this->safe_color( $s['social_hover_color'] ) ?: 'var(--olo-color-primary, #e1474f)';
        $soc_style   = $s['social_style'] ?? 'plain';
        $soc_pos     = $s['social_position'] ?? 'menu-footer';
        // New toggle-based social positions
        $soc_in_navbar  = ! empty( $s['social_in_navbar'] );
        $soc_navbar_side = $s['social_navbar_side'] ?? 'right';
        $soc_in_topbar  = ! empty( $s['social_in_topbar'] );
        $soc_topbar_side = $s['social_topbar_side'] ?? 'right';
        $soc_in_mobile  = ! empty( $s['social_in_mobile'] );
        $soc_mobile_pos = $s['social_mobile_pos'] ?? 'bottom';

        // Sticky
        $sticky_bg   = $this->safe_color( $s['sticky_bg'] );
        $sticky_shad = ! empty( $s['sticky_shadow'] );

        // Animation transform
        $anim_from = $p_anim === 'slide' ? 'translateY(-12px)' : 'translateY(0)';
        // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- inline CSS below is built exclusively from values sanitized above: colors via safe_color()/safe_color_css(), integers via intval()/absint()/floatval()/pad_int()/radius_int(), enums via fixed-literal ternaries/if-else branches, shadows via Olobuild_Tile_Utils fixed maps, font stacks via resolve_font_family() whitelist; $uid is internally generated.
        ?>
        <style>
        /* === Force parent section to not clip megamenu panels === */
        section:has(.<?php echo $uid; ?>) {
            overflow: visible !important;
        }
        /* Nel corpo della pagina il pannello aperto finiva sotto le sezioni dopo: lo z-index del
           pannello vale solo dentro il contesto che lo contiene (un'Ombra sul riquadro della tile è
           un filter, una sezione con sfondo ha il contenitore a z-index 1) e la sezione successiva,
           più avanti nel documento, gli disegnava sopra; anche il menu di un'altra sezione (z-index
           1000). Solo da aperto: da chiusa la sezione resta al suo posto nella pila. */
        section:has(.<?php echo $uid; ?> .olo-mm-open),
        section:has(.<?php echo $uid; ?>.olo-mm-mob-active),
        section:has(.<?php echo $uid; ?> .olo-mm-vis),
        section:has(.<?php echo $uid; ?>.olo-mm-search-active),
        section:has(.<?php echo $uid; ?> .olo-mm-search-open),
        section:has(.<?php echo $uid; ?> .olo-mm-search-overlay:not([hidden])),
        section:has(.<?php echo $uid; ?> .olo-mm-topbar-dropdown[style*="block"]),
        section:has(.<?php echo $uid; ?>.olo-mm-uscita) {
            z-index: 100000;
        }
        /* L'Ombra del riquadro della tile, su un wrapper trasparente, è un filter, e il filtro sfondo
           degli Effetti un backdrop-filter: entrambi fanno da blocco contenitore ai position:fixed, e
           pannello mobile, velo e ricerca a tutto schermo restavano grandi quanto la barra (su
           telefono l'off-canvas misurava 320x38). Si sospendono solo mentre sono in vista e durante
           l'uscita (olo-mm-uscita, tolta a fine transizione: se tornassero subito il pannello in
           chiusura ricadrebbe dentro la barra). Il pannello copre la pagina, l'effetto mancante non
           si vede; da chiuso torna com'era. */
        .olo-frontend-tile:has(.<?php echo $uid; ?> .olo-mm-offcanvas.olo-mm-vis),
        .olo-frontend-tile:has(.<?php echo $uid; ?>.olo-mm-mob-active .olo-mm-fullscreen),
        .olo-frontend-tile:has(.<?php echo $uid; ?>.olo-mm-uscita),
        .olo-frontend-tile:has(.<?php echo $uid; ?> .olo-mm-search-overlay:not([hidden])) {
            filter: none !important;
            -webkit-backdrop-filter: none !important;
            backdrop-filter: none !important;
        }
        header.olo-site-header {
            overflow: visible !important;
        }
        /* === Navbar Container === */
        .<?php echo $uid; ?> {
            position: relative;
            z-index: 1000;
            margin: 0;
            padding: 0;
            width: 100%;
            box-sizing: border-box;
            border: none;
            box-shadow: none;
            outline: none;
            background: transparent;
        }
        .<?php echo $uid; ?> .olo-mm-bar {
            display: flex;
            align-items: center;
            <?php if ( $nav_h > 0 ) : ?>min-height: <?php echo $nav_h; ?>px;<?php endif; ?>
            <?php
            $bar_w = $s['bar_width'] ?? 'full';
            $bar_half = $bar_w === 'wide' ? 700 : ( $bar_w === 'classic' ? 600 : 0 );
            if ( $bar_half ) : ?>
            padding: <?php echo $bar_po['top']; ?>px max(<?php echo $bar_po['right']; ?>px, calc(50% - <?php echo $bar_half; ?>px)) <?php echo $bar_po['bottom']; ?>px max(<?php echo $bar_po['left']; ?>px, calc(50% - <?php echo $bar_half; ?>px));
            <?php else : ?>
            padding: <?php echo $bar_po['top']; ?>px <?php echo $bar_po['right']; ?>px <?php echo $bar_po['bottom']; ?>px <?php echo $bar_po['left']; ?>px;
            <?php endif; ?>
            gap: <?php echo $bar_gap_val; ?>px;
            width: 100%;
            box-sizing: border-box;
            <?php if ( $nav_bg ) : ?>background: <?php echo $nav_bg; ?>;<?php endif; ?>
            /* il «Filtro sfondo» degli Effetti della tile (vetro smerigliato) si disegna qui, sulla barra: sull'involucro
               trascinava dentro la pagina il pannello mobile chiuso (1.4.939) */
            -webkit-backdrop-filter: var(--olo-tile-backdrop, none);
            backdrop-filter: var(--olo-tile-backdrop, none);
            transition: background .3s, box-shadow .3s;
        }
        <?php if ( $logo_mr > 0 ) : ?>
        .<?php echo $uid; ?> .olo-mm-logo { margin-right: <?php echo $logo_mr; ?>px; }
        <?php endif; ?>
        .<?php echo $uid; ?> .olo-mm-nav {
            display: flex;
            align-items: center;
            gap: <?php echo $gap; ?>px;
            list-style: none;
            margin: 0;
            padding: 0;
            flex: 1;
            <?php if ( $s['layout'] === 'center' ) : ?>justify-content: center;
            <?php elseif ( $s['layout'] === 'right' ) : ?>justify-content: flex-end;
            <?php endif; ?>
        }
        .<?php echo $uid; ?> .olo-mm-nav.olo-mm-nav-utils { flex: 0 0 auto; }
        .<?php echo $uid; ?> .olo-mm-nav > li,
        .<?php echo $uid; ?> .olo-mm-nav-left > li,
        .<?php echo $uid; ?> .olo-mm-nav-right > li {
            position: relative;
        }
        .<?php echo $uid; ?> .olo-mm-nav > li > a,
        .<?php echo $uid; ?> .olo-mm-nav-left > li > a,
        .<?php echo $uid; ?> .olo-mm-nav-right > li > a {
            display: flex;
            align-items: center;
            gap: 4px;
            padding: 8px 0;
            color: <?php echo $tc; ?>;
            font-size: <?php echo $fs; ?>px;
            font-weight: <?php echo $fw; ?>;
            text-transform: <?php echo $tt; ?>;
            <?php if ( $ls > 0 ) : ?>letter-spacing: <?php echo $ls; ?>px;<?php endif; ?>
            text-decoration: none;
            white-space: nowrap;
            transition: color .2s;
            position: relative;
        }
        <?php
        $he       = $s['hover_effect'] ?? 'none';
        $he_color = $this->safe_color_css( $s['hover_effect_color'] ?? '' ) ?: ( $ac ?: 'var(--olo-color-primary, #e1474f)' );
        $he_h     = max( 1, intval( $s['hover_effect_height'] ?? 2 ) );
        if ( $he === 'none' || $he === '' ) : // Default underline (backward compat)
        ?>
        .<?php echo $uid; ?> .olo-mm-nav > li > a::after {
            content: '';
            position: absolute;
            bottom: 0; left: 0; right: 0;
            height: 2px;
            background: <?php echo $he_color; ?>;
            transform: scaleX(0);
            transition: transform .25s ease;
        }
        .<?php echo $uid; ?> .olo-mm-nav > li.olo-mm-active > a::after,
        .<?php echo $uid; ?> .olo-mm-nav > li > a:hover::after { transform: scaleX(1); }
        <?php elseif ( $he === 'underline' ) : ?>
        .<?php echo $uid; ?> .olo-mm-nav > li > a::after {
            content: ''; position: absolute; bottom: 0; left: 0; right: 0;
            height: <?php echo $he_h; ?>px; background: <?php echo $he_color; ?>;
            transform: scaleX(0); transition: transform .3s ease; transform-origin: center;
        }
        .<?php echo $uid; ?> .olo-mm-nav > li.olo-mm-active > a::after,
        .<?php echo $uid; ?> .olo-mm-nav > li > a:hover::after { transform: scaleX(1); }
        <?php elseif ( $he === 'overline' ) : ?>
        .<?php echo $uid; ?> .olo-mm-nav > li > a::after {
            content: ''; position: absolute; top: 0; left: 0; right: 0;
            height: <?php echo $he_h; ?>px; background: <?php echo $he_color; ?>;
            transform: scaleX(0); transition: transform .3s ease; transform-origin: center;
        }
        .<?php echo $uid; ?> .olo-mm-nav > li.olo-mm-active > a::after,
        .<?php echo $uid; ?> .olo-mm-nav > li > a:hover::after { transform: scaleX(1); }
        <?php elseif ( $he === 'double-line' ) : ?>
        .<?php echo $uid; ?> .olo-mm-nav > li > a::before,
        .<?php echo $uid; ?> .olo-mm-nav > li > a::after {
            content: ''; position: absolute; left: 0; right: 0;
            height: <?php echo $he_h; ?>px; background: <?php echo $he_color; ?>;
            transform: scaleX(0); transition: transform .3s ease;
        }
        .<?php echo $uid; ?> .olo-mm-nav > li > a::before { top: 0; }
        .<?php echo $uid; ?> .olo-mm-nav > li > a::after { bottom: 0; }
        .<?php echo $uid; ?> .olo-mm-nav > li.olo-mm-active > a::before,
        .<?php echo $uid; ?> .olo-mm-nav > li.olo-mm-active > a::after,
        .<?php echo $uid; ?> .olo-mm-nav > li > a:hover::before,
        .<?php echo $uid; ?> .olo-mm-nav > li > a:hover::after { transform: scaleX(1); }
        <?php elseif ( $he === 'background' ) : ?>
        <?php // Il pulsante della barra (a.olo-mm-btn) ha sfondo e raggio suoi: queste regole (0,3,2)
              // battevano .olo-mm-btn (0,2,0) e sulla sua pagina, o in hover, diventava una pillola
              // chiara col testo bianco del pulsante. :where() lo esclude SENZA alzare la forza della
              // regola: un :not() la portava a (0,4,2) e il «Colore attivo» non vinceva più sul bianco. ?>
        .<?php echo $uid; ?> .olo-mm-nav > li > a:where(:not(.olo-mm-btn)) {
            padding: 8px 14px; border-radius: 6px;
            transition: color .2s, background .2s;
        }
        .<?php echo $uid; ?> .olo-mm-nav > li > a::after { display: none; }
        .<?php echo $uid; ?> .olo-mm-nav > li.olo-mm-active > a:where(:not(.olo-mm-btn)),
        .<?php echo $uid; ?> .olo-mm-nav > li > a:where(:not(.olo-mm-btn)):hover {
            background: <?php echo $he_color; ?>; color: #fff;
        }
        <?php elseif ( $he === 'framed' ) : ?>
        .<?php echo $uid; ?> .olo-mm-nav > li > a:where(:not(.olo-mm-btn)) {
            padding: 6px 14px;
            border: <?php echo $he_h; ?>px solid transparent;
            border-radius: 4px;
            transition: color .2s, border-color .3s;
        }
        .<?php echo $uid; ?> .olo-mm-nav > li > a::after { display: none; }
        .<?php echo $uid; ?> .olo-mm-nav > li.olo-mm-active > a:where(:not(.olo-mm-btn)),
        .<?php echo $uid; ?> .olo-mm-nav > li > a:where(:not(.olo-mm-btn)):hover {
            border-color: <?php echo $he_color; ?>;
        }
        <?php elseif ( $he === 'dot' ) : ?>
        .<?php echo $uid; ?> .olo-mm-nav > li > a::after {
            content: ''; position: absolute; bottom: -4px; left: 50%; transform: translateX(-50%) scale(0);
            width: 6px; height: 6px; border-radius: 50%; background: <?php echo $he_color; ?>;
            transition: transform .3s ease;
        }
        .<?php echo $uid; ?> .olo-mm-nav > li.olo-mm-active > a::after,
        .<?php echo $uid; ?> .olo-mm-nav > li > a:hover::after { transform: translateX(-50%) scale(1); }
        <?php elseif ( $he === 'bracket' ) : ?>
        .<?php echo $uid; ?> .olo-mm-nav > li > a { padding: 6px 12px; }
        .<?php echo $uid; ?> .olo-mm-nav > li > a::before,
        .<?php echo $uid; ?> .olo-mm-nav > li > a::after {
            content: ''; position: absolute; width: 8px; height: 100%; top: 0;
            border: <?php echo $he_h; ?>px solid <?php echo $he_color; ?>;
            transition: opacity .3s; opacity: 0;
        }
        .<?php echo $uid; ?> .olo-mm-nav > li > a::before { left: 0; border-right: none; }
        .<?php echo $uid; ?> .olo-mm-nav > li > a::after { right: 0; border-left: none; }
        .<?php echo $uid; ?> .olo-mm-nav > li.olo-mm-active > a::before,
        .<?php echo $uid; ?> .olo-mm-nav > li.olo-mm-active > a::after,
        .<?php echo $uid; ?> .olo-mm-nav > li > a:hover::before,
        .<?php echo $uid; ?> .olo-mm-nav > li > a:hover::after { opacity: 1; }
        <?php endif; ?>
        <?php if ( $hc ) : ?>
        .<?php echo $uid; ?> .olo-mm-nav > li > a:hover {
            color: <?php echo $hc; ?>;
        }
        <?php endif; ?>
        <?php if ( $ac ) : ?>
        .<?php echo $uid; ?> .olo-mm-nav > li.olo-mm-active > a {
            color: <?php echo $ac; ?>;
        }
        <?php endif; ?>

        /* === Logo in Navbar === */
        <?php
        $logo_w   = intval( $s['logo_width'] ?? 140 ) ?: 140;
        $logo_pos = $s['logo_position'] ?? 'left';
        ?>
        .<?php echo $uid; ?> .olo-mm-logo {
            display: flex;
            align-items: center;
            text-decoration: none;
            flex-shrink: 0;
            <?php if ( $logo_pos === 'left' ) : ?>margin-right: <?php echo $gap * 2; ?>px; order: -1;
            <?php elseif ( $logo_pos === 'right' ) : ?>margin-left: <?php echo $gap * 2; ?>px; order: 99;
            <?php elseif ( $logo_pos === 'center' ) : ?>position: absolute; left: 50%; transform: translateX(-50%);
            <?php elseif ( $logo_pos === 'stacked' ) : ?>order: -1;
            <?php elseif ( $logo_pos === 'split' ) : ?>order: 50; margin: 0 <?php echo $gap * 2; ?>px;
            <?php endif; ?>
        }
        .<?php echo $uid; ?> .olo-mm-logo--text { gap: 10px; }
        .<?php echo $uid; ?> .olo-mm-logo--con-nome { gap: .75rem; }
        .<?php echo $uid; ?> .olo-mm-logo--con-nome img { flex: none; }
        /* il marchio non si sottolinea al passaggio: «a:hover» di UIkit e del tema lo sottolineava (coro Paganella, 2 nov 2026) */
        <?php // …e non cambia colore: «a:hover» del tema lo faceva diventare del colore dei link (rosso sul blu della barra, 2,3:1) ?>
        .<?php echo $uid; ?> a:is(.olo-mm-logo, .olo-mm-mobile-logo, .olo-mm-oc-logo, .olo-mm-fs-logo):is(:hover, :focus, :active) { text-decoration: none; color: inherit; }
        .<?php echo $uid; ?> .olo-mm-logo-text { font-family: var(--olo-font-family-heading, 'DM Sans',-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif); font-weight: 700; letter-spacing: -0.02em; line-height: 1; color: inherit; white-space: nowrap; }
        .<?php echo $uid; ?> .olo-mm-logo-dot { width: 9px; height: 9px; border-radius: 50%; background: currentColor; flex: none; }
        .<?php echo $uid; ?> .olo-mm-crest { display: inline-grid; place-items: center; width: 34px; height: 38px; font-family: var(--olo-font-family-heading, 'Archivo',sans-serif); font-weight: 900; font-size: 13px; letter-spacing: .02em; flex: none; border-radius: 14px 14px 16px 16px/14px 14px 22px 22px; box-shadow: inset 0 0 0 2px rgba(255,255,255,.2); }
        .<?php echo $uid; ?> .olo-mm-mark { display: inline-flex; align-items: center; justify-content: center; flex: none; line-height: 0; box-sizing: content-box; }
        .<?php echo $uid; ?> .olo-mm-mark > span { display: inline-flex; }
        .<?php echo $uid; ?> .olo-mm-mark svg { width: var(--olo-mm-mark-s, 24px); height: var(--olo-mm-mark-s, 24px); }
        .<?php echo $uid; ?> .olo-mm-mark svg, .<?php echo $uid; ?> .olo-mm-mark svg * { stroke-width: var(--olo-mm-mark-w, 2); }
        .<?php echo $uid; ?> .olo-mm-tel-li { display: flex; align-items: center; }
        .<?php echo $uid; ?> .olo-mm-tel { font-weight: 700; font-size: 14px; letter-spacing: .02em; white-space: nowrap; }
        .<?php echo $uid; ?> .olo-mm-tel-li::after { display: none !important; }
        <?php if ( ! empty( $s['show_timecode'] ) ) :
            // Timecode "sala di regia": mono 12px tabular-nums, visibile solo >=880px.
            $tc_col = $this->safe_color_css( $s['timecode_color'] ?? '' ) ?: 'var(--olo-color-primary, #C6F24E)';
        ?>
        .<?php echo $uid; ?> .olo-mm-tc-li { display: none; align-items: center; }
        .<?php echo $uid; ?> .olo-mm-tc-li::after { display: none !important; }
        .<?php echo $uid; ?> .olo-mm-tc {
            font-family: var(--olo-font-family-mono, 'Space Mono', ui-monospace, monospace);
            font-size: 12px;
            letter-spacing: .06em;
            text-transform: uppercase;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
            color: <?php echo $tc_col; ?>;
        }
        @media (min-width: 880px) {
            .<?php echo $uid; ?> .olo-mm-tc-li { display: flex; }
        }
        <?php endif; ?>
        <?php if ( ! empty( $s['scroll_progress'] ) ) :
            // Hairline di progresso scroll sul bordo inferiore della barra (var --olo-mm-p dal JS).
            $pg_col = $this->safe_color_css( $s['progress_color'] ?? '' ) ?: 'var(--olo-color-primary, #C6F24E)';
            $pg_raw = $s['progress_height'] ?? 2;
            $pg_h   = ( $pg_raw === '' || $pg_raw === null ) ? 2 : max( 1, min( 8, absint( $pg_raw ) ) );
        ?>
        .<?php echo $uid; ?> .olo-mm-bar { position: relative; }
        .<?php echo $uid; ?> .olo-mm-bar::after {
            content: "";
            position: absolute;
            left: 0;
            bottom: -1px;
            height: <?php echo $pg_h; ?>px;
            width: calc(var(--olo-mm-p, 0) * 100%);
            background: <?php echo $pg_col; ?>;
            pointer-events: none;
        }
        <?php endif; ?>
        <?php $logo_min_h = intval( $s['logo_min_height'] ?? 0 ); ?>
        .<?php echo $uid; ?> .olo-mm-logo img {
            <?php if ( $logo_min_h > 0 ) : ?>
            max-width: <?php echo $logo_w; ?>px;
            height: <?php echo $logo_min_h; ?>px;
            width: auto;
            <?php else : ?>
            width: <?php echo $logo_w; ?>px;
            height: auto;
            <?php endif; ?>
            display: block;
            transition: width .3s ease, height .3s ease;
            object-fit: contain;
        }
        <?php if ( $logo_pos === 'center' ) : ?>
        .<?php echo $uid; ?> .olo-mm-bar { position: relative; justify-content: space-between; }
        <?php endif; ?>
        <?php if ( $logo_pos === 'stacked' ) : ?>
        .<?php echo $uid; ?> .olo-mm-bar {
            flex-wrap: wrap;
        }
        <?php $logo_gap = intval( $s['logo_gap'] ?? 4 ); ?>
        .<?php echo $uid; ?> .olo-mm-logo {
            width: 100%;
            justify-content: center;
            padding: 12px 0 <?php echo $logo_gap; ?>px;
        }
        .<?php echo $uid; ?> .olo-mm-logo img {
            max-height: none;
        }
        .<?php echo $uid; ?> .olo-mm-nav {
            justify-content: center;
            width: 100%;
            padding-bottom: 8px;
        }
        <?php endif; ?>
        <?php if ( $logo_pos === 'split' ) : ?>
        .<?php echo $uid; ?> .olo-mm-nav:not(.olo-mm-nav-left):not(.olo-mm-nav-right) {
            display: none !important;
        }
        .<?php echo $uid; ?> .olo-mm-nav.olo-mm-nav-left,
        .<?php echo $uid; ?> .olo-mm-nav.olo-mm-nav-right {
            flex: none;
            width: auto;
        }
        .<?php echo $uid; ?> .olo-mm-bar {
            justify-content: center;
        }
        .<?php echo $uid; ?> .olo-mm-nav-left { order: 1; }
        .<?php echo $uid; ?> .olo-mm-logo { order: 2; }
        .<?php echo $uid; ?> .olo-mm-nav-right { order: 3; }
        <?php endif; ?>

        /* Logo sticky swap */
        <?php if ( ! empty( $s['logo_sticky'] ) ) : ?>
        .olo-header-sticky .<?php echo $uid; ?> .olo-mm-logo img.olo-mm-logo-default { display: none; }
        .olo-header-sticky .<?php echo $uid; ?> .olo-mm-logo img.olo-mm-logo-sticky { display: block !important; }
        <?php endif; ?>

        /* === Search Icon === */
        .<?php echo $uid; ?> .olo-mm-search-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            padding: 8px;
            background: none;
            border: none;
            color: <?php echo $tc; ?>;
            transition: color .2s;
            order: 90;
            -webkit-appearance: none;
        }
        .<?php echo $uid; ?> .olo-mm-search-icon:hover { color: <?php echo $hc ?: $ac ?: 'var(--olo-color-primary)'; ?>; }
        .<?php echo $uid; ?> .olo-mm-search-icon svg {
            width: 20px; height: 20px; fill: none; stroke: currentColor;
            stroke-width: 2; stroke-linecap: round; stroke-linejoin: round;
        }

        /* === Selettore lingua referenziato (lang_tile_id) === */
        .<?php echo $uid; ?> .olo-mm-lang { display: flex; align-items: center; order: 89; margin-left: 4px; }
        @media (max-width: <?php echo intval( $s['mobile_breakpoint'] ) ?: 1024; ?>px) {
            .<?php echo $uid; ?> .olo-mm-bar .olo-mm-lang { display: none; }
        }
        .<?php echo $uid; ?> .olo-mm-search-expand {
            max-width: 0; overflow: hidden; transition: max-width .3s ease, padding .3s ease;
            display: flex; align-items: center; order: 91;
        }
        .<?php echo $uid; ?> .olo-mm-search-expand.olo-mm-search-open {
            max-width: 300px; padding-left: 8px;
        }
        .<?php echo $uid; ?> .olo-mm-search-expand input {
            border: 1px solid #ddd; border-radius: 4px; padding: 6px 10px;
            font-size: 14px; width: 200px; outline: none;
        }
        .<?php echo $uid; ?> .olo-mm-search-expand input:focus { border-color: <?php echo $ac ?: 'var(--olo-color-primary)'; ?>; }
        <?php
        $search_pos = $s['search_position'] ?? 'navbar';
        if ( $search_pos === 'topbar' ) : ?>
        .<?php echo $uid; ?> .olo-mm-search-icon,
        .<?php echo $uid; ?> .olo-mm-search-expand { display: none !important; }
        <?php endif; ?>

        /* === E1: Ricerca overlay / command palette (search_style: overlay|command) === */
        .<?php echo $uid; ?> .olo-mm-search-overlay {
            position: fixed; inset: 0; z-index: 99999;
            display: flex; align-items: flex-start; justify-content: center;
            padding: 12vh 16px 16px;
        }
        .<?php echo $uid; ?> .olo-mm-search-overlay[hidden] { display: none; }
        .<?php echo $uid; ?> .olo-mm-search-overlay--cmd { align-items: center; padding-top: 16px; }
        .<?php echo $uid; ?> .olo-mm-search-overlay-backdrop {
            position: absolute; inset: 0;
            background: rgba(10,12,20,.55);
            backdrop-filter: blur(4px); -webkit-backdrop-filter: blur(4px);
            animation: olo-mm-so-fade .2s ease;
        }
        .<?php echo $uid; ?> .olo-mm-search-box {
            position: relative; width: 100%; max-width: 600px;
            background: <?php echo $p_bg; ?>; border-radius: 14px;
            box-shadow: 0 24px 70px rgba(0,0,0,.35); overflow: hidden;
            animation: olo-mm-so-pop .22s cubic-bezier(.2,.8,.2,1);
        }
        .<?php echo $uid; ?> .olo-mm-search-overlay--cmd .olo-mm-search-box { max-width: 560px; }
        .<?php echo $uid; ?> .olo-mm-search-form {
            display: flex; align-items: center; gap: 10px;
            padding: 16px 18px; border-bottom: 1px solid rgba(0,0,0,.08);
        }
        .<?php echo $uid; ?> .olo-mm-search-box-icon { display: flex; color: <?php echo $ac ?: 'var(--olo-color-primary, #e1474f)'; ?>; }
        .<?php echo $uid; ?> .olo-mm-search-box-icon svg { width: 22px; height: 22px; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
        .<?php echo $uid; ?> .olo-mm-search-input {
            flex: 1; border: none; outline: none; background: none;
            font-size: 18px; color: var(--olo-color-text, #111827); min-width: 0;
        }
        .<?php echo $uid; ?> .olo-mm-search-kbd {
            font-size: 11px; font-weight: 600; color: var(--olo-color-text-faint, #9ca3af);
            border: 1px solid rgba(0,0,0,.15); border-radius: 5px; padding: 2px 7px; background: rgba(0,0,0,.03);
            flex-shrink: 0;
        }
        .<?php echo $uid; ?> .olo-mm-search-results { max-height: 46vh; overflow-y: auto; }
        .<?php echo $uid; ?> .olo-mm-search-result {
            display: block; padding: 12px 18px; text-decoration: none;
            color: var(--olo-color-text, #1f2937); font-size: 15px;
            border-bottom: 1px solid rgba(0,0,0,.05);
        }
        .<?php echo $uid; ?> .olo-mm-search-result:hover { background: rgba(0,0,0,.04); color: <?php echo $ac ?: 'var(--olo-color-primary, #e1474f)'; ?>; }
        .<?php echo $uid; ?> .olo-mm-search-empty { padding: 16px 18px; color: var(--olo-color-text-faint, #9ca3af); font-size: 14px; }
        /* Il focus si vede su tutta la casella bianca (olo-casella + :focus-within, col suo raggio), non sul
           campo: l'anello delle ricerche (.olo-template input[type=search]:focus, 0,3,1) batteva la regola
           qui sotto (0,3,0) e disegnava un rettangolo attorno al campo, dentro la casella. Lo sfondo
           attorno è scuro e sfocato: l'anello è più pieno di quello delle caselle su fondo chiaro. */
        .<?php echo $uid; ?> .olo-mm-search-box:focus-within { box-shadow: 0 0 0 3px color-mix(in srgb, <?php echo $ac ?: 'var(--olo-color-primary, #e1474f)'; ?> 65%, transparent), 0 24px 70px rgba(0,0,0,.35); }
        .<?php echo $uid; ?> .olo-mm-search-box .olo-mm-search-input:is(:focus, :focus-visible) { border: none; box-shadow: none; outline: none; }
        @media (max-width: 640px) {
            .<?php echo $uid; ?> .olo-mm-search-overlay { padding: 9vh 24px 16px; }
            .<?php echo $uid; ?> .olo-mm-search-form { padding: 13px 16px; }
            .<?php echo $uid; ?> .olo-mm-search-input { font-size: 16px; }
            .<?php echo $uid; ?> .olo-mm-search-kbd { display: none; }
        }
        @keyframes olo-mm-so-fade { from { opacity: 0; } to { opacity: 1; } }
        @keyframes olo-mm-so-pop { from { opacity: 0; transform: translateY(-10px) scale(.98); } to { opacity: 1; transform: translateY(0) scale(1); } }

        /* === E2: Colonna promo/immagine nel mega panel (voce-colonna con classe `mega-promo`) === */
        .<?php echo $uid; ?> .olo-mm-col-promo { display: flex; }
        .<?php echo $uid; ?> .olo-mm-promo {
            display: flex; flex-direction: column; width: 100%;
            text-decoration: none; border-radius: 12px; overflow: hidden;
            background: rgba(0,0,0,.03); transition: transform .25s ease, box-shadow .25s ease;
        }
        .<?php echo $uid; ?> .olo-mm-promo:hover { transform: translateY(-3px); box-shadow: 0 14px 34px rgba(0,0,0,.16); }
        .<?php echo $uid; ?> .olo-mm-promo-media {
            display: block; width: 100%; aspect-ratio: 16 / 10; background-size: cover; background-position: center;
            background-image: linear-gradient(135deg, var(--olo-color-primary, #e1474f), var(--olo-color-dark, #1a1a2e));
        }
        .<?php echo $uid; ?> .olo-mm-promo-body { padding: 14px 16px; display: flex; flex-direction: column; gap: 4px; }
        .<?php echo $uid; ?> .olo-mm-promo-title { font-weight: 700; font-size: 15px; color: var(--olo-color-text, #111827); }
        .<?php echo $uid; ?> .olo-mm-promo-desc { font-size: 13px; color: var(--olo-color-text-faint, #6b7280); line-height: 1.4; }
        .<?php echo $uid; ?> .olo-mm-promo-cta { margin-top: 4px; font-size: 13px; font-weight: 600; color: <?php echo $ac ?: 'var(--olo-color-primary, #e1474f)'; ?>; }

        /* === E3: Badge per-voce (classe `badge-<label>`, es. badge-new → NEW) === */
        .<?php echo $uid; ?> .olo-mm-badge {
            display: inline-block; vertical-align: super;
            margin-left: 5px; padding: 1px 6px;
            font-size: 9px; font-weight: 700; letter-spacing: .04em; line-height: 1.5;
            text-transform: uppercase; border-radius: 999px; white-space: nowrap;
            background: var(--olo-color-primary, #e1474f); color: #fff;
        }
        .<?php echo $uid; ?> .olo-mm-btn .olo-mm-badge { background: rgba(255,255,255,.25); }

        /* Chevron on items with mega panel */
        .<?php echo $uid; ?> .olo-mm-chevron {
            width: 10px; height: 10px;
            opacity: .5;
            transition: transform .25s;
        }
        .<?php echo $uid; ?> .olo-mm-nav > li.olo-mm-open .olo-mm-chevron {
            transform: rotate(180deg);
        }

        /* === Mega Panel === */
        <?php
        // Panel open animation initial state
        $pa_init_opacity  = '0';
        $pa_init_transform = '';
        $pa_init_clip = '';
        $pa_extra_transition = '';
        if ( $p_open_anim === 'fade' ) {
            // default opacity 0 → 1
        } elseif ( $p_open_anim === 'slide-down' ) {
            $pa_init_transform = 'translateY(-12px)';
        } elseif ( $p_open_anim === 'slide-up' ) {
            $pa_init_transform = 'translateY(12px)';
        } elseif ( $p_open_anim === 'scale' ) {
            $pa_init_transform = 'scaleY(0.85)';
        } elseif ( $p_open_anim === 'scale-center' ) {
            $pa_init_transform = 'scale(0.9)';
        } elseif ( $p_open_anim === 'flip' ) {
            $pa_init_transform = 'rotateX(-15deg)';
        } elseif ( $p_open_anim === 'reveal' ) {
            $pa_init_clip = 'inset(0 0 100% 0)';
            $pa_init_opacity = '1';
            $pa_extra_transition = ', clip-path .35s cubic-bezier(.4,0,.2,1)';
        } elseif ( $p_open_anim === 'blur' ) {
            $pa_extra_transition = ', filter .3s ease';
        }
        ?>
        .<?php echo $uid; ?> .olo-mm-panel {
            position: absolute;
            top: calc(100% + <?php echo $p_offset; ?>px);
            <?php if ( $p_origin === 'section' ) : ?>
            min-width: 0; max-width: <?php echo $p_max_w; ?>px;
            <?php else : ?>
            <?php if ( $p_size === 'centered' ) : ?>
            left: 50% !important; transform: translateX(-50%);
            min-width: 600px; max-width: <?php echo $p_max_w; ?>px;
            <?php elseif ( $p_size === 'section' ) : ?>
            left: 0; right: 0; min-width: 0; max-width: none;
            <?php elseif ( $p_size === 'viewport' ) : ?>
            min-width: 0; max-width: none;
            <?php elseif ( $p_size === 'container' ) : ?>
            min-width: 0; max-width: none;
            <?php else : /* auto */ ?>
            <?php if ( $s['panel_width'] !== 'full' ) : ?>
            left: 0; min-width: 600px; max-width: <?php echo $p_max_w; ?>px;
            <?php endif; ?>
            <?php endif; ?>
            <?php endif; ?>
            z-index: 99999;
            background: <?php echo $p_bg; ?>;
            border-radius: <?php echo $p_radius; ?>px;
            padding: <?php echo $p_pad; ?>px;
            <?php if ( $p_bt > 0 ) : ?>border-top: <?php echo $p_bt; ?>px solid <?php echo $p_bc; ?>;<?php endif; ?>
            <?php if ( $p_shadow !== 'none' ) : ?>box-shadow: <?php echo $p_shadow; ?>;<?php endif; ?>
            opacity: <?php echo $pa_init_opacity; ?>;
            <?php if ( $pa_init_transform ) : ?>transform: <?php echo $pa_init_transform; ?><?php echo ( $p_size === 'centered' && $p_origin !== 'section' ) ? ' translateX(-50%)' : ''; ?>;<?php endif; ?>
            <?php if ( $pa_init_clip ) : ?>clip-path: <?php echo $pa_init_clip; ?>;<?php endif; ?>
            <?php if ( $p_open_anim === 'blur' ) : ?>filter: blur(8px);<?php endif; ?>
            visibility: hidden;
            transition: opacity .3s ease, transform .3s ease, visibility .3s<?php echo $pa_extra_transition; ?>;
            pointer-events: none;
            <?php if ( in_array( $p_open_anim, ['scale', 'flip'] ) ) : ?>transform-origin: top center;<?php endif; ?>
            <?php if ( $p_open_anim === 'flip' ) : ?>perspective: 800px;<?php endif; ?>
        }
        <?php if ( $p_open_anim === 'flip' ) : ?>
        .<?php echo $uid; ?> .olo-mm-nav > li { perspective: 800px; }
        <?php endif; ?>
        .<?php echo $uid; ?> .olo-mm-nav > li.olo-mm-open > .olo-mm-panel {
            opacity: 1;
            <?php if ( $p_size === 'centered' && $p_origin !== 'section' ) : ?>
            transform: translateX(-50%);
            <?php else : ?>
            transform: none;
            <?php endif; ?>
            <?php if ( $pa_init_clip ) : ?>clip-path: inset(0 0 0 0);<?php endif; ?>
            <?php if ( $p_open_anim === 'blur' ) : ?>filter: blur(0);<?php endif; ?>
            visibility: visible;
            pointer-events: auto;
        }
        .<?php echo $uid; ?> .olo-mm-grid {
            display: grid;
            grid-template-columns: repeat(<?php echo $p_cols; ?>, 1fr);
            gap: <?php echo $p_pad; ?>px;
        }
        <?php if ( $dividers ) : ?>
        .<?php echo $uid; ?> .olo-mm-col:not(:last-child) {
            border-right: 1px solid rgba(0,0,0,.08);
            padding-right: <?php echo $p_pad; ?>px;
        }
        <?php endif; ?>

        /* Panel headings */
        .<?php echo $uid; ?> .olo-mm-heading {
            font-size: <?php echo $h_size; ?>px;
            font-weight: <?php echo $h_weight; ?>;
            color: <?php echo $h_color; ?>;
            text-transform: <?php echo $h_tt; ?>;
            margin: 0 0 12px;
            padding-bottom: 8px;
            border-bottom: 1px solid rgba(0,0,0,.06);
            line-height: 1.3;
        }
        .<?php echo $uid; ?> .olo-mm-heading a {
            color: inherit;
            text-decoration: none;
        }
        .<?php echo $uid; ?> .olo-mm-heading a:hover {
            color: <?php echo $l_hcolor; ?>;
        }
        /* Panel links */
        .<?php echo $uid; ?> .olo-mm-links {
            list-style: none;
            margin: 0;
            padding: 0;
        }
        .<?php echo $uid; ?> .olo-mm-link {
            display: block;
            padding: <?php echo $l_spacing; ?>px 0;
            color: <?php echo $l_color; ?>;
            font-size: <?php echo $l_size; ?>px;
            text-decoration: none;
            transition: color .15s, padding-left .15s;
            line-height: 1.4;
        }
        .<?php echo $uid; ?> .olo-mm-link:hover {
            color: <?php echo $l_hcolor; ?>;
            padding-left: 4px;
        }
        /* a11y tastiera: anello di focus visibile su link/CTA del megamenu */
        .<?php echo $uid; ?> .olo-mm-link:focus-visible,
        .<?php echo $uid; ?> .olo-mm-btn:focus-visible,
        .<?php echo $uid; ?> .uk-navbar-nav > li > a:focus-visible {
            outline: none;
            box-shadow: 0 0 0 3px color-mix(in srgb, var(--olo-color-primary, #e1474f) 30%, transparent);
            border-radius: 3px;
        }
        .<?php echo $uid; ?> .olo-mm-desc {
            display: block;
            font-size: <?php echo max( $l_size - 2, 11 ); ?>px;
            color: <?php echo $desc_color; ?>;
            margin-top: 2px;
            line-height: 1.3;
        }
        /* Simple dropdown (L1 with children but no grandchildren and not mega) */
        .<?php echo $uid; ?> .olo-mm-dropdown {
            position: absolute;
            top: calc(100% + <?php echo $p_offset; ?>px);
            left: 0;
            min-width: 200px;
            background: <?php echo $p_bg; ?>;
            border-radius: <?php echo $p_radius; ?>px;
            padding: 8px 0;
            <?php if ( $p_shadow !== 'none' ) : ?>box-shadow: <?php echo $p_shadow; ?>;<?php endif; ?>
            opacity: 0;
            visibility: hidden;
            transition: opacity .2s, visibility .2s;
            pointer-events: none;
            z-index: 99999;
        }
        .<?php echo $uid; ?> .olo-mm-nav > li.olo-mm-open > .olo-mm-dropdown {
            opacity: 1;
            visibility: visible;
            pointer-events: auto;
        }
        .<?php echo $uid; ?> .olo-mm-dropdown a {
            display: block;
            padding: 8px 20px;
            color: <?php echo $l_color; ?>;
            font-size: <?php echo $l_size; ?>px;
            text-decoration: none;
            transition: background .15s, color .15s;
        }
        .<?php echo $uid; ?> .olo-mm-dropdown a:hover {
            background: rgba(0,0,0,.04);
            color: <?php echo $l_hcolor; ?>;
        }

        /* Template panel: full viewport width */
        .<?php echo $uid; ?> .olo-mm-panel-tpl {
            max-width: none;
            min-width: 0;
            padding: 0;
            border-radius: 0 0 <?php echo $p_radius; ?>px <?php echo $p_radius; ?>px;
            /* left and width set by JS */
        }
        .<?php echo $uid; ?> .olo-mm-panel-tpl .olo-template {
            margin: 0;
        }

        /* === CTA Buttons === */
        .<?php echo $uid; ?> .olo-mm-btn {
            display: inline-flex;
            align-items: center;
            padding: <?php echo $btn_pad['top']; ?>px <?php echo $btn_pad['right']; ?>px <?php echo $btn_pad['bottom']; ?>px <?php echo $btn_pad['left']; ?>px !important;
            margin-left: <?php echo $btn_ml; ?>px;
            margin-right: <?php echo $btn_mr; ?>px;
            background: <?php echo $btn_bg; ?>;
            color: <?php echo $btn_color; ?> !important;
            border-radius: <?php echo $btn_radius; ?>;
            font-size: <?php echo $btn_fs ?: $fs; ?>px;
            font-weight: <?php echo $btn_fw; ?>;
            <?php if ( $btn_tt !== 'none' ) : ?>text-transform: <?php echo $btn_tt; ?>;<?php endif; ?>
            <?php if ( $btn_lsp ) : ?>letter-spacing: <?php echo $btn_lsp; ?>px;<?php endif; ?>
            <?php if ( $btn_sh !== 'none' ) : ?>box-shadow: <?php echo $btn_sh; ?>;<?php endif; ?>
            text-decoration: none;
            transition: background <?php echo $btn_bg_dur; ?>, transform .15s, box-shadow .2s, color .2s<?php if ( $btn_rad_h ) echo ', ' . $btn_rad_h['transition']; ?>;
            white-space: nowrap;
            <?php if ( $btn_bw > 0 ) : ?>border: <?php echo $btn_bw; ?>px solid <?php echo $btn_bc ?: $btn_color; ?>;<?php endif; ?>
        }
        .<?php echo $uid; ?> .olo-mm-btn:hover {
            <?php if ( $btn_hbg ) : ?>background: <?php echo $btn_hbg; ?>;<?php elseif ( $btn_hfx !== 'none' ) : ?>filter: <?php echo $btn_hfilter; ?>;<?php endif; ?>
            <?php if ( $btn_hc ) : ?>color: <?php echo $btn_hc; ?> !important;<?php endif; ?>
            <?php if ( $btn_hfx === 'lift' ) : ?>transform: translateY(-1px);<?php endif; ?>
            <?php if ( $btn_hfx === 'scale' ) : ?>transform: scale(1.04);<?php endif; ?>
            <?php if ( $btn_hfx === 'glow' ) : ?>box-shadow: 0 6px 20px rgba(15,23,42,.28);<?php endif; ?>
            <?php if ( $btn_rad_h ) : ?>border-radius: <?php echo $btn_rad_h['css']; ?> !important;<?php endif; ?>
        }
        .<?php echo $uid; ?> .olo-mm-btn::after,
        .<?php echo $uid; ?> .olo-mm-btn::before { display: none; }
<?php
        // Barra desktop: i pulsanti stanno in .olo-mm-nav > li > a, la cui «transition: color .2s»
        // (0,2,2) batte quella di .olo-mm-btn (0,2,0) e lo sfondo in hover scattava senza la Durata
        // scelta. Regola alla forza giusta (0,3,2), emessa solo con la Durata salvata: le barre che
        // non la usano restano identiche byte per byte (colonna 0, come i blocchi del menu mobile).
        // Gli effetti hover delle voci che hanno una transizione propria la conservano: «Cornice»
        // (bordo .3s), «Magnetic» (transform .2s ease). «Flip»: il giro di .5s all'entrata sta in
        // una regola :hover (0,4,2) che batte quella dell'effetto (0,3,2), così anche la Durata
        // agisce entrando; a riposo transform 0s, all'uscita il pulsante torna fermo di colpo come
        // le altre voci invece di rigirare all'indietro.
        if ( ( $s['btn_bg_hover_duration'] ?? '' ) !== '' ) :
            $btn_nav_tf   = $he === 'flip' ? 'transform 0s' : ( $he === 'magnetic' ? 'transform .2s ease' : 'transform .15s' );
            $btn_nav_coda = ', box-shadow .2s, color .2s' . ( $he === 'framed' ? ', border-color .3s' : '' ) . ( $btn_rad_h ? ', ' . $btn_rad_h['transition'] : '' );
            ?>
        .<?php echo $uid; ?> .olo-mm-nav > li > a.olo-mm-btn,
        .<?php echo $uid; ?> .olo-mm-nav-left > li > a.olo-mm-btn,
        .<?php echo $uid; ?> .olo-mm-nav-right > li > a.olo-mm-btn { transition: background <?php echo $btn_bg_dur; ?>, <?php echo $btn_nav_tf . $btn_nav_coda; ?>; }
<?php if ( $he === 'flip' ) : ?>
        .<?php echo $uid; ?> .olo-mm-nav > li > a.olo-mm-btn:hover { transition: background <?php echo $btn_bg_dur; ?>, transform .5s ease<?php echo $btn_nav_coda; ?>; }
<?php endif; ?>
<?php endif; ?>

        /* === Hamburger (SVG) === */
        <?php
        $ham_style = esc_attr( $s['hamburger_style'] ?? 'classic' );
        $ham_sz    = intval( $s['hamburger_size'] ?? 28 ) ?: 28;
        ?>
        .<?php echo $uid; ?> .olo-mm-hamburger {
            display: none;
            align-items: center;
            justify-content: center;
            width: <?php echo $ham_sz; ?>px;
            height: <?php echo $ham_sz; ?>px;
            cursor: pointer;
            padding: 0;
            z-index: 10;
            -webkit-appearance: none;
            -moz-appearance: none;
            appearance: none;
        }
        .<?php echo $uid; ?> .olo-mm-hamburger,
        .<?php echo $uid; ?> .olo-mm-hamburger:focus,
        .<?php echo $uid; ?> .olo-mm-hamburger:active,
        .<?php echo $uid; ?> .olo-mm-hamburger:hover {
            background: none !important;
            border: none !important;
            box-shadow: none !important;
            outline: none !important;
        }
        .<?php echo $uid; ?> .olo-mm-ham-svg {
            width: 100%; height: 100%;
            color: <?php echo $ham_color; ?>;
        }
        /* SVG lines/paths transitions */
        .<?php echo $uid; ?> .olo-mm-ham-svg line,
        .<?php echo $uid; ?> .olo-mm-ham-svg path,
        .<?php echo $uid; ?> .olo-mm-ham-svg circle {
            transition: transform .35s ease, opacity .25s ease, cx .35s ease, cy .35s ease, r .35s ease;
            transform-origin: 12px 12px;
        }

        /* ── Classic: 3 linee → X ── */
        .<?php echo $uid; ?> .olo-mm-ham-classic.olo-mm-ham-open .olo-mm-ham-top { transform: translateY(6px) rotate(45deg); }
        .<?php echo $uid; ?> .olo-mm-ham-classic.olo-mm-ham-open .olo-mm-ham-mid { opacity: 0; }
        .<?php echo $uid; ?> .olo-mm-ham-classic.olo-mm-ham-open .olo-mm-ham-bot { transform: translateY(-6px) rotate(-45deg); }

        /* ── Squeeze: linee si restringono poi X ── */
        .<?php echo $uid; ?> .olo-mm-ham-squeeze .olo-mm-ham-svg line { transition: transform .35s ease, opacity .2s ease, x2 .25s ease; }
        .<?php echo $uid; ?> .olo-mm-ham-squeeze.olo-mm-ham-open .olo-mm-ham-top { transform: translateY(6px) rotate(45deg); }
        .<?php echo $uid; ?> .olo-mm-ham-squeeze.olo-mm-ham-open .olo-mm-ham-mid { opacity: 0; transform: scaleX(0); }
        .<?php echo $uid; ?> .olo-mm-ham-squeeze.olo-mm-ham-open .olo-mm-ham-bot { transform: translateY(-6px) rotate(-45deg); }

        /* ── Arrow: freccia indietro ← ── */
        .<?php echo $uid; ?> .olo-mm-ham-arrow.olo-mm-ham-open .olo-mm-ham-top { transform: rotate(-40deg) translate(-4px, 3px) scaleX(0.6); transform-origin: 3px 6px; }
        .<?php echo $uid; ?> .olo-mm-ham-arrow.olo-mm-ham-open .olo-mm-ham-mid { /* rimane */ }
        .<?php echo $uid; ?> .olo-mm-ham-arrow.olo-mm-ham-open .olo-mm-ham-bot { transform: rotate(40deg) translate(-4px, -3px) scaleX(0.6); transform-origin: 3px 18px; }

        /* ── Minimal: 2 linee asimmetriche → X ── */
        .<?php echo $uid; ?> .olo-mm-ham-minimal.olo-mm-ham-open .olo-mm-ham-top { transform: translate(0, 4px) rotate(45deg); transform-origin: 12px 8px; }
        .<?php echo $uid; ?> .olo-mm-ham-minimal.olo-mm-ham-open .olo-mm-ham-bot { transform: translate(0, -4px) rotate(-45deg); transform-origin: 12px 16px; }

        /* ── Dot Grid: 9 punti → X ── */
        .<?php echo $uid; ?> .olo-mm-ham-dot-grid .olo-mm-ham-svg circle { transition: opacity .3s ease, transform .4s ease, cx .4s ease, cy .4s ease; }
        .<?php echo $uid; ?> .olo-mm-ham-dot-grid.olo-mm-ham-open .olo-mm-ham-svg circle { opacity: 0; }
        .<?php echo $uid; ?> .olo-mm-ham-dot-grid.olo-mm-ham-open .olo-mm-ham-d1 { opacity: 1; transform: translate(7px, 7px); }
        .<?php echo $uid; ?> .olo-mm-ham-dot-grid.olo-mm-ham-open .olo-mm-ham-d9 { opacity: 1; transform: translate(-7px, -7px); }
        .<?php echo $uid; ?> .olo-mm-ham-dot-grid.olo-mm-ham-open .olo-mm-ham-d3 { opacity: 1; transform: translate(-7px, 7px); }
        .<?php echo $uid; ?> .olo-mm-ham-dot-grid.olo-mm-ham-open .olo-mm-ham-d7 { opacity: 1; transform: translate(7px, -7px); }

        /* ── Collapse: linea centrale scompare, le altre convergono → X ── */
        .<?php echo $uid; ?> .olo-mm-ham-collapse .olo-mm-ham-mid { transition: transform .2s ease, opacity .15s ease; }
        .<?php echo $uid; ?> .olo-mm-ham-collapse.olo-mm-ham-open .olo-mm-ham-top { transform: translateY(6px) rotate(45deg); }
        .<?php echo $uid; ?> .olo-mm-ham-collapse.olo-mm-ham-open .olo-mm-ham-mid { transform: scaleX(0); opacity: 0; }
        .<?php echo $uid; ?> .olo-mm-ham-collapse.olo-mm-ham-open .olo-mm-ham-bot { transform: translateY(-6px) rotate(-45deg); }

        /* ── Rotate: container ruota 180° poi X ── */
        .<?php echo $uid; ?> .olo-mm-ham-rotate .olo-mm-ham-svg { transition: transform .4s ease; }
        .<?php echo $uid; ?> .olo-mm-ham-rotate.olo-mm-ham-open .olo-mm-ham-svg { transform: rotate(180deg); }
        .<?php echo $uid; ?> .olo-mm-ham-rotate.olo-mm-ham-open .olo-mm-ham-top { transform: translateY(6px) rotate(45deg); }
        .<?php echo $uid; ?> .olo-mm-ham-rotate.olo-mm-ham-open .olo-mm-ham-mid { opacity: 0; }
        .<?php echo $uid; ?> .olo-mm-ham-rotate.olo-mm-ham-open .olo-mm-ham-bot { transform: translateY(-6px) rotate(-45deg); }

        /* ── Elastic: bounce easing ── */
        .<?php echo $uid; ?> .olo-mm-ham-elastic .olo-mm-ham-svg line { transition: transform .5s cubic-bezier(.68,-.55,.27,1.55), opacity .3s ease; }
        .<?php echo $uid; ?> .olo-mm-ham-elastic.olo-mm-ham-open .olo-mm-ham-top { transform: translateY(6px) rotate(45deg); }
        .<?php echo $uid; ?> .olo-mm-ham-elastic.olo-mm-ham-open .olo-mm-ham-mid { opacity: 0; transform: scaleX(0); }
        .<?php echo $uid; ?> .olo-mm-ham-elastic.olo-mm-ham-open .olo-mm-ham-bot { transform: translateY(-6px) rotate(-45deg); }

        /* ── Morph: paths si deformano fluidamente → X ── */
        .<?php echo $uid; ?> .olo-mm-ham-morph .olo-mm-ham-svg path { transition: d .4s cubic-bezier(.25,.1,.25,1), opacity .3s ease; }
        .<?php echo $uid; ?> .olo-mm-ham-morph.olo-mm-ham-open .olo-mm-ham-top { d: path("M4 4L20 20"); }
        .<?php echo $uid; ?> .olo-mm-ham-morph.olo-mm-ham-open .olo-mm-ham-mid { opacity: 0; }
        .<?php echo $uid; ?> .olo-mm-ham-morph.olo-mm-ham-open .olo-mm-ham-bot { d: path("M4 20L20 4"); }

        /* ── Magnetic: keyframe a 2 step (convergenza poi X) ── */
        @keyframes olo-mm-mag-top-<?php echo $uid; ?> {
            0% { transform: none; } 50% { transform: translateY(3px); } 100% { transform: translateY(6px) rotate(45deg); }
        }
        @keyframes olo-mm-mag-bot-<?php echo $uid; ?> {
            0% { transform: none; } 50% { transform: translateY(-3px); } 100% { transform: translateY(-6px) rotate(-45deg); }
        }
        .<?php echo $uid; ?> .olo-mm-ham-magnetic.olo-mm-ham-open .olo-mm-ham-top { animation: olo-mm-mag-top-<?php echo $uid; ?> .4s ease forwards; }
        .<?php echo $uid; ?> .olo-mm-ham-magnetic.olo-mm-ham-open .olo-mm-ham-mid { opacity: 0; transition: opacity .15s ease; }
        .<?php echo $uid; ?> .olo-mm-ham-magnetic.olo-mm-ham-open .olo-mm-ham-bot { animation: olo-mm-mag-bot-<?php echo $uid; ?> .4s ease forwards; }

        /* Hamburger open: paint above overlay/offcanvas, stay in place */
        .<?php echo $uid; ?> .olo-mm-bar {
            position: relative;
            z-index: 99999;
        }

        /* === Off-Canvas Mobile === */
        .<?php echo $uid; ?> .olo-mm-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,.5);
            z-index: 99998;
            opacity: 0;
            pointer-events: none;
            transition: opacity .3s;
        }
        .<?php echo $uid; ?> .olo-mm-overlay.olo-mm-vis {
            opacity: 1;
            pointer-events: auto;
        }
        .<?php echo $uid; ?> .olo-mm-offcanvas {
            position: fixed;
            top: 0;
            <?php echo $mob_side; ?>: 0;
            bottom: 0;
            width: 320px;
            max-width: 85vw;
            background: <?php echo $mob_bg; ?>;
            z-index: 99999;
            transform: translateX(<?php echo $mob_side === 'left' ? '-100%' : '100%'; ?>);
            transition: transform .35s cubic-bezier(.4,0,.2,1);
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
            display: none;
            pointer-events: none;
            flex-direction: column;
        }
        .<?php echo $uid; ?> .olo-mm-offcanvas.olo-mm-vis {
            transform: translateX(0);
            pointer-events: auto;
        }
        /* Off-canvas header */
        .<?php echo $uid; ?> .olo-mm-oc-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 20px;
            border-bottom: 1px solid rgba(255,255,255,.08);
        }
        .<?php echo $uid; ?> .olo-mm-oc-logo img {
            height: <?php echo $mob_logo_h; ?>px;
            width: auto;
            display: block;
        }
        .<?php echo $uid; ?> .olo-mm-oc-close {
            background: none;
            border: none;
            color: <?php echo $mob_tc; ?>;
            font-size: 28px;
            cursor: pointer;
            padding: 0;
            line-height: 1;
            opacity: 1;
            transition: opacity .2s;
            z-index: 10;
            position: relative;
        }
        .<?php echo $uid; ?> .olo-mm-oc-close svg {
            display: block;
            stroke: <?php echo $mob_tc; ?>;
        }
        .<?php echo $uid; ?> .olo-mm-oc-close:hover {
            opacity: 1;
        }
        .<?php echo $uid; ?> .olo-mm-oc-actions {
            display: flex; align-items: center; gap: 12px;
        }
        .<?php echo $uid; ?> .olo-mm-oc-search-btn {
            background: none; border: none; cursor: pointer; padding: 4px;
            color: <?php echo $mob_tc; ?>; display: flex; align-items: center;
        }
        .<?php echo $uid; ?> .olo-mm-oc-search-btn svg {
            width: 22px; height: 22px; fill: none; stroke: <?php echo $mob_tc; ?>;
            stroke-width: 2; stroke-linecap: round; stroke-linejoin: round;
        }
        .<?php echo $uid; ?> .olo-mm-oc-search {
            display: none;
            padding: 12px 20px; border-bottom: 1px solid rgba(255,255,255,.08);
        }
        .<?php echo $uid; ?> .olo-mm-oc-search.olo-mm-oc-search-vis {
            display: block;
        }
        .<?php echo $uid; ?> .olo-mm-oc-search form {
            display: flex; gap: 8px;
        }
        .<?php echo $uid; ?> .olo-mm-oc-search input {
            flex: 1; padding: 10px 14px; background: rgba(255,255,255,.08);
            border: 1px solid rgba(255,255,255,.15); border-radius: 6px;
            color: <?php echo $mob_tc; ?>; font-size: 15px; outline: none;
        }
        .<?php echo $uid; ?> .olo-mm-oc-search input:focus {
            border-color: <?php echo $mob_acc; ?>;
        }
        .<?php echo $uid; ?> .olo-mm-oc-search button {
            background: none; border: none; color: <?php echo $mob_tc; ?>; cursor: pointer; padding: 4px;
            display: flex; align-items: center;
        }
        .<?php echo $uid; ?> .olo-mm-oc-search button svg {
            width: 20px; height: 20px; fill: none; stroke: <?php echo $mob_tc; ?>;
            stroke-width: 2; stroke-linecap: round; stroke-linejoin: round;
        }
        /* Mobile nav list */
        .<?php echo $uid; ?> .olo-mm-mob-nav,
        .<?php echo $uid; ?> .olo-mm-mob-nav li {
            list-style: none !important;
            margin: 0;
        }
        .<?php echo $uid; ?> .olo-mm-mob-nav {
            padding: 12px 0;
        }
        <?php if ( $sep_style !== 'none' ) : ?>
        .<?php echo $uid; ?> .olo-mm-mob-nav > li {
            <?php if ( $sep_style === 'gradient' ) : ?>
            border-bottom: none;
            position: relative;
            <?php else : ?>
            border-bottom: 1px <?php echo $sep_style === 'line' ? 'solid' : esc_attr( $sep_style ); ?> rgba(255,255,255,.08);
            <?php endif; ?>
        }
        <?php if ( $sep_style === 'gradient' ) : ?>
        .<?php echo $uid; ?> .olo-mm-mob-nav > li::after {
            content: ''; display: block; height: 1px;
            background: linear-gradient(90deg, transparent 0%, rgba(255,255,255,.12) 20%, rgba(255,255,255,.12) 80%, transparent 100%);
        }
        <?php endif; ?>
        <?php endif; ?>
        .<?php echo $uid; ?> .olo-mm-mob-nav > li > a,
        .<?php echo $uid; ?> .olo-mm-mob-nav > li > .olo-mm-mob-toggle,
        .<?php echo $uid; ?> .olo-mm-mob-nav > li > .olo-mm-mob-item > a {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 14px 20px;
            color: <?php echo $mob_tc; ?>;
            font-size: <?php echo $mob_fs; ?>px;
            font-weight: 500;
            text-decoration: none;
            transition: background .15s;
            cursor: pointer;
            border: none;
            background: none;
            width: 100%;
            text-align: left;
        }
        .<?php echo $uid; ?> .olo-mm-mob-nav > li > a:hover,
        .<?php echo $uid; ?> .olo-mm-mob-nav > li > .olo-mm-mob-toggle:hover {
            background: rgba(255,255,255,.05);
        }
        /* Voce della pagina corrente (anche la madre di una sottopagina): accento mobile */
        .<?php echo $uid; ?> .olo-mm-mob-nav > li.olo-mm-dp-active > a,
        .<?php echo $uid; ?> .olo-mm-mob-nav > li.olo-mm-dp-active > .olo-mm-mob-toggle,
        .<?php echo $uid; ?> .olo-mm-mob-nav a[aria-current="page"] {
            color: <?php echo $mob_acc; ?>;
        }
        .<?php echo $uid; ?> .olo-mm-mob-cta-item {
            padding: 8px 20px;
        }
        .<?php echo $uid; ?> .olo-mm-mob-cta-link {
            display: block !important;
            text-align: center;
            padding: <?php echo $btn_pad['top']; ?>px <?php echo $btn_pad['right']; ?>px <?php echo $btn_pad['bottom']; ?>px <?php echo $btn_pad['left']; ?>px !important;
            background: <?php echo $btn_bg; ?> !important;
            color: <?php echo $btn_color; ?> !important;
            border-radius: <?php echo $btn_radius; ?>;
            font-weight: 600;
            font-size: 15px;
            text-decoration: none;
        }
        .<?php echo $uid; ?> .olo-mm-mob-chevron {
            display: flex; align-items: center; flex-shrink: 0;
            <?php if ( $tgl_color ) : ?>color: <?php echo $tgl_color; ?>;<?php endif; ?>
            <?php if ( $tgl_pos === 'left' ) : ?>order: -1; margin-right: 8px;<?php endif; ?>
        }
        .<?php echo $uid; ?> .olo-mm-mob-chevron .olo-mm-toggle-icon {
            display: flex; transition: transform .3s ease;
        }
        .<?php echo $uid; ?> .olo-mm-mob-chevron .olo-mm-toggle-icon svg,
        .<?php echo $uid; ?> .olo-mm-mob-chevron .olo-mm-toggle-open svg,
        .<?php echo $uid; ?> .olo-mm-mob-chevron .olo-mm-toggle-close svg {
            display: block; width: 100%; height: 100%;
        }
        .<?php echo $uid; ?> .olo-mm-mob-chevron .olo-mm-toggle-open,
        .<?php echo $uid; ?> .olo-mm-mob-chevron .olo-mm-toggle-close { display: flex; }
        <?php if ( in_array( $tgl_style, [ 'chevron', 'arrow', 'caret', 'bracket' ] ) ) : ?>
        .<?php echo $uid; ?> .olo-mm-mob-open > .olo-mm-mob-toggle .olo-mm-mob-chevron .olo-mm-toggle-icon {
            transform: rotate(<?php echo $tgl_rot; ?>deg);
        }
        <?php else : ?>
        .<?php echo $uid; ?> .olo-mm-mob-open > .olo-mm-mob-toggle .olo-mm-mob-chevron .olo-mm-toggle-open { display: none !important; }
        .<?php echo $uid; ?> .olo-mm-mob-open > .olo-mm-mob-toggle .olo-mm-mob-chevron .olo-mm-toggle-close { display: flex !important; }
        <?php endif; ?>
        /* Sub-items */
        .<?php echo $uid; ?> .olo-mm-mob-sub {
            max-height: 0;
            overflow: hidden;
            transition: max-height .35s ease;
            background: rgba(0,0,0,.15);
        }
        .<?php echo $uid; ?> .olo-mm-mob-open > .olo-mm-mob-sub {
            max-height: 800px;
        }
        .<?php echo $uid; ?> .olo-mm-mob-sub .olo-mm-mob-heading {
            padding: 10px 20px 6px 32px;
            color: <?php echo $mob_hc; ?>;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            border-left: 2px solid <?php echo $mob_acc; ?>;
            margin: 4px 0 0;
        }
        .<?php echo $uid; ?> .olo-mm-mob-sub a {
            display: block;
            padding: 10px 20px 10px 36px;
            color: <?php echo $mob_tc; ?>;
            font-size: 14px;
            text-decoration: none;
            opacity: .85;
            transition: opacity .15s, padding-left .15s;
        }
        .<?php echo $uid; ?> .olo-mm-mob-sub a:hover {
            opacity: 1;
            padding-left: 40px;
        }

        /* === Responsive === */
        <?php $mob_style = $s['mobile_style'] ?? 'offcanvas'; ?>
        @media (max-width: <?php echo $bp; ?>px) {
            .<?php echo $uid; ?> .olo-mm-nav,
            .<?php echo $uid; ?> .olo-mm-nav-left,
            .<?php echo $uid; ?> .olo-mm-nav-right {
                display: none !important;
            }
            .<?php echo $uid; ?> .olo-mm-search-icon,
            .<?php echo $uid; ?> .olo-mm-search-expand { display: none !important; }
            .<?php echo $uid; ?> .olo-mm-hamburger {
                display: flex !important;
                order: 999;
            }
            <?php if ( 'left' === ( $s['hamburger_side'] ?? 'right' ) ) : // «A sinistra, prima del logo», come nei negozi grandi ?>
            .<?php echo $uid; ?> .olo-mm-hamburger { order: -2; margin-right: .375rem; }
            <?php endif; ?>
            <?php if ( ! empty( $s['mobile_search'] ) ) : ?>
            .<?php echo $uid; ?> .olo-mm-mobile-search { display: flex !important; }
            <?php endif; ?>
            <?php if ( ( $s['button_mode'] ?? 'none' ) !== 'none' && ( $s['mobile_bar_cta'] ?? true ) ) : // «Pulsante nella barra mobile» (1.4.932) ?>
            .<?php echo $uid; ?> .olo-mm-mobile-cta { display: flex !important; }
            <?php endif; ?>
            <?php
            // «Altezza min sul telefono» (1.4.946): vuota = quella della barra, come prima. Una barra alta 116 px sul
            // telefono si mangiava un settimo dello schermo (coro Paganella, 2 nov 2026).
            $mob_h = intval( $s['mobile_nav_height'] ?? 0 );
            if ( $mob_h > 0 ) : ?>
            <?php // «html» davanti: la regola della barra che si stringe scorrendo viene dopo e a parità di peso vinceva ?>
            .<?php echo $uid; ?> .olo-mm-bar, html .olo-header-sticky .<?php echo $uid; ?> .olo-mm-bar { min-height: <?php echo max( 40, $mob_h ); ?>px; }
            <?php endif; ?>
            <?php if ( ! empty( $s['mobile_bar_logo'] ) ) : ?>
            .<?php echo $uid; ?> .olo-mm-mobile-logo { display: flex !important; }
            .<?php echo $uid; ?> .olo-mm-logo { display: none !important; }
            <?php endif; ?>
            <?php if ( $mob_style === 'offcanvas' ) : ?>
            .<?php echo $uid; ?> .olo-mm-overlay { display: block; }
            .<?php echo $uid; ?> .olo-mm-offcanvas { display: flex; }
            <?php elseif ( $mob_style === 'dropdown' ) : ?>
            .<?php echo $uid; ?> .olo-mm-dropdown-panel { display: block; }
            .<?php echo $uid; ?> .olo-mm-overlay,
            .<?php echo $uid; ?> .olo-mm-offcanvas { display: none !important; }
            <?php elseif ( $mob_style === 'fullscreen' ) : ?>
            .<?php echo $uid; ?> .olo-mm-fullscreen { display: block; }
            .<?php echo $uid; ?> .olo-mm-overlay,
            .<?php echo $uid; ?> .olo-mm-offcanvas { display: none !important; }
            <?php endif; ?>
        }

        /* === Mobile Dropdown Panel === */
        <?php
        $mob_ip  = $this->pad_int( $s['mobile_item_padding'] ?? null, 16 ) ?: 16;
        $mob_sep = ! empty( $s['mobile_separator'] ?? true );
        $mob_drop_bg = $this->safe_color_css( $s['panel_bg'] ?? '' ) ?: 'var(--olo-color-background, #ffffff)';
        $mob_drop_tc = $this->safe_color_css( $s['mobile_text_color'] ?? '' ) ?: 'var(--olo-color-text, #222)';
        ?>
        .<?php echo $uid; ?> .olo-mm-dropdown-panel {
            display: none;
            position: absolute; top: 100%; left: 0; right: 0;
            background: <?php echo $mob_drop_bg; ?>;
            max-height: 0; overflow: hidden;
            transition: max-height .4s cubic-bezier(.4,0,.2,1);
            z-index: 99999; box-shadow: 0 4px 16px rgba(0,0,0,.1);
        }
        .<?php echo $uid; ?>.olo-mm-mob-active .olo-mm-dropdown-panel {
            display: block !important;
            max-height: calc(100vh - <?php echo $nav_h ?: 60; ?>px);
            max-height: calc(100dvh - <?php echo $nav_h ?: 60; ?>px);
            overflow-y: auto;
        }
        .<?php echo $uid; ?> .olo-mm-dropdown-panel .olo-mm-dp-nav {
            list-style: none; margin: 0; padding: 0;
        }
        .<?php echo $uid; ?> .olo-mm-dropdown-panel .olo-mm-dp-nav > li {
            <?php if ( $sep_style !== 'none' ) : ?>
            <?php if ( $sep_style === 'gradient' ) : ?>
            position: relative;
            <?php else : ?>
            border-bottom: 1px <?php echo $sep_style === 'line' ? 'solid' : esc_attr( $sep_style ); ?> rgba(0,0,0,.08);
            <?php endif; ?>
            <?php endif; ?>
        }
        <?php if ( $sep_style === 'gradient' ) : ?>
        .<?php echo $uid; ?> .olo-mm-dropdown-panel .olo-mm-dp-nav > li::after {
            content: ''; display: block; height: 1px;
            background: linear-gradient(90deg, transparent 0%, rgba(0,0,0,.08) 20%, rgba(0,0,0,.08) 80%, transparent 100%);
        }
        <?php endif; ?>
        .<?php echo $uid; ?> .olo-mm-dp-item {
            display: flex; align-items: center;
        }
        .<?php echo $uid; ?> .olo-mm-dp-item a,
        .<?php echo $uid; ?> .olo-mm-dp-nav > li > a {
            display: block; flex: 1;
            padding: <?php echo $mob_ip; ?>px <?php echo $mob_ip + 8; ?>px;
            color: <?php echo $mob_drop_tc; ?>; text-decoration: none;
            font-size: <?php echo $mob_fs; ?>px; font-weight: 500; line-height: 1.4;
        }
        .<?php echo $uid; ?> .olo-mm-dp-nav li.olo-mm-dp-active > a,
        .<?php echo $uid; ?> .olo-mm-dp-nav li.olo-mm-dp-active > .olo-mm-dp-item > a {
            color: <?php echo $mob_acc; ?>;
        }
        .<?php echo $uid; ?> .olo-mm-dp-chevron {
            background: none; border: none; cursor: pointer;
            padding: <?php echo $mob_ip; ?>px;
            color: <?php echo $tgl_color ?: 'var(--olo-color-text-muted, #999)'; ?>;
            display: flex; align-items: center; flex-shrink: 0;
            -webkit-appearance: none; outline: none;
            <?php if ( $tgl_pos === 'left' ) : ?>order: -1;<?php endif; ?>
        }
        .<?php echo $uid; ?> .olo-mm-dp-chevron:focus { outline: none !important; box-shadow: none !important; }
        .<?php echo $uid; ?> .olo-mm-dp-chevron .olo-mm-toggle-icon {
            display: flex; transition: transform .3s ease;
        }
        .<?php echo $uid; ?> .olo-mm-dp-chevron .olo-mm-toggle-icon svg,
        .<?php echo $uid; ?> .olo-mm-dp-chevron .olo-mm-toggle-open svg,
        .<?php echo $uid; ?> .olo-mm-dp-chevron .olo-mm-toggle-close svg {
            display: block;
        }
        .<?php echo $uid; ?> .olo-mm-dp-chevron .olo-mm-toggle-open,
        .<?php echo $uid; ?> .olo-mm-dp-chevron .olo-mm-toggle-close { display: flex; }
        <?php if ( in_array( $tgl_style, [ 'chevron', 'arrow', 'caret', 'bracket' ] ) ) : ?>
        .<?php echo $uid; ?> li.olo-mm-dp-sub-open > .olo-mm-dp-item > .olo-mm-dp-chevron .olo-mm-toggle-icon {
            transform: rotate(<?php echo $tgl_rot; ?>deg);
        }
        <?php else : ?>
        .<?php echo $uid; ?> li.olo-mm-dp-sub-open > .olo-mm-dp-item > .olo-mm-dp-chevron .olo-mm-toggle-open { display: none !important; }
        .<?php echo $uid; ?> li.olo-mm-dp-sub-open > .olo-mm-dp-item > .olo-mm-dp-chevron .olo-mm-toggle-close { display: flex !important; }
        <?php endif; ?>
        .<?php echo $uid; ?> .olo-mm-dp-sub {
            max-height: 0; overflow: hidden;
            transition: max-height .35s cubic-bezier(.4,0,.2,1);
            background: rgba(0,0,0,.02);
            list-style: none !important; padding-left: 0;
        }
        .<?php echo $uid; ?> li.olo-mm-dp-sub-open > .olo-mm-dp-sub { max-height: 500px; }
        .<?php echo $uid; ?> .olo-mm-dp-sub li a {
            padding: <?php echo max(8,$mob_ip-4); ?>px <?php echo $mob_ip+8; ?>px <?php echo max(8,$mob_ip-4); ?>px <?php echo $mob_ip+28; ?>px;
            color: <?php echo $mob_drop_tc; ?>; text-decoration: none;
            font-size: <?php echo max(14,$mob_fs-2); ?>px; font-weight: 400; opacity: .85; display: block;
        }
        .<?php echo $uid; ?> .olo-mm-dp-sub li a:hover { opacity: 1; color: <?php echo $mob_acc; ?>; }

        /* Pannelli mobili: lo scorrimento resta nel pannello, altezza dello schermo visibile
           (dvh: la barra di Safari non copre il fondo), margini di notch e barra Home. */
        .<?php echo $uid; ?> .olo-mm-offcanvas,
        .<?php echo $uid; ?> .olo-mm-fullscreen,
        .<?php echo $uid; ?> .olo-mm-dropdown-panel { overscroll-behavior: contain; }
        .<?php echo $uid; ?> .olo-mm-offcanvas:focus,
        .<?php echo $uid; ?> .olo-mm-fullscreen:focus,
        .<?php echo $uid; ?> .olo-mm-dropdown-panel:focus { outline: none; }
        .<?php echo $uid; ?> .olo-mm-offcanvas,
        .<?php echo $uid; ?> .olo-mm-fullscreen { padding-bottom: env(safe-area-inset-bottom, 0px); }
        .<?php echo $uid; ?> .olo-mm-oc-header,
        .<?php echo $uid; ?> .olo-mm-fs-header { margin-top: env(safe-area-inset-top, 0px); }

<?php
        // Pannello, fondo, pulsanti fissi, hamburger, voci: solo ciò che è impostato esce.
        $oc_w      = absint( $s['mobile_panel_width'] ?? 320 );
        $ov_col    = $this->safe_color_css( $s['mobile_overlay_color'] ?? '' );
        $ov_blur   = min( 30, absint( $s['mobile_overlay_blur'] ?? 0 ) );
        $lk_weight = in_array( (string) ( $s['mobile_link_weight'] ?? '' ), [ '300', '400', '500', '600', '700', '800' ], true ) ? (string) $s['mobile_link_weight'] : '';
        $hb_box    = in_array( $s['hamburger_box'] ?? 'none', [ 'circle', 'square', 'pill' ], true ) ? $s['hamburger_box'] : '';
        $hb_bg     = $this->safe_color_css( $s['hamburger_box_bg'] ?? '' ) ?: 'color-mix(in srgb, currentColor 12%, transparent)';
        if ( $oc_w && 320 !== $oc_w ) : ?>
        .<?php echo $uid; ?> .olo-mm-offcanvas { width: <?php echo max( 240, min( 560, $oc_w ) ); ?>px; }
<?php endif; if ( $ov_col || $ov_blur ) : ?>
        .<?php echo $uid; ?> .olo-mm-overlay {<?php if ( $ov_col ) : ?> background: <?php echo $ov_col; ?>;<?php endif; ?><?php if ( $ov_blur ) : ?> -webkit-backdrop-filter: blur(<?php echo $ov_blur; ?>px); backdrop-filter: blur(<?php echo $ov_blur; ?>px);<?php endif; ?> }
<?php endif; if ( ! empty( $s['mobile_btn_sticky'] ) ) : ?>
        /* Pulsanti fissi in fondo al pannello (lo script li impila: ognuno sopra i seguenti) */
        .<?php echo $uid; ?>.olo-mm-btn-fissi li.olo-mm-mob-btn-li { position: sticky; z-index: 2; }
        .<?php echo $uid; ?>.olo-mm-btn-fissi .olo-mm-offcanvas li.olo-mm-mob-btn-li,
        .<?php echo $uid; ?>.olo-mm-btn-fissi .olo-mm-fullscreen li.olo-mm-mob-btn-li { background: <?php echo $mob_bg; ?>; }
        .<?php echo $uid; ?>.olo-mm-btn-fissi .olo-mm-dropdown-panel li.olo-mm-mob-btn-li { background: <?php echo $mob_drop_bg; ?>; }
        .<?php echo $uid; ?>.olo-mm-btn-fissi li.olo-mm-btn-primo { box-shadow: 0 -12px 16px -12px rgba(0,0,0,.35); }
<?php endif; if ( $lk_weight ) : ?>
        .<?php echo $uid; ?> .olo-mm-mob-nav > li > a, .<?php echo $uid; ?> .olo-mm-mob-nav > li > .olo-mm-mob-toggle, .<?php echo $uid; ?> .olo-mm-mob-item > a,
        .<?php echo $uid; ?> .olo-mm-dp-nav > li > a, .<?php echo $uid; ?> .olo-mm-dp-nav > li > .olo-mm-dp-item > a,
        .<?php echo $uid; ?> .olo-mm-fs-nav > li > a, .<?php echo $uid; ?> .olo-mm-fs-nav > li > .olo-mm-dp-item > a { font-weight: <?php echo $lk_weight; ?>; }
<?php endif; if ( '' !== $mob_link_fam && 'fullscreen' !== ( $s['mobile_style'] ?? 'offcanvas' ) ) : ?>
        .<?php echo $uid; ?> .olo-mm-mob-nav > li > a, .<?php echo $uid; ?> .olo-mm-mob-nav > li > .olo-mm-mob-toggle, .<?php echo $uid; ?> .olo-mm-mob-item > a,
        .<?php echo $uid; ?> .olo-mm-dp-nav > li > a, .<?php echo $uid; ?> .olo-mm-dp-nav > li > .olo-mm-dp-item > a { font-family: <?php echo $mob_link_fam; ?>; }
<?php endif; if ( '' !== trim( (string) ( $s['hamburger_label'] ?? '' ) ) ) : ?>
        /* Hamburger con etichetta: l'icona tiene la sua misura, il testo segue */
        .<?php echo $uid; ?> .olo-mm-hamburger.olo-mm-ham-con-label { width: auto; gap: .5rem; color: <?php echo $ham_color; ?>; }
        .<?php echo $uid; ?> .olo-mm-ham-con-label .olo-mm-ham-svg { width: <?php echo $ham_sz; ?>px; height: <?php echo $ham_sz; ?>px; flex: none; }
        .<?php echo $uid; ?> .olo-mm-ham-label { font-size: 13px; font-weight: 600; letter-spacing: .06em; text-transform: uppercase; line-height: 1; }
<?php endif; if ( $hb_box ) : ?>
        /* Hamburger con fondo */
        .<?php echo $uid; ?> .olo-mm-hamburger.olo-mm-ham-box,
        .<?php echo $uid; ?> .olo-mm-hamburger.olo-mm-ham-box:hover,
        .<?php echo $uid; ?> .olo-mm-hamburger.olo-mm-ham-box:focus,
        .<?php echo $uid; ?> .olo-mm-hamburger.olo-mm-ham-box:active { background: <?php echo $hb_bg; ?> !important; color: <?php echo $ham_color; ?>; box-sizing: content-box; padding: <?php echo 'pill' === $hb_box ? '8px 14px' : '8px'; ?>; border-radius: <?php echo 'circle' === $hb_box || 'pill' === $hb_box ? '999px' : '10px'; ?>; }
<?php endif; ?>
        /* Fuoco da tastiera sull'hamburger (le regole sopra lo toglievano a ogni stato) */
        .<?php echo $uid; ?> .olo-mm-hamburger:focus-visible { outline: 2px solid currentColor !important; outline-offset: 3px; }
        <?php if ( self::anteprima_aperta( $s ) ) : ?>
        /* Anteprima del builder: il pannello resta aperto senza animazioni */
        .<?php echo $uid; ?>.olo-mm-anteprima .olo-mm-offcanvas, .<?php echo $uid; ?>.olo-mm-anteprima .olo-mm-fullscreen,
        .<?php echo $uid; ?>.olo-mm-anteprima .olo-mm-dropdown-panel, .<?php echo $uid; ?>.olo-mm-anteprima .olo-mm-overlay { transition: none !important; }
        <?php endif; ?>
        /* Sottomenu chiusi: anche invisibili, non solo alti 0 (Tab ci entrava). */
        .<?php echo $uid; ?> .olo-mm-mob-sub,
        .<?php echo $uid; ?> .olo-mm-dp-sub { visibility: hidden; transition: max-height .35s ease, visibility 0s linear .35s; }
        .<?php echo $uid; ?> .olo-mm-mob-open > .olo-mm-mob-sub,
        .<?php echo $uid; ?> li.olo-mm-dp-sub-open > .olo-mm-dp-sub { visibility: visible; transition: max-height .35s ease, visibility 0s; }
        /* Voce genitore come link (la freccia a parte apre il sottomenu) */
        .<?php echo $uid; ?> .olo-mm-mob-item { display: flex; align-items: stretch; }
        .<?php echo $uid; ?> .olo-mm-mob-item > a { flex: 1; min-height: 44px; }
        .<?php echo $uid; ?> li.olo-mm-dp-active > .olo-mm-mob-item > a { color: <?php echo $mob_acc; ?>; }
        .<?php echo $uid; ?> .olo-mm-mob-item > .olo-mm-mob-toggle {
            display: flex; align-items: center; justify-content: center; min-width: 52px; padding: 0 1rem;
            background: none; border: 0; color: <?php echo $mob_tc; ?>; cursor: pointer;
        }
        .<?php echo $uid; ?> .olo-mm-mob-item > .olo-mm-mob-toggle .olo-mm-mob-chevron { margin: 0; order: 0; }
        <?php if ( in_array( $tgl_style, [ 'chevron', 'arrow', 'caret', 'bracket' ], true ) ) : ?>
        .<?php echo $uid; ?> .olo-mm-mob-open > .olo-mm-mob-item .olo-mm-toggle-icon { transform: rotate(<?php echo $tgl_rot; ?>deg); }
        <?php else : ?>
        .<?php echo $uid; ?> .olo-mm-mob-open > .olo-mm-mob-item .olo-mm-toggle-open { display: none !important; }
        .<?php echo $uid; ?> .olo-mm-mob-open > .olo-mm-mob-item .olo-mm-toggle-close { display: flex !important; }
        <?php endif; ?>
        /* Sottomenu sempre aperti: niente frecce, i genitori sono link o titoli */
        .<?php echo $uid; ?>.olo-mm-sub-open .olo-mm-mob-sub,
        .<?php echo $uid; ?>.olo-mm-sub-open .olo-mm-dp-sub { max-height: none; visibility: visible; }
        .<?php echo $uid; ?>.olo-mm-sub-open .olo-mm-mob-chevron,
        .<?php echo $uid; ?>.olo-mm-sub-open .olo-mm-dp-chevron { display: none !important; }
        .<?php echo $uid; ?>.olo-mm-sub-open .olo-mm-mob-toggle { pointer-events: none; }
        .<?php echo $uid; ?>.olo-mm-sub-open .olo-mm-mob-item > .olo-mm-mob-toggle { display: none; }
        <?php if ( 'drill' === ( $s['mobile_submenu'] ?? 'accordion' ) ) :
            $drill_tc   = 'dropdown' === ( $s['mobile_style'] ?? 'offcanvas' ) ? $mob_drop_tc : $mob_tc;
            $drill_side = 'dropdown' === ( $s['mobile_style'] ?? 'offcanvas' ) ? ( $mob_ip + 8 ) : ( 'fullscreen' === ( $s['mobile_style'] ?? 'offcanvas' ) ? 24 : 20 );
        ?>
        /* Sottomenu a pannelli: il livello entra da destra, «Indietro» torna su */
        .<?php echo $uid; ?> .olo-mm-drill { color: <?php echo $drill_tc; ?>; animation: olo-mm-drill-in-<?php echo $uid; ?> .28s cubic-bezier(.2,.7,.2,1); }
        .<?php echo $uid; ?> .olo-mm-drill-ritorno { animation: olo-mm-drill-back-<?php echo $uid; ?> .28s cubic-bezier(.2,.7,.2,1); }
        @keyframes olo-mm-drill-in-<?php echo $uid; ?> { from { transform: translateX(32px); opacity: 0; } to { transform: none; opacity: 1; } }
        @keyframes olo-mm-drill-back-<?php echo $uid; ?> { from { transform: translateX(-32px); opacity: 0; } to { transform: none; opacity: 1; } }
        @media (prefers-reduced-motion: reduce) { .<?php echo $uid; ?> .olo-mm-drill, .<?php echo $uid; ?> .olo-mm-drill-ritorno { animation: none; } }
        .<?php echo $uid; ?> .olo-mm-drill-back {
            display: inline-flex; align-items: center; gap: .25rem; min-height: 44px; margin: .25rem 0 0; padding: 0 <?php echo $drill_side; ?>px;
            background: none; border: 0; color: inherit; font: inherit; font-size: 14px; opacity: .75; cursor: pointer;
        }
        .<?php echo $uid; ?> .olo-mm-drill-back:hover { opacity: 1; }
        .<?php echo $uid; ?> .olo-mm-drill-back svg { width: 18px; height: 18px; flex: none; }
        .<?php echo $uid; ?> .olo-mm-drill-title {
            padding: 2px <?php echo $drill_side; ?>px 10px; font-size: 12px; font-weight: 700; letter-spacing: .08em;
            text-transform: uppercase; color: <?php echo $mob_acc; ?>;
        }
        .<?php echo $uid; ?> .olo-mm-drill-heading {
            padding: 1rem <?php echo $drill_side; ?>px 4px; font-size: 11px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; opacity: .65;
        }
        <?php endif; ?>

        /* === Fullscreen Mobile === */
        .<?php echo $uid; ?> .olo-mm-fullscreen {
            display: none;
            position: fixed; top: 0; left: 0; right: 0; bottom: 0;
            background: <?php echo $mob_bg; ?>;
            z-index: 99999;
            opacity: 0; visibility: hidden;
            transition: opacity .4s ease, visibility .4s ease;
            overflow-y: auto;
            padding: 0;
        }
        .<?php echo $uid; ?>.olo-mm-mob-active .olo-mm-fullscreen {
            display: block !important; opacity: 1; visibility: visible;
        }
        /* Fullscreen header: logo + close */
        .<?php echo $uid; ?> .olo-mm-fs-header {
            display: flex; align-items: center; justify-content: space-between;
            padding: 16px 24px; border-bottom: 1px solid color-mix(in srgb, <?php echo $mob_tc; ?> 10%, transparent);
        }
        .<?php echo $uid; ?> .olo-mm-fs-logo img {
            max-height: 40px; width: auto;
        }
        /* Nome o logo del sito nei pannelli aperti, col colore del testo del pannello (quello del nome
           nella barra è pensato per il fondo della barra: sul pannello spariva, scuro su scuro). Il nome
           scala come nella barra e non spinge fuori il pulsante di chiusura. */
        .<?php echo $uid; ?> .olo-mm-oc-header,
        .<?php echo $uid; ?> .olo-mm-fs-header { gap: 16px; }
        .<?php echo $uid; ?> .olo-mm-oc-logo,
        .<?php echo $uid; ?> .olo-mm-fs-logo { display: flex; align-items: center; min-width: 0; color: <?php echo $mob_tc; ?>; text-decoration: none; }
        .<?php echo $uid; ?> .olo-mm-oc-logo .olo-mm-logo-text,
        .<?php echo $uid; ?> .olo-mm-fs-logo .olo-mm-logo-text {
            font-size: clamp(16px, 6.4vw, <?php echo max( 12, min( 40, absint( $s['logo_text_size'] ?? 19 ) ) ); ?>px) !important;
            overflow: hidden; text-overflow: ellipsis;
        }
        .<?php echo $uid; ?> .olo-mm-oc-actions,
        .<?php echo $uid; ?> .olo-mm-fs-close { flex-shrink: 0; }
        .<?php echo $uid; ?> .olo-mm-fs-close {
            background: none; border: none; color: <?php echo $mob_tc; ?>; cursor: pointer; padding: 4px;
        }
        /* Fullscreen search */
        .<?php echo $uid; ?> .olo-mm-fs-search {
            padding: 16px 24px;
        }
        .<?php echo $uid; ?> .olo-mm-fs-search form {
            display: flex; background: color-mix(in srgb, <?php echo $mob_tc; ?> 10%, transparent); border-radius: 8px; overflow: hidden;
        }
        .<?php echo $uid; ?> .olo-mm-fs-search input {
            flex: 1; padding: 12px 16px; background: transparent; border: none; color: <?php echo $mob_tc; ?>; font-size: 16px; outline: none;
        }
        <?php // Fondo e segnaposto dal colore del testo del pannello: bianchi trasparenti, sui pannelli chiari sparivano. ?>
        .<?php echo $uid; ?> .olo-mm-fs-search input::placeholder { color: color-mix(in srgb, <?php echo $mob_tc; ?> 60%, transparent); }
        /* La pillola (campo + lente) mostra il focus tutta intera; il campo dentro resta nudo */
        .<?php echo $uid; ?> .olo-mm-fs-search form:focus-within { box-shadow: 0 0 0 3px color-mix(in srgb, <?php echo $mob_acc; ?> 65%, transparent); }
        .<?php echo $uid; ?> .olo-mm-fs-search form input:is(:focus, :focus-visible) { border: none; box-shadow: none; outline: none; }
        .<?php echo $uid; ?> .olo-mm-fs-search button {
            background: none; border: none; padding: 12px 16px; cursor: pointer;
        }
        .<?php echo $uid; ?> .olo-mm-fs-search svg {
            width: 20px; height: 20px; stroke: <?php echo $mob_tc; ?>; fill: none; stroke-width: 2;
        }
        .<?php echo $uid; ?> .olo-mm-fullscreen .olo-mm-fs-nav {
            list-style: none; margin: 0; padding: 0 24px; counter-reset: olommfs;
        }
        .<?php echo $uid; ?> .olo-mm-fs-nav > li > a,
        .<?php echo $uid; ?> .olo-mm-fs-nav > li > .olo-mm-dp-item > a {
            display: block; padding: 14px 0;
            color: <?php echo $mob_tc; ?>; text-decoration: none;
            font-size: <?php echo $mob_link_size > 0 ? $mob_link_size : 22; ?>px;
            <?php if ( $mob_link_fam !== '' ) : ?>font-family: <?php echo $mob_link_fam; ?>; font-weight: 400; letter-spacing: .02em;<?php else : ?>font-weight: 600;<?php endif; ?>
            border-bottom: 1px solid color-mix(in srgb, <?php echo $mob_tc; ?> 10%, transparent);
        }
        /* Voce della pagina corrente (anche la madre di una sottopagina): accento mobile */
        .<?php echo $uid; ?> .olo-mm-fs-nav li.olo-mm-dp-active > a,
        .<?php echo $uid; ?> .olo-mm-fs-nav li.olo-mm-dp-active > .olo-mm-dp-item > a,
        .<?php echo $uid; ?> .olo-mm-fs-nav a[aria-current="page"] {
            color: <?php echo $mob_acc; ?>;
        }
        .<?php echo $uid; ?> .olo-mm-numbered .olo-mm-fs-nav > li { counter-increment: olommfs; }
        .<?php echo $uid; ?> .olo-mm-numbered .olo-mm-fs-nav > li > a::before,
        .<?php echo $uid; ?> .olo-mm-numbered .olo-mm-fs-nav > li > .olo-mm-dp-item > a::before {
            content: counter(olommfs, decimal-leading-zero);
            color: <?php echo $mob_acc; ?>; font-family: var(--olo-font-family, sans-serif);
            font-size: 12px; font-weight: 600; letter-spacing: .1em; margin-right: 16px; vertical-align: middle;
        }
        .<?php echo $uid; ?> .olo-mm-fs-foot {
            margin-top: auto; padding: 24px; border-top: 1px solid color-mix(in srgb, <?php echo $mob_tc; ?> 10%, transparent);
            display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;
        }
        .<?php echo $uid; ?> .olo-mm-fs-foot span { color: <?php echo $mob_hc; ?>; font-size: 12px; letter-spacing: .04em; }
        .<?php echo $uid; ?> .olo-mm-fs-foot a { color: <?php echo $mob_acc; ?>; font-weight: 600; font-size: 13px; text-decoration: none; }
        .<?php echo $uid; ?>.olo-mm-mob-active .olo-mm-fullscreen { display: flex !important; flex-direction: column; }
        /* Freccia dei sottomenu a tutto schermo: il «Colore indicatore», se no il testo del pannello a metà
           (prima bianco fisso: sui pannelli chiari non si vedeva, 5 dic 2026). Coi colori di sempre resta identica. */
        .<?php echo $uid; ?> .olo-mm-fullscreen .olo-mm-dp-chevron { color: <?php echo $tgl_color ?: 'color-mix(in srgb, ' . $mob_tc . ' 50%, transparent)'; ?>; }
        .<?php echo $uid; ?> .olo-mm-fullscreen .olo-mm-dp-sub {
            background: color-mix(in srgb, <?php echo $mob_tc; ?> 5%, transparent);
        }
        .<?php echo $uid; ?> .olo-mm-fullscreen .olo-mm-dp-sub li a {
            color: <?php echo $mob_tc; ?>; opacity: .7;
            padding-left: 20px; font-size: 18px;
        }
<?php
        // I blocchi qui sotto partono dalla colonna 0: dove non servono non lasciano nemmeno
        // uno spazio, e l'HTML delle tile che non li usano resta identico byte per byte.
        // Descrizioni delle voci nel menu del telefono (testo_voce_mobile): titolo e riga piccola in un blocco solo,
        // così numeri e frecce dei disegni delle voci restano ai lati. Il colore segue la voce (anche la corrente).
        if ( ! empty( $s['show_descriptions'] ) ) : ?>
        .<?php echo $uid; ?> .olo-mm-voce { display: inline-block; vertical-align: middle; min-width: 0; max-width: 100%; }
        .<?php echo $uid; ?> .olo-mm-mob-nav > li > .olo-mm-mob-toggle { text-align: start; }
        .<?php echo $uid; ?> .olo-mm-mob-desc {
            display: block; margin-top: .2em; font-family: var(--olo-font-family, inherit); font-size: 13px; font-weight: 400;
            line-height: 1.35; letter-spacing: normal; text-transform: none; white-space: normal;
            color: color-mix(in srgb, currentColor 70%, transparent);
        }
<?php endif; ?>
<?php
        // Fullscreen: niente scorrimento laterale col dito.
        if ( $mob_style === 'fullscreen' ) : ?>
        .<?php echo $uid; ?> .olo-mm-fullscreen { overflow-x: hidden; }
<?php endif; ?>
<?php
        // Selettore lingua anche nel Fullscreen (riga propria sotto la testata: accanto a logo
        // e X non entra a 320-375 px) e in cima al Dropdown, allineato alle voci. order 0:
        // .olo-mm-lang ha order 89, nella colonna flex del Fullscreen lo porterebbe in fondo.
        if ( $has_lang && $mob_style === 'offcanvas' ) : ?>
        .<?php echo $uid; ?> .olo-mm-oc-actions > .olo-mm-lang { order: -1; }
<?php elseif ( $has_lang && $mob_style === 'fullscreen' ) : ?>
        .<?php echo $uid; ?> .olo-mm-fullscreen > .olo-mm-lang { order: 0; margin: 0; padding: 16px 24px 0; }
<?php elseif ( $has_lang && $mob_style === 'dropdown' ) : ?>
        .<?php echo $uid; ?> .olo-mm-dropdown-panel > .olo-mm-lang { margin: 0; padding: <?php echo $mob_ip; ?>px <?php echo $mob_ip + 8; ?>px 0; }
<?php endif; ?>
<?php
        // Lingue nel menu mobile: i formati diversi da «Come la tile» prendono i colori del
        // pannello (testo e accento), non le caselle chiare della tile; «In fondo» dopo le voci.
        $lang_fmt = self::formato_lingue_mobile( $s );
        $lang_pad = 'dropdown' === $mob_style ? $mob_ip . 'px ' . ( $mob_ip + 8 ) . 'px' : ( 'fullscreen' === $mob_style ? '16px 24px' : '16px 20px' );
        if ( $has_lang && ( 'inline' !== $lang_fmt || 'bottom' === ( $s['mobile_lang_pos'] ?? 'top' ) ) ) : ?>
        .<?php echo $uid; ?> .olo-mm-offcanvas .olo-mm-lang, .<?php echo $uid; ?> .olo-mm-fullscreen .olo-mm-lang { color: <?php echo $mob_tc; ?>; }
        .<?php echo $uid; ?> .olo-mm-dropdown-panel .olo-mm-lang { color: <?php echo $mob_drop_tc; ?>; }
        .<?php echo $uid; ?> .olo-mm-lang--plain .olsb-item, .<?php echo $uid; ?> .olo-mm-lang--dropdown .olsb-trigger { color: inherit; }
        .<?php echo $uid; ?> .olo-mm-lang--codes .olsb-switcher { gap: .5rem; }
        .<?php echo $uid; ?> .olo-mm-lang--codes .olsb-item { background: transparent; color: inherit; border: 1px solid color-mix(in srgb, currentColor 30%, transparent); border-radius: 100vmax; padding: .5rem 1rem; min-height: 36px; }
        .<?php echo $uid; ?> .olo-mm-lang--codes .olsb-item.olsb-active { background: <?php echo $mob_acc; ?>; border-color: <?php echo $mob_acc; ?>; color: var(--olo-color-primary-contrast, #ffffff); }
        .<?php echo $uid; ?> .olo-mm-lang--codes .olsb-item:hover, .<?php echo $uid; ?> .olo-mm-lang--names .olsb-item:hover { transform: none; box-shadow: none; }
        .<?php echo $uid; ?> .olo-mm-lang--names { flex: 1 1 100%; }
        .<?php echo $uid; ?> .olo-mm-lang--names .olsb-switcher { display: flex; flex-direction: column; align-items: stretch; gap: 0; width: 100%; }
        .<?php echo $uid; ?> .olo-mm-lang--names .olsb-item { opacity: 1; padding: .5rem 0; min-height: 44px; border-bottom: 1px solid color-mix(in srgb, currentColor 12%, transparent); border-radius: 0; color: inherit; font-size: 16px; }
        .<?php echo $uid; ?> .olo-mm-lang--names .olsb-item:not(.olsb-active) { opacity: .8; }
        .<?php echo $uid; ?> .olo-mm-lang--names .olsb-label { font-size: inherit; opacity: 1; margin-left: .25rem; flex: 1; }
        .<?php echo $uid; ?> .olo-mm-lang.olo-mm-lang--names .olsb-item.olsb-active { color: <?php echo $mob_acc; ?>; font-weight: 700; }
        .<?php echo $uid; ?> .olo-mm-lang--names .olsb-item.olsb-active::after { content: ""; width: 12px; height: 6px; margin-right: .25rem; border: solid currentColor; border-width: 0 0 2px 2px; transform: translateY(-2px) rotate(-45deg); }
        .<?php echo $uid; ?> .olo-mm-offcanvas > .olo-mm-lang, .<?php echo $uid; ?> .olo-mm-fullscreen > .olo-mm-lang.olo-mm-lang--bottom, .<?php echo $uid; ?> .olo-mm-dropdown-panel > .olo-mm-lang.olo-mm-lang--bottom { order: 0; margin: 0; padding: <?php echo $lang_pad; ?>; }
<?php endif; ?>
<?php
        // Pulsanti nel menu mobile (link extra con «Stile pulsante»). Le regole delle voci
        // (0,2,2) vincevano su .olo-mm-btn (0,2,0): il pulsante prendeva grandezza, font e
        // filetto delle voci e, senza andare a capo, usciva dallo schermo. Regola propria
        // (0,3,2), uguale nei tre stili: font del pulsante, a capo e centrato, larghezza scelta,
        // niente filetto né numero, margini laterali 0 (allineato alle voci), gap fra i pulsanti.
        // Lo sfondo in hover va ridichiarato alla stessa forza (0,4,2): la regola del pannello
        // batte .olo-mm-btn:hover (0,3,0), e nell'Off-canvas il velo chiaro delle voci lo copriva.
        // gap .25em (uno spazio: 4 px a 16 px, come la barra): nel flex lo spazio fra «Carrello»
        // e il conteggio (<span class="olo-mm-cart-count">) cade in coda al testo e sparirebbe.
        if ( $mob_btns ) : ?>
        /* === Pulsanti nel menu mobile === */
        .<?php echo $uid; ?> .olo-mm-fs-nav > li.olo-mm-mob-btn-li,
        .<?php echo $uid; ?> .olo-mm-mob-nav > li.olo-mm-mob-btn-li,
        .<?php echo $uid; ?> .olo-mm-dropdown-panel .olo-mm-dp-nav > li.olo-mm-mob-btn-li {
            margin-top: <?php echo $mob_btn_gap; ?>px;
            border-bottom: 0;
        }
        .<?php echo $uid; ?> .olo-mm-mob-nav > li.olo-mm-mob-btn-li { padding: 0 20px; }
        .<?php echo $uid; ?> .olo-mm-dropdown-panel .olo-mm-dp-nav > li.olo-mm-mob-btn-li { padding: 0 <?php echo $mob_ip + 8; ?>px; }
        .<?php echo $uid; ?> .olo-mm-fs-nav > li.olo-mm-mob-btn-li:last-child,
        .<?php echo $uid; ?> .olo-mm-mob-nav > li.olo-mm-mob-btn-li:last-child,
        .<?php echo $uid; ?> .olo-mm-dropdown-panel .olo-mm-dp-nav > li.olo-mm-mob-btn-li:last-child { padding-bottom: <?php echo $mob_btn_gap; ?>px; }
<?php if ( $sep_style === 'gradient' ) : ?>
        .<?php echo $uid; ?> .olo-mm-mob-nav > li.olo-mm-mob-btn-li::after,
        .<?php echo $uid; ?> .olo-mm-dropdown-panel .olo-mm-dp-nav > li.olo-mm-mob-btn-li::after { content: none; }
<?php endif; ?>
        .<?php echo $uid; ?> .olo-mm-fs-nav > li > a.olo-mm-btn,
        .<?php echo $uid; ?> .olo-mm-dp-nav > li > a.olo-mm-btn,
        .<?php echo $uid; ?> .olo-mm-mob-nav > li > a.olo-mm-btn {
            display: <?php echo $mob_btn_w === 'auto' ? 'inline-flex' : 'flex'; ?>;
            align-items: center;
            justify-content: center;
            gap: .25em;
            box-sizing: border-box;
            width: <?php echo $mob_btn_w === 'auto' ? 'auto' : '100%'; ?>;
            max-width: 100%;
            margin: 0;
            background: <?php echo $btn_bg; ?>;
            border: <?php echo $btn_bw > 0 ? $btn_bw . 'px solid ' . ( $btn_bc ?: $btn_color ) : '0'; ?>;
            font-family: inherit;
            font-size: <?php echo $mob_btn_fs; ?>px;
            font-weight: <?php echo $btn_fw; ?>;
            letter-spacing: <?php echo $btn_lsp ? $btn_lsp . 'px' : 'normal'; ?>;
            text-transform: <?php echo $btn_tt; ?>;
            line-height: 1.3;
            text-align: center;
            white-space: normal;
            overflow-wrap: anywhere;
            transition: background <?php echo $btn_bg_dur; ?>, transform .15s, box-shadow .2s, color .2s<?php if ( $btn_rad_h ) echo ', ' . $btn_rad_h['transition']; ?>;
        }
        .<?php echo $uid; ?> .olo-mm-fs-nav > li > a.olo-mm-btn:hover,
        .<?php echo $uid; ?> .olo-mm-dp-nav > li > a.olo-mm-btn:hover,
        .<?php echo $uid; ?> .olo-mm-mob-nav > li > a.olo-mm-btn:hover { background: <?php echo $btn_hbg ?: $btn_bg; ?>; }
        .<?php echo $uid; ?> .olo-mm-fs-nav > li > a.olo-mm-btn:focus-visible,
        .<?php echo $uid; ?> .olo-mm-dp-nav > li > a.olo-mm-btn:focus-visible,
        .<?php echo $uid; ?> .olo-mm-mob-nav > li > a.olo-mm-btn:focus-visible {
            outline: 2px solid <?php echo $mob_acc; ?>;
            outline-offset: 2px;
            border-radius: <?php echo $btn_radius; ?>;
        }
<?php if ( $mob_numbers ) : ?>
        .<?php echo $uid; ?> .olo-mm-numbered .olo-mm-fs-nav > li.olo-mm-mob-btn-li { counter-increment: none; }
        .<?php echo $uid; ?> .olo-mm-numbered .olo-mm-fs-nav > li > a.olo-mm-btn::before { content: none; }
<?php endif; ?>
<?php endif; ?>

        /* === Mobile bar extras (logo + search) === */
        .<?php echo $uid; ?> .olo-mm-mobile-logo {
            display: none; align-items: center; order: -1; margin-right: auto;
            /* il nome può stringersi: il pulsante del menu no (vedi sotto) */
            min-width: 0;
        }
        /* Sul telefono il nome del marchio scala con la larghezza invece di spingere fuori il
           pulsante del menu (con un nome lungo e il pulsante d'azione l'hamburger finiva a 0 px). */
        .<?php echo $uid; ?> .olo-mm-mobile-logo .olo-mm-logo-text {
            font-size: clamp(16px, 6.4vw, <?php echo max( 12, min( 40, absint( $s['logo_text_size'] ?? 19 ) ) ); ?>px) !important;
            overflow: hidden; text-overflow: ellipsis;
        }
        .<?php echo $uid; ?> .olo-mm-mobile-logo .olo-mm-mark { margin-right: calc(var(--olo-mm-mark-s) * .42); }
        .<?php echo $uid; ?> .olo-mm-hamburger,
        .<?php echo $uid; ?> .olo-mm-mobile-search,
        .<?php echo $uid; ?> .olo-mm-mobile-cta { flex-shrink: 0; }
        .<?php echo $uid; ?> .olo-mm-mobile-logo img {
            /* height esplicita, non solo max-height: gli SVG senza width/height
               intrinseci (solo viewBox) collasserebbero a 0 con il solo max-height. */
            height: <?php echo $mob_logo_h; ?>px; max-height: <?php echo $mob_logo_h; ?>px; width: auto; display: block;
            /* quando la barra è stretta (pulsante d'azione largo) il logo si stringe ma resta in proporzione: prima l'altezza
               restava fissa e il disegno si schiacciava in larghezza (Tes.la a 360 px, 3 nov 2026) */
            object-fit: contain; object-position: left center;
        }
        .<?php echo $uid; ?> .olo-mm-mobile-search {
            display: none; align-items: center; padding: 8px; cursor: pointer;
            background: none; border: none; -webkit-appearance: none; order: 998;
        }
        .<?php echo $uid; ?> .olo-mm-mobile-search svg {
            width: 22px; height: 22px; fill: none; stroke: <?php echo $ham_color; ?>;
            stroke-width: 2; stroke-linecap: round; stroke-linejoin: round;
        }
        .<?php echo $uid; ?> .olo-mm-mobile-cta {
            display: none; align-items: center; gap: 8px; order: 85;
        }
        .<?php echo $uid; ?> .olo-mm-mobile-cta .olo-mm-mob-btn {
            font-size: 13px;
            /* !important: deve vincere sul padding !important della base .olo-mm-btn */
            padding: <?php echo max( 4, $btn_pad['top'] - 2 ); ?>px <?php echo max( 8, $btn_pad['right'] - 4 ); ?>px <?php echo max( 4, $btn_pad['bottom'] - 2 ); ?>px <?php echo max( 8, $btn_pad['left'] - 4 ); ?>px !important;
        }
        .<?php echo $uid; ?> .olo-mm-mob-search-panel {
            display: none; padding: 10px <?php echo $bar_po['right']; ?>px 10px <?php echo $bar_po['left']; ?>px;
            background: <?php echo $mob_drop_bg; ?>;
        }
        .<?php echo $uid; ?>.olo-mm-search-active .olo-mm-mob-search-panel { display: flex; }
        .<?php echo $uid; ?> .olo-mm-mob-search-panel form {
            display: flex; gap: 8px; width: 100%;
        }
        .<?php echo $uid; ?> .olo-mm-mob-search-panel input {
            flex: 1; padding: 10px 14px; border: 1px solid #ddd;
            border-radius: 6px; font-size: 15px; outline: none;
        }
        .<?php echo $uid; ?> .olo-mm-mob-search-panel button {
            background: <?php echo $nav_bg ?: $mob_bg; ?>;
            border: none; border-radius: 6px; padding: 0 14px; cursor: pointer;
        }
        .<?php echo $uid; ?> .olo-mm-mob-search-panel button svg {
            width: 18px; height: 18px; stroke: #fff; fill: none; stroke-width: 2;
        }

        /* === Sticky === */
        <?php if ( ! empty( $s['sticky'] ) ) : ?>
        .olo-header-sticky .<?php echo $uid; ?> .olo-mm-bar {
            <?php if ( $sticky_bg ) : ?>background: <?php echo $sticky_bg; ?>;<?php endif; ?>
            <?php $stc = $this->safe_color_css( $s['sticky_text_color'] ?? '' ); if ( $stc ) : ?>color: <?php echo $stc; ?>;<?php endif; ?>
        }
        <?php if ( $stc ) : ?>
        .olo-header-sticky .<?php echo $uid; ?> .olo-mm-nav > li > a { color: <?php echo $stc; ?>; }
        <?php endif; ?>
        <?php if ( ! empty( $s['sticky_shrink'] ) ) : ?>
        .olo-header-sticky .<?php echo $uid; ?> .olo-mm-bar {
            min-height: <?php echo max( 40, ( $nav_h ?: 60 ) - 16 ); ?>px;
            transition: min-height .3s ease, background .3s ease;
        }
        .olo-header-sticky .<?php echo $uid; ?> .olo-mm-logo img {
            max-width: <?php echo max( 80, $logo_w - 30 ); ?>px;
        }
        <?php endif; ?>
        <?php endif; ?>

        <?php /* Hamburger styles are now SVG-based, defined above */ ?>

        <?php
        // ── HOVER EFFECTS (nuovi 6) ──
        $he = $s['hover_effect'] ?? 'none';
        $he_color = $this->safe_color( $s['hover_effect_color'] ) ?: 'var(--olo-color-primary, #e1474f)';
        $he_h = intval( $s['hover_effect_height'] ?? 2 );
        $he_pad = $this->pad_int( $s['hover_effect_padding'] ?? null, 8 );
        ?>
        <?php if ( $he === 'highlight' ) : ?>
        .<?php echo $uid; ?> .olo-mm-nav > li > a::after {
            content: ''; position: absolute; left: -<?php echo $he_pad; ?>px; bottom: 0; width: calc(100% + <?php echo $he_pad * 2; ?>px); height: 100%;
            background: <?php echo $he_color; ?>; opacity: .12; border-radius: 4px;
            transform: scaleX(0); transform-origin: left; transition: transform .3s ease;
            z-index: -1;
        }
        .<?php echo $uid; ?> .olo-mm-nav > li > a:hover::after,
        .<?php echo $uid; ?> .olo-mm-nav > li.olo-mm-active > a::after { transform: scaleX(1); }
        <?php elseif ( $he === 'fill-up' ) : ?>
        .<?php echo $uid; ?> .olo-mm-nav > li > a::after {
            content: ''; position: absolute; left: -<?php echo $he_pad; ?>px; bottom: 0; width: calc(100% + <?php echo $he_pad * 2; ?>px); height: 0;
            background: <?php echo $he_color; ?>; opacity: .15; border-radius: 4px;
            transition: height .3s ease; z-index: -1;
        }
        .<?php echo $uid; ?> .olo-mm-nav > li > a:hover::after,
        .<?php echo $uid; ?> .olo-mm-nav > li.olo-mm-active > a::after { height: 100%; }
        <?php elseif ( $he === 'flip' ) : ?>
        .<?php echo $uid; ?> .olo-mm-nav > li > a { perspective: 600px; }
        .<?php echo $uid; ?> .olo-mm-nav > li > a:hover { transform: rotateX(360deg); transition: transform .5s ease; }
        <?php elseif ( $he === 'glitch' ) : ?>
        .<?php echo $uid; ?> .olo-mm-nav > li > a { position: relative; }
        .<?php echo $uid; ?> .olo-mm-nav > li > a::before,
        .<?php echo $uid; ?> .olo-mm-nav > li > a::after {
            content: attr(data-text); position: absolute; left: 0; top: 0;
            width: 100%; height: 100%; overflow: hidden;
            opacity: 0; transition: opacity .2s;
        }
        .<?php echo $uid; ?> .olo-mm-nav > li > a::before { color: #ff0000; transform: translate(-2px, -1px); }
        .<?php echo $uid; ?> .olo-mm-nav > li > a::after { color: #0000ff; transform: translate(2px, 1px); }
        .<?php echo $uid; ?> .olo-mm-nav > li > a:hover::before,
        .<?php echo $uid; ?> .olo-mm-nav > li > a:hover::after { opacity: .7; }
        <?php elseif ( $he === 'magnetic' ) : ?>
        .<?php echo $uid; ?> .olo-mm-nav > li > a {
            transition: transform .2s ease;
            transform: translate(var(--mm-mx, 0), var(--mm-my, 0));
        }
        <?php elseif ( $he === 'underline-grow' ) : ?>
        .<?php echo $uid; ?> .olo-mm-nav > li > a::after {
            content: ''; position: absolute; bottom: 0; left: 0; width: 100%;
            height: 1px; background: <?php echo $he_color; ?>;
            transition: height .25s ease, background .25s ease;
        }
        .<?php echo $uid; ?> .olo-mm-nav > li > a:hover::after,
        .<?php echo $uid; ?> .olo-mm-nav > li.olo-mm-active > a::after {
            height: <?php echo max(3, $he_h + 1); ?>px;
        }
        <?php endif; ?>

        <?php
        // ── FULLSCREEN ANIMATIONS ──
        if ( $fs_anim === 'slide-left' ) : ?>
        .<?php echo $uid; ?> .olo-mm-fullscreen { transform: translateX(-100%); opacity: 1; visibility: hidden; transition: transform .5s cubic-bezier(.4,0,.2,1), visibility .5s; }
        .<?php echo $uid; ?>.olo-mm-mob-active .olo-mm-fullscreen { transform: translateX(0); visibility: visible; }
        <?php elseif ( $fs_anim === 'slide-right' ) : ?>
        .<?php echo $uid; ?> .olo-mm-fullscreen { transform: translateX(100%); opacity: 1; visibility: hidden; transition: transform .5s cubic-bezier(.4,0,.2,1), visibility .5s; }
        .<?php echo $uid; ?>.olo-mm-mob-active .olo-mm-fullscreen { transform: translateX(0); visibility: visible; }
        <?php elseif ( $fs_anim === 'slide-up' ) : ?>
        .<?php echo $uid; ?> .olo-mm-fullscreen { transform: translateY(100%); opacity: 1; visibility: hidden; transition: transform .5s cubic-bezier(.4,0,.2,1), visibility .5s; }
        .<?php echo $uid; ?>.olo-mm-mob-active .olo-mm-fullscreen { transform: translateY(0); visibility: visible; }
        <?php elseif ( $fs_anim === 'curtain' ) : ?>
        .<?php echo $uid; ?> .olo-mm-fullscreen { opacity: 1; visibility: hidden; }
        .<?php echo $uid; ?> .olo-mm-fullscreen::before,
        .<?php echo $uid; ?> .olo-mm-fullscreen::after {
            content: ''; position: fixed; left: 0; width: 100%; height: 50%;
            background: <?php echo $mob_bg; ?>; z-index: -1;
            transform: scaleY(0); transition: transform .5s cubic-bezier(.4,0,.2,1);
        }
        .<?php echo $uid; ?> .olo-mm-fullscreen::before { top: 0; transform-origin: top; }
        .<?php echo $uid; ?> .olo-mm-fullscreen::after { bottom: 0; transform-origin: bottom; }
        .<?php echo $uid; ?>.olo-mm-mob-active .olo-mm-fullscreen { visibility: visible; }
        .<?php echo $uid; ?>.olo-mm-mob-active .olo-mm-fullscreen::before,
        .<?php echo $uid; ?>.olo-mm-mob-active .olo-mm-fullscreen::after { transform: scaleY(1); }
        <?php elseif ( $fs_anim === 'circular' ) : ?>
        .<?php echo $uid; ?> .olo-mm-fullscreen {
            clip-path: circle(0% at var(--burger-x, 95%) var(--burger-y, 5%));
            opacity: 1; visibility: hidden;
            transition: clip-path .6s cubic-bezier(.4,0,.2,1), visibility .6s;
        }
        .<?php echo $uid; ?>.olo-mm-mob-active .olo-mm-fullscreen {
            clip-path: circle(150% at var(--burger-x, 95%) var(--burger-y, 5%));
            visibility: visible;
        }
        <?php elseif ( $fs_anim === 'diagonal' ) : ?>
        .<?php echo $uid; ?> .olo-mm-fullscreen {
            clip-path: polygon(0 0, 0 0, 0 100%, 0 100%);
            opacity: 1; visibility: hidden;
            transition: clip-path .5s cubic-bezier(.4,0,.2,1), visibility .5s;
        }
        .<?php echo $uid; ?>.olo-mm-mob-active .olo-mm-fullscreen {
            clip-path: polygon(0 0, 200% 0, 100% 100%, 0 100%);
            visibility: visible;
        }
        <?php endif; ?>

        <?php
        // ── STAGGER VOCI MENU ──
        if ( $items_anim !== 'none' ) :
            $init_transform = '';
            $init_filter = '';
            if ( $items_anim === 'fade-down' ) $init_transform = 'translateY(-20px)';
            elseif ( $items_anim === 'fade-up' ) $init_transform = 'translateY(20px)';
            elseif ( $items_anim === 'slide-left' ) $init_transform = 'translateX(-30px)';
            elseif ( $items_anim === 'slide-right' ) $init_transform = 'translateX(30px)';
            elseif ( $items_anim === 'scale' ) $init_transform = 'scale(0.8)';
            elseif ( $items_anim === 'blur' ) $init_filter = 'blur(10px)';
        ?>
        .<?php echo $uid; ?> .olo-mm-fs-nav > li,
        .<?php echo $uid; ?> .olo-mm-dp-nav > li {
            opacity: 0;
            <?php if ( $init_transform ) : ?>transform: <?php echo $init_transform; ?>;<?php endif; ?>
            <?php if ( $init_filter ) : ?>filter: <?php echo $init_filter; ?>;<?php endif; ?>
            transition: opacity .4s ease, transform .4s ease<?php echo $init_filter ? ', filter .4s ease' : ''; ?>;
        }
        .<?php echo $uid; ?>.olo-mm-mob-active .olo-mm-fs-nav > li,
        .<?php echo $uid; ?>.olo-mm-mob-active .olo-mm-dp-nav > li {
            opacity: 1; transform: none; filter: none;
        }
        <?php for ( $i = 1; $i <= 15; $i++ ) :
            $delay = ( $i - 1 ) * $items_stagger;
        ?>
        .<?php echo $uid; ?>.olo-mm-mob-active .olo-mm-fs-nav > li:nth-child(<?php echo $i; ?>),
        .<?php echo $uid; ?>.olo-mm-mob-active .olo-mm-dp-nav > li:nth-child(<?php echo $i; ?>) { transition-delay: <?php echo $delay; ?>ms; }
        <?php endfor; ?>
        <?php endif; ?>

        <?php
        // ── OFFCANVAS DIREZIONI EXTRA ──
        if ( $mob_slide_dir === 'top' ) : ?>
        .<?php echo $uid; ?> .olo-mm-offcanvas {
            left: 0; right: 0; top: 0; bottom: auto;
            width: 100%; height: 100vh; height: 100dvh; max-width: none;
            transform: translateY(-100%);
        }
        .<?php echo $uid; ?> .olo-mm-offcanvas.olo-mm-vis { transform: translateY(0); }
        <?php elseif ( $mob_slide_dir === 'bottom' ) : ?>
        /* Dal basso (bottom sheet): alto quanto serve, fino all'85% dello schermo, maniglia in cima */
        .<?php echo $uid; ?> .olo-mm-offcanvas {
            left: 0; right: 0; top: auto; bottom: 0;
            width: 100%; max-width: none; height: auto; max-height: 85vh; max-height: 85dvh;
            border-radius: 1.25rem 1.25rem 0 0;
            transform: translateY(100%);
        }
        .<?php echo $uid; ?> .olo-mm-offcanvas.olo-mm-vis { transform: translateY(0); }
        .<?php echo $uid; ?> .olo-mm-offcanvas::before {
            content: ""; display: block; flex: none; width: 40px; height: 4px; border-radius: 2px;
            margin: .5rem auto 0; background: color-mix(in srgb, <?php echo $mob_tc; ?> 35%, transparent);
        }
        <?php endif; ?>
        <?php if ( $oc_fullscreen ) : ?>
        .<?php echo $uid; ?> .olo-mm-offcanvas {
            width: 100vw; height: 100vh; height: 100dvh; max-width: none;
            left: 0; right: 0;
            <?php if ( $fs_anim === 'fade' ) : ?>
            transform: none; opacity: 0;
            transition: opacity .4s ease, visibility .4s;
            <?php elseif ( $fs_anim === 'slide-left' ) : ?>
            transform: translateX(-100%);
            transition: transform .5s cubic-bezier(.4,0,.2,1), visibility .5s;
            <?php elseif ( $fs_anim === 'slide-right' ) : ?>
            transform: translateX(100%);
            transition: transform .5s cubic-bezier(.4,0,.2,1), visibility .5s;
            <?php elseif ( $fs_anim === 'slide-up' ) : ?>
            transform: translateY(100%);
            transition: transform .5s cubic-bezier(.4,0,.2,1), visibility .5s;
            <?php elseif ( $fs_anim === 'circular' ) : ?>
            transform: none;
            clip-path: circle(0% at var(--burger-x, 95%) var(--burger-y, 5%));
            transition: clip-path .6s cubic-bezier(.4,0,.2,1), visibility .6s;
            <?php elseif ( $fs_anim === 'diagonal' ) : ?>
            transform: none;
            clip-path: polygon(0 0, 0 0, 0 100%, 0 100%);
            transition: clip-path .5s cubic-bezier(.4,0,.2,1), visibility .5s;
            <?php elseif ( $fs_anim === 'curtain' ) : ?>
            transform: none; opacity: 1;
            <?php endif; ?>
        }
        .<?php echo $uid; ?> .olo-mm-offcanvas.olo-mm-vis {
            <?php if ( $fs_anim === 'fade' ) : ?>
            opacity: 1;
            <?php elseif ( in_array( $fs_anim, ['slide-left', 'slide-right'] ) ) : ?>
            transform: translateX(0);
            <?php elseif ( $fs_anim === 'slide-up' ) : ?>
            transform: translateY(0);
            <?php elseif ( $fs_anim === 'circular' ) : ?>
            clip-path: circle(150% at var(--burger-x, 95%) var(--burger-y, 5%));
            <?php elseif ( $fs_anim === 'diagonal' ) : ?>
            clip-path: polygon(0 0, 200% 0, 100% 100%, 0 100%);
            <?php endif; ?>
        }
        <?php if ( $fs_anim === 'curtain' ) : ?>
        .<?php echo $uid; ?> .olo-mm-offcanvas::before,
        .<?php echo $uid; ?> .olo-mm-offcanvas::after {
            content: ''; position: fixed; left: 0; width: 100%; height: 50%;
            background: <?php echo $mob_bg; ?>; z-index: -1;
            transform: scaleY(0); transition: transform .5s cubic-bezier(.4,0,.2,1);
        }
        .<?php echo $uid; ?> .olo-mm-offcanvas::before { top: 0; transform-origin: top; }
        .<?php echo $uid; ?> .olo-mm-offcanvas::after { bottom: 0; transform-origin: bottom; }
        .<?php echo $uid; ?> .olo-mm-offcanvas.olo-mm-vis::before,
        .<?php echo $uid; ?> .olo-mm-offcanvas.olo-mm-vis::after { transform: scaleY(1); }
        <?php endif; ?>
        <?php endif; ?>
        <?php // Voci in sequenza nell'Off-canvas, laterale o a tutto schermo ?>
        <?php if ( $items_anim !== 'none' && 'offcanvas' === $mob_style ) :
            $oc_init_transform = '';
            $oc_init_filter = '';
            if ( $items_anim === 'fade-down' ) $oc_init_transform = 'translateY(-20px)';
            elseif ( $items_anim === 'fade-up' ) $oc_init_transform = 'translateY(20px)';
            elseif ( $items_anim === 'slide-left' ) $oc_init_transform = 'translateX(-30px)';
            elseif ( $items_anim === 'slide-right' ) $oc_init_transform = 'translateX(30px)';
            elseif ( $items_anim === 'scale' ) $oc_init_transform = 'scale(0.8)';
            elseif ( $items_anim === 'blur' ) $oc_init_filter = 'blur(10px)';
        ?>
        .<?php echo $uid; ?> .olo-mm-mob-nav > li {
            opacity: 0;
            <?php if ( $oc_init_transform ) : ?>transform: <?php echo $oc_init_transform; ?>;<?php endif; ?>
            <?php if ( $oc_init_filter ) : ?>filter: <?php echo $oc_init_filter; ?>;<?php endif; ?>
            transition: opacity .4s ease, transform .4s ease<?php echo $oc_init_filter ? ', filter .4s ease' : ''; ?>;
        }
        .<?php echo $uid; ?> .olo-mm-offcanvas.olo-mm-vis .olo-mm-mob-nav > li {
            opacity: 1; transform: none; filter: none;
        }
        <?php for ( $n = 1; $n <= 15; $n++ ) :
            $d = ( $n - 1 ) * $items_stagger;
        ?>
        .<?php echo $uid; ?> .olo-mm-offcanvas.olo-mm-vis .olo-mm-mob-nav > li:nth-child(<?php echo $n; ?>) { transition-delay: <?php echo $d; ?>ms; }
        <?php endfor; ?>
        <?php endif; ?>

        <?php
        // ── SOCIAL ICONS ── stili condivisi col Menu di navigazione (Olobuild_Social_Tile::css_menu())
        echo Olobuild_Social_Tile::css_menu( ".{$uid} .olo-mm-social", $soc_style, $soc_size, $soc_color, $soc_hcolor, Olobuild_Tile_Utils::durata_hover( $s, 'social_color_hover_duration', '.2s' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS da valori interi, colori passati da safe_color() e stili di un elenco fisso
        ?>
        .<?php echo $uid; ?> .olo-mm-social-bar { order: 89; }
        <?php // In fondo senza filo sopra: le voci hanno già il loro divisore (a schermo intero sempre), e i due fili vicini sembravano un errore. ?>
        .<?php echo $uid; ?> .olo-mm-social-footer {
            padding: 20px 24px; justify-content: center; flex-wrap: wrap;
        }
        <?php
        // Nel menu mobile, senza «Colore icone», le icone prendono il colore delle voci del pannello e al
        // passaggio il suo accento: prima ereditavano il colore della testata, scuro su scuro nei pannelli
        // scuri. I Colori dei marchi tengono il loro glifo.
        if ( 'brand' !== $soc_style ) :
            $soc_libero = '' === $this->safe_color( $s['social_color'] );
            if ( $soc_libero ) : ?>
        .<?php echo $uid; ?> .olo-mm-offcanvas .olo-mm-social-footer a, .<?php echo $uid; ?> .olo-mm-fullscreen .olo-mm-social-footer a { color: <?php echo $mob_tc; ?>; }
        .<?php echo $uid; ?> .olo-mm-dropdown-panel .olo-mm-social-footer a { color: <?php echo $mob_drop_tc; ?>; }
            <?php endif; ?>
            <?php if ( $soc_libero || '' === $this->safe_color( $s['social_hover_color'] ) ) : ?>
        .<?php echo $uid; ?> .olo-mm-social.olo-mm-social-footer a:hover { color: <?php echo $this->safe_color( $s['social_hover_color'] ) ?: $mob_acc; ?>; }
            <?php endif; ?>
        <?php endif; ?>
        <?php /* ── Social visibility: toggle-based ── */ ?>
        <?php if ( $soc_navbar_side === 'left' ) : ?>
        .<?php echo $uid; ?> .olo-mm-social-bar { order: -1; }
        <?php endif; ?>
        <?php if ( ! $soc_in_navbar ) : ?>
        .<?php echo $uid; ?> .olo-mm-social-bar { display: none !important; }
        <?php endif; ?>
        <?php if ( $soc_in_mobile && $soc_mobile_pos === 'top' ) : ?>
        .<?php echo $uid; ?> .olo-mm-social-footer { order: -1; border-top: none; border-bottom: 1px solid rgba(255,255,255,.08); }
        <?php endif; ?>
        <?php if ( ! $soc_in_mobile ) : ?>
        .<?php echo $uid; ?> .olo-mm-social-footer { display: none !important; }
        <?php else : ?>
        @media (min-width: <?php echo $bp + 1; ?>px) {
            .<?php echo $uid; ?> .olo-mm-social-footer { display: none !important; }
        }
        <?php endif; ?>

        /* ── Top Bar ── */
        <?php if ( ! empty( $s['topbar_enabled'] ) ) : ?>
        .<?php echo $uid; ?> .olo-mm-topbar {
            display: flex; align-items: center; justify-content: space-between;
            padding: 0 <?php echo $bar_po['right']; ?>px 0 <?php echo $bar_po['left']; ?>px;
            height: <?php echo absint($s['topbar_height']); ?>px;
            background: <?php echo esc_attr($s['topbar_bg']); ?>;
            color: <?php echo esc_attr($s['topbar_text_color']); ?>;
            font-size: <?php echo absint($s['topbar_font_size']); ?>px;
            line-height: 1; position: relative; z-index: 100000;
            /* parte visibile, senza la barra di scorrimento (--olo-scrollbar: vedi la testata in frontend.css) */
            width: calc(100vw - var(--olo-scrollbar, 0px));
            margin-left: calc(50% - 50vw + var(--olo-scrollbar, 0px) / 2);
            padding-left: max(<?php echo $bar_po['left']; ?>px, calc(50vw - 600px));
            padding-right: max(<?php echo $bar_po['right']; ?>px, calc(50vw - 600px));
            box-sizing: border-box;
        }
        <?php if ( ! empty( $s['topbar_border_bottom'] ) ) : ?>
        .<?php echo $uid; ?> .olo-mm-topbar { border-bottom: 1px solid <?php echo $s['topbar_border_color'] ? esc_attr($s['topbar_border_color']) : 'rgba(255,255,255,0.1)'; ?>; }
        <?php endif; ?>
        .<?php echo $uid; ?> .olo-mm-topbar a { color: <?php echo esc_attr($s['topbar_link_color']); ?>; text-decoration: none; transition: opacity 0.2s; }
        .<?php echo $uid; ?> .olo-mm-topbar a:hover { opacity: 0.7; }
        .<?php echo $uid; ?> .olo-mm-topbar-left { display: flex; align-items: center; gap: 16px; position: relative; flex: 1; min-width: 0; overflow: hidden; }
        .<?php echo $uid; ?> .olo-mm-topbar-right { display: flex; align-items: center; gap: 16px; position: relative; flex-shrink: 0; }
        .<?php echo $uid; ?> .olo-mm-topbar-ticker { display: flex; align-items: center; gap: 8px; overflow: hidden; flex: 1; min-width: 0; }
        .<?php echo $uid; ?> .olo-mm-topbar-ticker-label { font-weight: 700; white-space: nowrap; color: <?php echo esc_attr($s['topbar_link_color']); ?>; }
        <?php // Le notizie entrano ed escono sfumando: prima sparivano tagliate di netto, e l'ultima arrivava a toccare il testo di destra («Rispondono+39 0437…»). ?>
        .<?php echo $uid; ?> .olo-mm-topbar-ticker-wrap { overflow: hidden; flex: 1; -webkit-mask-image: linear-gradient(90deg, transparent 0, #000 28px, #000 calc(100% - 56px), transparent 100%); mask-image: linear-gradient(90deg, transparent 0, #000 28px, #000 calc(100% - 56px), transparent 100%); }
        .<?php echo $uid; ?> .olo-mm-topbar-left:has(.olo-mm-topbar-ticker) { margin-right: 16px; }
        .<?php echo $uid; ?> .olo-mm-topbar-ticker-items { display: flex; animation: olo-mm-ticker <?php echo absint($s['topbar_ticker_speed'] ?: 5) * 3; ?>s linear infinite; white-space: nowrap; }
        .<?php echo $uid; ?> .olo-mm-topbar-ticker-items span { padding: 0 24px; }
        @keyframes olo-mm-ticker { from { transform: translateX(0); } to { transform: translateX(-50%); } }
        .<?php echo $uid; ?> .olo-mm-topbar-social { display: flex; gap: 10px; align-items: center; }
        .<?php echo $uid; ?> .olo-mm-topbar-social a { display: flex; }
        .<?php echo $uid; ?> .olo-mm-topbar-social svg { width: 16px; height: 16px; fill: currentColor; }
        .<?php echo $uid; ?> .olo-mm-topbar-search { cursor: pointer; display: flex; align-items: center; }
        .<?php echo $uid; ?> .olo-mm-topbar-cart { display: flex; align-items: center; gap: 4px; background: rgba(255,255,255,0.1); padding: 4px 12px; border-radius: 4px; font-size: 12px; }
        .<?php echo $uid; ?> .olo-mm-topbar-cta { display: inline-flex; padding: 4px 14px; border-radius: 4px; font-weight: 600; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; }
        .<?php echo $uid; ?> .olo-mm-topbar-dropdown { display: none; position: absolute; top: 100%; left: 0; min-width: 200px; padding: 8px 0; box-shadow: 0 4px 12px rgba(0,0,0,.15); z-index: 10000; border-radius: 0 0 4px 4px; }
        .<?php echo $uid; ?> .olo-mm-topbar-dropdown a { display: block; padding: 8px 20px; }
        .<?php echo $uid; ?> .olo-mm-topbar-dropdown a:hover { background: rgba(255,255,255,0.05); }
        <?php if ( ! empty( $s['topbar_hide_mobile'] ) ) : ?>
        @media (max-width: <?php echo absint($s['mobile_breakpoint']); ?>px) { .<?php echo $uid; ?> .olo-mm-topbar { display: none; } }
        <?php endif; ?>
        <?php if ( ! empty( $s['topbar_hide_sticky'] ) ) : ?>
        .olo-header-sticky .<?php echo $uid; ?> .olo-mm-topbar,
        .olo-sticky-on .<?php echo $uid; ?> .olo-mm-topbar { display: none; }
        <?php endif; ?>
        <?php endif; /* topbar_enabled */ ?>
        <?php echo $this->css_disegno_mobile( $s, $uid, $mob_bg, $mob_tc, $mob_acc, $mob_drop_bg, $mob_drop_tc ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS da colori passati da safe_color()/safe_color_css() e valori di elenchi fissi ?>
        </style>
        <?php
        // phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
    }

    /* ─── Toggle SVG ─── */

    private function get_toggle_svg( $style, $size = 20 ) {
        $w = intval( $size );
        switch ( $style ) {
            case 'plus-minus':
                return '<span class="olo-mm-toggle-open" style="width:' . $w . 'px;height:' . $w . 'px"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg></span>'
                     . '<span class="olo-mm-toggle-close" style="width:' . $w . 'px;height:' . $w . 'px;display:none"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="5" y1="12" x2="19" y2="12"/></svg></span>';
            case 'circle-plus':
                return '<span class="olo-mm-toggle-open" style="width:' . $w . 'px;height:' . $w . 'px"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16" stroke-linecap="round"/><line x1="8" y1="12" x2="16" y2="12" stroke-linecap="round"/></svg></span>'
                     . '<span class="olo-mm-toggle-close" style="width:' . $w . 'px;height:' . $w . 'px;display:none"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="12" r="10"/><line x1="8" y1="12" x2="16" y2="12" stroke-linecap="round"/></svg></span>';
            case 'arrow':
                return '<span class="olo-mm-toggle-icon" style="width:' . $w . 'px;height:' . $w . 'px"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg></span>';
            case 'caret':
                return '<span class="olo-mm-toggle-icon" style="width:' . $w . 'px;height:' . $w . 'px"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M8 5l10 7-10 7z"/></svg></span>';
            case 'bracket':
                return '<span class="olo-mm-toggle-icon" style="width:' . $w . 'px;height:' . $w . 'px"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 6 15 12 9 18"/></svg></span>';
            case 'dot-line':
                return '<span class="olo-mm-toggle-open" style="width:' . $w . 'px;height:' . $w . 'px"><svg viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="12" r="4"/></svg></span>'
                     . '<span class="olo-mm-toggle-close" style="width:' . $w . 'px;height:' . $w . 'px;display:none"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="6" y1="12" x2="18" y2="12"/></svg></span>';
            case 'none':
                return '';
            case 'chevron':
            default:
                return '<span class="olo-mm-toggle-icon" style="width:' . $w . 'px;height:' . $w . 'px"><svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd"/></svg></span>';
        }
    }

    /* ─── Search SVG ─── */

    private function get_search_svg( $style = 'lens' ) {
        switch ( $style ) {
            case 'minimal':
                return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/></svg>';
            case 'thin':
                return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><circle cx="10.5" cy="10.5" r="7.5"/><line x1="16" y1="16" x2="22" y2="22"/></svg>';
            case 'target':
                return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="8"/><line x1="12" y1="2" x2="12" y2="6"/><line x1="12" y1="18" x2="12" y2="22"/><line x1="2" y1="12" x2="6" y2="12"/><line x1="18" y1="12" x2="22" y2="12"/></svg>';
            case 'binocular':
                return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="8" cy="14" r="5"/><circle cx="16" cy="14" r="5"/><line x1="8" y1="9" x2="8" y2="4"/><line x1="16" y1="9" x2="16" y2="4"/><line x1="8" y1="4" x2="16" y2="4"/></svg>';
            case 'dot':
                return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="8" r="1.5" fill="currentColor" stroke="none"/><path d="M8 20c0-2.5 1.5-4.5 4-4.5s4 2 4 4.5"/><path d="M9.5 12.5c0 0 .5-2 2.5-2s2.5 2 2.5 2"/></svg>';
            case 'lens':
            default:
                return '<svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>';
        }
    }

    /**
     * Nome o logo del sito in cima ai pannelli del menu aperto (laterale e a schermo intero): il logo per
     * il telefono o il logo, se no il nome scritto, se no il nome del sito. Il colore lo dà il CSS del
     * pannello: quello del nome nella barra è pensato per il fondo della barra, e sul pannello spariva.
     *
     * @param array  $s           Settings.
     * @param string $classe      olo-mm-oc-logo | olo-mm-fs-logo.
     * @param string $logo_link   URL già passato da esc_url().
     * @param string $logo_img    URL già passato da esc_url() o ''.
     * @param string $mob_logo    URL già passato da esc_url() o ''.
     * @param string $logo_text   Testo del logo (raw).
     * @param int    $logo_txt_sz Dimensione font già limitata.
     * @return string HTML sicuro.
     */
    private function logo_pannello_html( $s, $classe, $logo_link, $logo_img, $mob_logo, $logo_text, $logo_txt_sz ) {
        $classe = esc_attr( $classe );
        $img    = $mob_logo ?: $logo_img;
        if ( $img && ! empty( $s['logo_text_with_image'] ) && $logo_text !== '' ) {
            return '<a class="' . $classe . ' olo-mm-logo--text olo-mm-logo--con-nome" href="' . $logo_link . '"><img src="' . $img . '" alt="" loading="lazy" />' . $this->logo_wordmark_html( $s, $logo_text, $logo_txt_sz ) . '</a>';
        }
        if ( $img ) {
            return '<a class="' . $classe . '" href="' . $logo_link . '"><img src="' . $img . '" alt="' . esc_attr( olobuild_t( 'Logo' ) ) . '" loading="lazy" /></a>';
        }
        if ( $logo_text !== '' ) {
            return '<a class="' . $classe . ' olo-mm-logo--text" href="' . $logo_link . '">' . $this->logo_mark_html( $s, true ) . $this->logo_wordmark_html( $s, $logo_text, $logo_txt_sz ) . '</a>';
        }
        $nome = trim( wp_strip_all_tags( (string) get_bloginfo( 'name' ) ) );
        if ( $nome !== '' ) {
            return '<a class="' . $classe . ' olo-mm-logo--text" href="' . $logo_link . '"><span class="olo-mm-logo-text">' . esc_html( $nome ) . '</span></a>';
        }
        return '<div></div>';
    }

    /* ─── Disegno del pannello mobile: voci, decoro e piede (1.4.916) ─── */

    /**
     * Le tre scelte del disegno del pannello mobile, ripulite: «Disegno delle voci», «Decoro del pannello» e
     * «Piede del pannello». '' = com'era prima: nessuna regola e nessun markup in più.
     *
     * @param array $s Settings.
     * @return array [ voci, decoro, piede ].
     */
    private function disegno_mobile( $s ) {
        $voci  = (string) ( $s['mobile_look'] ?? '' );
        $deco  = (string) ( $s['mobile_deco'] ?? '' );
        $piede = (string) ( $s['mobile_foot_look'] ?? '' );
        return [
            in_array( $voci, [ 'editoriale', 'indice', 'schede', 'pillole', 'centrato', 'fascia' ], true ) ? $voci : '',
            in_array( $deco, [ 'simbolo', 'nome', 'cerchio', 'punti' ], true ) ? $deco : '',
            in_array( $piede, [ 'riga', 'fascia', 'scheda', 'nomi', 'accento' ], true ) ? $piede : '',
        ];
    }

    /**
     * Il colore che si legge sopra un colore pieno: bianco o quasi nero secondo la luminanza (WCAG) di un esadecimale,
     * o secondo la luminosità OKLCH di un token.
     *
     * @param string $col Colore già passato da safe_color().
     * @return string
     */
    private function colore_su( $col ) {
        $col = trim( (string) $col );
        if ( preg_match( '/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $col, $m ) ) {
            $h   = 3 === strlen( $m[1] ) ? preg_replace( '/(.)/', '$1$1', $m[1] ) : $m[1];
            $lin = function ( $v ) {
                $v /= 255;
                return $v <= 0.03928 ? $v / 12.92 : pow( ( $v + 0.055 ) / 1.055, 2.4 );
            };
            $lum = 0.2126 * $lin( hexdec( substr( $h, 0, 2 ) ) ) + 0.7152 * $lin( hexdec( substr( $h, 2, 2 ) ) ) + 0.0722 * $lin( hexdec( substr( $h, 4, 2 ) ) );
            return $lum > 0.179 ? '#111' : '#fff';
        }
        // Un token o un altro colore: bianco o nero dalla luminosità vera, col colore relativo (OKLCH). Il «contrasto»
        // dei ruoli della Palette non bastava: un accento giallo portava il testo bianco (1,5:1).
        return 'oklch(from ' . $col . ' clamp(0, calc((0.6 - l) * 1000), 1) 0 0)';
    }

    /**
     * Il testo di una voce del menu del telefono: il titolo e, con «Mostra descrizioni», la descrizione della voce del
     * menu di WordPress in una riga piccola sotto (1.4.1520: prima valeva solo per il computer). Senza descrizione il
     * markup resta quello di prima.
     *
     * @param WP_Post $item   Voce del menu.
     * @param bool    $mostra Mostra descrizioni.
     * @return string HTML sicuro.
     */
    private function testo_voce_mobile( $item, $mostra ) {
        $titolo = esc_html( (string) ( $item->title ?? '' ) );
        $desc   = $mostra ? trim( (string) ( $item->description ?? '' ) ) : '';
        if ( '' === $desc ) {
            return $titolo;
        }
        return '<span class="olo-mm-voce">' . $titolo . '<span class="olo-mm-mob-desc">' . esc_html( $desc ) . '</span></span>';
    }

    /**
     * Il decoro dietro le voci del pannello laterale e di quello a tutto schermo: il simbolo del logo in grande, il
     * nome in verticale a filo, un cerchio di colore o una trama di punti. Sta sotto il contenuto e non si clicca.
     *
     * @param array $s Settings.
     * @return string HTML sicuro.
     */
    private function deco_mobile_html( $s ) {
        $deco = $this->disegno_mobile( $s )[1];
        $html = '';
        if ( 'simbolo' === $deco ) {
            $icona = $this->render_icon_html( trim( (string) ( $s['logo_mark'] ?? '' ) ), 12 );
            $html  = '' === $icona ? '' : '<span class="olo-mm-deco olo-mm-deco--simbolo">' . $icona . '</span>';
        } elseif ( 'nome' === $deco ) {
            $nome = trim( (string) ( $s['logo_text'] ?? '' ) );
            if ( '' === $nome ) {
                $nome = trim( wp_strip_all_tags( (string) get_bloginfo( 'name' ) ) );
            }
            $html = '' === $nome ? '' : '<span class="olo-mm-deco olo-mm-deco--nome">' . esc_html( $nome ) . '</span>';
        } elseif ( $deco ) {
            $html = '<span class="olo-mm-deco olo-mm-deco--' . esc_attr( $deco ) . '"></span>';
        }
        // Lo strato è grande quanto il pannello e taglia il decoro: senza, il nome in verticale (alto quasi due
        // schermi) allungava lo scorrimento del pannello, e sotto le ultime voci si scorreva nel vuoto per un'altra
        // altezza di schermo (3 nov 2026, menu del Coro Paganella).
        return '' === $html ? '' : '<span class="olo-mm-deco-strato" aria-hidden="true">' . $html . '</span>';
    }

    /**
     * Il piede del pannello mobile, in ognuno dei tre stili: il «Testo in fondo», i social e il «Link in fondo» in un
     * blocco solo, in fondo al pannello. Prende il posto dei social sotto le voci e del piede del tutto schermo.
     *
     * @param array  $s      Settings.
     * @param string $piede  riga | fascia | scheda | nomi | accento.
     * @param string $testo  Testo in fondo (raw).
     * @param string $cta    Testo del link (raw).
     * @param string $url    URL del link (raw).
     */
    private function render_piede_mobile( $s, $piede, $testo, $cta, $url ) {
        echo '<div class="olo-mm-piede olo-mm-piede--' . esc_attr( $piede ) . '">';
        if ( '' !== $testo ) {
            echo '<p class="olo-mm-piede-testo">' . esc_html( $testo ) . '</p>';
        }
        $this->render_social_icons( $s, 'footer' );
        if ( '' !== $cta ) {
            echo '<a class="olo-mm-piede-cta" href="' . esc_url( $url ?: '#' ) . '">' . esc_html( $cta ) . ' <span aria-hidden="true">&rarr;</span></a>';
        }
        echo '</div>';
    }

    /**
     * Le regole del disegno del pannello mobile. Le voci si misurano sul colore del testo del loro pannello
     * (--olo-mm-v-tc): i filetti di prima, bianchi all'8%, sui pannelli chiari non si vedevano.
     *
     * @return string CSS.
     */
    private function css_disegno_mobile( $s, $uid, $bg, $tc, $acc, $drop_bg, $drop_tc ) {
        list( $voci, $deco, $piede ) = $this->disegno_mobile( $s );
        if ( ! $voci && ! $deco && ! $piede ) {
            return '';
        }
        $u    = '.' . $uid;
        $su   = $this->colore_su( $acc );
        $l    = "{$u} :is(.olo-mm-mob-nav, .olo-mm-fs-nav, .olo-mm-dp-nav)";
        $li   = "{$l} > li:not(.olo-mm-mob-btn-li, .olo-mm-mob-sep)";
        // La riga di una voce: il link, o il gruppo link + freccia del sottomenu.
        $riga = "{$li} > :is(a, .olo-mm-mob-toggle, .olo-mm-mob-item, .olo-mm-dp-item)";
        $a    = "{$li} > :is(a, .olo-mm-mob-toggle), {$li} > :is(.olo-mm-mob-item, .olo-mm-dp-item) > a";
        $att  = "{$l} > li.olo-mm-dp-active > :is(a, .olo-mm-mob-toggle), {$l} > li.olo-mm-dp-active > :is(.olo-mm-mob-item, .olo-mm-dp-item) > a, {$l} > li > a[aria-current=\"page\"]";
        $filo = 'color-mix(in srgb, var(--olo-mm-v-tc) 18%, transparent)';
        $css  = "{$u} .olo-mm-offcanvas, {$u} .olo-mm-fullscreen { --olo-mm-v-tc: {$tc}; --olo-mm-v-bg: {$bg}; }"
            . "{$u} .olo-mm-dropdown-panel { --olo-mm-v-tc: {$drop_tc}; --olo-mm-v-bg: {$drop_bg}; }";
        $togli = "{$li} { border-bottom: 0; } {$li}::after { content: none; } {$a} { border-bottom: 0; }";

        switch ( $voci ) {
            // Il numero piccolo sopra la voce e un filetto pieno fra le voci, come l'indice di una rivista.
            case 'editoriale':
                $css .= $togli . "{$l} { counter-reset: olommv; }"
                    . "{$li} { counter-increment: olommv; border-bottom: 1px solid {$filo}; }"
                    . "{$a} { flex-wrap: wrap; padding-top: 1.125rem; padding-bottom: 1.125rem; }"
                    . "{$li} > a::before, {$li} > :is(.olo-mm-mob-item, .olo-mm-dp-item) > a::before, {$li} > .olo-mm-mob-toggle::before { content: counter(olommv, decimal-leading-zero); display: block; flex: 0 0 100%; margin: 0 0 .5rem; font-family: var(--olo-font-family, sans-serif); font-size: 11px; font-weight: 600; letter-spacing: .18em; line-height: 1; color: {$acc}; }";
                break;
            // Il numero grande col solo contorno a sinistra, la freccia obliqua a destra, filetti tratteggiati.
            case 'indice':
                $css .= $togli . "{$l} { counter-reset: olommv; }"
                    . "{$li} { counter-increment: olommv; border-bottom: 1px dashed {$filo}; }"
                    . "{$a} { display: flex; align-items: center; gap: .6em; }"
                    . "{$li} > a::before, {$li} > :is(.olo-mm-mob-item, .olo-mm-dp-item) > a::before, {$li} > .olo-mm-mob-toggle::before { content: counter(olommv); flex: none; min-width: 1.15em; font-family: var(--olo-font-family-heading, inherit); font-size: 1.3em; font-weight: 700; line-height: 1; color: transparent; -webkit-text-stroke: 1px {$acc}; }"
                    . "{$li} > a::after { content: '\\2197'; margin-left: auto; font-size: .7em; color: {$acc}; }";
                break;
            // Ogni voce in una scheda col fondo appena velato e la freccia; la corrente nell'accento.
            case 'schede':
                $css .= $togli . "{$l} { display: flex; flex-direction: column; gap: .625rem; padding-top: 1rem; padding-bottom: .5rem; }"
                    . "{$u} :is(.olo-mm-mob-nav, .olo-mm-dp-nav) { padding-left: 1rem; padding-right: 1rem; }"
                    . "{$riga} { background: color-mix(in srgb, var(--olo-mm-v-tc) 7%, var(--olo-mm-v-bg)); border-radius: .875rem; }"
                    . "{$a} { padding-top: .9375rem; padding-bottom: .9375rem; }"
                    . "{$u} :is(.olo-mm-fs-nav, .olo-mm-dp-nav) > li:not(.olo-mm-mob-btn-li, .olo-mm-mob-sep) > :is(a, .olo-mm-dp-item > a) { padding-left: 1.125rem; padding-right: 1.125rem; }"
                    . "{$u} .olo-mm-fs-nav > li:not(.olo-mm-mob-btn-li, .olo-mm-mob-sep) > a { display: flex; align-items: center; }"
                    . "{$li} > a::after { content: '\\2192'; margin-left: auto; padding-left: .75rem; font-size: .75em; opacity: .6; }"
                    . "{$l} > li.olo-mm-dp-active > :is(a, .olo-mm-mob-toggle, .olo-mm-mob-item, .olo-mm-dp-item), {$l} > li:has(> a[aria-current=\"page\"]) > a { background: color-mix(in srgb, {$acc} 16%, transparent); }";
                break;
            // Le voci in fila come pillole col filo, finché ci stanno; quelle coi sottomenu e i pulsanti a tutta riga.
            case 'pillole':
                $css .= $togli . "{$l} { display: flex; flex-wrap: wrap; align-items: flex-start; gap: .625rem; padding-top: 1.25rem; padding-bottom: .75rem; }"
                    . "{$u} :is(.olo-mm-mob-nav, .olo-mm-dp-nav) { padding-left: 1.25rem; padding-right: 1.25rem; }"
                    . "{$l} > li { flex: 0 1 auto; }"
                    . "{$l} > li:is(.olo-mm-mob-btn-li, .olo-mm-mob-sep), {$l} > li:has(> .olo-mm-mob-item, > .olo-mm-mob-toggle, > .olo-mm-dp-item) { flex-basis: 100%; }"
                    . "{$li} > a { display: inline-flex; width: auto; padding: .5em 1.05em; line-height: 1.15; border: 1.5px solid color-mix(in srgb, var(--olo-mm-v-tc) 30%, transparent); border-radius: 99rem; }"
                    . "{$l} > li.olo-mm-dp-active > a, {$l} > li > a[aria-current=\"page\"] { border-color: currentColor; background: color-mix(in srgb, currentColor 10%, transparent); }"
                    // a tutto schermo le pillole stanno a metà altezza: in alto lasciavano un vuoto fino al piede
                    . "{$u} .olo-mm-fullscreen > nav, {$u} .olo-mm-offcanvas > nav { margin-top: auto; margin-bottom: auto; }";
                break;
            // Le voci al centro, senza filetti; la corrente sottolineata nell'accento. Il blocco sta a metà altezza.
            case 'centrato':
                $css .= $togli . "{$l} { text-align: center; }"
                    . "{$a} { justify-content: center; text-align: center; padding-top: .75rem; padding-bottom: .75rem; }"
                    . "{$li} > :is(.olo-mm-mob-item, .olo-mm-dp-item) { justify-content: center; }"
                    . "{$u} .olo-mm-offcanvas > nav, {$u} .olo-mm-fullscreen > nav { margin-top: auto; margin-bottom: auto; }"
                    . "{$att} { text-decoration: underline; text-decoration-thickness: 2px; text-underline-offset: .28em; text-decoration-color: {$acc}; }";
                break;
            // La testata del pannello è una fascia nel colore d'accento; la voce corrente ha la barra a sinistra.
            case 'fascia':
                $css .= $togli . "{$u} .olo-mm-oc-header, {$u} .olo-mm-fs-header { background: {$acc}; color: {$su}; border-bottom: 0; padding-top: 1.625rem; padding-bottom: 1.625rem; }"
                    . "{$u} .olo-mm-oc-header :is(.olo-mm-oc-logo, .olo-mm-oc-close, .olo-mm-icon-btn), {$u} .olo-mm-fs-header :is(.olo-mm-fs-logo, .olo-mm-fs-close) { color: {$su}; }"
                    . "{$li} { border-bottom: 1px solid {$filo}; }"
                    . "{$a} { padding-top: 1rem; padding-bottom: 1rem; }"
                    . "{$att} { box-shadow: inset 4px 0 0 {$acc}; padding-left: 1rem; }";
                break;
        }

        if ( $deco ) {
            $css .= "{$u} .olo-mm-offcanvas, {$u} .olo-mm-fullscreen { overflow-x: hidden; }"
                . "{$u} .olo-mm-offcanvas > :not(.olo-mm-deco-strato), {$u} .olo-mm-fullscreen > :not(.olo-mm-deco-strato) { position: relative; z-index: 1; }"
                . "{$u} .olo-mm-deco-strato { position: absolute; inset: 0; overflow: hidden; z-index: 0; pointer-events: none; }"
                . "{$u} .olo-mm-deco { position: absolute; }";
            switch ( $deco ) {
                case 'simbolo':
                    $css .= "{$u} .olo-mm-deco--simbolo { right: -18%; bottom: -5%; width: min(80vw, 460px); line-height: 0; color: {$acc}; opacity: .13; transform: rotate(-12deg); }"
                        . "{$u} .olo-mm-deco--simbolo > span, {$u} .olo-mm-deco--simbolo svg { display: block; width: 100% !important; height: auto !important; }"
                        . "{$u} .olo-mm-deco--simbolo svg, {$u} .olo-mm-deco--simbolo svg * { stroke-width: .9; }";
                    break;
                case 'nome':
                    $css .= "{$u} .olo-mm-deco--nome { top: 50%; right: -.06em; writing-mode: vertical-rl; transform: translateY(-50%) rotate(180deg); white-space: nowrap; font-family: var(--olo-font-family-heading, inherit); font-weight: 800; font-size: min(34vh, 250px); line-height: .82; letter-spacing: -.02em; color: transparent; -webkit-text-stroke: 1.5px color-mix(in srgb, var(--olo-mm-v-tc) 17%, transparent); }";
                    break;
                case 'cerchio':
                    $css .= "{$u} .olo-mm-deco--cerchio { top: -36%; right: -58%; width: 125vw; max-width: 760px; aspect-ratio: 1; border-radius: 50%; background: color-mix(in srgb, {$acc} 15%, transparent); }";
                    break;
                case 'punti':
                    $css .= "{$u} .olo-mm-deco--punti { inset: 0; background-image: radial-gradient(color-mix(in srgb, var(--olo-mm-v-tc) 24%, transparent) 1.2px, transparent 1.7px); background-size: 18px 18px; -webkit-mask-image: linear-gradient(165deg, #000 0%, transparent 58%); mask-image: linear-gradient(165deg, #000 0%, transparent 58%); }";
                    break;
            }
        }

        if ( $piede ) {
            $p    = "{$u} .olo-mm-piede";
            $css .= "{$p} { margin-top: auto; display: flex; flex-direction: column; gap: .875rem; padding: 1.375rem 1.5rem 1.75rem; color: var(--olo-mm-v-tc); }"
                . "{$p} .olo-mm-social-footer { order: 0; padding: 0; border: 0; justify-content: flex-start; }"
                . "{$p}-testo { margin: 0; font-size: 13px; line-height: 1.5; color: var(--olo-mm-v-tc); }"
                . "{$p}-cta { align-self: flex-start; color: var(--olo-mm-v-tc); font-size: 14px; font-weight: 600; text-decoration: underline; text-decoration-color: {$acc}; text-decoration-thickness: 2px; text-underline-offset: .3em; }"
                . "{$p}-cta:hover { color: {$acc}; }"
                . "{$p}-cta:focus-visible { outline: 2px solid currentColor; outline-offset: 3px; border-radius: 2px; }";
            switch ( $piede ) {
                // Testo a sinistra e social a destra su una riga, sopra un filetto.
                case 'riga':
                    $css .= "{$p}--riga { flex-direction: row; flex-wrap: wrap; align-items: center; justify-content: space-between; border-top: 1px solid {$filo}; }"
                        . "{$p}--riga .olo-mm-piede-testo { flex: 1 1 50%; }"
                        . "{$p}--riga .olo-mm-piede-cta { flex-basis: 100%; }";
                    break;
                // Una fascia appena più scura (o più chiara) del pannello, tutto al centro, il testo in maiuscoletto.
                case 'fascia':
                    $css .= "{$p}--fascia { align-items: center; text-align: center; padding: 1.625rem 1.5rem 1.875rem; background: color-mix(in srgb, var(--olo-mm-v-tc) 8%, var(--olo-mm-v-bg)); }"
                        . "{$p}--fascia .olo-mm-social-footer { justify-content: center; }"
                        . "{$p}--fascia .olo-mm-piede-testo { font-size: 11px; font-weight: 600; letter-spacing: .16em; text-transform: uppercase; }"
                        . "{$p}--fascia .olo-mm-piede-cta { align-self: center; }";
                    break;
                // Una scheda col filo e gli angoli tondi; il testo come un titolo, il link come un pulsante pieno.
                case 'scheda':
                    $css .= "{$p}--scheda { margin: auto 1.25rem 1.5rem; padding: 1.25rem; border: 1px solid {$filo}; border-radius: 1.125rem; }"
                        . "{$p}--scheda .olo-mm-piede-testo { font-family: var(--olo-font-family-heading, inherit); font-size: 17px; font-weight: 600; color: var(--olo-mm-v-tc); }"
                        . "{$p}--scheda .olo-mm-piede-cta { padding: .625rem 1.125rem; border-radius: 99rem; background: {$acc}; color: {$su}; text-decoration: none; }"
                        . "{$p}--scheda .olo-mm-piede-cta:hover { color: {$su}; filter: brightness(1.08); }";
                    break;
                // I social scritti per nome, in maiuscoletto, al posto delle icone.
                case 'nomi':
                    $css .= "{$p}--nomi { border-top: 1px solid {$filo}; }"
                        . "{$p}--nomi .olo-mm-social-footer { flex-wrap: wrap; gap: .5rem 1.25rem; }"
                        . "{$p}--nomi .olo-mm-social-footer a { width: auto !important; height: auto !important; padding: 2px 0 !important; border: 0 !important; border-radius: 0 !important; background: none !important; color: var(--olo-mm-v-tc) !important; font-size: 13px; font-weight: 600; letter-spacing: .12em; text-transform: uppercase; }"
                        . "{$p}--nomi .olo-mm-social-footer a:hover { color: {$acc} !important; transform: none; }"
                        . "{$p}--nomi .olo-mm-social-footer svg { display: none; }"
                        . "{$p}--nomi .olo-mm-social-footer .olo-soc-nome { display: inline !important; }";
                    break;
                // Il piede pieno nel colore d'accento, col testo nel suo contrasto.
                case 'accento':
                    $css .= "{$p}--accento { padding: 1.625rem 1.5rem 1.875rem; background: {$acc}; color: {$su}; }"
                        . "{$p}--accento .olo-mm-piede-testo, {$p}--accento .olo-mm-piede-cta, {$p}--accento .olo-mm-piede-cta:hover { color: {$su}; text-decoration-color: currentColor; }"
                        . "{$p}--accento .olo-mm-social-footer a { color: {$su} !important; }";
                    break;
            }
        }
        return $css;
    }

    /* ─── Simbolo del logo (icona accanto al logo testuale) ─── */

    /**
     * Il simbolo scelto col selettore delle icone, prima del logo testuale: colore del tema (di serie il
     * primario), dimensione, spessore della linea e, se c'è uno sfondo, un cerchio o un riquadro attorno.
     * Coi colori dei ruoli segue le palette e la modalità scura; '' = nessun simbolo (come prima).
     * Nei pannelli aperti il simbolo senza sfondo prende il colore del testo del pannello, come il nome:
     * il suo colore è pensato per la barra e sul fondo del pannello poteva sparire (blu su blu).
     *
     * @param array $s        Settings.
     * @param bool  $pannello Logo di un pannello aperto (menu laterale o a tutto schermo).
     * @return string HTML sicuro.
     */
    private function logo_mark_html( $s, $pannello = false ) {
        $nome = trim( (string) ( $s['logo_mark'] ?? '' ) );
        if ( '' === $nome || '' === trim( (string) ( $s['logo_text'] ?? '' ) ) ) {
            return '';
        }
        $misura = max( 12, min( 64, (int) ( $s['logo_mark_size'] ?? 24 ) ) );
        $icona  = $this->render_icon_html( $nome, $misura / 20 );
        if ( '' === $icona ) {
            return '';
        }
        $colore  = $this->safe_color_css( $s['logo_mark_color'] ?? '' ) ?: 'var(--olo-color-primary, currentColor)';
        $spessore = is_numeric( $s['logo_mark_stroke'] ?? '' ) ? max( 0.5, min( 4, (float) $s['logo_mark_stroke'] ) ) : 2;
        $fondo   = $this->safe_color_css( $s['logo_mark_bg'] ?? '' );
        $forma   = (string) ( $s['logo_mark_shape'] ?? 'circle' );
        // L'anello è solo un filo attorno al simbolo: nei pannelli aperti filo e simbolo prendono il colore del testo,
        // come il simbolo senza sfondo (il colore pensato per la barra sul fondo del pannello poteva sparire).
        if ( $pannello && ( ! $fondo || 'ring' === $forma ) ) {
            $colore = 'currentColor';
            if ( 'ring' === $forma && $fondo ) {
                $fondo = 'currentColor';
            }
        }
        $stile   = 'color:' . $colore . ';--olo-mm-mark-s:' . $misura . 'px;--olo-mm-mark-w:' . $spessore;
        if ( $fondo ) {
            $pad = round( $misura * 0.3 );
            if ( 'ring' === $forma ) {
                $stile .= ';border:' . max( 1.5, round( $misura * 0.07, 1 ) ) . 'px solid ' . $fondo . ';padding:' . round( $misura * 0.26 ) . 'px;border-radius:50%';
            } elseif ( in_array( $forma, [ 'diamond', 'hexagon' ], true ) ) {
                // Rombo ed esagono si ritagliano col clip-path: più margine, se no le punte tagliano il simbolo.
                $clip   = 'diamond' === $forma ? 'polygon(50% 0,100% 50%,50% 100%,0 50%)' : 'polygon(25% 2%,75% 2%,100% 50%,75% 98%,25% 98%,0 50%)';
                $stile .= ';background:' . $fondo . ';padding:' . round( $misura * ( 'diamond' === $forma ? 0.52 : 0.4 ) ) . 'px;clip-path:' . $clip;
            } else {
                $raggi  = [
                    'square'  => '0',
                    'rounded' => round( $misura * 0.32 ) . 'px',
                    'arch'    => round( $misura ) . 'px ' . round( $misura ) . 'px ' . round( $misura * 0.14 ) . 'px ' . round( $misura * 0.14 ) . 'px',
                    'leaf'    => '0 60% 0 60%',
                    'blob'    => '42% 58% 63% 37% / 41% 44% 56% 59%',
                ];
                $stile .= ';background:' . $fondo . ';padding:' . $pad . 'px;border-radius:' . ( $raggi[ $forma ] ?? '50%' );
            }
        }
        return '<span class="olo-mm-mark" style="' . esc_attr( $stile ) . '" aria-hidden="true">' . $icona . '</span>';
    }

    /* ─── Logo wordmark (dot before | dot inline sul ".") ─── */

    /**
     * HTML del logo testuale: pallino prima del testo (comportamento storico)
     * oppure dot "inline" = la prima occorrenza del carattere '.' dentro logo_text
     * avvolta in uno span colorato (es. 'clod.eu' → clod<span>.</span>eu).
     * Escaping: le parti di testo passano da esc_html, nessun HTML utente.
     *
     * @param array  $s            Settings.
     * @param string $logo_text    Testo del logo (raw).
     * @param int    $logo_txt_sz  Dimensione font già clampata.
     * @param string $color_style  Stringa stile extra già escapata (es. ';color:#fff') o ''.
     * @return string HTML sicuro.
     */
    private function logo_wordmark_html( $s, $logo_text, $logo_txt_sz, $color_style = '' ) {
        $logo_dot = ! empty( $s['logo_dot'] );
        $dot_pos  = ( ( $s['logo_dot_position'] ?? 'before' ) === 'inline' ) ? 'inline' : 'before';
        $dot_col  = $this->safe_color_css( $s['logo_dot_color'] ?? '' );

        $html = '';
        if ( $logo_dot && $dot_pos === 'before' ) {
            // Retro-compat: senza colore custom il pallino resta currentColor (CSS base).
            $html .= '<span class="olo-mm-logo-dot"' . ( $dot_col ? ' style="background:' . esc_attr( $dot_col ) . '"' : '' ) . '></span>';
        }

        $text_html = esc_html( $logo_text );
        if ( $logo_dot && $dot_pos === 'inline' ) {
            $dot_at = strpos( $logo_text, '.' );
            if ( $dot_at !== false ) {
                $inline_col = $dot_col ?: 'var(--olo-color-primary, #C6F24E)';
                $text_html  = esc_html( substr( $logo_text, 0, $dot_at ) )
                    . '<span class="olo-mm-logo-dot-inline" style="color:' . esc_attr( $inline_col ) . '">.</span>'
                    . esc_html( substr( $logo_text, $dot_at + 1 ) );
            }
        }

        // Carattere, peso, maiuscolo e spaziatura scelti nel controllo «Testo logo» (vuoti = la regola
        // .olo-mm-logo-text: titoli del tema, 700, -0.02em).
        $ff = $this->resolve_font_family( (string) ( $s['logo_text_font'] ?? '' ) );
        $fw = $this->font_weight_css( $s['logo_text_weight'] ?? '' );
        $tt = (string) ( $s['logo_text_transform'] ?? '' );
        $ls = (string) ( $s['logo_text_spacing'] ?? '' );
        $extra = ( $ff && 'inherit' !== $ff ? ';font-family:' . $ff : '' )
            . ( '' !== $fw ? ';font-weight:' . $fw : '' )
            . ( in_array( $tt, [ 'none', 'uppercase', 'lowercase', 'capitalize' ], true ) ? ';text-transform:' . $tt : '' )
            . ( '' !== trim( $ls ) && is_numeric( $ls ) ? ';letter-spacing:' . (float) $ls . 'px' : '' );

        $html .= '<span class="olo-mm-logo-text" style="font-size:' . (int) $logo_txt_sz . 'px' . $color_style . esc_attr( $extra ) . '">' . $text_html . '</span>';
        return $html;
    }

    /* ─── Extra Links ─── */

    /**
     * Rende la tile langswitcher referenziata da lang_tile_id dentro la barra
     * (e nel menu mobile: Off-canvas, Fullscreen, Dropdown). Stesso pattern della
     * search tile del navmenu: la tile vive nel template — configurabile con tutta
     * la sua UI dal builder — e il renderer la sopprime nella posizione originale
     * (referenced_tile_ids).
     *
     * @param array $s      Settings del megamenu.
     * @param bool  $mobile Contesto menu mobile: forza il layout inline della tile.
     */
    private function render_referenced_lang( $s, $mobile = false ) {
        $tile_id = trim( (string) ( $s['lang_tile_id'] ?? '' ) );
        if ( $tile_id === '' ) return;

        $tile_data = Olobuild_Frontend_Renderer::find_tile( $tile_id );
        if ( ! $tile_data || ( $tile_data['type'] ?? '' ) !== 'langswitcher' ) return;

        $manager       = Olobuild_Tile_Manager::instance();
        $tile_instance = $manager->get_tile( 'langswitcher' );
        if ( ! $tile_instance ) return;

        $tile_settings = $tile_data['settings'];
        $cls           = 'olo-mm-lang';
        if ( $mobile ) {
            // Nel menu mobile la tile prende il formato scelto in «Lingue nel menu mobile».
            // «Come la tile» resta quello di prima: le stesse voci, sempre in linea.
            $fmt = self::formato_lingue_mobile( $s );
            $tile_settings['layout'] = 'dropdown' === $fmt ? 'dropdown' : 'inline';
            if ( 'inline' !== $fmt ) {
                $tile_settings['item_box'] = 'codes' === $fmt ? 'box' : 'none';
                $tile_settings['compact']  = false;
            }
            if ( 'codes' === $fmt ) {
                $tile_settings['style'] = 'codes';
            } elseif ( 'names' === $fmt ) {
                $tile_settings['style']        = 'flags';
                $tile_settings['show_label']   = true;
                $tile_settings['label_format'] = 'name';
                $tile_settings['flag_shape']   = 'rounded';
                $tile_settings['flag_size']    = 18;
            } elseif ( 'plain' === $fmt ) {
                $tile_settings['style']      = 'flags';
                $tile_settings['show_label'] = false;
            }
            $cls .= ' olo-mm-lang--' . $fmt;
        }

        echo '<div class="' . esc_attr( $cls ) . '">';
        echo $tile_instance->render( $tile_settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML generated by the referenced tile's render() method, which escapes its output internally
        echo '</div>';
    }

    /**
     * Il pannello mobile si vede aperto: solo nel render dell'anteprima del builder
     * (REST builder/render), con «Anteprima: menu aperto». Il sito non lo vede mai.
     */
    private static function anteprima_aperta( $s ) {
        if ( empty( $s['mobile_preview_open'] ) || ! defined( 'REST_REQUEST' ) || ! REST_REQUEST ) {
            return false;
        }
        return false !== strpos( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), 'builder/render' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- solo confronto con una costante
    }

    /** Formato del selettore lingua nel menu mobile (valori ammessi, default «inline»). */
    private static function formato_lingue_mobile( $s ) {
        $f = (string) ( $s['mobile_lang_format'] ?? 'inline' );
        return in_array( $f, [ 'inline', 'plain', 'codes', 'names', 'dropdown' ], true ) ? $f : 'inline';
    }

    /**
     * Il selettore lingua nel pannello mobile, nel punto scelto. «In testa»: nella testata
     * dell'Off-canvas se il formato ci sta in una riga (inline, bandiere, tendina), altrimenti
     * subito sotto; nel Fullscreen sotto la testata; nel Dropdown sopra le voci.
     * «In fondo»: dopo le voci, in tutti gli stili.
     */
    private function render_mobile_lang( $s, $where, $style ) {
        $pos = 'bottom' === ( $s['mobile_lang_pos'] ?? 'top' ) ? 'bottom' : 'top';
        if ( 'bottom' === $where ) {
            if ( 'bottom' === $pos ) {
                $this->render_referenced_lang( $s, true );
            }
            return;
        }
        if ( 'top' !== $pos ) {
            return;
        }
        $in_riga = in_array( self::formato_lingue_mobile( $s ), [ 'inline', 'plain', 'dropdown' ], true );
        if ( 'offcanvas' === $style ) {
            // 'top' = nella testata, 'under-header' = subito sotto.
            if ( ( 'top' === $where ) === $in_riga ) {
                $this->render_referenced_lang( $s, true );
            }
            return;
        }
        $this->render_referenced_lang( $s, true );
    }

    /**
     * Almeno un link extra esce come pulsante nel menu mobile (stesse condizioni di
     * render_extra_links): le regole dei pulsanti mobili si emettono solo in quel caso.
     */
    private function has_mobile_buttons( $s ) {
        for ( $i = 1; $i <= 4; $i++ ) {
            if ( empty( $s["extra_link_{$i}_button"] ) ) continue;
            if ( ! empty( $s["extra_link_{$i}_cart"] ) && function_exists( 'wc_get_cart_url' ) ) return true;
            if ( trim( (string) ( $s["extra_link_{$i}_label"] ?? '' ) ) !== '' && trim( (string) ( $s["extra_link_{$i}_url"] ?? '' ) ) !== '' ) return true;
        }
        return false;
    }

    private function render_extra_links( $s, $context = 'desktop' ) {
        // Timecode di scroll "sala di regia" — nella zona destra, PRIMA degli extra link.
        if ( $context !== 'mobile' && ! empty( $s['show_timecode'] ) ) {
            echo '<li class="olo-mm-tc-li"><span class="olo-mm-tc">TC 00:00:00:00</span></li>';
        }
        for ( $i = 1; $i <= 4; $i++ ) {
            $label = trim( $s["extra_link_{$i}_label"] ?? '' );
            $url   = trim( $s["extra_link_{$i}_url"] ?? '' );
            // Voce carrello WooCommerce: URL automatico + conteggio "(n)" aggiornato via cart fragments
            $cart_html = '';
            if ( ! empty( $s["extra_link_{$i}_cart"] ) && function_exists( 'wc_get_cart_url' ) ) {
                if ( $label === '' ) { $label = olobuild_t( 'Carrello' ); }
                $url       = wc_get_cart_url();
                $cart_n    = ( function_exists( 'WC' ) && WC()->cart ) ? WC()->cart->get_cart_contents_count() : 0;
                $cart_html = ' <span class="olo-mm-cart-count">(' . (int) $cart_n . ')</span>';
            }
            if ( $label === '' || $url === '' ) continue;
            $blank = ! empty( $s["extra_link_{$i}_blank"] );
            $tgt   = $blank ? ' target="_blank" rel="noopener noreferrer"' : '';
            $is_btn = ! empty( $s["extra_link_{$i}_button"] );
            if ( $context === 'mobile' ) : ?>
                <li<?php echo $is_btn ? ' class="olo-mm-mob-btn-li"' : ''; ?>><a href="<?php echo esc_url( $url ); ?>"<?php echo $is_btn ? ' class="olo-mm-btn olo-mm-mob-btn"' : ''; ?><?php echo $tgt; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $tgt is a fixed literal attribute string set above; URL/label escaped inline ?>><?php echo esc_html( $label ) . $cart_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $cart_html built above from a fixed literal + (int) cart count ?></a></li>
            <?php elseif ( $is_btn ) : ?>
                <li><a class="olo-mm-btn" href="<?php echo esc_url( $url ); ?>"<?php echo $tgt; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $tgt is a fixed literal attribute string set above; URL/label escaped inline ?>><?php echo esc_html( $label ) . $cart_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $cart_html built above from a fixed literal + (int) cart count ?></a></li>
            <?php else : ?>
                <li><a href="<?php echo esc_url( $url ); ?>" data-text="<?php echo esc_attr( $label ); ?>"<?php echo $tgt; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $tgt is a fixed literal attribute string set above; URL/label escaped inline ?>><?php echo esc_html( $label ) . $cart_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $cart_html built above from a fixed literal + (int) cart count ?></a></li>
            <?php endif;
        }
        $phone = trim( (string) ( $s['nav_phone'] ?? '' ) );
        if ( $phone !== '' ) {
            $purl = trim( (string) ( $s['nav_phone_url'] ?? '' ) );
            $pcol = $this->safe_color_css( $s['nav_phone_color'] ?? '' ) ?: 'var(--olo-color-primary)';
            $href = $purl !== '' ? $purl : ( 'tel:' . preg_replace( '/[^0-9+]/', '', $phone ) );
            $li   = $context === 'mobile' ? '<li>' : '<li class="olo-mm-tel-li">';
            // Nel pannello mobile il numero prende il colore delle voci: quello della barra (pensato per il suo fondo)
            // sul fondo del pannello poteva non leggersi (rosso su marrone, 1,5:1).
            $stile_tel = $context === 'mobile' ? '' : ' style="color:' . esc_attr( $pcol ) . '"';
            echo $li . '<a class="olo-mm-tel" href="' . esc_url( $href ) . '"' . $stile_tel . '>' . esc_html( $phone ) . '</a></li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $li is a fixed literal <li> string set above; URL/color/text escaped inline (esc_url/esc_attr/esc_html)
        }
    }

    /* ─── Social Icons ─── */

    private function render_social_icons( $s, $context = 'bar' ) {
        $socials = [
            'facebook'  => 'M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z',
            'instagram' => 'M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zM12 0C8.741 0 8.333.014 7.053.072 2.695.272.273 2.69.073 7.052.014 8.333 0 8.741 0 12c0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98C8.333 23.986 8.741 24 12 24c3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98C15.668.014 15.259 0 12 0zm0 5.838a6.162 6.162 0 100 12.324 6.162 6.162 0 000-12.324zM12 16a4 4 0 110-8 4 4 0 010 8zm6.406-11.845a1.44 1.44 0 100 2.881 1.44 1.44 0 000-2.881z',
            'x'         => 'M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z',
            'linkedin'  => 'M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433a2.062 2.062 0 01-2.063-2.065 2.064 2.064 0 112.063 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z',
            'youtube'   => 'M23.498 6.186a3.016 3.016 0 00-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 00.502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 002.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 002.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z',
            'tiktok'    => 'M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.63.41-1.11 1.04-1.36 1.75-.21.51-.15 1.07-.14 1.61.24 1.64 1.82 3.02 3.5 2.87 1.12-.01 2.19-.66 2.77-1.61.19-.33.4-.67.41-1.06.1-1.79.06-3.57.07-5.36.01-4.03-.01-8.05.02-12.07z',
            'pinterest' => 'M12.017 0C5.396 0 .029 5.367.029 11.987c0 5.079 3.158 9.417 7.618 11.162-.105-.949-.199-2.403.041-3.439.219-.937 1.406-5.957 1.406-5.957s-.359-.72-.359-1.781c0-1.668.967-2.914 2.171-2.914 1.023 0 1.518.769 1.518 1.69 0 1.029-.655 2.568-.994 3.995-.283 1.194.599 2.169 1.777 2.169 2.133 0 3.772-2.249 3.772-5.495 0-2.873-2.064-4.882-5.012-4.882-3.414 0-5.418 2.561-5.418 5.207 0 1.031.397 2.138.893 2.738a.36.36 0 01.083.345l-.333 1.36c-.053.22-.174.267-.402.161-1.499-.698-2.436-2.889-2.436-4.649 0-3.785 2.75-7.262 7.929-7.262 4.163 0 7.398 2.967 7.398 6.931 0 4.136-2.607 7.464-6.227 7.464-1.216 0-2.359-.631-2.75-1.378l-.748 2.853c-.271 1.043-1.002 2.35-1.492 3.146C9.57 23.812 10.763 24 12.017 24c6.624 0 11.99-5.367 11.99-11.988C24.007 5.367 18.641 0 12.017 0z',
            'whatsapp'  => 'M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z',
        ];
        $pos = $s['social_position'] ?? 'menu-footer';
        $has_any = false;
        foreach ( $socials as $key => $path ) {
            if ( ! empty( $s["social_{$key}"] ) ) { $has_any = true; break; }
        }
        if ( ! $has_any ) return;

        // Link, nome e colore del marchio come nel Menu di navigazione (Olobuild_Social_Tile::link_menu());
        // le icone restano quelle di sempre del Mega Menu. «x» è la «twitter» della tile Link social.
        echo '<div class="olo-mm-social olo-mm-social-' . esc_attr( $context ) . '">';
        foreach ( $socials as $key => $path ) {
            $url = $s["social_{$key}"] ?? '';
            if ( empty( $url ) ) continue;
            echo Olobuild_Social_Tile::link_menu( 'x' === $key ? 'twitter' : $key, $url, '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="' . $path . '"/></svg>' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- link_menu() esegue l'escape di URL, nome e colori; $path è un tracciato SVG fisso di questo metodo
        }
        echo '</div>';
    }

    /* ─── Pagina corrente ─── */

    /**
     * La voce porta alla pagina che si sta guardando? Si confrontano i PERCORSI, non gli URL
     * interi: le voci possono essere relative («/una-scuola-intera/», come vogliono i link
     * portabili) mentre home_url() è assoluto, e la lingua di OLOlang viaggia in ?lang=, che
     * non cambia pagina. Prima il confronto era trailingslashit( url ) === home_url( richiesta ):
     * con voci relative non era mai vero, e con ?lang= la barra finiva dopo la query.
     * Non sono «correnti» le ancore (#…), mailto:/tel: e i link verso un altro sito.
     */
    private function e_pagina_corrente( $url ) {
        $precisione = $this->precisione_voce( $url );
        if ( $precisione < 0 ) return false;
        // Fra le voci della stessa pagina si accende la più precisa (24 nov 2026): su «/caffe/?product_cat=capsule»
        // «Capsule» sì, «Il caffè» (/caffe/) no. Prima si accendevano tutte e due, e ogni altra voce verso /caffe/.
        return null === $this->piu_precisa || $precisione >= $this->piu_precisa;
    }

    /** @var int|null Quanti parametri dell'indirizzo combaciano nella voce più precisa del menu (null: non calcolato). */
    private $piu_precisa = null;

    /** La voce più precisa fra voci, sottovoci e sotto-sottovoci del menu, prima di disegnarlo. */
    private function calcola_piu_precisa( $tree, $children, $grandchildren ) {
        $max = -1;
        $tutte = (array) $tree;
        foreach ( array_merge( array_values( (array) $children ), array_values( (array) $grandchildren ) ) as $gruppo ) {
            $tutte = array_merge( $tutte, (array) $gruppo );
        }
        foreach ( $tutte as $voce ) {
            if ( is_object( $voce ) ) {
                $max = max( $max, $this->precisione_voce( $voce->url ?? '' ) );
            }
        }
        $this->piu_precisa = $max >= 0 ? $max : null;
    }

    /**
     * -1 se la voce non porta alla pagina che si sta guardando, altrimenti quanti parametri del suo indirizzo
     * (lingua esclusa) combaciano con quelli della richiesta: 0 per «/caffe/», 1 per «/caffe/?product_cat=capsule».
     */
    private function precisione_voce( $url ) {
        static $corrente = null;
        if ( $corrente === null ) {
            $req = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only parsed and compared, never output
            $p   = wp_parse_url( (string) $req );
            $q   = [];
            if ( is_array( $p ) && ! empty( $p['query'] ) ) {
                wp_parse_str( $p['query'], $q );
            }
            $corrente = [ 'path' => $this->percorso_normale( is_array( $p ) ? ( $p['path'] ?? '/' ) : '/' ), 'query' => $q ];
        }
        $url = trim( (string) $url );
        if ( $url === '' || $url[0] === '#' ) return -1;
        $v = wp_parse_url( $url );
        if ( ! is_array( $v ) ) return -1;
        // «/pagina/#sezione» porta a una sezione, come «#sezione»: la voce non si accende sulla pagina
        // (nella home le voci delle ancore risultavano tutte attive appena aperta).
        if ( isset( $v['fragment'] ) && $v['fragment'] !== '' ) return -1;
        if ( ! empty( $v['scheme'] ) && ! in_array( strtolower( $v['scheme'] ), [ 'http', 'https' ], true ) ) return -1;
        if ( ! empty( $v['host'] ) ) {
            $casa = (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST );
            if ( strcasecmp( $v['host'], $casa ) !== 0 ) return -1;
        }
        $path = (string) ( $v['path'] ?? '/' );
        if ( $path === '' ) $path = '/';
        if ( $path[0] !== '/' ) {
            // Relativo alla home («pagina/»): si risolve sotto la cartella del sito.
            $path = trailingslashit( (string) ( wp_parse_url( home_url( '/' ), PHP_URL_PATH ) ?: '/' ) ) . $path;
        }
        if ( $this->percorso_normale( $path ) !== $corrente['path'] ) return -1;
        // ?page_id=73 e simili: i parametri della voce (tranne la lingua) devono esserci uguali,
        // e un parametro che sceglie la pagina presente solo nella richiesta esclude la voce
        // (con i permalink semplici «/» non è anche la pagina ?page_id=73).
        $vq = [];
        if ( ! empty( $v['query'] ) ) {
            wp_parse_str( $v['query'], $vq );
            unset( $vq['lang'] );
            foreach ( $vq as $k => $val ) {
                if ( ! isset( $corrente['query'][ $k ] ) || (string) $corrente['query'][ $k ] !== (string) $val ) return -1;
            }
        }
        foreach ( [ 'page_id', 'p', 'cat', 'tag', 's', 'author', 'post_type', 'name', 'pagename', 'm' ] as $k ) {
            if ( isset( $corrente['query'][ $k ] ) && ! isset( $vq[ $k ] ) ) return -1;
        }
        return count( $vq );
    }

    /** Percorso confrontabile: decodificato, con una sola barra in testa e in coda. */
    private function percorso_normale( $p ) {
        $p = '/' . trim( rawurldecode( (string) $p ), '/' );
        return $p === '/' ? '/' : $p . '/';
    }

    /** Una sottovoce (o una sua sottovoce) è la pagina corrente: la voce madre resta accesa. */
    private function ramo_corrente( $subs, $grandchildren ) {
        foreach ( (array) $subs as $sub ) {
            if ( ! is_object( $sub ) ) continue;
            if ( $this->e_pagina_corrente( $sub->url ?? '' ) ) return true;
            foreach ( (array) ( $grandchildren[ $sub->ID ?? 0 ] ?? [] ) as $gc ) {
                if ( is_object( $gc ) && $this->e_pagina_corrente( $gc->url ?? '' ) ) return true;
            }
        }
        return false;
    }

    /** ' aria-current="page"' sul link della pagina corrente. */
    private function aria_corrente( $url ) {
        return $this->e_pagina_corrente( $url ) ? ' aria-current="page"' : '';
    }

    /* ─── HTML ─── */

    private function render_html( $tree, $children, $grandchildren, $s, $uid ) {
        $total       = count( $tree );
        $show_desc   = ! empty( $s['show_descriptions'] );
        ?>
        <?php
        $logo_img    = esc_url( $s['logo_image'] ?? '' );
        $logo_link   = esc_url( $s['logo_link'] ?: home_url('/') );
        $logo_sticky = esc_url( $s['logo_sticky'] ?? '' );
        $mob_logo    = esc_url( $s['mobile_logo'] ?? '' );
        // Logo testuale (wordmark): usato quando non c'è un'immagine logo
        $logo_text   = trim( (string) ( $s['logo_text'] ?? '' ) );
        $logo_dot    = ! empty( $s['logo_dot'] );
        $ltc_raw     = trim( (string) ( $s['logo_text_color'] ?? '' ) );
        $logo_txt_c  = preg_match( '/^#[0-9a-fA-F]{3,8}$/', $ltc_raw ) || preg_match( '/^(rgb|hsl|var)/i', $ltc_raw ) ? $ltc_raw : '';
        $logo_txt_sz = max( 12, min( 40, absint( $s['logo_text_size'] ?? 19 ) ) );
        // «Nome accanto all'immagine» (1.4.932): lo stemma e il nome scritto insieme. Spento, con un'immagine il testo
        // non compare, come prima.
        $logo_con_nome = ! empty( $s['logo_text_with_image'] ) && $logo_text !== '';
        $logo_crest  = trim( (string) ( $s['logo_crest'] ?? '' ) );
        $crest_bg    = $this->safe_color_css( $s['logo_crest_bg'] ?? '' ) ?: 'var(--olo-color-primary, #c8ff3c)';
        $crest_col   = $this->safe_color_css( $s['logo_crest_color'] ?? '' ) ?: 'var(--olo-color-primary-contrast, #0a2a1e)';
        $mob_search  = ! empty( $s['mobile_search'] );
        /*
         * Le quattro impostazioni del menu a schermo intero erano lette solo in
         * render_css(): qui dentro non esistevano, e PHP le trattava come null.
         *
         * Il guaio non era l'avviso ma cosa ne seguiva. `null !== ''` in PHP e'
         * VERO, quindi la condizione «c'e' qualcosa da scrivere nel piede»
         * risultava sempre soddisfatta: il menu a schermo intero mostrava una
         * fascia in fondo con un collegamento vuoto che porta a '#'. E
         * $mob_numbers, sempre nullo, spegneva la numerazione delle voci anche
         * quando il docente l'aveva accesa. Contati 252 avvisi nei registri del
         * server il 12 agosto 2026.
         */
        $mob_numbers   = ! empty( $s['mobile_numbers'] );
        $mob_foot_text = trim( (string) ( $s['mobile_footer_text'] ?? '' ) );
        $mob_foot_cta  = trim( (string) ( $s['mobile_footer_cta_text'] ?? '' ) );
        $mob_foot_url  = trim( (string) ( $s['mobile_footer_cta_url'] ?? '' ) );
        $mob_piede     = $this->disegno_mobile( $s )[2];
        $mob_bar_logo= ! empty( $s['mobile_bar_logo'] );
        $search_icon = ! empty( $s['search_icon'] );
        $ham_style_val = $s['hamburger_style'] ?? 'classic';
        $search_svg  = $this->get_search_svg( $s['search_icon_style'] ?? 'lens' );
        $tgl_style   = $s['mob_toggle_style'] ?? 'chevron';
        $tgl_size    = intval( $s['mob_toggle_size'] ?? 20 );
        $toggle_svg  = $this->get_toggle_svg( $tgl_style, $tgl_size );
        // Sottomenu nel pannello mobile. Sempre aperti: la voce genitore è un link.
        $sub_mode     = in_array( $s['mobile_submenu'] ?? 'accordion', [ 'accordion', 'drill', 'open' ], true ) ? $s['mobile_submenu'] : 'accordion';
        $parent_link  = 'open' === $sub_mode || 'link' === ( $s['mobile_parent_click'] ?? 'toggle' );
        // La sezione della pagina in cui si è parte aperta (solo a fisarmonica).
        $open_current = 'accordion' === $sub_mode && ! empty( $s['mobile_open_current'] ?? true );
        $preview_open = self::anteprima_aperta( $s );
        $mob_style_r  = $s['mobile_style'] ?? 'offcanvas';
        $ham_label    = trim( (string) ( $s['hamburger_label'] ?? '' ) );
        $ham_box      = in_array( $s['hamburger_box'] ?? 'none', [ 'circle', 'square', 'pill' ], true ) ? $s['hamburger_box'] : '';
        // Swipe per chiudere: verso il lato del pannello laterale, in giù per quello dal basso.
        $oc_dir       = $s['mobile_slide_direction'] ?? 'left';
        $swipe        = ! empty( $s['offcanvas_fullscreen'] ) || 'top' === $oc_dir ? '' : ( 'bottom' === $oc_dir ? 'down' : ( 'right' === ( $s['mobile_side'] ?? 'left' ) ? 'right' : 'left' ) );

        // Hamburger SVG icons — ogni stile ha un SVG dedicato per stato aperto/chiuso
        $hamburger_svgs = [
            'classic'  => '<svg class="olo-mm-ham-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line class="olo-mm-ham-top" x1="3" y1="6" x2="21" y2="6"/><line class="olo-mm-ham-mid" x1="3" y1="12" x2="21" y2="12"/><line class="olo-mm-ham-bot" x1="3" y1="18" x2="21" y2="18"/></svg>',
            'squeeze'  => '<svg class="olo-mm-ham-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line class="olo-mm-ham-top" x1="3" y1="6" x2="21" y2="6"/><line class="olo-mm-ham-mid" x1="3" y1="12" x2="21" y2="12"/><line class="olo-mm-ham-bot" x1="3" y1="18" x2="21" y2="18"/></svg>',
            'arrow'    => '<svg class="olo-mm-ham-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line class="olo-mm-ham-top" x1="3" y1="6" x2="21" y2="6"/><line class="olo-mm-ham-mid" x1="3" y1="12" x2="21" y2="12"/><line class="olo-mm-ham-bot" x1="3" y1="18" x2="21" y2="18"/></svg>',
            'minimal'  => '<svg class="olo-mm-ham-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line class="olo-mm-ham-top" x1="3" y1="8" x2="16" y2="8"/><line class="olo-mm-ham-bot" x1="3" y1="16" x2="21" y2="16"/></svg>',
            'dot-grid' => '<svg class="olo-mm-ham-svg" viewBox="0 0 24 24" fill="currentColor"><circle class="olo-mm-ham-d1" cx="5" cy="5" r="2"/><circle class="olo-mm-ham-d2" cx="12" cy="5" r="2"/><circle class="olo-mm-ham-d3" cx="19" cy="5" r="2"/><circle class="olo-mm-ham-d4" cx="5" cy="12" r="2"/><circle class="olo-mm-ham-d5" cx="12" cy="12" r="2"/><circle class="olo-mm-ham-d6" cx="19" cy="12" r="2"/><circle class="olo-mm-ham-d7" cx="5" cy="19" r="2"/><circle class="olo-mm-ham-d8" cx="12" cy="19" r="2"/><circle class="olo-mm-ham-d9" cx="19" cy="19" r="2"/></svg>',
            'collapse' => '<svg class="olo-mm-ham-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line class="olo-mm-ham-top" x1="3" y1="6" x2="21" y2="6"/><line class="olo-mm-ham-mid" x1="3" y1="12" x2="21" y2="12"/><line class="olo-mm-ham-bot" x1="3" y1="18" x2="21" y2="18"/></svg>',
            'rotate'   => '<svg class="olo-mm-ham-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line class="olo-mm-ham-top" x1="3" y1="6" x2="21" y2="6"/><line class="olo-mm-ham-mid" x1="3" y1="12" x2="21" y2="12"/><line class="olo-mm-ham-bot" x1="3" y1="18" x2="21" y2="18"/></svg>',
            'elastic'  => '<svg class="olo-mm-ham-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line class="olo-mm-ham-top" x1="3" y1="6" x2="21" y2="6"/><line class="olo-mm-ham-mid" x1="3" y1="12" x2="21" y2="12"/><line class="olo-mm-ham-bot" x1="3" y1="18" x2="21" y2="18"/></svg>',
            'morph'    => '<svg class="olo-mm-ham-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path class="olo-mm-ham-top" d="M3 6h18"/><path class="olo-mm-ham-mid" d="M3 12h18"/><path class="olo-mm-ham-bot" d="M3 18h18"/></svg>',
            'magnetic' => '<svg class="olo-mm-ham-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line class="olo-mm-ham-top" x1="3" y1="6" x2="21" y2="6"/><line class="olo-mm-ham-mid" x1="3" y1="12" x2="21" y2="12"/><line class="olo-mm-ham-bot" x1="3" y1="18" x2="21" y2="18"/></svg>',
        ];
        $ham_svg = $hamburger_svgs[ $ham_style_val ] ?? $hamburger_svgs['classic'];

        // Collect CTA button items for mobile bar
        $cta_items = [];
        foreach ( $tree as $idx => $item ) {
            if ( $this->is_button_item( $item, $idx, $total, $s ) ) {
                $cta_items[] = $item;
            }
        }
        ?>
        <div class="olo-megamenu <?php echo esc_attr( $uid ); ?> olo-mm-sub-<?php echo esc_attr( $sub_mode ); ?><?php echo $parent_link ? ' olo-mm-parent-link' : ''; ?><?php echo ! empty( $s['mobile_btn_sticky'] ) ? ' olo-mm-btn-fissi' : ''; ?><?php echo $preview_open ? ' olo-mm-anteprima' . ( 'offcanvas' !== $mob_style_r ? ' olo-mm-mob-active' : '' ) : ''; ?>" data-uid="<?php echo esc_attr( $uid ); ?>"<?php echo 'drill' === $sub_mode ? ' data-label-back="' . esc_attr( olobuild_t( 'Indietro' ) ) . '" data-label-vai="' . esc_attr( olobuild_t( 'Vai a %s' ) ) . '"' : ''; ?>>
                        <?php if ( ! empty( $s['topbar_enabled'] ) ) : ?>
            <div class="olo-mm-topbar">
                <div class="olo-mm-topbar-left">
                    <?php $tb_left = $s['topbar_left_content'] ?? 'none'; ?>
                    <?php if ( $tb_left === 'hamburger' ) : ?>
                        <button class="olo-mm-topbar-hamburger" style="background:none;border:none;color:inherit;cursor:pointer;padding:4px;position:relative" onclick="var p=this.nextElementSibling;if(p)p.style.display=p.style.display==='block'?'none':'block'" aria-label="<?php echo esc_attr( olobuild_t( 'Menu' ) ); ?>">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 12h18M3 6h18M3 18h18"/></svg>
                        </button>
                        <?php
                        $tb_menu_id = absint( $s['topbar_left_menu_id'] ?? 0 );
                        if ( $tb_menu_id ) :
                            $tb_items = wp_get_nav_menu_items( $tb_menu_id );
                            if ( $tb_items ) : ?>
                        <div class="olo-mm-topbar-dropdown" style="background:<?php echo esc_attr($s['topbar_bg']); ?>">
                            <?php foreach ( $tb_items as $ti ) : ?>
                            <a href="<?php echo esc_url( $ti->url ); ?>"><?php echo esc_html( $ti->title ); ?></a>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; endif; ?>
                    <?php elseif ( $tb_left === 'text' ) : ?>
                        <span><?php echo wp_kses_post( $s['topbar_left_text'] ?? '' ); ?></span>
                    <?php elseif ( $tb_left === 'ticker' ) :
                        $ticker_raw = $s['topbar_ticker_items'] ?? '';
                        $ticker_arr = array_filter( array_map( 'trim', explode( "\n", $ticker_raw ) ) );
                        if ( ! empty( $ticker_arr ) ) : ?>
                        <div class="olo-mm-topbar-ticker">
                            <?php if ( ! empty( $s['topbar_ticker_label'] ) ) : ?>
                            <span class="olo-mm-topbar-ticker-label"><?php echo esc_html( $s['topbar_ticker_label'] ); ?></span>
                            <?php endif; ?>
                            <div class="olo-mm-topbar-ticker-wrap">
                                <div class="olo-mm-topbar-ticker-items">
                                    <?php foreach ( $ticker_arr as $ti ) : ?><span><?php echo esc_html( $ti ); ?></span><?php endforeach; ?>
                                    <?php foreach ( $ticker_arr as $ti ) : ?><span><?php echo esc_html( $ti ); ?></span><?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    <?php endif; endif; ?>
                </div>
                <div class="olo-mm-topbar-right">
                    <?php if ( ! empty( $s['topbar_right_text'] ) ) : ?>
                        <span><?php echo wp_kses_post( $s['topbar_right_text'] ); ?></span>
                    <?php endif; ?>
                    <?php if ( ! empty( $s['topbar_right_social'] ) || ! empty( $s['social_in_topbar'] ) ) :
                        $tb_socials = [
                            'facebook'  => ['url' => $s['social_facebook'] ?? '',  'icon' => '<path d="M18 2h-3a5 5 0 00-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 011-1h3z"/>'],
                            'x'         => ['url' => $s['social_x'] ?? '',         'icon' => '<path d="M4 4l6.5 7.8L4 20h2.1l5.6-7 4.5 7H20l-6.8-8.2L19.5 4h-2.1l-5.2 6.5L8 4H4z"/>'],
                            'instagram' => ['url' => $s['social_instagram'] ?? '', 'icon' => '<rect x="2" y="2" width="20" height="20" rx="5" fill="none" stroke="currentColor" stroke-width="1.5"/><circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="1.5"/><circle cx="17.5" cy="6.5" r="1.5"/>'],
                            'linkedin'  => ['url' => $s['social_linkedin'] ?? '',  'icon' => '<path d="M16 8a6 6 0 016 6v7h-4v-7a2 2 0 00-4 0v7h-4v-7a6 6 0 016-6z"/><rect x="2" y="9" width="4" height="12"/><circle cx="4" cy="4" r="2"/>'],
                            'youtube'   => ['url' => $s['social_youtube'] ?? '',   'icon' => '<path d="M22.54 6.42A2.78 2.78 0 0020.6 4.5C18.88 4 12 4 12 4s-6.88 0-8.6.5A2.78 2.78 0 001.46 6.42 29 29 0 001 12a29 29 0 00.46 5.58A2.78 2.78 0 003.4 19.5C5.12 20 12 20 12 20s6.88 0 8.6-.5a2.78 2.78 0 001.94-1.92A29 29 0 0023 12a29 29 0 00-.46-5.58zM9.75 15.02V8.98L15.5 12l-5.75 3.02z"/>'],
                        ];
                    ?>
                        <div class="olo-mm-topbar-social">
                        <?php foreach ( $tb_socials as $sn => $sd ) :
                            if ( ! empty( $sd['url'] ) ) : ?>
                            <a href="<?php echo esc_url( $sd['url'] ); ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr( $sn ); ?>">
                                <svg viewBox="0 0 24 24"><?php echo $sd['icon']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG icon markup hardcoded in the $tb_socials array above ?></svg>
                            </a>
                        <?php endif; endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <?php
                    $show_topbar_search = ! empty( $s['topbar_right_search'] ) || in_array( $s['search_position'] ?? 'navbar', ['topbar', 'both'] );
                    if ( $show_topbar_search ) : ?>
                        <div class="olo-mm-topbar-search-wrap" style="display:flex;align-items:center;gap:6px;position:relative">
                            <span class="olo-mm-topbar-search" onclick="var f=this.nextElementSibling;if(f){if(f.style.display==='flex'){f.style.display='none'}else{f.style.display='flex';f.querySelector('input').focus()}}" title="<?php echo esc_attr( olobuild_t( 'Cerca' ) ); ?>" style="cursor:pointer;display:flex">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
                            </span>
                            <form class="olo-mm-topbar-search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>" method="get" style="display:none;position:absolute;right:0;top:100%;margin-top:8px;z-index:999;background:<?php echo esc_attr($s['topbar_bg'] ?: 'var(--olo-color-dark, #1f2937)'); ?>;padding:8px;border-radius:6px;box-shadow:0 4px 12px rgba(0,0,0,.2)">
                                <input type="search" name="s" placeholder="<?php echo esc_attr( olobuild_t( 'Cerca...' ) ); ?>" style="width:220px;padding:8px 12px;border:1px solid rgba(255,255,255,.2);border-radius:4px;background:rgba(255,255,255,.1);color:<?php echo esc_attr($s['topbar_link_color'] ?: 'var(--olo-color-light, #fff)'); ?>;font-size:13px;outline:none" />
                            </form>
                        </div>
                    <?php endif; ?>
                    <?php if ( ! empty( $s['topbar_right_cart'] ) && function_exists( 'WC' ) ) :
                        $cart_count = WC()->cart ? WC()->cart->get_cart_contents_count() : 0; ?>
                        <a href="<?php echo esc_url( wc_get_cart_url() ); ?>" class="olo-mm-topbar-cart">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 002 1.61h9.72a2 2 0 002-1.61L23 6H6"/></svg>
                            <span><?php echo (int) $cart_count; ?> Items</span>
                        </a>
                    <?php endif; ?>
                    <?php if ( ! empty( $s['topbar_right_cta_label'] ) && ! empty( $s['topbar_right_cta_url'] ) ) : ?>
                        <a href="<?php echo esc_url( $s['topbar_right_cta_url'] ); ?>" class="olo-mm-topbar-cta" style="background:<?php echo esc_attr( $s['topbar_right_cta_bg'] ?: 'var(--olo-color-primary, #2563EB)' ); ?>;color:<?php echo esc_attr( $s['topbar_right_cta_color'] ); ?>"><?php echo esc_html( $s['topbar_right_cta_label'] ); ?></a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
            <div class="olo-mm-bar">
                <?php // Mobile logo (shown only on mobile via CSS) ?>
                <?php if ( $mob_bar_logo ) : ?>
                <a class="olo-mm-mobile-logo<?php echo $logo_con_nome && ( $mob_logo ?: $logo_img ) ? ' olo-mm-logo--con-nome' : ''; ?>" href="<?php echo $logo_link; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- esc_url()-escaped at assignment above ?>">
                    <?php if ( $mob_logo ?: $logo_img ) : ?><img src="<?php echo $mob_logo ?: $logo_img; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- both URLs esc_url()-escaped at assignment above; size absint-clamped, color esc_attr()-escaped inline ?>" alt="<?php echo esc_attr( $logo_con_nome ? '' : olobuild_t( 'Logo' ) ); ?>"><?php if ( $logo_con_nome ) { echo $this->logo_wordmark_html( $s, $logo_text, $logo_txt_sz, $logo_txt_c ? ';color:' . esc_attr( $logo_txt_c ) : '' ); } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML built by logo_wordmark_html() with esc_html/esc_attr/safe_color_css ?><?php elseif ( $logo_text !== '' ) : ?><?php echo $this->logo_mark_html( $s ) . $this->logo_wordmark_html( $s, $logo_text, $logo_txt_sz, $logo_txt_c ? ';color:' . esc_attr( $logo_txt_c ) : '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML built by logo_mark_html() and logo_wordmark_html() with esc_html/esc_attr/safe_color_css ?><?php endif; ?>
                </a>
                <?php endif; ?>

                <?php // Mobile search icon ?>
                <?php if ( $mob_search ) : ?>
                <button class="olo-mm-mobile-search olo-mm-icon-btn" aria-label="<?php echo esc_attr( olobuild_t( 'Cerca' ) ); ?>" type="button"><?php echo $search_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG markup from get_search_svg() (hardcoded strings) ?></button>
                <?php endif; ?>

                <?php // Mobile CTA buttons (visible only on mobile via CSS) ?>
                <?php if ( ! empty( $cta_items ) ) : ?>
                <div class="olo-mm-mobile-cta">
                    <?php foreach ( $cta_items as $cta ) : ?>
                    <a href="<?php echo esc_url( $cta->url ); ?>" class="olo-mm-btn olo-mm-mob-btn"<?php echo $cta->target ? ' target="' . esc_attr( $cta->target ) . '"' : ''; ?>><?php echo esc_html( $cta->title ); ?></a>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <button class="olo-mm-hamburger olo-mm-ham-<?php echo esc_attr( $ham_style_val ); ?><?php echo '' !== $ham_label ? ' olo-mm-ham-con-label' : ''; ?><?php echo $ham_box ? ' olo-mm-ham-box olo-mm-ham-box--' . esc_attr( $ham_box ) : ''; ?><?php echo $preview_open ? ' olo-mm-ham-open' : ''; ?>" type="button" aria-label="<?php echo esc_attr( olobuild_t( 'Apri il menu' ) ); ?>" data-label-open="<?php echo esc_attr( olobuild_t( 'Apri il menu' ) ); ?>" data-label-close="<?php echo esc_attr( olobuild_t( 'Chiudi il menu' ) ); ?>" aria-expanded="false" aria-controls="<?php echo esc_attr( $uid ); ?>-mpanel">
                    <?php echo $ham_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG markup from the hardcoded $hamburger_svgs map above ?>
                    <?php if ( '' !== $ham_label ) : ?><span class="olo-mm-ham-label" aria-hidden="true"><?php echo esc_html( $ham_label ); ?></span><?php endif; ?>
                </button>

                <?php // Desktop logo ?>
                <?php
                $logo_pos_val = $s['logo_position'] ?? 'left';
                $is_split = ( $logo_pos_val === 'split' );
                ?>
                <?php if ( $logo_img ) : ?>
                <a class="olo-mm-logo<?php echo $logo_con_nome ? ' olo-mm-logo--text olo-mm-logo--con-nome' : ''; ?>" href="<?php echo $logo_link; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- esc_url()-escaped at assignment above ?>"<?php echo $logo_con_nome && $logo_txt_c ? ' style="color:' . esc_attr( $logo_txt_c ) . '"' : ''; ?>>
                    <img class="olo-mm-logo-default" src="<?php echo $logo_img; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- esc_url()-escaped at assignment above ?>" alt="<?php echo esc_attr( $logo_con_nome ? '' : olobuild_t( 'Logo' ) ); ?>">
                    <?php if ( $logo_sticky ) : ?><img class="olo-mm-logo-sticky" src="<?php echo $logo_sticky; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- esc_url()-escaped at assignment above ?>" alt="<?php echo esc_attr( $logo_con_nome ? '' : olobuild_t( 'Logo' ) ); ?>" style="display:none;"><?php endif; ?>
                    <?php if ( $logo_con_nome ) { echo $this->logo_wordmark_html( $s, $logo_text, $logo_txt_sz ); } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML built by logo_wordmark_html() with esc_html/esc_attr/safe_color_css ?>
                </a>
                <?php elseif ( $logo_text !== '' ) : ?>
                <a class="olo-mm-logo olo-mm-logo--text" href="<?php echo $logo_link; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- esc_url()-escaped at assignment above; color esc_attr()-escaped inline ?>"<?php echo $logo_txt_c ? ' style="color:' . esc_attr( $logo_txt_c ) . '"' : ''; ?>>
                    <?php echo $this->logo_mark_html( $s ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML built by logo_mark_html(): colors from safe_color_css(), sizes clamped numbers, icon from render_icon_html() ?><?php if ( $logo_crest !== '' ) : ?><span class="olo-mm-crest" style="background:<?php echo $crest_bg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- crest colors validated by safe_color_css() whitelist above; size absint-clamped; texts esc_html()-escaped inline ?>;color:<?php echo $crest_col; ?>"><?php echo esc_html( $logo_crest ); ?></span><?php endif; ?><?php echo $this->logo_wordmark_html( $s, $logo_text, $logo_txt_sz ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML built by logo_wordmark_html() with esc_html/esc_attr/safe_color_css ?>
                </a>
                <?php endif; ?>

                <?php if ( $is_split ) : ?>
                <?php
                    // Split nav: divide items into left and right halves
                    $split_point = (int) ceil( $total / 2 );
                    $left_items  = array_slice( $tree, 0, $split_point );
                    $right_items = array_slice( $tree, $split_point );
                ?>
                <ul class="olo-mm-nav olo-mm-nav-left">
                    <?php foreach ( $left_items as $idx => $item ) :
                        $subs       = $children[ $item->ID ] ?? [];
                        $is_current = $this->e_pagina_corrente( $item->url ) || $this->ramo_corrente( $subs, $grandchildren );
                        $is_button  = $this->is_button_item( $item, $idx, $total, $s );
                        $is_mega    = ! $is_button && $this->is_mega_item( $item, $subs, $grandchildren, $s );
                        $has_panel_tpl = ! $is_button && $this->get_panel_template_id( $item, $s ) > 0;
                        $has_subs   = ! $is_button && ( ! empty( $subs ) || $has_panel_tpl );
                        $li_classes = [];
                        if ( $is_current ) $li_classes[] = 'olo-mm-active';
                        $li_attr = ! empty( $li_classes ) ? ' class="' . esc_attr( implode( ' ', $li_classes ) ) . '"' : '';
                    ?>
                    <li<?php echo $li_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attribute string built with esc_attr() above ?>>
                        <?php $this->render_nav_item_content( $item, $subs, $grandchildren, $s, $show_desc, $is_button, $is_mega, $has_panel_tpl, $has_subs ); ?>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <ul class="olo-mm-nav olo-mm-nav-right">
                    <?php foreach ( $right_items as $idx => $item ) :
                        $real_idx   = $idx + $split_point;
                        $subs       = $children[ $item->ID ] ?? [];
                        $is_current = $this->e_pagina_corrente( $item->url ) || $this->ramo_corrente( $subs, $grandchildren );
                        $is_button  = $this->is_button_item( $item, $real_idx, $total, $s );
                        $is_mega    = ! $is_button && $this->is_mega_item( $item, $subs, $grandchildren, $s );
                        $has_panel_tpl = ! $is_button && $this->get_panel_template_id( $item, $s ) > 0;
                        $has_subs   = ! $is_button && ( ! empty( $subs ) || $has_panel_tpl );
                        $li_classes = [];
                        if ( $is_current ) $li_classes[] = 'olo-mm-active';
                        $li_attr = ! empty( $li_classes ) ? ' class="' . esc_attr( implode( ' ', $li_classes ) ) . '"' : '';
                    ?>
                    <li<?php echo $li_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attribute string built with esc_attr() above ?>>
                        <?php $this->render_nav_item_content( $item, $subs, $grandchildren, $s, $show_desc, $is_button, $is_mega, $has_panel_tpl, $has_subs ); ?>
                    </li>
                    <?php endforeach; ?>
                    <?php $this->render_extra_links( $s ); ?>
                </ul>
                <?php endif; ?>

                <ul class="olo-mm-nav"<?php echo $is_split ? ' style="display:none!important"' : ''; ?>>
                    <?php foreach ( $tree as $idx => $item ) :
                        $subs       = $children[ $item->ID ] ?? [];
                        $is_current = $this->e_pagina_corrente( $item->url ) || $this->ramo_corrente( $subs, $grandchildren );
                        $is_button  = $this->is_button_item( $item, $idx, $total, $s );
                        $is_mega    = ! $is_button && $this->is_mega_item( $item, $subs, $grandchildren, $s );
                        $has_panel_tpl = ! $is_button && $this->get_panel_template_id( $item, $s ) > 0;
                        $has_subs   = ! $is_button && ( ! empty( $subs ) || $has_panel_tpl );

                        $li_classes = [];
                        if ( $is_current ) $li_classes[] = 'olo-mm-active';
                        $li_attr = ! empty( $li_classes ) ? ' class="' . esc_attr( implode( ' ', $li_classes ) ) . '"' : '';
                    ?>
                        <li<?php echo $li_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attribute string built with esc_attr() above ?>>
                            <?php if ( $is_button ) : ?>
                                <a href="<?php echo esc_url( $item->url ); ?>" class="olo-mm-btn"<?php echo $item->target ? ' target="' . esc_attr( $item->target ) . '"' : ''; ?><?php echo $this->aria_corrente( $item->url ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed literal attribute ?>>
                                    <?php echo esc_html( $item->title ); ?>
                                </a>
                            <?php else : ?>
                                <a href="<?php echo esc_url( $item->url ); ?>" data-text="<?php echo esc_attr( $item->title ); ?>"<?php echo $item->target ? ' target="' . esc_attr( $item->target ) . '"' : ''; ?><?php echo $has_subs ? ' aria-haspopup="true" aria-expanded="false"' : ''; ?><?php echo $this->aria_corrente( $item->url ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed literal attribute ?>>
                                    <?php echo esc_html( $item->title ); ?>
                                    <?php $item_badge = $this->get_item_badge( $item ); if ( $item_badge !== '' ) : ?><span class="olo-mm-badge"><?php echo esc_html( $item_badge ); ?></span><?php endif; ?>
                                    <?php if ( $has_subs ) : ?>
                                        <svg class="olo-mm-chevron" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd"/></svg>
                                    <?php endif; ?>
                                </a>
                                <?php
                                    $panel_tpl_id = $this->get_panel_template_id( $item, $s );
                                    if ( $panel_tpl_id ) :
                                ?>
                                    <?php $this->render_template_panel( $panel_tpl_id ); ?>
                                <?php elseif ( $is_mega && ! empty( $subs ) ) : ?>
                                    <?php $this->render_mega_panel( $subs, $grandchildren, $s, $show_desc ); ?>
                                <?php elseif ( $has_subs ) : ?>
                                    <?php $this->render_simple_dropdown( $subs ); ?>
                                <?php endif; ?>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                    <?php if ( empty( $s['extra_links_right'] ) ) { $this->render_extra_links( $s ); } ?>
                </ul>
                <?php if ( ! empty( $s['extra_links_right'] ) ) : ?>
                <ul class="olo-mm-nav olo-mm-nav-utils"><?php $this->render_extra_links( $s ); ?></ul>
                <?php endif; ?>

                <?php // Selettore lingua referenziato (dopo gli extra link, prima della search) ?>
                <?php $this->render_referenced_lang( $s ); ?>

                <?php // Desktop search icon — search_style: expand (inline) | overlay | command ?>
                <?php if ( $search_icon ) :
                    $search_style = $s['search_style'] ?? 'expand';
                ?>
                <button class="olo-mm-search-icon olo-mm-icon-btn" data-olo-search-style="<?php echo esc_attr( $search_style ); ?>" aria-label="<?php echo esc_attr( olobuild_t( 'Cerca' ) ); ?>" type="button"><?php echo $search_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG markup from get_search_svg() (hardcoded strings) ?></button>
                <?php if ( $search_style === 'expand' ) : ?>
                <div class="olo-mm-search-expand">
                    <form action="<?php echo esc_url( home_url('/') ); ?>" method="get" role="search" style="display:flex;">
                        <input type="search" name="s" placeholder="<?php echo esc_attr( olobuild_t( 'Cerca...' ) ); ?>" autocomplete="off">
                    </form>
                </div>
                <?php endif; ?>
                <?php endif; ?>
                <?php $this->render_social_icons( $s, 'bar' ); ?>
            </div>

            <?php // Mobile search panel (shown under bar on mobile) ?>
            <?php if ( $mob_search ) : ?>
            <div class="olo-mm-mob-search-panel">
                <form action="<?php echo esc_url( home_url('/') ); ?>" method="get" role="search">
                    <input type="search" name="s" placeholder="<?php echo esc_attr( olobuild_t( 'Cerca...' ) ); ?>" autocomplete="off">
                    <button type="submit" aria-label="<?php echo esc_attr( olobuild_t( 'Cerca' ) ); ?>"><?php echo $search_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG markup from get_search_svg() (hardcoded strings) ?></button>
                </form>
            </div>
            <?php endif; ?>

            <?php
            // Esce solo il pannello dello stile scelto: prima il markup dell'Off-canvas usciva
            // sempre (nascosto dal CSS), e la pagina portava il menu due volte.
            $mob_style_val = $s['mobile_style'] ?? 'offcanvas';
            if ( 'offcanvas' === $mob_style_val ) : ?>
            <!-- Off-Canvas Mobile -->
            <div class="olo-mm-overlay<?php echo $preview_open ? ' olo-mm-vis' : ''; ?>"></div>
            <div class="olo-mm-offcanvas<?php echo $preview_open ? ' olo-mm-vis' : ''; ?>" id="<?php echo esc_attr( $uid ); ?>-mpanel"<?php echo $swipe ? ' data-swipe="' . esc_attr( $swipe ) . '"' : ''; ?> role="dialog" aria-modal="true" aria-label="<?php echo esc_attr( olobuild_t( 'Menu' ) ); ?>" tabindex="-1">
                <?php echo $this->deco_mobile_html( $s ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML built by deco_mobile_html(): icon from render_icon_html(), text esc_html() ?>
                <div class="olo-mm-oc-header">
                    <?php echo $this->logo_pannello_html( $s, 'olo-mm-oc-logo', $logo_link, $logo_img, $mob_logo, $logo_text, $logo_txt_sz ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML built by logo_pannello_html(): URLs esc_url()-escaped at assignment, texts esc_html/esc_attr ?>
                    <div class="olo-mm-oc-actions">
                        <?php $this->render_mobile_lang( $s, 'top', 'offcanvas' ); ?>
                        <?php if ( $mob_search ) : ?>
                        <button class="olo-mm-oc-search-btn olo-mm-icon-btn" type="button" aria-label="<?php echo esc_attr( olobuild_t( 'Cerca' ) ); ?>"><?php echo $search_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG markup from get_search_svg() (hardcoded strings) ?></button>
                        <?php endif; ?>
                        <button class="olo-mm-oc-close" type="button" aria-label="<?php echo esc_attr( olobuild_t( 'Chiudi' ) ); ?>">
                            <svg viewBox="0 0 24 24" width="24" height="24" stroke="currentColor" stroke-width="2" fill="none" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                        </button>
                    </div>
                </div>
                <?php if ( $mob_search ) : ?>
                <div class="olo-mm-oc-search" style="display:none">
                    <form role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
                        <input type="search" name="s" placeholder="<?php echo esc_attr( olobuild_t( 'Cerca...' ) ); ?>" autocomplete="off" />
                        <button type="submit" aria-label="<?php echo esc_attr( olobuild_t( 'Cerca' ) ); ?>"><?php echo $search_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG markup from get_search_svg() (hardcoded strings) ?></button>
                    </form>
                </div>
                <?php endif; ?>
                <?php $this->render_mobile_lang( $s, 'under-header', 'offcanvas' ); ?>
                <nav aria-label="<?php echo esc_attr( olobuild_t( 'Mobile menu' ) ); ?>">
                <ul class="olo-mm-mob-nav">
                    <?php foreach ( $tree as $idx => $item ) :
                        if ( $this->is_button_item( $item, $idx, $total, $s ) ) continue;
                        $subs    = $children[ $item->ID ] ?? [];
                        $has_sub = ! empty( $subs );
                    ?>
                        <?php
                        $mob_cur    = $this->e_pagina_corrente( $item->url ) || $this->ramo_corrente( $subs, $grandchildren );
                        $mob_aperto = $has_sub && $open_current && $mob_cur;
                        $mob_glink  = $parent_link && $item->url && '#' !== $item->url;
                        $mob_cls    = array_filter( [ $has_sub ? 'olo-mm-mob-parent' : '', $mob_cur ? 'olo-mm-dp-active' : '', $mob_aperto ? 'olo-mm-mob-open' : '' ] ); ?>
                        <li<?php echo $mob_cls ? ' class="' . esc_attr( implode( ' ', $mob_cls ) ) . '"' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attribute string built with esc_attr() ?>>
                            <?php if ( $has_sub ) : ?>
                                <?php if ( $mob_glink ) : ?>
                                <div class="olo-mm-mob-item">
                                    <a href="<?php echo esc_url( $item->url ); ?>"<?php echo $this->aria_corrente( $item->url ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed literal attribute ?>><?php echo $this->testo_voce_mobile( $item, $show_desc ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- testo_voce_mobile(): esc_html() ?></a>
                                    <button class="olo-mm-mob-toggle" type="button" aria-expanded="<?php echo $mob_aperto ? 'true' : 'false'; ?>" aria-label="<?php echo esc_attr( sprintf( olobuild_t( 'Apri %s' ), $item->title ) ); ?>"><span class="olo-mm-mob-chevron"><?php echo $toggle_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG markup from get_toggle_svg() (hardcoded strings + intval size) ?></span></button>
                                </div>
                                <?php else : ?>
                                <button class="olo-mm-mob-toggle" type="button" aria-expanded="<?php echo $mob_aperto ? 'true' : 'false'; ?>">
                                    <?php echo $this->testo_voce_mobile( $item, $show_desc ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- testo_voce_mobile(): esc_html() ?>
                                    <span class="olo-mm-mob-chevron"><?php echo $toggle_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG markup from get_toggle_svg() (hardcoded strings + intval size) ?></span>
                                </button>
                                <?php endif; ?>
                                <div class="olo-mm-mob-sub">
                                    <?php // If item itself has a URL, show as first link ?>
                                    <?php if ( ! $mob_glink && $item->url && $item->url !== '#' ) : ?>
                                        <a class="olo-mm-mob-parent-link" href="<?php echo esc_url( $item->url ); ?>"<?php echo $this->aria_corrente( $item->url ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed literal attribute ?>><?php echo esc_html( $item->title ); ?></a>
                                    <?php endif; ?>
                                    <?php foreach ( $subs as $sub ) :
                                        $gc = $grandchildren[ $sub->ID ] ?? [];
                                    ?>
                                        <?php if ( ! empty( $gc ) ) : ?>
                                            <div class="olo-mm-mob-heading"><?php echo esc_html( $sub->title ); ?></div>
                                            <?php foreach ( $gc as $gci ) : ?>
                                                <a href="<?php echo esc_url( $gci->url ); ?>"<?php echo $this->aria_corrente( $gci->url ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed literal attribute ?>><?php echo $this->testo_voce_mobile( $gci, $show_desc ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- testo_voce_mobile(): esc_html() ?></a>
                                            <?php endforeach; ?>
                                        <?php else : ?>
                                            <a href="<?php echo esc_url( $sub->url ); ?>"<?php echo $this->aria_corrente( $sub->url ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed literal attribute ?>><?php echo $this->testo_voce_mobile( $sub, $show_desc ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- testo_voce_mobile(): esc_html() ?></a>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </div>
                            <?php else : ?>
                                <a href="<?php echo esc_url( $item->url ); ?>"<?php echo $this->aria_corrente( $item->url ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed literal attribute ?>><?php echo $this->testo_voce_mobile( $item, $show_desc ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- testo_voce_mobile(): esc_html() ?></a>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                    <?php $this->render_extra_links( $s, 'mobile' ); ?>
                    <?php
                    // Topbar hamburger menu items — merge into mobile offcanvas
                    $tb_mob_menu_id = absint( $s['topbar_left_menu_id'] ?? 0 );
                    if ( $tb_mob_menu_id && ( $s['topbar_left_content'] ?? 'none' ) === 'hamburger' ) :
                        $tb_mob_items = wp_get_nav_menu_items( $tb_mob_menu_id );
                        if ( $tb_mob_items ) : ?>
                        <li class="olo-mm-mob-sep" style="border-top:1px solid rgba(255,255,255,.1);margin:12px 0"></li>
                        <?php foreach ( $tb_mob_items as $tmi ) : ?>
                        <li><a href="<?php echo esc_url( $tmi->url ); ?>"><?php echo esc_html( $tmi->title ); ?></a></li>
                        <?php endforeach; ?>
                    <?php endif; endif; ?>
                </ul>
                </nav>
                <?php $this->render_mobile_lang( $s, 'bottom', 'offcanvas' ); ?>
                <?php if ( $mob_piede ) { $this->render_piede_mobile( $s, $mob_piede, $mob_foot_text, $mob_foot_cta, $mob_foot_url ); } else { $this->render_social_icons( $s, 'footer' ); } ?>
            </div>
            <?php endif; ?>

            <?php // Dropdown panel (alternative to offcanvas) ?>
            <?php if ( $mob_style_val === 'dropdown' || $mob_style_val === 'fullscreen' ) : ?>
            <div class="olo-mm-<?php echo $mob_style_val === 'fullscreen' ? 'fullscreen' : 'dropdown-panel'; ?><?php echo ( $mob_style_val === 'fullscreen' && $mob_numbers ) ? ' olo-mm-numbered' : ''; ?>" id="<?php echo esc_attr( $uid ); ?>-mpanel" tabindex="-1"<?php echo 'fullscreen' === $mob_style_val ? ' role="dialog" aria-modal="true" aria-label="' . esc_attr( olobuild_t( 'Menu' ) ) . '"' : ''; ?>>
                <?php if ( $mob_style_val === 'fullscreen' ) : ?>
                <?php echo $this->deco_mobile_html( $s ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML built by deco_mobile_html(): icon from render_icon_html(), text esc_html() ?>
                <div class="olo-mm-fs-header">
                    <?php echo $this->logo_pannello_html( $s, 'olo-mm-fs-logo', $logo_link, $logo_img, $mob_logo, $logo_text, $logo_txt_sz ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML built by logo_pannello_html(): URLs esc_url()-escaped at assignment, texts esc_html/esc_attr ?>
                    <button class="olo-mm-fs-close" type="button" aria-label="<?php echo esc_attr( olobuild_t( 'Chiudi il menu' ) ); ?>">
                        <svg viewBox="0 0 24 24" width="28" height="28" stroke="currentColor" stroke-width="2" fill="none"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </button>
                </div>
                <?php // Selettore lingua: la barra lo nasconde sotto il breakpoint, qui resta raggiungibile.
                $this->render_mobile_lang( $s, 'top', 'fullscreen' ); if ( $mob_search ) : ?>
                <div class="olo-mm-fs-search">
                    <form class="olo-casella" action="<?php echo esc_url( home_url('/') ); ?>" method="get" role="search">
                        <input type="search" name="s" placeholder="<?php echo esc_attr( olobuild_t( 'Cerca...' ) ); ?>" autocomplete="off">
                        <button type="submit" aria-label="<?php echo esc_attr( olobuild_t( 'Cerca' ) ); ?>"><?php echo $search_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG markup from get_search_svg() (hardcoded strings) ?></button>
                    </form>
                </div>
                <?php endif; ?>
                <?php endif; if ( $mob_style_val === 'dropdown' ) { $this->render_mobile_lang( $s, 'top', 'dropdown' ); } ?>
                <nav aria-label="<?php echo esc_attr( olobuild_t( 'Mobile menu' ) ); ?>">
                    <ul class="<?php echo $mob_style_val === 'fullscreen' ? 'olo-mm-fs-nav' : 'olo-mm-dp-nav'; ?>">
                        <?php $dp_idx = 0; foreach ( $tree as $item ) :
                            if ( $this->is_button_item( $item, $dp_idx, $total, $s ) ) { $dp_idx++; continue; }
                            $dp_idx++;
                            $subs    = $children[ $item->ID ] ?? [];
                            $has_sub = ! empty( $subs );
                            $is_cur  = $this->e_pagina_corrente( $item->url ) || $this->ramo_corrente( $subs, $grandchildren );
                            $cls     = [];
                            if ( $is_cur ) $cls[] = 'olo-mm-dp-active';
                            if ( $has_sub ) $cls[] = 'olo-mm-dp-has-children';
                            $dp_aperto = $has_sub && $open_current && $is_cur;
                            if ( $dp_aperto ) $cls[] = 'olo-mm-dp-sub-open';
                            $li_cls = $cls ? ' class="' . esc_attr( implode(' ', $cls) ) . '"' : '';
                        ?>
                            <li<?php echo $li_cls; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attribute string built with esc_attr() above ?>>
                                <?php if ( $has_sub ) : ?>
                                <div class="olo-mm-dp-item">
                                    <a href="<?php echo esc_url( $item->url ); ?>"<?php echo $this->aria_corrente( $item->url ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed literal attribute ?>><?php echo $this->testo_voce_mobile( $item, $show_desc ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- testo_voce_mobile(): esc_html() ?></a>
                                    <button class="olo-mm-dp-chevron" type="button" aria-label="<?php echo esc_attr( olobuild_t( 'Espandi' ) ); ?>" aria-expanded="<?php echo $dp_aperto ? 'true' : 'false'; ?>"><?php echo $toggle_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG markup from get_toggle_svg() (hardcoded strings + intval size) ?></button>
                                </div>
                                <ul class="olo-mm-dp-sub">
                                    <?php if ( ! $parent_link && $item->url && '#' !== $item->url ) : ?>
                                    <li class="olo-mm-dp-parent-link"><a href="<?php echo esc_url( $item->url ); ?>"<?php echo $this->aria_corrente( $item->url ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed literal attribute ?>><?php echo esc_html( $item->title ); ?></a></li>
                                    <?php endif; ?>
                                    <?php foreach ( $subs as $sub ) :
                                        $gc = $grandchildren[ $sub->ID ] ?? [];
                                        $sub_cur = $this->e_pagina_corrente( $sub->url ) || $this->ramo_corrente( $grandchildren[ $sub->ID ] ?? [], [] );
                                        $sub_cls = [];
                                        if ( $sub_cur ) $sub_cls[] = 'olo-mm-dp-active';
                                        if ( ! empty($gc) ) $sub_cls[] = 'olo-mm-dp-has-children';
                                        $dp_sub_aperto = ! empty( $gc ) && $open_current && $sub_cur;
                                        if ( $dp_sub_aperto ) $sub_cls[] = 'olo-mm-dp-sub-open';
                                        $sc = $sub_cls ? ' class="' . esc_attr(implode(' ',$sub_cls)) . '"' : '';
                                    ?>
                                        <li<?php echo $sc; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attribute string built with esc_attr() above ?>>
                                            <?php if ( ! empty($gc) ) : ?>
                                            <div class="olo-mm-dp-item">
                                                <a href="<?php echo esc_url( $sub->url ); ?>"<?php echo $this->aria_corrente( $sub->url ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed literal attribute ?>><?php echo $this->testo_voce_mobile( $sub, $show_desc ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- testo_voce_mobile(): esc_html() ?></a>
                                                <button class="olo-mm-dp-chevron" type="button" aria-label="<?php echo esc_attr( olobuild_t( 'Espandi sottomenu' ) ); ?>" aria-expanded="<?php echo $dp_sub_aperto ? 'true' : 'false'; ?>"><?php echo $toggle_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG markup from get_toggle_svg() (hardcoded strings + intval size) ?></button>
                                            </div>
                                            <ul class="olo-mm-dp-sub">
                                                <?php if ( ! $parent_link && $sub->url && '#' !== $sub->url ) : ?>
                                                <li class="olo-mm-dp-parent-link"><a href="<?php echo esc_url( $sub->url ); ?>"<?php echo $this->aria_corrente( $sub->url ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed literal attribute ?>><?php echo esc_html( $sub->title ); ?></a></li>
                                                <?php endif; ?>
                                                <?php foreach ( $gc as $gci ) : ?>
                                                <li><a href="<?php echo esc_url( $gci->url ); ?>"<?php echo $this->aria_corrente( $gci->url ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed literal attribute ?>><?php echo $this->testo_voce_mobile( $gci, $show_desc ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- testo_voce_mobile(): esc_html() ?></a></li>
                                                <?php endforeach; ?>
                                            </ul>
                                            <?php else : ?>
                                            <a href="<?php echo esc_url( $sub->url ); ?>"<?php echo $this->aria_corrente( $sub->url ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed literal attribute ?>><?php echo $this->testo_voce_mobile( $sub, $show_desc ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- testo_voce_mobile(): esc_html() ?></a>
                                            <?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                                <?php else : ?>
                                <a href="<?php echo esc_url( $item->url ); ?>"<?php echo $this->aria_corrente( $item->url ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed literal attribute ?>><?php echo $this->testo_voce_mobile( $item, $show_desc ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- testo_voce_mobile(): esc_html() ?></a>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                        <?php $this->render_extra_links( $s, 'mobile' ); ?>
                        <?php
                        // Topbar hamburger menu items — merge into mobile panel
                        $tb_mob2_menu_id = absint( $s['topbar_left_menu_id'] ?? 0 );
                        if ( $tb_mob2_menu_id && ( $s['topbar_left_content'] ?? 'none' ) === 'hamburger' ) :
                            $tb_mob2_items = wp_get_nav_menu_items( $tb_mob2_menu_id );
                            if ( $tb_mob2_items ) : ?>
                            <li class="olo-mm-mob-sep" style="border-top:1px solid rgba(255,255,255,.1);margin:12px 0"></li>
                            <?php foreach ( $tb_mob2_items as $tmi2 ) : ?>
                            <li><a href="<?php echo esc_url( $tmi2->url ); ?>"><?php echo esc_html( $tmi2->title ); ?></a></li>
                            <?php endforeach; ?>
                        <?php endif; endif; ?>
                    </ul>
                    <?php if ( ! $mob_piede ) { $this->render_social_icons( $s, 'footer' ); } ?>
                </nav>
                <?php $this->render_mobile_lang( $s, 'bottom', $mob_style_val ); ?>
                <?php if ( $mob_piede ) { $this->render_piede_mobile( $s, $mob_piede, $mob_foot_text, $mob_foot_cta, $mob_foot_url ); } ?>
                <?php if ( ! $mob_piede && $mob_style_val === 'fullscreen' && ( $mob_foot_text !== '' || $mob_foot_cta !== '' ) ) : ?>
                <div class="olo-mm-fs-foot">
                    <?php if ( $mob_foot_text !== '' ) : ?><span><?php echo esc_html( $mob_foot_text ); ?></span><?php endif; ?>
                    <?php if ( $mob_foot_cta !== '' ) : ?><a href="<?php echo esc_url( $mob_foot_url ?: '#' ); ?>"><?php echo esc_html( $mob_foot_cta ); ?> &rarr;</a><?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <?php // === E1: Overlay ricerca / command palette === ?>
            <?php
            // L'overlay serve anche alla lente mobile quando "Ricerca mobile a
            // tutta pagina" è attiva, indipendentemente dallo stile desktop.
            $mob_search_overlay = ! empty( $s['mobile_search'] ) && ! empty( $s['mobile_search_overlay'] );
            ?>
            <?php if ( ( ! empty( $s['search_icon'] ) && in_array( ( $s['search_style'] ?? 'expand' ), [ 'overlay', 'command' ], true ) ) || $mob_search_overlay ) :
                $is_cmd = ( ( $s['search_style'] ?? 'expand' ) === 'command' ) && ! empty( $s['search_icon'] );
            ?>
            <div class="olo-mm-search-overlay<?php echo $is_cmd ? ' olo-mm-search-overlay--cmd' : ''; ?>" role="dialog" aria-modal="true" aria-label="<?php echo esc_attr( olobuild_t( 'Cerca' ) ); ?>" hidden>
                <div class="olo-mm-search-overlay-backdrop" data-olo-search-close></div>
                <div class="olo-mm-search-box olo-casella">
                    <form class="olo-mm-search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>" method="get" role="search">
                        <span class="olo-mm-search-box-icon"><?php echo $search_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG markup from get_search_svg() (hardcoded strings) ?></span>
                        <input type="search" name="s" class="olo-mm-search-input" placeholder="<?php echo esc_attr( $is_cmd ? olobuild_t( 'Cerca o digita…' ) : olobuild_t( 'Cerca nel sito…' ) ); ?>" autocomplete="off" />
                        <kbd class="olo-mm-search-kbd"><?php echo $is_cmd ? esc_html( '⌘K' ) : esc_html( 'ESC' ); ?></kbd>
                    </form>
                    <div class="olo-mm-search-results" aria-live="polite"></div>
                </div>
            </div>
            <?php endif; ?>
        </div>
        <?php
    }

    private function render_mega_panel( $subs, $grandchildren, $s, $show_desc ) {
        ?>
        <div class="olo-mm-panel">
            <div class="olo-mm-grid">
                <?php foreach ( $subs as $sub ) :
                    $gc = $grandchildren[ $sub->ID ] ?? [];
                    // E2 — colonna "promo/immagine": voce-colonna con classe CSS `mega-promo`.
                    $sub_classes = is_array( $sub->classes ) ? $sub->classes : [];
                    if ( in_array( 'mega-promo', $sub_classes, true ) ) {
                        $this->render_promo_column( $sub );
                        continue;
                    }
                ?>
                    <div class="olo-mm-col">
                        <div class="olo-mm-heading">
                            <?php if ( $sub->url && $sub->url !== '#' ) : ?>
                                <a href="<?php echo esc_url( $sub->url ); ?>"<?php echo $this->aria_corrente( $sub->url ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed literal attribute ?>><?php echo esc_html( $sub->title ); ?></a>
                            <?php else : ?>
                                <?php echo esc_html( $sub->title ); ?>
                            <?php endif; ?>
                        </div>
                        <?php if ( ! empty( $gc ) ) : ?>
                            <ul class="olo-mm-links">
                                <?php foreach ( $gc as $gci ) : ?>
                                    <li>
                                        <a href="<?php echo esc_url( $gci->url ); ?>" class="olo-mm-link"<?php echo $gci->target ? ' target="' . esc_attr( $gci->target ) . '"' : ''; ?>>
                                            <?php echo esc_html( $gci->title ); ?>
                                            <?php if ( $show_desc && ! empty( $gci->description ) ) : ?>
                                                <span class="olo-mm-desc"><?php echo esc_html( $gci->description ); ?></span>
                                            <?php endif; ?>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
    }

    /**
     * E2 — Colonna promo nel mega panel. La voce-colonna (livello 2) con classe CSS
     * `mega-promo` diventa una card visuale: immagine (featured image della pagina
     * collegata o URL nella descrizione, altrimenti placeholder a gradiente token),
     * titolo, descrizione e CTA. Nessuna chiave salvata nuova.
     */
    private function render_promo_column( $sub ) {
        $img  = '';
        if ( ! empty( $sub->object_id ) ) {
            $thumb = get_the_post_thumbnail_url( (int) $sub->object_id, 'medium_large' );
            if ( $thumb ) $img = $thumb;
        }
        $desc = trim( (string) ( $sub->description ?? '' ) );
        // Descrizione = URL immagine → usala come media (non come testo).
        if ( ! $img && $desc !== '' && preg_match( '#^https?://#i', $desc ) ) {
            $img  = $desc;
            $desc = '';
        }
        $media_cls   = 'olo-mm-promo-media' . ( $img ? '' : ' olo-mm-promo-media--placeholder' );
        $media_style = $img ? ' style="background-image:url(' . esc_url( $img ) . ')"' : '';
        ?>
        <div class="olo-mm-col olo-mm-col-promo">
            <a class="olo-mm-promo" href="<?php echo esc_url( $sub->url ?: '#' ); ?>"<?php echo $sub->target ? ' target="' . esc_attr( $sub->target ) . '"' : ''; ?>>
                <span class="<?php echo esc_attr( $media_cls ); ?>"<?php echo $media_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attribute string built above from fixed literals + esc_url() ?>></span>
                <span class="olo-mm-promo-body">
                    <span class="olo-mm-promo-title"><?php echo esc_html( $sub->title ); ?></span>
                    <?php if ( $desc !== '' ) : ?>
                        <span class="olo-mm-promo-desc"><?php echo esc_html( $desc ); ?></span>
                    <?php endif; ?>
                    <span class="olo-mm-promo-cta"><?php echo esc_html( olobuild_t( 'Scopri di più' ) ); ?> &rarr;</span>
                </span>
            </a>
        </div>
        <?php
    }

    private function render_simple_dropdown( $subs ) {
        ?>
        <div class="olo-mm-dropdown">
            <?php foreach ( $subs as $sub ) : ?>
                <a href="<?php echo esc_url( $sub->url ); ?>"<?php echo $sub->target ? ' target="' . esc_attr( $sub->target ) . '"' : ''; ?>>
                    <?php echo esc_html( $sub->title ); ?>
                </a>
            <?php endforeach; ?>
        </div>
        <?php
    }

    /* ─── JavaScript ─── */

    /* ─── Timecode + hairline di progresso (scroll, rAF per-istanza) ─── */

    private function render_scroll_fx_js( $s, $uid ) {
        $has_tc = ! empty( $s['show_timecode'] );
        $has_pg = ! empty( $s['scroll_progress'] );
        if ( ! $has_tc && ! $has_pg ) {
            return;
        }
        // Il type 'number' preserva '' → default 90.
        $dur_raw = $s['timecode_duration'] ?? 90;
        $dur     = ( $dur_raw === '' || $dur_raw === null ) ? 90 : max( 1, min( 3600, absint( $dur_raw ) ) );
        // NB: niente `&&` negli script inline (WP lo encoda) → if separati/annidati.
        ?>
        <script>(function(){
            var root = document.querySelector('.<?php echo esc_js( $uid ); ?>');
            if (!root) { return; }
            var tcs = root.querySelectorAll('.olo-mm-tc');
            var dur = <?php echo (int) $dur; ?>;
            var fps = 25;
            var tick = false;
            function pad2(n) { return (n < 10 ? '0' : '') + n; }
            function upd() {
                tick = false;
                var max = document.documentElement.scrollHeight - window.innerHeight;
                var p = 0;
                if (max > 0) { p = Math.max(0, Math.min(1, (window.scrollY || 0) / max)); }
                root.style.setProperty('--olo-mm-p', p.toFixed(4));
                if (tcs.length) {
                    var fr = Math.round(p * dur * fps);
                    var sec = Math.floor(fr / fps);
                    var f = fr % fps;
                    var txt = 'TC 00:' + pad2(Math.floor(sec / 60)) + ':' + pad2(sec % 60) + ':' + pad2(f);
                    tcs.forEach(function (el) { el.textContent = txt; });
                }
            }
            window.addEventListener('scroll', function () {
                if (!tick) { tick = true; requestAnimationFrame(upd); }
            }, { passive: true });
            window.addEventListener('resize', upd);
            upd();
        })();</script>
        <?php
    }

    private function render_js( $s, $uid ) {
        $mode       = esc_js( $s['header_mode'] ?? 'overlay' );
        $sticky     = ! empty( $s['sticky'] ) ? 'true' : 'false';
        $show_on_up = ! empty( $s['sticky_show_on_up'] ) ? 'true' : 'false';
        // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- inline JS below only echoes values escaped above or inline (esc_js/esc_url_raw), 'true'/'false' and enum literals from fixed ternaries, and intval() integers.
        ?>
        <script>
        (function(){
            var uid = "<?php echo esc_js( $uid ); ?>";
            var root = document.querySelector("." + uid);
            if (!root) return;
            <?php if ( empty( $s['_builder_mode'] ) ) : ?>
            /* Nel corpo della pagina il transform del template intrappolava pannello mobile, velo,
               ricerca a tutto schermo e pannelli «sotto la sezione». Sul sito il template si sgancia. */
            (<?php echo self::js_sgancia_template(); ?>)(root);
            <?php endif; ?>

            /* ── Nome del logo nella barra del telefono ──
               Accanto al simbolo e ai pulsanti un nome lungo finiva coi puntini: si restringe finché
               ci sta, carattere e spaziatura insieme (la spaziatura è in px e da sola non scala). Se
               dovesse scendere sotto i 15 px il simbolo lascia il posto al nome (conta di più), e il
               nome non va sotto gli 11 px. I valori in linea del nome si ripristinano a ogni misura. */
            var mmNome = root.querySelector(".olo-mm-mobile-logo .olo-mm-logo-text");
            if (mmNome) {
                var mmSimbolo = root.querySelector(".olo-mm-mobile-logo .olo-mm-mark");
                var mmOrig = {
                    fs: mmNome.style.getPropertyValue("font-size"), fsP: mmNome.style.getPropertyPriority("font-size"),
                    ls: mmNome.style.getPropertyValue("letter-spacing"), lsP: mmNome.style.getPropertyPriority("letter-spacing")
                };
                /* quanto stringere per starci (larghezza disponibile / larghezza del nome), 0 = ci sta. In frazioni di
                   pixel: con gli interi di scrollWidth un nome più largo di 0,2 px passava per buono e usciva coi puntini */
                var mmTesto = document.createRange();
                mmTesto.selectNodeContents(mmNome);
                var misuraNome = function () {
                    var posto = mmNome.getBoundingClientRect().width;
                    var largo = Math.max(mmTesto.getBoundingClientRect().width, mmNome.scrollWidth - 1);
                    if (!Math.max(0, largo - posto - 0.05)) { return 0; }
                    return posto / largo;
                };
                /* con «riduci movimento» il foglio dell'accessibilità dà a tutti una transizione di 0,01 ms: la misura
                   leggeva ancora il carattere di prima e il nome scendeva a 11 px, tagliato */
                mmNome.style.setProperty("transition", "none", "important");
                var adattaNome = function () {
                    mmNome.style.setProperty("font-size", mmOrig.fs, mmOrig.fsP);
                    mmNome.style.setProperty("letter-spacing", mmOrig.ls, mmOrig.lsP);
                    if (mmSimbolo) { mmSimbolo.style.removeProperty("display"); }
                    if (!mmNome.offsetWidth) { return; }
                    var cs = getComputedStyle(mmNome);
                    var fs0 = parseFloat(cs.fontSize);
                    var ls0 = parseFloat(cs.letterSpacing) || 0;
                    var k = misuraNome();
                    if (!k) { return; }
                    if (mmSimbolo) {
                        if (fs0 * k === Math.min(fs0 * k, 15)) {
                            mmSimbolo.style.setProperty("display", "none");
                            k = misuraNome();
                            if (!k) { return; }
                        }
                    }
                    var minimo = 11 / fs0, f = 1;
                    for (var i = 0; i < 4; i++) {
                        f = Math.max(minimo, f * k * 0.995);
                        mmNome.style.setProperty("font-size", (fs0 * f).toFixed(2) + "px", "important");
                        mmNome.style.setProperty("letter-spacing", (ls0 * f).toFixed(2) + "px", "important");
                        k = misuraNome();
                        if (!k) { return; }
                        if (f === minimo) { return; }
                    }
                };
                adattaNome();
                window.addEventListener("resize", adattaNome);
                if (document.fonts) { document.fonts.ready.then(adattaNome); }
            }

            /* ── Pannelli-template montati al primo passaggio (22 nov 2026) ──
               Il server li manda dentro un <template class="olo-mm-pigro">, fuori dal DOM della pagina: sulla home di
               olotheme.com erano 822 elementi su 2.400 e un terzo del lavoro al caricamento, anche se nessuno apriva
               il menu. Si montano al primo mouseover, focus, tocco o pressione sulla voce (prima che il pannello si
               apra e venga misurato); gli script dentro si ricreano, come per le tile pigre. */
            function montaPannello(li) {
                var box = li.querySelector(":scope > .olo-mm-panel-tpl");
                if (!box) { return; }
                var tpl = box.querySelector(":scope > template.olo-mm-pigro");
                if (!tpl) { return; }
                var frag = document.importNode(tpl.content, true);
                var vecchi = Array.prototype.slice.call(frag.querySelectorAll("script"));
                vecchi.forEach(function (s) { s.parentNode.removeChild(s); });
                box.appendChild(frag);
                tpl.remove();
                vecchi.forEach(function (old) {
                    var ns = document.createElement("script");
                    Array.prototype.forEach.call(old.attributes, function (a) { ns.setAttribute(a.name, a.value); });
                    if (!old.src) { ns.textContent = old.textContent; }
                    box.appendChild(ns);
                });
                if (window.oloIdrata) { try { window.oloIdrata(box); } catch (_) {} }
                if (window.UIkit) { if (typeof window.UIkit.update === "function") { try { window.UIkit.update(box); } catch (_) {} } }
                try { document.dispatchEvent(new CustomEvent("olo:lazy-hydrated", { detail: { target: box } })); } catch (_) {}
            }
            function montaDa(e) {
                var li = e.target ? (e.target.closest ? e.target.closest("li") : null) : null;
                while (li) {
                    if (!root.contains(li)) { break; }
                    montaPannello(li);
                    li = li.parentElement ? li.parentElement.closest("li") : null;
                }
            }
            ["mouseover", "focusin", "touchstart", "pointerdown"].forEach(function (t) {
                root.addEventListener(t, montaDa, { capture: true, passive: true });
            });

            /* ── Hover Intent Desktop ── */
            var timers = {};
            var isFull = <?php echo $s['panel_width'] === 'full' ? 'true' : 'false'; ?>;
            /* Barra «Wide»/«Classica»: il contenitore è fatto col padding della barra, quindi «Larghezza della barra»
               vuol dire la larghezza del contenuto (dal logo ai pulsanti), non quella della finestra. */
            var barContenuto = <?php echo in_array( ( $s['bar_width'] ?? 'full' ), [ 'wide', 'classic' ], true ) ? 'true' : 'false'; ?>;
            function rettBarra(bar) {
                var r = bar.getBoundingClientRect();
                var x = r.left, w = r.width;
                if (barContenuto) {
                    var cs = getComputedStyle(bar);
                    var pl = parseFloat(cs.paddingLeft) || 0, pr = parseFloat(cs.paddingRight) || 0;
                    x += pl; w -= pl + pr;
                }
                return { left: x, width: w };
            }
            var navItems = root.querySelectorAll(".olo-mm-nav > li, .olo-mm-nav-left > li, .olo-mm-nav-right > li");

            var panelSize = "<?php echo esc_js( $s['panel_size'] ?? 'auto' ); ?>";
            var panelOrigin = "<?php echo esc_js( $s['panel_origin'] ?? 'nav' ); ?>";

            function posPanel(li) {
                var vw = document.documentElement.clientWidth;
                var liRect = li.getBoundingClientRect();
                var isOriginSection = (panelOrigin === "section");

                /* Trova il panel (qualsiasi tipo) */
                var panel = li.querySelector(".olo-mm-panel-tpl") || li.querySelector(".olo-mm-panel") || li.querySelector(".olo-mm-dropdown");
                if (!panel) return;

                var isTpl = panel.classList.contains("olo-mm-panel-tpl");
                var isMega = panel.classList.contains("olo-mm-panel");
                var isDrop = panel.classList.contains("olo-mm-dropdown");

                /* ── Origin section: tutti i panel diventano fixed sotto l'header ── */
                if (isOriginSection) {
                    if (headerEl) { calcSectionBottom(); }
                    panel.style.position = "fixed";
                    panel.style.top = sectionBottom + "px";

                    var isFullMega = false;
                    if (isFull) { if (isMega) { isFullMega = true; } }
                    if (isTpl || isFullMega) {
                        /* Template o full-width: tutta la larghezza viewport */
                        panel.style.left = "0";
                        panel.style.width = vw + "px";
                    } else if (panelSize === "viewport") {
                        panel.style.left = "0";
                        panel.style.width = vw + "px";
                    } else if (panelSize === "container") {
                        var sect = root.closest("section, .olo-section, .wp-block-group");
                        if (sect) {
                            var sRect = sect.getBoundingClientRect();
                            panel.style.left = sRect.left + "px";
                            panel.style.width = sRect.width + "px";
                        }
                    } else if (panelSize === "section") {
                        var bar = root.querySelector(".olo-mm-bar");
                        if (bar) {
                            var barRect = rettBarra(bar);
                            panel.style.left = barRect.left + "px";
                            panel.style.width = barRect.width + "px";
                        }
                    } else if (panelSize === "centered") {
                        if (isMega) {
                            /* Centrato sotto la voce — mostra temporaneamente per misurare */
                            panel.style.removeProperty("width");
                            panel.style.visibility = "hidden";
                            panel.style.display = "block";
                            var pw = panel.offsetWidth || 600;
                            panel.style.removeProperty("visibility");
                            panel.style.removeProperty("display");
                            var idealLeft = liRect.left + liRect.width / 2 - pw / 2;
                            if (idealLeft < 8) idealLeft = 8;
                            if (idealLeft + pw > vw - 8) idealLeft = vw - 8 - pw;
                            panel.style.left = idealLeft + "px";
                            panel.style.transform = "none";
                        } else {
                            /* dropdown centrato sotto il li */
                            panel.style.removeProperty("width");
                            panel.style.visibility = "hidden";
                            panel.style.display = "block";
                            panel.style.left = liRect.left + "px";
                            void panel.offsetWidth;
                            var pRect0 = panel.getBoundingClientRect();
                            panel.style.removeProperty("visibility");
                            panel.style.removeProperty("display");
                            if (pRect0.right > vw - 8) { panel.style.left = (vw - 8 - pRect0.width) + "px"; }
                            if (pRect0.left < 8) { panel.style.left = "8px"; }
                        }
                    } else {
                        /* auto / dropdown: allineato sotto il li */
                        panel.style.removeProperty("width");
                        panel.style.visibility = "hidden";
                        panel.style.display = "block";
                        panel.style.left = liRect.left + "px";
                        /* Clamp al viewport */
                        void panel.offsetWidth;
                        var pRect = panel.getBoundingClientRect();
                        panel.style.removeProperty("visibility");
                        panel.style.removeProperty("display");
                        if (pRect.right > vw - 8) {
                            panel.style.left = (vw - 8 - pRect.width) + "px";
                        }
                        if (pRect.left < 8) {
                            panel.style.left = "8px";
                        }
                    }
                    return;
                }

                /* ── Origin nav (default): panel relativi al li padre ── */

                /* Template panel o full-width mega */
                var isFullMega2 = false;
                if (isFull) { if (isMega) { isFullMega2 = true; } }
                if (isTpl || isFullMega2) {
                    panel.style.left = (-liRect.left) + "px";
                    panel.style.width = vw + "px";
                    return;
                }

                if (panelSize === "viewport") {
                    panel.style.left = (-liRect.left) + "px";
                    panel.style.width = vw + "px";
                    return;
                }
                if (panelSize === "container") {
                    var sect2 = root.closest("section, .olo-section, .wp-block-group");
                    if (sect2) {
                        var sRect2 = sect2.getBoundingClientRect();
                        panel.style.left = (sRect2.left - liRect.left) + "px";
                        panel.style.width = sRect2.width + "px";
                    }
                    return;
                }
                if (panelSize === "section") {
                    var bar2 = root.querySelector(".olo-mm-bar");
                    if (bar2) {
                        var barRect2 = rettBarra(bar2);
                        panel.style.left = (barRect2.left - liRect.left) + "px";
                        panel.style.width = barRect2.width + "px";
                    }
                    return;
                }
                if (panelSize === "centered") {
                    if (isMega) {
                        panel.style.removeProperty("left");
                        panel.style.marginLeft = "0";
                        var pRect3 = panel.getBoundingClientRect();
                        if (pRect3.left < 8) {
                            panel.style.marginLeft = (8 - pRect3.left) + "px";
                        } else if (pRect3.right > vw - 8) {
                            panel.style.marginLeft = (vw - 8 - pRect3.right) + "px";
                        }
                        return;
                    }
                }
                /* auto: mega panels si centrano sotto il li, dropdown allineati a sinistra */
                if (isMega) {
                    panel.style.left = "0";
                    void panel.offsetWidth;
                    var pw4 = panel.offsetWidth;
                    var liCenter = liRect.left + liRect.width / 2;
                    var idealL = liCenter - pw4 / 2 - liRect.left;
                    panel.style.left = idealL + "px";
                    var pRect4 = panel.getBoundingClientRect();
                    if (pRect4.right > vw - 8) {
                        panel.style.left = (idealL - (pRect4.right - vw + 8)) + "px";
                    }
                    pRect4 = panel.getBoundingClientRect();
                    if (pRect4.left < 8) {
                        panel.style.left = (parseFloat(panel.style.left) + (8 - pRect4.left)) + "px";
                    }
                } else {
                    /* dropdown semplice: allineato al li */
                    panel.style.left = "0";
                    var pRect5 = panel.getBoundingClientRect();
                    if (pRect5.right > vw - 8) {
                        panel.style.left = (-(pRect5.right - vw + 8)) + "px";
                    }
                    if (pRect5.left < 8) {
                        panel.style.left = (-pRect5.left + 8) + "px";
                    }
                }
            }

            /* Panel origin: section — posiziona TUTTI i panel sotto la sezione header */
            var sectionBottom = 0;
            var headerEl = null;
            if (panelOrigin === "section") {
                headerEl = root.closest("header, section, .olo-section");
                if (headerEl) {
                    function calcSectionBottom() {
                        sectionBottom = headerEl.getBoundingClientRect().bottom;
                    }
                    calcSectionBottom();
                    window.addEventListener("scroll", calcSectionBottom, { passive: true });
                    window.addEventListener("resize", calcSectionBottom);
                }
            }

            /* aria-expanded vive sul link toggle (a[aria-haspopup]), non sul <li> */
            function mmSetExp(li, val) {
                var t = li.querySelector("a[aria-haspopup]");
                if (t) t.setAttribute("aria-expanded", val);
            }

            navItems.forEach(function(li) {
                var panel = li.querySelector(".olo-mm-panel, .olo-mm-dropdown");
                if (!panel) return;
                li.addEventListener("mouseenter", function() {
                    clearTimeout(timers[li.id] || timers._last);
                    // Close others first
                    navItems.forEach(function(o) {
                        if (o !== li) {
                            o.classList.remove("olo-mm-open");
                            mmSetExp(o, "false");
                        }
                    });
                    // Position full-width panels before showing
                    posPanel(li);
                    li.classList.add("olo-mm-open");
                    mmSetExp(li, "true");
                });
                li.addEventListener("mouseleave", function() {
                    timers._last = setTimeout(function() {
                        li.classList.remove("olo-mm-open");
                        mmSetExp(li, "false");
                    }, 200);
                });
            });

            /* I pannelli a template prendono subito la loro larghezza, non solo al primo passaggio del mouse: chiusi
               restavano larghi 0, il contenuto si impilava parola per parola e il pannello nascosto, alto migliaia di
               pixel, allungava le pagine corte con un grande bianco sotto il piè di pagina. */
            function misuraPannelliTpl() {
                navItems.forEach(function(li) {
                    if (li.classList.contains("olo-mm-open")) return;
                    if (li.querySelector(":scope > .olo-mm-panel-tpl")) posPanel(li);
                });
            }
            misuraPannelliTpl();
            window.addEventListener("load", misuraPannelliTpl);
            var tMisuraTpl = null;
            window.addEventListener("resize", function() {
                clearTimeout(tMisuraTpl);
                tMisuraTpl = setTimeout(misuraPannelliTpl, 150);
            });

            /* ── Keyboard: Escape ── */
            document.addEventListener("keydown", function(e) {
                if (e.key === "Escape") {
                    navItems.forEach(function(li) {
                        li.classList.remove("olo-mm-open");
                        mmSetExp(li, "false");
                    });
                    closeMobile();
                }
            });

            /* ── Mobile Menu ── */
            var hamburger  = root.querySelector(".olo-mm-hamburger");
            var overlay    = root.querySelector(".olo-mm-overlay");
            var offcanvas  = root.querySelector(".olo-mm-offcanvas");
            var mobileStyle = "<?php echo esc_js( $s['mobile_style'] ?? 'offcanvas' ); ?>";
            var mpanel = root.querySelector(".olo-mm-offcanvas, .olo-mm-fullscreen, .olo-mm-dropdown-panel");
            var hamOpen = hamburger ? (hamburger.getAttribute("data-label-open") || "") : "";
            var hamClose = hamburger ? (hamburger.getAttribute("data-label-close") || "") : "";
            /* Blocco dello scorrimento senza salti: il body resta fermo dov'era (overflow:hidden
               da solo su iOS non ferma la pagina, e alla chiusura saltava). La Tendina pende
               dalla barra, che può essere sticky: lì basta fermare html e body. */
            var lockY = 0, locked = false;
            function lockScroll() {
                if (locked) return;
                locked = true;
                lockY = window.pageYOffset || 0;
                var b = document.body.style;
                if (mobileStyle === "dropdown") {
                    document.documentElement.style.overflow = "hidden";
                    b.overflow = "hidden";
                    return;
                }
                b.position = "fixed"; b.top = (-lockY) + "px"; b.left = "0"; b.right = "0"; b.width = "100%"; b.overflow = "hidden";
            }
            function unlockScroll() {
                if (!locked) return;
                locked = false;
                var b = document.body.style;
                document.documentElement.style.overflow = "";
                b.overflow = "";
                if (b.position === "fixed") {
                    b.position = ""; b.top = ""; b.left = ""; b.right = ""; b.width = "";
                }
                /* Anche nella Tendina: il fuoco sulle voci può far scorrere la pagina. */
                if ((window.pageYOffset || 0) !== lockY) window.scrollTo(0, lockY);
            }
            /* Il pannello come dialog: il fuoco entra, Tab resta dentro, alla chiusura torna
               all'hamburger. Si mette sul pannello, non sulla prima voce: sul telefono la
               prima voce può essere la ricerca, e la tastiera si aprirebbe da sola. */
            function focusabili() {
                if (!mpanel) return [];
                return Array.prototype.filter.call(mpanel.querySelectorAll("a[href], button:not([disabled]), input:not([disabled]), select, textarea, [tabindex='0']"), function(el) {
                    if (!el.getClientRects().length) return false;
                    return getComputedStyle(el).visibility !== "hidden";
                });
            }
            document.addEventListener("keydown", function(e) {
                if (e.key !== "Tab") return;
                if (mobileStyle === "dropdown") return;
                if (!isMobileOpen()) return;
                var f = focusabili();
                if (!f.length) return;
                /* La tendina delle lingue è portata nel body: le sue voci contano come dentro. */
                if (document.activeElement.closest ? document.activeElement.closest(".olsb-menu.olsb-open") : null) return;
                var dentro = mpanel.contains(document.activeElement);
                if (e.shiftKey) {
                    if (!dentro || document.activeElement === f[0] || document.activeElement === mpanel) { e.preventDefault(); f[f.length - 1].focus(); }
                } else if (!dentro || document.activeElement === f[f.length - 1]) {
                    e.preventDefault(); f[0].focus();
                }
            });

            function openMobile() {
                root.classList.remove("olo-mm-search-active");
                if (mobileStyle === "offcanvas") {
                    if (overlay) overlay.classList.add("olo-mm-vis");
                    if (offcanvas) offcanvas.classList.add("olo-mm-vis");
                } else {
                    root.classList.add("olo-mm-mob-active");
                }
                hamburger.classList.add("olo-mm-ham-open");
                hamburger.setAttribute("aria-expanded", "true");
                if (hamClose) hamburger.setAttribute("aria-label", hamClose);
                lockScroll();
                if (mpanel) setTimeout(function() { try { mpanel.focus({ preventScroll: true }); } catch (err) { mpanel.focus(); } fissaPulsanti(); }, 50);
            }
            /* Pulsanti fissi in fondo: ognuno si ferma sopra quelli che lo seguono. */
            function fissaPulsanti() {
                if (!mpanel) return;
                if (!root.classList.contains("olo-mm-btn-fissi")) return;
                Array.prototype.forEach.call(mpanel.querySelectorAll("ul"), function(ul) {
                    var lis = Array.prototype.filter.call(ul.children, function(li) { return li.classList.contains("olo-mm-mob-btn-li"); });
                    var b = 0;
                    for (var i = lis.length - 1; i >= 0; i--) {
                        lis[i].style.bottom = b + "px";
                        lis[i].classList.toggle("olo-mm-btn-primo", i === 0);
                        b += lis[i].offsetHeight;
                    }
                });
            }
            /* Uscita del pannello: finché scorre via resta olo-mm-uscita sulla radice, che tiene
               sospesa l'Ombra del riquadro (CSS sopra). La durata è quella della transizione del
               pannello chiuso (0,35 s l'off-canvas, fino a 0,6 s le animazioni a tutto schermo). */
            var uscitaTimer = null;
            function durataUscita() {
                if (!mpanel) { return 0; }
                var cs = getComputedStyle(mpanel);
                var dd = String(cs.transitionDuration || "0s").split(",");
                var rr = String(cs.transitionDelay || "0s").split(",");
                var max = 0;
                for (var i = 0; i < dd.length; i++) {
                    var t = (parseFloat(dd[i]) || 0) + (parseFloat(rr[i % rr.length]) || 0);
                    if (t > max) { max = t; }
                }
                return Math.ceil(max * 1000) + 50;
            }
            function segnaUscita() {
                if (uscitaTimer) { clearTimeout(uscitaTimer); }
                root.classList.add("olo-mm-uscita");
                uscitaTimer = setTimeout(function() {
                    uscitaTimer = null;
                    root.classList.remove("olo-mm-uscita");
                }, durataUscita());
            }
            function closeMobile() {
                /* Esc chiama closeMobile anche a menu chiuso: l'uscita si segna solo se era aperto. */
                var eraAperto = isMobileOpen();
                var osp = root.querySelector(".olo-mm-oc-search");
                if (osp) osp.classList.remove("olo-mm-oc-search-vis");
                if (mobileStyle === "offcanvas") {
                    if (overlay) overlay.classList.remove("olo-mm-vis");
                    if (offcanvas) offcanvas.classList.remove("olo-mm-vis");
                } else {
                    root.classList.remove("olo-mm-mob-active");
                }
                hamburger.classList.remove("olo-mm-ham-open");
                hamburger.setAttribute("aria-expanded", "false");
                if (hamOpen) hamburger.setAttribute("aria-label", hamOpen);
                if (eraAperto) {
                    if (mobileStyle !== "dropdown") { segnaUscita(); }
                }
                if (typeof drillChiudi === "function") setTimeout(drillChiudi, 400);
                var tornaAlBurger = mpanel ? mpanel.contains(document.activeElement) : false;
                unlockScroll();
                if (tornaAlBurger) { try { hamburger.focus({ preventScroll: true }); } catch (err) { hamburger.focus(); } }
            }
            function isMobileOpen() {
                if (mobileStyle === "offcanvas") {
                    return offcanvas ? offcanvas.classList.contains("olo-mm-vis") : false;
                }
                return root.classList.contains("olo-mm-mob-active");
            }
            if (hamburger) {
                hamburger.addEventListener("click", function() {
                    isMobileOpen() ? closeMobile() : openMobile();
                });
            }
            if (overlay) overlay.addEventListener("click", closeMobile);
            var ocClose = root.querySelector(".olo-mm-oc-close");
            if (ocClose) ocClose.addEventListener("click", closeMobile);
            var fsClose = root.querySelector(".olo-mm-fs-close");
            if (fsClose) fsClose.addEventListener("click", closeMobile);

            /* ── Accordion Mobile (offcanvas) ── */
            root.querySelectorAll(".olo-mm-mob-toggle").forEach(function(btn) {
                btn.addEventListener("click", function() {
                    var open = btn.closest("li").classList.toggle("olo-mm-mob-open");
                    btn.setAttribute("aria-expanded", open ? "true" : "false");
                });
            });

            /* ── Accordion Mobile (dropdown/fullscreen) ── */
            root.querySelectorAll(".olo-mm-dp-chevron").forEach(function(btn) {
                btn.addEventListener("click", function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    var li = btn.closest("li");
                    if (li) {
                        var open = li.classList.toggle("olo-mm-dp-sub-open");
                        btn.setAttribute("aria-expanded", open ? "true" : "false");
                    }
                });
            });

            /* Voce genitore: apre il sottomenu invece di navigare, salvo «porta alla pagina»
               (o sottomenu sempre aperti): lì è un link e la freccia apre. */
            var parentLink = root.classList.contains("olo-mm-parent-link");
            if (!parentLink) root.querySelectorAll(".olo-mm-dp-item > a").forEach(function(link) {
                var li = link.closest("li");
                if (li) {
                    link.addEventListener("click", function(e) {
                        e.preventDefault();
                        var open = li.classList.toggle("olo-mm-dp-sub-open");
                        var chev = li.querySelector(".olo-mm-dp-chevron");
                        if (chev) chev.setAttribute("aria-expanded", open ? "true" : "false");
                    });
                }
            });

            /* Ogni link del pannello lo chiude (prima solo Dropdown e Fullscreen). Un'ancora
               della stessa pagina: chiude, poi scorre fino alla sezione. Le voci genitore che
               aprono il sottomenu restano fuori. */
            if (mpanel) {
                mpanel.addEventListener("click", function(e) {
                    var a = e.target.closest ? e.target.closest("a[href]") : null;
                    if (!a) return;
                    if (a.closest(".olo-mm-dp-item")) { if (!parentLink) return; }
                    var u = null;
                    try { u = new URL(a.href, location.href); } catch (err) { return; }
                    var stessa = u.origin === location.origin ? (u.pathname === location.pathname ? u.search === location.search : false) : false;
                    if (stessa ? u.hash.length > 1 : false) {
                        var dest = null;
                        try { dest = document.getElementById(decodeURIComponent(u.hash.slice(1))); } catch (err) { dest = null; }
                        if (dest) {
                            e.preventDefault();
                            closeMobile();
                            if (history.pushState) history.pushState(null, "", u.hash);
                            /* Con tile pigre nella pagina scorre oloVaiA (le idrata prima e tiene conto della
                               testata fissa): scrollIntoView si fermava sezioni prima del bersaglio. */
                            setTimeout(function() {
                                if (typeof window.oloVaiA === "function") { window.oloVaiA(dest, true); }
                                else { dest.scrollIntoView({ behavior: "smooth", block: "start" }); }
                            }, 30);
                            return;
                        }
                    }
                    closeMobile();
                });
            }

            /* ── Sottomenu a pannelli (drill-down) ──
               Il livello aperto prende il posto dell'elenco: «Indietro» e il titolo in cima,
               la pagina della voce come prima riga («Vai a …»). Le voci si clonano: gli stili
               dell'elenco valgono anche qui, e i link chiudono il pannello come gli altri. */
            var drillStack = [];
            function drillTop() { return mpanel ? mpanel.querySelector(".olo-mm-mob-nav, .olo-mm-dp-nav, .olo-mm-fs-nav") : null; }
            function drillApri(li) {
                var subEl = null;
                for (var c = 0; c < li.children.length; c++) {
                    if (li.children[c].classList.contains("olo-mm-mob-sub") || li.children[c].classList.contains("olo-mm-dp-sub")) subEl = li.children[c];
                }
                var top = drillTop();
                if (!subEl || !top) return;
                var tEl = li.querySelector(".olo-mm-mob-item > a, .olo-mm-mob-toggle, .olo-mm-dp-item > a");
                /* Il titolo senza la riga della descrizione (Mostra descrizioni). */
                var tCopia = tEl ? tEl.cloneNode(true) : null;
                if (tCopia) Array.prototype.forEach.call(tCopia.querySelectorAll(".olo-mm-mob-desc"), function(d) { d.parentNode.removeChild(d); });
                var titolo = tCopia ? tCopia.textContent.trim() : "";
                var layer = document.createElement("div");
                layer.className = "olo-mm-drill";
                layer.setAttribute("role", "group");
                layer.setAttribute("aria-label", titolo);
                var back = document.createElement("button");
                back.type = "button";
                back.className = "olo-mm-drill-back";
                back.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg><span></span>';
                back.lastChild.textContent = root.getAttribute("data-label-back") || "";
                back.addEventListener("click", drillIndietro);
                var tit = document.createElement("div");
                tit.className = "olo-mm-drill-title";
                tit.textContent = titolo;
                var list = document.createElement("ul");
                list.className = top.className.replace("olo-mm-drill-list", "").trim() + " olo-mm-drill-list";
                Array.prototype.forEach.call(subEl.children, function(n) {
                    var it;
                    if (n.tagName === "LI") {
                        it = n.cloneNode(true);
                    } else if (n.tagName === "A") {
                        it = document.createElement("li");
                        it.appendChild(n.cloneNode(true));
                    } else {
                        it = document.createElement("li");
                        it.className = "olo-mm-drill-heading";
                        it.textContent = n.textContent;
                    }
                    it.classList.remove("olo-mm-dp-sub-open");
                    list.appendChild(it);
                });
                /* I pulsanti (link extra) restano sotto le voci anche dentro un livello. */
                Array.prototype.forEach.call(top.children, function(n) {
                    if (n.classList.contains("olo-mm-mob-btn-li")) list.appendChild(n.cloneNode(true));
                });
                var primo = list.querySelector(".olo-mm-dp-parent-link a, a.olo-mm-mob-parent-link");
                if (primo) primo.textContent = (root.getAttribute("data-label-vai") || "%s").replace("%s", titolo);
                layer.appendChild(back);
                layer.appendChild(tit);
                layer.appendChild(list);
                var corrente = drillStack.length ? drillStack[drillStack.length - 1] : top;
                corrente.style.display = "none";
                corrente.parentNode.insertBefore(layer, corrente.nextSibling);
                drillStack.push(layer);
                fissaPulsanti();
                try { back.focus({ preventScroll: true }); } catch (err) { back.focus(); }
            }
            function drillIndietro() {
                var layer = drillStack.pop();
                if (!layer) return;
                var prima = drillStack.length ? drillStack[drillStack.length - 1] : drillTop();
                layer.parentNode.removeChild(layer);
                if (!prima) return;
                prima.style.display = "";
                prima.classList.add("olo-mm-drill-ritorno");
                setTimeout(function() { prima.classList.remove("olo-mm-drill-ritorno"); }, 320);
                var torna = prima.querySelector("a[href], button");
                if (torna) { try { torna.focus({ preventScroll: true }); } catch (err) { torna.focus(); } }
            }
            function drillChiudi() {
                while (drillStack.length) { var l = drillStack.pop(); if (l.parentNode) l.parentNode.removeChild(l); }
                var top = drillTop();
                if (top) top.style.display = "";
            }
            if (root.classList.contains("olo-mm-sub-drill")) {
                if (mpanel) mpanel.addEventListener("click", function(e) {
                    var t = e.target.closest ? e.target.closest(".olo-mm-mob-toggle, .olo-mm-dp-chevron, .olo-mm-dp-item > a") : null;
                    if (!t) return;
                    if (t.tagName === "A") { if (parentLink) return; }
                    var li = t.closest("li");
                    if (!li) return;
                    e.preventDefault();
                    e.stopPropagation();
                    drillApri(li);
                }, true);
            }

            /* ── Swipe per chiudere: il pannello segue il dito verso il suo lato (o in giù,
               dal basso); oltre 80 px si chiude, sotto torna al suo posto. ── */
            if (offcanvas) {
                var swDir = offcanvas.getAttribute("data-swipe") || "";
                var swX = 0, swY = 0, swD = 0, swAsse = "";
                if (swDir) {
                    offcanvas.addEventListener("touchstart", function(e) {
                        if (e.touches.length !== 1) return;
                        swX = e.touches[0].clientX; swY = e.touches[0].clientY; swD = 0; swAsse = "";
                    }, { passive: true });
                    offcanvas.addEventListener("touchmove", function(e) {
                        var dx = e.touches[0].clientX - swX, dy = e.touches[0].clientY - swY, d = 0;
                        if (!swAsse) { if (Math.abs(dx) > 8 || Math.abs(dy) > 8) swAsse = Math.abs(dx) > Math.abs(dy) ? "x" : "y"; }
                        if (swDir === "left") { if (swAsse === "x") d = Math.min(0, dx); }
                        else if (swDir === "right") { if (swAsse === "x") d = Math.max(0, dx); }
                        else if (swAsse === "y") { if (offcanvas.scrollTop <= 0) d = Math.max(0, dy); }
                        if (!d) return;
                        swD = d;
                        offcanvas.style.transition = "none";
                        offcanvas.style.transform = swDir === "down" ? "translateY(" + d + "px)" : "translateX(" + d + "px)";
                    }, { passive: true });
                    offcanvas.addEventListener("touchend", function() {
                        if (!swD) return;
                        offcanvas.style.transition = "";
                        offcanvas.style.transform = "";
                        if (Math.abs(swD) > 80) closeMobile();
                        swD = 0;
                    });
                }
            }

            /* ── Desktop search toggle ── */
            var searchBtn = root.querySelector(".olo-mm-search-icon");
            var searchExp = root.querySelector(".olo-mm-search-expand");
            if (searchBtn) {
                searchBtn.addEventListener("click", function() {
                    if (searchExp) {
                        searchExp.classList.toggle("olo-mm-search-open");
                        var inp = searchExp.querySelector("input");
                        if (inp) { if (searchExp.classList.contains("olo-mm-search-open")) { setTimeout(function(){ inp.focus(); }, 300); } }
                    }
                });
            }

            /* ── E1: Search overlay / command palette (search_style overlay|command) ── */
            var soOverlay = root.querySelector(".olo-mm-search-overlay");
            if (soOverlay) {
                var soInput = soOverlay.querySelector(".olo-mm-search-input");
                var soResults = soOverlay.querySelector(".olo-mm-search-results");
                var soIsCmd = soOverlay.classList.contains("olo-mm-search-overlay--cmd");
                var soTimer = null;
                var soRestBase = "<?php echo esc_url_raw( rest_url( 'wp/v2/search' ) ); ?>";
                var soAmp = String.fromCharCode(38); /* evita il letterale & negli script inline */
                var soOpen = function() {
                    soOverlay.removeAttribute("hidden");
                    document.body.style.overflow = "hidden";
                    setTimeout(function(){ if (soInput) soInput.focus(); }, 30);
                };
                var soClose = function() {
                    soOverlay.setAttribute("hidden", "");
                    document.body.style.overflow = "";
                };
                /* La lente DESKTOP apre l'overlay solo se lo stile desktop è
                   overlay/command: con "expand" l'overlay può esistere solo per
                   la ricerca mobile a tutta pagina e il click desktop deve
                   continuare a espandere inline. */
                var soDesktop = searchBtn ? searchBtn.getAttribute("data-olo-search-style") !== "expand" : false;
                if (searchBtn && soDesktop) {
                    searchBtn.addEventListener("click", function(e){ e.preventDefault(); soOpen(); });
                }
                soOverlay.querySelectorAll("[data-olo-search-close]").forEach(function(el){
                    el.addEventListener("click", soClose);
                });
                document.addEventListener("keydown", function(e){
                    var openKey = false;
                    if (e.key === "/" && soDesktop) openKey = true;
                    if (soIsCmd) {
                        if (e.metaKey || e.ctrlKey) {
                            if (e.key === "k" || e.key === "K") openKey = true;
                        }
                    }
                    if (openKey) {
                        var tag = "";
                        if (e.target) { if (e.target.tagName) tag = e.target.tagName.toLowerCase(); }
                        if (tag !== "input") {
                            if (tag !== "textarea") { e.preventDefault(); soOpen(); }
                        }
                    }
                    if (e.key === "Escape") {
                        if (soOverlay.getAttribute("hidden") === null) soClose();
                    }
                });
                if (soInput) {
                    soInput.addEventListener("input", function(){
                        var q = soInput.value.trim();
                        if (soTimer) clearTimeout(soTimer);
                        if (q.length > 1) {
                            soTimer = setTimeout(function(){
                                var soSep = (soRestBase.indexOf("?") === -1) ? "?" : soAmp;
                                var soUrl = soRestBase + soSep + "search=" + encodeURIComponent(q) + soAmp + "per_page=6";
                                fetch(soUrl, { headers: { "Accept": "application/json" } })
                                    .then(function(r){ return r.json(); })
                                    .then(function(items){
                                        if (!soResults) return;
                                        soResults.innerHTML = "";
                                        if (!items) return;
                                        if (!items.length) {
                                            var empty = document.createElement("div");
                                            empty.className = "olo-mm-search-empty";
                                            empty.textContent = "<?php echo esc_js( olobuild_t( 'Nessun risultato' ) ); ?>";
                                            soResults.appendChild(empty);
                                            return;
                                        }
                                        items.forEach(function(it){
                                            var a = document.createElement("a");
                                            a.className = "olo-mm-search-result";
                                            a.href = it.url;
                                            a.textContent = it.title || "";
                                            soResults.appendChild(a);
                                        });
                                    })
                                    .catch(function(){});
                            }, 220);
                        } else {
                            if (soResults) soResults.innerHTML = "";
                        }
                    });
                }
            }

            /* ── Mobile search toggle (bar) ── */
            var mobSearchBtn = root.querySelector(".olo-mm-mobile-search");
            var mobSearchOverlay = <?php echo ( ! empty( $s['mobile_search'] ) && ! empty( $s['mobile_search_overlay'] ) ) ? 'true' : 'false'; ?>;
            if (mobSearchBtn) {
                mobSearchBtn.addEventListener("click", function() {
                    /* "Ricerca mobile a tutta pagina": riusa l'overlay E1.
                       soOpen è una var hoisted di questo scope, definita solo
                       quando l'overlay è presente nel markup. */
                    if (mobSearchOverlay && typeof soOpen === "function") {
                        closeMobile();
                        soOpen();
                        return;
                    }
                    var wasOpen = root.classList.contains("olo-mm-search-active");
                    if (wasOpen) {
                        root.classList.remove("olo-mm-search-active");
                    } else {
                        closeMobile();
                        root.classList.add("olo-mm-search-active");
                        var inp = root.querySelector(".olo-mm-mob-search-panel input");
                        if (inp) setTimeout(function(){ inp.focus(); }, 300);
                    }
                });
            }

            /* ── Offcanvas search toggle ── */
            var ocSearchBtn = root.querySelector(".olo-mm-oc-search-btn");
            var ocSearchPanel = root.querySelector(".olo-mm-oc-search");
            if (ocSearchBtn) {
                ocSearchBtn.addEventListener("click", function() {
                    if (ocSearchPanel) {
                        var vis = ocSearchPanel.classList.contains("olo-mm-oc-search-vis");
                        if (vis) {
                            ocSearchPanel.classList.remove("olo-mm-oc-search-vis");
                        } else {
                            ocSearchPanel.classList.add("olo-mm-oc-search-vis");
                            var inp = ocSearchPanel.querySelector("input");
                            if (inp) setTimeout(function(){ inp.focus(); }, 100);
                        }
                    }
                });
            }

            /* ── Header Mode + Sticky ── */
            var headerMode = "<?php echo $mode; ?>";
            var stickyEnabled = <?php echo $sticky; ?>;
            var showOnUp = <?php echo $show_on_up; ?>;
            var mmBreakpoint = <?php echo intval( $s['mobile_breakpoint'] ) ?: 1024; ?>;
            /* Solo l'header del sito che CONTIENE il menu. Con querySelector un menu messo nel corpo
               della pagina cambiava la modalità dell'header del sito (in sovrapposizione: fisso, e nei
               temi a blocchi spariva il primo blocco della pagina) e lo rendeva sticky. */
            var header = root.closest("header.olo-site-header");
            if (header) {
                header.classList.remove("olo-header-overlay", "olo-header-classic");
                header.classList.add("olo-header-" + headerMode);
                function isDesktop() { return window.innerWidth > mmBreakpoint; }
                /* Quanto si accorcia l'header entrando nello stato «pagina scorsa»
                   (olo-header-sticky): la barra superiore che si nasconde, più quanto
                   la barra può ridursi con sticky_shrink (fino alla sua altezza minima)
                   o, senza riduzione, quanto è più basso il logo sticky. Si misura a
                   stato spento: basta un limite superiore, mai un conto in difetto. */
                var mmCalo = 0;
                function misuraCalo() {
                    mmCalo = 0;
                    <?php if ( ! empty( $s['topbar_enabled'] ) ) : ?>
                    <?php if ( ! empty( $s['topbar_hide_sticky'] ) ) : ?>
                    var tb = root.querySelector(".olo-mm-topbar");
                    if (tb) { mmCalo += tb.offsetHeight; }
                    <?php endif; ?>
                    <?php endif; ?>
                    <?php if ( ! empty( $s['sticky_shrink'] ) ) : ?>
                    /* Il logo sta nella barra: questo conto comprende anche il logo sticky. */
                    var bar = root.querySelector(".olo-mm-bar");
                    if (bar) { mmCalo += Math.max(0, bar.offsetHeight - <?php echo max( 40, ( intval( $s['nav_height'] ?? 0 ) ?: 60 ) - 16 ); ?>); }
                    <?php elseif ( ! empty( $s['logo_sticky'] ) ) : ?>
                    /* Il logo sticky segue la regola CSS del normale: a pari larghezza la
                       sua altezza viene dalle proporzioni (con logo_min_height le altezze
                       sono uguali e il conto resta per eccesso). Finché non è caricato si
                       conta tutto il logo normale. */
                    var lgD = root.querySelector(".olo-mm-logo img.olo-mm-logo-default");
                    var lgS = root.querySelector(".olo-mm-logo img.olo-mm-logo-sticky");
                    if (lgD) {
                        var hS = 0;
                        if (lgS) { if (lgS.naturalWidth) { hS = lgD.offsetWidth * lgS.naturalHeight / lgS.naturalWidth; } }
                        mmCalo += Math.max(0, Math.ceil(lgD.offsetHeight - hS));
                    }
                    <?php endif; ?>
                }
                /* Lo stato si accende oltre 10 px più quel calo e si spegne a 10 px o meno
                   (gestore scroll). Accorciandosi l'header il browser riporta indietro lo
                   scroll dello stesso tanto: con una soglia sola, scorrendo a piccoli passi,
                   lo stato si accendeva e spegneva senza fine. In cima resta spento: acceso
                   al caricamento nascondeva la barra superiore. Nel canvas del builder lo
                   script si riesegue a ogni modifica e le istanze precedenti restano in
                   ascolto con il root staccato (misurerebbero 0): accende solo quella viva. */
                function accendiSeScorsa() {
                    if (!root.isConnected) { return; }
                    if (!header.classList.contains("olo-header-sticky")) {
                        misuraCalo();
                        if ((window.pageYOffset || document.documentElement.scrollTop) > 10 + mmCalo) {
                            header.classList.add("olo-header-sticky");
                        }
                    }
                }
                /* In sovrapposizione l'header è già fisso (frontend.css): «sticky» lo rimetteva nel flusso
                   della pagina, e sopra l'hero restava una banda vuota. */
                var mmNelFlusso = (headerMode === "classic");
                if (stickyEnabled) {
                    if (isDesktop()) {
                        if (mmNelFlusso) { header.style.position = "sticky"; header.style.top = "0"; }
                        header.style.zIndex = "1000";
                        accendiSeScorsa();
                    }
                }
                if (stickyEnabled || showOnUp) {
                    var lastY = 0, hidden = false, ticking = false;
                    var isClassic = (headerMode === "classic");
                    var onUpFixed = false;
                    var headerH = header.offsetHeight;
                    if (showOnUp) {
                        header.style.transition = "transform 0.3s ease, top 0.3s ease";
                    }
                    window.addEventListener("resize", function() {
                        if (!isDesktop()) {
                            header.style.position = "";
                            header.style.top = "";
                            header.style.zIndex = "";
                            header.style.transform = "";
                            header.classList.remove("olo-header-sticky");
                            hidden = false;
                            onUpFixed = false;
                        } else {
                            if (stickyEnabled) {
                                if (mmNelFlusso) { header.style.position = "sticky"; header.style.top = "0"; }
                                header.style.zIndex = "1000";
                                accendiSeScorsa();
                            }
                        }
                    });
                    window.addEventListener("scroll", function() {
                        if (ticking) return;
                        if (!isDesktop()) {
                            /* Sul telefono l'header in sovrapposizione resta fisso: scorrendo prende lo sfondo
                               dello stato sticky, se no il testo chiaro dell'hero finisce sulle sezioni chiare. */
                            if (!mmNelFlusso) { if (stickyEnabled) { header.classList.toggle("olo-header-sticky", (window.pageYOffset || document.documentElement.scrollTop) > 10); } }
                            return;
                        }
                        ticking = true;
                        requestAnimationFrame(function() {
                            ticking = false;
                            var y = window.pageYOffset || document.documentElement.scrollTop;
                            if (stickyEnabled) {
                                if (y > 10) {
                                    accendiSeScorsa();
                                } else {
                                    header.classList.remove("olo-header-sticky");
                                    if (hidden) { header.style.top = ""; header.style.transform = ""; hidden = false; }
                                }
                            }
                            if (showOnUp) {
                                var delta = y - lastY;
                                if (stickyEnabled) {
                                    if (delta > 5) {
                                        if (y > 300) {
                                            if (!hidden) {
                                                if (isClassic) {
                                                    header.style.top = (-headerH - 10) + "px";
                                                } else {
                                                    header.style.transform = "translateY(-100%)";
                                                }
                                                hidden = true;
                                            }
                                        }
                                    } else if (delta < -5) {
                                        if (hidden) {
                                            if (isClassic) {
                                                header.style.top = "0";
                                            } else {
                                                header.style.transform = "";
                                            }
                                            hidden = false;
                                        }
                                    }
                                } else {
                                    if (y < headerH) {
                                        if (onUpFixed) {
                                            header.style.position = "";
                                            header.style.top = "";
                                            header.style.zIndex = "";
                                            header.style.transform = "";
                                            header.classList.remove("olo-header-sticky");
                                            onUpFixed = false;
                                            hidden = false;
                                        }
                                    } else if (delta > 5) {
                                        if (y > 300) {
                                            if (onUpFixed) {
                                                if (!hidden) {
                                                    header.style.transform = "translateY(-100%)";
                                                    hidden = true;
                                                    setTimeout(function() {
                                                        header.style.transition = "none";
                                                        header.style.position = "";
                                                        header.style.top = "";
                                                        header.style.zIndex = "";
                                                        header.style.transform = "";
                                                        header.classList.remove("olo-header-sticky");
                                                        onUpFixed = false;
                                                        hidden = false;
                                                        setTimeout(function() {
                                                            header.style.transition = "transform 0.3s ease, top 0.3s ease";
                                                        }, 50);
                                                    }, 300);
                                                }
                                            }
                                        }
                                    } else if (delta < -5) {
                                        if (y > headerH) {
                                            if (!onUpFixed) {
                                                header.style.transition = "none";
                                                header.style.position = "fixed";
                                                header.style.top = "0";
                                                header.style.left = "0";
                                                header.style.right = "0";
                                                header.style.zIndex = "1000";
                                                header.style.transform = "translateY(-100%)";
                                                header.classList.add("olo-header-sticky");
                                                onUpFixed = true;
                                                hidden = true;
                                                void header.offsetWidth;
                                                header.style.transition = "transform 0.3s ease";
                                                header.style.transform = "translateY(0)";
                                                hidden = false;
                                            }
                                        }
                                    }
                                }
                            }
                            lastY = y;
                        });
                    }, { passive: true });
                }
            }
            /* ── Magnetic hover effect ── */
            <?php if ( ( $s['hover_effect'] ?? 'none' ) === 'magnetic' ) : ?>
            root.querySelectorAll(".olo-mm-nav > li > a, .olo-mm-nav-left > li > a, .olo-mm-nav-right > li > a").forEach(function(link) {
                link.addEventListener("mousemove", function(e) {
                    var rect = link.getBoundingClientRect();
                    var mx = ((e.clientX - rect.left) / rect.width - 0.5) * 6;
                    var my = ((e.clientY - rect.top) / rect.height - 0.5) * 4;
                    link.style.setProperty("--mm-mx", mx + "px");
                    link.style.setProperty("--mm-my", my + "px");
                });
                link.addEventListener("mouseleave", function() {
                    link.style.setProperty("--mm-mx", "0");
                    link.style.setProperty("--mm-my", "0");
                });
            });
            <?php endif; ?>

            /* ── Circular fullscreen animation: calc burger position ── */
            <?php if ( ( $s['fullscreen_animation'] ?? 'fade' ) === 'circular' ) : ?>
            if (hamburger) {
                var fsPanel = root.querySelector(".olo-mm-fullscreen") || root.querySelector(".olo-mm-offcanvas");
                if (fsPanel) {
                    function updateBurgerPos() {
                        var hRect = hamburger.getBoundingClientRect();
                        var bx = ((hRect.left + hRect.width / 2) / window.innerWidth * 100).toFixed(1);
                        var by = ((hRect.top + hRect.height / 2) / window.innerHeight * 100).toFixed(1);
                        fsPanel.style.setProperty("--burger-x", bx + "%");
                        fsPanel.style.setProperty("--burger-y", by + "%");
                    }
                    hamburger.addEventListener("click", updateBurgerPos);
                    window.addEventListener("resize", updateBurgerPos);
                    updateBurgerPos();
                }
            }
            <?php endif; ?>
        })();
        </script>
        <?php
        // phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
    }

    /* ─── Helpers ─── */

    /**
     * Il pannello di una voce: quello scelto nel builder (panel_templates, per id della voce) o, se manca, la classe
     * CSS `olo-pannello-<id del template>` sulla voce del menu WP. La mettono i temi (import e demo: la voce di
     * theme.json con «pannello») e si può scrivere a mano in Aspetto › Menu, come `mega-promo` e `badge-*`.
     */
    private function get_panel_template_id( $item, $s ) {
        $map = $s['panel_templates'] ?? [];
        if ( is_array( $map ) && ! empty( $map[ (string) $item->ID ] ) ) {
            return absint( $map[ (string) $item->ID ] );
        }
        foreach ( is_array( $item->classes ?? null ) ? $item->classes : [] as $c ) {
            if ( preg_match( '/^olo-pannello-(\d+)$/', (string) $c, $m ) ) {
                return absint( $m[1] );
            }
        }
        return 0;
    }

    /**
     * Il pannello-template di una voce. Sul sito il suo HTML va dentro un <template class="olo-mm-pigro">: il browser lo
     * legge ma non lo disegna, e lo script del Mega Menu lo monta al primo passaggio sulla voce (montaPannello). Prima
     * i pannelli stavano interi nel DOM di ogni pagina anche se nessuno apriva il menu (22 nov 2026). Nelle risposte
     * REST (anteprima del builder) restano interi, come prima.
     */
    private function render_template_panel( $tpl_id ) {
        $html = do_shortcode( '[olo_template id="' . absint( $tpl_id ) . '"]' );
        $pigro = ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) && ! wp_doing_ajax();
        ?>
        <div class="olo-mm-panel olo-mm-panel-tpl">
            <?php if ( $pigro ) : ?><template class="olo-mm-pigro"><?php endif; ?>
            <?php echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- template HTML rendered by the [olo_template] shortcode; tile renderers escape their own output ?>
            <?php if ( $pigro ) : ?></template><?php endif; ?>
        </div>
        <?php
    }

    private function is_mega_item( $item, $subs, $grandchildren, $s ) {
        if ( empty( $subs ) ) return false;
        $mode = $s['mega_mode'] ?? 'auto';
        // Check if any sub has grandchildren (true mega)
        $has_gc = false;
        foreach ( $subs as $sub ) {
            if ( ! empty( $grandchildren[ $sub->ID ] ) ) {
                $has_gc = true;
                break;
            }
        }
        if ( ! $has_gc ) return false; // Only mega if L3 items exist

        if ( $mode === 'auto' ) return true;
        if ( $mode === 'css-class' ) {
            $classes = is_array( $item->classes ) ? $item->classes : [];
            return in_array( 'mega-menu', $classes, true );
        }
        return false;
    }

    private function render_nav_item_content( $item, $subs, $grandchildren, $s, $show_desc, $is_button, $is_mega, $has_panel_tpl, $has_subs ) {
        if ( $is_button ) : ?>
            <a href="<?php echo esc_url( $item->url ); ?>" class="olo-mm-btn"<?php echo $item->target ? ' target="' . esc_attr( $item->target ) . '"' : ''; ?><?php echo $this->aria_corrente( $item->url ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed literal attribute ?>>
                <?php echo esc_html( $item->title ); ?>
            </a>
        <?php else : ?>
            <a href="<?php echo esc_url( $item->url ); ?>" data-text="<?php echo esc_attr( $item->title ); ?>"<?php echo $item->target ? ' target="' . esc_attr( $item->target ) . '"' : ''; ?><?php echo $has_subs ? ' aria-haspopup="true" aria-expanded="false"' : ''; ?><?php echo $this->aria_corrente( $item->url ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed literal attribute ?>>
                <?php echo esc_html( $item->title ); ?>
                <?php $item_badge = $this->get_item_badge( $item ); if ( $item_badge !== '' ) : ?><span class="olo-mm-badge"><?php echo esc_html( $item_badge ); ?></span><?php endif; ?>
                <?php if ( $has_subs ) : ?>
                    <svg class="olo-mm-chevron" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd"/></svg>
                <?php endif; ?>
            </a>
            <?php
                $panel_tpl_id = $this->get_panel_template_id( $item, $s );
                if ( $panel_tpl_id ) :
                    $this->render_template_panel( $panel_tpl_id );
                elseif ( $is_mega && ! empty( $subs ) ) :
                    $this->render_mega_panel( $subs, $grandchildren, $s, $show_desc );
                elseif ( $has_subs ) :
                    $this->render_simple_dropdown( $subs );
                endif;
            ?>
        <?php endif;
    }

    /**
     * E3 — Badge per-voce. Una classe CSS sulla voce del menu WP nella forma
     * `badge-<label>` (es. `badge-new`, `badge-hot`, `badge-sale`) genera un badge.
     * Il label è derivato dal suffisso (trattini → spazi, maiuscolo): badge-new → NEW.
     * Nessuna chiave salvata nuova.
     */
    private function get_item_badge( $item ) {
        $classes = is_array( $item->classes ) ? $item->classes : [];
        foreach ( $classes as $c ) {
            if ( strpos( (string) $c, 'badge-' ) === 0 ) {
                $label = substr( (string) $c, 6 );
                if ( $label !== '' ) {
                    return strtoupper( str_replace( '-', ' ', $label ) );
                }
            }
        }
        return '';
    }

    private function is_button_item( $item, $idx, $total, $s ) {
        $mode = $s['button_mode'] ?? 'none';
        if ( $mode === 'none' ) return false;
        if ( $mode === 'last' )   return $idx === $total - 1;
        if ( $mode === 'last-2' ) return $idx >= $total - 2;
        if ( $mode === 'css-class' ) {
            $classes = is_array( $item->classes ) ? $item->classes : [];
            return in_array( 'olo-btn', $classes, true );
        }
        return false;
    }
}

// Aggiorna il conteggio "(n)" delle voci-carrello del megamenu quando WooCommerce
// aggiunge al carrello via ajax (cart fragments) — nessun reload necessario.
if ( ! function_exists( 'olobuild_megamenu_cart_fragment' ) ) {
    function olobuild_megamenu_cart_fragment( $fragments ) {
        $count = ( function_exists( 'WC' ) && WC()->cart ) ? WC()->cart->get_cart_contents_count() : 0;
        $fragments['.olo-mm-cart-count'] = '<span class="olo-mm-cart-count">(' . (int) $count . ')</span>';
        return $fragments;
    }
    add_filter( 'woocommerce_add_to_cart_fragments', 'olobuild_megamenu_cart_fragment' );
}
