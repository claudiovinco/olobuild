import { textEffectsFields, textEffectsDefaults, borderFields, borderDefault, borderHoverDefault, borderEffectDefaults, withHover } from './_shared';
import { t } from '@/i18n';

/**
 * Etichetta dell'interruttore di un servizio che usa chiavi globali: se in Configurazione
 * → Integrazioni form la chiave manca lo dice qui (la description dei campi in linea non si
 * vede), invece di lasciare un interruttore che non fa niente. Il builder riceve solo sì/no
 * (oloData.formIntegrations, da Olobuild_Form_Handler::integrations_status()); fuori dal
 * builder, o senza il dato, l'etichetta resta il solo nome.
 */
function etichettaServizio(nome, servizio) {
  const stato = typeof window !== 'undefined' ? window.oloData?.formIntegrations : null;
  if (!stato || stato[servizio] !== false) return nome;
  // In coda all'etichetta «— chiave mancante in Configurazione» si tagliava nella colonna stretta: basta un segno,
  // la spiegazione sta nella (i) dell'interruttore (avvisoServizio).
  return nome + ' · ' + t('senza chiave');
}
function avvisoServizio(servizio) {
  const stato = typeof window !== 'undefined' ? window.oloData?.formIntegrations : null;
  return stato && stato[servizio] === false ? t('Manca la chiave del servizio: si inserisce in Sistema › Configurazione › Servizi. Senza, l’interruttore non ha effetto.') : undefined;
}

/**
 * Il modulo è davvero a passi (interruttore acceso e almeno un separatore): i pulsanti stanno nelle righe dei
 * passi, con le etichette al centro e «Indietro» accanto all'invio, e allineamento e larghezza piena del
 * pulsante non agiscono (il PHP fa lo stesso conto: senza separatori il modulo resta a pagina singola).
 */
const aPassi = (s) => !!s.enable_multistep && (Array.isArray(s.fields) ? s.fields : []).some((f) => f && f.field_type === 'step');

/**
 * Tile Form — split CONTENUTO/STILE.
 *   fields[]      → campi del form, impostazioni invio (email_to/cc/from/subject/messaggi/redirect/anim),
 *                   auto-reply, pulsante invio (text+icon+pos+align+fullwidth), multi-step toggle+style+labels,
 *                   conditions toggle, file upload, archiviazione, anti-spam, integrazioni (mailchimp/webhook/hubspot/AC/CK/brevo), privacy
 *   styleFields[] → preset, bg, text-effects, contenitore (max-width/align), stile campi (layout/colori/border/radius/size/focus/gap),
 *                   stile pulsante (colori/radius/padding/font/letter/transform/border+hover), checkbox/radio aspect
 */
