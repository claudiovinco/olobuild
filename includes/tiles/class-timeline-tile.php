<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Tile Timeline "SUPER" — redesign (handoff "OLObuild - Tile Timeline SUPER").
 *
 * 10 dimensioni combinabili: Layout (alt·one·horizontal·navigator) · Ingresso
 * (sides·bloom·unroll·slot) · Tema (paper·night·neon·blue) · Card
 * (bubble·glass·polaroid·ticket) · Filo (solid2·dash·dot·comet) · Nodo
 * (icon·dot·num·year) · Colore (cat·mono) · Media (on·off) · Densità
 * (comfy·compact) · Riempimento del filo (solid·scroll). Lo stato (fatto · in corso ·
 * in arrivo) lo dichiara ogni tappa nel campo `status`: non si calcola dallo scorrimento.
 *
 * CSS condiviso col canvas Vue: assets/css/timeline-super.css (namespace .olo-tlsuper),
 * stampato una sola volta per pagina. Runtime JS scoped per istanza (no &&/|| —
 * vincolo wptexturize). Migrazione delle vecchie chiavi (layout/marker_type/…).
 */
class Olobuild_Timeline_Tile extends Olobuild_Tile_Base {

    protected $type     = 'timeline';
    protected $name     = 'Timeline';
    protected $icon     = 'dashicons-backup';
    protected $category = 'interactive';

    // Tappe neutre, uguali al config (timeline.js). Nessuno stato: lo dichiara la tappa.
    protected $defaults = [
        'items' => [
            [ 'title' => 'La fondazione', 'tag' => 'Inizio', 'description' => 'Il progetto prende forma: un\'idea, poche persone e tanta voglia di fare.', 'date' => '2015', 'image' => '', 'video' => '', 'icon' => 'star', 'category' => 'primary', 'icon_color' => '', 'status' => '' ],
            [ 'title' => 'La prima sede', 'tag' => 'Crescita', 'description' => 'Uno spazio tutto nostro per accogliere clienti e collaboratori.', 'date' => '2018', 'image' => '', 'video' => '', 'icon' => 'location', 'category' => 'accent', 'icon_color' => '', 'status' => '' ],
            [ 'title' => 'Un nuovo servizio', 'tag' => 'Novità', 'description' => 'L\'offerta si amplia per rispondere a nuove esigenze.', 'date' => '2021', 'image' => '', 'video' => '', 'icon' => 'bolt', 'category' => 'success', 'icon_color' => '', 'status' => '' ],
            [ 'title' => 'Oggi', 'tag' => 'Presente', 'description' => 'Un gruppo affiatato e lo sguardo rivolto ai prossimi traguardi.', 'date' => '2024', 'image' => '', 'video' => '', 'icon' => 'flag', 'category' => 'secondary', 'icon_color' => '', 'status' => '' ],
        ],
        'tl_layout'  => 'alt',
        'tl_reveal'  => 'sides',
        'tl_theme'   => 'paper',
        'tl_card'    => 'bubble',
        'tl_thread'  => 'solid2',
        'tl_node'    => 'icon',
        'tl_color'   => 'cat',
        'tl_media'   => 'on',
        'tl_density' => 'comfy',
        // 'solid' come il config: le tile nuove non si colorano allo scorrimento. 'scroll'
        // resta disponibile ma non scrive più stati: lo stato è un campo della tappa.
        'tl_line'    => 'solid',
        'tl_transparent' => false,
        // Personalizzazione (override; '' o 0 = default variante)
        'tl_rail_color' => '', 'tl_rail_w' => 0, 'tl_fill_from' => '', 'tl_fill_to' => '',
        'tl_node_size' => 0, 'tl_node_border' => 0,
        'tl_card_bg' => '', 'tl_card_radius' => 0, 'tl_card_maxw' => 0, 'tl_card_pad' => 0,
        'tl_media_ratio' => 'auto', 'tl_media_h' => 0, 'tl_media_fit' => 'cover', 'tl_media_radius' => 0, 'tl_media_bar' => true,
        'tl_title_size' => 0, 'tl_title_weight' => '', 'tl_title_color' => '', 'tl_title_family' => '',
        'tl_text_size' => 0, 'tl_text_color' => '', 'tl_text_lh' => 0, 'tl_text_align' => 'left', 'tl_text_family' => '',
        'tl_yr_size' => 0, 'tl_yr_color' => '', 'tl_yr_family' => '',
        'tl_show_tag' => true, 'tl_tag_color' => '',
        'h_card_width' => '268',
        'border'                => [],
        'border_hover'          => [],
        'border_hover_duration' => 300,
    ];

    public function get_controls() { return []; }

    /** Stampa il foglio di stile condiviso una sola volta per richiesta. */
    private function print_shared_css() {
        static $done = false;
        if ( $done ) { return; }
        $done = true;
        $path = OLOBUILD_PATH . 'assets/css/timeline-super.css';
        if ( file_exists( $path ) ) {
            echo '<style id="olo-tlsuper-css">' . file_get_contents( $path ) . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped,WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- static stylesheet bundled with the plugin, read from a fixed OLOBUILD_PATH location
        }
    }

