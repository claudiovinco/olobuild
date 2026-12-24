<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Olobuild_Audio_Tile extends Olobuild_Tile_Base {
    /** Classe della singola tile (la riempie render()). */
    private $_audio_uid = null;


    protected $type     = 'audio';
    protected $name     = 'Audio';
    protected $icon     = 'dashicons-format-audio';
    protected $category = 'media';
    protected $defaults = [
        'source_type'    => 'file',
        'file_url'       => '',
        'audio_url'      => '',
        'autoplay'       => false,
        'loop'           => false,
        'muted'          => false,
        'show_controls'  => true,
        'player_style'   => 'default',
        'accent_color'   => '',
        'bg_color'       => '',
        'text_color'     => '',
        'border_radius'  => '8',
        'title'          => '',
        'artist'         => '',
        'cover_image'             => '',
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
            [ 'key' => 'source_type',    'type' => 'select', 'label' => 'Source', 'options' => [
                'file' => 'File', 'url' => 'URL',
            ]],
            [ 'key' => 'file_url',       'type' => 'media',  'label' => 'Audio File' ],
            [ 'key' => 'audio_url',      'type' => 'text',   'label' => 'Audio URL' ],
            [ 'key' => 'autoplay',       'type' => 'toggle', 'label' => 'Autoplay' ],
            [ 'key' => 'loop',           'type' => 'toggle', 'label' => 'Loop' ],
            [ 'key' => 'muted',          'type' => 'toggle', 'label' => 'Muted' ],
            [ 'key' => 'show_controls',  'type' => 'toggle', 'label' => 'Show Controls' ],
            [ 'key' => 'player_style',   'type' => 'select', 'label' => 'Player Style', 'options' => [
                'default' => 'Default', 'minimal' => 'Minimal', 'custom' => 'Custom',
            ]],
            [ 'key' => 'accent_color',   'type' => 'color',  'label' => 'Accent Color' ],
            [ 'key' => 'bg_color',       'type' => 'color',  'label' => 'Background' ],
            [ 'key' => 'text_color',     'type' => 'color',  'label' => 'Text Color' ],
            [ 'key' => 'border_radius',  'type' => 'range',  'label' => 'Border Radius' ],
            [ 'key' => 'title',          'type' => 'text',   'label' => 'Title' ],
            [ 'key' => 'artist',         'type' => 'text',   'label' => 'Artist' ],
            [ 'key' => 'cover_image',    'type' => 'image',  'label' => 'Cover Image' ],
        ];
    }

    public function render( $settings ) {
        $s = wp_parse_args( $settings, $this->defaults );
        $this->_audio_uid = 'olo-audio-' . wp_unique_id();

        $src = '';
        if ( $s['source_type'] === 'url' ) {
            $src = trim( $s['audio_url'] );
        } else {
            $src = trim( $s['file_url'] );
        }

        $style = $s['player_style'] ?: 'default';

        if ( $style === 'minimal' ) {
            $html = $this->render_minimal( $s, $src );
        } elseif ( $style === 'custom' ) {
            $html = $this->render_custom( $s, $src );
        } else {
            $html = $this->render_default( $s, $src );
        }

        $tfx_css = $this->tfx_css( $s, '.olo-audio' );
        if ( $tfx_css ) {
            $html .= '<style>' . $tfx_css . '</style>';
            ob_start(); $this->tfx_print_script(); $html .= ob_get_clean();
        }
        // La copertina, ora in tutti e tre i player: una regola sola per il riquadro (le misure
        // cambiano col player e stanno sul tag).
        $a_uid = $this->_audio_uid;
        if ( $this->cover_url( $s ) ) {
            $html .= '<style>#' . $a_uid . ' .olo-audio-cover{flex-shrink:0;border-radius:8px;overflow:hidden}</style>';
        }
        // Border system
        $border_css        = $this->build_border_css( $s['border'] ?? [] );
        $border_hover_css  = $this->build_border_hover_css( "#{$a_uid}", $s['border'] ?? [], $s['border_hover'] ?? [], intval( $s['border_hover_duration'] ?? 300 ) );
        $border_effect_css = $this->build_border_effect_css( "#{$a_uid}", $s['border'] ?? [], $s );
        if ( $border_css || $border_hover_css || $border_effect_css ) {
            $html .= '<style>';
            if ( $border_css ) $html .= "#{$a_uid}{{$border_css}}";
            $html .= $border_hover_css . $border_effect_css . '</style>';
        }
        return $html;
    }

    // =========================================================================
    // Default: standard HTML5 <audio> with styling wrapper
    // =========================================================================

    private function render_default( $s, $src ) {
        $bg_color     = $this->safe_color_css( $s['bg_color'] ) ?: 'var(--olo-color-muted, #F3F4F6)';
        $radius       = Olobuild_Tile_Utils::border_radius( $s['border_radius'] ?? 0 );
        $radius_hover_css = Olobuild_Tile_Utils::radius_force_css( $s['border_radius_hover'] ?? null );
        $accent       = $this->safe_color_css( $s['accent_color'] );
        $text_color   = $this->safe_color_css( $s['text_color'] ) ?: 'var(--olo-color-text, #374151)';

        $uid = $this->_audio_uid ?? ( 'olo-audio-' . wp_unique_id() );
        // La copertina c'era solo nel Personalizzato: qui sta accanto a titolo e artista.
        $cover = $this->cover_url( $s );

        ob_start();
        ?>
        <?php if ( $radius_hover_css !== '' ) : ?>
        <style>#<?php echo esc_attr( $uid ); ?>{transition:border-radius 400ms cubic-bezier(.4,0,.2,1)}#<?php echo esc_attr( $uid ); ?>:hover{border-radius:<?php echo $radius_hover_css; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- integer px list from Olobuild_Tile_Utils::radius_force_css() (absint-built) ?> !important}</style>
        <?php endif; ?>
        <div id="<?php echo esc_attr( $uid ); ?>" class="olo-audio olo-audio-default" style="background:<?php echo $bg_color; ?>;border-radius:<?php echo $radius; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- colour from the safe_color_css() whitelist (may be a var() token, not esc_attr-safe inside style attr), radius integer px from Olobuild_Tile_Utils::border_radius() ?>;padding:16px;">
            <?php if ( ! empty( $s['title'] ) || ! empty( $s['artist'] ) || $cover ) : ?>
            <div style="display:flex;align-items:center;gap:.75em;margin-bottom:8px;<?php echo 'color:' . $text_color . ';'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- colour from the safe_color_css() whitelist (may be a var() token, not esc_attr-safe inside style attr) ?>">
                <?php if ( $cover ) : ?>
                <div class="olo-audio-cover" style="width:48px;height:48px;">
                    <img src="<?php echo esc_url( $cover ); ?>" alt="" style="width:100%;height:100%;object-fit:cover;display:block;" loading="lazy" />
                </div>
                <?php endif; ?>
                <div style="flex:1;min-width:0;">
                <?php if ( ! empty( $s['title'] ) ) : ?>
                    <?php list( $at_cls, $at_data ) = $this->tfx_attrs( $s, 'title', $s['title'] ); ?>
                    <div class="olo-audio-title<?php echo $at_cls; ?>" style="font-weight:600;font-size:14px;"<?php echo $at_data; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- tfx_attrs() fragments are escaped internally by Olobuild_Text_Effects (sanitize_html_class/esc_attr); title escaped inline ?>><?php echo esc_html( $s['title'] ); ?></div>
                <?php endif; ?>
                <?php if ( ! empty( $s['artist'] ) ) : ?>
                    <div style="font-size:12px;opacity:0.7;"><?php echo esc_html( $s['artist'] ); ?></div>
                <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <?php if ( ! empty( $src ) ) : ?>
            <audio
                <?php if ( ! empty( $s['show_controls'] ) || ! empty( $s['autoplay'] ) ) echo 'controls'; // WCAG 1.4.2: con autoplay garantisci sempre un meccanismo di stop accessibile (controlli nativi). ?>
                <?php if ( ! empty( $s['autoplay'] ) ) echo 'autoplay'; ?>
                <?php if ( ! empty( $s['loop'] ) ) echo 'loop'; ?>
                <?php if ( ! empty( $s['muted'] ) ) echo 'muted'; ?>
                preload="metadata"
                style="width:100%;display:block;"
            >
                <source src="<?php echo esc_url( $src ); ?>" type="<?php echo esc_attr( $this->get_audio_mime( $src ) ); ?>">
            </audio>
            <?php else : ?>
            <div style="color:<?php echo $text_color; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- colour from the safe_color_css() whitelist (may be a var() token, not esc_attr-safe inside style attr) ?>;opacity:0.5;font-size:13px;text-align:center;padding:12px 0;">
                <?php echo esc_html( olobuild_t( 'Seleziona un file audio' ) ); ?>
            </div>
            <?php endif; ?>
        </div>
        <?php
        if ( $accent ) :
        ?>
        <style>
            #<?php echo esc_attr( $uid ); ?> audio::-webkit-media-controls-play-button { color: <?php echo $accent; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- colour from the safe_color_css() whitelist (inline CSS, not esc_attr-safe) ?>; }
        </style>
        <?php
        endif;

        return ob_get_clean();
    }

    // =========================================================================
    // Minimal: play/pause button + progress bar
    // =========================================================================

    private function render_minimal( $s, $src ) {
        $bg_color   = $this->safe_color_css( $s['bg_color'] ) ?: 'var(--olo-color-muted, #F3F4F6)';
        $text_color = $this->safe_color_css( $s['text_color'] ) ?: 'var(--olo-color-text, #374151)';
        $accent     = $this->safe_color_css( $s['accent_color'] ) ?: 'var(--olo-color-primary, #e1474f)';
        $radius     = Olobuild_Tile_Utils::border_radius( $s['border_radius'] ?? 0 );
        $radius_hover_css = Olobuild_Tile_Utils::radius_force_css( $s['border_radius_hover'] ?? null );

        $uid = $this->_audio_uid ?? ( 'olo-audio-' . wp_unique_id() );
        // Titolo, artista e copertina erano ignorati qui; «Mostra controlli» valeva solo nel Predefinito.
        $cover     = $this->cover_url( $s );
        $show_ctrl = $this->mostra_controlli( $s );
        $has_info  = ! empty( $s['title'] ) || ! empty( $s['artist'] );

        ob_start();
        ?>
        <?php if ( $radius_hover_css !== '' ) : ?>
        <style>#<?php echo esc_attr( $uid ); ?>{transition:border-radius 400ms cubic-bezier(.4,0,.2,1)}#<?php echo esc_attr( $uid ); ?>:hover{border-radius:<?php echo $radius_hover_css; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- integer px list from Olobuild_Tile_Utils::radius_force_css() (absint-built) ?> !important}</style>
        <?php endif; ?>
        <div id="<?php echo esc_attr( $uid ); ?>" class="olo-audio olo-audio-minimal" style="background:<?php echo $bg_color; ?>;border-radius:<?php echo $radius; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- colour from the safe_color_css() whitelist (may be a var() token, not esc_attr-safe inside style attr), radius integer px from Olobuild_Tile_Utils::border_radius() ?>;padding:12px 16px;display:flex;align-items:center;gap:12px;">
            <?php if ( $cover ) : ?>
            <div class="olo-audio-cover" style="width:40px;height:40px;">
                <img src="<?php echo esc_url( $cover ); ?>" alt="" style="width:100%;height:100%;object-fit:cover;display:block;" loading="lazy" />
            </div>
            <?php endif; ?>
            <?php if ( $show_ctrl ) : ?>
            <button type="button" class="olo-audio-playbtn" aria-label="<?php echo esc_attr__( 'Riproduci', 'olobuild' ); ?>" style="background:none;border:none;cursor:pointer;padding:0;flex-shrink:0;width:32px;height:32px;display:flex;align-items:center;justify-content:center;">
                <svg class="olo-audio-icon-play" aria-hidden="true" focusable="false" width="24" height="24" viewBox="0 0 24 24"><polygon points="6,4 6,20 20,12" fill="<?php echo esc_attr( $accent ); ?>"/></svg>
                <svg class="olo-audio-icon-pause" aria-hidden="true" focusable="false" width="24" height="24" viewBox="0 0 24 24" style="display:none;"><rect x="5" y="4" width="4" height="16" rx="1" fill="<?php echo esc_attr( $accent ); ?>"/><rect x="15" y="4" width="4" height="16" rx="1" fill="<?php echo esc_attr( $accent ); ?>"/></svg>
            </button>
            <?php endif; ?>

            <div style="flex:1;min-width:0;">
                <?php if ( $has_info ) : ?>
                <div style="font-size:13px;line-height:1.35;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;color:<?php echo esc_attr( $text_color ); ?>;<?php echo $show_ctrl ? 'margin-bottom:.4em;' : ''; ?>">
                    <?php if ( ! empty( $s['title'] ) ) : ?>
                    <?php list( $am_cls, $am_data ) = $this->tfx_attrs( $s, 'title', $s['title'] ); ?>
                    <span class="olo-audio-title<?php echo $am_cls; ?>" style="font-weight:600;"<?php echo $am_data; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- tfx_attrs() fragments are escaped internally by Olobuild_Text_Effects (sanitize_html_class/esc_attr); title escaped inline ?>><?php echo esc_html( $s['title'] ); ?></span>
                    <?php endif; ?>
                    <?php if ( ! empty( $s['artist'] ) ) : ?>
                    <span style="opacity:0.7;"><?php echo ! empty( $s['title'] ) ? ' &middot; ' : ''; ?><?php echo esc_html( $s['artist'] ); ?></span>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                <?php if ( $show_ctrl ) : ?>
                <div class="olo-audio-progress-wrap" tabindex="0" role="slider" aria-label="<?php echo esc_attr__( 'Avanzamento', 'olobuild' ); ?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" style="height:6px;background:var(--olo-color-border, #E5E7EB);border-radius:3px;cursor:pointer;position:relative;">
                    <div class="olo-audio-progress-bar" style="height:100%;width:0%;background:<?php echo esc_attr( $accent ); ?>;border-radius:3px;transition:width 0.1s linear;"></div>
                </div>
                <?php endif; ?>
            </div>

            <?php if ( $show_ctrl ) : ?>
            <span class="olo-audio-time" style="font-size:11px;color:<?php echo esc_attr( $text_color ); ?>;opacity:0.7;flex-shrink:0;min-width:32px;text-align:right;">0:00</span>
            <?php endif; ?>

            <?php if ( ! empty( $src ) ) : ?>
            <audio preload="metadata"
                <?php if ( ! empty( $s['autoplay'] ) ) echo 'autoplay'; ?>
                <?php if ( ! empty( $s['loop'] ) ) echo 'loop'; ?>
                <?php if ( ! empty( $s['muted'] ) ) echo 'muted'; ?>
            >
                <source src="<?php echo esc_url( $src ); ?>" type="<?php echo esc_attr( $this->get_audio_mime( $src ) ); ?>">
            </audio>
            <?php endif; ?>
        </div>
        <?php if ( ! empty( $src ) && $show_ctrl ) : ?>
        <script>
        (function(){
            var wrap = document.getElementById('<?php echo esc_js( $uid ); ?>');
            if(!wrap) return;
            var audio = wrap.querySelector('audio');
            var btn = wrap.querySelector('.olo-audio-playbtn');
            var iconPlay = wrap.querySelector('.olo-audio-icon-play');
            var iconPause = wrap.querySelector('.olo-audio-icon-pause');
            var progWrap = wrap.querySelector('.olo-audio-progress-wrap');
            var progBar = wrap.querySelector('.olo-audio-progress-bar');
            var timeEl = wrap.querySelector('.olo-audio-time');

            if(!audio) return;

            function formatTime(sec){
                var m = Math.floor(sec/60);
                var s = Math.floor(sec%60);
                return m + ':' + (s < 10 ? '0' : '') + s;
            }

            btn.addEventListener('click', function(){
                if(audio.paused){
                    audio.play();
                } else {
                    audio.pause();
                }
            });

            audio.addEventListener('play', function(){
                iconPlay.style.display = 'none';
                iconPause.style.display = 'block';
                btn.setAttribute('aria-label', <?php echo wp_json_encode( __( 'Pausa', 'olobuild' ) ); ?>);
            });
            audio.addEventListener('pause', function(){
                iconPlay.style.display = 'block';
                iconPause.style.display = 'none';
                btn.setAttribute('aria-label', <?php echo wp_json_encode( __( 'Riproduci', 'olobuild' ) ); ?>);
            });
            audio.addEventListener('timeupdate', function(){
                if(audio.duration){
                    var pct = (audio.currentTime / audio.duration) * 100;
                    progBar.style.width = pct + '%';
                    if(progWrap){ progWrap.setAttribute('aria-valuenow', Math.round(pct)); }
                }
                timeEl.textContent = formatTime(audio.currentTime);
            });

            progWrap.addEventListener('click', function(e){
                if(!audio.duration) return;
                var rect = progWrap.getBoundingClientRect();
                var x = e.clientX - rect.left;
                var pct = x / rect.width;
                audio.currentTime = pct * audio.duration;
            });

            progWrap.addEventListener('keydown', function(e){
                if(!audio.duration) return;
                var step = audio.duration / 20;
                if(e.key === 'ArrowRight' || e.key === 'ArrowUp'){
                    audio.currentTime = Math.min(audio.duration, audio.currentTime + step);
                    e.preventDefault();
                } else if(e.key === 'ArrowLeft' || e.key === 'ArrowDown'){
                    audio.currentTime = Math.max(0, audio.currentTime - step);
                    e.preventDefault();
                } else if(e.key === 'Home'){
                    audio.currentTime = 0;
                    e.preventDefault();
                } else if(e.key === 'End'){
                    audio.currentTime = audio.duration;
                    e.preventDefault();
                }
            });
        })();
        </script>
        <?php endif; ?>
        <?php

        return ob_get_clean();
    }

    // =========================================================================
    // Custom: full player with cover, title, artist, progress, volume, time
    // =========================================================================

    private function render_custom( $s, $src ) {
        $bg_color   = $this->safe_color_css( $s['bg_color'] ) ?: 'var(--olo-color-muted, #F3F4F6)';
        $text_color = $this->safe_color_css( $s['text_color'] ) ?: 'var(--olo-color-text, #374151)';
        $accent     = $this->safe_color_css( $s['accent_color'] ) ?: 'var(--olo-color-primary, #e1474f)';
        $radius     = Olobuild_Tile_Utils::border_radius( $s['border_radius'] ?? 0 );
        $radius_hover_css = Olobuild_Tile_Utils::radius_force_css( $s['border_radius_hover'] ?? null );

        $uid = $this->_audio_uid ?? ( 'olo-audio-' . wp_unique_id() );
        $cover     = $this->cover_url( $s );
        $show_ctrl = $this->mostra_controlli( $s );
        // L'icona sul pulsante tondo segue il fondo (prima bianca fissa: spariva su un accento chiaro).
        $on_accent = $this->colore_su_accento( $accent );

        ob_start();
        ?>
        <?php if ( $radius_hover_css !== '' ) : ?>
        <style>#<?php echo esc_attr( $uid ); ?>{transition:border-radius 400ms cubic-bezier(.4,0,.2,1)}#<?php echo esc_attr( $uid ); ?>:hover{border-radius:<?php echo $radius_hover_css; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- integer px list from Olobuild_Tile_Utils::radius_force_css() (absint-built) ?> !important}</style>
        <?php endif; ?>
        <div id="<?php echo esc_attr( $uid ); ?>" class="olo-audio olo-audio-custom" style="background:<?php echo $bg_color; ?>;border-radius:<?php echo $radius; ?>;padding:16px;color:<?php echo $text_color; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- colours from the safe_color_css() whitelist (may be var() tokens, not esc_attr-safe inside style attr), radius integer px from Olobuild_Tile_Utils::border_radius() ?>;">
            <div style="display:flex;gap:16px;align-items:center;">
                <!-- Cover image -->
                <?php if ( $cover ) : ?>
                <div class="olo-audio-cover" style="width:64px;height:64px;">
                    <img src="<?php echo esc_url( $cover ); ?>" alt="" style="width:100%;height:100%;object-fit:cover;display:block;" loading="lazy" />
                </div>
                <?php endif; ?>

                <div style="flex:1;min-width:0;">
                    <!-- Title & Artist -->
                    <?php if ( ! empty( $s['title'] ) ) : ?>
                    <?php list( $ac_cls, $ac_data ) = $this->tfx_attrs( $s, 'title', $s['title'] ); ?>
                    <div class="olo-audio-title<?php echo $ac_cls; ?>" style="font-weight:600;font-size:14px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"<?php echo $ac_data; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- tfx_attrs() fragments are escaped internally by Olobuild_Text_Effects (sanitize_html_class/esc_attr); title escaped inline ?>><?php echo esc_html( $s['title'] ); ?></div>
                    <?php endif; ?>
                    <?php if ( ! empty( $s['artist'] ) ) : ?>
                    <div style="font-size:12px;opacity:0.7;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-bottom:8px;"><?php echo esc_html( $s['artist'] ); ?></div>
                    <?php endif; ?>

                    <!-- Controls row -->
                    <?php if ( $show_ctrl ) : ?>
                    <div style="display:flex;align-items:center;gap:10px;">
                        <button type="button" class="olo-audio-playbtn" aria-label="<?php echo esc_attr__( 'Riproduci', 'olobuild' ); ?>" style="background:<?php echo esc_attr( $accent ); ?>;border:none;cursor:pointer;padding:0;width:32px;height:32px;border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                            <svg class="olo-audio-icon-play" aria-hidden="true" focusable="false" width="16" height="16" viewBox="0 0 24 24"><polygon points="8,5 8,19 19,12" fill="<?php echo esc_attr( $on_accent ); ?>"/></svg>
                            <svg class="olo-audio-icon-pause" aria-hidden="true" focusable="false" width="16" height="16" viewBox="0 0 24 24" style="display:none;"><rect x="6" y="5" width="4" height="14" rx="1" fill="<?php echo esc_attr( $on_accent ); ?>"/><rect x="14" y="5" width="4" height="14" rx="1" fill="<?php echo esc_attr( $on_accent ); ?>"/></svg>
                        </button>

                        <span class="olo-audio-time-current" style="font-size:11px;opacity:0.7;min-width:32px;">0:00</span>

                        <div class="olo-audio-progress-wrap" tabindex="0" role="slider" aria-label="<?php echo esc_attr__( 'Avanzamento', 'olobuild' ); ?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" style="flex:1;height:6px;background:var(--olo-color-border, #E5E7EB);border-radius:3px;cursor:pointer;position:relative;">
                            <div class="olo-audio-progress-bar" style="height:100%;width:0%;background:<?php echo esc_attr( $accent ); ?>;border-radius:3px;transition:width 0.1s linear;"></div>
                        </div>

                        <span class="olo-audio-time-total" style="font-size:11px;opacity:0.7;min-width:32px;">0:00</span>

                        <!-- Volume -->
                        <div style="display:flex;align-items:center;gap:4px;flex-shrink:0;">
                            <svg aria-hidden="true" focusable="false" width="16" height="16" viewBox="0 0 24 24" fill="none">
                                <path d="M11 5L6 9H2v6h4l5 4V5z" fill="<?php echo esc_attr( $text_color ); ?>" opacity="0.7"/>
                            </svg>
                            <input type="range" class="olo-audio-volume" aria-label="<?php echo esc_attr__( 'Volume', 'olobuild' ); ?>" min="0" max="1" step="0.05" value="1" style="width:60px;accent-color:<?php echo esc_attr( $accent ); ?>;" />
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ( ! empty( $src ) ) : ?>
            <audio preload="metadata"
                <?php if ( ! empty( $s['autoplay'] ) ) echo 'autoplay'; ?>
                <?php if ( ! empty( $s['loop'] ) ) echo 'loop'; ?>
                <?php if ( ! empty( $s['muted'] ) ) echo 'muted'; ?>
            >
                <source src="<?php echo esc_url( $src ); ?>" type="<?php echo esc_attr( $this->get_audio_mime( $src ) ); ?>">
            </audio>
            <?php endif; ?>
        </div>
        <?php if ( ! empty( $src ) && $show_ctrl ) : ?>
        <script>
        (function(){
            var wrap = document.getElementById('<?php echo esc_js( $uid ); ?>');
            if(!wrap) return;
            var audio = wrap.querySelector('audio');
            var btn = wrap.querySelector('.olo-audio-playbtn');
            var iconPlay = wrap.querySelector('.olo-audio-icon-play');
            var iconPause = wrap.querySelector('.olo-audio-icon-pause');
            var progWrap = wrap.querySelector('.olo-audio-progress-wrap');
            var progBar = wrap.querySelector('.olo-audio-progress-bar');
            var timeCurrent = wrap.querySelector('.olo-audio-time-current');
            var timeTotal = wrap.querySelector('.olo-audio-time-total');
            var volumeSlider = wrap.querySelector('.olo-audio-volume');

            if(!audio) return;

            function formatTime(sec){
                if(isNaN(sec)) return '0:00';
                var m = Math.floor(sec/60);
                var s = Math.floor(sec%60);
                return m + ':' + (s < 10 ? '0' : '') + s;
            }

            btn.addEventListener('click', function(){
                if(audio.paused){
                    audio.play();
                } else {
                    audio.pause();
                }
            });

            audio.addEventListener('play', function(){
                iconPlay.style.display = 'none';
                iconPause.style.display = 'block';
                btn.setAttribute('aria-label', <?php echo wp_json_encode( __( 'Pausa', 'olobuild' ) ); ?>);
            });
            audio.addEventListener('pause', function(){
                iconPlay.style.display = 'block';
                iconPause.style.display = 'none';
                btn.setAttribute('aria-label', <?php echo wp_json_encode( __( 'Riproduci', 'olobuild' ) ); ?>);
            });
            audio.addEventListener('loadedmetadata', function(){
                timeTotal.textContent = formatTime(audio.duration);
            });
            audio.addEventListener('timeupdate', function(){
                if(audio.duration){
                    var pct = (audio.currentTime / audio.duration) * 100;
                    progBar.style.width = pct + '%';
                    if(progWrap){ progWrap.setAttribute('aria-valuenow', Math.round(pct)); }
                }
                timeCurrent.textContent = formatTime(audio.currentTime);
            });

            progWrap.addEventListener('click', function(e){
                if(!audio.duration) return;
                var rect = progWrap.getBoundingClientRect();
                var x = e.clientX - rect.left;
                var pct = x / rect.width;
                audio.currentTime = pct * audio.duration;
            });

            progWrap.addEventListener('keydown', function(e){
                if(!audio.duration) return;
                var step = audio.duration / 20;
                if(e.key === 'ArrowRight' || e.key === 'ArrowUp'){
                    audio.currentTime = Math.min(audio.duration, audio.currentTime + step);
                    e.preventDefault();
                } else if(e.key === 'ArrowLeft' || e.key === 'ArrowDown'){
                    audio.currentTime = Math.max(0, audio.currentTime - step);
                    e.preventDefault();
                } else if(e.key === 'Home'){
                    audio.currentTime = 0;
                    e.preventDefault();
                } else if(e.key === 'End'){
                    audio.currentTime = audio.duration;
                    e.preventDefault();
                }
            });

            if(volumeSlider){
                volumeSlider.addEventListener('input', function(){
                    audio.volume = parseFloat(this.value);
                });
            }
        })();
        </script>
        <?php endif; ?>
        <?php

        return ob_get_clean();
    }

    // =========================================================================
    // Helpers
    // =========================================================================

    /** URL della copertina ('' se non c'è): il campo immagine può salvare la stringa o l'oggetto con url. */
    private function cover_url( $s ) {
        $c = $s['cover_image'] ?? '';
        if ( is_array( $c ) ) {
            $c = $c['url'] ?? '';
        }
        return is_string( $c ) ? trim( $c ) : '';
    }

    /**
     * Controlli visibili: «Mostra controlli», oppure sempre con la riproduzione automatica (WCAG 1.4.2:
     * deve restare un modo per fermarla). Prima valeva solo nel player Predefinito.
     */
    private function mostra_controlli( $s ) {
        return ! empty( $s['show_controls'] ) || ! empty( $s['autoplay'] );
    }

    /**
     * Colore dell'icona sul pulsante tondo pieno d'accento: il contrasto del ruolo della Palette
     * (primario, secondario), altrimenti chiaro o scuro secondo la luminanza dell'accento.
     */
    private function colore_su_accento( $accent ) {
        if ( preg_match( '/^var\(\s*--olo-color-(primary|secondary)\s*[,)]/', $accent, $m ) ) {
            return 'var(--olo-color-' . $m[1] . '-contrast, #ffffff)';
        }
        $hex = Olobuild_Tile_Utils::colore_hex( $accent );
        if ( '' === $hex ) {
            return 'var(--olo-color-primary-contrast, #ffffff)';
        }
        $l = 0;
        foreach ( [ 1 => 0.2126, 3 => 0.7152, 5 => 0.0722 ] as $i => $k ) {
            $v  = hexdec( substr( $hex, $i, 2 ) ) / 255;
            $l += $k * ( $v <= 0.03928 ? $v / 12.92 : pow( ( $v + 0.055 ) / 1.055, 2.4 ) );
        }
        // sotto 0.179 il bianco contrasta più del nero
        return $l < 0.179 ? 'var(--olo-color-light, #ffffff)' : 'var(--olo-color-dark, #14161c)';
    }

    private function get_audio_mime( $url ) {
        $ext = strtolower( pathinfo( wp_parse_url( $url, PHP_URL_PATH ) ?: '', PATHINFO_EXTENSION ) );
        $map = [
            'mp3'  => 'audio/mpeg',
            'ogg'  => 'audio/ogg',
            'wav'  => 'audio/wav',
            'flac' => 'audio/flac',
            'aac'  => 'audio/aac',
            'webm' => 'audio/webm',
            'm4a'  => 'audio/mp4',
        ];
        return $map[ $ext ] ?? 'audio/mpeg';
    }
}