export default {
  type: 'form',
  name: t('Form Contatti'),
  icon: 'dashicons-email-alt',
  category: 'marketing',
  defaults: {
    bg: { type: 'none' },
    typography_preset: '',
    preset: 'custom',
    fields: [
      { id: 'f-1', field_type: 'text', label: t('Nome'), placeholder: t('Il tuo nome'), name: 'nome', required: true, width: '1-2', options: '', icon: 'user', condition_field: '', condition_operator: 'equals', condition_value: '' },
      { id: 'f-2', field_type: 'email', label: t('Email'), placeholder: t('La tua email'), name: 'email', required: true, width: '1-2', options: '', icon: 'mail', condition_field: '', condition_operator: 'equals', condition_value: '' },
      { id: 'f-3', field_type: 'text', label: t('Oggetto'), placeholder: t('Oggetto del messaggio'), name: 'oggetto', required: false, width: '1-1', options: '', icon: '', condition_field: '', condition_operator: 'equals', condition_value: '' },
      { id: 'f-4', field_type: 'textarea', label: t('Messaggio'), placeholder: t('Scrivi il tuo messaggio...'), name: 'messaggio', required: true, width: '1-1', options: '', icon: '', condition_field: '', condition_operator: 'equals', condition_value: '' },
    ],
    email_to: '',
    email_cc: '',
    email_from_name: '',
    email_subject: 'Nuovo messaggio dal sito',
    success_message: 'Messaggio inviato con successo! Ti risponderemo al più presto.',
    error_message: 'Si è verificato un errore. Riprova più tardi.',
    redirect_url: '',
    success_animation: 'slide-top-small',
    error_animation: 'shake',
    auto_reply: false,
    auto_reply_subject: 'Grazie per averci contattato',
    auto_reply_message: 'Abbiamo ricevuto il tuo messaggio e ti risponderemo al più presto.',
    auto_reply_copia: false,
    auto_reply_copia_titolo: 'Ecco cosa ci hai scritto',
    submit_text: 'Invia messaggio',
    submit_icon: '',
    submit_icon_pos: 'left',
    submit_alignment: 'left',
    submit_full_width: false,
    form_max_width: '0',
    form_align: 'left',
    form_layout: 'stacked',
    label_color: '',
    label_size: '14',
    label_weight: '500',
    label_transform: '',
    label_letter_spacing: '',
    label_font_family: '',
    input_bg: '',
    input_color: '',
    input_border_color: '',
    input_border_width: '1',
    input_border_style: 'box',
    input_font_family: '',
    input_radius: '6',
    input_size: 'default',
    input_focus_border: '',
    input_focus_shadow: true,
    input_placeholder_opacity: '0.4',
    gap: '16',
    submit_bg: '',
    submit_color: '',
    submit_radius: '6',
    tile_padding: { top: 0, right: 0, bottom: 0, left: 0 },
    // Gli stessi del PHP: servono al «Padding pulsante» per partire dai valori resi.
    submit_padding_x: '32',
    submit_padding_y: '14',
    submit_font_size: '16',
    submit_font_weight: '600',
    submit_hover_bg: '',
    submit_border_width: '0',
    submit_border_color: '',
    submit_hover_border_color: '',
    submit_letter_spacing: '0.3',
    submit_text_transform: 'none',
    submit_font_family: '',
    check_accent_color: '',
    check_bg: '',
    check_border_color: '',
    check_size: '18',
    check_label_gap: '8',
    honeypot: true,
    rate_limit: true,
    rate_limit_max: '5',
    rate_limit_window: '60',
    enable_multistep: false,
    step_style: 'progress',
    step_labels: '',
    enable_conditions: false,
    recaptcha_enabled: false,
    mailchimp_enabled: false,
    mailchimp_list_id: '',
    mailchimp_email_field: 'email',
    mailchimp_merge_fields: '',
    webhook_enabled: false,
    webhook_url: '',
    webhook_method: 'POST',
    hubspot_enabled: false,
    hubspot_portal_id: '',
    hubspot_form_guid: '',
    hubspot_email_field: 'email',
    hubspot_field_map: '',
    activecampaign_enabled: false,
    activecampaign_list_id: '',
    activecampaign_email_field: 'email',
    convertkit_enabled: false,
    convertkit_form_id: '',
    convertkit_email_field: 'email',
    brevo_enabled: false,
    brevo_list_id: '',
    brevo_email_field: 'email',
    file_max_size: '5',
    file_types: '.pdf,.doc,.docx,.jpg,.png',
    store_submissions: false,
    form_name: '',
    submissions_limit: 0,
    limit_message: 'Il modulo è chiuso: sono arrivati tutti gli invii previsti.',
    // Posti a numero chiuso (1.4.685): 0 = spento, il modulo resta com'era
    seats_total: 0,
    seats_month: 0,
    seats_text: '',
    seats_month_full_text: '',
    // Controllo della pagina allegata (1.4.685): spento = com'era
    page_check: false,
    page_check_scope: 'sandbox',
    page_min_tiles: 8,
    page_min_sections: 3,
    page_min_personal: 50,
    privacy_checkbox: false,
    privacy_text: 'Accetto il trattamento dei dati personali secondo la <a href="/privacy-policy">Privacy Policy</a>',
    // 1.4.1509: la casella facoltativa della newsletter, quando c'è OLOnews
    newsletter_olonews: false,
    newsletter_testo: 'Voglio ricevere la newsletter',
    ...textEffectsDefaults,
    text_effect_target: 'label',
    border: { ...borderDefault },
    border_hover: { ...borderHoverDefault },
    border_hover_duration: 300,
    ...borderEffectDefaults,
  },

  // Appena nata: un modulo contatti completo — nome, email, telefono e motivo affiancati a
  // due a due, il messaggio, il consenso privacy e il pulsante d'invio con la freccia.
  partenza: {
    fields: [
      { id: 'f-1', field_type: 'text', label: t('Nome e cognome'), placeholder: t('Mario Rossi'), name: 'nome', required: true, width: '1-2', options: '', icon: 'user', condition_field: '', condition_operator: 'equals', condition_value: '' },
      { id: 'f-2', field_type: 'email', label: t('Email'), placeholder: t('nome@esempio.it'), name: 'email', required: true, width: '1-2', options: '', icon: 'mail', condition_field: '', condition_operator: 'equals', condition_value: '' },
      { id: 'f-3', field_type: 'tel', label: t('Telefono'), placeholder: t('+39 333 123 4567'), name: 'telefono', required: false, width: '1-2', options: '', icon: 'phone', condition_field: '', condition_operator: 'equals', condition_value: '' },
      { id: 'f-4', field_type: 'select', label: t('Motivo del contatto'), placeholder: t('Scegli un motivo'), name: 'motivo', required: false, width: '1-2', options: t('Richiesta di informazioni\nPreventivo\nPrenotazione\nAltro'), icon: '', condition_field: '', condition_operator: 'equals', condition_value: '' },
      { id: 'f-5', field_type: 'textarea', label: t('Messaggio'), placeholder: t('Raccontaci come possiamo aiutarti'), name: 'messaggio', required: true, width: '1-1', options: '', icon: '', condition_field: '', condition_operator: 'equals', condition_value: '' },
    ],
    submit_text: t('Invia la richiesta'),
    submit_icon: 'arrow-right',
    submit_icon_pos: 'right',
    privacy_checkbox: true,
  },

  fields: [
    { key: 'fields', label: t('Campi del modulo'), type: 'content-items', etichettaDa: 'label|field_type',
      itemFields: [
        { key: 'field_type', label: t('Tipo campo'), type: 'select', options: [
          { value: 'text', label: t('Testo') },
          { value: 'email', label: t('Email') },
          { value: 'tel', label: t('Telefono') },
          { value: 'url', label: t('URL') },
          { value: 'number', label: t('Numero') },
          { value: 'date', label: t('Data') },
          { value: 'time', label: t('Ora') },
          { value: 'textarea', label: t('Area di testo') },
          { value: 'select', label: t('Seleziona') },
          { value: 'radio', label: t('Scelta singola') },
          { value: 'checkbox', label: t('Scelta multipla') },
          { value: 'hidden', label: t('Nascosto') },
          { value: 'file', label: t('File upload') },
          { value: 'datetime', label: t('Data e ora') },
          { value: 'range', label: t('Range slider') },
          { value: 'star_rating', label: t('Valutazione stelle') },
          { value: 'password', label: t('Password') },
          { value: 'password_confirm', label: t('Conferma password') },
          { value: 'color', label: t('Selettore colore') },
          { value: 'calculation', label: t('Campo calcolato') },
          { value: 'step', label: t('── Separatore step ──') },
        ]},
        { key: 'label', label: t('Etichetta'), type: 'text' },
        { key: 'name', label: t('Nome tecnico'), type: 'text', partenzaFissa: true,
          description: t('Il nome con cui il campo arriva nell’email e negli invii, senza spazi (es. telefono). Lo usano le condizioni e le integrazioni.') },
        { key: 'placeholder', label: t('Placeholder'), type: 'text' },
        { key: 'icon', label: t('Icona campo'), type: 'icon',
          condition: { field: 'field_type', op: 'in', value: ['text', 'email', 'tel', 'url', 'number', 'date', 'time'] } },
        { key: 'required', label: t('Obbligatorio'), type: 'toggle' },
        { key: 'options', label: t('Opzioni (una per riga)'), type: 'textarea',
          condition: { field: 'field_type', op: 'in', value: ['select', 'radio', 'checkbox'] } },
        { key: 'param', label: t('Valore dall\'indirizzo'), type: 'text', placeholder: 'prodotto',
          condition: { field: 'field_type', op: 'in', value: ['text', 'email', 'tel', 'url', 'number', 'textarea', 'select', 'radio', 'hidden'] },
          description: t('Il nome di un parametro dell\'indirizzo della pagina. Con «prodotto», chi arriva da …?prodotto=LR-240 trova il campo già scritto (un campo nascosto prende sempre quel valore). Il pulsante del preventivo della Scheda tecnica lo usa per portare il codice del prodotto.') },
        { type: 'separator', label: t('Impostazioni tipo campo'),
          condition: { field: 'field_type', op: 'in', value: ['file', 'range', 'star_rating', 'hidden', 'calculation'] } },
        { key: 'file_allowed_types', label: t('Tipi file ammessi'), type: 'text',
          condition: { field: 'field_type', op: 'in', value: ['file'] } },
        { key: 'file_max_size', label: t('Max dimensione (MB)'), type: 'number',
          condition: { field: 'field_type', op: 'in', value: ['file'] } },
        { key: 'file_max_files', label: t('Max file'), type: 'number',
          condition: { field: 'field_type', op: 'in', value: ['file'] } },
        { key: 'file_button_text', label: t('Testo pulsante'), type: 'text',
          condition: { field: 'field_type', op: 'in', value: ['file'] } },
        { key: 'range_min', label: t('Valore minimo'), type: 'number',
          condition: { field: 'field_type', op: 'in', value: ['range'] } },
        { key: 'range_max', label: t('Valore massimo'), type: 'number',
          condition: { field: 'field_type', op: 'in', value: ['range'] } },
        { key: 'range_step', label: t('Step'), type: 'number',
          condition: { field: 'field_type', op: 'in', value: ['range'] } },
        { key: 'range_default', label: t('Valore default'), type: 'number',
          condition: { field: 'field_type', op: 'in', value: ['range'] } },
        { key: 'star_count', label: t('Numero stelle'), type: 'number',
          condition: { field: 'field_type', op: 'in', value: ['star_rating'] } },
        { key: 'default_value', label: t('Valore default'), type: 'text',
          condition: { field: 'field_type', op: 'in', value: ['hidden'] } },
        { key: 'calc_formula', label: t('Formula (es. {quantita} * {prezzo})'), type: 'text',
          condition: { field: 'field_type', op: 'in', value: ['calculation'] } },
        { key: 'calc_prefix', label: t('Prefisso (es. €)'), type: 'text',
          condition: { field: 'field_type', op: 'in', value: ['calculation'] } },
        { key: 'calc_suffix', label: t('Suffisso'), type: 'text',
          condition: { field: 'field_type', op: 'in', value: ['calculation'] } },
        { key: 'calc_decimals', label: t('Decimali'), type: 'number',
          condition: { field: 'field_type', op: 'in', value: ['calculation'] } },
        { type: 'separator', label: t('Visibilità condizionale') },
        // Il campo da guardare si sceglie fra gli altri del modulo (prima si scriveva a mano il suo nome tecnico).
        { key: 'condition_field', label: t('Mostra solo se il campo'), type: 'select', optionsSource: 'altreVoci',
          voci: { valore: 'name', etichetta: 'label' }, nessuna: t('— Sempre visibile —') },
        { key: 'condition_operator', label: t('Confronto'), type: 'select', options: [
          { value: 'equals', label: t('Uguale a') },
          { value: 'not_equals', label: t('Diverso da') },
          { value: 'contains', label: t('Contiene') },
          { value: 'not_empty', label: t('Non vuoto') },
          { value: 'empty', label: t('Vuoto') },
        ], condition: { field: 'condition_field', op: 'notEmpty' } },
        { key: 'condition_value', label: t('Valore'), type: 'text',
          condition: [ { field: 'condition_field', op: 'notEmpty' }, { field: 'condition_operator', op: 'in', value: ['equals', 'not_equals', 'contains'] } ] },
      ],
      newItemDefaults: { field_type: 'text', label: t('Nuovo campo'), placeholder: '', name: '', required: false, width: '1-1', options: '', icon: '', file_allowed_types: '.pdf,.doc,.docx,.jpg,.png', file_max_size: 5, file_max_files: 1, file_button_text: 'Scegli file', range_min: 0, range_max: 100, range_step: 1, range_default: 50, star_count: 5, default_value: '', calc_formula: '', calc_prefix: '', calc_suffix: '', calc_decimals: 2, param: '', condition_field: '', condition_operator: 'equals', condition_value: '' },
      itemLabel: 'Campo',
    },

    { type: 'separator', label: t('Impostazioni invio') },
    { key: 'email_to', label: t('Email destinatario'), type: 'text', placeholder: t('admin@tuosito.it (vuoto = admin)') },
    { key: 'email_cc', label: t('Email CC (copia)'), type: 'text', placeholder: t('copia@tuosito.it') },
    { key: 'email_from_name', label: t('Nome mittente'), type: 'text', placeholder: t('Nome Sito (vuoto = nome sito)') },
    { key: 'email_subject', label: t('Oggetto email'), type: 'text' },
    { key: 'success_message', label: t('Messaggio di successo'), type: 'text' },
    { key: 'error_message', label: t('Messaggio di errore'), type: 'text' },
    { key: 'redirect_url', label: t('Dopo l’invio vai a'), type: 'link', placeholder: t('Vuoto: resta e mostra il messaggio') },

    { type: 'separator', label: t('Risposta automatica') },
    { key: 'auto_reply', label: t('Invia conferma al compilatore'), type: 'toggle' },
    { key: 'auto_reply_subject', label: t('Oggetto risposta'), type: 'text',
      condition: { field: 'auto_reply', op: 'eq', value: true } },
    { key: 'auto_reply_message', label: t('Testo risposta'), type: 'text',
      condition: { field: 'auto_reply', op: 'eq', value: true } },
    { key: 'auto_reply_copia', label: t('Copia dei dati inviati'), type: 'toggle',
      description: t('Sotto il testo della risposta, quello che la persona ha scritto campo per campo (non i file né le password). Rispondendo, scrive all’email destinatario del modulo.'),
      condition: { field: 'auto_reply', op: 'eq', value: true } },
    { key: 'auto_reply_copia_titolo', label: t('Titolo della copia'), type: 'text',
      condition: [ { field: 'auto_reply', op: 'eq', value: true }, { field: 'auto_reply_copia', op: 'eq', value: true } ] },

    { type: 'separator', label: t('Pulsante invio') },
    { key: 'submit_text', label: t('Testo pulsante'), type: 'text' },
    { key: 'submit_icon', label: t('Icona pulsante'), type: 'icon' },
    { key: 'submit_icon_pos', label: t('Posizione icona'), type: 'select', options: [
      { value: 'left', label: t('Sinistra') },
      { value: 'right', label: t('Destra') },
    ], condition: { field: 'submit_icon', op: 'notEmpty' } },

    { type: 'separator', label: t('Modulo a passi') },
    { key: 'enable_multistep', label: t('Dividi in passi'), type: 'toggle' },
    { key: 'step_labels', label: t('Nomi dei passi (uno per riga)'), type: 'textarea',
      condition: { field: 'enable_multistep', operator: '==', value: true } },

    // «Logica condizionale» con l'interruttore generale: tolta. Le condizioni si scelgono in ogni campo («Visibilità
    // condizionale») e valgono da sole (class-form-tile.php).

    { type: 'separator', label: t('Caricamento file') },
    { key: 'file_max_size', label: t('Dimensione massima (MB)'), type: 'range', min: 1, max: 25, step: 1 },
    { key: 'file_types', label: t('Tipi file ammessi'), type: 'text' },

    { type: 'separator', label: t('Archiviazione') },
    { key: 'store_submissions', label: t('Salva invii nel database'), type: 'toggle' },
    { key: 'form_name', label: t('Nome del modulo'), type: 'text', placeholder: t('Es. Prenotazioni'),
      description: t('Raggruppa gli invii di questo modulo nella pagina Invii e permette di fissarne un numero massimo. Due moduli con lo stesso nome contano insieme.') },
    { key: 'submissions_limit', label: t('Numero massimo di invii'), type: 'number', min: 0, step: 1,
      description: t('Raggiunto questo numero, al posto del modulo compare il messaggio a modulo chiuso. 0 = nessun limite. Contano gli invii ricevuti con questo nome: eliminarne uno nella pagina Invii riapre un posto.'),
      condition: { field: 'form_name', op: 'notEmpty' } },
    { key: 'limit_message', label: t('Messaggio a modulo chiuso'), type: 'textarea',
      show: (s) => !!String(s.form_name || '').trim() && (Number(s.submissions_limit) > 0 || Number(s.seats_total) > 0) },

    // ── Posti a numero chiuso: gli ammessi si segnano nella pagina Invii ──
    { type: 'separator', label: t('Posti a numero chiuso'), condition: { field: 'form_name', op: 'notEmpty' } },
    { key: 'seats_total', label: t('Posti in tutto'), type: 'number', min: 0, step: 1,
      description: t('Per i programmi a numero chiuso: chi è ammesso si segna con «Ammetti» nella pagina Invii. Quando gli ammessi arrivano a questo numero, al posto del modulo compare il messaggio a modulo chiuso. 0 = spento.'),
      condition: { field: 'form_name', op: 'notEmpty' } },
    { key: 'seats_month', label: t('Posti al mese'), type: 'number', min: 0, step: 1,
      description: t('Quanti ammessi al massimo in un mese. Esauriti quelli del mese, il modulo resta aperto e avvisa che le richieste valgono per il mese dopo. 0 = nessun limite mensile.'),
      condition: [ { field: 'form_name', op: 'notEmpty' }, { field: 'seats_total', op: 'gt', value: 0 } ] },
    { key: 'seats_text', label: t('Testo dei posti'), type: 'text', placeholder: t('Posti liberi questo mese: {mese} su {al_mese} · in tutto: {restano} su {totale}'),
      description: t('Compare sopra il modulo. Vuoto = il testo automatico. Segnaposto: {mese} posti liberi questo mese, {al_mese} posti al mese, {restano} posti liberi in tutto, {totale} posti in tutto. Lo stesso testo si mostra altrove con lo shortcode [olo_posti modulo="nome del modulo"].'),
      condition: [ { field: 'form_name', op: 'notEmpty' }, { field: 'seats_total', op: 'gt', value: 0 } ] },
    { key: 'seats_month_full_text', label: t('Testo a mese esaurito'), type: 'text', placeholder: t('I posti di questo mese sono assegnati: le richieste che arrivano ora valgono per il mese prossimo.'),
      condition: [ { field: 'form_name', op: 'notEmpty' }, { field: 'seats_total', op: 'gt', value: 0 }, { field: 'seats_month', op: 'gt', value: 0 } ] },

    // ── Controllo della pagina allegata (prova d'ingresso con una pagina del builder) ──
    { type: 'separator', label: t('Pagina allegata') },
    { key: 'page_check', label: t('Controlla la pagina allegata'), type: 'toggle',
      description: t('Per le candidature con una pagina esportata dal builder (file .json, in un campo File upload). All’invio controlla che sia una pagina vera, fatta con le tile ammesse e scritta da chi la manda: se non lo è, la richiesta non parte e il messaggio dice che cosa cambiare. Se passa, chi valuta trova il riepilogo fra i campi dell’invio.') },
    { key: 'page_check_scope', label: t('Tile ammesse'), type: 'select', options: [
      { value: 'sandbox', label: t('Solo quelle della sandbox') },
      { value: 'all',     label: t('Tutte') },
    ], condition: { field: 'page_check', op: 'eq', value: true } },
    { key: 'page_min_tiles', label: t('Tile minime'), type: 'number', min: 1, step: 1,
      condition: { field: 'page_check', op: 'eq', value: true } },
    { key: 'page_min_sections', label: t('Sezioni minime'), type: 'number', min: 1, step: 1,
      condition: { field: 'page_check', op: 'eq', value: true } },
    { key: 'page_min_personal', label: t('Testi propri minimi'), type: 'range', min: 0, max: 100, step: 5, unit: '%',
      description: t('La parte dei testi della pagina che non è rimasta com’era all’inizio: tile appena trascinate, blocchi della libreria, temi, pagina iniziale della sandbox. Un testo con una parola cambiata conta ancora come di partenza.'),
      condition: { field: 'page_check', op: 'eq', value: true } },

    { type: 'separator', label: t('Anti-spam') },
    { key: 'honeypot', label: t('Trappola per i robot'), type: 'toggle',
      description: t('Un campo invisibile che le persone non compilano e i robot sì: gli invii che lo riempiono si scartano. Consigliata.') },
    { key: 'rate_limit', label: t('Limite di invii'), type: 'toggle' },
    { key: 'rate_limit_max', label: t('Invii massimi'), type: 'range', min: 1, max: 20,
      condition: { field: 'rate_limit', op: 'eq', value: true } },
    { key: 'rate_limit_window', label: t('Nell’arco di (minuti)'), type: 'range', min: 5, max: 120, step: 5,
      condition: { field: 'rate_limit', op: 'eq', value: true } },
    { key: 'recaptcha_enabled', label: etichettaServizio(t('reCAPTCHA v3'), 'recaptcha'), type: 'toggle', description: avvisoServizio('recaptcha') },

    // Una sola sezione per tutti i servizi (prima erano sei), chiusa di default. L'interruttore
    // di ogni servizio fa da titolo: i suoi campi compaiono sotto solo quando è acceso.
    { type: 'separator', label: t('Integrazioni') },
    { key: 'mailchimp_enabled', label: etichettaServizio(t('Mailchimp'), 'mailchimp'), type: 'toggle', description: avvisoServizio('mailchimp') },
    { key: 'mailchimp_list_id', label: t('List/Audience ID'), type: 'text', placeholder: t('abc1234def'),
      condition: { field: 'mailchimp_enabled', op: 'eq', value: true } },
    { key: 'mailchimp_email_field', label: t('Campo email'), type: 'select', optionsSource: 'vociDi', voci: { lista: 'fields', valore: 'name', etichetta: 'label', filtro: { chiave: 'field_type', valori: ['email', 'text'] } },
      condition: { field: 'mailchimp_enabled', op: 'eq', value: true } },
    { key: 'mailchimp_merge_fields', label: t('Merge fields (campo=MERGE)'), type: 'textarea', placeholder: t('nome=FNAME\ncognome=LNAME'),
      condition: { field: 'mailchimp_enabled', op: 'eq', value: true } },

    { key: 'webhook_enabled', label: t('Webhook'), type: 'toggle' },
    { key: 'webhook_url', label: t('Webhook URL'), type: 'text', placeholder: t('https://...'),
      condition: { field: 'webhook_enabled', op: 'eq', value: true } },
    { key: 'webhook_method', label: t('Metodo HTTP'), type: 'select', options: [
      { value: 'POST', label: t('POST') },
      { value: 'PUT', label: t('PUT') },
    ], condition: { field: 'webhook_enabled', op: 'eq', value: true } },

    { key: 'hubspot_enabled', label: t('HubSpot'), type: 'toggle' },
    { key: 'hubspot_portal_id', label: t('HubSpot Portal ID'), type: 'text', placeholder: '12345678',
      condition: { field: 'hubspot_enabled', op: 'eq', value: true } },
    { key: 'hubspot_form_guid', label: t('HubSpot Form GUID'), type: 'text', placeholder: t('xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx'),
      condition: { field: 'hubspot_enabled', op: 'eq', value: true } },
    { key: 'hubspot_email_field', label: t('Campo email'), type: 'select', optionsSource: 'vociDi', voci: { lista: 'fields', valore: 'name', etichetta: 'label', filtro: { chiave: 'field_type', valori: ['email', 'text'] } },
      condition: { field: 'hubspot_enabled', op: 'eq', value: true } },
    // HubSpot scarta l'INTERO invio se riceve un campo che il suo modulo non ha: si mandano solo
    // l'email e i campi mappati qui, col nome interno della proprietà HubSpot.
    { key: 'hubspot_field_map', label: t('Altri campi (campo=proprietà HubSpot)'), type: 'textarea', placeholder: t('nome=firstname\nmessaggio=message'),
      condition: { field: 'hubspot_enabled', op: 'eq', value: true } },
    { type: 'description', description: t('A HubSpot arrivano solo l\'email e i campi elencati qui sopra. Usa il nome interno delle proprietà e metti solo quelle che il modulo HubSpot ha, comprese tutte quelle obbligatorie: altrimenti HubSpot scarta l\'intero invio.'),
      condition: { field: 'hubspot_enabled', op: 'eq', value: true } },

    { key: 'activecampaign_enabled', label: etichettaServizio(t('ActiveCampaign'), 'activecampaign'), type: 'toggle', description: avvisoServizio('activecampaign') },
    { key: 'activecampaign_list_id', label: t('List ID'), type: 'text', placeholder: '1',
      condition: { field: 'activecampaign_enabled', op: 'eq', value: true } },
    { key: 'activecampaign_email_field', label: t('Campo email'), type: 'select', optionsSource: 'vociDi', voci: { lista: 'fields', valore: 'name', etichetta: 'label', filtro: { chiave: 'field_type', valori: ['email', 'text'] } },
      condition: { field: 'activecampaign_enabled', op: 'eq', value: true } },

    { key: 'convertkit_enabled', label: etichettaServizio(t('ConvertKit'), 'convertkit'), type: 'toggle', description: avvisoServizio('convertkit') },
    { key: 'convertkit_form_id', label: t('Form ID'), type: 'text', placeholder: '1234567',
      condition: { field: 'convertkit_enabled', op: 'eq', value: true } },
    { key: 'convertkit_email_field', label: t('Campo email'), type: 'select', optionsSource: 'vociDi', voci: { lista: 'fields', valore: 'name', etichetta: 'label', filtro: { chiave: 'field_type', valori: ['email', 'text'] } },
      condition: { field: 'convertkit_enabled', op: 'eq', value: true } },

    { key: 'brevo_enabled', label: etichettaServizio(t('Brevo (Sendinblue)'), 'brevo'), type: 'toggle', description: avvisoServizio('brevo') },
    { key: 'brevo_list_id', label: t('List ID'), type: 'text', placeholder: '3',
      condition: { field: 'brevo_enabled', op: 'eq', value: true } },
    { key: 'brevo_email_field', label: t('Campo email'), type: 'select', optionsSource: 'vociDi', voci: { lista: 'fields', valore: 'name', etichetta: 'label', filtro: { chiave: 'field_type', valori: ['email', 'text'] } },
      condition: { field: 'brevo_enabled', op: 'eq', value: true } },

    { type: 'separator', label: t('Privacy') },
    { key: 'privacy_checkbox', label: t('Casella del consenso'), type: 'toggle' },
    { key: 'privacy_text', label: t('Testo consenso'), type: 'text',
      condition: { field: 'privacy_checkbox', op: 'eq', value: true } },

    // 1.4.1509: iscrivere a OLOnews dal modulo. La sezione c'è solo se OLOnews è attivo: senza, non farebbe niente.
    { type: 'separator', label: t('Newsletter (OLOnews)'), show: () => !!(window.oloData && window.oloData.olonews) },
    { key: 'newsletter_olonews', label: t('Casella della newsletter'), type: 'toggle',
      description: t('Sotto il modulo, una casella facoltativa e mai già spuntata. Chi la spunta riceve da OLOnews l’email per confermare l’iscrizione (doppio consenso), e la prova del consenso registra il testo della casella e la pagina. Serve accendere in OLOnews › Impostazioni › Collegamenti «Moduli degli altri plugin»; lì scegli anche la lista.') },
    { key: 'newsletter_testo', label: t('Testo della casella'), type: 'text',
      condition: { field: 'newsletter_olonews', op: 'eq', value: true } },
  ],

  // Stile nelle zone standard (16 nov 2026, prima di «Una tile in un minuto»): Aspetto · Testo · Campi · Pulsante ·
  // Caselle · Passi · Forma · Disposizione. Prima: «Preset stilistico», «Contenitore» (che si confondeva col blocco
  // comune), «Stile campi» con le larghezze dei campi in mezzo, allineamenti sparsi fra pulsante e modulo.
  styleFields: [
    { type: 'separator', label: t('Aspetto') },
    { key: 'preset', label: t('Stile'), type: 'select', options: [
      { value: 'modern-clean',    label: t('Pulito') },
      { value: 'minimal-line',    label: t('Linea sottile') },
      { value: 'magazine-bold',   label: t('Rivista') },
      { value: 'card-floating',   label: t('Scheda sollevata') },
      { value: 'compact-inline',  label: t('Compatto') },
      { value: 'glass-form',      label: t('Vetro') },
      { value: 'neon-cyber',      label: t('Neon su scuro') },
      { value: 'brutalist-stamp', label: t('Timbro netto') },
      { value: 'gradient-aurora', label: t('Aurora') },
      { value: 'sticker-fun',     label: t('Adesivo') },
      { value: 'retro-terminal',  label: t('Terminale') },
      { value: 'tilt-3d',         label: t('Inclinato in 3D') },
      { value: 'underline-dark',  label: t('Linea su scuro') },
      { value: 'custom',          label: t('Personalizzato') },
    ]},
    { key: 'success_animation', label: t('Conferma'), type: 'select', description: t('Come compare il messaggio dopo un invio riuscito.'), options: [
      { value: 'fade', label: t('Dissolvenza') },
      { value: 'slide-top-small', label: t('Scorrimento dall\'alto') },
      { value: 'slide-bottom-small', label: t('Scorrimento dal basso') },
      { value: 'scale-up', label: t('Scala') },
    ]},
    { key: 'error_animation', label: t('Errore'), type: 'select', description: t('Come compare il messaggio quando l’invio non riesce.'), options: [
      { value: 'shake', label: t('Vibrazione') },
      { value: 'fade', label: t('Dissolvenza') },
      { value: 'slide-top-small', label: t('Scorrimento dall\'alto') },
    ]},

    { type: 'separator', label: t('Testo') },
    { key: 'typography_preset', label: t('Stile tipografico'), type: 'select', optionsSource: 'globalTypography' },
    { type: 'typography', label: t('Etichette'),
      responsiveKeys: [],
      keys: {
        family:        'label_font_family',
        size:          'label_size',
        weight:        'label_weight',
        color:         'label_color',
        transform:     'label_transform',
        letterSpacing: 'label_letter_spacing',
      },
      sizeMin: 11, sizeMax: 18, sizeStep: 1,
    },
    { type: 'typography', label: t('Testo dei campi'),
      keys: { family: 'input_font_family' },
    },

    ...textEffectsFields([
      { value: 'label', label: t('Solo le etichette') },
      { value: 'name', label: t('Solo i nomi') },
      { value: 'all', label: t('Tutto il testo') },
    ]),

    { type: 'separator', label: t('Campi') },
    // La variante dei campi (riquadro, sola linea sotto, senza bordo) torna un menu suo: dal
    // 1.4.436 il Bordo completo ne aveva preso il posto e la «linea sotto», che i preset usano,
    // non si poteva più scegliere, e il tratto scelto nel Bordo finiva in questa chiave («dashed»
    // valeva «riquadro»). Ora il Bordo tiene tratto e lati per sé, e il PHP li legge.
    // Bordo campi e Raggio input restano visibili in ogni variante: oltre ai campi disegnano il
    // pulsante file, il selettore colore e il riquadro del calcolo, il colore del bordo fa il
    // binario e i pallini del multi-step, il raggio i messaggi d'esito.
    { key: 'input_border_style', label: t('Variante'), type: 'select', options: [
      { value: 'box', label: t('Riquadro') },
      { value: 'underline', label: t('Solo linea sotto') },
      { value: 'none', label: t('Senza bordo') },
    ], valoriStorici: { solid: 'box', dashed: 'box', dotted: 'box', double: 'box', groove: 'box', ridge: 'box' },
      description: t('Solo linea sotto: i campi perdono riquadro e raggio, il testo si allinea all\'etichetta e lo sfondo è trasparente se non ne scegli uno; spessore, tratto e colore della linea vengono dal Bordo campi. In ogni variante Bordo campi e Raggio input disegnano anche pulsante file, selettore colore e riquadro del calcolo; il colore del bordo fa i passi del modulo a più pagine, il raggio i messaggi di invio.') },
    { key: 'input_size', label: t('Dimensione'), type: 'select', options: [
      { value: 'small', label: t('Piccola') },
      { value: 'default', label: t('Normale') },
      { value: 'large', label: t('Grande') },
    ]},
    { key: 'input_bg', label: t('Sfondo'), type: 'color' },
    { key: 'input_color', label: t('Colore testo'), type: 'color' },
    { key: 'input_placeholder_opacity', label: t('Opacità del suggerimento'), type: 'range', min: 0.2, max: 0.8, step: 0.05,
      description: t('Il testo d’esempio dentro i campi vuoti («Mario Rossi»).') },
    { key: 'input_border', label: t('Bordo campi'), type: 'border',
      legacyKeys: { width: 'input_border_width', color: 'input_border_color' } },
    withHover({ key: 'input_radius', label: t('Raggio input'), type: 'border-radius' }),
    { key: 'input_focus_border', label: t('Colore bordo al focus'), type: 'color' },
    { key: 'input_focus_shadow', label: t('Alone al focus'), type: 'toggle' },

    { type: 'separator', label: t('Pulsante') },
    withHover({ key: 'submit_bg', label: t('Sfondo pulsante'), type: 'color' }, { hoverKey: 'submit_hover_bg', defaultDuration: 200 }),
    { key: 'submit_color', label: t('Colore testo pulsante'), type: 'color' },
    { type: 'typography', label: t('Pulsante'),
      responsiveKeys: [],
      keys: {
        family:        'submit_font_family',
        size:          'submit_font_size',
        weight:        'submit_font_weight',
        letterSpacing: 'submit_letter_spacing',
        transform:     'submit_text_transform',
      },
      sizeMin: 12, sizeMax: 22, sizeStep: 1,
    },
    withHover({ key: 'submit_radius', label: t('Raggio pulsante'), type: 'border-radius' }),
    { key: 'submit_padding', label: t('Padding pulsante'), type: 'spacing', max: 48,
      legacyKeys: { y: 'submit_padding_y', x: 'submit_padding_x' } },
    // Lo stato Hover del bordo salva un bordo intero nella chiave storica, che nei
    // template esistenti è la sola stringa colore: il PHP accetta entrambi.
    withHover(
      { key: 'submit_border', label: t('Bordo pulsante'), type: 'border',
        legacyKeys: { width: 'submit_border_width', color: 'submit_border_color' } },
      { hoverKey: 'submit_hover_border_color', defaultDuration: 200 }
    ),

    { type: 'separator', label: t('Caselle') },
    { key: 'check_accent_color', label: t('Colore spunta'), type: 'color' },
    { key: 'check_bg', label: t('Sfondo'), type: 'color' },
    { key: 'check_border_color', label: t('Colore bordo'), type: 'color' },
    { key: 'check_size', label: t('Dimensione'), type: 'range', unit: 'px', min: 14, max: 24 },
    { key: 'check_label_gap', label: t('Gap etichetta'), type: 'range', unit: 'px', min: 4, max: 16 },

    { type: 'separator', label: t('Passi'), condition: { field: 'enable_multistep', operator: '==', value: true } },
    { key: 'step_style', label: t('Indicatore dei passi'), type: 'select', options: [
      { value: 'progress', label: t('Barra') },
      { value: 'numbers', label: t('Numeri') },
      { value: 'dots', label: t('Pallini') },
    ], condition: { field: 'enable_multistep', operator: '==', value: true } },

    { type: 'separator', label: t('Forma') },
    { key: 'form_max_width', label: t('Larghezza massima'), type: 'range', unit: 'px', min: 0, max: 900, step: 10,
      description: t('0 = tutta la colonna.') },
    // Imbottisce tutto il modulo: stava sotto «Stile pulsante» e sembrava il padding del pulsante.
    { key: 'tile_padding', label: t('Padding modulo'), type: 'spacing', max: 48 },
    { key: 'gap', label: t('Gap campi'), type: 'range', unit: 'px', min: 8, max: 32, step: 4 },
    ...borderFields(),

    { type: 'separator', label: t('Disposizione') },
    { key: 'form_layout', label: t('Etichette'), type: 'select', options: [
      { value: 'stacked', label: t('Sopra il campo') },
      { value: 'floating', label: t('Dentro il campo, poi sopra') },
    ]},
    { key: 'form_align', label: t('Allineamento modulo'), type: 'select', options: [
      { value: 'left', label: t('Sinistra') },
      { value: 'center', label: t('Centro') },
      { value: 'right', label: t('Destra') },
    ], condition: { field: 'form_max_width', operator: '>', value: 0 } },
    { key: 'submit_alignment', label: t('Allineamento pulsante'), type: 'select', options: [
      { value: 'left', label: t('Sinistra') },
      { value: 'center', label: t('Centro') },
      { value: 'right', label: t('Destra') },
    ], show: (s) => !aPassi(s) && !s.submit_full_width },
    { key: 'submit_full_width', label: t('Pulsante largo quanto il modulo'), type: 'toggle', show: (s) => !aPassi(s) },
    { key: 'fields', type: 'content-items', label: t('Larghezza dei campi'), itemLabel: 'Campo', etichettaDa: 'label', itemFields: [
        { key: 'width', label: t('Larghezza'), type: 'select', options: [
          { value: '1-1', label: t('Intera (100%)') },
          { value: '1-2', label: t('Metà (50%)') },
          { value: '1-3', label: t('Un terzo (33%)') },
          { value: '2-3', label: t('Due terzi (66%)') },
          { value: '1-4', label: t('Un quarto (25%)') },
          { value: '3-4', label: t('Tre quarti (75%)') },
        ]},
    ] },
  ],
};
