<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Olobuild_Accordion_Tile extends Olobuild_Tile_Base {

    protected $type     = 'accordion';
    protected $name     = 'Fisarmonica';
    protected $icon     = 'dashicons-list-view';
    protected $category = 'interactive';
    protected $defaults = [
        // Stesse tre domande dei default del config (accordion.js).
        'panels'            => [
            [ 'title' => 'Quali sono gli orari?', 'content' => 'Siamo disponibili dal lunedì al venerdì, dalle 9:00 alle 18:00. Nei giorni festivi restiamo chiusi.', 'children' => [] ],
            [ 'title' => 'Come posso prenotare o ordinare?', 'content' => 'Puoi farlo direttamente dal sito oppure contattandoci: ti confermiamo tutto via email entro un giorno lavorativo.', 'children' => [] ],
            [ 'title' => 'Come posso contattarvi?', 'content' => 'Scrivici dal modulo contatti o chiamaci negli orari indicati: rispondiamo a tutte le richieste entro 24 ore.', 'children' => [] ],
        ],
        'preset'            => 'card-soft',
        'toggle_mode'       => false,
        'default_open'      => 'first',
        'icon_position'     => 'right',
        'icon_style'        => 'chevron',
        'animate_icon'      => true,
        'animation_speed'   => '300',
        'content_transition'=> 'fade',
        'media_align'       => 'right',
        'media_width'       => '35',
        'media_radius'      => '8',
        'aspect_ratio'      => 'auto',
        'object_fit'        => 'cover',
        'header_bg'         => '',
        'header_bg_active'  => '',
        'header_text_color' => '',
        'header_text_color_active' => '',
        'header_padding_y'  => '16',
        'header_padding_x'  => '20',
        'header_font_size'  => '15',
        'header_font_weight' => '600',
        'header_font_family' => 'sans',
        'content_bg'        => '',
        'content_padding_y' => '20',
        'content_padding_x' => '20',
        'content_font_size' => '14',
        'border_color'      => '',
        'border_width'      => '1',
        'text_color'        => '',
        'gap'               => '0',
        'border_radius'     => '8',
        'faq_schema'        => false,
        'separator_style'   => 'border',
        // «Ombra» (shadowField): senza la chiave nessuna ombra, come è sempre stato.
        'shadow'            => 'none',
        'backdrop_blur'     => '0',
        'backdrop_saturate' => '100',
        'icon_shape'        => 'none',
        'icon_shape_size'   => '32',
        'icon_shape_bg'     => '',
        // '' = come sempre: icone delle voci sul primario, freccia col testo dell'intestazione.
        'icon_color'        => '',
        // '' = come sempre: la voce aperta prende il bordo nel primario.
        'border_color_active' => '',
        'panel_hover_lift'  => false,
        'panel_hover_shadow' => 'none',
        'effect_color'      => '',
        'effect_intensity'  => 'medium',
        'effect_speed'      => 0,
        'wow_disable'           => false,
        'wow_backdrop_blur'     => 0,
        'wow_backdrop_saturate' => 100,
        'wow_border_style'      => 'solid',
        'wow_font_family'       => 'inherit',
        'wow_rotation'          => 0,
        'wow_perspective'       => 0,
        'wow_tilt_x'            => 0,
        'wow_glow_pulse'        => false,
        'wow_title_glow'        => false,
        'wow_scanlines'         => false,

        'wow_terminal_prompt' => false,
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
            [ 'key' => 'panels',            'type' => 'custom',  'label' => 'Panels' ],
            [ 'key' => 'toggle_mode',       'type' => 'toggle',  'label' => 'Toggle Mode' ],
            [ 'key' => 'default_open',      'type' => 'select',  'label' => 'Default Open' ],
            [ 'key' => 'icon_position',     'type' => 'select',  'label' => 'Icon Position' ],
            [ 'key' => 'icon_style',        'type' => 'select',  'label' => 'Icon Style' ],
            [ 'key' => 'animate_icon',      'type' => 'toggle',  'label' => 'Animate Icon' ],
            [ 'key' => 'animation_speed',   'type' => 'range',   'label' => 'Animation Speed' ],
            [ 'key' => 'header_bg',         'type' => 'color',   'label' => 'Header Background' ],
            [ 'key' => 'header_bg_active',  'type' => 'color',   'label' => 'Header Active BG' ],
            [ 'key' => 'header_text_color', 'type' => 'color',   'label' => 'Header Text' ],
            [ 'key' => 'content_bg',        'type' => 'color',   'label' => 'Content Background' ],
            [ 'key' => 'border_color',      'type' => 'color',   'label' => 'Border Color' ],
            [ 'key' => 'text_color',        'type' => 'color',   'label' => 'Content Text' ],
            [ 'key' => 'gap',               'type' => 'range',   'label' => 'Gap' ],
            [ 'key' => 'border_radius',     'type' => 'range',   'label' => 'Border Radius' ],
            [ 'key' => 'faq_schema',        'type' => 'toggle',  'label' => 'FAQ Schema' ],
            [ 'key' => 'separator_style',   'type' => 'select',  'label' => 'Separator Style' ],
        ];
    }

    public function render( $settings ) {
        $s      = wp_parse_args( $settings, $this->defaults );
        $panels = $this->parse_panels( $s['panels'] );
        $uid    = 'macc-' . wp_rand( 10000, 99999 );
        $count  = count( $panels );

        if ( $count === 0 ) {
            return '';
        }

        $open_indices = [];
        if ( $s['default_open'] === 'first' ) {
            $open_indices = [ 0 ];
        } elseif ( $s['default_open'] === 'all' ) {
            $open_indices = range( 0, $count - 1 );
        }

        $toggle_mode = ! empty( $s['toggle_mode'] );
        $multiple    = $toggle_mode ? 'multiple: true' : '';
        $rad_raw     = $s['border_radius'];
        $is_4corners = is_array( $rad_raw );
        if ( $is_4corners ) {
            $r_tl = absint( $rad_raw['tl'] ?? 0 );
            $r_tr = absint( $rad_raw['tr'] ?? 0 );
            $r_br = absint( $rad_raw['br'] ?? 0 );
            $r_bl = absint( $rad_raw['bl'] ?? 0 );
            $radius_css = "{$r_tl}px {$r_tr}px {$r_br}px {$r_bl}px";
            $radius = max( $r_tl, $r_tr, $r_br, $r_bl );
        } else {
            $radius = intval( $rad_raw );
            $radius_css = $radius . 'px';
        }
        // Raggio in hover: sulle voci quando sono staccate (gap), sulla lista quando sono unite.
        $rad_h = Olobuild_Tile_Utils::radius_hover( $s, 'border_radius_hover' );
        $gap         = intval( $s['gap'] );
        $speed       = intval( $s['animation_speed'] );

        // Il preset («Stile») lo applica l'inspector quando lo si sceglie
        // (TILE_PRESETS.accordion): qui si leggono solo i campi già riempiti, così
        // le modifiche fatte a mano dopo il preset vincono.

        $header_bg     = $this->safe_color_css( $s['header_bg'] );
        $header_active = $this->safe_color_css( $s['header_bg_active'] );
        $header_text   = $this->safe_color_css( $s['header_text_color'] );
        $content_bg    = $this->safe_color_css( $s['content_bg'] );
        $text_clr      = $this->safe_color_css( $s['text_color'] );
        // V3.21: senza border_color il separatore ripiega sul token del bordo, così
        // i template vecchi senza colore esplicito mostrano comunque il separatore.
        $border_clr    = $this->safe_color_css( $s['border_color'] );
        if ( ! $border_clr && ( $s['separator_style'] ?? 'border' ) === 'border' ) {
            $border_clr = 'var(--olo-color-border, #e5e7eb)';
        }

        // «Ombra» (shadowField: Leggera/Media/Forte/Molto forte/Personalizzata) sui
        // PANNELLI: sulle singole voci quando sono staccate (gap), sulla lista quando
        // sono unite in un solo blocco — come il raggio. '' = nessuna ombra.
        $panel_shadow = Olobuild_Tile_Utils::shadow_value( $s, 'shadow' );
        if ( $panel_shadow === 'none' ) {
            $panel_shadow = '';
        }

        $icon_pos = $s['icon_position'];
        $icon_svg = $icon_pos !== 'none' ? $this->get_icon_svg( $s['icon_style'] ) : '';
        $animate  = ! empty( $s['animate_icon'] );
        $rotation = $s['icon_style'] === 'plus' ? '45' : '180';

        $content_transition = $s['content_transition'] ?? 'fade';
        $media_align  = ( $s['media_align'] ?? 'right' ) === 'left' ? 'left' : 'right';
        $media_margin = $media_align === 'right' ? '0 0 12px 16px' : '0 16px 12px 0';
        $media_width  = min( max( intval( $s['media_width'] ?? 35 ), 20 ), 50 );
        $media_radius = Olobuild_Tile_Utils::border_radius( $s['media_radius'] ?? 8 );
        $media_radius_hover_css = Olobuild_Tile_Utils::radius_force_css( $s['media_radius_hover'] ?? null );
        // Cornice delle immagini dei pannelli. 'auto' (default storico) non emette
        // nulla: resta l'height:auto di sempre, e nessuna pagina pubblicata si muove.
        $acc_ratio = is_string( $s['aspect_ratio'] ?? null ) ? trim( $s['aspect_ratio'] ) : 'auto';
        $acc_ratio = str_replace( ':', '/', $acc_ratio );
        // Stessa whitelist del gemello Olobuild_Tile_Utils::image_frame(): "W/H" o
        // un numero, niente altro finisce nel CSS.
        if ( $acc_ratio === 'auto' || ! preg_match( '/^\d+(?:\.\d+)?(?:\s*\/\s*\d+(?:\.\d+)?)?$/', $acc_ratio ) ) {
            $acc_ratio = '';
        }
        $acc_fit = is_string( $s['object_fit'] ?? null ) ? $s['object_fit'] : 'cover';
        if ( ! in_array( $acc_fit, [ 'cover', 'contain', 'fill', 'none', 'scale-down' ], true ) ) {
            $acc_fit = 'cover';
        }

        // Brand accent for active state (Olobuild orange).
        $brand_accent = 'var(--olo-color-primary, #e1474f)';

        // V3.22: granular header/content controls.
        // Padding a 4 lati (controllo standard `spacing`) con ripiego sulle chiavi piatte.
        $header_pad   = Olobuild_Tile_Utils::spacing_sides(
            $s['header_padding'] ?? null,
            [ 'y' => $s['header_padding_y'] ?? null, 'x' => $s['header_padding_x'] ?? null ],
            [ 16, 20, 16, 20 ]
        );
        $header_fs    = max( 10, intval( $s['header_font_size'] ?? 15 ) );
        $header_fw    = preg_match( '/^[1-9]00$/', (string) ($s['header_font_weight'] ?? '600') ) ? $s['header_font_weight'] : '600';
        // Famiglia dell'intestazione: il controllo tipografia salva CSS pronto
        // (var(--olo-font-family…) o una famiglia precisa) e il resolver condiviso lo
        // accetta come in tutte le tile. 'sans'/'serif'/'mono' sono i valori storici
        // della tile e tengono gli stack di sempre ('sans' = eredita).
        $header_ff_css = $this->resolve_font_family( $s['header_font_family'] ?? 'sans', [
            'sans'  => 'inherit',
            'serif' => "Georgia, 'Times New Roman', serif",
            'mono'  => 'ui-monospace, SFMono-Regular, Menlo, monospace',
        ] );
        if ( $header_ff_css === '' ) {
            $header_ff_css = 'inherit';
        }
        $content_pad   = Olobuild_Tile_Utils::spacing_sides(
            $s['content_padding'] ?? null,
            [ 'y' => $s['content_padding_y'] ?? null, 'x' => $s['content_padding_x'] ?? null ],
            [ 20, 20, 20, 20 ]
        );
        $content_fs    = max( 10, intval( $s['content_font_size'] ?? 14 ) );
        $bw            = max( 0, intval( $s['border_width'] ?? 1 ) );
        $header_text_active = $this->safe_color_css( $s['header_text_color_active'] ?? '' );
        $bp_blur       = max( 0, intval( $s['backdrop_blur'] ?? 0 ) );
        $bp_sat        = max( 100, intval( $s['backdrop_saturate'] ?? 100 ) );
        $icon_shape    = in_array( $s['icon_shape'] ?? 'none', [ 'none', 'pill', 'circle' ], true ) ? ( $s['icon_shape'] ?? 'none' ) : 'none';
        $icon_sh_size  = max( 16, intval( $s['icon_shape_size'] ?? 32 ) );
        $icon_sh_bg    = $this->safe_color_css( $s['icon_shape_bg'] ?? '' );
        $panel_lift    = ! empty( $s['panel_hover_lift'] );
        $panel_h_shadow = $s['panel_hover_shadow'] ?? 'none';

        // «Colore icone»: vuoto = come sempre (icone delle voci sul primario, freccia che
        // segue il testo dell'intestazione e, aperta, il colore attivo o il primario).
        // Prima il primario era scritto fisso e non si poteva cambiare.
        $icon_clr      = $this->safe_color_css( $s['icon_color'] ?? '' );
        $icon_open_clr = $icon_clr ?: ( $header_text_active ?: $brand_accent );
        // Bordo della voce aperta (voci staccate): vuoto = il primario di sempre.
        $open_border   = $this->safe_color_css( $s['border_color_active'] ?? '' ) ?: $brand_accent;

        // ── Bordo: UN controllo («Bordo», chiave `border`, con hover ed effetti) ──
        // Prima la stessa chiave aveva due controlli e due rese, sulle voci (con le chiavi
        // piatte border_width/border_color come riserva) e sulla lista intera: col
        // separatore «Bordo» le due linee si sommavano (riga doppia in fondo e ai lati).
        // Ora col separatore «Bordo» bordo, hover ed effetti stanno sulle voci; con gli
        // altri separatori sulla lista intera, come prima.
        $sep_bordo = ( $s['separator_style'] ?? 'border' ) === 'border';
        $bordo_raw = $s['border'] ?? null;
        if ( is_array( $bordo_raw ) && Olobuild_Tile_Utils::border_is_set( $bordo_raw )
            && trim( (string) ( $bordo_raw['color'] ?? '' ) ) === '' && $border_clr ) {
            // Spessori scelti senza colore: quello del separatore (prima il bordo spariva).
            $bordo_raw['color'] = $border_clr;
        }
        $li_border_decl = '';
        $li_border_base = [];
        $li_border_h    = [ 'decls' => '', 'transition' => '' ];
        if ( $sep_bordo ) {
            $li_border_decl = Olobuild_Tile_Utils::border_css( $bordo_raw, [ 'width' => $bw, 'color' => $border_clr ] );
            if ( is_array( $bordo_raw ) && Olobuild_Tile_Utils::border_is_set( $bordo_raw ) ) {
                $li_border_base = $bordo_raw;
            } elseif ( $li_border_decl !== '' ) {
                $li_border_base = [ 'top' => $bw, 'right' => $bw, 'bottom' => $bw, 'left' => $bw, 'style' => 'solid', 'color' => $border_clr ];
            }
            // Hover del bordo sulle voci: la transizione entra nella lista della voce (in CSS
            // vince una sola `transition`, e quella del bordo cancellava sollevamento e ombra).
            $li_border_h = $this->build_border_hover_props( $li_border_base, $s['border_hover'] ?? [], intval( $s['border_hover_duration'] ?? 300 ) );
        }
        // Voci unite (gap 0) col bordo sulle voci: la lista arrotonda e ritaglia
        // (overflow:hidden), le voci no, e negli angoli il loro bordo veniva tagliato
        // lasciando il contorno aperto. Prima e ultima voce prendono gli angoli della
        // lista, anche in hover se il Raggio ha lo stato Hover. [] = niente da emettere.
        $li_angoli = [];
        if ( $gap === 0 && $li_border_decl !== '' ) {
            $li_angoli = $is_4corners ? [ $r_tl, $r_tr, $r_br, $r_bl ] : array_fill( 0, 4, max( 0, $radius ) );
            if ( max( $li_angoli ) === 0 && ! $rad_h ) {
                $li_angoli = [];
            }
        }
        $effetto_bordo = (string) ( $s['border_effect'] ?? 'none' );

        ob_start();
        // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- inline CSS below is built exclusively from values sanitized above: safe_color_css() whitelist for every colour, intval()/absint()/max() clamps for numerics, preg_match()/in_array() whitelists and fixed-literal ternaries/maps for enums, Olobuild_Tile_Utils radius helpers, build_wow_effects_css(), and the internally generated $uid.
        ?>
        <style>
            .<?php echo esc_attr( $uid ); ?> .uk-accordion-title {
                <?php if ( $header_bg ) : ?>background: <?php echo $header_bg; ?>;<?php else : ?>background: transparent;<?php endif; ?>
                <?php if ( $header_text ) : ?>color: <?php echo $header_text; ?>;<?php endif; ?>
                padding: <?php echo esc_attr( Olobuild_Tile_Utils::sides_css( $header_pad ) ); ?>;
                font-weight: <?php echo $header_fw; ?>;
                font-size: <?php echo $header_fs; ?>px;
                font-family: <?php echo $header_ff_css; ?>;
                line-height: 1.4;
                display: flex;
                align-items: center;
                gap: 12px;
                cursor: pointer;
                transition: background <?php echo $speed; ?>ms ease, color <?php echo $speed; ?>ms ease, box-shadow <?php echo $speed; ?>ms ease<?php if ( $rad_h && $gap > 0 ) echo ', ' . $rad_h['transition']; ?>;
                <?php if ( $bp_blur > 0 ) : ?>backdrop-filter: blur(<?php echo $bp_blur; ?>px) saturate(<?php echo $bp_sat; ?>%); -webkit-backdrop-filter: blur(<?php echo $bp_blur; ?>px) saturate(<?php echo $bp_sat; ?>%);<?php endif; ?>
                <?php if ( $gap > 0 ) : ?>
                <?php if ( $is_4corners ) : ?>
                border-radius: <?php echo $r_tl; ?>px <?php echo $r_tr; ?>px 0 0;
                <?php else : ?>
                border-radius: <?php echo $radius_css; ?>; border-bottom-left-radius: 0; border-bottom-right-radius: 0;
                <?php endif; ?>
                <?php endif; ?>
            }
            <?php /* Il ::before di UIkit (il «+» disegnato come sfondo) si spegne senza
                     !important: con !important annullava anche il «> » del prompt terminale
                     (wow_terminal_prompt), che usa proprio questo pseudo-elemento. La forma e
                     lo sfondo di UIkit si azzerano a parte, più specifici delle varianti
                     .uk-open/.uk-light di UIkit, così il prompt esce come semplice testo. */ ?>
            .<?php echo esc_attr( $uid ); ?> .uk-accordion-title::before {
                content: none;
            }
            .olo-accordion.<?php echo esc_attr( $uid ); ?> > li > .uk-accordion-title::before {
                background-image: none;
                width: auto;
                height: auto;
                margin: 0;
                float: none;
            }
            <?php // Il titolo è un link (UIkit): la sottolineatura dei link del tema compariva al passaggio e al tocco (16 nov 2026). ?>
            .<?php echo esc_attr( $uid ); ?> .uk-accordion-title,
            .<?php echo esc_attr( $uid ); ?> .uk-accordion-title:hover,
            .<?php echo esc_attr( $uid ); ?> .uk-accordion-title:focus,
            .<?php echo esc_attr( $uid ); ?> .uk-accordion-title:active { text-decoration: none; }
            <?php
            // La fascia al passaggio (1.4.1490): senza «Header Background» il titolo sotto il mouse si tinge. Col
            // Padding a 0 ai lati (la Fisarmonica del kit dei temi, 252 su 279) testo e «+» toccavano i bordi della
            // fascia, anche sul telefono, dove dopo il tocco resta. Allargarla non si può (la voce ha overflow:hidden e
            // il testo deve restare allineato alla pagina), rientrare il titolo nemmeno: sotto i 12 px per lato niente
            // fascia, il titolo prende il colore della voce aperta, e solo dove c'è un mouse. Con 12 px o più (o con lo
            // sfondo del titolo) resta tutto com'era.
            $fascia_ok = $header_bg || min( $header_pad['left'], $header_pad['right'] ) >= 12;
            $hover_clr = $header_text_active ?: ( $icon_clr ?: $brand_accent );
            ?>
            .<?php echo esc_attr( $uid ); ?> .uk-accordion-title:hover {
                <?php if ( $header_bg ) : ?>filter: brightness(0.97);<?php elseif ( $fascia_ok ) : ?>background: rgba(0,0,0,0.025);<?php endif; ?>
            }
            <?php if ( ! $fascia_ok ) : ?>
            @media (hover: hover) {
                .<?php echo esc_attr( $uid ); ?> .uk-accordion-title:hover { color: <?php echo $hover_clr; ?>; }
            }
            <?php endif; ?>
            /* a11y: anello di focus visibile da tastiera sull'header */
            .<?php echo esc_attr( $uid ); ?> .uk-accordion-title:focus-visible {
                outline: none;
                box-shadow: 0 0 0 3px color-mix(in srgb, var(--olo-color-primary, #e1474f) 30%, transparent);
                position: relative;
                z-index: 1;
            }
            .<?php echo esc_attr( $uid ); ?> .macc-title-text {
                flex: 1;
                letter-spacing: -0.01em;
            }
            .<?php echo esc_attr( $uid ); ?> .macc-panel-icon {
                flex-shrink: 0;
                display: inline-flex;
                align-items: center;
                margin-right: 4px;
                color: <?php echo $icon_clr ?: $brand_accent; ?>;
            }
            <?php if ( $icon_clr ) : ?>
            .<?php echo esc_attr( $uid ); ?> .macc-icon {
                color: <?php echo $icon_clr; ?>;
            }
            <?php endif; ?>
            .<?php echo esc_attr( $uid ); ?> .uk-open .uk-accordion-title {
                <?php if ( $header_active ) : ?>background: <?php echo $header_active; ?>;<?php endif; ?>
                <?php if ( $header_text_active ) : ?>color: <?php echo $header_text_active; ?>;<?php endif; ?>
            }
            .<?php echo esc_attr( $uid ); ?> .uk-open .macc-icon {
                color: <?php echo $icon_open_clr; ?>;
            }
            .<?php echo esc_attr( $uid ); ?> .uk-accordion-content {
                <?php if ( $content_bg ) : ?>background: <?php echo $content_bg; ?>;<?php endif; ?>
                <?php if ( $text_clr ) : ?>color: <?php echo $text_clr; ?>;<?php endif; ?>
                margin-top: 0;
                padding: <?php echo esc_attr( Olobuild_Tile_Utils::sides_css( $content_pad ) ); ?>;
                font-size: <?php echo $content_fs; ?>px;
                line-height: 1.65;
                <?php if ( $bp_blur > 0 ) : ?>backdrop-filter: blur(<?php echo max( 0, $bp_blur - 4 ); ?>px) saturate(<?php echo max( 100, $bp_sat - 20 ); ?>%); -webkit-backdrop-filter: blur(<?php echo max( 0, $bp_blur - 4 ); ?>px) saturate(<?php echo max( 100, $bp_sat - 20 ); ?>%);<?php endif; ?>
            }
            .<?php echo esc_attr( $uid ); ?> .macc-content-text {
                color: inherit;
            }
            <?php // Voci con l'HTML (1.4.1488): paragrafi ed elenchi con un respiro corto, link sottolineati nel colore dei link. ?>
            .<?php echo esc_attr( $uid ); ?> .macc-content-text > :first-child { margin-top: 0; }
            .<?php echo esc_attr( $uid ); ?> .macc-content-text > :last-child { margin-bottom: 0; }
            .<?php echo esc_attr( $uid ); ?> .macc-content-text :is(p, ul, ol, blockquote, table) { margin: 0 0 .9em; }
            .<?php echo esc_attr( $uid ); ?> .macc-content-text :is(ul, ol) { padding-left: 1.25em; }
            .<?php echo esc_attr( $uid ); ?> .macc-content-text a { color: var(--olo-color-link, currentColor); text-decoration: underline; text-underline-offset: 2px; }
            <?php if ( $content_transition === 'fade' ) : ?>
            .<?php echo esc_attr( $uid ); ?> .uk-accordion-content .macc-content-inner {
                animation: macc-fade-<?php echo $uid; ?> <?php echo $speed; ?>ms ease;
            }
            @keyframes macc-fade-<?php echo $uid; ?> {
                from { opacity: 0; transform: translateY(-4px); }
                to { opacity: 1; transform: translateY(0); }
            }
            <?php elseif ( $content_transition === 'slide' ) : ?>
            .<?php echo esc_attr( $uid ); ?> .uk-accordion-content .macc-content-inner {
                animation: macc-slide-<?php echo $uid; ?> <?php echo $speed; ?>ms ease;
            }
            @keyframes macc-slide-<?php echo $uid; ?> {
                from { opacity: 0; transform: translateY(12px); }
                to { opacity: 1; transform: translateY(0); }
            }
            <?php endif; ?>
            .<?php echo esc_attr( $uid ); ?> .macc-panel-media {
                float: <?php echo $media_align; ?>;
                margin: <?php echo $media_margin; ?>;
                max-width: <?php echo $media_width; ?>%;
                width: <?php echo $media_width; ?>%;
                border-radius: <?php echo $media_radius; ?>;
                overflow: hidden;
            }
            <?php if ( $media_radius_hover_css !== '' ) : ?>.<?php echo esc_attr( $uid ); ?> .macc-panel-media{transition:border-radius 400ms cubic-bezier(.4,0,.2,1)}.<?php echo esc_attr( $uid ); ?> .macc-panel-media:hover{border-radius:<?php echo $media_radius_hover_css; ?> !important}<?php endif; ?>
            <?php /* Figli DIRETTI, e non `.macc-panel-media img`: quel selettore
                     (0,2,1) vinceva anche sull'immagine di HOVER, che sta due
                     livelli più giù dentro .olo-hover-wrap > .olo-hover-media, e
                     le imponeva height:auto scavalcando la regola condivisa
                     .olo-hover-media img{height:100%} di frontend.css (0,1,1).
                     Risultato: l'hover non era ritagliata sulla base e, se aveva
                     un'altra proporzione, sbordava o lasciava un vuoto.
                     `> .olo-hover-wrap > img` è l'immagine BASE quando il wrap
                     dell'hover c'è: deve continuare a ricevere queste regole. */ ?>
            .<?php echo esc_attr( $uid ); ?> .macc-panel-media > img,
            .<?php echo esc_attr( $uid ); ?> .macc-panel-media > .olo-hover-wrap > img,
            .<?php echo esc_attr( $uid ); ?> .macc-panel-media > video,
            .<?php echo esc_attr( $uid ); ?> .macc-panel-media > iframe {
                display: block;
                width: 100%;
                height: auto;
                border-radius: <?php echo $media_radius; ?>;
            }
            .<?php echo esc_attr( $uid ); ?> .macc-panel-media iframe {
                aspect-ratio: 16/9;
            }
            <?php if ( $acc_ratio !== '' ) : ?>
            /* La proporzione sta sull'IMG e non sul contenitore perché lo stesso
               .macc-panel-media ospita anche video e iframe, che hanno la loro forma.
               Qui il selettore resta DISCENDENTE apposta: così l'eventuale immagine
               di hover eredita lo stesso adattamento della base (l'aspect-ratio su
               di lei è inerte, ha già larghezza e altezza definite dal wrap). */
            .<?php echo esc_attr( $uid ); ?> .macc-panel-media img {
                aspect-ratio: <?php echo $acc_ratio; ?>;
                object-fit: <?php echo $acc_fit; ?>;
            }
            <?php endif; ?>
            <?php if ( $icon_pos !== 'none' ) : ?>
            .<?php echo esc_attr( $uid ); ?> .macc-icon {
                flex-shrink: 0;
                display: flex;
                align-items: center;
                <?php if ( $animate ) : ?>
                transition: transform <?php echo $speed; ?>ms ease;
                <?php endif; ?>
                <?php if ( $icon_pos === 'left' ) : ?>order: -1;<?php endif; ?>
            }
            <?php if ( $animate ) : ?>
            .<?php echo esc_attr( $uid ); ?> .uk-open .macc-icon {
                transform: rotate(<?php echo $rotation; ?>deg);
            }
            <?php endif; ?>
            <?php endif; ?>
            .<?php echo esc_attr( $uid ); ?> > li {
                <?php echo esc_attr( $li_border_decl ); ?>
                <?php if ( $gap > 0 && $panel_shadow !== '' ) : /* voci staccate: l'Ombra scelta prende il posto del separatore a ombra */ ?>
                box-shadow: <?php echo $panel_shadow; ?>;
                <?php elseif ( $s['separator_style'] === 'shadow' ) : ?>
                box-shadow: 0 1px 2px rgba(16,24,40,0.05), 0 1px 3px rgba(16,24,40,0.06);
                <?php endif; ?>
                <?php if ( $gap > 0 ) : ?>
                border-radius: <?php echo $radius_css; ?>;
                <?php endif; ?>
                transition: border-color <?php echo $speed; ?>ms ease, box-shadow <?php echo $speed; ?>ms ease, transform <?php echo $speed; ?>ms ease<?php if ( $li_border_h['transition'] !== '' ) echo ', ' . $li_border_h['transition']; ?><?php if ( $rad_h && ( $gap > 0 || $li_angoli ) ) echo ', ' . $rad_h['transition']; ?>;
                overflow: hidden;
            }
            <?php if ( $li_angoli ) : /* voci unite: gli angoli della lista che le ritaglia (vedi $li_angoli) */ ?>
            .<?php echo esc_attr( $uid ); ?> > li:first-child { border-top-left-radius: <?php echo (int) $li_angoli[0]; ?>px; border-top-right-radius: <?php echo (int) $li_angoli[1]; ?>px; }
            .<?php echo esc_attr( $uid ); ?> > li:last-child { border-bottom-right-radius: <?php echo (int) $li_angoli[2]; ?>px; border-bottom-left-radius: <?php echo (int) $li_angoli[3]; ?>px; }
            <?php if ( $rad_h ) : ?>
            .<?php echo esc_attr( $uid ); ?>:hover > li:first-child { border-top-left-radius: <?php echo (int) $rad_h['tl']; ?>px; border-top-right-radius: <?php echo (int) $rad_h['tr']; ?>px; }
            .<?php echo esc_attr( $uid ); ?>:hover > li:last-child { border-bottom-right-radius: <?php echo (int) $rad_h['br']; ?>px; border-bottom-left-radius: <?php echo (int) $rad_h['bl']; ?>px; }
            <?php endif; ?>
            <?php endif; ?>
            <?php if ( $rad_h && $gap > 0 ) : ?>
            .<?php echo esc_attr( $uid ); ?> > li:hover { border-radius: <?php echo $rad_h['css']; ?> !important; }
            .<?php echo esc_attr( $uid ); ?> > li:hover > .uk-accordion-title { border-radius: <?php echo $rad_h['tl']; ?>px <?php echo $rad_h['tr']; ?>px 0 0 !important; }
            <?php endif; ?>
            <?php
            // Panel hover lift + shadow
            $_h_shadow_map = [
                'sm' => '0 1px 2px rgba(16,24,40,0.06), 0 1px 3px rgba(16,24,40,0.08)',
                'md' => '0 4px 6px rgba(16,24,40,0.08), 0 2px 4px rgba(16,24,40,0.06)',
                'lg' => '0 12px 24px rgba(16,24,40,0.10), 0 4px 8px rgba(16,24,40,0.08)',
            ];
            if ( $panel_lift || ( isset( $_h_shadow_map[ $panel_h_shadow ] ) ) ) :
            ?>
            .<?php echo esc_attr( $uid ); ?> > li:hover {
                <?php if ( $panel_lift ) : ?>transform: translateY(-1px);<?php endif; ?>
                <?php if ( isset( $_h_shadow_map[ $panel_h_shadow ] ) ) : ?>box-shadow: <?php echo $_h_shadow_map[ $panel_h_shadow ]; ?>;<?php endif; ?>
            }
            <?php endif; ?>
            <?php if ( $gap > 0 && $li_border_decl !== '' ) : ?>
            .<?php echo esc_attr( $uid ); ?> > li.uk-open {
                <?php /* «Colore bordo voce aperta» (vuoto = il primario di sempre: prima era
                         l'unica possibilità e copriva il colore scelto per il bordo). */ ?>
                border-color: <?php echo $open_border; ?>;
                <?php /* Alone del pannello aperto ricavato dallo stesso colore; l'Ombra scelta resta sotto.
                         Con l'effetto «Neon» no: questa regola è più specifica di quella dell'effetto
                         e la voce aperta restava l'unica senza bagliore (il «Neon pulsante» è
                         un'animazione e vince da solo). */ ?>
                <?php if ( $effetto_bordo !== 'neon' ) : ?>
                box-shadow: <?php if ( $panel_shadow !== '' ) echo $panel_shadow . ', '; ?>0 1px 2px color-mix(in srgb, <?php echo $open_border; ?> 5%, transparent), 0 4px 12px color-mix(in srgb, <?php echo $open_border; ?> 8%, transparent);
                <?php endif; ?>
            }
            <?php endif; ?>
            <?php if ( $li_border_h['decls'] !== '' ) : /* dopo la voce aperta: in hover vince il bordo di hover */ ?>
            .<?php echo esc_attr( $uid ); ?> > li:hover { <?php echo esc_attr( $li_border_h['decls'] ); ?> }
            <?php if ( $gap === 0 ) : /* voci unite: l'hover (0,2,1) batteva `li + li { border-top:none }` e
                     la voce sotto il puntatore riprendeva il lato alto, doppio e di un altro colore
                     accanto al bordo basso della precedente, che resta il solo separatore */ ?>
            .<?php echo esc_attr( $uid ); ?> > li + li:hover { border-top: none; }
            <?php endif; ?>
            <?php endif; ?>

            <?php if ( $icon_shape !== 'none' ) :
                $_shape_radius = $icon_shape === 'circle' ? '50%' : '4px';
            ?>
            .<?php echo esc_attr( $uid ); ?> .macc-icon {
                width: <?php echo $icon_sh_size; ?>px;
                height: <?php echo $icon_sh_size; ?>px;
                border-radius: <?php echo $_shape_radius; ?>;
                <?php if ( $icon_sh_bg ) : ?>background: <?php echo $icon_sh_bg; ?>;<?php endif; ?>
                display: inline-flex;
                align-items: center;
                justify-content: center;
            }
            <?php endif; ?>
            .<?php echo esc_attr( $uid ); ?> > :nth-child(n+2) {
                margin-top: <?php echo $gap; ?>px;
            }
            .<?php echo esc_attr( $uid ); ?> {
                margin: 0;
            }
            <?php if ( $gap === 0 ) : ?>
            .<?php echo esc_attr( $uid ); ?> {
                border-radius: <?php echo $radius_css; ?>;
                overflow: hidden;
                <?php if ( $panel_shadow !== '' ) : /* voci unite: l'ombra è del blocco intero */ ?>box-shadow: <?php echo $panel_shadow; ?>;<?php endif; ?>
            }
            .<?php echo esc_attr( $uid ); ?> > li + li {
                border-top: none;
            }
            <?php endif; ?>

            <?php
            // I valori dei preset (colori, bordi, ombra, tipografia) arrivano nei campi
            // standard tramite TILE_PRESETS.accordion; gli effetti speciali (backdrop
            // blur, font monospace, rotazione, glow, scanlines, prompt) dai campi wow_*
            // di wowEffectsFields(). Nessun !important: tutto si modifica dall'inspector.
            echo $this->build_wow_effects_css( $s, '.' . esc_attr( $uid ) . ' > li', '.uk-accordion-title' );
            ?>
            <?php if ( ! empty( $s['wow_terminal_prompt'] ) && empty( $s['wow_disable'] ) ) : ?>
            <?php /* Prompt terminale: l'intestazione è flex e il cursore (::after) finiva in fondo,
                     dopo l'icona. Il titolo prende solo il suo spazio e il cursore lo segue;
                     l'icona a destra resta in fondo (margin-right:auto del cursore). */ ?>
            .<?php echo esc_attr( $uid ); ?> > li > .uk-accordion-title .macc-title-text { flex: 0 1 auto; }
            .<?php echo esc_attr( $uid ); ?> > li > .uk-accordion-title::after { order: 1; margin-right: auto; }
            <?php if ( $icon_pos === 'right' ) : ?>
            .<?php echo esc_attr( $uid ); ?> > li > .uk-accordion-title .macc-icon { order: 2; }
            <?php endif; ?>
            <?php endif; ?>
        </style>
        <?php // phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped ?>

        <ul class="olo-accordion uk-accordion <?php echo esc_attr( $uid ); ?>" uk-accordion="<?php echo esc_attr( $multiple ); ?>; animation: <?php echo (int) $speed; ?>">
            <?php foreach ( $panels as $i => $panel ) :
                $is_open    = in_array( $i, $open_indices, true );
                $panel_img  = $panel['image'] ?? '';
                $panel_vid  = $panel['video'] ?? '';
                $panel_icon = $panel['icon'] ?? '';
                $has_media  = ! empty( $panel_vid ) || ! empty( $panel_img );
            ?>
            <li <?php echo $is_open ? 'class="uk-open"' : ''; ?>>
                <a class="uk-accordion-title" id="<?php echo esc_attr( $uid . '-title-' . $i ); ?>" href="#" role="button" aria-expanded="<?php echo $is_open ? 'true' : 'false'; ?>" aria-controls="<?php echo esc_attr( $uid . '-panel-' . $i ); ?>">
                    <?php if ( ! empty( $panel_icon ) ) : ?>
                        <span class="macc-panel-icon">
                            <?php if ( preg_match( '/^[a-z][a-z0-9-]*$/', $panel_icon ) ) : ?>
                                <?php echo $this->render_icon_html( $panel_icon ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- render_icon_html(): nome e attributi passati da esc_attr, SVG dalla libreria delle icone ?>
                            <?php else : ?>
                                <?php echo esc_html( $panel_icon ); ?>
                            <?php endif; ?>
                        </span>
                    <?php endif; ?>
                    <?php list( $at_tfx_cls, $at_tfx_data ) = $this->tfx_attrs( $s, 'title', wp_strip_all_tags( $panel['title'] ?? '' ) ); ?>
                    <span class="macc-title-text<?php echo $at_tfx_cls; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- tfx_attrs() fragments are escaped internally (sanitize_html_class/esc_attr); title via wp_kses_post() ?>"<?php echo $at_tfx_data; ?>><?php echo wp_kses_post( $panel['title'] ); ?></span>
                    <?php if ( $icon_pos !== 'none' ) : ?>
                        <span class="macc-icon"><?php echo $icon_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG markup from the hardcoded get_icon_svg() map ?></span>
                    <?php endif; ?>
                </a>
                <div class="uk-accordion-content" id="<?php echo esc_attr( $uid . '-panel-' . $i ); ?>" role="region" aria-labelledby="<?php echo esc_attr( $uid . '-title-' . $i ); ?>">
                    <div class="macc-content-inner">
                        <?php $widget_html = $this->render_widget_template( $panel['widget_template_id'] ?? 0 ); ?>
                        <?php if ( $widget_html ) : ?>
                            <div class="olo-item-widget"><?php echo $widget_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML produced by render_widget_template() (internal template renderer, escapes its own output) ?></div>
                        <?php endif; ?>
                        <?php if ( $has_media ) : ?>
                            <div class="macc-panel-media">
                                <?php if ( ! empty( $panel_vid ) ) :
                                    $embed = $this->get_video_embed( $panel_vid );
                                    echo $embed; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- iframe/video HTML built by get_video_embed() with esc_attr()/esc_url() internally
                                endif; ?>
                                <?php if ( ! empty( $panel_img ) ) : ?>
                                    <?php
                                    $acc_img = '<img src="' . esc_url( $panel_img ) . '" alt="' . esc_attr( wp_strip_all_tags( $panel['title'] ?? '' ) ) . '" loading="lazy" style="object-position:' . esc_attr( Olobuild_Tile_Utils::css_pos( $s, 'object_position' ) ) . '" />';
                                    echo $this->render_hover_wrap( $acc_img, $panel['hover_image'] ?? '', '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $acc_img built with esc_url()/esc_attr() above; render_hover_wrap() escapes hover media URLs internally
                                    ?>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                        <?php
                        $acc_content_plain = wp_strip_all_tags( $panel['content'] );
                        list( $ac_tfx_cls, $ac_tfx_data ) = $this->tfx_attrs( $s, 'content', $acc_content_plain );
                        ?>
                        <div class="macc-content-text<?php echo $ac_tfx_cls; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- tfx_attrs() fragments are escaped internally (sanitize_html_class/esc_attr); contenuto_voce(): esc_html()'d plain text or wp_kses_post()'d HTML ?>"<?php echo $ac_tfx_data; ?>><?php echo $this->contenuto_voce( $panel['content'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- contenuto_voce() escapes (esc_html / wp_kses_post) ?></div>
                        <?php if ( $has_media ) : ?>
                            <div style="clear:both"></div>
                        <?php endif; ?>
                    </div>
                </div>
            </li>
            <?php endforeach; ?>
        </ul>

        <?php if ( ! empty( $s['faq_schema'] ) && $count > 0 ) : ?>
        <script type="application/ld+json">
        <?php
            $faq_entities = [];
            foreach ( $panels as $panel ) {
                $faq_entities[] = [
                    '@type'          => 'Question',
                    'name'           => wp_strip_all_tags( $panel['title'] ),
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text'  => wp_strip_all_tags( $panel['content'] ),
                    ],
                ];
            }
            echo wp_json_encode( [ // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- inline JSON-LD in <script> built by wp_json_encode() from wp_strip_all_tags()'d strings
                '@context'   => 'https://schema.org',
                '@type'      => 'FAQPage',
                'mainEntity' => $faq_entities,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT );
        ?>
        </script>
        <?php endif; ?>

        <?php
        $tfx_css = $this->tfx_css( $s, '.' . $uid );
        if ( $tfx_css ) echo '<style>' . $tfx_css . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS generated by Olobuild_Text_Effects::css() from whitelisted effects, sanitized colors and integer timings
        $this->tfx_print_script();
        // Bordo: col separatore «Bordo» base e hover sono già sulle voci (sopra) e qui
        // restano solo gli effetti, sulle voci; con gli altri separatori tutto sulla lista.
        // Il bagliore (neon, neon pulsante) a voci unite va sulla lista, come raggio e
        // ombra: sulle voci l'overflow:hidden della lista lo tagliava e restava solo un
        // alone nelle giunture. I gradienti (border-image) restano sulle voci, che hanno il bordo.
        if ( $sep_bordo ) {
            $border_css        = '';
            $border_hover_css  = '';
            $eff_sel           = ( $gap === 0 && in_array( $effetto_bordo, [ 'neon', 'neon-pulse' ], true ) ) ? ".{$uid}" : ".{$uid} > li";
            $border_effect_css = $this->build_border_effect_css( $eff_sel, $li_border_base, $s );
        } else {
            $border_css        = $this->build_border_css( $s['border'] ?? [] );
            $border_hover_css  = $this->build_border_hover_css( ".{$uid}", $s['border'] ?? [], $s['border_hover'] ?? [], intval( $s['border_hover_duration'] ?? 300 ) );
            $border_effect_css = $this->build_border_effect_css( ".{$uid}", $s['border'] ?? [], $s );
        }
        // Raggio in hover a voci unite (gap 0) = sulla lista, che è anche l'elemento del bordo: ne riprende la transizione.
        $radius_hover_css  = $gap === 0 ? Olobuild_Tile_Utils::radius_hover_rules( ".{$uid}", $s, 'border_radius_hover', Olobuild_Tile_Utils::transizione_di( $border_hover_css ) ) : '';
        if ( $border_css || $border_hover_css || $border_effect_css || $radius_hover_css ) {
            echo '<style>';
            if ( $border_css ) echo ".{$uid}{{$border_css}}"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS generated by Olobuild_Tile_Base::build_border_css() from sanitized settings; $uid is internally generated
            echo $border_hover_css . $border_effect_css . $radius_hover_css . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS generated by Olobuild_Tile_Base::build_border_hover_css()/build_border_effect_css() from sanitized settings; radius rules from Olobuild_Tile_Utils::radius_hover_rules() (integer px)
        }
        return ob_get_clean();
    }

    /**
     * Il contenuto di una voce (1.4.1488, utente: «Sì, correggilo»). Prima la Fisarmonica toglieva sempre l'HTML
     * (wp_strip_all_tags + nl2br, dal 30/04/2026): grassetti, link, elenchi e paragrafi si perdevano e il testo usciva
     * attaccato. Testo semplice (il campo della voce è un'area di testo): resa di sempre, a capo → <br>, così le
     * fisarmoniche già fatte non cambiano. HTML: pulito con wp_kses_post() (safe_richtext_content); con soli marcatori
     * in linea gli a capo scritti a mano restano. Come contenuto_scheda() dello Switcher.
     *
     * @param string $raw Contenuto salvato.
     * @return string HTML sicuro.
     */
    private function contenuto_voce( $raw ) {
        $raw = (string) $raw;
        if ( ! preg_match( '/<\/?(?:p|br|strong|b|em|i|u|s|a|span|mark|small|sub|sup|code|ul|ol|li|h[1-6]|blockquote|pre|hr|div|img|figure|table)\b/i', $raw ) ) {
            return nl2br( esc_html( wp_strip_all_tags( $raw ) ) );
        }
        $html = $this->safe_richtext_content( $raw );
        if ( ! preg_match( '/<(?:p|div|ul|ol|li|h[1-6]|blockquote|pre|hr|figure|table)\b/i', $html ) ) {
            $html = nl2br( $html );
        }
        return $html;
    }

    /**
     * Parse panels from JSON array or legacy string format.
     */
    private function parse_panels( $raw ) {
        // New format: already an array of objects
        if ( is_array( $raw ) ) {
            $panels = [];
            foreach ( $raw as $item ) {
                if ( is_array( $item ) && ! empty( $item['title'] ) ) {
                    $panels[] = [
                        'title'              => $item['title'],
                        'content'            => $item['content'] ?? '',
                        'image'              => $item['image'] ?? '',
                        'hover_image'        => $item['hover_image'] ?? '',
                        'video'              => $item['video'] ?? '',
                        'icon'               => $item['icon'] ?? '',
                        'widget_template_id' => absint( $item['widget_template_id'] ?? 0 ),
                    ];
                }
            }
            return $panels;
        }

        // Legacy format: string with --- delimiter
        if ( is_string( $raw ) && ! empty( $raw ) ) {
            $panels = [];
            $blocks = preg_split( '/^---$/m', $raw );
            foreach ( $blocks as $block ) {
                $lines = array_filter( array_map( 'trim', explode( "\n", trim( $block ) ) ) );
                $lines = array_values( $lines );
                if ( count( $lines ) >= 2 ) {
                    $title  = array_shift( $lines );
                    $panels[] = [ 'title' => $title, 'content' => implode( "\n", $lines ) ];
                } elseif ( count( $lines ) === 1 ) {
                    $panels[] = [ 'title' => $lines[0], 'content' => '' ];
                }
            }
            return $panels;
        }

        return [];
    }

    /**
     * Convert a video URL to embeddable HTML (YouTube, Vimeo, or direct file).
     */
    private function get_video_embed( $url ) {
        $url = trim( $url );

        // YouTube
        if ( preg_match( '/(?:youtube\.com\/(?:watch\?v=|embed\/|shorts\/)|youtu\.be\/)([a-zA-Z0-9_-]{11})/', $url, $m ) ) {
            return '<iframe' . Olobuild_Video_Clic::attr( 'https://www.youtube-nocookie.com/embed/' . $m[1], $url ) . ' frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen loading="lazy"></iframe>';
        }

        // Vimeo
        if ( preg_match( '/vimeo\.com\/(\d+)/', $url, $m ) ) {
            return '<iframe' . Olobuild_Video_Clic::attr( 'https://player.vimeo.com/video/' . $m[1] . '?dnt=1', $url ) . ' frameborder="0" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen loading="lazy"></iframe>';
        }

        // Direct video file
        $ext = strtolower( pathinfo( wp_parse_url( $url, PHP_URL_PATH ) ?: '', PATHINFO_EXTENSION ) );
        $mime_map = [ 'mp4' => 'video/mp4', 'webm' => 'video/webm', 'ogg' => 'video/ogg' ];
        $mime = $mime_map[ $ext ] ?? 'video/mp4';
        return '<video controls preload="metadata"><source src="' . esc_url( $url ) . '" type="' . esc_attr( $mime ) . '"></video>';
    }

    /**
     * Get SVG icon markup for accordion.
     */
    private function get_icon_svg( $style ) {
        switch ( $style ) {
            case 'plus':
                return '<svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M8 3v10M3 8h10" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>';
            case 'arrow':
                return '<svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M8 3v10m0 0l-3-3m3 3l3-3" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
            case 'caret':
                return '<svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M4 6l4 5 4-5" fill="currentColor"/></svg>';
            case 'chevron':
            default:
                return '<svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M4 6l4 4 4-4" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
        }
    }
}