    /** Migra le vecchie chiavi (raw, prima del merge coi default). */
    private function migrate( $raw ) {
        if ( ! is_array( $raw ) ) { return $raw; }
        if ( ! isset( $raw['tl_layout'] ) && isset( $raw['layout'] ) ) {
            $map = [ 'vertical-center' => 'alt', 'vertical-left' => 'one', 'vertical-right' => 'one', 'horizontal' => 'horizontal' ];
            $raw['tl_layout'] = $map[ $raw['layout'] ] ?? 'alt';
        }
        if ( ! isset( $raw['tl_node'] ) && isset( $raw['marker_type'] ) ) {
            $map = [ 'dot' => 'dot', 'icon' => 'icon', 'number' => 'num' ];
            $raw['tl_node'] = $map[ $raw['marker_type'] ] ?? 'icon';
        }
        if ( ! isset( $raw['tl_thread'] ) && isset( $raw['line_style'] ) ) {
            $map = [ 'solid' => 'solid2', 'dashed' => 'dash', 'dotted' => 'dot' ];
            $raw['tl_thread'] = $map[ $raw['line_style'] ] ?? 'solid2';
        }
        if ( ! isset( $raw['tl_line'] ) && isset( $raw['line_progress'] ) ) {
            $raw['tl_line'] = ! empty( $raw['line_progress'] ) ? 'scroll' : 'solid';
        }
        return $raw;
    }

    private function parse_items( $raw ) {
        if ( ! is_array( $raw ) ) { return []; }
        $items = [];
        foreach ( $raw as $item ) {
            if ( ! is_array( $item ) ) { continue; }
            $items[] = [
                'title'       => $item['title'] ?? '',
                'tag'         => $item['tag'] ?? '',
                'description' => $item['description'] ?? '',
                'date'        => $item['date'] ?? '',
                'image'       => $item['image'] ?? '',
                'video'       => $item['video'] ?? '',
                'icon'        => $item['icon'] ?? 'star',
                'category'    => $item['category'] ?? 'primary',
                'icon_color'  => $item['icon_color'] ?? '',
                // Stato dichiarato dalla tappa ('' = nessuno). Le tappe salvate prima non
                // hanno la chiave: niente stato (prima lo si inventava dallo scorrimento).
                'status'      => in_array( $item['status'] ?? '', [ 'done', 'current', 'next' ], true ) ? $item['status'] : '',
            ];
        }
        return $items;
    }

    /** Etichetta tradotta dello stato di una tappa ('' = nessuno stato). */
    private function status_label( $status ) {
        switch ( $status ) {
            case 'done':
                return olobuild_t( 'Fatto' );
            case 'current':
                return olobuild_t( 'In corso' );
            case 'next':
                return olobuild_t( 'In arrivo' );
        }
        return '';
    }

    /** Pill dello stato dichiarato dalla tappa ('' se la tappa non ne dichiara). */
    private function status_html( $item ) {
        $label = $this->status_label( $item['status'] );
        if ( $label === '' ) {
            return '';
        }
        return '<span class="tl-st tl-st--' . esc_attr( $item['status'] ) . '">' . esc_html( $label ) . '</span>';
    }

    /**
     * Sorgente riproducibile di un video: [ 'iframe'|'file', url ]. YouTube (senza
     * cookie) e Vimeo diventano un player incorporato; il resto è un file video.
     */
    private function video_source( $url ) {
        if ( ! is_string( $url ) ) {
            return null;
        }
        $url = trim( $url );
        if ( $url === '' ) {
            return null;
        }
        if ( preg_match( '/(?:youtube\.com\/(?:watch\?v=|embed\/|shorts\/)|youtu\.be\/)([a-zA-Z0-9_-]{11})/', $url, $m ) ) {
            return [ 'iframe', 'https://www.youtube-nocookie.com/embed/' . $m[1] ];
        }
        if ( preg_match( '/vimeo\.com\/(\d+)/', $url, $m ) ) {
            return [ 'iframe', 'https://player.vimeo.com/video/' . $m[1] . '?dnt=1' ];
        }
        return [ 'file', $url ];
    }

    private function cat_class( $cat ) {
        $allow = [ 'primary', 'secondary', 'accent', 'success', 'warning', 'info' ];
        return in_array( $cat, $allow, true ) ? $cat : 'primary';
    }

