<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Olobuild_Grid_Tile extends Olobuild_Tile_Base {

    protected $type     = 'grid';
    protected $name     = 'Griglia';
    protected $icon     = 'dashicons-grid-view';
    protected $category = 'layout';
    protected $defaults = [
        'items'              => [
            [ 'title' => 'Elemento 1', 'content' => 'Descrizione del primo elemento.', 'image' => '', 'tag' => 'all' ],
            [ 'title' => 'Elemento 2', 'content' => 'Descrizione del secondo elemento.', 'image' => '', 'tag' => 'all' ],
            [ 'title' => 'Elemento 3', 'content' => 'Descrizione del terzo elemento.', 'image' => '', 'tag' => 'all' ],
        ],
        'columns'            => '3',
        'gap'                => 'default',
        'show_filter'        => false,
        'filter_style'       => 'pills',
        'filter_align'       => 'left',
        'masonry'            => false,
        'card_style'         => 'default',
        'shadow'             => 'none',
        'card_hover'         => 'none',
        'image_ratio'        => 'auto',
        'image_height'       => '',
        'image_fit'          => 'cover',
        'object_position'    => 'center center',
        'image_zoom'         => false,
        'card_radius'        => '8',
        'card_padding'       => '16',
        'card_bg_color'      => '',
        'card_border_color'  => '',
        'equal_height'       => false,
        'overlay_text'       => false,
        'overlay_position'   => 'bottom',
        'title_size'         => '',
        'content_size'       => '',
        'title_color'        => '',
        'content_color'      => '',
        'image_animation'    => 'none',
        'image_animation_speed' => '3',
        'image_position'     => 'top',
        'image_width'        => '40',
    ];

    public function get_controls() {
        return [
            [ 'key' => 'items',       'type' => 'custom', 'label' => 'Items' ],
            [ 'key' => 'columns',     'type' => 'select', 'label' => 'Columns' ],
            [ 'key' => 'gap',         'type' => 'select', 'label' => 'Gap' ],
            [ 'key' => 'show_filter', 'type' => 'toggle', 'label' => 'Show Filter' ],
            [ 'key' => 'masonry',     'type' => 'toggle', 'label' => 'Masonry' ],
        ];
    }

    public function render( $settings ) {
        $s     = wp_parse_args( $settings, $this->defaults );
        $items = $this->parse_items( $s['items'] );
        $count = count( $items );

        if ( $count === 0 ) {
            return '';
        }

        $columns = absint( $s['columns'] ) ?: 3;
        if ( $columns > 6 ) {
            $columns = 6;
        }

        // Gap mapping
        $gap_map = [
            'collapse' => 'uk-grid-collapse',
            'small'    => 'uk-grid-small',
            'default'  => '',
            'medium'   => 'uk-grid-medium',
            'large'    => 'uk-grid-large',
        ];
        $gap_class = isset( $gap_map[ $s['gap'] ] ) ? $gap_map[ $s['gap'] ] : '';

        $masonry_attr = ! empty( $s['masonry'] ) ? 'masonry: true' : '';
        $uid          = 'mgrid-' . wp_rand( 10000, 99999 );

        // Collect unique tags for filter (support comma-separated)
        // L'etichetta del pulsante è il tag COME SCRITTO (prima occorrenza), con l'iniziale
        // maiuscola: ricavarla dallo slug perdeva accenti e apostrofi («Città» → «Citta»,
        // «Caffè d'autore» → «Caffe dautore»). Lo slug resta solo nella classe del filtro.
        $tags       = [];
        $tag_labels = [];
        $show_filter = ! empty( $s['show_filter'] );
        if ( $show_filter ) {
            foreach ( $items as $item ) {
                $raw_tag = ! empty( $item['tag'] ) ? $item['tag'] : 'all';
                $parts = array_map( 'trim', explode( ',', $raw_tag ) );
                foreach ( $parts as $part ) {
                    $slug = sanitize_title( $part );
                    if ( $slug && $slug !== 'all' && ! in_array( $slug, $tags, true ) ) {
                        $tags[] = $slug;
                        $tag_labels[ $slug ] = function_exists( 'mb_strtoupper' ) ? mb_strtoupper( mb_substr( $part, 0, 1 ) ) . mb_substr( $part, 1 ) : $part;
                    }
                }
            }
        }
        $has_tags = ! empty( $tags );

        // Immagine a lato del testo (Stile → Disposizione → Posizione immagine). Con il testo
        // sulla foto la card È la foto: la posizione non vale e resta la resa di sempre.
        $img_lato = ( in_array( $s['image_position'] ?? 'top', [ 'left', 'right' ], true ) && empty( $s['overlay_text'] ) ) ? $s['image_position'] : '';

        // Build scoped CSS
        $scoped_css = $this->build_scoped_css( $uid, $s );

        // Colonne per dispositivo (uk-child-width-1-N@m legge solo il desktop)
        $scoped_css .= $this->css_per_dispositivo( $s, 'columns', '.' . $uid . ' .js-filter > *', $this->decl_larghezza_figli( 6 ) );
        ob_start();

        echo '<style>' . $scoped_css . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS assembled in build_scoped_css() exclusively from absint/intval-clamped numbers, esc_attr()'d colours, shared radius/spacing helpers, Olobuild_Tile_Utils::image_frame() (which validates aspect ratio, object-fit and focal point with its own whitelists) and fixed literal maps
        ?>
        <div class="olo-grid <?php echo esc_attr( $uid ); ?>"<?php if ( $show_filter && $has_tags ) : ?> uk-filter="target: .js-filter; animation: fade"<?php endif; ?>>

            <?php if ( $show_filter && $has_tags ) :
                $fa = $s['filter_align'] ?? 'left';
                $fa_cls = $fa === 'center' ? ' olo-filter-center' : ( $fa === 'right' ? ' olo-filter-right' : '' );
                $filter_style = $s['filter_style'] ?? 'pills';
                // Vuoto = «Tutti» (prima la scritta fissa era l'inglese «All»).
                $all_label = ! empty( $s['filter_all_label'] ) ? esc_html( $s['filter_all_label'] ) : esc_html( olobuild_t( 'Tutti' ) );
            ?>
                <?php if ( $filter_style === 'minimal' ) : ?>
                <div class="olo-filter-minimal<?php echo esc_attr( $fa_cls ); ?>">
                    <button class="olo-filter-minimal__btn" uk-filter-control><?php echo $all_label; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- pre-escaped via esc_html() at assignment above ?></button>
                    <?php foreach ( $tags as $tag ) : ?>
                    <button class="olo-filter-minimal__btn" uk-filter-control=".tag-<?php echo esc_attr( $tag ); ?>"><?php echo esc_html( $tag_labels[ $tag ] ); ?></button>
                    <?php endforeach; ?>
                </div>
                <?php elseif ( $filter_style === 'buttons' ) : ?>
                <div class="olo-filter-buttons<?php echo esc_attr( $fa_cls ); ?>">
                    <button class="olo-filter-btn" uk-filter-control><?php echo $all_label; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- pre-escaped via esc_html() at assignment above ?></button>
                    <?php foreach ( $tags as $tag ) : ?>
                    <button class="olo-filter-btn" uk-filter-control=".tag-<?php echo esc_attr( $tag ); ?>"><?php echo esc_html( $tag_labels[ $tag ] ); ?></button>
                    <?php endforeach; ?>
                </div>
                <?php else : ?>
                <ul class="uk-subnav uk-subnav-pill<?php echo esc_attr( $fa_cls ); ?>">
                    <li class="uk-active" uk-filter-control><a href="#"><?php echo $all_label; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- pre-escaped via esc_html() at assignment above ?></a></li>
                    <?php foreach ( $tags as $tag ) : ?>
                    <li uk-filter-control=".tag-<?php echo esc_attr( $tag ); ?>"><a href="#"><?php echo esc_html( $tag_labels[ $tag ] ); ?></a></li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
            <?php endif; ?>

            <div class="js-filter uk-child-width-1-<?php echo esc_attr( $columns ); ?>@m <?php echo esc_attr( $gap_class ); ?><?php echo ! empty( $s['equal_height'] ) ? ' uk-grid-match' : ''; ?>" uk-grid<?php if ( $masonry_attr ) : ?>="<?php echo esc_attr( $masonry_attr ); ?>"<?php endif; ?>>
                <?php foreach ( $items as $item ) :
                    // Build tag classes (support comma-separated)
                    $tag_classes = [];
                    if ( $show_filter && $has_tags && ! empty( $item['tag'] ) && $item['tag'] !== 'all' ) {
                        $parts = array_map( 'trim', explode( ',', $item['tag'] ) );
                        foreach ( $parts as $part ) {
                            $slug = sanitize_title( $part );
                            if ( $slug && $slug !== 'all' ) {
                                $tag_classes[] = 'tag-' . $slug;
                            }
                        }
                    }
                    $tag_class_str = implode( ' ', $tag_classes );

                    // Foto a lato del testo: solo per le card che una foto ce l'hanno.
                    $lato_cls = ( $img_lato && ! empty( $item['image'] ) ) ? ' olo-grid-card--side olo-grid-card--img-' . $img_lato : '';

                    $has_link   = ! empty( $item['link'] );
                    $link_tag   = $has_link ? 'a' : 'div';
                    $link_attrs = '';
                    if ( $has_link ) {
                        $link_attrs .= ' href="' . esc_url( $item['link'] ) . '"';
                        if ( ! empty( $item['link_target'] ) ) {
                            $link_attrs .= ' target="_blank" rel="noopener noreferrer"';
                        }
                        // In linea vince su ogni regola: la card con la foto a lato resta una riga.
                        $link_attrs .= ' style="text-decoration:none;color:inherit;display:' . ( $lato_cls ? 'flex' : 'block' ) . ';"';
                    }

                    $card_hover = $s['card_hover'] ?? 'none';
                    $card_style = $s['card_style'] ?? 'default';
                    // Testo sulla foto: la card È la foto, quindi la foto prende il raggio su tutti
                    // e quattro gli angoli (vedi .olo-grid-card--ov in build_scoped_css()).
                    $ov_cls = ( ! empty( $s['overlay_text'] ) && ! empty( $item['image'] ) ) ? ' olo-grid-card--ov' : '';

                    // Badge: sulla card con la foto a lato sta nel testo, sopra il titolo (in alto
                    // a destra della card copriva il titolo).
                    $badge_html = '';
                    if ( ! empty( $item['badge'] ) ) {
                        $bc = ! empty( $item['badge_color'] ) ? esc_attr( $item['badge_color'] ) : 'var(--olo-color-primary, #e1474f)';
                        // Il testo del badge si legge sul suo fondo: bianco, o il chiaro/scuro della Palette se il bianco non
                        // basta (su un primario giallo era 1,4:1, 5/12/2026).
                        $bt = Olobuild_Tile_Utils::testo_su_fondo( $bc, '#ffffff' );
                        $badge_html = '<span class="olo-grid-badge" style="background:' . $bc . ';' . ( $bt ? 'color:' . esc_attr( $bt ) . ';' : '' ) . '">' . esc_html( $item['badge'] ) . '</span>';
                    }
                ?>
                <div<?php if ( $tag_class_str ) : ?> class="<?php echo esc_attr( $tag_class_str ); ?>"<?php endif; ?>>
                    <<?php echo $link_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed a/div tag from ternary; $link_attrs is built above from esc_url() and fixed literals ?> class="olo-grid-card olo-grid-card--<?php echo esc_attr( $card_style ); ?><?php echo $card_hover !== 'none' ? ' olo-grid-hover--' . esc_attr( $card_hover ) : ''; ?><?php echo esc_attr( $ov_cls . $lato_cls ); ?>"<?php echo $link_attrs; ?>>
                        <?php
                        if ( ! $lato_cls ) {
                            echo $badge_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built above: $bc is esc_attr()'d or the fixed var(--olo-color-primary) literal, text esc_html()'d
                        }

                        // Image
                        if ( ! empty( $item['image'] ) ) {
                            echo '<div class="olo-grid-media">';
                            $img_cls = 'olo-grid-img';
                            $img_anim = $s['image_animation'] ?? 'none';
                            if ( $img_anim && $img_anim !== 'none' ) {
                                $img_cls .= ' olo-grid-imganim--' . esc_attr( $img_anim );
                            }
                            $img_html = '<img class="' . esc_attr( $img_cls ) . '" src="' . esc_url( $item['image'] ) . '" alt="' . esc_attr( $item['title'] ) . '" loading="lazy">';
                            echo $this->render_hover_wrap( $img_html, $item['hover_image'] ?? '', $item['hover_video'] ?? '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup built by Olobuild_Tile_Base::render_hover_wrap() from the esc_attr()/esc_url()'d $img_html above; hover URLs are escaped inside the helper

                            // Overlay text on image
                            if ( ! empty( $s['overlay_text'] ) ) {
                                $ov_pos = $s['overlay_position'] ?? 'bottom';
                                echo '<div class="olo-grid-overlay olo-grid-overlay--' . esc_attr( $ov_pos ) . '">';
                                list( $gt_cls, $gt_data ) = $this->tfx_attrs( $s, 'title', wp_strip_all_tags( $item['title'] ) );
                                list( $gc_cls, $gc_data ) = $this->tfx_attrs( $s, 'content', wp_strip_all_tags( $item['content'] ?? '' ) );
                                echo '<h3 class="olo-grid-title' . $gt_cls . '"' . $gt_data . '>' . esc_html( wp_strip_all_tags( $item['title'] ) ) . '</h3>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- text-effect class/attrs built by tfx_attrs() via sanitize_html_class()/esc_attr(); title is esc_html()'d
                                if ( ! empty( $item['content'] ) ) {
                                    echo '<p class="olo-grid-text' . $gc_cls . '"' . $gc_data . '>' . nl2br( esc_html( wp_strip_all_tags( $item['content'] ) ) ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- text-effect class/attrs built by tfx_attrs() via sanitize_html_class()/esc_attr(); content is esc_html()'d
                                }
                                echo '</div>';
                            }

                            echo '</div>';
                        }

                        // Content area (skip if overlay_text + has image)
                        if ( empty( $s['overlay_text'] ) || empty( $item['image'] ) ) {
                            echo '<div class="olo-grid-body">';
                            if ( $lato_cls ) {
                                echo $badge_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built above: $bc is esc_attr()'d or the fixed var(--olo-color-primary) literal, text esc_html()'d
                            }
                            // L'icona è un NOME del selettore (UIkit, Lucide, «custom:»): usato come
                            // classe CSS non disegnava niente. Un valore con più parole è una classe
                            // di un font di icone scritta a mano: quella resta com'era.
                            if ( ! empty( $item['icon'] ) ) {
                                $icona = trim( (string) $item['icon'] );
                                if ( strpos( $icona, ' ' ) !== false ) {
                                    echo '<span class="olo-grid-icon ' . esc_attr( $icona ) . '"></span>';
                                } else {
                                    echo $this->render_icon_html( $icona, 1.4, 'class="olo-grid-icon" aria-hidden="true"' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- render_icon_html(): nome e attributi passati da esc_attr, SVG dalla libreria delle icone
                                }
                            }
                            echo '<h3 class="olo-grid-title">' . esc_html( wp_strip_all_tags( $item['title'] ) ) . '</h3>';
                            if ( ! empty( $item['content'] ) ) {
                                echo '<p class="olo-grid-text">' . nl2br( esc_html( wp_strip_all_tags( $item['content'] ) ) ) . '</p>';
                            }
                            echo '</div>';
                        }
                        ?>
                    </<?php echo $link_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed 'a'/'div' literal from the ternary above ?>>
                </div>
                <?php endforeach; ?>
            </div>

        </div>
        <?php
        $tfx_css = $this->tfx_css( $s, '.' . $uid );
        if ( $tfx_css ) echo '<style>' . $tfx_css . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS generated by Olobuild_Text_Effects::css() from whitelisted colours and intval()'d delays
        $this->tfx_print_script();
        return ob_get_clean();
    }

    /**
     * Build scoped CSS for this grid instance.
     */
    private function build_scoped_css( $uid, $s ) {
        $sel = '.' . $uid;
        $css = '';

        $radius  = $this->build_border_radius_css( $s["card_radius"] ?? 8 );
        $radius_hover_css = Olobuild_Tile_Utils::radius_force_css( $s['card_radius_hover'] ?? null );
        $padding = Olobuild_Tile_Utils::spacing_css( $s['tile_padding'] ?? $s['card_padding'] ?? 16, 16 );
        $card_style   = $s['card_style'] ?? 'default';
        $border_color = $s['card_border_color'] ?? '';

        // Shadow on cards
        $shadow_css = '';
        $shadow_val = $s['shadow'] ?? 'none';
        $shadow_map = [
            'sm' => '0 1px 2px rgba(16,24,40,.06), 0 6px 16px -10px rgba(16,24,40,.18)',
            'md' => '0 2px 4px rgba(16,24,40,.06), 0 14px 28px -12px rgba(22,38,61,.28)',
            'lg' => '0 8px 24px -6px rgba(16,24,40,.18), 0 18px 40px -12px rgba(22,38,61,.30)',
            'xl' => '0 12px 32px -8px rgba(16,24,40,.20), 0 28px 56px -14px rgba(22,38,61,.34)',
        ];
        if ( isset( $shadow_map[ $shadow_val ] ) ) {
            $shadow_css = 'box-shadow:' . $shadow_map[ $shadow_val ] . '!important;';
        } elseif ( $shadow_val === 'custom' ) {
            $sh = intval( $s['shadow_h'] ?? 0 );
            $sv = intval( $s['shadow_v'] ?? 4 );
            $sb = intval( $s['shadow_blur'] ?? 10 );
            $ss = intval( $s['shadow_spread'] ?? 0 );
            $sc = $s['shadow_color'] ?? 'rgba(0,0,0,0.15)';
            $si = ! empty( $s['shadow_inset'] ) ? 'inset ' : '';
            $shadow_css = 'box-shadow:' . $si . $sh . 'px ' . $sv . 'px ' . $sb . 'px ' . $ss . 'px ' . esc_attr( $sc ) . '!important;';
        }

        // Grid item wrappers: allow shadow to overflow
        if ( $shadow_css ) {
            $css .= $sel . ' [uk-grid]>*{overflow:visible!important;}';
        }

        // Card base
        $css .= $sel . ' .olo-grid-card{position:relative;border-radius:' . $radius . ';' . $shadow_css . 'transition:transform 0.35s cubic-bezier(.4,0,.2,1),box-shadow 0.35s ease,border-color 0.3s,border-radius 400ms cubic-bezier(.4,0,.2,1);}';
        if ( $radius_hover_css !== '' ) {
            $css .= $sel . ' .olo-grid-card:hover{border-radius:' . $radius_hover_css . ' !important;}';
        }

        // Card styles
        // Fondo e bordo seguono la Palette (fondo pagina, bordi, tinta tenue): il bianco e i
        // grigi fissi restavano bianchi anche su un tema scuro o crema. Le riserve sono i
        // valori di prima, usati solo fuori da un template che emette i token.
        $card_bg  = 'var(--olo-color-background, #ffffff)';
        if ( $card_style === 'default' ) {
            $bc = $border_color ? esc_attr( $border_color ) : 'var(--olo-color-border, #e5e7eb)';
            $css .= $sel . ' .olo-grid-card--default{background:' . $card_bg . ';border:1px solid ' . $bc . ';}';
        } elseif ( $card_style === 'minimal' ) {
            $css .= $sel . ' .olo-grid-card--minimal{background:none;border:none;}';
            if ( $border_color ) {
                $css .= $sel . ' .olo-grid-card--minimal{border:1px solid ' . esc_attr( $border_color ) . ';}';
            }
        } elseif ( $card_style === 'outlined' ) {
            $bc = $border_color ? esc_attr( $border_color ) : 'var(--olo-color-border, #d1d5db)';
            $css .= $sel . ' .olo-grid-card--outlined{background:transparent;border:2px solid ' . $bc . ';}';
        } elseif ( $card_style === 'elevated' ) {
            $css .= $sel . ' .olo-grid-card--elevated{background:' . $card_bg . ';border:none;box-shadow:0 4px 20px rgba(0,0,0,0.08);}';
            if ( $border_color ) {
                $css .= $sel . ' .olo-grid-card--elevated{border:1px solid ' . esc_attr( $border_color ) . ';}';
            }
        } elseif ( $card_style === 'glass' ) {
            $bc = $border_color ? esc_attr( $border_color ) : 'rgba(255,255,255,0.15)';
            $css .= $sel . ' .olo-grid-card--glass{background:rgba(255,255,255,0.08);backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px);border:1px solid ' . $bc . ';}';
        } elseif ( $card_style === 'gradient' ) {
            if ( $border_color ) {
                $css .= $sel . ' .olo-grid-card--gradient{background:' . $card_bg . ';border:2px solid ' . esc_attr( $border_color ) . ';}';
            } else {
                $css .= $sel . ' .olo-grid-card--gradient{background:' . $card_bg . ';border:2px solid transparent;background-image:linear-gradient(' . $card_bg . ',' . $card_bg . '),linear-gradient(135deg,var(--olo-color-primary, #e1474f),var(--olo-color-accent, #f4a23b),var(--olo-color-secondary, #16263d));background-origin:border-box;background-clip:padding-box,border-box;}';
            }
        } elseif ( $card_style === 'flat' ) {
            $css .= $sel . ' .olo-grid-card--flat{background:var(--olo-color-muted, #f9fafb);border:none;}';
            if ( $border_color ) {
                $css .= $sel . ' .olo-grid-card--flat{border:1px solid ' . esc_attr( $border_color ) . ';}';
            }
        }

        // Custom background color overrides card style
        $bg_color = $s['card_bg_color'] ?? '';
        if ( $bg_color ) {
            $css .= $sel . ' .olo-grid-card{background:' . esc_attr( $bg_color ) . '!important;}';
        }

        // Hover effects
        $hover = $s['card_hover'] ?? 'none';
        if ( $hover === 'lift' ) {
            $css .= $sel . ' .olo-grid-hover--lift:hover{transform:translateY(-6px);box-shadow:0 12px 32px rgba(0,0,0,0.12);}';
        } elseif ( $hover === 'scale' ) {
            $css .= $sel . ' .olo-grid-hover--scale:hover{transform:scale(1.03);}';
        } elseif ( $hover === 'glow' ) {
            $css .= $sel . ' .olo-grid-hover--glow:hover{box-shadow:0 0 20px color-mix(in srgb, var(--olo-color-primary, #e1474f) 30%, transparent);}';
        } elseif ( $hover === 'border-glow' ) {
            $css .= $sel . ' .olo-grid-hover--border-glow{transition:border-color 0.3s,transform 0.35s cubic-bezier(.4,0,.2,1),box-shadow 0.35s;}';
            $css .= $sel . ' .olo-grid-hover--border-glow:hover{border-color:var(--olo-color-primary, #e1474f)!important;box-shadow:0 0 15px color-mix(in srgb, var(--olo-color-primary, #e1474f) 20%, transparent);}';
        } elseif ( $hover === 'tilt' ) {
            $css .= $sel . ' .olo-grid-hover--tilt:hover{transform:perspective(800px) rotateY(4deg) rotateX(2deg);box-shadow:4px 8px 24px rgba(0,0,0,0.12);}';
        }

        // Image
        // CORNICE DELL'IMMAGINE — la compone l'helper condiviso, che valida da se'
        // proporzione e adattamento: il rapporto finiva nel CSS così com'era salvato,
        // e ora che il select ne offre nove conviene che passi da un controllo solo.
        // Il punto focale di questa tile sta sulla chiave GLOBALE `object_position`
        // (una per tutte le card della griglia): si passa come default, la chiave
        // salvata non cambia. Default 'auto' + 'cover' = la resa di sempre.
        $img_height = absint( $s['image_height'] ?? 0 );
        $obj_pos    = Olobuild_Tile_Utils::css_pos( $s, 'object_position' );
        // Un adattamento salvato VUOTO (o fuori elenco) non e' «nessun adattamento»,
        // e' «mai scelto»: senza questa guardia l'helper — che usa `??` e quindi
        // considera la stringa vuota un valore — non emetterebbe alcun object-fit e
        // l'immagine resterebbe deformata (`fill`, il valore iniziale del CSS).
        // Stessa guardia delle tile sorelle: overlaygrid:120-123, relatedposts:137-139.
        $fit_salvato = trim( (string) ( $s['image_fit'] ?? '' ) );
        $s_frame     = $s;
        $s_frame['image_fit'] = ( $fit_salvato !== '' ) ? $fit_salvato : 'cover';
        $img_frame  = Olobuild_Tile_Utils::image_frame( $s_frame, 'image', [
            'ratio' => 'auto',
            'fit'   => 'cover',
            'pos'   => $obj_pos,
        ] );

        // Raggio della foto: gli angoli alti li EREDITA dalla card (anche quello in hover e i
        // quattro angoli diversi, che lo scalare di prima appiattiva), i bassi restano vivi
        // perché sotto c'è il corpo. Con il testo sulla foto la card è solo foto: prende
        // tutti e quattro gli angoli — prima i due bassi restavano vivi e sporgevano.
        $css .= $sel . ' .olo-grid-media{position:relative;overflow:hidden;border-top-left-radius:inherit;border-top-right-radius:inherit;}';
        $css .= $sel . ' .olo-grid-card--ov .olo-grid-media{border-radius:inherit;}';
        if ( $img_frame['contenitore'] !== '' ) {
            $css .= $sel . ' .olo-grid-media{' . $img_frame['contenitore'] . '}';
        } elseif ( $img_height > 0 ) {
            $css .= $sel . ' .olo-grid-media{height:' . $img_height . 'px;}';
        }
        $css .= $sel . ' .olo-grid-img{width:100%;height:100%;' . $img_frame['immagine'] . 'display:block;transition:transform 0.5s cubic-bezier(.4,0,.2,1);}';
        // Con un'immagine (o un video) di hover, render_hover_wrap() infila un
        // <div class="olo-hover-wrap"> fra .olo-grid-media e l'<img>. Due conseguenze:
        // il wrapper ha altezza automatica, quindi il `height:100%` della foto non ha
        // più un riferimento e la cornice del contenitore perde presa; e la foto di
        // hover resta sul `object-fit:cover` cablato in frontend.css:1693, cioè non
        // segue ne' l'adattamento ne' il punto focale scelti per la principale — al
        // passaggio del mouse l'inquadratura salta. Stesso schema di
        // class-panel-tile.php:314-315. Il canvas non rende affatto lo scambio hover,
        // quindi qui non c'e' un gemello da allineare.
        $css .= $sel . ' .olo-grid-media .olo-hover-wrap{width:100%;height:100%;display:block;}';
        $css .= $sel . ' .olo-grid-media .olo-hover-media img,' . $sel . ' .olo-grid-media .olo-hover-media video{width:100%;height:100%;' . $img_frame['immagine'] . 'display:block;}';

        // Image zoom on hover
        if ( ! empty( $s['image_zoom'] ) ) {
            $css .= $sel . ' .olo-grid-card:hover .olo-grid-img{transform:scale(1.08);}';
        }

        // Image continuous animations
        $img_anim  = $s['image_animation'] ?? 'none';
        $img_speed = absint( $s['image_animation_speed'] ?? 3 );
        if ( $img_speed < 2 ) $img_speed = 2;

        if ( $img_anim && $img_anim !== 'none' ) {
            $anim_name = 'olo-grid-' . $img_anim;

            if ( $img_anim === 'ken-burns' ) {
                $css .= '@keyframes ' . $anim_name . '{0%{transform:scale(1) translate(0,0)}100%{transform:scale(1.15) translate(-2%,-2%)}}';
                $css .= $sel . ' .olo-grid-imganim--ken-burns{animation:' . $anim_name . ' ' . $img_speed . 's ease-in-out infinite alternate;}';
            } elseif ( $img_anim === 'pan-left' ) {
                $css .= '@keyframes ' . $anim_name . '{0%{transform:translateX(0) scale(1.15)}100%{transform:translateX(-10%) scale(1.15)}}';
                $css .= $sel . ' .olo-grid-imganim--pan-left{animation:' . $anim_name . ' ' . $img_speed . 's linear infinite alternate;}';
            } elseif ( $img_anim === 'pan-right' ) {
                $css .= '@keyframes ' . $anim_name . '{0%{transform:translateX(-10%) scale(1.15)}100%{transform:translateX(0) scale(1.15)}}';
                $css .= $sel . ' .olo-grid-imganim--pan-right{animation:' . $anim_name . ' ' . $img_speed . 's linear infinite alternate;}';
            } elseif ( $img_anim === 'pan-up' ) {
                $css .= '@keyframes ' . $anim_name . '{0%{transform:translateY(0) scale(1.15)}100%{transform:translateY(-10%) scale(1.15)}}';
                $css .= $sel . ' .olo-grid-imganim--pan-up{animation:' . $anim_name . ' ' . $img_speed . 's linear infinite alternate;}';
            } elseif ( $img_anim === 'pan-down' ) {
                $css .= '@keyframes ' . $anim_name . '{0%{transform:translateY(-10%) scale(1.15)}100%{transform:translateY(0) scale(1.15)}}';
                $css .= $sel . ' .olo-grid-imganim--pan-down{animation:' . $anim_name . ' ' . $img_speed . 's linear infinite alternate;}';
            } elseif ( $img_anim === 'pulse' ) {
                $css .= '@keyframes ' . $anim_name . '{0%,100%{transform:scale(1)}50%{transform:scale(1.05)}}';
                $css .= $sel . ' .olo-grid-imganim--pulse{animation:' . $anim_name . ' ' . $img_speed . 's ease-in-out infinite;}';
            } elseif ( $img_anim === 'float' ) {
                $css .= '@keyframes ' . $anim_name . '{0%,100%{transform:scale(1.06) translateY(0)}50%{transform:scale(1.06) translateY(-6px)}}';
                $css .= $sel . ' .olo-grid-imganim--float{animation:' . $anim_name . ' ' . $img_speed . 's ease-in-out infinite;}';
            } elseif ( $img_anim === 'rotate' ) {
                $css .= '@keyframes ' . $anim_name . '{from{transform:rotate(0deg) scale(1.3)}to{transform:rotate(360deg) scale(1.3)}}';
                $css .= $sel . ' .olo-grid-imganim--rotate{animation:' . $anim_name . ' ' . ( $img_speed * 4 ) . 's linear infinite;}';
            } elseif ( $img_anim === 'shimmer' ) {
                $css .= '@keyframes ' . $anim_name . '{0%,100%{filter:brightness(1)}50%{filter:brightness(1.2)}}';
                $css .= $sel . ' .olo-grid-imganim--shimmer{animation:' . $anim_name . ' ' . $img_speed . 's ease-in-out infinite;}';
            }
        }

        // Body padding
        if ( $card_style === 'minimal' ) {
            // Un quarto del lato ALTO: dividere la shorthand «16px 16px …» dava l'avviso PHP
            // «non-numeric value» (e funzionava solo perché la stringa comincia con un numero).
            $pad_top = Olobuild_Tile_Utils::spacing_sides( $s['tile_padding'] ?? $s['card_padding'] ?? 16, [], [ 16, 16, 16, 16 ] )['top'];
            $css .= $sel . ' .olo-grid-body{padding:' . max( 4, intval( $pad_top / 4 ) ) . 'px 0 0;}';
        } else {
            $css .= $sel . ' .olo-grid-body{padding:' . $padding . ';}';
        }

        // Icon
        $css .= $sel . ' .olo-grid-icon{font-size:1.5em;margin-bottom:8px;display:inline-flex;color:var(--olo-color-primary, #e1474f);}';

        // Title
        $title_size = absint( $s['title_size'] ?? 0 );
        $title_col  = $s['title_color'] ?? '';
        $css .= $sel . ' .olo-grid-title{margin:0 0 6px;line-height:1.3;font-weight:700;';
        if ( $title_size > 0 ) {
            $css .= 'font-size:' . $title_size . 'px;';
        } else {
            $css .= 'font-size:1.05em;';
        }
        if ( $title_col ) {
            $css .= 'color:' . esc_attr( $title_col ) . ';';
        }
        $css .= '}';

        // Content text
        $content_size = absint( $s['content_size'] ?? 0 );
        $content_col  = $s['content_color'] ?? '';
        $css .= $sel . ' .olo-grid-text{margin:0;line-height:1.55;';
        if ( $content_size > 0 ) {
            $css .= 'font-size:' . $content_size . 'px;';
        } else {
            $css .= 'font-size:0.9em;';
        }
        if ( $content_col ) {
            $css .= 'color:' . esc_attr( $content_col ) . ';';
        } else {
            $css .= 'color:var(--olo-color-text-muted, #666666);';
        }
        $css .= '}';

        // Badge
        $css .= $sel . ' .olo-grid-badge{position:absolute;top:10px;right:10px;z-index:3;padding:3px 10px;border-radius:4px;font-size:0.72em;font-weight:700;color:#fff;letter-spacing:0.3px;text-transform:uppercase;}';

        // Overlay on image
        if ( ! empty( $s['overlay_text'] ) ) {
            $ov_pos = $s['overlay_position'] ?? 'bottom';
            $css .= $sel . ' .olo-grid-overlay{position:absolute;left:0;right:0;z-index:2;padding:16px;}';
            $css .= $sel . ' .olo-grid-overlay .olo-grid-title{color:#fff;}';
            $css .= $sel . ' .olo-grid-overlay .olo-grid-text{color:rgba(255,255,255,0.85);}';

            if ( $ov_pos === 'bottom' ) {
                $css .= $sel . ' .olo-grid-overlay--bottom{bottom:0;background:linear-gradient(transparent,rgba(0,0,0,0.65));}';
            } elseif ( $ov_pos === 'top' ) {
                $css .= $sel . ' .olo-grid-overlay--top{top:0;background:linear-gradient(rgba(0,0,0,0.65),transparent);}';
            } elseif ( $ov_pos === 'center' ) {
                $css .= $sel . ' .olo-grid-overlay--center{top:0;bottom:0;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;background:rgba(0,0,0,0.45);opacity:0;transition:opacity 0.35s;}';
                $css .= $sel . ' .olo-grid-card:hover .olo-grid-overlay--center{opacity:1;}';
            }
        }

        // Equal height
        if ( ! empty( $s['equal_height'] ) ) {
            $css .= $sel . ' .olo-grid-card{display:flex;flex-direction:column;height:100%;}';
            $css .= $sel . ' .olo-grid-body{flex:1;}';
        }

        // Foto a lato del testo: la card diventa una riga (DOPO «Altezza uguale», che la mette
        // in colonna), la foto prende la larghezza scelta in % della card e almeno l'altezza del
        // testo; i suoi angoli sono quelli della card dal suo lato. Sulla card «Minimale», senza
        // fondo, la foto è una miniatura a sé e prende tutti e quattro gli angoli.
        $img_lato = $s['image_position'] ?? 'top';
        if ( in_array( $img_lato, [ 'left', 'right' ], true ) && empty( $s['overlay_text'] ) ) {
            $larghezza = max( 15, min( 70, absint( $s['image_width'] ?? 40 ) ?: 40 ) );
            $css .= $sel . ' .olo-grid-card--side{display:flex;flex-direction:' . ( 'left' === $img_lato ? 'row' : 'row-reverse' ) . ';align-items:center;}';
            $css .= $sel . ' .olo-grid-card--side .olo-grid-media{flex:0 0 ' . $larghezza . '%;max-width:' . $larghezza . '%;align-self:stretch;border-radius:0;border-top-' . $img_lato . '-radius:inherit;border-bottom-' . $img_lato . '-radius:inherit;}';
            $css .= $sel . ' .olo-grid-card--minimal.olo-grid-card--side .olo-grid-media{border-radius:inherit;}';
            $css .= $sel . ' .olo-grid-card--side .olo-grid-body{flex:1 1 auto;min-width:0;padding:' . $padding . ';}';
            $css .= $sel . ' .olo-grid-card--side .olo-grid-badge{position:static;display:inline-block;margin:0 0 .5em;}';
        }

        return $css;
    }

    /**
     * Parse items from array or legacy format.
     */
    private function parse_items( $raw ) {
        if ( is_array( $raw ) ) {
            $items = [];
            foreach ( $raw as $item ) {
                if ( is_array( $item ) && ! empty( $item['title'] ) ) {
                    $items[] = [
                        'title'       => $item['title'],
                        'content'     => $item['content'] ?? '',
                        'image'       => $item['image'] ?? '',
                        'hover_image' => $item['hover_image'] ?? '',
                        'hover_video' => $item['hover_video'] ?? '',
                        'tag'         => $item['tag'] ?? 'all',
                        'link'        => $item['link'] ?? '',
                        'link_target' => $item['link_target'] ?? false,
                        'badge'       => $item['badge'] ?? '',
                        'badge_color' => $item['badge_color'] ?? '',
                        'icon'        => $item['icon'] ?? '',
                    ];
                }
            }
            return $items;
        }
        return [];
    }
}
