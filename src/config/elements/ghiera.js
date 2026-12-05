import { t } from '@/i18n';

/**
 * Ghiera — la ghiera dei modi di una fotocamera, da girare per scegliere fra molte voci (i servizi di uno studio, i
 * menù, le collezioni): le sigle attorno al disco zigrinato, l'indice fisso in alto, il numero al centro; accanto il
 * pannello della voce scelta (foto o video, titolo, testo, prezzo, pulsante). Si gira trascinando, con la rotellina,
 * con le frecce della tastiera o toccando una sigla, e si ferma sempre su una tacca. Nata per il tema di uno studio
 * fotografico con molti servizi (27 ott 2026). Renderer: includes/tiles/class-ghiera-tile.php.
 *   fields[]      → voci · ghiera (partenza, centro, nome per i lettori di schermo)
 *   styleFields[] → Aspetto (stile, colori, ombra) · Testo · Forma (misura, raggi, proporzione) · Disposizione
 */
const OMBRE = [
  { value: 'none', label: t('Nessuna') },
  { value: 'sm', label: t('Leggera') },
  { value: 'md', label: t('Media') },
  { value: 'lg', label: t('Forte') },
  { value: 'xl', label: t('Molto forte') },
  { value: 'custom', label: t('Personalizzata') },
];

