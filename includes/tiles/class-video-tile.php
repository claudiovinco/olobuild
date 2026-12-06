<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Olobuild_Video_Tile extends Olobuild_Tile_Base {

    protected $type     = 'video';
    protected $name     = 'Video';
    protected $icon     = 'dashicons-video-alt3';
    protected $category = 'essential';
    protected $defaults = [
        'source_type'     => 'embed',
        'video_url'       => '',
        'file_url'        => '',
        'display_mode'    => '16:9',
        'cover_height'    => '500',
        'object_position' => 'center center',
        'facade'          => true,
        'autoplay'        => false,
        'muted'           => false,
        'loop'            => false,
        'controls'        => true,
        'start_time'      => '',
        'end_time'        => '',
        'poster_image'    => '',
        'privacy_mode'    => false,
        'show_play_icon'  => true,
        'play_icon_size'  => '80',
        'play_icon_color' => '#ffffff',
        'overlay_text'        => '',
        'overlay_color'       => 'var(--olo-color-dark, #000000)',
        'overlay_opacity'     => '0',
        'overlay_text_size'   => '32',
        'overlay_text_color'  => 'var(--olo-color-light, #ffffff)',
        'overlay_text_weight' => '700',
        'overlay_text_align'  => 'center',
        'overlay_text_valign' => 'center',
        'caption'             => '',
        'border_radius'       => 0,
        'shadow'              => 'none',
        // Legacy compat
        'aspect_ratio'            => '16:9',
        'cover_mode'              => false,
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
        $s = wp_parse_args( $settings, $this->defaults );

        // Legacy compat: migrate old fields
        if ( empty( $s['display_mode'] ) || $s['display_mode'] === '16:9' ) {
            if ( ! empty( $s['cover_mode'] ) ) {
                $s['display_mode'] = 'cover';
            } elseif ( ! empty( $s['aspect_ratio'] ) && $s['aspect_ratio'] !== '16:9' ) {
                $s['display_mode'] = $s['aspect_ratio'];
            }
        }

        // Border-radius: priorità al `style.border_radius` (tab Stile globale, gestita
        // da frontend-renderer sul tile wrapper esterno) per garantire coerenza visiva
        // tra wrapper e tile interno. Fallback al `border_radius` flat (tab Contenuto)
        // per backward-compat con template esistenti.
        $br_value = $s['style']['border_radius'] ?? null;
        if ( $br_value === null || $br_value === '' || $br_value === 0 || ( is_array( $br_value ) && ! array_filter( array_map( 'intval', $br_value ) ) ) ) {
            $br_value = $s['border_radius'] ?? 0;
        }
        $_br_css = $this->build_border_radius_css( $br_value );
        $_br_css_hover_css = Olobuild_Tile_Utils::radius_force_css( $s['style']['hover']['border_radius'] ?? $s['border_radius_hover'] ?? null );
        // `transform:translateZ(0)` crea un nuovo stacking context: in Chromium senza
        // questo, <iframe> e a volte <img> con position:absolute dentro un parent con
        // border-radius+overflow:hidden NON vengono clippati — il video resta squadrato
        // anche se il wrapper è arrotondato. Workaround standard cross-browser.
        $this->_vbr = $_br_css ? "border-radius:" . $_br_css . ";overflow:hidden;transform:translateZ(0);" : "";
        if ( $_br_css_hover_css !== '' ) {
            $this->_vbr .= 'transition:border-radius 400ms cubic-bezier(.4,0,.2,1);';
            // ensure overflow hidden + new stacking context so we can clip the video during the transition
            if ( ! $_br_css ) $this->_vbr .= 'overflow:hidden;transform:translateZ(0);';
        }
        // Stash hover css as instance prop so render_* funcs can emit a :hover rule
        $this->_vbr_hover_css = $_br_css_hover_css;
        // Per-instance uid so hover rules don't leak to other video tiles on the same page
        $this->_v_uid = 'olo-v-' . wp_unique_id();
        // Shadow on the video wrapper
        $shadow_val = Olobuild_Tile_Utils::shadow_value( $s, 'shadow' );
        if ( $shadow_val && $shadow_val !== 'none' ) {
            $this->_vbr .= 'box-shadow:' . $shadow_val . ';';
        }

        // Border system
        $v_uid = $this->_v_uid;
        $border_css        = $this->build_border_css( $s['border'] ?? [] );
        // Il riquadro del video è `.olo-video.{uid}`: la didascalia, sotto, porta la stessa classe uid (per
        // gli effetti testo) e prendeva anche bordo e raggio, che finivano attorno al video E alla didascalia.
        $border_hover_css  = $this->build_border_hover_css( ".olo-video.{$v_uid}", $s['border'] ?? [], $s['border_hover'] ?? [], intval( $s['border_hover_duration'] ?? 300 ) );
        $border_effect_css = $this->build_border_effect_css( ".olo-video.{$v_uid}", $s['border'] ?? [], $s );

        // L'utente si aspetta che il valore del raggio coincida con la curvatura del VIDEO
        // (= curvatura interna del bordo). In CSS standard `border-radius: X` produce
        // curvatura esterna X e interna max(0, X - border_width). Per ottenere curvatura
        // interna = X dobbiamo applicare al wrapper esterno X + border_width.
        $border_data = $this->parse_border( $s['border'] ?? [] );
        $bw_uniform  = 0;
        if ( $border_data
            && $border_data['top'] === $border_data['right']
            && $border_data['right'] === $border_data['bottom']
            && $border_data['bottom'] === $border_data['left'] ) {
            $bw_uniform = max( 0, intval( $border_data['top'] ) );
        }

        // Outer radius = inner radius + border-width (così la curvatura interna coincide).
        $outer_br_value = $br_value;
        if ( $bw_uniform > 0 ) {
            if ( is_array( $br_value ) ) {
                $outer_br_value = [
                    'tl' => intval( $br_value['tl'] ?? 0 ) + $bw_uniform,
                    'tr' => intval( $br_value['tr'] ?? 0 ) + $bw_uniform,
                    'br' => intval( $br_value['br'] ?? 0 ) + $bw_uniform,
                    'bl' => intval( $br_value['bl'] ?? 0 ) + $bw_uniform,
                ];
            } elseif ( is_numeric( $br_value ) && intval( $br_value ) > 0 ) {
                $outer_br_value = intval( $br_value ) + $bw_uniform;
            }
        }
        $outer_radius_css = $this->build_border_radius_css( $outer_br_value );
        $border_block = '';
        if ( $border_css || $border_hover_css || $border_effect_css || $outer_radius_css ) {
            $border_block = '<style>';
            $outer_rules = $border_css;
            if ( $outer_radius_css ) {
                $outer_rules .= 'border-radius:' . $outer_radius_css . ';';
            }
            if ( $outer_rules ) $border_block .= ".olo-video.{$v_uid}{{$outer_rules}}";
            $border_block .= $border_hover_css . $border_effect_css . '</style>';
        }

        $is_file = $s["source_type"] === 'file' || $this->is_direct_video( $s['video_url'] );
        // Un collegamento dinamico (il campo Video di un contenuto) può portare YouTube o Vimeo anche con la Sorgente
        // «File»: senza un file da riprodurre, quel link si mostra come embed.
        if ( $is_file && '' === $this->get_file_src( $s ) && preg_match( '~(youtube\.com|youtu\.be|vimeo\.com)/~i', (string) $s['video_url'] ) ) {
            $is_file = false;
        }
        $is_cover = $s['display_mode'] === 'cover';

        // Build hover CSS prefix scoped to this instance only
        $hover_prefix = '';
        if ( $_br_css_hover_css !== '' ) {
            // Cover applies radius to the outer wrapper (which also has .olo-video-cover);
            // embed/native apply to the inner <div> (first child of the wrapper).
            $u = $this->_v_uid;
            $hover_prefix = '<style>'
                          . '.' . $u . '.olo-video-cover:hover{border-radius:' . $_br_css_hover_css . ' !important}'
                          . '.olo-video.' . $u . ':not(.olo-video-cover):hover>div{border-radius:' . $_br_css_hover_css . ' !important}'
                          . '</style>';
        }

        if ( $is_cover ) {
            $body = $this->render_cover( $s, $is_file );
        } elseif ( $is_file ) {
            $body = $this->render_native( $s );
        } else {
            $body = $this->render_embed( $s );
        }

        // Text-effects scoped CSS + runtime script (per-instance via $this->_v_uid)
        $tfx_css = $this->tfx_css( $s, '.' . $this->_v_uid );
        $tfx_block = $tfx_css ? '<style>' . $tfx_css . '</style>' : '';
        ob_start(); $this->tfx_print_script(); $tfx_block .= ob_get_clean();

        // Anello di focus del pulsante play (facciata degli embed e play sopra i file).
        $con_play  = $is_file ? $this->play_su_file( $s ) : ! empty( $s['facade'] );
        $play_css  = $con_play ? '<style>.' . $this->_v_uid . ' .olo-video-play:focus-visible{outline:2px solid var(--olo-color-primary, #e1474f);outline-offset:-4px;}</style>' : '';

        return $hover_prefix . $body . $tfx_block . $border_block . $play_css;
    }

    // =========================================================================
    // Standard embed (YouTube / Vimeo iframe)
    // =========================================================================

    private function render_embed( $s ) {
        $embed_url    = $this->get_embed_url( $s );
        $padding      = $this->get_aspect_padding( $s['display_mode'] );
        $facade_on    = ! empty( $s['facade'] );
        $obj_pos      = $this->get_object_position( $s );

        // Video Facade: use poster_image if set, otherwise auto-detect YouTube/Vimeo thumbnail
        $poster_url = '';
        if ( $facade_on ) {
            if ( ! empty( $s['poster_image'] ) ) {
                $poster_url = $s['poster_image'];
            } else {
                $poster_url = $this->get_auto_thumbnail( $s['video_url'] ?? '' );
            }
        }
        $has_poster = $facade_on && ! empty( $poster_url ) && $embed_url;

        ob_start();
        ?>
        <div class="olo-video uk-responsive-width <?php echo esc_attr( $this->_v_uid ); ?>">
            <div style="position: relative; padding-bottom: <?php echo esc_attr( $padding ); ?>; overflow: hidden; <?php echo $this->_vbr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS built internally from build_border_radius_css() integer radii, Olobuild_Tile_Utils::shadow_value() and fixed literals ?>">
                <?php if ( $has_poster ) : ?>
                    <?php
                    $show_icon  = $s['show_play_icon'] !== false;
                    $uid        = 'olo-vp-' . wp_unique_id();
                    ?>
                    <div id="<?php echo esc_attr( $uid ); ?>" class="olo-video-play" role="button" tabindex="0" aria-label="<?php echo esc_attr__( 'Riproduci video', 'olobuild' ); ?>" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; cursor: pointer;" onkeydown="if(event.key==='Enter'||event.key===' '||event.key==='Spacebar'){event.preventDefault();this.click();}" onclick="(function(el){var p=el.parentNode;el.remove();var f=document.createElement('iframe');f.src='<?php echo esc_url( $embed_url . ( str_contains( $embed_url, '?' ) ? '&' : '?' ) . 'autoplay=1' ); ?>';f.style='position:absolute;top:0;left:0;width:100%;height:100%';f.frameBorder='0';f.allow='accelerometer;autoplay;clipboard-write;encrypted-media;gyroscope;picture-in-picture';f.allowFullscreen=true;f.setAttribute('data-olo-clic','1');p.appendChild(f)})(this)">
                        <img src="<?php echo esc_url( $poster_url ); ?>" alt="" style="width:100%;height:100%;object-fit:cover;object-position:<?php echo esc_attr( $obj_pos ); ?>;display:block;" loading="lazy" />
                        <?php if ( $show_icon ) : ?>
                        <div style="position:absolute;inset:0;display:flex;align-items:center;justify-content:center;">
                            <?php echo $this->play_icon_svg( $s ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG built by play_icon_svg() from fixed literals, absint() size and esc_attr()'d safe_color_css() colours ?>
                        </div>
                        <?php endif; ?>
                        <?php echo $this->avviso_consenso( $s ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup di avviso_consenso(): letterali fissi ed esc_html()/esc_attr(). ?>
                    </div>
                <?php elseif ( $embed_url ) : ?>
                    <iframe
                        src="<?php echo esc_url( $embed_url ); ?>"
                        title="<?php echo esc_attr__( 'Embedded video', 'olobuild' ); ?>"
                        style="position: absolute; top: 0; left: 0; width: 100%; height: 100%;"
                        frameborder="0"
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                        allowfullscreen
                        loading="lazy"
                    ></iframe>
                <?php else : ?>
                    <div style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: var(--olo-color-dark, #1F2937); display: flex; align-items: center; justify-content: center; color: var(--olo-color-text-muted, #9CA3AF);">
                        <?php echo esc_html__( 'Inserisci un URL video', 'olobuild' ); ?>
                    </div>
                <?php endif; ?>
                <?php echo $this->render_overlay_layers( $s ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- overlay HTML built internally with esc_attr()/esc_html()/safe_color_css()/absint() ?>
            </div>
        </div>
        <?php $this->render_caption( $s ); ?>
        <?php
        return ob_get_clean();
    }

    // =========================================================================
    // Native <video> (self-hosted file, aspect-ratio mode)
    // =========================================================================

    private function render_native( $s ) {
        $src     = $this->get_file_src( $s );
        $padding = $this->get_aspect_padding( $s['display_mode'] );
        $obj_pos = $this->get_object_position( $s );
        // Builder mode: niente autoplay (evita re-download a ogni patch del tile,
        // che con video grandi freezza visibilmente l'editing) e preload=metadata
        // (Chrome scarica solo i pochi KB iniziali, non l'intero file).
        $is_builder = ! empty( $s['_builder_mode'] );
        $autoplay = ! $is_builder && ! empty( $s['autoplay'] );
        $muted    = ! empty( $s['muted'] ) || $autoplay;
        $preload  = $is_builder ? 'metadata' : 'auto';

        ob_start();
        ?>
        <div class="olo-video uk-responsive-width <?php echo esc_attr( $this->_v_uid ); ?>">
            <div style="position: relative; padding-bottom: <?php echo esc_attr( $padding ); ?>; overflow: hidden; <?php echo $this->_vbr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS built internally from build_border_radius_css() integer radii, Olobuild_Tile_Utils::shadow_value() and fixed literals ?> background: var(--olo-color-dark, #1F2937);">
                <?php if ( $src ) : ?>
                    <video
                        style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; object-fit: cover; object-position: <?php echo esc_attr( $obj_pos ); ?>;"
                        preload="<?php echo esc_attr( $preload ); ?>"
                        <?php echo $autoplay ? 'autoplay' : ''; ?>
                        <?php echo $muted ? 'muted' : ''; ?>
                        <?php echo $this->loop_file_attr( $s ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- 'loop' or onended/ontimeupdate handlers built by loop_file_attr() from absint() integers and fixed literals ?>
                        <?php echo ( $is_builder || ! empty( $s['controls'] ) ) ? 'controls' : ''; ?>
                        <?php echo ! empty( $s['poster_image'] ) ? 'poster="' . esc_url( $s['poster_image'] ) . '"' : ''; ?>
                        playsinline
                    >
                        <source src="<?php echo esc_url( $src . $this->frammento_tempo( $s ) ); ?>" type="<?php echo esc_attr( $this->get_video_mime( $src ) ); ?>">
                    </video>
                    <?php echo $this->play_file_html( $s ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- button markup built by play_file_html() from fixed literals, esc_attr__() label and play_icon_svg() ?>
                <?php else : ?>
                    <div style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; color: var(--olo-color-text-muted, #9CA3AF);">
                        <?php echo esc_html__( 'Seleziona un file video', 'olobuild' ); ?>
                    </div>
                <?php endif; ?>
                <?php echo $this->render_overlay_layers( $s ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- overlay HTML built internally with esc_attr()/esc_html()/safe_color_css()/absint() ?>
            </div>
        </div>
        <?php $this->render_caption( $s ); ?>
        <?php
        return ob_get_clean();
    }

    // =========================================================================
    // Cover mode (fixed height, object-fit: cover, optional overlay)
    // =========================================================================

    private function render_cover( $s, $is_file ) {
        $height  = absint( $s['cover_height'] ) ?: 500;
        $src     = $is_file ? $this->get_file_src( $s ) : '';
        $embed   = ! $is_file ? $this->get_embed_url( $s ) : '';
        $obj_pos = $this->get_object_position( $s );

        $ov_opacity  = absint( $s['overlay_opacity'] );
        $ov_color    = $this->safe_color_css( $s['overlay_color'] );
        $has_overlay = $ov_opacity > 0 && $ov_color;

        // Video Facade: auto-detect thumbnail for cover mode too (only when facade enabled)
        $facade_on   = ! empty( $s['facade'] );
        $poster_url  = '';
        if ( $facade_on ) {
            $poster_url = ! empty( $s['poster_image'] ) ? $s['poster_image'] : $this->get_auto_thumbnail( $s['video_url'] ?? '' );
        }
        $has_poster  = $facade_on && ! empty( $poster_url );
        $show_icon   = $s['show_play_icon'] !== false;

        $is_builder = ! empty( $s['_builder_mode'] );
        $autoplay   = ! $is_builder && ! empty( $s['autoplay'] );
        $muted      = ! empty( $s['muted'] ) || $autoplay;
        $preload    = $is_builder ? 'metadata' : 'auto';

        ob_start();
        ?>
        <div class="olo-video olo-video-cover uk-position-relative uk-overflow-hidden <?php echo esc_attr( $this->_v_uid ); ?>" style="height: <?php echo (int) $height; ?>px; <?php echo $this->_vbr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS built internally from build_border_radius_css() integer radii, Olobuild_Tile_Utils::shadow_value() and fixed literals ?>">
            <?php
            // Con un file la copertina è l'Immagine poster, come nelle proporzioni fisse. Prima la
            // decideva la «facciata», che è un comando degli embed e coi file non si mostra più.
            if ( $src ) :
            ?>
                <video
                    class="uk-position-cover"
                    style="object-fit: cover; object-position: <?php echo esc_attr( $obj_pos ); ?>; width: 100%; height: 100%;"
                    preload="<?php echo esc_attr( $preload ); ?>"
                    <?php echo $autoplay ? 'autoplay' : ''; ?>
                    <?php echo $muted ? 'muted' : ''; ?>
                    <?php echo $this->loop_file_attr( $s ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- 'loop' or onended/ontimeupdate handlers built by loop_file_attr() from absint() integers and fixed literals ?>
                    <?php echo ( $is_builder || ! empty( $s['controls'] ) ) ? 'controls' : ''; ?>
                    <?php echo ! empty( $s['poster_image'] ) ? 'poster="' . esc_url( $s['poster_image'] ) . '"' : ''; ?>
                    playsinline
                >
                    <source src="<?php echo esc_url( $src . $this->frammento_tempo( $s ) ); ?>" type="<?php echo esc_attr( $this->get_video_mime( $src ) ); ?>">
                </video>
                <?php echo $this->play_file_html( $s ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- button markup built by play_file_html() from fixed literals, esc_attr__() label and play_icon_svg() ?>
            <?php elseif ( $embed ) : ?>
                <?php if ( $has_poster ) : ?>
                    <?php $uid = 'olo-vp-' . wp_unique_id(); ?>
                    <div id="<?php echo esc_attr( $uid ); ?>" class="olo-video-play" role="button" tabindex="0" aria-label="<?php echo esc_attr__( 'Riproduci video', 'olobuild' ); ?>" style="position:absolute;top:0;left:0;width:100%;height:100%;cursor:pointer;z-index:3;" onkeydown="if(event.key==='Enter'||event.key===' '||event.key==='Spacebar'){event.preventDefault();this.click();}" onclick="(function(el){var p=el.parentNode;el.remove();var f=document.createElement('iframe');f.src='<?php echo esc_url( $embed . ( str_contains( $embed, '?' ) ? '&' : '?' ) . 'autoplay=1' ); ?>';f.style='position:absolute;top:50%;left:50%;width:200%;height:200%;transform:translate(-50%,-50%);pointer-events:none';f.frameBorder='0';f.allow='accelerometer;autoplay;clipboard-write;encrypted-media;gyroscope;picture-in-picture';f.allowFullscreen=true;f.setAttribute('data-olo-clic','1');p.appendChild(f)})(this)">
                        <img src="<?php echo esc_url( $poster_url ); ?>" alt="" style="width:100%;height:100%;object-fit:cover;object-position:<?php echo esc_attr( $obj_pos ); ?>;display:block;" loading="lazy" />
                        <?php if ( $show_icon ) : ?>
                        <div style="position:absolute;inset:0;display:flex;align-items:center;justify-content:center;">
                            <?php echo $this->play_icon_svg( $s ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG built by play_icon_svg() from fixed literals, absint() size and esc_attr()'d safe_color_css() colours ?>
                        </div>
                        <?php endif; ?>
                        <?php echo $this->avviso_consenso( $s ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup di avviso_consenso(): letterali fissi ed esc_html()/esc_attr(). ?>
                    </div>
                <?php else : ?>
                    <iframe
                        src="<?php echo esc_url( $embed ); ?>"
                        title="<?php echo esc_attr__( 'Background video', 'olobuild' ); ?>"
                        style="position: absolute; top: 50%; left: 50%; width: 200%; height: 200%; transform: translate(-50%, -50%); pointer-events: none;"
                        frameborder="0"
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                        allowfullscreen
                        loading="lazy"
                    ></iframe>
                <?php endif; ?>
            <?php else : ?>
                <div style="width: 100%; height: 100%; background: var(--olo-color-dark, #1F2937); display: flex; align-items: center; justify-content: center; color: var(--olo-color-text-muted, #9CA3AF);">
                    <?php echo esc_html__( 'Seleziona una sorgente video', 'olobuild' ); ?>
                </div>
            <?php endif; ?>

            <?php echo $this->render_overlay_layers( $s ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- overlay HTML built internally with esc_attr()/esc_html()/safe_color_css()/absint() ?>
        </div>
        <?php $this->render_caption( $s ); ?>
        <?php
        return ob_get_clean();
    }

    // =========================================================================
    // Overlay layers (color + text) — funziona in TUTTI display_mode (embed/native/cover).
    // Estratto in v1.0.58 (fix UX: overlay_text era esposto in inspector ma renderizzato solo in cover).
    // =========================================================================
    private function render_overlay_layers( $s ) {
        $ov_opacity  = absint( $s['overlay_opacity'] ?? 0 );
        $ov_color    = $this->safe_color_css( $s['overlay_color'] ?? '' );
        $has_overlay = $ov_opacity > 0 && $ov_color;
        $has_text    = ! empty( $s['overlay_text'] );
        if ( ! $has_overlay && ! $has_text ) return '';

        ob_start();
        if ( $has_overlay ) {
            ?><div style="position:absolute;inset:0;background-color:<?php echo esc_attr( $ov_color ); ?>;opacity:<?php echo (float) ( $ov_opacity / 100 ); ?>;pointer-events:none;z-index:1;"></div><?php
        }
        if ( $has_text ) {
            $ov_size    = max( 8, absint( $s['overlay_text_size'] ?? 32 ) );
            $ov_t_color = $this->safe_color_css( $s['overlay_text_color'] ?? '' ) ?: 'var(--olo-color-light, #ffffff)';
            $ov_weight  = in_array( (string) ( $s['overlay_text_weight'] ?? '700' ), [ '300','400','500','600','700','800','900' ], true ) ? ( $s['overlay_text_weight'] ?? '700' ) : '700';
            $ov_align   = in_array( $s['overlay_text_align'] ?? 'center', [ 'left', 'center', 'right' ], true ) ? ( $s['overlay_text_align'] ?? 'center' ) : 'center';
            $ov_valign  = in_array( $s['overlay_text_valign'] ?? 'center', [ 'top', 'center', 'bottom' ], true ) ? ( $s['overlay_text_valign'] ?? 'center' ) : 'center';
            // Il blocco del testo si sposta davvero: prima stava sempre al centro del video e
            // «Sinistra»/«Destra» allineavano solo le righe dentro un blocco centrato.
            $ov_flex    = [ 'left' => 'flex-start', 'top' => 'flex-start', 'center' => 'center', 'right' => 'flex-end', 'bottom' => 'flex-end' ];
            $ov_text_style = sprintf(
                'text-align:%s;color:%s;padding:24px;max-width:800px;pointer-events:auto;font-size:%dpx;font-weight:%s;line-height:1.25;',
                esc_attr( $ov_align ), $ov_t_color, $ov_size, esc_attr( $ov_weight )
            );
            list( $ov_tfx_cls, $ov_tfx_data ) = $this->tfx_attrs( $s, 'overlay_text', wp_strip_all_tags( $s['overlay_text'] ) );
            ?><div style="position:absolute;inset:0;display:flex;align-items:<?php echo esc_attr( $ov_flex[ $ov_valign ] ); ?>;justify-content:<?php echo esc_attr( $ov_flex[ $ov_align ] ); ?>;z-index:2;pointer-events:none;"><div class="olo-video-overlay-text<?php echo $ov_tfx_cls; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- tfx_attrs() fragments are escaped internally (sanitize_html_class/esc_attr); style string built above via sprintf from esc_attr()'d enums, safe_color_css() colour and %d size; text esc_html()'d (nl2br only adds <br /> tags) ?>" style="<?php echo $ov_text_style; ?>"<?php echo $ov_tfx_data; ?>><?php echo nl2br( esc_html( wp_strip_all_tags( $s['overlay_text'] ) ) ); ?></div></div><?php
        }
        return ob_get_clean();
    }

    // =========================================================================
    // Helpers
    // =========================================================================

    /**
     * Auto-detect thumbnail URL for YouTube/Vimeo videos (Video Facade).
     * YouTube: predictable URL pattern. Vimeo: oEmbed API (cached).
     */
    /**
     * Con il banner dei cookie che blocca video e mappe, la copertina dice da dove arriva il video: il clic vale
     * come consenso a quel servizio (il banner lo riconosce da data-olo-clic) e il video parte subito.
     */
    private function avviso_consenso( $s ) {
        if ( ! class_exists( 'Olobuild_Cookie_Consent' ) ) {
            return '';
        }
        $cc = Olobuild_Cookie_Consent::get_options();
        if ( empty( $cc['enabled'] ) || empty( $cc['block_iframes'] ) ) {
            return '';
        }
        $vimeo = false !== stripos( (string) ( $s['video_url'] ?? '' ), 'vimeo.com' );
        return '<span class="olo-video-avviso" data-cc-servizio="' . ( $vimeo ? 'vimeo' : 'youtube' ) . '" style="position:absolute;left:0;right:0;bottom:0;padding:1.5em 1em .65em;font-size:12px;line-height:1.3;color:#fff;background:linear-gradient(transparent,rgba(0,0,0,.7));text-align:center;pointer-events:none">'
            /* translators: %s: YouTube o Vimeo */
            . esc_html( sprintf( __( 'Cliccando, il video si carica da %s', 'olobuild' ), $vimeo ? 'Vimeo' : 'YouTube' ) )
            . '</span>';
    }

    /**
     * La copertina presa da YouTube o Vimeo, copiata sul sito: il browser del visitatore non chiede niente ai server
     * di Google o di Vimeo prima del clic. Se la copia non riesce resta l'indirizzo originale.
     */
    private function copertina_locale( $remota, $nome ) {
        $up = wp_upload_dir();
        if ( ! empty( $up['error'] ) ) {
            return $remota;
        }
        $dir  = trailingslashit( $up['basedir'] ) . 'olobuild-cache/copertine-video';
        $file = $dir . '/' . sanitize_file_name( $nome ) . '.jpg';
        $url  = trailingslashit( $up['baseurl'] ) . 'olobuild-cache/copertine-video/' . rawurlencode( sanitize_file_name( $nome ) ) . '.jpg';
        if ( file_exists( $file ) && filesize( $file ) > 0 ) {
            return $url;
        }
        $r = wp_remote_get( $remota, [ 'timeout' => 6 ] );
        if ( is_wp_error( $r ) || 200 !== (int) wp_remote_retrieve_response_code( $r ) ) {
            return $remota;
        }
        $corpo = wp_remote_retrieve_body( $r );
        if ( strlen( $corpo ) < 500 || ! wp_mkdir_p( $dir ) ) {
            return $remota;
        }
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- copia della copertina nella cache dei caricamenti, come gli altri file di olobuild-cache.
        return false !== file_put_contents( $file, $corpo ) ? $url : $remota;
    }

    private function get_auto_thumbnail( $url ) {
        if ( empty( $url ) ) return '';

        // YouTube — try maxresdefault first, fallback to hqdefault (anche gli indirizzi /embed/, /shorts/, /live/)
        if ( preg_match( '/(?:youtube(?:-nocookie)?\.com\/(?:watch\?(?:.*&)?v=|embed\/|shorts\/|live\/)|youtu\.be\/)([a-zA-Z0-9_-]{6,})/', $url, $m ) ) {
            $video_id  = $m[1];
            $cache_key = 'olo_yt_copertina_' . $video_id;
            $cached    = get_transient( $cache_key );
            if ( $cached ) return $cached;

            // Check if maxresdefault exists (returns 404 for some videos)
            $maxres = 'https://img.youtube.com/vi/' . $video_id . '/maxresdefault.jpg';
            $check  = wp_remote_head( $maxres, [ 'timeout' => 3 ] );
            if ( ! is_wp_error( $check ) ) {
                $code = wp_remote_retrieve_response_code( $check );
                if ( $code === 200 ) {
                    $maxres = $this->copertina_locale( $maxres, 'yt-' . $video_id );
                    set_transient( $cache_key, $maxres, WEEK_IN_SECONDS );
                    return $maxres;
                }
            }

            // Fallback to hqdefault (always available)
            $hq = $this->copertina_locale( 'https://img.youtube.com/vi/' . $video_id . '/hqdefault.jpg', 'yt-' . $video_id );
            set_transient( $cache_key, $hq, WEEK_IN_SECONDS );
            return $hq;
        }

        // Vimeo — use oEmbed with transient cache (1 week)
        if ( preg_match( '/vimeo\.com\/(\d+)/', $url, $m ) ) {
            $cache_key = 'olo_vimeo_copertina_' . $m[1];
            $cached    = get_transient( $cache_key );
            if ( $cached ) return $cached;

            $resp = wp_remote_get( 'https://vimeo.com/api/oembed.json?url=' . urlencode( $url ), [ 'timeout' => 5 ] );
            if ( ! is_wp_error( $resp ) ) {
                $data = json_decode( wp_remote_retrieve_body( $resp ), true );
                if ( ! empty( $data['thumbnail_url'] ) ) {
                    $locale = $this->copertina_locale( $data['thumbnail_url'], 'vimeo-' . $m[1] );
                    set_transient( $cache_key, $locale, WEEK_IN_SECONDS );
                    return $locale;
                }
            }
        }

        return '';
    }

    private function get_aspect_padding( $mode ) {
        // 21:9 (lo chiede il preset «Cinema Wide»), 3:2, 4:5 e il verticale 9:16 si aggiungono ai
        // tre storici: prima ogni altro valore ricadeva in silenzio su 16:9.
        $map = [
            '21:9' => '42.8571%',
            '16:9' => '56.25%',
            '3:2'  => '66.6667%',
            '4:3'  => '75%',
            '1:1'  => '100%',
            '4:5'  => '125%',
            '9:16' => '177.7778%',
        ];
        return $map[ $mode ] ?? '56.25%';
    }

    /**
     * Il disegno del pulsante play, lo stesso sulla facciata degli embed e sopra i file.
     * Colore vuoto = il chiaro del tema, disco dello scuro del tema al 50% (prima bianco e
     * nero fissi). Colori nello style: un var() o un color-mix() negli attributi di
     * presentazione SVG non sono garantiti in ogni browser.
     */
    private function play_icon_svg( $s ) {
        $size  = absint( $s['play_icon_size'] ?? 80 ) ?: 80;
        $color = $this->safe_color_css( $s['play_icon_color'] ?? '' ) ?: 'var(--olo-color-light, #ffffff)';
        return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 80 80" aria-hidden="true" focusable="false">'
            . '<circle cx="40" cy="40" r="38" stroke-width="2" style="' . esc_attr( 'fill:color-mix(in srgb, var(--olo-color-dark, #000000) 50%, transparent);stroke:' . $color ) . '"/>'
            . '<polygon points="32,24 32,56 58,40" style="' . esc_attr( 'fill:' . $color ) . '"/>'
            . '</svg>';
    }

    /**
     * Con un file il pulsante play c'è se «Mostra icona play» è acceso e il video non parte da
     * solo. Prima il pulsante esisteva solo sulla facciata degli embed e le sue opzioni, con un
     * file, non facevano niente (e senza controlli né autoplay il file non si poteva avviare).
     */
    private function play_su_file( $s ) {
        return $s['show_play_icon'] !== false && empty( $s['autoplay'] );
    }

    private function play_file_html( $s ) {
        if ( ! $this->play_su_file( $s ) ) {
            return '';
        }
        // Niente && nello script in linea: WordPress lo trasformerebbe in &#038;.
        return '<button type="button" class="olo-video-play" aria-label="' . esc_attr__( 'Riproduci video', 'olobuild' ) . '"'
            . ' style="position:absolute;inset:0;z-index:3;display:flex;align-items:center;justify-content:center;width:100%;height:100%;padding:0;border:0;background:none;cursor:pointer;"'
            . ' onclick="var v=this.parentNode.querySelector(\'video\');if(v){var p=v.play();if(p){p.catch(function(){});}}this.remove();">'
            . $this->play_icon_svg( $s )
            . '</button>';
    }

    /**
     * Inizio e fine di un file in secondi interi; una Fine non oltre l'Inizio non vale.
     */
    private function tempi_file( $s ) {
        $start = absint( $s['start_time'] ?? 0 );
        $end   = absint( $s['end_time'] ?? 0 );
        if ( $end > 0 && $end <= $start ) {
            $end = 0;
        }
        return [ $start, $end ];
    }

    /**
     * Inizio e fine anche per i file, come frammento temporale dell'indirizzo (#t=inizio,fine):
     * prima valevano solo per YouTube e Vimeo, che li ricevono come parametri dell'embed.
     * Con «Ripeti» la fine NON va nel frammento: Chrome si ferma lì e il loop non riparte più.
     * Fine e ritorno all'Inizio li fa allora loop_file_attr().
     */
    private function frammento_tempo( $s ) {
        list( $start, $end ) = $this->tempi_file( $s );
        if ( ! empty( $s['loop'] ) ) {
            $end = 0;
        }
        if ( ! $start && ! $end ) {
            return '';
        }
        return '#t=' . $start . ( $end ? ',' . $end : '' );
    }

    /**
     * «Ripeti» su un file. Senza Inizio né Fine basta l'attributo loop. Con uno dei due il loop
     * nativo riparte da 0 (non dall'Inizio) e ignora la Fine: allora niente attributo loop, e il
     * ritorno all'Inizio lo fanno onended (fine del file) e ontimeupdate (Fine raggiunta; un
     * seek senza play, così una pausa resta pausa). Nei gestori in linea niente && < >:
     * WordPress li altera (wptexturize); Math.max fa da «>=». Solo interi absint() e letterali.
     */
    private function loop_file_attr( $s ) {
        if ( empty( $s['loop'] ) ) {
            return '';
        }
        list( $start, $end ) = $this->tempi_file( $s );
        if ( ! $start && ! $end ) {
            return 'loop';
        }
        $attr = 'onended="this.currentTime=' . $start . ';var p=this.play();if(p){p.catch(function(){});}"';
        if ( $end ) {
            $attr .= ' ontimeupdate="if(Math.max(this.currentTime,' . $end . ')==this.currentTime){this.currentTime=' . $start . ';}"';
        }
        return $attr;
    }

    /**
     * Punto focale (object-position) salvato come stringa CSS dal field 'object-position'.
     * Default 'center center' = comportamento storico (nessuna regressione sui template esistenti).
     */
    private function get_object_position( $s ) {
        $obj_pos = trim( (string) ( $s['object_position'] ?? 'center center' ) );
        if ( $obj_pos === '' ) {
            $obj_pos = 'center center';
        }
        return $obj_pos;
    }

    private function render_caption( $s ) {
        if ( ! empty( $s['caption'] ) ) {
            list( $tfx_caption_cls, $tfx_caption_data ) = $this->tfx_attrs( $s, 'caption', wp_strip_all_tags( $s['caption'] ) );
            // Wrap in a div with the per-instance class so scoped tfx CSS (`.olo-v-XXX …`) catches it
            // even when the caption sits OUTSIDE the cover wrapper.
            echo '<div class="' . esc_attr( $this->_v_uid ) . '">';
            echo '<p class="uk-text-center uk-text-small' . $tfx_caption_cls . '" style="padding: 8px 0; color: var(--olo-color-text-muted, #9CA3AF);"' . $tfx_caption_data . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- tfx_attrs() fragments are escaped internally (sanitize_html_class/esc_attr); the rest is a fixed literal
            echo esc_html( wp_strip_all_tags( $s['caption'] ) );
            echo '</p>';
            echo '</div>';
        }
    }

    private function get_file_src( $s ) {
        if ( ! empty( $s['file_url'] ) ) {
            return $s['file_url'];
        }
        if ( $this->is_direct_video( $s['video_url'] ) ) {
            return $s['video_url'];
        }
        return '';
    }

    private function is_direct_video( $url ) {
        if ( empty( $url ) ) return false;
        return (bool) preg_match( '/\.(mp4|m4v|mov|webm|ogv|ogg)(\?.*)?$/i', $url );
    }

    private function get_video_mime( $url ) {
        $ext = strtolower( pathinfo( wp_parse_url( $url, PHP_URL_PATH ), PATHINFO_EXTENSION ) );
        $map = [ 'mp4' => 'video/mp4', 'm4v' => 'video/mp4', 'mov' => 'video/mp4', 'webm' => 'video/webm', 'ogv' => 'video/ogg', 'ogg' => 'video/ogg' ];
        return $map[ $ext ] ?? 'video/mp4';
    }

    private function get_embed_url( $s ) {
        $url = $s['video_url'] ?? '';
        if ( empty( $url ) ) return '';

        $autoplay = ! empty( $s['autoplay'] );
        $muted    = ! empty( $s['muted'] ) || ! empty( $s['autoplay'] );
        $loop     = ! empty( $s['loop'] );
        $controls = isset( $s['controls'] ) ? (bool) $s['controls'] : true;
        $cover    = $s['display_mode'] === 'cover';

        // Start/end time
        $start = ! empty( $s['start_time'] ) ? absint( $s['start_time'] ) : 0;
        $end   = ! empty( $s['end_time'] )   ? absint( $s['end_time'] )   : 0;

        // YouTube
        // Anche gli indirizzi /shorts/, /embed/ e /live/ (come la copertina automatica).
        if ( preg_match( '/(?:youtube(?:-nocookie)?\.com\/(?:watch\?(?:.*&)?v=|embed\/|shorts\/|live\/)|youtu\.be\/)([a-zA-Z0-9_-]{6,})/', $url, $matches ) ) {
            $params = [];
            if ( $autoplay || $cover ) $params[] = 'autoplay=1';
            if ( $muted || $cover )    $params[] = 'mute=1';
            if ( $loop )               $params[] = 'loop=1&playlist=' . $matches[1];
            if ( ! $controls || $cover ) $params[] = 'controls=0';
            if ( $cover ) {
                $params[] = 'showinfo=0';
                $params[] = 'modestbranding=1';
                $params[] = 'rel=0';
            }
            if ( $start ) $params[] = 'start=' . $start;
            if ( $end )   $params[] = 'end=' . $end;
            $query  = ! empty( $params ) ? '?' . implode( '&', $params ) : '';
            $domain = ! empty( $s['privacy_mode'] ) ? 'www.youtube-nocookie.com' : 'www.youtube.com';
            return 'https://' . $domain . '/embed/' . $matches[1] . $query;
        }

        // Vimeo
        if ( preg_match( '/vimeo\.com\/(\d+)/', $url, $matches ) ) {
            $params = [];
            if ( $autoplay || $cover ) $params[] = 'autoplay=1';
            if ( $muted || $cover )    $params[] = 'muted=1';
            if ( $loop )               $params[] = 'loop=1';
            if ( ! $controls || $cover ) $params[] = 'controls=0';
            if ( $cover )              $params[] = 'background=1';
            $query = ! empty( $params ) ? '?' . implode( '&', $params ) : '';
            return 'https://player.vimeo.com/video/' . $matches[1] . $query;
        }

        return '';
    }
}
