<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Olobuild_Form_Tile extends Olobuild_Tile_Base {

    protected $type     = 'form';
    protected $name     = 'Form Contatti';
    protected $icon     = 'dashicons-email-alt';
    protected $category = 'marketing';
    protected $defaults = [
        'preset' => 'custom',
        'fields' => [
            [ 'field_type' => 'text', 'label' => 'Nome', 'placeholder' => 'Il tuo nome', 'name' => 'nome', 'required' => true, 'width' => '1-2', 'options' => '', 'icon' => 'user' ],
            [ 'field_type' => 'email', 'label' => 'Email', 'placeholder' => 'La tua email', 'name' => 'email', 'required' => true, 'width' => '1-2', 'options' => '', 'icon' => 'mail' ],
            [ 'field_type' => 'text', 'label' => 'Oggetto', 'placeholder' => 'Oggetto del messaggio', 'name' => 'oggetto', 'required' => false, 'width' => '1-1', 'options' => '', 'icon' => '' ],
            [ 'field_type' => 'textarea', 'label' => 'Messaggio', 'placeholder' => 'Scrivi il tuo messaggio...', 'name' => 'messaggio', 'required' => true, 'width' => '1-1', 'options' => '', 'icon' => '' ],
        ],
        'email_to'          => '',
        'email_cc'          => '',
        'email_from_name'   => '',
        'email_subject'     => 'Nuovo messaggio dal sito',
        'success_message'   => 'Messaggio inviato con successo! Ti risponderemo al più presto.',
        'error_message'     => 'Si è verificato un errore. Riprova più tardi.',
        'redirect_url'      => '',
        'success_animation' => 'slide-top-small',
        'error_animation'   => 'shake',
        'auto_reply'        => false,
        'auto_reply_subject'=> 'Grazie per averci contattato',
        'auto_reply_message'=> 'Abbiamo ricevuto il tuo messaggio e ti risponderemo al più presto.',
        // Nella conferma anche quello che la persona ha scritto, campo per campo (1.4.1506): chi chiede un
        // preventivo ritrova le sue scelte, e rispondendo scrive al destinatario del modulo.
        'auto_reply_copia'        => false,
        'auto_reply_copia_titolo' => 'Ecco cosa ci hai scritto',
        'submit_text'       => 'Invia messaggio',
        'submit_icon'       => '',
        'submit_icon_pos'   => 'left',
        'submit_alignment'  => 'left',
        'submit_full_width' => false,
        'form_max_width'    => '0',
        'form_align'        => 'left',
        'form_layout'       => 'stacked',
        'label_color'       => '',
        'label_size'        => '14',
        'label_weight'      => '500',
        'label_transform'   => '',
        'label_letter_spacing' => '',
        'label_font_family' => '',
        'input_bg'          => '',
        'input_color'       => '',
        'input_border_color'=> '',
        'input_border_width'=> '1',
        'input_border_style'=> 'box',
        'input_font_family' => '',
        'input_radius'      => '6',
        'input_size'        => 'default',
        'input_focus_border'=> '',
        'input_focus_shadow'=> true,
        'input_placeholder_opacity' => '0.4',
        'gap'               => '16',
        'submit_bg'         => '',
        'submit_color'      => 'var(--olo-color-primary-contrast)',
        'submit_radius'     => '6',
        'submit_padding_x'  => '32',
        'submit_padding_y'  => '14',
        'submit_font_size'  => '16',
        'submit_font_weight'=> '600',
        'submit_hover_bg'   => '',
        'submit_border_width' => '0',
        'submit_border_color' => '',
        'submit_hover_border_color' => '',
        'submit_letter_spacing' => '0.3',
        'submit_text_transform' => 'none',
        'submit_font_family' => '',
        'check_accent_color' => '',
        'check_bg'           => '',
        'check_border_color' => '',
        'check_size'         => '18',
        'check_label_gap'    => '8',
        'honeypot'          => true,
        'rate_limit'        => true,
        'rate_limit_max'    => '5',
        'rate_limit_window' => '60',
        'privacy_checkbox'  => false,
        'privacy_text'      => 'Accetto il trattamento dei dati personali secondo la <a href="/privacy-policy">Privacy Policy</a>',
        // 1.4.1509: la casella facoltativa della newsletter, quando c'è OLOnews (iscrive col doppio consenso)
        'newsletter_olonews' => false,
        'newsletter_testo'   => 'Voglio ricevere la newsletter',
        'enable_multistep'  => false,
        'step_style'        => 'progress',
        'step_labels'       => '',
        'enable_conditions' => false,
        'recaptcha_enabled' => false,
        'mailchimp_enabled' => false,
        'mailchimp_list_id' => '',
        'mailchimp_email_field' => 'email',
        'mailchimp_merge_fields' => '',
        'webhook_enabled'   => false,
        'webhook_url'       => '',
        'webhook_method'    => 'POST',
        'hubspot_enabled'   => false,
        'hubspot_portal_id' => '',
        'hubspot_form_guid' => '',
        'hubspot_email_field' => 'email',
        'hubspot_field_map'   => '',
        'activecampaign_enabled'     => false,
        'activecampaign_list_id'     => '',
        'activecampaign_email_field' => 'email',
        'convertkit_enabled'     => false,
        'convertkit_form_id'     => '',
        'convertkit_email_field' => 'email',
        'brevo_enabled'     => false,
        'brevo_list_id'     => '',
        'brevo_email_field' => 'email',
        'file_max_size'     => '5',
        'file_types'        => '.pdf,.doc,.docx,.jpg,.png',
        'store_submissions' => false,
        // Nome del modulo (raggruppa gli invii) e Numero massimo di invii: raggiunto, al posto del modulo
        // compare limit_message. 0 = nessun limite.
        'form_name'         => '',
        'submissions_limit' => 0,
        'limit_message'     => 'Il modulo è chiuso: sono arrivati tutti gli invii previsti.',
        // Posti a numero chiuso (1.4.685): gli ammessi si segnano nella pagina Invii; arrivati al totale il
        // modulo si chiude, sopra i campi c'è il testo dei posti. 0 = spento (il modulo resta com'era).
        'seats_total'           => 0,
        'seats_month'           => 0,
        'seats_text'            => '',
        'seats_month_full_text' => '',
        // Controllo della pagina allegata (prova d'ingresso, 1.4.685): spento = com'era.
        'page_check'        => false,
        'page_check_scope'  => 'sandbox',
        'page_min_tiles'    => 8,
        'page_min_sections' => 3,
        'page_min_personal' => 50,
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

    /** Il nome di un parametro dell'indirizzo per «Valore dall'indirizzo»: lettere, cifre, - e _, o ''. */
    private static function nome_param( $v ) {
        return substr( (string) preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $v ), 0, 40 );
    }

    /**
     * Lo script che scrive nei campi con «Valore dall'indirizzo» il valore del parametro (…?prodotto=LR-240):
     * un campo nascosto lo prende sempre, gli altri solo se sono vuoti; una scelta (select/radio) si sceglie se
     * il valore c'è fra le opzioni. Una volta per pagina; niente && (wptexturize).
     * Anche al clic su un link alla stessa pagina col parametro e un'ancora (…?opera=Undici#visione, il pulsante
     * di richiesta di una scheda prodotto): lo scorrimento morbido non ricarica la pagina, e il campo restava vuoto.
     * Dal clic il valore si scrive anche sopra quello che c'era: è la scelta appena fatta.
     */
    private static function script_param() {
        static $fatto = false;
        if ( $fatto ) {
            return '';
        }
        $fatto = true;
        return <<<'JS'
(function(){
function riempi(q,forza){
[].forEach.call(document.querySelectorAll("[data-olo-param]"),function(el){
var v=q.get(el.getAttribute("data-olo-param"));if(v===null){return;}v=String(v).slice(0,200);
var campi=/^(INPUT|SELECT|TEXTAREA)$/.test(el.tagName)?[el]:[].slice.call(el.querySelectorAll("input,select,textarea"));
campi.forEach(function(c){var tipo=(c.type||"").toLowerCase();var cambiato=false;
if(tipo==="radio"){if(c.value===v){c.checked=true;cambiato=true;}}
else if(c.tagName==="SELECT"){[].forEach.call(c.options,function(o){if(o.value===v){c.value=o.value;cambiato=true;}else if(o.text===v){c.value=o.value;cambiato=true;}});}
else if(tipo==="hidden"){c.value=v;cambiato=true;}
else if(tipo!=="file"){if(tipo!=="checkbox"){if(forza||!c.value){c.value=v;cambiato=true;}}}
if(cambiato){c.dispatchEvent(new Event("input",{bubbles:true}));c.dispatchEvent(new Event("change",{bubbles:true}));}});});}
var q;try{q=new URLSearchParams(location.search);}catch(e){return;}
riempi(q,false);
document.addEventListener("click",function(ev){
var a=ev.target.closest?ev.target.closest("a[href]"):null;if(!a){return;}
var u;try{u=new URL(a.getAttribute("href"),location.href);}catch(e){return;}
if(u.origin!==location.origin){return;}if(u.pathname!==location.pathname){return;}if(!u.search){return;}
riempi(new URLSearchParams(u.search),true);},true);
})();
JS;
    }

    /**
     * Il link «/privacy-policy» del testo del consenso (il predefinito e quello dei temi) è relativo alla radice: su
     * un sito in una sottocartella portava fuori dal sito. Diventa la pagina privacy di WordPress se è pubblicata,
     * altrimenti /privacy-policy/ del sito. Solo quell'href esatto: ogni altro link resta com'è.
     */
    private static function link_privacy( $testo ) {
        $testo = (string) $testo;
        if ( false === strpos( $testo, 'href="/privacy-policy"' ) ) {
            return $testo;
        }
        $url = function_exists( 'get_privacy_policy_url' ) ? (string) get_privacy_policy_url() : '';
        if ( '' === $url ) {
            $url = home_url( '/privacy-policy/' );
        }
        return str_replace( 'href="/privacy-policy"', 'href="' . esc_url( $url ) . '"', $testo );
    }

    /** Il messaggio a modulo chiuso (invii arrivati al massimo, o posti tutti assegnati). */
    private function modulo_chiuso( array $s ) {
        return '<div class="olo-form-chiuso" role="status" style="padding:1.2em 1.35em;border-radius:.65em;border:1px solid color-mix(in srgb, currentColor 18%, transparent);font-size:15px;line-height:1.6">'
            . esc_html( (string) ( $s['limit_message'] ?? '' ) ?: $this->defaults['limit_message'] ) . '</div>';
    }

    public function render( $settings ) {
        $s   = wp_parse_args( $settings, $this->defaults );
        $uid = 'olo-form-' . wp_rand( 10000, 99999 );

        $fields = is_array( $s['fields'] ) ? $s['fields'] : [];
        if ( empty( $fields ) ) {
            return '';
        }

        // Numero massimo di invii raggiunto: al posto del modulo il messaggio a modulo chiuso.
        $nome_modulo = sanitize_text_field( (string) ( $s['form_name'] ?? '' ) );
        $limite      = absint( $s['submissions_limit'] ?? 0 );
        if ( '' !== $nome_modulo && $limite > 0 && class_exists( 'Olobuild_Form_Submissions' )
            && Olobuild_Form_Submissions::count_for( $nome_modulo ) >= $limite ) {
            return $this->modulo_chiuso( $s );
        }

        // Posti a numero chiuso: il modulo si ricorda fra quelli a posti (pagina Invii, shortcode [olo_posti]),
        // si chiude quando gli ammessi arrivano al totale e sopra i campi dice quanti posti restano.
        $posti_totale = absint( $s['seats_total'] ?? 0 );
        $posti_mese   = absint( $s['seats_month'] ?? 0 );
        $posti_html   = '';
        if ( '' !== $nome_modulo && class_exists( 'Olobuild_Form_Submissions' ) ) {
            Olobuild_Form_Submissions::registra_posti( $nome_modulo, $posti_totale, $posti_mese );
            if ( $posti_totale > 0 ) {
                $posti = Olobuild_Form_Submissions::posti( $nome_modulo, $posti_totale, $posti_mese );
                if ( $posti['restano'] <= 0 ) {
                    return $this->modulo_chiuso( $s );
                }
                $posti_html = '<p class="olo-form-posti" role="status">' . esc_html( Olobuild_Form_Submissions::testo_posti(
                    $posti,
                    (string) ( $s['seats_text'] ?? '' ),
                    (string) ( $s['seats_month_full_text'] ?? '' )
                ) ) . '</p>';
            }
        } else {
            $posti_totale = 0;
        }

        // ── Settings ──
        $gap         = absint( $s['gap'] ) ?: 16;
        $bw          = absint( $s['input_border_width'] );
        $radius      = $this->build_border_radius_css( $s["input_radius"] );
        $radius_hover_css = Olobuild_Tile_Utils::radius_force_css( $s['input_radius_hover'] ?? null );
        // Il raggio in hover vale con «Riquadro» e con «Senza bordo» (dove il raggio di base agisce
        // e con lo sfondo si vede): prima usciva solo col riquadro. Con «Solo linea sotto» no, lì
        // i campi hanno angoli vivi.
        $label_color =$this->safe_color_css( $s['label_color'] ) ?: 'var(--olo-color-text, #374151)';
        // Messaggi sotto i campi: il rosso del tema (token danger) portato per il 30% verso il colore delle
        // etichette, che il tema sceglie leggibile sul fondo del modulo. Il token della Palette è #EF4444 (3,8:1
        // sul bianco a 12 px); così 6:1 sui temi chiari e quasi 5:1 su quelli scuri. Senza token, #C62828 (5,6:1).
        $err_color   = 'color-mix(in srgb, var(--olo-color-danger, #C62828) 70%, ' . ( in_array( strtolower( $label_color ), [ 'inherit', 'initial' ], true ) ? 'currentColor' : $label_color ) . ')';
        $label_size  = absint( $s['label_size'] ) ?: 14;
        $label_weight= (string) ( $s['label_weight'] ?: '500' );
        if ( ! preg_match( '/^[a-z0-9]+$/i', $label_weight ) ) {
            $label_weight = '500'; // Only numeric weights / CSS keywords are valid here.
        }
        $label_tt    = in_array( $s['label_transform'] ?? '', [ 'none', 'uppercase', 'lowercase', 'capitalize' ], true ) ? ( $s['label_transform'] ?? '' ) : '';
        $label_ls    = floatval( $s['label_letter_spacing'] ?? 0 );
        // Font-family: ruoli del tema (var(--olo-font-family-…) e i codici storici), stack
        // web-safe e nomi di font passano da resolve_font_family(). Il filtro di prima toglieva
        // le parentesi: «Titoli (tema)» diventava «var--olo-font-family-heading» e il browser
        // ripiegava su sans-serif. Il nome singolo resta quotato con la riserva, come prima.
        $mk_font = function( $v ) {
            $css = $this->resolve_font_family( $v );
            if ( $css === '' || $css === 'inherit' ) return $css;
            return ( strpbrk( $css, ',\'"(' ) !== false ) ? $css : "'" . $css . "', sans-serif";
        };
        $label_ff    = $mk_font( $s['label_font_family'] ?? '' );
        // Pulsante e campi senza un font scelto ereditano quello della pagina: i controlli dei
        // moduli non lo ereditano da soli, e il pulsante usciva in Arial accanto al testo del tema.
        $input_ff    = $mk_font( $s['input_font_family'] ?? '' ) ?: 'inherit';
        $submit_ff   = $mk_font( $s['submit_font_family'] ?? '' ) ?: 'inherit';
        // Stile bordo input: box (tutti i lati) | underline (solo sotto) | none.
        $border_style = in_array( $s['input_border_style'] ?? 'box', [ 'box', 'underline', 'none' ], true ) ? ( $s['input_border_style'] ?? 'box' ) : 'box';
        // In underline/none lo sfondo di default è trasparente (look editoriale su sezioni scure);
        // resta sovrascrivibile da input_bg esplicito.
        $input_bg    = $this->safe_color_css( $s['input_bg'] );
        if ( $input_bg === '' ) {
            $input_bg = ( $border_style === 'box' ) ? 'var(--olo-color-background, #FFFFFF)' : 'transparent';
        }
        $input_color = $this->safe_color_css( $s['input_color'] ) ?: 'var(--olo-color-text, #374151)';
        $input_bc    = $this->safe_color_css( $s['input_border_color'] ) ?: 'var(--olo-color-border, #E5E7EB)';
        $focus_bc    = $this->safe_color_css( $s['input_focus_border'] );
        $focus_shadow= ! empty( $s['input_focus_shadow'] );
        // «Bordo campi» (controllo completo): spessore e colore arrivano dalle chiavi piatte, che
        // il ponte tiene allineate e che i preset scrivono; dal controllo si leggono il tratto (tutti
        // e sei, incasso e rilievo compresi) e i lati diversi, che le chiavi piatte non sanno dire
        // (prima tratteggio e lati non agivano). Il tratto vale anche per pulsante file, selettore
        // colore e riquadro del calcolo, che prendono spessore e colore dallo stesso bordo.
        // I lati valgono solo se il più spesso coincide con lo spessore piatto: dopo un preset il
        // controllo salvato è vecchio, e vince il preset.
        $in_border = $s['input_border'] ?? null;
        $in_set    = is_array( $in_border ) && Olobuild_Tile_Utils::border_is_set( $in_border );
        $in_tratto = ( $in_set && preg_match( '/^(solid|dashed|dotted|double|groove|ridge)$/', (string) ( $in_border['style'] ?? '' ) ) ) ? $in_border['style'] : 'solid';
        $in_lati   = '';
        if ( $in_set ) {
            $in_w = [];
            foreach ( [ 'top', 'right', 'bottom', 'left' ] as $lato ) {
                $in_w[ $lato ] = max( 0, intval( $in_border[ $lato ] ?? 0 ) );
            }
            if ( max( $in_w ) === $bw && count( array_unique( $in_w ) ) > 1 ) {
                $in_lati = Olobuild_Tile_Utils::border_css( [ 'top' => $in_w['top'], 'right' => $in_w['right'], 'bottom' => $in_w['bottom'], 'left' => $in_w['left'], 'style' => $in_tratto, 'color' => $input_bc ] );
            }
        }
        // Dichiarazione bordo input in base alla variante (box / underline / none).
        // !important su underline/none: il tile DEVE vincere su eventuali regole del tema che
        // stilano input[type=...] con sfondo/bordo (ma non le textarea → asimmetria visibile).
        $imp = ( $border_style === 'box' ) ? '' : ' !important';
        if ( $border_style === 'underline' ) {
            $input_border_decl = 'border:0' . $imp . ';border-bottom:' . $bw . 'px ' . $in_tratto . ' ' . $input_bc . $imp . ';border-radius:0' . $imp . ';padding-left:0' . $imp . ';padding-right:0' . $imp;
        } elseif ( $border_style === 'none' ) {
            $input_border_decl = 'border:0' . $imp . ';border-radius:' . $radius . $imp;
        } elseif ( $in_lati !== '' ) {
            $input_border_decl = 'border:0;' . rtrim( $in_lati, ';' ) . ';border-radius:' . $radius;
        } else {
            $input_border_decl = 'border:' . $bw . 'px ' . $in_tratto . ' ' . $input_bc . ';border-radius:' . $radius;
        }
        $ph_opacity  = floatval( $s['input_placeholder_opacity'] ) ?: 0.4;
        $btn_bg      = $this->safe_color_css( $s['submit_bg'] );
        $btn_color   = $this->safe_color_css( $s['submit_color'] );
        $btn_hover   = $this->safe_color_css( $s['submit_hover_bg'] );
        // Il form non ha un colore del testo in hover: sul fondo in hover scelto il testo di sempre
        // poteva sparire (giallo su ocra 1,5:1). Se non si legge, il chiaro o lo scuro della Palette.
        $btn_hover_fg = $btn_hover ? Olobuild_Tile_Utils::testo_su_fondo( $btn_hover, $btn_color ?: '#FFFFFF' ) : '';
        $btn_bg_dur  = Olobuild_Tile_Utils::durata_hover( $s, 'submit_bg_hover_duration', '0.2s' );
        $btn_radius  = $this->build_border_radius_css( $s["submit_radius"] );
        $btn_radius_hover_css = Olobuild_Tile_Utils::radius_force_css( $s['submit_radius_hover'] ?? null );
        $btn_px      = absint( $s['submit_padding_x'] ) ?: 32;
        $btn_py      = absint( $s['submit_padding_y'] ) ?: 14;
        // «Padding pulsante» (4 lati) sopra le due chiavi piatte storiche, che restano la
        // ricaduta: prima il pulsante non aveva un controllo, e il «Padding» nella sua zona
        // imbottiva l'intero modulo.
        $btn_pad     = Olobuild_Tile_Utils::spacing_sides( $s['submit_padding'] ?? null, [ 'y' => $btn_py, 'x' => $btn_px ], [ 14, 32, 14, 32 ] );
        $btn_fs      = absint( $s['submit_font_size'] ) ?: 16;
        $btn_fw      = absint( $s['submit_font_weight'] ) ?: 600;
        $btn_full    = ! empty( $s['submit_full_width'] );
        // Bordo pulsante: il controllo salva il bordo intero in `submit_border` (lati, stile,
        // colore) e il ponte ricopia spessore e colore nelle chiavi piatte storiche, che
        // restano la ricaduta per i template salvati prima del controllo.
        $btn_bc      = $this->safe_color_css( $s['submit_border_color'] ) ?: 'var(--olo-color-primary, #e1474f)';
        $btn_border  = $s['submit_border'] ?? null;
        if ( is_array( $btn_border ) && Olobuild_Tile_Utils::border_is_set( $btn_border ) ) {
            $btn_border['color'] = $this->safe_color_css( $btn_border['color'] ?? '' ) ?: $btn_bc;
        } else {
            $btn_w      = absint( $s['submit_border_width'] );
            $btn_border = [ 'top' => $btn_w, 'right' => $btn_w, 'bottom' => $btn_w, 'left' => $btn_w, 'style' => 'solid', 'color' => $btn_bc ];
        }
        $btn_border_css = Olobuild_Tile_Utils::border_css( $btn_border );
        // Hover: bordo intero dallo stato Hover del controllo; nei template storici la sola
        // stringa colore, e lati e stile restano quelli del bordo normale.
        $btn_hb = $s['submit_hover_border_color'] ?? '';
        $btn_hb = is_array( $btn_hb ) ? $btn_hb : [ 'color' => $btn_hb ];
        $btn_hb['color'] = $this->safe_color_css( $btn_hb['color'] ?? '' );
        if ( ! preg_match( '/^(solid|dashed|dotted|double|groove|ridge|inset|outset|none|hidden)?$/', (string) ( $btn_hb['style'] ?? '' ) ) ) {
            $btn_hb['style'] = '';
        }
        $btn_hover_border = $this->build_border_hover_props( $btn_border, $btn_hb, absint( $s['submit_border_hover_duration'] ?? 200 ) ?: 200 );
        // Senza bordo normale un «border:0px» in hover non disegnerebbe niente (colore storico
        // senza spessore). CON bordo normale invece i lati a 0 lo tolgono in hover, come mostra il controllo.
        if ( $btn_border_css === '' && strpos( $btn_hover_border['decls'], 'border:0px ' ) === 0 ) {
            $btn_hover_border = [ 'decls' => '', 'transition' => '' ];
        }
        // «Indietro» dei passi: secondario, a contorno col colore del pulsante e il testo delle etichette (sempre
        // leggibile sul fondo del modulo). Il contorno ha lo spessore del bordo dei campi; se il pulsante ha già un
        // bordo suo, fa da contorno quello.
        $btn_main     = $btn_bg ?: 'var(--olo-color-primary, #e1474f)';
        $prev_outline = ( $btn_border_css === '' ) ? 'inset 0 0 0 ' . max( 1, min( 3, $bw ) ) . 'px ' . $btn_main : '';
        $btn_ls      = floatval( $s['submit_letter_spacing'] );
        $btn_tt      = in_array( $s['submit_text_transform'], [ 'none', 'uppercase', 'lowercase', 'capitalize' ], true ) ? $s['submit_text_transform'] : 'none';
        $btn_icon    = sanitize_text_field( $s['submit_icon'] ?? '' );
        $btn_icon_pos= $s['submit_icon_pos'] ?? 'left';
        $chk_accent  = $this->safe_color_css( $s['check_accent_color'] );
        $chk_bg      = $this->safe_color_css( $s['check_bg'] );
        $chk_bc      = $this->safe_color_css( $s['check_border_color'] );
        $chk_size    = absint( $s['check_size'] ) ?: 18;
        $chk_gap     = absint( $s['check_label_gap'] ) ?: 8;
        $is_floating = ( $s['form_layout'] === 'floating' );
        $max_w       = absint( $s['form_max_width'] );
        $form_align  = $s['form_align'] ?? 'left';
        $succ_anim   = sanitize_text_field( $s['success_animation'] ?? 'slide-top-small' );
        $err_anim    = sanitize_text_field( $s['error_animation'] ?? 'shake' );

        $size_class = '';
        if ( $s['input_size'] === 'small' )  $size_class = ' uk-form-small';
        if ( $s['input_size'] === 'large' )  $size_class = ' uk-form-large';

        // Multi-step setup
        $is_multistep = ! empty( $s['enable_multistep'] );
        $step_style   = $s['step_style'] ?? 'progress';
        // Le condizioni valgono appena un campo ne ha una: prima servivano ANCHE l'interruttore «Abilita condizioni», in
        // un'altra sezione, e senza la condizione scelta nel campo restava muta (16 nov 2026). La chiave storica resta.
        $has_conditions = ! empty( $s['enable_conditions'] );
        if ( ! $has_conditions && is_array( $s['fields'] ?? null ) ) {
            foreach ( $s['fields'] as $f_cond ) {
                if ( is_array( $f_cond ) && '' !== trim( (string) ( $f_cond['condition_field'] ?? '' ) ) ) {
                    $has_conditions = true;
                    break;
                }
            }
        }
        $has_recaptcha  = ! empty( $s['recaptcha_enabled'] );
        $recaptcha_site_key = '';
        if ( $has_recaptcha ) {
            $recaptcha_site_key = get_option( 'olobuild_recaptcha_site_key', '' );
            if ( ! $recaptcha_site_key ) {
                $has_recaptcha = false;
            }
        }

        // Count steps (fields before first 'step' separator = step 1, each separator starts a new step)
        $step_count = 1;
        if ( $is_multistep ) {
            foreach ( $fields as $f ) {
                if ( ( $f['field_type'] ?? '' ) === 'step' ) {
                    $step_count++;
                }
            }
            if ( $step_count < 2 ) {
                $is_multistep = false; // no step separators found, fallback to single form
            }
        }

        // Parse step labels — one per line (textarea), fallback to comma
        $step_labels_arr = [];
        if ( $is_multistep ) {
            $raw_labels = $s['step_labels'] ?? '';
            if ( str_contains( $raw_labels, "\n" ) ) {
                $step_labels_arr = array_map( 'trim', explode( "\n", $raw_labels ) );
            } else {
                $step_labels_arr = array_map( 'trim', explode( ',', $raw_labels ) );
            }
            $step_labels_arr = array_values( array_filter( $step_labels_arr, function( $v ) { return $v !== ''; } ) );
        }

        // Form config as JSON for the AJAX handler
        $form_config_data = [
            'email_to'          => $s['email_to'],
            'email_cc'          => $s['email_cc'],
            'email_from_name'   => $s['email_from_name'],
            'email_subject'     => $s['email_subject'],
            'success_message'   => $s['success_message'],
            'error_message'     => $s['error_message'],
            'redirect_url'      => $s['redirect_url'],
            'honeypot'          => ! empty( $s['honeypot'] ),
            'rate_limit'        => ! empty( $s['rate_limit'] ),
            'rate_limit_max'    => absint( $s['rate_limit_max'] ),
            'rate_limit_window' => absint( $s['rate_limit_window'] ),
            'auto_reply'        => ! empty( $s['auto_reply'] ),
            'auto_reply_subject'=> $s['auto_reply_subject'],
            'auto_reply_message'=> $s['auto_reply_message'],
            'file_max_size'     => absint( $s['file_max_size'] ),
            'file_types'        => $s['file_types'],
            'store_submissions' => ! empty( $s['store_submissions'] ),
            'recaptcha_enabled' => $has_recaptcha,
            'mailchimp_enabled' => ! empty( $s['mailchimp_enabled'] ),
            'mailchimp_list_id' => sanitize_text_field( $s['mailchimp_list_id'] ?? '' ),
            'mailchimp_email_field' => sanitize_key( $s['mailchimp_email_field'] ?? 'email' ),
            'mailchimp_merge_fields' => sanitize_textarea_field( $s['mailchimp_merge_fields'] ?? '' ),
            'webhook_enabled'   => ! empty( $s['webhook_enabled'] ),
            // 1.4.1344: l'indirizzo del webhook resta nel database (spesso ha una chiave segreta), nella pagina va
            // solo il suo riferimento; il gestore lo ritrova da lì.
            'webhook_ref'       => ! empty( $s['webhook_enabled'] ) ? Olobuild_Form_Handler::webhook_ref( $s['webhook_url'] ?? '' ) : '',
            'privacy_checkbox'  => ! empty( $s['privacy_checkbox'] ),
            'webhook_method'    => in_array( $s['webhook_method'] ?? 'POST', [ 'POST', 'PUT' ], true ) ? ( $s['webhook_method'] ?? 'POST' ) : 'POST',
        ];
        // Nome e limite entrano nel config firmato solo se impostati: un modulo senza stampa lo stesso
        // config (e lo stesso token) di prima. Firmati, nessuno li cambia dal browser per aggirare il limite.
        if ( '' !== $nome_modulo ) {
            $form_config_data['form_name'] = $nome_modulo;
            if ( $limite > 0 ) {
                $form_config_data['submissions_limit'] = $limite;
                $form_config_data['limit_message']     = sanitize_text_field( (string) ( $s['limit_message'] ?? '' ) );
            }
            // Posti a numero chiuso: col totale firmato nessuno riapre dal browser un modulo già pieno.
            if ( $posti_totale > 0 ) {
                $form_config_data['seats_total']   = $posti_totale;
                $form_config_data['limit_message'] = sanitize_text_field( (string) ( $s['limit_message'] ?? '' ) );
            }
        }
        // 1.4.1509: la casella della newsletter (OLOnews). Nel config firmato solo se accesa e se OLOnews c'è: chi
        // riceve l'azione olobuild_modulo_inviato sa che la casella era nel modulo, col suo testo (la prova del consenso).
        if ( ! empty( $s['newsletter_olonews'] ) && defined( 'OLO_NEWS_VERSION' ) ) {
            $form_config_data['newsletter_olonews'] = true;
            $form_config_data['newsletter_testo']   = sanitize_text_field( (string) ( $s['newsletter_testo'] ?? '' ) ) ?: olobuild_t( 'Voglio ricevere la newsletter' );
        }
        // Controllo della pagina allegata: nel config firmato solo se acceso (un modulo senza stampa lo stesso
        // token di prima); firmato, nessuno lo spegne o lo allenta dal browser.
        if ( ! empty( $s['page_check'] ) ) {
            $form_config_data['page_check']        = true;
            $form_config_data['page_check_scope']  = 'all' === ( $s['page_check_scope'] ?? 'sandbox' ) ? 'all' : 'sandbox';
            $form_config_data['page_min_tiles']    = max( 1, absint( $s['page_min_tiles'] ?? 8 ) );
            $form_config_data['page_min_sections'] = max( 1, absint( $s['page_min_sections'] ?? 3 ) );
            $form_config_data['page_min_personal'] = min( 100, absint( $s['page_min_personal'] ?? 50 ) );
        }

        // Copia dei dati nella conferma: nel config firmato solo se accesa (gli altri moduli stampano lo stesso token di
        // prima). Le etichette e le frasi fisse si prendono qui, dove la lingua della pagina è nota: la conferma arriva
        // nella lingua in cui la persona ha compilato.
        if ( ! empty( $s['auto_reply'] ) && ! empty( $s['auto_reply_copia'] ) ) {
            $etichette = [];
            foreach ( $fields as $f ) {
                $ft = $f['field_type'] ?? 'text';
                $nm = sanitize_key( (string) ( $f['name'] ?? '' ) );
                if ( '' === $nm || in_array( $ft, [ 'step', 'hidden', 'file', 'password', 'password_confirm' ], true ) ) {
                    continue;
                }
                $et               = trim( wp_strip_all_tags( (string) ( $f['label'] ?? '' ) ) );
                $etichette[ $nm ] = '' !== $et ? $et : $nm;
            }
            $form_config_data['auto_reply_copia'] = true;
            $form_config_data['copia_titolo']     = sanitize_text_field( (string) ( $s['auto_reply_copia_titolo'] ?? '' ) );
            $form_config_data['etichette']        = $etichette;
            /* translators: %s: nome del sito */
            $form_config_data['copia_piede']      = olobuild_t( 'Questo è un messaggio automatico da %s.' );
            $form_config_data['lingua']           = class_exists( 'Olo_Lang_Language' ) ? sanitize_key( (string) Olo_Lang_Language::detect_current_lang() ) : '';
        }

        // HubSpot, ActiveCampaign, ConvertKit e Brevo: l'inspector li offre e l'handler li
        // esegue, ma il config firmato non li portava e nessuno partiva mai. Entrano solo se
        // accesi: un form senza questi servizi stampa lo stesso config (e lo stesso token) di
        // prima. Sanificati come Mailchimp; il token li copre come il resto del config.
        if ( ! empty( $s['hubspot_enabled'] ) ) {
            $form_config_data['hubspot_enabled']   = true;
            $form_config_data['hubspot_portal_id'] = sanitize_text_field( $s['hubspot_portal_id'] ?? '' );
            $form_config_data['hubspot_form_guid'] = sanitize_text_field( $s['hubspot_form_guid'] ?? '' );
            // HubSpot scarta l'intero invio se c'è un campo che il suo modulo non ha: si mandano
            // solo l'email e i campi mappati (campo=proprietà HubSpot), mai tutti.
            $form_config_data['hubspot_email_field'] = sanitize_key( $s['hubspot_email_field'] ?? 'email' );
            $form_config_data['hubspot_field_map']   = sanitize_textarea_field( $s['hubspot_field_map'] ?? '' );
        }
        if ( ! empty( $s['activecampaign_enabled'] ) ) {
            $form_config_data['activecampaign_enabled']     = true;
            $form_config_data['activecampaign_list_id']     = sanitize_text_field( $s['activecampaign_list_id'] ?? '' );
            $form_config_data['activecampaign_email_field'] = sanitize_key( $s['activecampaign_email_field'] ?? 'email' );
        }
        if ( ! empty( $s['convertkit_enabled'] ) ) {
            $form_config_data['convertkit_enabled']     = true;
            $form_config_data['convertkit_form_id']     = sanitize_text_field( $s['convertkit_form_id'] ?? '' );
            $form_config_data['convertkit_email_field'] = sanitize_key( $s['convertkit_email_field'] ?? 'email' );
        }
        if ( ! empty( $s['brevo_enabled'] ) ) {
            $form_config_data['brevo_enabled']     = true;
            $form_config_data['brevo_list_id']     = sanitize_text_field( $s['brevo_list_id'] ?? '' );
            $form_config_data['brevo_email_field'] = sanitize_key( $s['brevo_email_field'] ?? 'email' );
        }

        // Date in coppia (regola generale, 10 ott 2026): un campo data subito dopo un altro campo data dello
        // stesso tipo è la fine di un intervallo (arrivo → partenza, dal → al) e non può cadere prima
        // dell'inizio. Il calendario del browser spegne i giorni prima (min); la coppia entra anche nel config
        // firmato perché l'handler la ricontrolli. Solo se c'è: un modulo senza coppie stampa lo stesso config
        // (e lo stesso token) di prima. I nomi seguono la regola del render dei campi (field_<passo>_<posizione>).
        $coppie_date = [];
        $data_prec   = null;
        $passo_n     = 0;
        $pos_n       = 0;
        foreach ( $fields as $f ) {
            $ft = $f['field_type'] ?? 'text';
            if ( 'step' === $ft ) {
                if ( $is_multistep ) {
                    $passo_n++;
                    $pos_n = 0;
                }
                continue;
            }
            $nome_f = sanitize_key( $f['name'] ?? 'field_' . $passo_n . '_' . $pos_n );
            $pos_n++;
            if ( 'hidden' === $ft ) {
                continue;
            }
            if ( in_array( $ft, [ 'date', 'datetime' ], true ) ) {
                if ( $data_prec && $data_prec[1] === $ft ) {
                    $coppie_date[] = [ $data_prec[0], $nome_f ];
                }
                $data_prec = [ $nome_f, $ft ];
            } else {
                $data_prec = null;
            }
        }
        $data_dopo = [];
        foreach ( $coppie_date as $coppia ) {
            $data_dopo[ $coppia[1] ] = $coppia[0];
        }
        if ( $coppie_date ) {
            $form_config_data['date_pairs'] = $coppie_date;
        }

        // Nelle demo dei temi il modulo non invia. Il segno sta nella configurazione firmata: toglierlo
        // invaliderebbe il token (Olobuild_Form_Handler::handle_submit).
        if ( class_exists( 'Olobuild_Demo_Temi' ) && Olobuild_Demo_Temi::in_corso() ) {
            $form_config_data['demo'] = true;
        }

        $form_config = wp_json_encode( $form_config_data );

        // Container style
        $container_style = '';
        // Padding del contenitore form («Padding modulo», zona Contenitore). Stava sotto «Stile
        // pulsante» e sembrava il padding del pulsante, mentre imbottisce tutto il modulo.
        $form_pad_sides  = Olobuild_Tile_Utils::spacing_sides( $s['tile_padding'] ?? null, [], [ 0, 0, 0, 0 ] );
        if ( array_sum( $form_pad_sides ) > 0 ) {
            $container_style .= 'padding:' . Olobuild_Tile_Utils::sides_css( $form_pad_sides ) . ';';
        }
        if ( $max_w > 0 ) {
            $container_style .= 'max-width:' . $max_w . 'px;';
            if ( $form_align === 'center' ) $container_style .= 'margin-left:auto;margin-right:auto;';
            elseif ( $form_align === 'right' ) $container_style .= 'margin-left:auto;';
        }

        // ── Split fields into steps ──
        $steps = [ [] ]; // array of arrays of fields
        if ( $is_multistep ) {
            $current_step_idx = 0;
            foreach ( $fields as $i => $field ) {
                $ftype = $field['field_type'] ?? 'text';
                if ( $ftype === 'step' ) {
                    $current_step_idx++;
                    $steps[ $current_step_idx ] = [];
                } else {
                    $steps[ $current_step_idx ][] = $field;
                }
            }
        } else {
            // Single step: all fields (excluding step separators)
            foreach ( $fields as $field ) {
                if ( ( $field['field_type'] ?? 'text' ) !== 'step' ) {
                    $steps[0][] = $field;
                }
            }
        }

        ob_start();
        // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- inline CSS below is built exclusively from values sanitized above: safe_color_css() whitelist for every colour, absint()/floatval() for sizes, in_array() whitelists for enums, font stacks whitelisted by resolve_font_family(), integer sides from spacing_sides()/sides_css() and border_css(), build_border_radius_css()/radius_force_css() helpers, durata_hover() (fixed literal or absint() ms).
        ?>
        <style>
            .<?php echo $uid; ?> .olo-f-label{color:<?php echo $label_color; ?>;font-size:<?php echo $label_size; ?>px;font-weight:<?php echo $label_weight; ?>;margin-bottom:6px;display:block<?php if ( $label_tt && $label_tt !== 'none' ) : ?>;text-transform:<?php echo $label_tt; ?><?php endif; ?><?php if ( $label_ls != 0 ) : ?>;letter-spacing:<?php echo $label_ls; ?>px<?php endif; ?><?php if ( $label_ff ) : ?>;font-family:<?php echo $label_ff; ?><?php endif; ?>}
            .<?php echo $uid; ?> .olo-f-required{color:currentColor;opacity:.65;margin-left:2px;font-weight:700}
            .<?php echo $uid; ?> .uk-input,
            .<?php echo $uid; ?> .uk-textarea,
            .<?php echo $uid; ?> .uk-select{background-color:<?php echo $input_bg; ?><?php echo $imp; ?>;color:<?php echo $input_color; ?>;<?php if ( $input_ff ) : ?>font-family:<?php echo $input_ff; ?>;<?php endif; ?><?php echo $input_border_decl; ?>;transition:border-radius 400ms cubic-bezier(.4,0,.2,1),border-color 0.15s ease}
            <?php if ( $border_style !== 'underline' && $radius_hover_css !== '' ) : ?>.<?php echo $uid; ?> .uk-input:hover,.<?php echo $uid; ?> .uk-textarea:hover,.<?php echo $uid; ?> .uk-select:hover{border-radius:<?php echo $radius_hover_css; ?> !important}<?php endif; ?>
            .<?php echo $uid; ?> .uk-input:focus,
            .<?php echo $uid; ?> .uk-textarea:focus,
            .<?php echo $uid; ?> .uk-select:focus{border-color:<?php echo $focus_bc ?: 'var(--olo-color-primary, #e1474f)'; ?><?php echo $imp; ?>;outline:none<?php if ( $focus_shadow ) : ?>;box-shadow:0 0 0 3px color-mix(in srgb, var(--olo-color-primary, #e1474f) 15%, transparent)<?php endif; ?>}
            .<?php echo $uid; ?> .uk-input::placeholder,
            .<?php echo $uid; ?> .uk-textarea::placeholder{color:<?php echo $input_color; ?>;opacity:<?php echo $ph_opacity; ?>}
            .<?php echo $uid; ?> .uk-input:-webkit-autofill,
            .<?php echo $uid; ?> .uk-textarea:-webkit-autofill,
            .<?php echo $uid; ?> .uk-select:-webkit-autofill{-webkit-box-shadow:0 0 0 1000px <?php echo $input_bg; ?> inset !important;-webkit-text-fill-color:<?php echo $input_color; ?> !important;transition:background-color 5000s ease-in-out 0s}
            .<?php echo $uid; ?> .uk-form-icon{color:<?php echo $input_color; ?>;opacity:0.5}
            .<?php echo $uid; ?> .uk-form-icon:hover{opacity:0.8}
            <?php // L'icona del calendario (e dell'orologio) dei campi data e ora: Chrome la disegna nera e sui campi scuri spariva (Mano Libera, 16 nov 2026). Ora è una maschera nel colore del testo del campo. ?>
            .<?php echo $uid; ?> input[type=date]::-webkit-calendar-picker-indicator,
            .<?php echo $uid; ?> input[type=datetime-local]::-webkit-calendar-picker-indicator,
            .<?php echo $uid; ?> input[type=time]::-webkit-calendar-picker-indicator{background:currentColor;-webkit-mask:var(--olo-f-ico) center/1.1em 1.1em no-repeat;mask:var(--olo-f-ico) center/1.1em 1.1em no-repeat;opacity:.7;cursor:pointer}
            .<?php echo $uid; ?> input[type=date],.<?php echo $uid; ?> input[type=datetime-local]{--olo-f-ico:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='black' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Crect x='3' y='4.5' width='18' height='16.5' rx='2.5'/%3E%3Cpath d='M3 9.5h18M8 2.5v4M16 2.5v4'/%3E%3C/svg%3E")}
            .<?php echo $uid; ?> input[type=time]{--olo-f-ico:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='black' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Ccircle cx='12' cy='12' r='9'/%3E%3Cpath d='M12 7v5l3 2'/%3E%3C/svg%3E")}
            .<?php echo $uid; ?> input::-webkit-calendar-picker-indicator:hover{opacity:1}
            <?php // UIkit fa posto all'icona solo nei campi di testo (.uk-input): nella tendina l'icona copriva il testo. ?>
            .<?php echo $uid; ?> .uk-form-icon:not(.uk-form-icon-flip) ~ .uk-select{padding-left:2.5em !important}
            .<?php echo $uid; ?> .olo-f-btn{background:<?php echo $btn_bg ?: 'var(--olo-color-primary, #e1474f)'; ?>;color:<?php echo $btn_color; ?>;<?php if ( $submit_ff ) : ?>font-family:<?php echo $submit_ff; ?>;<?php endif; ?>border:none<?php if ( $btn_border_css !== '' ) : ?>;<?php echo rtrim( $btn_border_css, ';' ); ?><?php endif; ?>;border-radius:<?php echo $btn_radius; ?>;padding:<?php echo Olobuild_Tile_Utils::sides_css( $btn_pad ); ?>;font-size:<?php echo $btn_fs; ?>px;font-weight:<?php echo $btn_fw; ?>;cursor:pointer;transition:background <?php echo $btn_bg_dur; ?> ease,<?php echo $btn_hover_border['transition'] ?: 'border-color 0.2s ease'; ?>,transform 0.15s ease;display:inline-flex;align-items:center;gap:8px<?php if ( $btn_ls > 0 ) : ?>;letter-spacing:<?php echo $btn_ls; ?>px<?php endif; ?><?php if ( $btn_tt !== 'none' ) : ?>;text-transform:<?php echo $btn_tt; ?><?php endif; ?><?php if ( $btn_full ) : ?>;width:100%;justify-content:center<?php endif; ?>}
            .<?php echo $uid; ?> .olo-f-btn:hover{background:<?php echo $btn_hover ?: 'color-mix(in srgb, var(--olo-color-primary, #e1474f) 85%, #000)'; ?><?php if ( $btn_hover_fg !== '' ) : ?>;color:<?php echo $btn_hover_fg; ?><?php endif; ?><?php if ( $btn_hover_border['decls'] !== '' ) : ?>;<?php echo rtrim( $btn_hover_border['decls'], ';' ); ?><?php endif; ?><?php if ( $btn_radius_hover_css !== '' ) : ?>;border-radius:<?php echo $btn_radius_hover_css; ?> !important<?php endif; ?>}
            .<?php echo $uid; ?> .olo-f-btn:focus-visible{outline:none;box-shadow:0 0 0 3px color-mix(in srgb, var(--olo-color-primary, #e1474f) 30%, transparent)}
            .<?php echo $uid; ?> .olo-f-btn:active{transform:translateY(1px)}
            .<?php echo $uid; ?> .olo-f-btn:disabled{opacity:0.6;cursor:not-allowed}
            .<?php echo $uid; ?> .olo-f-msg{margin-top:12px;padding:12px 16px;border-radius:<?php echo $radius; ?>;font-size:14px;display:none;white-space:pre-line}
            .<?php echo $uid; ?> .olo-form-posti{display:flex;align-items:center;gap:.6em;margin:0 0 1.1em;font-size:.95em;font-weight:600;line-height:1.45;color:<?php echo $label_color; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- colore da safe_color_css() o token ?>}
            .<?php echo $uid; ?> .olo-form-posti::before{content:'';flex:none;width:.6em;height:.6em;border-radius:50%;background:var(--olo-color-primary, currentColor)}
            .<?php echo $uid; ?> .olo-f-msg--success{background:color-mix(in srgb, var(--olo-color-success, #10B981) 15%, transparent);color:var(--olo-color-success, #10B981);border:1px solid color-mix(in srgb, var(--olo-color-success, #10B981) 30%, transparent)}
            .<?php echo $uid; ?> .olo-f-msg--error{background:color-mix(in srgb, var(--olo-color-danger, #EF4444) 15%, transparent);color:var(--olo-color-danger, #EF4444);border:1px solid color-mix(in srgb, var(--olo-color-danger, #EF4444) 30%, transparent)}
            .<?php echo $uid; ?> .olo-f-sending .olo-f-btn-text{display:none}
            .<?php echo $uid; ?> .olo-f-sending .olo-f-btn-loading{display:inline-flex;align-items:center;gap:8px}
            .<?php echo $uid; ?> .olo-f-btn-loading{display:none}
            .<?php echo $uid; ?> .uk-radio,
            .<?php echo $uid; ?> .uk-checkbox{width:<?php echo $chk_size; ?>px;height:<?php echo $chk_size; ?>px<?php if ( $chk_bc ) : ?>;border-color:<?php echo $chk_bc; ?><?php endif; ?>;flex-shrink:0}
            .<?php echo $uid; ?> .uk-checkbox:checked,
            .<?php echo $uid; ?> .uk-radio:checked{background-color:<?php echo $chk_accent ?: 'var(--olo-color-primary, #e1474f)'; ?>}
            .<?php echo $uid; ?> .uk-checkbox:focus,
            .<?php echo $uid; ?> .uk-radio:focus{border-color:<?php echo $chk_accent ?: 'var(--olo-color-primary, #e1474f)'; ?>}
            .<?php echo $uid; ?> .olo-f-option{display:flex;align-items:center;gap:<?php echo $chk_gap; ?>px;color:<?php echo $label_color; ?>;font-size:<?php echo $label_size; ?>px;cursor:pointer}
            .<?php echo $uid; ?> .olo-f-privacy{margin-top:<?php echo $gap; ?>px}
            .<?php echo $uid; ?> .olo-f-privacy .olo-f-option + .olo-f-option{margin-top:<?php echo (int) $chk_gap; ?>px}
            <?php // Il colore dei link del tema, non il primario: un primario chiaro (arancio, giallo) sul fondo chiaro del modulo non si leggeva (14 ott 2026). ?>
            .<?php echo $uid; ?> .olo-f-privacy a{color:var(--olo-color-link, var(--olo-color-primary, #e1474f));text-decoration:underline}
            <?php // Il messaggio sotto un campo (uno solo per gruppo di scelte): il primo colore vale dove color-mix() non c'è. ?>
            .<?php echo $uid; ?> .olo-f-field-error{display:block;margin-top:4px;font-size:12px;line-height:1.4;color:var(--olo-color-danger, #C62828);color:<?php echo $err_color; ?>}
            <?php if ( $is_floating ) : ?>
            .<?php echo $uid; ?> .olo-f-float{position:relative}
            .<?php echo $uid; ?> .olo-f-float-label{position:absolute;top:50%;left:14px;transform:translateY(-50%);color:<?php echo $label_color; ?>;font-size:<?php echo $label_size; ?>px;pointer-events:none;transition:all 0.2s ease;opacity:0.6<?php if ( $label_tt && $label_tt !== 'none' ) : ?>;text-transform:<?php echo $label_tt; ?><?php endif; ?><?php if ( $label_ls != 0 ) : ?>;letter-spacing:<?php echo $label_ls; ?>px<?php endif; ?><?php if ( $label_ff ) : ?>;font-family:<?php echo $label_ff; ?><?php endif; ?>}
            .<?php echo $uid; ?> .olo-f-float textarea ~ .olo-f-float-label{top:14px;transform:none}
            .<?php echo $uid; ?> .olo-f-float input:focus ~ .olo-f-float-label,
            .<?php echo $uid; ?> .olo-f-float input:not(:placeholder-shown) ~ .olo-f-float-label,
            .<?php echo $uid; ?> .olo-f-float textarea:focus ~ .olo-f-float-label,
            .<?php echo $uid; ?> .olo-f-float textarea:not(:placeholder-shown) ~ .olo-f-float-label{top:4px;left:12px;font-size:11px;opacity:1;transform:none}
            .<?php echo $uid; ?> .olo-f-float .uk-form-icon ~ .olo-f-float-label{left:38px}
            .<?php echo $uid; ?> .olo-f-float input:focus ~ .olo-f-float-label,
            .<?php echo $uid; ?> .olo-f-float input:not(:placeholder-shown) ~ .olo-f-float-label{left:12px}
            <?php endif; ?>
            @keyframes olo-shake{0%,100%{transform:translateX(0)}10%,30%,50%,70%,90%{transform:translateX(-4px)}20%,40%,60%,80%{transform:translateX(4px)}}
            .<?php echo $uid; ?> .olo-f-anim-shake{animation:olo-shake 0.5s ease}
            <?php if ( $is_multistep ) : ?>
            .<?php echo $uid; ?> .olo-f-step-page{display:none}
            .<?php echo $uid; ?> .olo-f-step-page.active{display:block}
            <?php // Pulsanti dei passi: etichetta al centro con o senza «Pulsante larghezza piena». La riga si spezza
            // solo se i due non ci stanno (telefono, colonna stretta): allora l'invio sale sopra «Indietro». ?>
            .<?php echo $uid; ?> .olo-f-step-nav{display:flex;flex-wrap:wrap-reverse;gap:12px;margin-top:20px}
            .<?php echo $uid; ?> .olo-f-step-nav .olo-f-btn{flex:1 1 auto;width:auto;justify-content:center;text-align:center}
            .<?php echo $uid; ?> .olo-f-step-prev{background:transparent;color:<?php echo $label_color; ?><?php if ( $prev_outline !== '' ) : ?>;box-shadow:<?php echo $prev_outline; ?><?php endif; ?>}
            .<?php echo $uid; ?> .olo-f-step-prev:hover{background:color-mix(in srgb, <?php echo $btn_main; ?> 12%, transparent);color:<?php echo $label_color; ?>}
            <?php if ( $prev_outline !== '' ) : ?>.<?php echo $uid; ?> .olo-f-step-prev:focus-visible{box-shadow:<?php echo $prev_outline; ?>,0 0 0 3px color-mix(in srgb, var(--olo-color-primary, #e1474f) 30%, transparent)}<?php endif; ?>
            .<?php echo $uid; ?> .olo-f-step-caption{margin:0 0 .6em;font-size:13px;line-height:1.4;color:<?php echo $label_color; ?>}
            .<?php echo $uid; ?> .olo-f-step-count{font-weight:600}
            .<?php echo $uid; ?> .olo-f-progress-bar{height:4px;background:<?php echo $input_bc; ?>;border-radius:2px;margin-bottom:24px;overflow:hidden}
            .<?php echo $uid; ?> .olo-f-progress-fill{height:100%;background:<?php echo $btn_bg ?: 'var(--olo-color-primary, #e1474f)'; ?>;transition:width 0.3s ease;border-radius:2px}
            .<?php echo $uid; ?> .olo-f-steps-indicator{display:flex;align-items:center;justify-content:center;gap:8px;margin-bottom:24px;flex-wrap:wrap}
            .<?php echo $uid; ?> .olo-f-step-item{display:flex;flex-direction:column;align-items:center}
            .<?php echo $uid; ?> .olo-f-step-dot{width:12px;height:12px;border-radius:50%;background:<?php echo $input_bc; ?>;transition:background 0.3s ease,transform 0.3s ease}
            .<?php echo $uid; ?> .olo-f-step-dot.active{background:<?php echo $btn_bg ?: 'var(--olo-color-primary, #e1474f)'; ?>;transform:scale(1.3)}
            .<?php echo $uid; ?> .olo-f-step-dot.completed{background:<?php echo $btn_bg ?: 'var(--olo-color-primary, #e1474f)'; ?>;opacity:0.6}
            .<?php echo $uid; ?> .olo-f-step-line{width:32px;height:2px;background:<?php echo $input_bc; ?>}
            .<?php echo $uid; ?> .olo-f-step-line.completed{background:<?php echo $btn_bg ?: 'var(--olo-color-primary, #e1474f)'; ?>}
            .<?php echo $uid; ?> .olo-f-step-label{display:block;font-size:11px;color:<?php echo $label_color; ?>;text-align:center;margin-top:4px;opacity:0.6}
            .<?php echo $uid; ?> .olo-f-step-item.active .olo-f-step-label{opacity:1}
            .<?php echo $uid; ?> .olo-f-step-num{width:32px;height:32px;border-radius:50%;background:<?php echo $input_bc; ?>;color:<?php echo $label_color; ?>;display:flex;align-items:center;justify-content:center;font-size:14px;font-weight:600;transition:background 0.3s ease,color 0.3s ease}
            .<?php echo $uid; ?> .olo-f-step-num.active{background:<?php echo $btn_bg ?: 'var(--olo-color-primary, #e1474f)'; ?>;color:<?php echo $btn_color; ?>}
            .<?php echo $uid; ?> .olo-f-step-num.completed{background:<?php echo $btn_bg ?: 'var(--olo-color-primary, #e1474f)'; ?>;color:<?php echo $btn_color; ?>;opacity:0.7}
            <?php endif; ?>
            .<?php echo $uid; ?> .olo-f-cond-hidden{display:none !important}
            .<?php echo $uid; ?> .olo-f-file-btn:hover{border-color:<?php echo $focus_bc ?: 'var(--olo-color-primary, #e1474f)'; ?>}
            .<?php echo $uid; ?> .olo-f-file-list-item{display:flex;align-items:center;gap:6px;padding:4px 0}
            .<?php echo $uid; ?> .olo-f-file-remove{color:var(--olo-color-danger, #EF4444);cursor:pointer;font-size:18px;line-height:1;border:none;background:none;padding:0 4px}
            .<?php echo $uid; ?> .olo-f-file-remove:hover{opacity:0.7}
        </style>
        <?php // phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped ?>

        <div class="olo-form <?php echo esc_attr( $uid ); ?> olo-fm-preset-<?php echo esc_attr( sanitize_key( $s['preset'] ?? 'custom' ) ); ?>"<?php if ( $container_style ) : ?> style="<?php echo esc_attr( $container_style ); ?>"<?php endif; ?>>
            <?php
            // Token bound to the config: any tampering on email_to / email_subject /
            // auto_reply_message will fail HMAC verification server-side.
            $config_b64 = base64_encode( $form_config );
            $form_token = Olobuild_Form_Handler::generate_token( $config_b64 );
            ?>
            <form class="uk-form-stacked" data-olo-form="<?php echo esc_attr( $uid ); ?>" enctype="multipart/form-data">
                <input type="hidden" name="_olo_form_config" value="<?php echo esc_attr( $config_b64 ); ?>" />
                <input type="hidden" name="_olo_form_token" value="<?php echo esc_attr( $form_token ); ?>" />
                <input type="hidden" name="_olo_form_id" value="<?php echo esc_attr( $uid ); ?>" />
                <?php echo $posti_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- testo dei posti già passato da esc_html() ?>

                <?php if ( ! empty( $s['honeypot'] ) ) : ?>
                <div style="position:absolute;left:-9999px;opacity:0" aria-hidden="true">
                    <input type="text" name="olo_website_url" tabindex="-1" autocomplete="off" />
                </div>
                <?php endif; ?>

                <?php
                // ── Multi-step progress indicator ──
                if ( $is_multistep ) :
                    if ( $step_style === 'progress' ) :
                        // Le etichette dei passi anche con la barra (prima le mostravano solo numeri e pallini): una
                        // didascalia «Passo 2 di 3 · Il ritiro», aggiornata dallo script. Senza etichette resta la sola barra.
                        if ( $step_labels_arr ) :
                            /* translators: 1: numero del passo, 2: numero dei passi */
                            $tpl_passo = olobuild_t( 'Passo %1$d di %2$d' );
                            ?>
                        <p class="olo-f-step-caption" aria-live="polite" data-olo-step-caption data-olo-step-tpl="<?php echo esc_attr( $tpl_passo ); ?>" data-olo-step-labels="<?php echo esc_attr( wp_json_encode( $step_labels_arr ) ); ?>"><span class="olo-f-step-count"><?php echo esc_html( str_replace( [ '%1$d', '%2$d' ], [ '1', (string) $step_count ], $tpl_passo ) ); ?></span><span class="olo-f-step-name"><?php echo esc_html( ' · ' . $step_labels_arr[0] ); ?></span></p>
                        <?php endif; ?>
                        <div class="olo-f-progress-bar" data-olo-steps="<?php echo (int) $step_count; ?>">
                            <div class="olo-f-progress-fill" style="width:<?php echo (float) round( 100 / $step_count, 2 ); ?>%"></div>
                        </div>
                    <?php elseif ( $step_style === 'numbers' ) : ?>
                        <div class="olo-f-steps-indicator" data-olo-steps="<?php echo (int) $step_count; ?>">
                            <?php for ( $si = 0; $si < $step_count; $si++ ) : ?>
                                <?php if ( $si > 0 ) : ?><div class="olo-f-step-line"></div><?php endif; ?>
                                <div class="olo-f-step-item<?php echo $si === 0 ? ' active' : ''; ?>">
                                    <div class="olo-f-step-num<?php echo $si === 0 ? ' active' : ''; ?>"><?php echo (int) ( $si + 1 ); ?></div>
                                    <?php if ( ! empty( $step_labels_arr[ $si ] ) ) : ?>
                                        <span class="olo-f-step-label"><?php echo esc_html( $step_labels_arr[ $si ] ); ?></span>
                                    <?php endif; ?>
                                </div>
                            <?php endfor; ?>
                        </div>
                    <?php else : /* dots */ ?>
                        <div class="olo-f-steps-indicator" data-olo-steps="<?php echo (int) $step_count; ?>">
                            <?php for ( $si = 0; $si < $step_count; $si++ ) : ?>
                                <?php if ( $si > 0 ) : ?><div class="olo-f-step-line"></div><?php endif; ?>
                                <div class="olo-f-step-item<?php echo $si === 0 ? ' active' : ''; ?>">
                                    <div class="olo-f-step-dot<?php echo $si === 0 ? ' active' : ''; ?>"></div>
                                    <?php if ( ! empty( $step_labels_arr[ $si ] ) ) : ?>
                                        <span class="olo-f-step-label"><?php echo esc_html( $step_labels_arr[ $si ] ); ?></span>
                                    <?php endif; ?>
                                </div>
                            <?php endfor; ?>
                        </div>
                    <?php endif;
                endif; // is_multistep indicator
                ?>

                <?php
                // ── Render steps ──
                foreach ( $steps as $step_idx => $step_fields ) :
                    if ( $is_multistep ) : ?>
                        <div class="olo-f-step-page<?php echo $step_idx === 0 ? ' active' : ''; ?>" data-step="<?php echo (int) $step_idx; ?>">
                    <?php endif; ?>

                    <div class="uk-grid-small" uk-grid style="row-gap:<?php echo (int) $gap; ?>px">
                        <?php foreach ( $step_fields as $i => $field ) :
                            $ftype       = $field['field_type'] ?? 'text';
                            $flabel      = $field['label'] ?? '';
                            $fname       = sanitize_key( $field['name'] ?? 'field_' . $step_idx . '_' . $i );
                            $fplaceholder= $field['placeholder'] ?? '';
                            $frequired   = ! empty( $field['required'] );
                            $fwidth      = $field['width'] ?? '1-1';
                            $foptions    = $field['options'] ?? '';
                            $ficon       = sanitize_text_field( $field['icon'] ?? '' );
                            $req_attr    = $frequired ? ' required' : '';
                            // ID univoco del campo per associare <label for> all'input (a11y / EAA).
                            $field_id    = $uid . '-' . $fname;

                            // Conditional logic data attributes
                            $cond_attrs  = '';
                            $cond_hidden = false;
                            if ( $has_conditions ) {
                                $cond_field = $field['condition_field'] ?? '';
                                $cond_op    = $field['condition_operator'] ?? '';
                                $cond_value = $field['condition_value'] ?? '';
                                if ( $cond_field !== '' ) {
                                    $cond_attrs = ' data-cond-field="' . esc_attr( $cond_field ) . '"'
                                        . ' data-cond-op="' . esc_attr( $cond_op ) . '"'
                                        . ' data-cond-value="' . esc_attr( $cond_value ) . '"';
                                    $cond_hidden = true; // initially hidden, JS will evaluate
                                }
                            }

                            $fparam = self::nome_param( $field['param'] ?? '' );
                            if ( $ftype === 'hidden' ) :
                                // «Valore default» (fino alla 1.4.753 il campo nascosto scriveva il segnaposto e il default restava inerte): prima il default, poi il segnaposto come prima.
                                $fvalore = (string) ( $field['default_value'] ?? '' );
                                ?>
                                <input type="hidden" name="fields[<?php echo esc_attr( $fname ); ?>]" value="<?php echo esc_attr( '' !== $fvalore ? $fvalore : $fplaceholder ); ?>"<?php echo '' !== $fparam ? ' data-olo-param="' . esc_attr( $fparam ) . '"' : ''; ?> />
                            <?php continue; endif;

                            // Width class
                            $width_class = 'uk-width-1-1';
                            if ( in_array( $fwidth, [ '1-2', '1-3', '2-3', '1-4', '3-4' ], true ) ) {
                                $width_class = 'uk-width-' . $fwidth . '@s';
                            }

                            $cond_class = $cond_hidden ? ' olo-f-cond-hidden' : '';
                        ?>
                        <div class="<?php echo esc_attr( $width_class . $cond_class ); ?>"<?php echo $cond_attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- data-cond-* attribute string built above with esc_attr() around each value ?> data-field-name="<?php echo esc_attr( $fname ); ?>"<?php echo '' !== $fparam ? ' data-olo-param="' . esc_attr( $fparam ) . '"' : ''; ?>>
                            <?php if ( in_array( $ftype, [ 'text', 'email', 'tel', 'url', 'number', 'date', 'time', 'datetime' ], true ) ) :
                                $html_type = ( $ftype === 'datetime' ) ? 'datetime-local' : $ftype;
                                $extra_attrs = '';
                                if ( $ftype === 'tel' ) {
                                    $extra_attrs .= ' pattern="[+]?[0-9\\s\\-().]{6,20}" title="' . esc_attr( olobuild_t( 'Inserisci un numero di telefono valido' ) ) . '"';
                                }
                                if ( $ftype === 'url' ) {
                                    $extra_attrs .= ' title="' . esc_attr( olobuild_t( 'Inserisci un URL valido (es. https://esempio.com)' ) ) . '"';
                                }
                                // fine di un intervallo di date: lo script le dà come minimo la data d'inizio
                                if ( isset( $data_dopo[ $fname ] ) ) {
                                    $extra_attrs .= ' data-olo-dopo="' . esc_attr( $data_dopo[ $fname ] ) . '"';
                                }
                            ?>
                                <?php if ( $is_floating ) : ?>
                                    <div class="olo-f-float">
                                        <?php if ( $ficon ) : ?>
                                        <div class="uk-inline uk-width-1-1">
                                            <?php echo $this->render_icon_html( $ficon, 1, 'class="uk-form-icon"' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- render_icon_html(): nome e attributi passati da esc_attr, SVG dalla libreria delle icone ?>
                                            <input type="<?php echo esc_attr( $html_type ); ?>" id="<?php echo esc_attr( $field_id ); ?>" name="fields[<?php echo esc_attr( $fname ); ?>]" class="uk-input<?php echo $size_class; ?>" placeholder=" "<?php echo $req_attr; ?><?php echo $extra_attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- required/size-class are fixed internal strings; extra_attrs holds hardcoded pattern/title attributes only ?> />
                                            <?php if ( $flabel ) : ?>
                                                <label for="<?php echo esc_attr( $field_id ); ?>" class="olo-f-float-label"><?php echo esc_html( $flabel ); ?><?php if ( $frequired ) : ?><span class="olo-f-required">*</span><?php endif; ?></label>
                                            <?php endif; ?>
                                        </div>
                                        <?php else : ?>
                                        <input type="<?php echo esc_attr( $html_type ); ?>" id="<?php echo esc_attr( $field_id ); ?>" name="fields[<?php echo esc_attr( $fname ); ?>]" class="uk-input<?php echo $size_class; ?>" placeholder=" "<?php echo $req_attr; ?><?php echo $extra_attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- required/size-class are fixed internal strings; extra_attrs holds hardcoded pattern/title attributes only ?> />
                                        <?php if ( $flabel ) : ?>
                                            <label for="<?php echo esc_attr( $field_id ); ?>" class="olo-f-float-label"><?php echo esc_html( $flabel ); ?><?php if ( $frequired ) : ?><span class="olo-f-required">*</span><?php endif; ?></label>
                                        <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                <?php else : ?>
                                    <?php if ( $flabel ) : ?>
                                        <label for="<?php echo esc_attr( $field_id ); ?>" class="olo-f-label"><?php echo esc_html( $flabel ); ?><?php if ( $frequired ) : ?><span class="olo-f-required">*</span><?php endif; ?></label>
                                    <?php endif; ?>
                                    <?php if ( $ficon ) : ?>
                                    <div class="uk-inline uk-width-1-1">
                                        <?php echo $this->render_icon_html( $ficon, 1, 'class="uk-form-icon"' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- render_icon_html(): nome e attributi passati da esc_attr, SVG dalla libreria delle icone ?>
                                        <input type="<?php echo esc_attr( $html_type ); ?>" id="<?php echo esc_attr( $field_id ); ?>" name="fields[<?php echo esc_attr( $fname ); ?>]" class="uk-input<?php echo $size_class; ?>" placeholder="<?php echo esc_attr( $fplaceholder ); ?>"<?php echo $req_attr; ?><?php echo $extra_attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- required/size-class are fixed internal strings; extra_attrs holds hardcoded pattern/title attributes only ?> />
                                    </div>
                                    <?php else : ?>
                                    <input type="<?php echo esc_attr( $html_type ); ?>" id="<?php echo esc_attr( $field_id ); ?>" name="fields[<?php echo esc_attr( $fname ); ?>]" class="uk-input<?php echo $size_class; ?>" placeholder="<?php echo esc_attr( $fplaceholder ); ?>"<?php echo $req_attr; ?><?php echo $extra_attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- required/size-class are fixed internal strings; extra_attrs holds hardcoded pattern/title attributes only ?> />
                                    <?php endif; ?>
                                <?php endif; ?>

                            <?php elseif ( $ftype === 'textarea' ) : ?>
                                <?php if ( $is_floating ) : ?>
                                    <div class="olo-f-float">
                                        <textarea id="<?php echo esc_attr( $field_id ); ?>" name="fields[<?php echo esc_attr( $fname ); ?>]" class="uk-textarea<?php echo esc_attr( $size_class ); ?>" rows="4" placeholder=" "<?php echo esc_attr( $req_attr ); ?>></textarea>
                                        <?php if ( $flabel ) : ?>
                                            <label for="<?php echo esc_attr( $field_id ); ?>" class="olo-f-float-label"><?php echo esc_html( $flabel ); ?><?php if ( $frequired ) : ?><span class="olo-f-required">*</span><?php endif; ?></label>
                                        <?php endif; ?>
                                    </div>
                                <?php else : ?>
                                    <?php if ( $flabel ) : ?>
                                        <label for="<?php echo esc_attr( $field_id ); ?>" class="olo-f-label"><?php echo esc_html( $flabel ); ?><?php if ( $frequired ) : ?><span class="olo-f-required">*</span><?php endif; ?></label>
                                    <?php endif; ?>
                                    <textarea id="<?php echo esc_attr( $field_id ); ?>" name="fields[<?php echo esc_attr( $fname ); ?>]" class="uk-textarea<?php echo esc_attr( $size_class ); ?>" rows="4" placeholder="<?php echo esc_attr( $fplaceholder ); ?>"<?php echo esc_attr( $req_attr ); ?>></textarea>
                                <?php endif; ?>

                            <?php elseif ( $ftype === 'select' ) : ?>
                                <?php if ( $flabel ) : ?>
                                    <label for="<?php echo esc_attr( $field_id ); ?>" class="olo-f-label"><?php echo esc_html( $flabel ); ?><?php if ( $frequired ) : ?><span class="olo-f-required">*</span><?php endif; ?></label>
                                <?php endif; ?>
                                <?php if ( $ficon ) : ?>
                                <div class="uk-inline uk-width-1-1">
                                    <?php echo $this->render_icon_html( $ficon, 1, 'class="uk-form-icon"' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- render_icon_html(): nome e attributi passati da esc_attr, SVG dalla libreria delle icone ?>
                                    <select id="<?php echo esc_attr( $field_id ); ?>" name="fields[<?php echo esc_attr( $fname ); ?>]" class="uk-select<?php echo esc_attr( $size_class ); ?>"<?php echo esc_attr( $req_attr ); ?>>
                                        <option value=""><?php echo esc_html( $fplaceholder ?: 'Seleziona...' ); ?></option>
                                        <?php foreach ( $this->parse_options( $foptions ) as $opt ) : ?>
                                            <option value="<?php echo esc_attr( $opt ); ?>"><?php echo esc_html( $opt ); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <?php else : ?>
                                <select id="<?php echo esc_attr( $field_id ); ?>" name="fields[<?php echo esc_attr( $fname ); ?>]" class="uk-select<?php echo esc_attr( $size_class ); ?>"<?php echo esc_attr( $req_attr ); ?>>
                                    <option value=""><?php echo esc_html( $fplaceholder ?: 'Seleziona...' ); ?></option>
                                    <?php foreach ( $this->parse_options( $foptions ) as $opt ) : ?>
                                        <option value="<?php echo esc_attr( $opt ); ?>"><?php echo esc_html( $opt ); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?php endif; ?>

                            <?php elseif ( $ftype === 'radio' ) : ?>
                                <fieldset class="olo-f-fieldset" style="border:0;padding:0;margin:0;min-width:0">
                                <?php if ( $flabel ) : ?>
                                    <legend class="olo-f-label" style="padding:0"><?php echo esc_html( $flabel ); ?><?php if ( $frequired ) : ?><span class="olo-f-required">*</span><?php endif; ?></legend>
                                <?php endif; ?>
                                <div class="uk-margin-small-top">
                                    <?php foreach ( $this->parse_options( $foptions ) as $opt ) : ?>
                                        <label class="olo-f-option" style="margin-bottom:6px">
                                            <input type="radio" class="uk-radio" name="fields[<?php echo esc_attr( $fname ); ?>]" value="<?php echo esc_attr( $opt ); ?>"<?php echo esc_attr( $req_attr ); ?> />
                                            <?php echo esc_html( $opt ); ?>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                                </fieldset>

                            <?php elseif ( $ftype === 'checkbox' ) : ?>
                                <fieldset class="olo-f-fieldset" style="border:0;padding:0;margin:0;min-width:0">
                                <?php if ( $flabel ) : ?>
                                    <legend class="olo-f-label" style="padding:0"><?php echo esc_html( $flabel ); ?><?php if ( $frequired ) : ?><span class="olo-f-required">*</span><?php endif; ?></legend>
                                <?php endif; ?>
                                <div class="uk-margin-small-top"<?php if ( $frequired ) : ?> data-olo-check-required<?php endif; ?>>
                                    <?php foreach ( $this->parse_options( $foptions ) as $opt ) : ?>
                                        <label class="olo-f-option" style="margin-bottom:6px">
                                            <input type="checkbox" class="uk-checkbox" name="fields[<?php echo esc_attr( $fname ); ?>][]" value="<?php echo esc_attr( $opt ); ?>" />
                                            <?php echo esc_html( $opt ); ?>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                                </fieldset>

                            <?php elseif ( $ftype === 'file' ) : ?>
                                <?php if ( $flabel ) : ?>
                                    <label class="olo-f-label"><?php echo esc_html( $flabel ); ?><?php if ( $frequired ) : ?><span class="olo-f-required">*</span><?php endif; ?></label>
                                <?php endif; ?>
                                <?php
                                    $f_allowed  = (string) ( $field['file_allowed_types'] ?? $s['file_types'] ?? '.pdf,.doc,.docx,.jpg,.png' );
                                    // Col controllo della pagina il file .json si può sempre scegliere (l'handler lo ammette).
                                    if ( ! empty( $s['page_check'] ) && false === stripos( $f_allowed, '.json' ) ) {
                                        $f_allowed .= ',.json';
                                    }
                                    $f_allowed  = esc_attr( $f_allowed );
                                    $f_max_size = absint( $field['file_max_size'] ?? $s['file_max_size'] ?? 5 );
                                    $f_max_files= absint( $field['file_max_files'] ?? 1 );
                                    $f_btn_text = esc_html( $field['file_button_text'] ?? olobuild_t( 'Scegli file' ) );
                                    $f_multiple = ( $f_max_files > 1 ) ? ' multiple' : '';
                                    $f_input_id = 'olo-file-' . esc_attr( $fname ) . '-' . wp_rand( 1000, 9999 );
                                    $f_input_name = ( $f_max_files > 1 ) ? esc_attr( $fname ) . '[]' : esc_attr( $fname );
                                ?>
                                <div class="olo-f-file-wrap" data-max-size="<?php echo (int) $f_max_size; ?>" data-max-files="<?php echo (int) $f_max_files; ?>" data-allowed="<?php echo $f_allowed; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped via esc_attr() at assignment above ?>">
                                    <input type="file" id="<?php echo $f_input_id; ?>" name="<?php echo $f_input_name; ?>" class="olo-f-file-input" accept="<?php echo $f_allowed; ?>"<?php echo $f_multiple; ?><?php echo $req_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- id/name/accept escaped via esc_attr() at assignment above; multiple/required are fixed internal strings ?> style="position:absolute;left:-9999px;opacity:0;" />
                                    <label for="<?php echo $f_input_id; ?>" class="olo-f-file-btn" style="display:inline-flex;align-items:center;gap:8px;padding:10px 20px;background:<?php echo $input_bg; ?>;color:<?php echo $input_color; ?>;border:<?php echo $bw; ?>px <?php echo $in_tratto; ?> <?php echo $input_bc; ?>;border-radius:<?php echo $radius; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- id esc_attr()-escaped at assignment; style values sanitized above via safe_color_css()/absint()/build_border_radius_css(), stroke from the $in_tratto whitelist ?>;cursor:pointer;font-size:14px;transition:border-color 0.2s ease;">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                                        <?php echo $f_btn_text; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped via esc_html() at assignment above ?>
                                    </label>
                                    <span class="olo-f-file-info" style="display:inline-block;margin-left:12px;font-size:13px;color:<?php echo $label_color; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- sanitized via safe_color_css() whitelist above ?>;opacity:0.7;"><?php echo esc_html( olobuild_t( 'Nessun file selezionato' ) ); ?></span>
                                    <div class="olo-f-file-list" style="margin-top:8px;font-size:13px;color:<?php echo $label_color; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- sanitized via safe_color_css() whitelist above ?>;"></div>
                                    <div class="olo-f-file-error" style="color:var(--olo-color-danger, #C62828);color:<?php echo esc_attr( $err_color ); ?>;font-size:12px;margin-top:4px;display:none;"></div>
                                    <input type="hidden" name="fields[<?php echo esc_attr( $fname ); ?>]" value="" class="olo-f-file-meta" />
                                </div>

                            <?php elseif ( $ftype === 'range' ) : ?>
                                <?php if ( $flabel ) : ?>
                                    <label class="olo-f-label"><?php echo esc_html( $flabel ); ?><?php if ( $frequired ) : ?><span class="olo-f-required">*</span><?php endif; ?></label>
                                <?php endif; ?>
                                <?php
                                    $range_min  = intval( $field['range_min'] ?? 0 );
                                    $range_max  = intval( $field['range_max'] ?? 100 );
                                    $range_step = intval( $field['range_step'] ?? 1 );
                                    $range_def  = intval( $field['range_default'] ?? 50 );
                                    $range_id   = 'olo-range-' . esc_attr( $fname ) . '-' . wp_rand( 1000, 9999 );
                                ?>
                                <div class="olo-f-range-wrap" style="display:flex;align-items:center;gap:12px">
                                    <input type="range" id="<?php echo $range_id; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- id composed of literal prefix, esc_attr()-escaped name and wp_rand() ?>" name="fields[<?php echo esc_attr( $fname ); ?>]" class="uk-range" min="<?php echo (int) $range_min; ?>" max="<?php echo (int) $range_max; ?>" step="<?php echo (int) $range_step; ?>" value="<?php echo (int) $range_def; ?>" style="flex:1" oninput="this.nextElementSibling.textContent=this.value" />
                                    <span style="min-width:40px;text-align:center;font-size:14px;color:<?php echo $label_color; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- sanitized via safe_color_css() whitelist above ?>"><?php echo (int) $range_def; ?></span>
                                </div>

                            <?php elseif ( $ftype === 'star_rating' ) : ?>
                                <?php if ( $flabel ) : ?>
                                    <label class="olo-f-label"><?php echo esc_html( $flabel ); ?><?php if ( $frequired ) : ?><span class="olo-f-required">*</span><?php endif; ?></label>
                                <?php endif; ?>
                                <?php
                                    $max_stars = intval( $field['star_count'] ?? 5 );
                                    $star_id = 'olo-star-' . esc_attr( $fname ) . '-' . wp_rand( 1000, 9999 );
                                ?>
                                <div class="olo-f-star-wrap" id="<?php echo $star_id; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- id composed of literal prefix, esc_attr()-escaped name and wp_rand() ?>" style="display:flex;gap:4px;cursor:pointer">
                                    <?php for ( $si = 1; $si <= $max_stars; $si++ ) : ?>
                                        <span class="olo-f-star" data-val="<?php echo (int) $si; ?>" style="font-size:28px;color:var(--olo-color-border, #9CA3AF);transition:color .15s" role="button" tabindex="0" aria-label="<?php echo (int) $si; ?> stelle">&#9733;</span>
                                    <?php endfor; ?>
                                    <input type="hidden" name="fields[<?php echo esc_attr( $fname ); ?>]" value=""<?php echo esc_attr( $req_attr ); ?> />
                                </div>
                                <script>
                                (function(){
                                    var w=document.getElementById('<?php echo esc_js( $star_id ); ?>');
                                    if(!w)return;
                                    var stars=w.querySelectorAll('.olo-f-star');
                                    var inp=w.querySelector('input[type="hidden"]');
                                    var accent='<?php echo esc_js( $this->safe_color_css( $s['check_accent_color'] ?? '' ) ?: 'var(--olo-color-warning, #F59E0B)' ); ?>';
                                    function set(v){
                                        inp.value=v;
                                        stars.forEach(function(s){
                                            s.style.color=parseInt(s.dataset.val)<=v?accent:'var(--olo-color-border, #9CA3AF)';
                                        });
                                    }
                                    stars.forEach(function(s){
                                        s.addEventListener('click',function(){set(parseInt(s.dataset.val))});
                                        s.addEventListener('keydown',function(e){if(e.key==='Enter'){set(parseInt(s.dataset.val))}});
                                        s.addEventListener('mouseenter',function(){
                                            var val=parseInt(s.dataset.val);
                                            stars.forEach(function(st){st.style.color=parseInt(st.dataset.val)<=val?accent:'var(--olo-color-border, #9CA3AF)'});
                                        });
                                    });
                                    w.addEventListener('mouseleave',function(){
                                        var cur=parseInt(inp.value)||0;
                                        stars.forEach(function(s){s.style.color=parseInt(s.dataset.val)<=cur?accent:'var(--olo-color-border, #9CA3AF)'});
                                    });
                                })();
                                </script>

                            <?php elseif ( $ftype === 'password' ) : ?>
                                <?php if ( $flabel ) : ?>
                                    <label for="<?php echo esc_attr( $field_id ); ?>" class="olo-f-label"><?php echo esc_html( $flabel ); ?><?php if ( $frequired ) : ?><span class="olo-f-required">*</span><?php endif; ?></label>
                                <?php endif; ?>
                                <div class="uk-inline uk-width-1-1" style="position:relative">
                                    <?php if ( $ficon ) : ?>
                                        <?php echo $this->render_icon_html( $ficon, 1, 'class="uk-form-icon"' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- render_icon_html(): nome e attributi passati da esc_attr, SVG dalla libreria delle icone ?>
                                    <?php endif; ?>
                                    <input type="password" id="<?php echo esc_attr( $field_id ); ?>" name="fields[<?php echo esc_attr( $fname ); ?>]" class="uk-input<?php echo esc_attr( $size_class ); ?>" placeholder="<?php echo esc_attr( $fplaceholder ); ?>"<?php echo esc_attr( $req_attr ); ?> autocomplete="new-password" />
                                    <a class="uk-form-icon uk-form-icon-flip" style="cursor:pointer" onclick="var i=this.previousElementSibling;i.type=i.type==='password'?'text':'password'" uk-icon="icon: eye"></a>
                                </div>

                            <?php elseif ( $ftype === 'password_confirm' ) : ?>
                                <?php if ( $flabel ) : ?>
                                    <label for="<?php echo esc_attr( $field_id ); ?>" class="olo-f-label"><?php echo esc_html( $flabel ); ?><?php if ( $frequired ) : ?><span class="olo-f-required">*</span><?php endif; ?></label>
                                <?php endif; ?>
                                <?php $pc_id = 'olo-pwc-' . esc_attr( $fname ) . '-' . wp_rand( 1000, 9999 ); ?>
                                <div style="display:flex;flex-direction:column;gap:8px">
                                    <div class="uk-inline uk-width-1-1">
                                        <input type="password" id="<?php echo esc_attr( $field_id ); ?>" name="fields[<?php echo esc_attr( $fname ); ?>]" class="uk-input<?php echo $size_class; ?>" placeholder="<?php echo esc_attr( $fplaceholder ?: 'Password' ); ?>"<?php echo $req_attr; ?> autocomplete="new-password" data-pwc-main="<?php echo $pc_id; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- id composed of literal prefix, esc_attr()-escaped name and wp_rand(); required/size-class are fixed internal strings ?>" />
                                        <a class="uk-form-icon uk-form-icon-flip" style="cursor:pointer" onclick="var i=this.previousElementSibling;i.type=i.type==='password'?'text':'password'" uk-icon="icon: eye"></a>
                                    </div>
                                    <div class="uk-inline uk-width-1-1">
                                        <input type="password" class="uk-input<?php echo $size_class; ?>" placeholder="<?php echo esc_attr( olobuild_t( 'Conferma password' ) ); ?>" autocomplete="new-password" data-pwc-confirm="<?php echo $pc_id; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- id composed of literal prefix, esc_attr()-escaped name and wp_rand(); size-class is a fixed internal string ?>" />
                                        <a class="uk-form-icon uk-form-icon-flip" style="cursor:pointer" onclick="var i=this.previousElementSibling;i.type=i.type==='password'?'text':'password'" uk-icon="icon: eye"></a>
                                    </div>
                                    <div class="olo-f-pwc-error" data-pwc-error="<?php echo $pc_id; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- id composed of literal prefix, esc_attr()-escaped name and wp_rand() ?>" style="color:var(--olo-color-danger, #C62828);color:<?php echo esc_attr( $err_color ); ?>;font-size:12px;display:none">Le password non corrispondono</div>
                                </div>

                            <?php elseif ( $ftype === 'color' ) : ?>
                                <?php if ( $flabel ) : ?>
                                    <label for="<?php echo esc_attr( $field_id ); ?>" class="olo-f-label"><?php echo esc_html( $flabel ); ?><?php if ( $frequired ) : ?><span class="olo-f-required">*</span><?php endif; ?></label>
                                <?php endif; ?>
                                <div style="display:flex;align-items:center;gap:10px">
                                    <input type="color" id="<?php echo esc_attr( $field_id ); ?>" name="fields[<?php echo esc_attr( $fname ); ?>]" value="<?php echo esc_attr( $fplaceholder ?: '#e1474f' ); ?>" style="width:48px;height:40px;padding:2px;border:<?php echo $bw; ?>px <?php echo $in_tratto; ?> <?php echo $input_bc; ?>;border-radius:<?php echo $radius; ?>;background:<?php echo $input_bg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- style values sanitized above via absint()/safe_color_css()/build_border_radius_css(), stroke from the $in_tratto whitelist ?>;cursor:pointer" oninput="this.nextElementSibling.textContent=this.value" />
                                    <span style="font-size:14px;color:<?php echo $label_color; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- sanitized via safe_color_css() whitelist above ?>;font-family:monospace"><?php echo esc_html( $fplaceholder ?: 'var(--olo-color-text-muted, #e1474f)' ); ?></span>
                                </div>

                            <?php elseif ( $ftype === 'calculation' ) :
                                $calc_formula  = $field['calc_formula'] ?? '';
                                $calc_prefix   = esc_html( $field['calc_prefix'] ?? '' );
                                $calc_suffix   = esc_html( $field['calc_suffix'] ?? '' );
                                $calc_decimals = max( 0, intval( $field['calc_decimals'] ?? 2 ) );
                            ?>
                                <?php if ( $flabel ) : ?>
                                    <label class="olo-f-label"><?php echo esc_html( $flabel ); ?></label>
                                <?php endif; ?>
                                <div class="olo-f-calc-display" data-calc-formula="<?php echo esc_attr( $calc_formula ); ?>" data-calc-decimals="<?php echo (int) $calc_decimals; ?>" data-calc-prefix="<?php echo esc_attr( $calc_prefix ); ?>" data-calc-suffix="<?php echo esc_attr( $calc_suffix ); ?>" style="font-size:20px;font-weight:600;padding:10px 16px;background:<?php echo $input_bg; ?>;color:<?php echo $input_color; ?>;border:<?php echo $bw; ?>px <?php echo $in_tratto; ?> <?php echo $input_bc; ?>;border-radius:<?php echo $radius; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- style values sanitized above via safe_color_css()/absint()/build_border_radius_css(), stroke from the $in_tratto whitelist ?>">
                                    <?php echo $calc_prefix; ?><span class="olo-f-calc-value">0</span><?php echo $calc_suffix; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- both escaped via esc_html() at assignment above ?>
                                </div>
                                <input type="hidden" name="fields[<?php echo esc_attr( $fname ); ?>]" class="olo-f-calc-hidden" value="0" />

                            <?php elseif ( $ftype === 'hidden' ) : ?>
                                <input type="hidden" name="fields[<?php echo esc_attr( $fname ); ?>]" value="<?php echo esc_attr( $field['default_value'] ?? '' ); ?>" />

                            <?php elseif ( $ftype === 'step' ) : ?>
                                <!-- step separator handled by multi-step logic -->

                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <?php if ( $is_multistep ) : ?>
                        <?php if ( $step_idx < $step_count - 1 ) : // all'ultimo passo «Indietro» sta nella riga dell'invio ?>
                        <div class="olo-f-step-nav">
                            <?php if ( $step_idx > 0 ) : ?>
                                <button type="button" class="olo-f-btn olo-f-step-prev"><?php echo esc_html( olobuild_t( 'Indietro' ) ); ?></button>
                            <?php endif; ?>
                            <button type="button" class="olo-f-btn olo-f-step-next"><?php echo esc_html( olobuild_t( 'Avanti' ) ); ?></button>
                        </div>
                        <?php endif; ?>
                        </div><?php // close .olo-f-step-page ?>
                    <?php endif; ?>

                <?php endforeach; // steps loop ?>

                <?php
                // Nel modulo a passi consenso e invio compaiono solo all'ultimo passo (lo script li mostra), con
                // «Indietro» sulla stessa riga dell'invio: prima il consenso si vedeva dal primo passo sotto «Avanti».
                $con_newsletter = ! empty( $s['newsletter_olonews'] ) && defined( 'OLO_NEWS_VERSION' );
                if ( ! empty( $s['privacy_checkbox'] ) || $con_newsletter ) : ?>
                <div class="olo-f-privacy"<?php if ( $is_multistep ) : ?> data-olo-privacy style="display:none"<?php endif; ?>>
                    <?php if ( ! empty( $s['privacy_checkbox'] ) ) : ?>
                    <label class="olo-f-option">
                        <input type="checkbox" class="uk-checkbox" name="_olo_privacy_consent" required />
                        <span><?php echo wp_kses_post( self::link_privacy( $s['privacy_text'] ) ); ?></span>
                    </label>
                    <?php endif; ?>
                    <?php if ( $con_newsletter ) : // facoltativa e mai già spuntata: il consenso alla newsletter si dà a parte ?>
                    <label class="olo-f-option olo-f-newsletter">
                        <input type="checkbox" class="uk-checkbox" name="_olo_newsletter" value="1" />
                        <span><?php echo esc_html( (string) ( $s['newsletter_testo'] ?: olobuild_t( 'Voglio ricevere la newsletter' ) ) ); ?></span>
                    </label>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <?php if ( $is_multistep ) : ?>
                <div class="olo-f-step-nav olo-f-submit-row" data-olo-submit style="display:none">
                    <button type="button" class="olo-f-btn olo-f-step-prev"><?php echo esc_html( olobuild_t( 'Indietro' ) ); ?></button>
                <?php else : ?>
                <div class="uk-margin-top olo-f-submit-row" data-olo-submit style="text-align:<?php echo esc_attr( $s['submit_alignment'] ?: 'left' ); ?>">
                <?php endif; ?>
                    <button type="submit" class="olo-f-btn">
                        <span class="olo-f-btn-text">
                            <?php if ( $btn_icon && $btn_icon_pos === 'left' ) : ?><?php echo $this->render_icon_html( $btn_icon ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- render_icon_html(): nome e attributi passati da esc_attr, SVG dalla libreria delle icone ?><?php endif; ?>
                            <?php echo esc_html( $s['submit_text'] ?: 'Invia' ); ?>
                            <?php if ( $btn_icon && $btn_icon_pos === 'right' ) : ?><?php echo $this->render_icon_html( $btn_icon ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- render_icon_html(): nome e attributi passati da esc_attr, SVG dalla libreria delle icone ?><?php endif; ?>
                        </span>
                        <span class="olo-f-btn-loading"><span uk-spinner="ratio: 0.6"></span> <?php echo esc_html( olobuild_t( 'Invio in corso…' ) ); ?></span>
                    </button>
                </div>

                <div class="olo-f-msg olo-f-msg--success" role="status" aria-live="polite" data-anim="<?php echo esc_attr( $succ_anim ); ?>"></div>
                <div class="olo-f-msg olo-f-msg--error" role="alert" aria-live="assertive" data-anim="<?php echo esc_attr( $err_anim ); ?>"></div>
            </form>
        </div>

        <?php
        // Valori dall'indirizzo (…?prodotto=LR-240): li scrive il browser, così valgono anche nelle pagine in cache.
        foreach ( $fields as $f_param ) {
            if ( '' !== self::nome_param( $f_param['param'] ?? '' ) ) {
                echo '<script>' . self::script_param() . '</script>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JS costante della classe
                break;
            }
        }
        if ( $has_recaptcha ) {
            // reCAPTCHA v3 caricato via enqueue (stampato nel footer della pagina).
            // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- SDK/embed di terze parti da URL remoto: versione controllata dal provider, non si versiona un asset remoto
            wp_enqueue_script( 'olo-recaptcha', 'https://www.google.com/recaptcha/api.js?render=' . rawurlencode( $recaptcha_site_key ), [], null, true );
        }
        ?>

        <script>
        (function(){
            var uid = '<?php echo esc_js( $uid ); ?>';
            var wrapper = document.querySelector('.' + uid);
            if (!wrapper) return;
            var form = wrapper.querySelector('[data-olo-form="' + uid + '"]');
            if (!form) return;

            var isMultistep = <?php echo $is_multistep ? 'true' : 'false'; ?>;
            var hasConditions = <?php echo $has_conditions ? 'true' : 'false'; ?>;
            var hasRecaptcha = <?php echo $has_recaptcha ? 'true' : 'false'; ?>;
            var recaptchaSiteKey = '<?php echo $has_recaptcha ? esc_js( $recaptcha_site_key ) : ''; ?>';
            var totalSteps = <?php echo (int) $step_count; ?>;
            var msgDataPrima = '<?php echo esc_js( olobuild_t( 'La data finale non può essere prima di quella iniziale' ) ); ?>';
            // Messaggi di chi compila: nella lingua della pagina (OLOlang), non più fissi in italiano
            var msgObbligatorio = '<?php echo esc_js( olobuild_t( 'Questo campo è obbligatorio' ) ); ?>';
            var msgEmail = '<?php echo esc_js( olobuild_t( 'Inserisci un indirizzo email valido' ) ); ?>';
            var msgUrl = '<?php echo esc_js( olobuild_t( 'Inserisci un URL valido' ) ); ?>';
            var msgTelefono = '<?php echo esc_js( olobuild_t( 'Inserisci un numero di telefono valido' ) ); ?>';
            var msgFormato = '<?php echo esc_js( olobuild_t( 'Formato non valido' ) ); ?>';
            var msgCorreggi = '<?php echo esc_js( olobuild_t( 'Correggi i campi evidenziati.' ) ); ?>';
            var msgPrivacy = '<?php echo esc_js( olobuild_t( 'Devi accettare la Privacy Policy per procedere.' ) ); ?>';
            var msgInviato = '<?php echo esc_js( olobuild_t( 'Inviato!' ) ); ?>';
            var msgErrore = '<?php echo esc_js( olobuild_t( 'Errore.' ) ); ?>';

            // ─── Date in coppia: la fine di un intervallo (arrivo → partenza, dal → al) non può cadere prima
            // dell'inizio. Il minimo della fine segue l'inizio, così il calendario spegne i giorni prima; se
            // l'inizio si sposta oltre la fine già scelta, la fine si svuota e si sceglie di nuovo.
            var finiData = form.querySelectorAll('[data-olo-dopo]');
            for (var fd = 0; fd < finiData.length; fd++) {
                (function(fine){
                    var inizio = form.querySelector('[name="fields[' + fine.getAttribute('data-olo-dopo') + ']"]');
                    if (!inizio) { return; }
                    function allinea(svuota) {
                        if (inizio.value) { fine.min = inizio.value; } else { fine.removeAttribute('min'); }
                        if (svuota) {
                            if (fine.value) {
                                if (inizio.value) {
                                    if (fine.value < inizio.value) { fine.value = ''; }
                                }
                            }
                        }
                    }
                    inizio.addEventListener('input', function(){ allinea(false); });
                    inizio.addEventListener('change', function(){ allinea(true); });
                    allinea(false);
                })(finiData[fd]);
            }

            // ─── Multi-step state ───
            var currentStep = 0;
            var pages = wrapper.querySelectorAll('.olo-f-step-page');
            var progressFill = wrapper.querySelector('.olo-f-progress-fill');
            var dots = wrapper.querySelectorAll('.olo-f-step-dot');
            var nums = wrapper.querySelectorAll('.olo-f-step-num');
            var lines = wrapper.querySelectorAll('.olo-f-step-line');
            var stepItems = wrapper.querySelectorAll('.olo-f-step-item');
            var submitRow = wrapper.querySelector('[data-olo-submit]');
            var privacyRow = wrapper.querySelector('[data-olo-privacy]');
            // Didascalia della barra («Passo 2 di 3 · Il ritiro»): modello ed etichette stanno negli attributi
            var stepCaption = wrapper.querySelector('[data-olo-step-caption]');
            var stepTpl = '';
            var stepLabels = [];
            if (stepCaption) {
                stepTpl = stepCaption.getAttribute('data-olo-step-tpl') || '';
                try { stepLabels = JSON.parse(stepCaption.getAttribute('data-olo-step-labels') || '[]'); } catch (errLabels) { stepLabels = []; }
            }

            // Consenso privacy e riga dell'invio (con «Indietro») solo all'ultimo passo
            function righeUltimoPasso() {
                var ultimo = (currentStep === totalSteps - 1);
                if (submitRow) { submitRow.style.display = ultimo ? '' : 'none'; }
                if (privacyRow) { privacyRow.style.display = ultimo ? '' : 'none'; }
            }

            function updateStepIndicator() {
                if (!isMultistep) return;
                var pct = ((currentStep + 1) / totalSteps) * 100;
                if (progressFill) { progressFill.style.width = pct + '%'; }
                if (stepCaption) {
                    var capNum = stepCaption.querySelector('.olo-f-step-count');
                    var capNome = stepCaption.querySelector('.olo-f-step-name');
                    if (capNum) { capNum.textContent = stepTpl.split('%1$d').join(String(currentStep + 1)).split('%2$d').join(String(totalSteps)); }
                    if (capNome) { capNome.textContent = stepLabels[currentStep] ? ' · ' + stepLabels[currentStep] : ''; }
                }
                var di;
                for (di = 0; di < dots.length; di++) {
                    dots[di].classList.remove('active', 'completed');
                    if (di === currentStep) { dots[di].classList.add('active'); }
                    if (di < currentStep) { dots[di].classList.add('completed'); }
                }
                for (di = 0; di < nums.length; di++) {
                    nums[di].classList.remove('active', 'completed');
                    if (di === currentStep) { nums[di].classList.add('active'); }
                    if (di < currentStep) { nums[di].classList.add('completed'); }
                }
                for (di = 0; di < lines.length; di++) {
                    if (di < currentStep) { lines[di].classList.add('completed'); }
                    else { lines[di].classList.remove('completed'); }
                }
                for (di = 0; di < stepItems.length; di++) {
                    stepItems[di].classList.remove('active');
                    if (di === currentStep) { stepItems[di].classList.add('active'); }
                }
            }

            function showStep(idx) {
                if (!isMultistep) return;
                for (var p = 0; p < pages.length; p++) {
                    pages[p].classList.remove('active');
                }
                pages[idx].classList.add('active');
                currentStep = idx;
                updateStepIndicator();
                righeUltimoPasso();

                // Scroll to top of form
                wrapper.scrollIntoView({behavior: 'smooth', block: 'nearest'});
            }

            // Dove va il messaggio di un gruppo di scelte (radio, caselle, consenso): UNO solo, sotto il gruppo, nel
            // riquadro del campo. Prima ne compariva uno accanto a ogni opzione.
            function riquadroScelte(el) {
                return el.closest('[data-field-name]') || el.closest('.olo-f-privacy') || el.parentNode;
            }
            function mettiErrore(dove, testo) {
                var span = document.createElement('span');
                span.className = 'olo-f-field-error';
                span.textContent = testo;
                dove.appendChild(span);
            }

            // Validate required fields in a container (step page or entire form)
            function validateContainer(container) {
                // Clear previous validation states in this container
                var prevDanger = container.querySelectorAll('.uk-form-danger');
                for (var d = 0; d < prevDanger.length; d++) {
                    prevDanger[d].classList.remove('uk-form-danger');
                }
                var prevErr = container.querySelectorAll('.olo-f-field-error');
                for (var e = 0; e < prevErr.length; e++) {
                    prevErr[e].remove();
                }

                var valid = true;
                var firstInvalid = null;
                var gruppiSegnati = {};

                // Gruppi di caselle obbligatori: classe d'errore sulle caselle, un messaggio sotto il gruppo e il fuoco
                // sulla prima casella. Prima il fuoco andava al div del gruppo, che non lo prende, e non si vedeva niente.
                var checkGroups = container.querySelectorAll('[data-olo-check-required]');
                for (var g = 0; g < checkGroups.length; g++) {
                    var groupEl = checkGroups[g];
                    // Skip if inside a hidden conditional wrapper
                    var condParent = groupEl.closest('.olo-f-cond-hidden');
                    if (condParent) { continue; }
                    var checked = groupEl.querySelectorAll('input[type="checkbox"]:checked');
                    if (checked.length === 0) {
                        valid = false;
                        var caselle = groupEl.querySelectorAll('input[type="checkbox"]');
                        for (var k = 0; k < caselle.length; k++) { caselle[k].classList.add('uk-form-danger'); }
                        mettiErrore(riquadroScelte(groupEl), msgObbligatorio);
                        if (!firstInvalid) { firstInvalid = caselle.length ? caselle[0] : groupEl; }
                    }
                }

                // Validate all required inputs/textareas/selects
                var allInputs = container.querySelectorAll('input, textarea, select');
                for (var i = 0; i < allInputs.length; i++) {
                    var el = allInputs[i];
                    // Skip hidden inputs and honeypot
                    if (el.type === 'hidden') { continue; }
                    // Skip fields inside conditionally hidden wrappers
                    var hiddenParent = el.closest('.olo-f-cond-hidden');
                    if (hiddenParent) { continue; }
                    if (!el.checkValidity()) {
                        el.classList.add('uk-form-danger');
                        var errMsg = '';
                        if (el.validity.valueMissing) {
                            errMsg = msgObbligatorio;
                        } else if (el.validity.typeMismatch) {
                            if (el.type === 'email') { errMsg = msgEmail; }
                            else if (el.type === 'url') { errMsg = msgUrl; }
                            else { errMsg = msgFormato; }
                        } else if (el.validity.patternMismatch) {
                            if (el.type === 'tel') { errMsg = msgTelefono; }
                            else { errMsg = el.title || msgFormato; }
                        } else if (el.validity.rangeUnderflow) {
                            if (el.hasAttribute('data-olo-dopo')) { errMsg = msgDataPrima; }
                        }
                        if (errMsg) {
                            if (el.type === 'radio' || el.type === 'checkbox') {
                                if (!gruppiSegnati[el.name]) {
                                    gruppiSegnati[el.name] = true;
                                    mettiErrore(riquadroScelte(el), errMsg);
                                }
                            } else {
                                mettiErrore(el.parentNode, errMsg);
                            }
                        }
                        if (!firstInvalid) { firstInvalid = el; }
                        valid = false;
                    }
                }

                // Validate password_confirm fields
                var pwcMains = container.querySelectorAll('[data-pwc-main]');
                for (var p = 0; p < pwcMains.length; p++) {
                    var pid = pwcMains[p].getAttribute('data-pwc-main');
                    var confirmEl = container.querySelector('[data-pwc-confirm="' + pid + '"]');
                    var errEl = container.querySelector('[data-pwc-error="' + pid + '"]');
                    if (confirmEl) {
                        if (pwcMains[p].value !== confirmEl.value) {
                            valid = false;
                            confirmEl.classList.add('uk-form-danger');
                            if (errEl) { errEl.style.display = 'block'; }
                            if (!firstInvalid) { firstInvalid = confirmEl; }
                        } else {
                            if (errEl) { errEl.style.display = 'none'; }
                        }
                    }
                }

                // Il fuoco sul primo campo da correggere nell'ordine della pagina (anche quando è la casella di un gruppo)
                var primoInvalido = container.querySelector('.uk-form-danger') || firstInvalid;
                if (primoInvalido) {
                    if (primoInvalido.focus) { primoInvalido.focus(); }
                }

                return valid;
            }

            // ─── Multi-step: navigation event delegation ───
            if (isMultistep) {
                // Stato iniziale: consenso e invio nascosti fino all'ultimo passo (già nascosti nell'HTML)
                righeUltimoPasso();

                wrapper.addEventListener('click', function(ev) {
                    var prevBtn = ev.target.closest('.olo-f-step-prev');
                    if (prevBtn) {
                        if (currentStep > 0) { showStep(currentStep - 1); }
                        return;
                    }
                    var nextBtn = ev.target.closest('.olo-f-step-next');
                    if (nextBtn) {
                        // Validate current step before proceeding
                        if (validateContainer(pages[currentStep])) {
                            if (currentStep < totalSteps - 1) {
                                showStep(currentStep + 1);
                            }
                        }
                        return;
                    }
                });
            }

            // ─── Valore di un campo (condizioni e campi calcolati) ───
            // Sta fuori da «if (hasConditions)»: dichiarata lì dentro, a condizioni spente restava
            // undefined e il Campo calcolato andava in errore a ogni battuta, fermo a 0.
            // Un gruppo radio si legge dalla voce scelta: querySelector dava la prima, scelta o no.
            function getFieldValue(name) {
                // Try standard input/textarea/select
                var el = wrapper.querySelector('[name="fields[' + name + ']"]');
                if (el) {
                    if (el.tagName === 'SELECT') { return el.value; }
                    if (el.tagName === 'TEXTAREA') { return el.value; }
                    if (el.tagName === 'INPUT') {
                        if (el.type !== 'radio') { return el.value; }
                    }
                }
                // Check radio buttons
                var radios = wrapper.querySelectorAll('[name="fields[' + name + ']"]');
                for (var r = 0; r < radios.length; r++) {
                    if (radios[r].type === 'radio') {
                        if (radios[r].checked) { return radios[r].value; }
                    }
                }
                // Check checkboxes (multi-value)
                var checks = wrapper.querySelectorAll('[name="fields[' + name + '][]"]');
                var vals = [];
                for (var c = 0; c < checks.length; c++) {
                    if (checks[c].checked) { vals.push(checks[c].value); }
                }
                if (vals.length) { return vals.join(','); }
                return '';
            }

            // ─── Conditional logic ───
            if (hasConditions) {
                var condFields = wrapper.querySelectorAll('[data-cond-field]');

                function evalCondition(field, op, value) {
                    var current = getFieldValue(field);
                    if (op === 'equals') { return current === value; }
                    if (op === 'not_equals') { return current !== value; }
                    if (op === 'contains') { return current.indexOf(value) !== -1; }
                    if (op === 'not_empty') { return current !== ''; }
                    if (op === 'empty') { return current === ''; }
                    return true;
                }

                function checkConditions() {
                    for (var i = 0; i < condFields.length; i++) {
                        var el = condFields[i];
                        var cf = el.getAttribute('data-cond-field');
                        var co = el.getAttribute('data-cond-op');
                        var cv = el.getAttribute('data-cond-value');
                        var visible = evalCondition(cf, co, cv);

                        if (visible) {
                            el.classList.remove('olo-f-cond-hidden');
                            // Re-enable required attributes that were disabled
                            var reqInputs = el.querySelectorAll('[data-was-required]');
                            for (var ri = 0; ri < reqInputs.length; ri++) {
                                reqInputs[ri].setAttribute('required', '');
                            }
                        } else {
                            el.classList.add('olo-f-cond-hidden');
                            // Disable required on hidden fields so they don't block validation
                            var allReq = el.querySelectorAll('[required]');
                            for (var ai = 0; ai < allReq.length; ai++) {
                                allReq[ai].setAttribute('data-was-required', '1');
                                allReq[ai].removeAttribute('required');
                            }
                            // Clear values of hidden fields so they are not submitted
                            var hiddenInputs = el.querySelectorAll('input, textarea, select');
                            for (var hi = 0; hi < hiddenInputs.length; hi++) {
                                var inp = hiddenInputs[hi];
                                if (inp.type === 'checkbox' || inp.type === 'radio') {
                                    inp.checked = false;
                                } else {
                                    inp.value = '';
                                }
                                // Remove danger state
                                inp.classList.remove('uk-form-danger');
                            }
                        }
                    }
                }

                // Listen to all input changes via event delegation
                wrapper.addEventListener('input', checkConditions);
                wrapper.addEventListener('change', checkConditions);
                // Initial evaluation
                checkConditions();
            }

            // ─── Calculated fields ───
            var calcFields = wrapper.querySelectorAll('.olo-f-calc-display');
            if (calcFields.length > 0) {
                function evalCalc() {
                    for (var ci = 0; ci < calcFields.length; ci++) {
                        var cf = calcFields[ci];
                        var formula = cf.getAttribute('data-calc-formula') || '';
                        var decimals = parseInt(cf.getAttribute('data-calc-decimals') || '2');
                        var prefix = cf.getAttribute('data-calc-prefix') || '';
                        var suffix = cf.getAttribute('data-calc-suffix') || '';

                        // Replace {field_name} with actual values
                        var expr = formula.replace(/\{([^}]+)\}/g, function(m, name) {
                            return parseFloat(getFieldValue(name)) || 0;
                        });

                        // Safe evaluation: only allow numbers and math operators
                        var result = 0;
                        try {
                            expr = expr.replace(/[^0-9+\-*/.() ]/g, '');
                            if (expr) { result = Function('"use strict"; return (' + expr + ')')(); }
                        } catch(e) { result = 0; }

                        if (isNaN(result) || !isFinite(result)) { result = 0; }
                        result = parseFloat(result.toFixed(decimals));

                        var display = cf.querySelector('.olo-f-calc-value');
                        if (display) { display.textContent = result; }
                        var hidden = cf.parentElement.querySelector('.olo-f-calc-hidden');
                        if (hidden) { hidden.value = result; }
                    }
                }
                wrapper.addEventListener('input', evalCalc);
                wrapper.addEventListener('change', evalCalc);
                evalCalc();
            }

            // ─── Form submission ───
            function doSubmit() {
                var btn = form.querySelector('[type="submit"]');
                var msgOk = form.querySelector('.olo-f-msg--success');
                var msgErr = form.querySelector('.olo-f-msg--error');
                msgOk.style.display = 'none';
                msgOk.className = 'olo-f-msg olo-f-msg--success';
                msgErr.style.display = 'none';
                msgErr.className = 'olo-f-msg olo-f-msg--error';

                // For multi-step forms, validate all visible pages
                if (isMultistep) {
                    // Validate the last step (current step) which should be the final one
                    if (!validateContainer(pages[currentStep])) {
                        showMsg(msgErr, msgCorreggi);
                        return;
                    }
                } else {
                    if (!validateContainer(form)) {
                        showMsg(msgErr, msgCorreggi);
                        return;
                    }
                }

                // Validate privacy checkbox if present
                var privacyCheck = form.querySelector('[name="_olo_privacy_consent"]');
                if (privacyCheck) {
                    if (!privacyCheck.checked) {
                        showMsg(msgErr, msgPrivacy);
                        privacyCheck.focus();
                        return;
                    }
                }

                btn.disabled = true;
                form.classList.add('olo-f-sending');

                // Build FormData, excluding conditionally hidden fields
                var fd = new FormData();
                // Add hidden control fields
                var hiddenControls = form.querySelectorAll('input[type="hidden"]');
                for (var h = 0; h < hiddenControls.length; h++) {
                    fd.append(hiddenControls[h].name, hiddenControls[h].value);
                }
                // Add honeypot
                var honeypotEl = form.querySelector('[name="olo_website_url"]');
                if (honeypotEl) { fd.append('olo_website_url', honeypotEl.value); }
                // Add privacy consent
                if (privacyCheck) {
                    if (privacyCheck.checked) { fd.append('_olo_privacy_consent', '1'); }
                }
                // La casella della newsletter (OLOnews): solo se spuntata
                var newsletterCheck = form.querySelector('[name="_olo_newsletter"]');
                if (newsletterCheck && newsletterCheck.checked) { fd.append('_olo_newsletter', '1'); }
                // Add visible form fields only (skip hidden conditional fields)
                var allFieldWrappers = form.querySelectorAll('[data-field-name]');
                for (var w = 0; w < allFieldWrappers.length; w++) {
                    var fw = allFieldWrappers[w];
                    // Skip conditionally hidden
                    if (fw.classList.contains('olo-f-cond-hidden')) { continue; }
                    var wInputs = fw.querySelectorAll('input, textarea, select');
                    for (var wi = 0; wi < wInputs.length; wi++) {
                        var inp = wInputs[wi];
                        if (inp.type === 'file') {
                            for (var fi = 0; fi < inp.files.length; fi++) {
                                fd.append(inp.name, inp.files[fi]);
                            }
                        } else if (inp.type === 'checkbox') {
                            if (inp.checked) { fd.append(inp.name, inp.value); }
                        } else if (inp.type === 'radio') {
                            if (inp.checked) { fd.append(inp.name, inp.value); }
                        } else {
                            fd.append(inp.name, inp.value);
                        }
                    }
                }
                // Also add standalone hidden fields (not wrapped in data-field-name)
                var standaloneHidden = form.querySelectorAll('input[type="hidden"][name^="fields["]');
                for (var sh = 0; sh < standaloneHidden.length; sh++) {
                    fd.append(standaloneHidden[sh].name, standaloneHidden[sh].value);
                }

                fetch('<?php echo esc_url( rest_url( 'olobuild/v1/form/submit' ) ); ?>', {
                    method: 'POST',
                    body: fd,
                    credentials: 'same-origin'
                })
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    btn.disabled = false;
                    form.classList.remove('olo-f-sending');
                    if (data.success) {
                        showMsg(msgOk, data.data.message || msgInviato);
                        form.reset();
                        form.querySelectorAll('.uk-form-danger').forEach(function(el) { el.classList.remove('uk-form-danger'); });
                        form.querySelectorAll('.olo-f-field-error').forEach(function(el) { el.remove(); });
                        // Reset multi-step to first step
                        if (isMultistep) { showStep(0); }
                        // Re-evaluate conditions after reset (e i campi calcolati, che restavano
                        // sul totale di prima con il modulo già vuoto)
                        if (hasConditions || calcFields.length) {
                            var evt = new Event('change', {bubbles: true});
                            wrapper.dispatchEvent(evt);
                        }
                        var redirect = data.data.redirect;
                        if (redirect) {
                            setTimeout(function() { window.location.href = redirect; }, 1500);
                        }
                    } else {
                        showMsg(msgErr, data.data.message || msgErrore);
                    }
                })
                .catch(function() {
                    btn.disabled = false;
                    form.classList.remove('olo-f-sending');
                    showMsg(msgErr, '<?php echo esc_js( $s['error_message'] ); ?>');
                });
            }

            form.addEventListener('submit', function(e) {
                e.preventDefault();

                if (hasRecaptcha) {
                    // Check if token already exists (avoid re-requesting)
                    var existingToken = form.querySelector('[name="_olo_recaptcha_token"]');
                    if (existingToken) {
                        existingToken.remove();
                    }
                    if (typeof grecaptcha !== 'undefined') {
                        grecaptcha.ready(function(){
                            grecaptcha.execute(recaptchaSiteKey, {action: 'olo_form_submit'}).then(function(token){
                                var input = document.createElement('input');
                                input.type = 'hidden';
                                input.name = '_olo_recaptcha_token';
                                input.value = token;
                                form.appendChild(input);
                                doSubmit();
                            });
                        });
                    } else {
                        // reCAPTCHA script failed to load, submit anyway
                        doSubmit();
                    }
                } else {
                    doSubmit();
                }
            });

            // Il messaggio va via appena il campo cambia. Un gruppo di scelte alla prima scelta (anche con l'evento
            // change), su tutto il gruppo: prima restava accanto alle altre opzioni fino all'«Avanti» successivo.
            function pulisciCampo(t) {
                if (!t) { return; }
                if (!t.classList) { return; }
                if (t.type === 'radio' || t.type === 'checkbox') {
                    var box = riquadroScelte(t);
                    var scelte = box.querySelectorAll('input[type="' + t.type + '"]');
                    for (var q = 0; q < scelte.length; q++) { scelte[q].classList.remove('uk-form-danger'); }
                    var errGruppo = box.querySelector('.olo-f-field-error');
                    if (errGruppo) { errGruppo.remove(); }
                    return;
                }
                t.classList.remove('uk-form-danger');
                var fieldErr = t.parentNode.querySelector('.olo-f-field-error');
                if (fieldErr) { fieldErr.remove(); }
            }
            form.addEventListener('input', function(e) { pulisciCampo(e.target); });
            form.addEventListener('change', function(e) { pulisciCampo(e.target); });

            function showMsg(el, text) {
                el.textContent = text;
                el.style.display = 'block';
                var anim = el.dataset.anim;
                if (anim === 'shake') {
                    el.classList.add('olo-f-anim-shake');
                    setTimeout(function() { el.classList.remove('olo-f-anim-shake'); }, 600);
                } else if (anim) {
                    el.classList.add('uk-animation-' + anim);
                }
            }

            // ─── File upload client-side validation ───
            var fileWraps = wrapper.querySelectorAll('.olo-f-file-wrap');
            for (var fw = 0; fw < fileWraps.length; fw++) {
                (function(wrap) {
                    var input    = wrap.querySelector('.olo-f-file-input');
                    var info     = wrap.querySelector('.olo-f-file-info');
                    var listEl   = wrap.querySelector('.olo-f-file-list');
                    var errEl    = wrap.querySelector('.olo-f-file-error');
                    var maxSize  = parseInt(wrap.dataset.maxSize, 10) || 5;
                    var maxFiles = parseInt(wrap.dataset.maxFiles, 10) || 1;
                    var allowed  = (wrap.dataset.allowed || '').toLowerCase().split(',').map(function(s){return s.trim()});

                    input.addEventListener('change', function() {
                        errEl.style.display = 'none';
                        errEl.textContent = '';
                        listEl.innerHTML = '';

                        var files = input.files;
                        if (!files.length) {
                            info.textContent = <?php echo wp_json_encode( olobuild_t( 'Nessun file selezionato' ) ); ?>;
                            return;
                        }

                        // Validate count
                        if (files.length > maxFiles) {
                            errEl.textContent = <?php /* translators: %d: numero massimo di file */ echo wp_json_encode( olobuild_t( 'Numero massimo di file: %d.' ) ); ?>.replace('%d', maxFiles);
                            errEl.style.display = 'block';
                            input.value = '';
                            info.textContent = <?php echo wp_json_encode( olobuild_t( 'Nessun file selezionato' ) ); ?>;
                            return;
                        }

                        var errors = [];
                        var names = [];
                        for (var i = 0; i < files.length; i++) {
                            var file = files[i];
                            var ext = '.' + file.name.split('.').pop().toLowerCase();

                            // Validate type
                            if (allowed.length > 0) {
                                if (allowed[0] !== '') {
                                    var typeOk = false;
                                    for (var a = 0; a < allowed.length; a++) {
                                        if (ext === allowed[a]) { typeOk = true; break; }
                                    }
                                    if (!typeOk) {
                                        errors.push(<?php /* translators: %s: nome del file */ echo wp_json_encode( olobuild_t( '%s: tipo di file non consentito' ) ); ?>.replace('%s', function(){ return file.name; }));
                                        continue;
                                    }
                                }
                            }

                            // Validate size
                            if (file.size > maxSize * 1024 * 1024) {
                                errors.push(<?php /* translators: 1: nome del file, 2: dimensione massima in MB */ echo wp_json_encode( olobuild_t( '%1$s: supera il limite di %2$s MB' ) ); ?>.replace('%2$s', maxSize).replace('%1$s', function(){ return file.name; }));
                                continue;
                            }

                            names.push(file.name);

                            // Add to list with remove button
                            var item = document.createElement('div');
                            item.className = 'olo-f-file-list-item';
                            item.innerHTML = '<span>' + file.name + ' (' + (file.size / 1024 / 1024).toFixed(2) + ' MB)</span>';
                            listEl.appendChild(item);
                        }

                        if (errors.length) {
                            errEl.textContent = errors.join('; ');
                            errEl.style.display = 'block';
                            input.value = '';
                            info.textContent = <?php echo wp_json_encode( olobuild_t( 'Nessun file selezionato' ) ); ?>;
                            listEl.innerHTML = '';
                            return;
                        }

                        if (names.length === 1) {
                            info.textContent = names[0];
                        } else {
                            info.textContent = <?php /* translators: %d: numero di file scelti */ echo wp_json_encode( olobuild_t( 'File selezionati: %d' ) ); ?>.replace('%d', names.length);
                        }
                    });
                })(fileWraps[fw]);
            }
        })();
        </script>

        <?php
                // Border system
        $border_css        = $this->build_border_css( $s['border'] ?? [] );
        $border_hover_css  = $this->build_border_hover_css( ".{$uid}", $s['border'] ?? [], $s['border_hover'] ?? [], intval( $s['border_hover_duration'] ?? 300 ) );
        $border_effect_css = $this->build_border_effect_css( ".{$uid}", $s['border'] ?? [], $s );
        if ( $border_css || $border_hover_css || $border_effect_css ) {
            echo '<style>';
            if ( $border_css ) echo ".{$uid}{{$border_css}}"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS generated by Olobuild_Tile_Base::build_border_css() (integer-forced widths) for the internally generated uid
            echo $border_hover_css . $border_effect_css . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS generated by Olobuild_Tile_Base::build_border_hover_css()/build_border_effect_css() shared helpers
        }
        return ob_get_clean();
    }

    /**
     * Opzioni di select, radio e checkbox: una per riga, come dice il campo.
     * Si divideva anche sulle virgole, e «200 – 1,000 ha» diventava due voci («200 – 1» e
     * «000 ha»). La virgola resta separatore solo per gli elenchi storici scritti su una
     * riga sola («Sì, No»), che senza a-capo non avrebbero altro modo di dividersi.
     */
    private function parse_options( $raw ) {
        if ( empty( $raw ) ) {
            return [ 'Opzione 1', 'Opzione 2' ];
        }
        $raw  = str_replace( "\r", '', (string) $raw );
        $sep  = ( strpos( $raw, "\n" ) !== false ) ? '/\n+/' : '/,+/';
        $opts = array_values( array_filter( array_map( 'trim', preg_split( $sep, $raw ) ), 'strlen' ) );
        return ! empty( $opts ) ? $opts : [ 'Opzione 1', 'Opzione 2' ];
    }
}