const def = {
  type: 'ghiera',
  name: t('Ghiera'),
  icon: 'dashicons-marker',
  category: 'interactive',

  defaults: {
    voci: [
      { sigla: 'M', titolo: t('Matrimoni'), testo: t('Tutta la giornata, dai preparativi all’ultimo ballo: racconto, non pose.'), prezzo: t('da 1.900 €'), immagine: '', video: '', link: '', testo_link: t('Prenota') },
      { sigla: 'R', titolo: t('Ritratti'), testo: t('In studio o all’aperto, un’ora e venti foto scelte insieme.'), prezzo: t('da 180 €'), immagine: '', video: '', link: '', testo_link: t('Prenota') },
      { sigla: 'B', titolo: t('Brand'), testo: t('Le foto della tua attività per il sito e i social, in una mattina.'), prezzo: t('da 450 €'), immagine: '', video: '', link: '', testo_link: t('Prenota') },
      { sigla: 'E', titolo: t('Eventi'), testo: t('Feste, inaugurazioni, concerti: arrivo presto e me ne vado per ultimo.'), prezzo: t('da 90 € l’ora'), immagine: '', video: '', link: '', testo_link: t('Prenota') },
    ],
    partenza: 1,
    titolo_centro: t('Servizi'),
    mostra_numero: true,
    etichetta: t('Scegli il servizio'),

    stile: 'metallo',
    colore_ghiera: '',
    colore_sigle: '',
    colore_indice: '',
    sfondo_pannello: '',
    colore_pulsante: '',
    colore_testo_pulsante: '',
    ombra: 'none',
    ombra_h: '0',
    ombra_v: '14',
    ombra_blur: '40',
    ombra_spread: '0',
    ombra_color: 'rgba(0,0,0,0.22)',
    ombra_inset: false,
    sigla_font_family: '',
    sigla_font_size: 18,
    sigla_font_weight: '600',
    titolo_font_family: '',
    titolo_font_size: 40,
    titolo_font_size_tablet: '',
    titolo_font_size_mobile: 30,
    titolo_font_weight: '',
    titolo_line_height: 1.1,
    titolo_color: '',
    testo_font_family: '',
    testo_font_size: 16,
    testo_font_weight: '',
    testo_line_height: 1.65,
    testo_color: '',
    prezzo_font_family: '',
    prezzo_font_size: 15,
    prezzo_font_weight: '600',
    prezzo_color: '',
    misura: 400,
    raggio_media: { tl: 12, tr: 12, br: 12, bl: 12 },
    raggio_pulsante: { tl: 999, tr: 999, br: 999, bl: 999 },
    proporzione: '4/5',
    disposizione: 'lato',
    gap: 56,
  },

  fields: [
    { type: 'separator', label: t('Voci') },
    { key: 'voci', label: t('Voci'), type: 'content-items', itemLabel: t('Voce'), etichettaDa: 'titolo', miniaturaDa: 'immagine',
      description: t('Una per tacca della ghiera, da 2 a 12. La sigla (una o due lettere) sta sul disco; titolo, testo, prezzo e pulsante nel pannello accanto.'),
      newItemDefaults: { sigla: '', titolo: '', testo: '', prezzo: '', immagine: '', video: '', link: '', testo_link: t('Prenota') },
      itemFields: [
        { key: 'sigla', label: t('Sigla sul disco'), type: 'text', placeholder: 'M',
          description: t('Una o due lettere, come i modi di una fotocamera. Vuota: l\'iniziale del titolo.') },
        { key: 'titolo', label: t('Titolo'), type: 'text' },
        { key: 'testo', label: t('Testo'), type: 'textarea' },
        { key: 'prezzo', label: t('Prezzo'), type: 'text', placeholder: t('da 180 €') },
        { key: 'immagine', label: t('Foto'), type: 'image' },
        { key: 'video', label: t('Video al posto della foto'), type: 'media', accept: 'video',
          description: t('Parte solo quando la voce è scelta, senza audio e in loop; la foto fa da copertina.') },
        { key: 'link', label: t('Collegamento del pulsante'), type: 'link' },
        { key: 'testo_link', label: t('Testo del pulsante'), type: 'text' },
      ] },

    { type: 'separator', label: t('Ghiera') },
    { key: 'partenza', label: t('Voce di partenza'), type: 'number', min: 1, max: 12,
      description: t('La voce sotto l\'indice quando la pagina si apre: 1 è la prima.') },
    { key: 'titolo_centro', label: t('Scritta al centro'), type: 'text',
      description: t('Una parola piccola sotto il numero, nel cappello al centro. Vuota: solo il numero.') },
    { key: 'mostra_numero', label: t('Mostra il numero della voce'), type: 'toggle' },
    { key: 'etichetta', label: t('Nome per i lettori di schermo'), type: 'text',
      description: t('Lo leggono i lettori di schermo quando la ghiera prende il fuoco: dice a cosa serve.') },
  ],

  styleFields: [
    { type: 'separator', label: t('Aspetto') },
    { key: 'stile', label: t('Stile'), type: 'select', options: [
      { value: 'metallo', label: t('Metallo') },
      { value: 'piatto', label: t('Piatto') },
    ], description: t('Metallo ha i riflessi e l\'ombra sotto il disco; Piatto è a tinta unita, coi colori del tema.') },
    { key: 'colore_ghiera', label: t('Colore della ghiera'), type: 'color',
      description: t('Il disco, la zigrinatura e il cappello al centro. Vuoto: lo scuro del tema.') },
    { key: 'colore_sigle', label: t('Colore delle sigle'), type: 'color',
      description: t('Sigle, tacche e numero al centro. Vuoto: quello che si legge sulla ghiera.') },
    { key: 'colore_indice', label: t('Colore accento'), type: 'color',
      description: t('L\'indice in alto, la sigla scelta e il suo riquadro nel pannello. Vuoto: il primario del tema.') },
    { key: 'sfondo_pannello', label: t('Sfondo pannello'), type: 'color',
      description: t('Un riquadro dietro foto e testo. Vuoto: trasparente.') },
    { key: 'colore_pulsante', label: t('Colore del pulsante'), type: 'color' },
    { key: 'colore_testo_pulsante', label: t('Colore del testo del pulsante'), type: 'color' },
    { key: 'ombra', label: t('Ombra'), type: 'select', options: OMBRE,
      description: t('Sotto il disco. Con «Nessuna» lo stile Metallo tiene la sua ombra morbida.') },
    { key: 'ombra_custom', label: t('Ombra personalizzata'), type: 'box-shadow',
      legacyKeys: { h: 'ombra_h', v: 'ombra_v', blur: 'ombra_blur', spread: 'ombra_spread', color: 'ombra_color', inset: 'ombra_inset' },
      condition: { field: 'ombra', op: 'eq', value: 'custom' } },

    { type: 'separator', label: t('Testo') },
    { type: 'typography', label: t('Sigle e numero'),
      keys: { family: 'sigla_font_family', size: 'sigla_font_size', weight: 'sigla_font_weight' },
      sizeMin: 12, sizeMax: 36 },
    { type: 'typography', label: t('Titolo'), responsiveKeys: ['size'],
      keys: { family: 'titolo_font_family', size: 'titolo_font_size', weight: 'titolo_font_weight', lineHeight: 'titolo_line_height', color: 'titolo_color' },
      sizeMin: 18, sizeMax: 80 },
    { type: 'typography', label: t('Testo'),
      keys: { family: 'testo_font_family', size: 'testo_font_size', weight: 'testo_font_weight', lineHeight: 'testo_line_height', color: 'testo_color' },
      sizeMin: 12, sizeMax: 24 },
    { type: 'typography', label: t('Prezzo'),
      keys: { family: 'prezzo_font_family', size: 'prezzo_font_size', weight: 'prezzo_font_weight', color: 'prezzo_color' },
      sizeMin: 12, sizeMax: 32 },

    { type: 'separator', label: t('Forma') },
    { key: 'misura', label: t('Misura della ghiera'), type: 'range', min: 240, max: 640, step: 10, unit: 'px',
      description: t('Il diametro del disco. Dove lo spazio non basta si stringe da sola.') },
    { key: 'raggio_media', label: t('Raggio foto'), type: 'border-radius' },
    { key: 'raggio_pulsante', label: t('Raggio pulsante'), type: 'border-radius' },
    { key: 'proporzione', label: t('Proporzione foto'), type: 'select', options: [
      { value: '4/5', label: '4:5' },
      { value: '3/4', label: '3:4' },
      { value: '1/1', label: '1:1' },
      { value: '4/3', label: '4:3' },
      { value: '3/2', label: '3:2' },
      { value: '16/9', label: '16:9' },
    ] },

    { type: 'separator', label: t('Disposizione') },
    { key: 'disposizione', label: t('Disposizione'), type: 'select', options: [
      { value: 'lato', label: t('Ghiera accanto al pannello') },
      { value: 'sopra', label: t('Ghiera sopra il pannello') },
    ], description: t('Sul telefono la ghiera va sempre sopra; quando la colonna è stretta foto e testo si mettono uno sotto l\'altro.') },
    { key: 'gap', label: t('Gap'), type: 'range', min: 0, max: 140, step: 4, unit: 'px' },
  ],
};

// Le foto d'esempio del plugin, dall'indirizzo vero del plugin (giusto anche su un sito in una sottocartella).
const DEMO = ((typeof window !== 'undefined' && window.oloData && window.oloData.pluginUrl) ? String(window.oloData.pluginUrl).replace(/\/$/, '') : '/wp-content/plugins/olobuild') + '/assets/img/demo/';
// Appena trascinata (5/12/2026): ogni voce con una foto d'esempio del plugin, invece del riquadro grigio vuoto.
// Solo la partenza: i default, che le tile salvate usano come riserva, restano senza foto.
const FOTO_VOCI = [DEMO + 'tavola.webp', DEMO + 'bosco-luce.webp', DEMO + 'scrivania.webp', DEMO + 'piatti-alto.webp'];
def.partenza = { ...(def.partenza || {}), voci: (def.defaults.voci || []).map((v, i) => ({ ...v, immagine: v.immagine || FOTO_VOCI[i % FOTO_VOCI.length] })) };

export default def;