    /** Override fini → custom property --tl-* sul root (vuoto/0 = usa default variante). */
    private function custom_style( $s ) {
        $v = [];
        $color = function ( $k, $css ) use ( $s, &$v ) {
            $raw = $s[ $k ] ?? '';
            if ( $raw === '' ) { return; }
            $c = $this->safe_color_css( $raw );
            if ( $c !== '' ) { $v[] = $css . ':' . $c; }
        };
        $px = function ( $k, $css ) use ( $s, &$v ) {
            $n = intval( $s[ $k ] ?? 0 );
            if ( $n > 0 ) { $v[] = $css . ':' . $n . 'px'; }
        };
        // Dual-format radius: Number legacy E oggetto {tl,tr,br,bl}; '' (zero/vuoto) = usa default variante.
        $rad = function ( $k, $css ) use ( $s, &$v ) {
            $r = $this->build_border_radius_css( $s[ $k ] ?? 0 );
            if ( $r !== '' ) { $v[] = $css . ':' . $r; }
        };
        // font-family dal controllo tipografia: CSS pronto, validato dal resolver condiviso
        // (l'attributo style è poi esc_attr nel render). Prima una pulizia a caratteri
        // toglieva le parentesi: «var(--olo-font-family-heading)» diventava
        // «var--olo-font-family-heading», una famiglia inesistente. 'serif'/'sans-serif'
        // salvati a mano restano le famiglie generiche di sempre.
        $str = function ( $k, $css ) use ( $s, &$v ) {
            $ff = $this->resolve_font_family( $s[ $k ] ?? '', [ 'serif' => 'serif', 'sans-serif' => 'sans-serif' ] );
            if ( $ff !== '' ) { $v[] = $css . ':' . $ff; }
        };
        $color( 'tl_rail_color', '--tl-rail-color' );
        $px( 'tl_rail_w', '--tl-rail-w' );
        $color( 'tl_fill_from', '--tl-fill-from' );
        $color( 'tl_fill_to', '--tl-fill-to' );
        $px( 'tl_node_size', '--tl-node-size' );
        $px( 'tl_node_border', '--tl-node-bd' );
        $color( 'tl_card_bg', '--tl-card-bg' );
        $rad( 'tl_card_radius', '--tl-card-radius' );
        $px( 'tl_card_maxw', '--tl-card-maxw' );
        $px( 'tl_card_pad', '--tl-card-pad' );
        $ratio = $s['tl_media_ratio'] ?? 'auto';
        if ( $ratio !== 'auto' && preg_match( '#^\d+/\d+$#', $ratio ) ) {
            $v[] = '--tl-media-ar:' . $ratio;
            $v[] = '--tl-media-h:auto';
        } else {
            $px( 'tl_media_h', '--tl-media-h' );
        }
        $fit = $s['tl_media_fit'] ?? 'cover';
        if ( in_array( $fit, [ 'contain', 'fill', 'none' ], true ) ) { $v[] = '--tl-media-fit:' . $fit; }
        $rad( 'tl_media_radius', '--tl-media-radius' );
        $px( 'tl_title_size', '--tl-title-size' );
        $w = intval( $s['tl_title_weight'] ?? 0 );
        if ( $w > 0 ) { $v[] = '--tl-title-weight:' . $w; }
        $color( 'tl_title_color', '--tl-title-color' );
        $px( 'tl_text_size', '--tl-text-size' );
        $color( 'tl_text_color', '--tl-text-color' );
        $lh = floatval( $s['tl_text_lh'] ?? 0 );
        if ( $lh > 0 ) { $v[] = '--tl-text-lh:' . rtrim( rtrim( number_format( $lh, 2, '.', '' ), '0' ), '.' ); }
        $al = $s['tl_text_align'] ?? 'left';
        if ( in_array( $al, [ 'center', 'right' ], true ) ) { $v[] = '--tl-text-align:' . $al; }
        $px( 'tl_yr_size', '--tl-yr-size' );
        $color( 'tl_yr_color', '--tl-yr-color' );
        $color( 'tl_tag_color', '--tl-tag-color' );
        $str( 'tl_title_family', '--tl-title-family' );
        $str( 'tl_text_family', '--tl-text-family' );
        $str( 'tl_yr_family', '--tl-yr-family' );
        return implode( ';', $v );
    }

    /** Contenuto del nodo: icona (render_icon_html) + pip + label (num/anno). */
    private function node_inner( $item, $i, $node, $mono ) {
        $icon = $item['icon'] ?: 'star';
        $svg  = $this->render_icon_html( $icon, 0.9 );
        $lab  = '';
        if ( $node === 'num' )  { $lab = sprintf( '%02d', $i + 1 ); }
        if ( $node === 'year' ) { $lab = esc_html( $item['date'] ); }
        return $svg . '<span class="pip"></span><span class="lab">' . $lab . '</span>';
    }

    /**
     * Blocco media della card (immagine/video). Senza media il riquadro a strisce
     * compare solo nel canvas, come segnaposto per chi costruisce: sul sito la card
     * resta di solo testo (prima i visitatori vedevano 128px di righe vuote).
     */
    private function media_html( $item, $obj_pos = 'center center', $canvas = false ) {
        if ( empty( $item['video'] ) && empty( $item['image'] ) && ! $canvas ) {
            return '';
        }
        $pos_style = ' style="object-position:' . esc_attr( $obj_pos ) . ';"';
        $html = '<div class="it-media"><span class="bar"></span>';
        if ( ! empty( $item['video'] ) ) {
            $html .= $this->get_video_embed( $item['video'], $obj_pos );
        } elseif ( ! empty( $item['image'] ) ) {
            $html .= '<img src="' . esc_url( $item['image'] ) . '" alt="' . esc_attr( wp_strip_all_tags( $item['title'] ) ) . '" loading="lazy"' . $pos_style . ' />';
        } else {
            $html .= '<span class="ph">' . esc_html( $item['tag'] ?: $item['title'] ) . '</span>';
        }
        $html .= '</div>';
        return $html;
    }

    private function get_video_embed( $url, $obj_pos = 'center center' ) {
        $pos_style = ' style="object-position:' . esc_attr( $obj_pos ) . ';"';
        $src       = $this->video_source( $url );
        if ( ! $src ) {
            return '';
        }
        if ( $src[0] === 'iframe' ) {
            // Al clic (Olobuild_Video_Clic): prima del clic la copertina, nessuna richiesta a Google o a Vimeo.
            return '<iframe' . Olobuild_Video_Clic::attr( $src[1], $url ) . ' frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; fullscreen" allowfullscreen loading="lazy"' . $pos_style . '></iframe>';
        }
        return '<video controls preload="metadata"' . $pos_style . '><source src="' . esc_url( $src[1] ) . '" type="video/mp4"></video>';
    }

