<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Olobuild_PdfPro_Tile extends Olobuild_Tile_Base {

    protected $type     = 'pdfpro';
    protected $name     = 'PDF Pro';
    protected $icon     = 'dashicons-media-document';
    protected $category = 'media';

    protected $defaults = [
        'pdf_url'         => '',
        'mode'            => 'flipbook',
        'viewer_height'   => '600',
        'start_page'      => '1',
        'initial_zoom'    => 'fit-width',
        'theme'           => 'light',
        'bg_color'        => '#f5f5f5',
        'show_toolbar'    => true,
        'show_page_nav'   => true,
        'show_zoom'       => true,
        'show_fullscreen' => true,
        'show_download'   => true,
        'show_print'      => true,
        'show_search'     => false,
        'show_thumbnails' => false,
        // Barra inferiore (slider pagine + opzionale zoom/fullscreen)
        'show_bottombar'            => true,
        'show_bottombar_pages'      => true,
        'show_bottombar_zoom'       => false,
        'show_bottombar_fullscreen' => false,
        // Sistemi di navigazione pagine
        'nav_click'                 => true,
        'nav_swipe'                 => true,
        'nav_keyboard'              => true,
        'hotspots'        => [],
        'hotspot_color'   => '#EF4444',
        'hotspot_size'    => '14',
        'hotspot_pulse'   => true,
        'border_width'    => '0',
        'border_color'    => '#e5e7eb',
        'border_radius'   => [ 'tl' => 0, 'tr' => 0, 'br' => 0, 'bl' => 0 ],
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

        $pdf_url = esc_url( $s['pdf_url'] );
        if ( empty( $pdf_url ) ) {
            // Nel builder mostra un placeholder invece del vuoto
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- lettura read-only per routing contesto builder (rilevamento iframe); nessuna modifica di stato; valore usato solo come booleano via ! empty()
            if ( ! empty( $_GET['olo_builder_iframe'] ) ) {
                $h = max( 200, (int) $s['viewer_height'] );
                return '<div style="height:' . $h . 'px;display:flex;align-items:center;justify-content:center;flex-direction:column;gap:10px;background:#f5f5f5;border:2px dashed #d1d5db;border-radius:8px;color:#6b7280;font-size:14px;">'
                     . '<svg width="40" height="40" viewBox="0 0 24 24" fill="currentColor" style="opacity:.35"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6zm-1 1.5L18.5 9H13V3.5zM6 20V4h5v7h7v9H6z"/></svg>'
                     . '<span>' . esc_html( olobuild_t( 'Seleziona un file PDF dall\'inspector' ) ) . '</span>'
                     . '</div>';
            }
            return '';
        }

        $uid    = 'olo-pdfpro-' . wp_unique_id();
        $height = max( 200, (int) $s['viewer_height'] );
        $bg     = $this->safe_color_css( $s['bg_color'] );
        $theme  = in_array( $s['theme'], [ 'light', 'dark' ], true ) ? $s['theme'] : 'light';
        $mode   = in_array( $s['mode'], [ 'flipbook', 'single', 'double', 'scroll' ], true ) ? $s['mode'] : 'flipbook';

        // Border
        $bw      = absint( $s['border_width'] );
        $bc      = $this->safe_color_css( $s['border_color'] ) ?: 'var(--olo-color-border, #E5E7EB)';
        $rad_raw = $s['border_radius'];
        $rad_css = '0px';
        if ( is_array( $rad_raw ) ) {
            $rad_css = sprintf(
                '%dpx %dpx %dpx %dpx',
                absint( $rad_raw['tl'] ?? 0 ),
                absint( $rad_raw['tr'] ?? 0 ),
                absint( $rad_raw['br'] ?? 0 ),
                absint( $rad_raw['bl'] ?? 0 )
            );
        }

        // JSON config for data attribute
        // Gli URL vanno al JS come proprietà (src, href, getDocument), non in HTML: esc_url_raw,
        // perché il JSON qui sotto non passa più per la decodifica delle entità dell'attributo
        // e il «&#038;» di esc_url() resterebbe nell'indirizzo.
        $config = [
            'url'       => esc_url_raw( $s['pdf_url'] ),
            'mode'      => $mode,
            'startPage' => max( 1, (int) $s['start_page'] ),
            'zoom'      => sanitize_text_field( $s['initial_zoom'] ),
            'theme'     => $theme,
            'toolbar'   => [
                'enabled'    => (bool) $s['show_toolbar'],
                'pageNav'    => (bool) $s['show_page_nav'],
                'zoom'       => (bool) $s['show_zoom'],
                'fullscreen' => (bool) $s['show_fullscreen'],
                'download'   => (bool) $s['show_download'],
                'print'      => (bool) $s['show_print'],
                'search'     => (bool) $s['show_search'],
                'thumbnails' => (bool) $s['show_thumbnails'],
            ],
            'bottombar' => [
                'enabled'    => (bool) $s['show_bottombar'],
                'pages'      => (bool) $s['show_bottombar_pages'],
                'zoom'       => (bool) $s['show_bottombar_zoom'],
                'fullscreen' => (bool) $s['show_bottombar_fullscreen'],
            ],
            'nav' => [
                'click'    => (bool) $s['nav_click'],
                'swipe'    => (bool) $s['nav_swipe'],
                'keyboard' => (bool) $s['nav_keyboard'],
            ],
            'hotspots'     => $this->sanitize_hotspots( $s['hotspots'] ),
            'hotspotColor' => $this->safe_color_css( $s['hotspot_color'] ),
            'hotspotSize'  => max( 8, min( 30, absint( $s['hotspot_size'] ) ) ),
            'hotspotPulse' => (bool) $s['hotspot_pulse'],
        ];

        $style_parts = [
            'height:'        . $height . 'px',
            'background:'    . $bg,
            'border-radius:' . $rad_css,
            'overflow:hidden',
            'position:relative',
        ];
        // Bordo storico (border_width, senza controllo nell'inspector): solo se salvato e senza il
        // Bordo condiviso, che sta nel <style> e un border in linea (anche a 0px) coprirebbe.
        if ( $bw > 0 && ! $this->parse_border( $s['border'] ?? [] ) ) {
            $style_parts[] = 'border:' . $bw . 'px solid ' . $bc;
        }

        // Il JSON sta in un attributo fra apici singoli: un apostrofo in un testo d'hotspot
        // («L'offerta») chiudeva l'attributo e JSON.parse falliva, bloccando l'intera tile.
        // Con i flag HEX nessun ' " < > & resta letterale (diventano sequenze \u0027…): l'attributo
        // non si spezza e il browser non decodifica entità nel testo (un «&lt;» scritto
        // nella descrizione non torna markup). Per questo gli URL sono esc_url_raw (sopra).
        $config_json = wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP );

        ob_start();
        ?>
        <div class="<?php echo esc_attr( $uid ); ?>"
             data-olo-pdfpro='<?php echo $config_json; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON attribute built by wp_json_encode() with JSON_HEX_TAG|APOS|QUOT|AMP (no quote, angle bracket or ampersand survives literally) from esc_url_raw()'d URLs, whitelisted enums, sanitize_text_field()'d zoom, (bool)/(int) casts and sanitize_hotspots()'d hotspot data ?>'
             style="<?php echo esc_attr( implode( ';', $style_parts ) ); ?>">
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

    /**
     * Sanitize hotspots array.
     */
    private function sanitize_hotspots( $hotspots ) {
        if ( ! is_array( $hotspots ) ) {
            return [];
        }

        $clean = [];
        foreach ( $hotspots as $hs ) {
            if ( ! is_array( $hs ) ) {
                continue;
            }
            // Cornice dell'immagine del popover: 'auto' (o vuoto) non emette nulla e
            // l'immagine resta ad altezza naturale, come ha sempre fatto.
            $img_ratio = is_string( $hs['image_ratio'] ?? null ) ? trim( $hs['image_ratio'] ) : '';
            $img_ratio = str_replace( ':', '/', $img_ratio );
            // Stessa whitelist di Olobuild_Tile_Utils::image_frame(): "W/H" o un numero.
            if ( ! preg_match( '/^\d+(?:\.\d+)?(?:\s*\/\s*\d+(?:\.\d+)?)?$/', $img_ratio ) ) {
                $img_ratio = '';
            }
            $img_fit = is_string( $hs['image_fit'] ?? null ) ? $hs['image_fit'] : 'cover';
            if ( ! in_array( $img_fit, [ 'cover', 'contain', 'fill', 'none', 'scale-down' ], true ) ) {
                $img_fit = 'cover';
            }

            $clean[] = [
                'page'       => max( 1, absint( $hs['page'] ?? 1 ) ),
                'x'          => max( 0, min( 100, floatval( $hs['x'] ?? 50 ) ) ),
                'y'          => max( 0, min( 100, floatval( $hs['y'] ?? 50 ) ) ),
                'title'      => sanitize_text_field( $hs['title'] ?? '' ),
                'color'      => $this->safe_color_css( $hs['color'] ?? '' ),
                'icon'       => sanitize_text_field( $hs['icon'] ?? '' ),
                // Le icone Lucide del selettore non le conosce uk-icon: l'SVG arriva già pronto
                // (il JS lo usa al posto di uk-icon). UIkit e personalizzate restano come prima.
                'icon_svg'   => $this->origine_icona( (string) ( $hs['icon'] ?? '' ) ) === 'lucide' ? (string) ( self::libreria_icone( 'lucide' )[ (string) $hs['icon'] ] ?? '' ) : '',
                'description'=> wp_kses_post( $hs['description'] ?? '' ),
                'image_url'  => esc_url_raw( $hs['image_url'] ?? '' ),
                'image_ratio'=> $img_ratio,
                'image_fit'  => $img_fit,
                // Il punto focale è salvato con la convenzione di focalField()
                // (<chiave immagine>_object_position); al runtime arriva più corto.
                'image_pos'  => Olobuild_Tile_Utils::css_pos( $hs, 'image_url_object_position' ),
                'video_url'  => esc_url_raw( $hs['video_url'] ?? '' ),
                'btn_label'        => sanitize_text_field( $hs['btn_label'] ?? '' ),
                'btn_url'          => esc_url_raw( $hs['btn_url'] ?? '' ),
                'btn_target'       => (bool) ( $hs['btn_target'] ?? false ),
                'btn_font_size'    => absint( $hs['btn_font_size'] ?? 0 ),
                'btn_font_weight'  => sanitize_text_field( $hs['btn_font_weight'] ?? '' ),
                'btn_letter_spacing'=> floatval( $hs['btn_letter_spacing'] ?? 0 ),
                'btn_text_transform'=> sanitize_text_field( $hs['btn_text_transform'] ?? '' ),
                'btn_bg'           => $this->safe_color_css( $hs['btn_bg'] ?? '' ),
                'btn_color'        => $this->safe_color_css( $hs['btn_color'] ?? '' ),
                // Padding pulsante: controllo unico a 4 lati (btn_padding), con ripiego
                // sulle chiavi v/h dei dati salvati prima dell'uniformazione.
                'btn_padding_css'  => Olobuild_Tile_Utils::sides_css( Olobuild_Tile_Utils::spacing_sides(
                    $hs['btn_padding'] ?? null,
                    [ 'y' => $hs['btn_padding_v'] ?? null, 'x' => $hs['btn_padding_h'] ?? null ],
                    [ 6, 14, 6, 14 ]
                ) ),
                'btn_radius'       => Olobuild_Tile_Utils::border_radius( $hs['btn_radius'] ?? 0 ),
                'btn_border_width' => absint( $hs['btn_border_width'] ?? 0 ),
                'btn_border_color' => $this->safe_color_css( $hs['btn_border_color'] ?? '' ),
                'btn_border_style' => sanitize_text_field( $hs['btn_border_style'] ?? 'solid' ),
                'btn_align'        => sanitize_text_field( $hs['btn_align'] ?? '' ),
            ];
        }
        return $clean;
    }
}
