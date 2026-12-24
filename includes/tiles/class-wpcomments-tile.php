<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Olobuild_Wpcomments_Tile extends Olobuild_Tile_Base {
    /** Impostazioni del render in corso, lette dalla funzione che disegna ogni commento. */
    private $_render_ctx = array();


    protected $type     = 'wpcomments';
    protected $name     = 'Commenti';
    protected $icon     = 'dashicons-admin-comments';
    protected $category = 'dynamic';
    protected $defaults = [
        'show_title'          => true,
        'title_text'          => 'Commenti',
        'title_tag'           => 'h3',
        'show_avatar'         => true,
        'avatar_size'         => '48',
        'show_date'           => true,
        'show_reply_link'     => true,
        'show_form'           => true,
        'comments_per_page'   => '10',
        'order'               => 'desc',
        'title_color'         => '',
        'text_color'          => '',
        'author_color'        => '',
        'date_color'          => '',
        'link_color'          => '',
        'form_background'     => '',
        'border_color'        => '',
        'avatar_border_radius' => '50',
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
            [ 'key' => 'show_title',      'type' => 'toggle',   'label' => 'Mostra titolo' ],
            [ 'key' => 'title_text',       'type' => 'text',     'label' => 'Testo titolo' ],
            [ 'key' => 'title_tag',        'type' => 'select',   'label' => 'Tag titolo' ],
            [ 'key' => 'show_avatar',      'type' => 'toggle',   'label' => 'Mostra avatar' ],
            [ 'key' => 'avatar_size',      'type' => 'range',    'label' => 'Dimensione avatar' ],
            [ 'key' => 'show_date',        'type' => 'toggle',   'label' => 'Mostra data' ],
            [ 'key' => 'show_reply_link',  'type' => 'toggle',   'label' => 'Link rispondi' ],
            [ 'key' => 'show_form',        'type' => 'toggle',   'label' => 'Mostra modulo' ],
            [ 'key' => 'comments_per_page','type' => 'range',    'label' => 'Commenti per pagina' ],
            [ 'key' => 'order',            'type' => 'select',   'label' => 'Ordine' ],
        ];
    }

    /**
     * Il testo del pulsante «Invia commento» sul suo sfondo. Senza Colore link lo sfondo è il
     * primario → il suo contrasto. Con Colore link lo sfondo è QUEL colore, e il contrasto del
     * primario non c'entra: su un tema a primario chiaro (contrasto scuro) un link scuro dava
     * testo scuro su scuro. Lì decide la luminanza (token risolti sul server da colore_hex);
     * un colore che non si risolve tiene il testo chiaro di sempre (era #fff fisso).
     */
    private function testo_pulsante( $fondo ) {
        $chiaro = 'var(--olo-color-light, #ffffff)';
        if ( '' === $fondo || preg_match( '/^var\(\s*--olo-color-primary\s*[,)]/', $fondo ) ) {
            return 'var(--olo-color-primary-contrast, #ffffff)';
        }
        $hex = preg_match( '/transparent|rgba\(|hsla\(|^#[0-9a-f]{8}$/i', $fondo ) ? '' : Olobuild_Tile_Utils::colore_hex( $fondo );
        if ( '' === $hex ) {
            return $chiaro;
        }
        $l = 0.0;
        foreach ( [ 1 => 0.2126, 3 => 0.7152, 5 => 0.0722 ] as $i => $k ) {
            $v  = hexdec( substr( $hex, $i, 2 ) ) / 255;
            $l += $k * ( $v <= 0.03928 ? $v / 12.92 : pow( ( $v + 0.055 ) / 1.055, 2.4 ) );
        }
        return $l < 0.18 ? $chiaro : 'var(--olo-color-dark, #1f2937)';
    }

    public function render( $settings ) {
        $s = wp_parse_args( $settings, $this->defaults );

        global $post;

        // Se non siamo su un post singolo o i commenti sono chiusi, non mostrare nulla
        if ( ! $post ) {
            return '';
        }

        // Commenti chiusi e nessun commento: niente da mostrare. get_comments_number()
        // restituisce di norma una STRINGA ('0', da comment_count): il confronto stretto
        // con l'intero 0 non era mai vero e la tile mostrava «Commenti (0)» e «Nessun
        // commento ancora.» su pagine dove non si può commentare. Nel canvas del builder
        // (le pagine hanno i commenti chiusi di serie) la tile resta visibile, con un
        // avviso: sparire del tutto sembrerebbe un guasto.
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- sola lettura del flag di routing dell'iframe del builder; nessuna modifica di stato.
        $in_canvas     = ! empty( $s['_builder_mode'] ) || ! empty( $_GET['olo_builder_iframe'] );
        $avviso_chiusi = '';
        if ( ! comments_open( $post->ID ) ) {
            if ( 0 === (int) get_comments_number( $post->ID ) ) {
                if ( ! $in_canvas ) {
                    return '';
                }
                $avviso_chiusi = olobuild_t( 'Commenti chiusi su questa pagina: sul sito la tile non compare.' );
            }
        }

        $uid = 'olo-wpc-' . wp_rand( 10000, 99999 );

        // Sanitize settings
        $allowed_tags = [ 'h2', 'h3', 'h4', 'h5' ];
        $title_tag    = in_array( $s['title_tag'], $allowed_tags, true ) ? $s['title_tag'] : 'h3';
        $title_text   = esc_html( $s['title_text'] ?: olobuild_t( 'Commenti' ) );
        $show_title   = ! empty( $s['show_title'] );
        $show_avatar  = ! empty( $s['show_avatar'] );
        $avatar_size  = max( 24, min( 96, absint( $s['avatar_size'] ) ) );
        $avatar_radius = max( 0, min( 50, Olobuild_Tile_Utils::radius_int( $s['avatar_border_radius'] ) ) );
        $show_date    = ! empty( $s['show_date'] );
        $show_reply   = ! empty( $s['show_reply_link'] );
        $show_form    = ! empty( $s['show_form'] );
        $per_page     = max( 1, min( 100, absint( $s['comments_per_page'] ) ) );
        $order        = $s['order'] === 'asc' ? 'asc' : 'desc';

        // Colors
        $title_color  = $this->safe_color_css( $s['title_color'] );
        $text_color   = $this->safe_color_css( $s['text_color'] );
        $author_color = $this->safe_color_css( $s['author_color'] );
        $date_color   = $this->safe_color_css( $s['date_color'] );
        $link_color   = $this->safe_color_css( $s['link_color'] );
        $form_bg      = $this->safe_color_css( $s['form_background'] );
        $border_color = Olobuild_Tile_Utils::border_color( $s['border_color'] ?? null, 'var(--olo-color-border, #e5e7eb)' );

        // Get comments
        $comments = get_comments( [
            'post_id' => $post->ID,
            'status'  => 'approve',
            'order'   => $order,
            'number'  => $per_page,
        ] );

        $count = get_comments_number( $post->ID );

        // Store tile settings for the callback
        $this->_render_ctx = compact(
            'show_avatar', 'avatar_size', 'avatar_radius', 'show_date',
            'show_reply', 'text_color', 'author_color', 'date_color',
            'link_color', 'border_color', 'uid'
        );

        ob_start();
        ?>
        <?php // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- inline CSS below is built exclusively from values sanitized above (safe_color_css/absint clamps/generated uid). ?>
        <style>
            .<?php echo $uid; ?> .olo-comment {
                padding: 16px 0;
                border-bottom: 1px solid <?php echo $border_color; ?>;
            }
            .<?php echo $uid; ?> .olo-comment:last-child {
                border-bottom: none;
            }
            .<?php echo $uid; ?> .olo-comment-body {
                display: flex;
                gap: 12px;
            }
            .<?php echo $uid; ?> .olo-comment-avatar img {
                border-radius: <?php echo (int) $avatar_radius; ?>%;
                display: block;
            }
            <?php // Raggio avatar in hover: stessa unità del base (%). ?>
            <?php echo Olobuild_Tile_Utils::radius_hover_rules( ".{$uid} .olo-comment-avatar img", $s, 'avatar_border_radius_hover', '', '', '%' ); ?>
            .<?php echo $uid; ?> .olo-comment-meta {
                display: flex;
                align-items: center;
                gap: 8px;
                margin-bottom: 4px;
            }
            .<?php echo $uid; ?> .olo-comment-author {
                font-weight: 600;
                font-size: 0.9em;
                <?php if ( $author_color ) : ?>color: <?php echo $author_color; ?>;<?php endif; ?>
            }
            .<?php echo $uid; ?> .olo-comment-date {
                font-size: 0.8em;
                <?php if ( $date_color ) : ?>color: <?php echo $date_color; ?>;<?php else : ?>color: var(--olo-color-text-muted, #888888);<?php endif; ?>
            }
            .<?php echo $uid; ?> .olo-comment-content {
                font-size: 0.9em;
                line-height: 1.6;
                <?php if ( $text_color ) : ?>color: <?php echo $text_color; ?>;<?php endif; ?>
            }
            .<?php echo $uid; ?> .olo-comment-content p {
                margin: 0 0 8px 0;
            }
            .<?php echo $uid; ?> .olo-comment-content p:last-child {
                margin-bottom: 0;
            }
            .<?php echo $uid; ?> .olo-comment-reply a {
                font-size: 0.8em;
                text-decoration: none;
                <?php if ( $link_color ) : ?>color: <?php echo $link_color; ?>;<?php endif; ?>
            }
            .<?php echo $uid; ?> .olo-comment-reply a:hover {
                text-decoration: underline;
            }
            .<?php echo $uid; ?> .children {
                margin-left: 40px;
                list-style: none;
                padding: 0;
            }
            .<?php echo $uid; ?> .olo-comments-list {
                list-style: none;
                padding: 0;
                margin: 0;
            }
            <?php if ( $show_form ) : ?>
            .<?php echo $uid; ?> .olo-comment-form-wrap {
                margin-top: 24px;
                padding: 16px;
                border-radius: 6px;
                <?php if ( $form_bg ) : ?>background: <?php echo $form_bg; ?>;<?php endif; ?>
                <?php if ( $border_color ) : ?><?php echo esc_attr( Olobuild_Tile_Utils::border_css( $s['border_color'] ?? null, [ 'width' => 1, 'color' => $border_color ] ) ); ?><?php endif; ?>
            }
            .<?php echo $uid; ?> .olo-comment-form-wrap .comment-form label {
                display: block;
                font-size: 0.85em;
                margin-bottom: 4px;
                font-weight: 500;
            }
            .<?php echo $uid; ?> .olo-comment-form-wrap .comment-form input[type="text"],
            .<?php echo $uid; ?> .olo-comment-form-wrap .comment-form input[type="email"],
            .<?php echo $uid; ?> .olo-comment-form-wrap .comment-form input[type="url"],
            .<?php echo $uid; ?> .olo-comment-form-wrap .comment-form textarea {
                width: 100%;
                padding: 8px 12px;
                <?php echo esc_attr( Olobuild_Tile_Utils::border_css( $s['border_color'] ?? null, [ 'width' => 1, 'color' => $border_color ] ) ); ?>
                border-radius: 4px;
                font-size: 0.9em;
                box-sizing: border-box;
                margin-bottom: 12px;
            }
            .<?php echo $uid; ?> .olo-comment-form-wrap .comment-form .form-submit input {
                padding: 8px 20px;
                border: none;
                border-radius: 4px;
                cursor: pointer;
                font-size: 0.9em;
                font-weight: 500;
                <?php // Testo del pulsante leggibile sul SUO sfondo: contrasto del primario di serie, luminanza con Colore link (era #fff fisso). ?>
                <?php if ( $link_color ) : ?>background: <?php echo $link_color; ?>;<?php else : ?>background: var(--olo-color-primary, #e1474f);<?php endif; ?>
                color: <?php echo $this->testo_pulsante( $link_color ); ?>;
            }
            <?php endif; ?>
            .<?php echo $uid; ?> .olo-comment-reply a:focus-visible,
            .<?php echo $uid; ?> .olo-comment-form-wrap .comment-form .form-submit input:focus-visible {
                outline: none;
                box-shadow: 0 0 0 3px color-mix(in srgb, var(--olo-color-primary, #e1474f) 30%, transparent);
            }
        </style>
        <?php // phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped ?>

        <div class="olo-wpcomments <?php echo esc_attr( $uid ); ?>">
        <?php
        if ( '' !== $avviso_chiusi ) {
            echo '<p class="olo-wpc-avviso" style="font-size:0.8em;opacity:0.7;margin:0 0 .5rem">' . esc_html( $avviso_chiusi ) . '</p>';
        }
        // Title
        if ( $show_title ) {
            $title_style = $title_color ? ' style="color:' . $title_color . '"' : '';
            echo '<' . $title_tag . ' class="olo-comments-title"' . $title_style . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- tag whitelisted via in_array() above, inline color sanitized via safe_color_css()
            echo $title_text . ' (' . absint( $count ) . ')'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $title_text escaped via esc_html() above
            echo '</' . $title_tag . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- tag whitelisted via in_array() above
        }

        // Comment list
        if ( ! empty( $comments ) ) {
            echo '<ol class="olo-comments-list">';
            wp_list_comments( [
                'callback'    => [ $this, 'comment_callback' ],
                'end-callback' => [ $this, 'comment_end_callback' ],
                'style'       => 'ol',
                'max_depth'   => 5,
                'per_page'    => $per_page,
                'reverse_top_level' => ( $order === 'desc' ),
            ], $comments );
            echo '</ol>';
        } else {
            echo '<p style="font-size:0.9em;opacity:0.7">' . esc_html( olobuild_t( 'Nessun commento ancora.' ) ) . '</p>';
        }

        // Comment form
        if ( $show_form ) {
            if ( comments_open( $post->ID ) ) {
                echo '<div class="olo-comment-form-wrap">';
                comment_form( [
                    'title_reply'         => olobuild_t( 'Lascia un commento' ),
                    'title_reply_to'      => olobuild_t( 'Rispondi a %s' ),
                    'cancel_reply_link'   => olobuild_t( 'Annulla risposta' ),
                    'label_submit'        => olobuild_t( 'Invia commento' ),
                    'comment_notes_before' => '',
                    'comment_notes_after'  => '',
                ], $post->ID );
                echo '</div>';
            }
        }
        ?>
        </div>
        <?php
                // Border system
        $border_css        = $this->build_border_css( $s['border'] ?? [] );
        $border_hover_css  = $this->build_border_hover_css( ".{$uid}", $s['border'] ?? [], $s['border_hover'] ?? [], intval( $s['border_hover_duration'] ?? 300 ) );
        $border_effect_css = $this->build_border_effect_css( ".{$uid}", $s['border'] ?? [], $s );
        if ( $border_css || $border_hover_css || $border_effect_css ) {
            echo '<style>';
            if ( $border_css ) echo ".{$uid}{{$border_css}}"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS built by Olobuild_Tile_Base::build_border_css() from sanitized values (intval/safe color whitelist)
            echo $border_hover_css . $border_effect_css . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS built by Olobuild_Tile_Base border helpers from sanitized values
        }
        return ob_get_clean();
    }

    /**
     * Custom comment callback for wp_list_comments
     */
    public function comment_callback( $comment, $args, $depth ) {
        $ctx = $this->_render_ctx;

        $tag = ( $args['style'] === 'div' ) ? 'div' : 'li';
        ?>
        <<?php echo tag_escape( $tag ); ?> id="comment-<?php comment_ID(); ?>" <?php comment_class( 'olo-comment' ); ?>>
            <div class="olo-comment-body">
                <?php if ( $ctx['show_avatar'] ) : ?>
                <div class="olo-comment-avatar">
                    <?php echo get_avatar( $comment, $ctx['avatar_size'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_avatar() returns escaped img HTML built by WordPress core ?>
                </div>
                <?php endif; ?>
                <div class="olo-comment-content-wrap" style="flex:1;min-width:0">
                    <div class="olo-comment-meta">
                        <span class="olo-comment-author"><?php echo esc_html( get_comment_author( $comment ) ); ?></span>
                        <?php if ( $ctx['show_date'] ) : ?>
                        <span class="olo-comment-date">
                            <time datetime="<?php echo esc_attr( get_comment_date( 'c', $comment ) ); ?>">
                                <?php echo esc_html( get_comment_date( '', $comment ) ); ?>
                            </time>
                        </span>
                        <?php endif; ?>
                    </div>

                    <div class="olo-comment-content">
                        <?php
                        if ( '0' === (string) $comment->comment_approved ) {
                            echo '<em>' . esc_html( olobuild_t( 'Il commento è in attesa di moderazione.' ) ) . '</em>';
                        } else {
                            comment_text( $comment );
                        }
                        ?>
                    </div>

                    <?php if ( $ctx['show_reply'] ) : ?>
                    <div class="olo-comment-reply">
                        <?php
                        comment_reply_link( array_merge( $args, [
                            'reply_text' => olobuild_t( 'Rispondi' ),
                            'depth'      => $depth,
                            'max_depth'  => $args['max_depth'],
                        ] ), $comment );
                        ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php
    }

    /**
     * End callback for wp_list_comments
     */
    public function comment_end_callback( $comment, $args, $depth ) {
        $tag = ( $args['style'] === 'div' ) ? 'div' : 'li';
        echo '</' . tag_escape( $tag ) . '>';
    }
}