    public function render( $settings ) {
        $raw   = $this->migrate( is_array( $settings ) ? $settings : [] );
        $s     = wp_parse_args( $raw, $this->defaults );
        $items = $this->parse_items( $s['items'] );
        $count = count( $items );
        if ( $count === 0 ) { return ''; }

        $layout = in_array( $s['tl_layout'], [ 'alt', 'one', 'horizontal', 'navigator', 'schedule' ], true ) ? $s['tl_layout'] : 'alt';
        $theme  = in_array( $s['tl_theme'], [ 'paper', 'night', 'neon', 'blue' ], true ) ? $s['tl_theme'] : 'paper';
        $mono   = ( $s['tl_color'] === 'mono' );
        $uid    = 'olo-tl-' . wp_rand( 10000, 99999 );
        // Nel canvas i media mancanti restano come segnaposto; sul sito no.
        $canvas = ! empty( $s['_builder_mode'] );

        // Punto focale globale (object-position) applicato a OGNI immagine/video della timeline.
        $obj_pos = trim( (string) ( $s['object_position'] ?? 'center center' ) );
        if ( $obj_pos === '' ) { $obj_pos = 'center center'; }

        ob_start();
        $this->print_shared_css();

        $root_cls = 'olo-tlsuper';
        if ( $theme !== 'paper' ) { $root_cls .= ' t-' . $theme; }
        if ( $mono ) { $root_cls .= ' mono'; }
        if ( ! empty( $s['tl_transparent'] ) ) { $root_cls .= ' bg-transparent'; }
        if ( empty( $s['tl_media_bar'] ) ) { $root_cls .= ' tl-nobar'; }
        if ( empty( $s['tl_show_tag'] ) ) { $root_cls .= ' tl-notag'; }
        // stile card sul root (oltre che su .super): serve a navigatore/orizzontale
        if ( $s['tl_card'] !== 'bubble' ) { $root_cls .= ' card-' . sanitize_html_class( $s['tl_card'] ); }
        $cstyle = $this->custom_style( $s );
        echo '<div class="' . esc_attr( $root_cls . ' ' . $uid ) . '" id="' . esc_attr( $uid ) . '"' . ( $cstyle ? ' style="' . esc_attr( $cstyle ) . '"' : '' ) . '>';

        if ( $layout === 'horizontal' ) {
            $this->render_horizontal( $items, $s, $mono, $obj_pos );
        } elseif ( $layout === 'navigator' ) {
            $this->render_navigator( $items, $s, $obj_pos, $canvas );
        } elseif ( $layout === 'schedule' ) {
            $this->render_schedule( $items, $s, $uid );
        } else {
            $this->render_vertical( $items, $s, $layout, $mono, $obj_pos, $canvas );
        }

        echo '</div>';

        // Bordo (sistema standard) sulla card
        $border_css        = $this->build_border_css( $s['border'] ?? [] );
        $border_hover_css  = $this->build_border_hover_css( ".{$uid} .it-card", $s['border'] ?? [], $s['border_hover'] ?? [], intval( $s['border_hover_duration'] ?? 300 ) );
        $border_effect_css = $this->build_border_effect_css( ".{$uid} .it-card", $s['border'] ?? [], $s );
        if ( $border_css || $border_hover_css || $border_effect_css ) {
            echo '<style>';
            if ( $border_css ) { echo ".{$uid} .it-card{{$border_css}}"; } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS built by Olobuild_Tile_Base::build_border_css() from sanitized border settings; $uid is internally generated
            echo $border_hover_css . $border_effect_css . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS built by Olobuild_Tile_Base border helpers from sanitized border settings
        }

        return ob_get_clean();
    }

    /* ───────── VERTICALE (alt · one) ───────── */
    private function render_vertical( $items, $s, $layout, $mono, $obj_pos = 'center center', $canvas = false ) {
        $cls = 'super js';
        $cls .= ( $s['tl_line'] === 'solid' ) ? ' line-solid' : ' line-scroll';
        $cls .= ' ing-' . sanitize_html_class( $s['tl_reveal'] );
        if ( $s['tl_reveal'] !== 'sides' ) { $cls .= ' ing-anim'; }
        if ( $layout === 'one' ) { $cls .= ' one'; }
        if ( $s['tl_card'] !== 'bubble' )   { $cls .= ' card-' . sanitize_html_class( $s['tl_card'] ); }
        if ( $s['tl_thread'] !== 'solid2' ) { $cls .= ' thread-' . sanitize_html_class( $s['tl_thread'] ); }
        if ( $s['tl_node'] !== 'icon' )     { $cls .= ' node-' . sanitize_html_class( $s['tl_node'] ); }
        if ( $s['tl_media'] === 'off' )     { $cls .= ' no-media'; }
        if ( $s['tl_density'] === 'compact' ) { $cls .= ' dense'; }
        if ( $mono ) { $cls .= ' mono'; }

        $node = $s['tl_node'];
        echo '<div class="' . esc_attr( $cls ) . '">';
        echo '<span class="rail"></span><span class="rail-fill"></span>';

        foreach ( $items as $i => $item ) {
            $cat   = $mono ? 'primary' : $this->cat_class( $item['category'] );
            $style = ( ! $mono && ! empty( $item['icon_color'] ) ) ? ' style="--cat:' . esc_attr( $this->safe_color_css( $item['icon_color'] ) ) . '"' : '';
            $it_cls = 'it cat-' . $cat . ( $item['status'] === 'current' ? ' is-current' : '' );
            echo '<div class="' . esc_attr( $it_cls ) . '"' . $style . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $style built above from a literal CSS prefix plus an esc_attr( safe_color_css() ) value
            echo '<span class="it-node">' . $this->node_inner( $item, $i, $node, $mono ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- node markup from node_inner(): render_icon_html() helper output plus sprintf('%02d')/esc_html() label
            // Lo stato esce solo se la tappa lo dichiara (prima «Fatto / In corso / In arrivo»
            // veniva calcolato dalla posizione di scorrimento: uno stato inventato).
            echo '<div class="it-date"><span class="yr">' . esc_html( $item['date'] ) . '</span><span class="ph">' . esc_html( $item['tag'] ) . '</span>' . $this->status_html( $item ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- status_html() escapes label and class internally
            echo '<div class="it-card">';
            echo $this->media_html( $item, $obj_pos, $canvas ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- media markup built by media_html() exclusively from esc_url()/esc_attr()/esc_html() values
            echo '<div class="it-body">';
            if ( $item['tag'] !== '' )         { echo '<span class="it-tag">' . esc_html( $item['tag'] ) . '</span>'; }
            if ( $item['title'] !== '' )       { echo '<h4>' . esc_html( $item['title'] ) . '</h4>'; }
            if ( $item['description'] !== '' ) { echo '<p>' . esc_html( $item['description'] ) . '</p>'; }
            echo '</div></div></div>';
        }

        if ( $s['tl_thread'] === 'comet' ) { echo '<span class="comet"></span>'; }
        echo '</div>';

        $this->vertical_script( $s['tl_line'] !== 'solid' );
    }

    private function vertical_script( $scroll ) {
        // Scoping per istanza via document.currentScript.parentNode (il wrapper .olo-tlsuper).
        ?>
        <script>(function(){
            var sup = document.currentScript.parentNode.querySelector('.super');
            if(!sup){return;}
            var rfill = sup.querySelector('.rail-fill');
            var its = [].slice.call(sup.querySelectorAll('.it'));
            var scroll = sup.classList.contains('line-scroll');
            function inView(el){ var r=el.getBoundingClientRect(); var vh=window.innerHeight; if(r.top>=vh*0.92){return false;} if(r.bottom<=0){return false;} return true; }
            function reveal(){ for(var i=0;i<its.length;i++){ if(inView(its[i])){ its[i].classList.add('in'); } } }
            function update(){
                reveal();
                if(!scroll){ return; }
                var r = sup.getBoundingClientRect();
                var play = window.innerHeight*0.56;
                var fill = Math.max(0, Math.min(r.height, play - r.top));
                if(rfill){ rfill.style.height = Math.max(0, fill-6) + 'px'; }
                var last = -1;
                for(var i=0;i<its.length;i++){
                    var node = its[i].querySelector('.it-node');
                    var nr = node.getBoundingClientRect();
                    var c = (nr.top + nr.height/2) - r.top;
                    var on = c <= fill;
                    its[i].classList.toggle('reached', on);
                    its[i].classList.remove('active');
                    if(on){ last = i; }
                }
                // Solo il riempimento visivo segue lo scorrimento: le etichette di stato
                // le scrive il PHP quando la tappa le dichiara.
                if(last>=0){ its[last].classList.add('active'); }
            }
            window.addEventListener('scroll', update, {passive:true});
            window.addEventListener('resize', update);
            update();
        })();</script>
        <?php
    }

    /* ───────── SCHEDULE / RUN-OF-SHOW (orario a sx · filo · nodo) ───────── */
    private function render_schedule( $items, $s, $uid ) {
        // Ruoli della palette con riserve chiare: prima le riserve erano i colori di un
        // tema scuro (rosa, testo quasi bianco, alone viola) e, senza i token, su una
        // pagina chiara titolo e testo sparivano. --olo-color-text-emphasis non esiste
        // nella Palette: il titolo prende il colore del testo.
        // Coi temi scuri (Notte, Neon, Blu) le riserve sono chiare, come nelle altre disposizioni: prima la
        // Scaletta restava nei colori del sito e su fondo scuro data, titolo e testo sparivano. L'alone del
        // pallino ha il colore del fondo della tile (niente, se trasparente): era sempre quello chiaro della
        // pagina, un anello bianco che copriva l'ultima cifra dell'anno.
        $scuro  = in_array( $s['tl_theme'] ?? 'paper', [ 'night', 'neon', 'blue' ], true );
        $accent = $this->safe_color_css( $s['tl_yr_color'] ?? '' ) ?: ( $scuro ? '#9fb0c6' : 'var(--olo-color-primary, #e1474f)' );
        $title  = $this->safe_color_css( $s['tl_title_color'] ?? '' ) ?: ( $scuro ? '#eef3fa' : 'var(--olo-color-text, #1f2937)' );
        $text   = $this->safe_color_css( $s['tl_text_color'] ?? '' ) ?: ( $scuro ? '#9fb0c6' : 'var(--olo-color-text-muted, #6b7280)' );
        $rail   = $this->safe_color_css( $s['tl_rail_color'] ?? '' ) ?: ( $scuro ? '#33405d' : 'var(--olo-color-border, #e5e7eb)' );
        $tag    = $this->safe_color_css( $s['tl_tag_color'] ?? '' ) ?: $accent;
        $pallino = $scuro ? $title : $accent;
        $fondi  = [ 'night' => '#0f1726', 'neon' => '#0f1726', 'blue' => '#0a1f3c' ];
        if ( ! empty( $s['tl_transparent'] ) ) {
            $halo = 'transparent';
        } else {
            $halo = $scuro ? $fondi[ $s['tl_theme'] ] : 'var(--olo-color-background, #ffffff)';
        }
        $disp   = 'var(--olo-font-family-heading, Georgia, "Times New Roman", serif)';
        // «Mostra etichetta»: l'etichetta della tappa sopra il titolo (prima la Scaletta non la mostrava).
        $con_tag = ! isset( $s['tl_show_tag'] ) || ! empty( $s['tl_show_tag'] );

        echo '<div class="olo-tl-sched">';
        foreach ( $items as $item ) {
            echo '<div class="olo-tl-slot">';
            echo '<div class="olo-tl-slot__t">' . esc_html( $item['date'] ) . '</div>';
            echo '<div class="olo-tl-slot__c">';
            echo $this->status_html( $item ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- status_html() escapes label and class internally
            if ( $con_tag && '' !== (string) ( $item['tag'] ?? '' ) ) { echo '<span class="olo-tl-slot__tag">' . esc_html( $item['tag'] ) . '</span>'; }
            if ( $item['title'] !== '' )       { echo '<h3>' . esc_html( $item['title'] ) . '</h3>'; }
            if ( $item['description'] !== '' ) { echo '<p>' . esc_html( $item['description'] ) . '</p>'; }
            echo '</div></div>';
        }
        echo '</div>';

        // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- inline CSS below is built exclusively from safe_color_css()-validated colors with fixed var() fallbacks, fixed font-stack literals and the internally generated $uid.
        // Famiglia, misura e peso di anno, titolo e testo (controlli Tipografia della tile): le variabili che la
        // tile scrive sulla radice, con le misure di prima come riserva.
        echo '<style>'
           . ".{$uid} .olo-tl-sched{max-width:760px;margin:0 auto;position:relative;}"
           . ".{$uid} .olo-tl-sched::before{content:\"\";position:absolute;left:90px;top:8px;bottom:8px;width:1px;background:{$rail};}"
           . ".{$uid} .olo-tl-slot{display:grid;grid-template-columns:80px 1fr;gap:30px;padding:0 0 28px;position:relative;}"
           . ".{$uid} .olo-tl-slot:last-child{padding-bottom:0;}"
           . ".{$uid} .olo-tl-slot__t{font-family:var(--tl-yr-family,{$disp});font-size:var(--tl-yr-size,20px);color:{$accent};text-align:right;line-height:1.25;}"
           . ".{$uid} .olo-tl-slot__c{position:relative;padding-left:30px;}"
           . ".{$uid} .olo-tl-slot__c::before{content:\"\";position:absolute;left:-25px;top:7px;width:11px;height:11px;border-radius:50%;background:{$pallino};box-shadow:0 0 0 4px {$halo};}"
           . ".{$uid} .olo-tl-slot__tag{display:block;margin:0 0 .25rem;font-size:11px;letter-spacing:.14em;text-transform:uppercase;color:{$tag};}"
           . ".{$uid} .olo-tl-slot__c h3{font-family:var(--tl-title-family,{$disp});font-size:var(--tl-title-size,20px);font-weight:var(--tl-title-weight,400);margin:0 0 5px;color:{$title};line-height:1.2;}"
           . ".{$uid} .olo-tl-slot__c p{font-family:var(--tl-text-family,inherit);font-size:var(--tl-text-size,14px);color:{$text};margin:0;line-height:var(--tl-text-lh,1.6);}"
           . "@media(max-width:600px){.{$uid} .olo-tl-sched::before{left:0;}.{$uid} .olo-tl-slot{grid-template-columns:1fr;gap:6px;}.{$uid} .olo-tl-slot__t{text-align:left;}.{$uid} .olo-tl-slot__c{padding-left:24px;}.{$uid} .olo-tl-slot__c::before{left:-24px;}}"
           . '</style>';
        // phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
    }

    /* ───────── ORIZZONTALE ───────── */
    private function render_horizontal( $items, $s, $mono, $obj_pos = 'center center' ) {
        $cw = intval( $s['h_card_width'] ) ?: 268;
        // Immagine o video della tappa anche qui (prima l'orizzontale li ignorava),
        // salvo «Solo testo». Niente segnaposto: una tappa senza media resta di testo.
        $show_media = ( ( $s['tl_media'] ?? 'on' ) !== 'off' );
        echo '<div class="hwrap">';
        echo '<div class="hbar"><span class="ht"></span><div class="hnav">';
        echo '<button class="prev" type="button" aria-label="' . esc_attr( olobuild_t( 'Precedente' ) ) . '"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg></button>';
        echo '<button class="next" type="button" aria-label="' . esc_attr( olobuild_t( 'Successivo' ) ) . '"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg></button>';
        echo '</div></div>';
        echo '<div class="hscroll"><div class="htrack">';
        foreach ( $items as $i => $item ) {
            $cat = $mono ? 'primary' : $this->cat_class( $item['category'] );
            $style = ' style="width:' . $cw . 'px"';
            $style2 = ( ! $mono && ! empty( $item['icon_color'] ) ) ? ';--cat:' . esc_attr( $this->safe_color_css( $item['icon_color'] ) ) : '';
            echo '<div class="hit cat-' . esc_attr( $cat ) . '" style="width:' . (int) $cw . 'px' . $style2 . '">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $style2 built above from a literal CSS prefix plus an esc_attr( safe_color_css() ) value
            echo '<span class="hit-node">' . $this->render_icon_html( $item['icon'] ?: 'star', 0.8 ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon markup generated by the render_icon_html() helper (sanitized SVG / esc_attr()'d uk-icon attrs)
            echo '<span class="hit-date">' . esc_html( $item['date'] ) . '</span>';
            echo '<div class="hit-card">';
            if ( $show_media ) {
                if ( ! empty( $item['video'] ) ) {
                    echo '<div class="hit-media">' . $this->get_video_embed( $item['video'], $obj_pos ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- embed markup built by get_video_embed() from esc_url()/esc_attr() values
                } elseif ( ! empty( $item['image'] ) ) {
                    echo '<div class="hit-media"><img src="' . esc_url( $item['image'] ) . '" alt="' . esc_attr( wp_strip_all_tags( $item['title'] ) ) . '" loading="lazy" style="object-position:' . esc_attr( $obj_pos ) . ';" /></div>';
                }
            }
            echo $this->status_html( $item ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- status_html() escapes label and class internally
            if ( $item['tag'] !== '' )   { echo '<span class="t">' . esc_html( $item['tag'] ) . '</span>'; }
            if ( $item['title'] !== '' ) { echo '<h4>' . esc_html( $item['title'] ) . '</h4>'; }
            if ( $item['description'] !== '' ) { echo '<p>' . esc_html( $item['description'] ) . '</p>'; }
            echo '</div></div>';
        }
        echo '</div></div></div>';
        ?>
        <script>(function(){
            var root = document.currentScript.parentNode;
            var hs = root.querySelector('.hscroll'); if(!hs){return;}
            var tr = root.querySelector('.htrack');
            function step(){ var c=hs.querySelector('.hit'); if(c){ return c.getBoundingClientRect().width; } return 280; }
            var p = root.querySelector('.hnav .prev'), n = root.querySelector('.hnav .next');
            if(p){ p.addEventListener('click', function(){ hs.scrollBy({left:-step(), behavior:'smooth'}); }); }
            if(n){ n.addEventListener('click', function(){ hs.scrollBy({left:step(), behavior:'smooth'}); }); }
            /* Le card stanno sopra e sotto il filo, fuori dal flusso: lo spazio attorno al
               filo si adatta alla card piu alta (con un'immagine 150px non bastano). */
            function fit(){
                if(!tr){ return; }
                var cs = tr.querySelectorAll('.hit-card'), mx = 0;
                for(var i=0;i<cs.length;i++){ if(cs[i].offsetHeight > mx){ mx = cs[i].offsetHeight; } }
                var pad = Math.max(150, mx + 56);
                tr.style.paddingTop = pad + 'px';
                tr.style.paddingBottom = pad + 'px';
            }
            var ims = root.querySelectorAll('.hit-media img');
            for(var k=0;k<ims.length;k++){ ims[k].addEventListener('load', fit); }
            window.addEventListener('resize', fit);
            fit();
        })();</script>
        <?php
    }

    /* ───────── NAVIGATORE (asse date + post singolo) ───────── */
    private function render_navigator( $items, $s, $obj_pos = 'center center', $canvas = false ) {
        // is-canvas: senza media il riquadro a strisce resta come segnaposto solo nel canvas.
        echo '<div class="navd' . ( $canvas ? ' is-canvas' : '' ) . '">';
        echo '<div class="nv-nav">';
        echo '<button class="nv-arrow nv-prev" type="button" aria-label="' . esc_attr( olobuild_t( 'Precedente' ) ) . '"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg></button>';
        echo '<div class="nv-viewport"><div class="nv-track"><span class="nv-base"></span><span class="nv-fill"></span>';
        foreach ( $items as $i => $item ) {
            $nv_name = trim( $item['title'] . ' ' . $item['date'] );
            if ( $nv_name === '' ) { $nv_name = sprintf( olobuild_t( 'Tappa %d' ), $i + 1 ); }
            // Il video della tappa (prima ignorato qui): sorgente già risolta (player
            // YouTube/Vimeo o file), il player lo crea lo script solo per la tappa scelta.
            $nv_vid = $this->video_source( $item['video'] );
            echo '<div class="nv-step" role="button" tabindex="0"'
                . ' aria-label="' . esc_attr( $nv_name ) . '"'
                . ' data-yr="' . esc_attr( $item['date'] ) . '"'
                . ' data-tag="' . esc_attr( $item['tag'] ) . '"'
                . ' data-title="' . esc_attr( $item['title'] ) . '"'
                . ' data-text="' . esc_attr( $item['description'] ) . '"'
                . ' data-img="' . esc_attr( esc_url( $item['image'] ) ) . '"'
                . ' data-video="' . esc_attr( $nv_vid ? esc_url( $nv_vid[1] ) : '' ) . '"'
                . ' data-vkind="' . esc_attr( $nv_vid ? $nv_vid[0] : '' ) . '"'
                . ' data-st="' . esc_attr( $item['status'] ) . '"'
                . ' data-stl="' . esc_attr( $this->status_label( $item['status'] ) ) . '">'
                . '<span class="l">' . esc_html( $item['date'] ) . '</span><span class="d"></span></div>';
        }
        echo '</div></div>';
        echo '<button class="nv-arrow nv-next" type="button" aria-label="' . esc_attr( olobuild_t( 'Successivo' ) ) . '"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg></button>';
        echo '</div>';
        echo '<div class="nv-stage"><div class="nv-post">';
        echo '<div class="nv-media"><img alt="" style="object-position:' . esc_attr( $obj_pos ) . ';" /><span class="nyr nv-yr"></span></div>';
        echo '<div class="nv-body"><div class="m"><span class="tg nv-tag"></span><span class="dt nv-date"></span><span class="tl-st nv-st" hidden></span></div>';
        echo '<h2 class="nv-title"></h2><p class="nv-text"></p></div>';
        echo '</div></div>';
        echo '<div class="nv-counter"></div>';
        echo '</div>';
        ?>
        <script>(function(){
            var root = document.currentScript.parentNode;
            var track = root.querySelector('.nv-track'); if(!track){return;}
            var fill = root.querySelector('.nv-fill');
            var steps = [].slice.call(root.querySelectorAll('.nv-step'));
            var post = root.querySelector('.nv-post');
            var STEP = 168, idx = 0, n = steps.length;
            var canvas = root.querySelector('.navd.is-canvas') ? true : false;
            var media = root.querySelector('.nv-media');
            function set(sel, val){ var e=root.querySelector(sel); if(e){ e.textContent = val ? val : ''; } }
            function layout(){
                var vp = track.parentElement, vpW = vp.clientWidth, trackW = n*STEP;
                var desired = vpW/2 - (idx*STEP + STEP/2), min = Math.min(0, vpW - trackW);
                track.style.transform = 'translateX(' + Math.max(min, Math.min(0, desired)) + 'px)';
                if(fill){ fill.style.width = (idx*STEP + STEP/2) + 'px'; }
                for(var i=0;i<n;i++){ steps[i].classList.toggle('done', i<=idx); steps[i].classList.toggle('sel', i===idx); }
                var pb=root.querySelector('.nv-prev'), nb=root.querySelector('.nv-next');
                if(pb){ pb.disabled = (idx===0); } if(nb){ nb.disabled = (idx===n-1); }
            }
            function render(){
                var st = steps[idx]; if(!st){return;}
                set('.nv-yr', st.getAttribute('data-yr'));
                set('.nv-tag', st.getAttribute('data-tag'));
                set('.nv-date', st.getAttribute('data-yr'));
                set('.nv-title', st.getAttribute('data-title'));
                set('.nv-text', st.getAttribute('data-text'));
                /* Stato: solo se la tappa lo dichiara. */
                var stEl = root.querySelector('.nv-st'); var stK = st.getAttribute('data-st');
                if(stEl){ if(stK){ stEl.textContent = st.getAttribute('data-stl'); stEl.className = 'tl-st nv-st tl-st--' + stK; stEl.hidden = false; } else { stEl.textContent = ''; stEl.hidden = true; } }
                /* Media: il video della tappa (player creato qui, tolto cambiando tappa), se no l'immagine. */
                var img = root.querySelector('.nv-media img'); var src = st.getAttribute('data-img');
                var vsrc = st.getAttribute('data-video'); var has = false;
                if(media){
                    var old = media.querySelector('.nv-vid'); if(old){ old.parentNode.removeChild(old); }
                    if(vsrc){
                        var el;
                        if(st.getAttribute('data-vkind') === 'file'){ el = document.createElement('video'); el.controls = true; el.preload = 'metadata'; el.setAttribute('playsinline', ''); }
                        else { el = document.createElement('iframe'); el.setAttribute('allow', 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; fullscreen'); el.setAttribute('allowfullscreen', ''); el.setAttribute('title', st.getAttribute('data-title')); }
                        el.className = 'nv-vid'; el.src = vsrc;
                        media.insertBefore(el, media.firstChild);
                        has = true;
                    }
                }
                if(img){
                    img.alt = st.getAttribute('data-title');
                    if(src){ if(vsrc){ img.style.display='none'; } else { img.src = src; img.style.display='block'; has = true; } }
                    else { img.removeAttribute('src'); img.style.display='none'; }
                }
                /* Senza media: segnaposto a strisce solo nel canvas, sul sito il testo occupa tutto. */
                if(media){ if(has){ media.hidden = false; } else { media.hidden = canvas ? false : true; } }
                if(post){ post.classList.toggle('nv-post--solo', media ? media.hidden : true); }
                var cnt = root.querySelector('.nv-counter'); if(cnt){ cnt.innerHTML = '<b>' + (idx+1) + '</b> / ' + n; }
            }
            function go(i){
                if(i<0){ i=0; } if(i>n-1){ i=n-1; }
                if(i!==idx){ idx=i; post.classList.add('out'); setTimeout(function(){ render(); post.classList.remove('out'); }, 200); }
                layout();
            }
            var pb=root.querySelector('.nv-prev'), nb=root.querySelector('.nv-next');
            if(pb){ pb.addEventListener('click', function(){ go(idx-1); }); }
            if(nb){ nb.addEventListener('click', function(){ go(idx+1); }); }
            for(var i=0;i<n;i++){ (function(k){ steps[k].addEventListener('click', function(){ go(k); }); steps[k].addEventListener('keydown', function(e){ if(e.key==='Enter'||e.key===' '||e.key==='Spacebar'){ e.preventDefault(); go(k); } }); })(i); }
            window.addEventListener('resize', layout);
            render(); layout();
        })();</script>
        <?php
    }
}
