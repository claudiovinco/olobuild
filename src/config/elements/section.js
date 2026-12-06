import { flexContainerFields, flexContainerDefaults, cssGridFields, cssGridDefaults } from './_shared.js';
import { t } from '@/i18n';

/**
 * Tile Section — container puro: nessun contenuto editabile.
 *   fields[]      → placeholder informativo (la section è solo un wrapper di struttura)
 *   styleFields[] → sfondo, larghezza, padding, sticky, scroll-snap, flex/grid
 *   AVANZATE      → meta tecnico
 */
export default {
  type: 'section',
  name: t('Sezione'),
  icon: 'dashicons-align-center',
  category: 'structure',
  defaults: {
    sfondo_scorrendo: '',
    sfondo_scorrendo_tratto: 'entra',
    bg: { type: 'none' },
    style: 'default',
    width: 'default',
    padding: 'default',
    padding_top_custom: 70,
    padding_bottom_custom: 70,
    bg_scope: 'container',
    sticky_effect: 'none',
    scroll_entrance: '',
    sticky_top: '',
    sticky_h_align: 'top',
    sticky_h_dir: 'destra',
    sticky_ruota_gradi: 24,
    sticky_etichetta: '',
    sticky_colore: '',
    sticky_ante: '',
    sticky_ante_foto: '',
    sticky_ante_video: '',
    scroll_snap: false,
    snap_dots: false,
    snap_dot_color: '',
    snap_dot_active_color: '',
    snap_dot_position: 'right',
    ...flexContainerDefaults,
    ...cssGridDefaults,
  },

  // ─── CONTENUTO ─────────────────────────────────────────────
  fields: [
    { type: 'description', description: t('La Sezione è un contenitore strutturale. Trascina al suo interno righe e tile per popolarla, oppure passa al tab Stile per configurare sfondo, larghezza, padding e layout.') },
  ],

  // ─── STILE ─────────────────────────────────────────────────
  styleFields: [
    { type: 'separator', label: t('Dimensioni') },
    { key: 'width', label: t('Larghezza contenuto'), type: 'select', options: [
      { value: 'small',     label: t('Piccola — max 900px') },
      { value: 'default',   label: t('Standard — max 1200px') },
      { value: 'large',     label: t('Grande — max 1400px') },
      { value: 'xlarge',    label: t('Extra grande — max 1600px') },
      { value: 'expand',    label: t('Tutta la larghezza (con padding laterale)') },
      { value: 'fullbleed', label: t('Bordo a bordo (senza padding)') },
    ], description: t('La larghezza massima del contenuto interno alla sezione. Lo sfondo si estende sempre a tutta la sezione, a meno che tu non cambi "Estensione sfondo".') },
    { key: 'bg_scope', label: t('Larghezza sezione'), type: 'select', options: [
      { value: 'container', label: t('Centrata (segue la larghezza scelta sopra)') },
      { value: 'section',   label: t('Edge-to-edge (sfondo a tutto il viewport)') },
    ], description: t('Scegli se la sezione (incluso lo sfondo colore/immagine/video) rimane centrata entro la larghezza impostata o si estende fino ai bordi del viewport. La modalità edge-to-edge è utile per band visive con sfondi a tutta pagina ma contenuto centrato.') },
    { key: 'padding', label: t('Padding verticale'), type: 'select', options: [
      { value: 'remove-vertical', label: t('Nessuno (azzerato)') },
      { value: 'small',           label: t('Piccolo') },
      { value: 'default',         label: t('Predefinito') },
      { value: 'large',           label: t('Grande') },
      { value: 'xlarge',          label: t('Extra grande') },
      { value: 'custom',          label: t('Personalizzato (px)') },
    ], description: t('Spazio sopra e sotto il contenuto della sezione. Imposta "Nessuno" per eliminare lo spazio verticale (es. band a contatto), "Personalizzato" per valori px precisi.') },
    { key: 'padding_custom', label: t('Padding personalizzato'), type: 'spacing', min: 0, max: 600,
      legacyKeys: { top: 'padding_top_custom', bottom: 'padding_bottom_custom' },
      description: t('Ora anche i lati sinistro e destro, non solo sopra/sotto.'),
      condition: { field: 'padding', op: 'eq', value: 'custom' } },

    { type: 'separator', label: t('Aspetto preset') },
    // Ogni voce porta lo sfondo e il testo che la variante dà (le regole uk-section-* di Olobuild_Style_System):
    // l'inspector la mostra come un tondo di quel colore, col nome in sovraimpressione.
    { key: 'style', label: t('Variante colore'), type: 'select', options: [
      { value: 'default',   label: t('Predefinito'), colore: 'var(--olo-color-background)', testo: 'var(--olo-color-text)' },
      { value: 'muted',     label: t('Attenuato'),   colore: 'var(--olo-color-muted)',      testo: 'var(--olo-color-muted-contrast)' },
      { value: 'primary',   label: t('Primario'),    colore: 'var(--olo-color-primary)',    testo: 'var(--olo-color-primary-contrast)' },
      { value: 'secondary', label: t('Secondario'),  colore: 'var(--olo-color-secondary)',  testo: 'var(--olo-color-secondary-contrast)' },
    ], description: t('Variante rapida basata sui colori globali del tema. Per uno sfondo personalizzato usa "Sfondo" nelle sezioni sotto.') },

    // (19 nov 2026, utente) Il gruppo si chiamava «Sticky» e il campo «Effetto sticky»: nessuno ci cercava la Ruota, la
    // Pagina, i Canali o l'Ascensore. Cambiano solo le etichette (il campo «Movimento»: «Come passa alla sezione dopo» si
    // tagliava nell'inspector): la chiave salvata resta sticky_effect.
    { type: 'separator', label: t('Passaggio fra le sezioni') },
    { key: 'sticky_effect', label: t('Movimento'), type: 'select', options: [
      { value: 'none', label: t('Nessuno') },
      { value: 'cover', label: t('Cover') },
      { value: 'reveal', label: t('Reveal') },
      { value: 'cover-h', label: t('Cover orizzontale') },
      { value: 'reveal-h', label: t('Reveal orizzontale') },
      { value: 'ruota', label: t('Ruota') },
      { value: 'pagina', label: t('Pagina') },
      { value: 'canali', label: t('Canali') },
      { value: 'ascensore', label: t('Ascensore') },
      { value: 'prismi', label: t('Prismi') },
      { value: 'diaframma', label: t('Diaframma') },
      { value: 'mazzo', label: t('Mazzo di carte') },
      { value: 'strappo', label: t('Strappo') },
      { value: 'rullo', label: t('Rullo') },
    ], description: t('Cover e Reveal tengono ferma la sezione mentre passa la successiva. Cover orizzontale, Reveal orizzontale, Ruota, Pagina, Canali e Ascensore uniscono le sezioni di seguito con lo stesso effetto in un gruppo alto una schermata: scorrendo, la vista passa dall’una all’altra. Nella Ruota le sezioni stanno sul bordo di una ruota enorme col perno sotto lo schermo, e la ruota gira. Pagina: ogni sezione gira come la pagina di un libro e scopre la successiva. Canali: si cambia canale, con la neve del televisore fra una sezione e l’altra e il numero del canale in alto a destra. Ascensore: le porte si chiudono, la fila dei piani in basso cambia piano e le porte si riaprono sulla sezione dopo. Prismi: la sezione si divide in strisce che girano una dopo l’altra, come i prismi di un cartellone pubblicitario. Diaframma: le lamelle di un obiettivo si chiudono sulla sezione e si riaprono sulla successiva. Mazzo di carte: la sezione vola via come una carta scartata col pollice e scopre quella sotto. Strappo: la sezione si strappa come un manifesto e il lembo si ripiega. Rullo: un rullo inchiostrato passa sulla pagina e la sezione dopo compare dove è passato.') },
    { key: 'sticky_top', label: t('Offset dall\'alto'), type: 'number', min: 0, placeholder: '0', condition: { field: 'sticky_effect', operator: '!=', value: 'none' } },
    { key: 'sticky_h_align', label: t('Contenuto nel pannello'), type: 'select', options: [
      { value: 'top', label: t('In alto') },
      { value: 'center', label: t('Al centro') },
      { value: 'bottom', label: t('In basso') },
    ], condition: { field: 'sticky_effect', op: 'in', value: ['cover-h', 'reveal-h', 'ruota', 'pagina', 'canali', 'ascensore', 'prismi', 'diaframma', 'mazzo', 'strappo', 'rullo'] },
      description: t('Le sezioni orizzontali sono alte una schermata: qui scegli dove sta il loro contenuto. «Reveal orizzontale» scopre la sezione sopra la precedente, da destra; «Cover orizzontale» la fa arrivare spinta di lato. Sul telefono il gruppo resta orizzontale se ogni sezione sta in una schermata.') },

    { key: 'sticky_h_dir', label: t('Arriva da'), type: 'select', options: [
      { value: 'destra', label: t('Destra') },
      { value: 'sinistra', label: t('Sinistra') },
      { value: 'sotto', label: t('Sotto') },
      { value: 'sopra', label: t('Sopra') },
    ], condition: { field: 'sticky_effect', op: 'in', value: ['cover-h', 'ruota', 'pagina', 'ascensore', 'prismi', 'mazzo', 'strappo', 'rullo'] },
      description: t('Da dove entra questa sezione rispetto alla precedente. Tutte da destra: il binario orizzontale di sempre. Alternando le direzioni il gruppo diventa un percorso: un po’ a destra, un po’ giù, poi a sinistra, come una scala o dei tornanti. «Sopra» fa salire la vista mentre scorri in giù. Nella Ruota Destra e Sinistra scelgono il verso in cui gira. Nella Pagina il lato da cui si gira la pagina prima di questa: Destra come un libro, Sinistra come un libro giapponese, Sotto come un calendario da muro. Nell’Ascensore Sotto vuol dire che questo piano sta sotto il precedente: la freccia scende. Nei Prismi Destra e Sinistra scelgono il verso in cui girano. Nel Mazzo di carte il lato da cui si scarta la sezione prima: Destra la manda a sinistra, Sotto verso l’alto come le storie. Nello Strappo il lato da cui parte lo strappo; nel Rullo quello da cui arriva il rullo.') },
    { key: 'sticky_etichetta', label: t('Etichetta'), type: 'text', placeholder: t('es. Piano terra'),
      condition: { field: 'sticky_effect', op: 'in', value: ['canali', 'ascensore'] },
      description: t('Canali: il nome del canale, sotto il suo numero in alto a destra quando ci arrivi. Ascensore: il nome del piano nella fila dei piani in basso (T, 1, 2, Terrazza…). Vuota: il numero della sezione nel gruppo.') },
    { key: 'sticky_colore', label: t('Colore'), type: 'color',
      condition: { field: 'sticky_effect', op: 'in', value: ['canali', 'ascensore', 'diaframma', 'strappo', 'rullo'] },
      description: t('Canali: il colore del numero del canale. Ascensore: il colore del metallo delle porte. Diaframma: le lamelle. Strappo: il retro della carta. Rullo: il rullo. Conta quello della prima sezione del gruppo; vuoto: l’accento del tema per il canale, il colore scuro per porte, lamelle e rullo, la carta grezza per lo strappo.') },
    // Ascensore come un sipario (21 nov 2026, utente: «in quelle che si aprono in due tipo sipario si può fare in modo di
    // scegliere lo sfondo (foto o video) come opzione?»): le ante di metallo, oppure una foto o un video diviso a metà.
    { key: 'sticky_ante', label: t('Sfondo delle ante'), type: 'select', options: [
      { value: '', label: t('Metallo') },
      { value: 'foto', label: t('Foto') },
      { value: 'video', label: t('Video') },
    ], condition: { field: 'sticky_effect', op: 'eq', value: 'ascensore' },
      description: t('Le due ante che si chiudono fra una sezione e l’altra, come un sipario. Metallo: nel «Colore» qui sopra. Foto o video: l’immagine si divide a metà fra le due ante e torna intera quando si chiudono. Conta quello della prima sezione del gruppo.') },
    { key: 'sticky_ante_foto', label: t('Foto delle ante'), type: 'image',
      condition: [{ field: 'sticky_effect', op: 'eq', value: 'ascensore' }, { field: 'sticky_ante', op: 'in', value: ['foto', 'video'] }],
      description: t('Con «Video» è la foto che si vede finché il video non parte.') },
    { key: 'sticky_ante_video', label: t('Video delle ante'), type: 'media', accept: 'video',
      condition: [{ field: 'sticky_effect', op: 'eq', value: 'ascensore' }, { field: 'sticky_ante', op: 'eq', value: 'video' }],
      description: t('Un video corto in mp4, senza audio: gira solo mentre le ante sono chiuse o si stanno chiudendo.') },
    { key: 'sticky_ruota_gradi', label: t('Angolo'), type: 'range', min: 6, max: 90, step: 1, unit: '°',
      condition: { field: 'sticky_effect', op: 'eq', value: 'ruota' },
      description: t('I gradi fra una sezione e l’altra sul bordo della ruota. Pochi gradi: una ruota grande, le sezioni vicine si vedono appena ai lati. Tanti: una ruota piccola che gira molto.') },

    { type: 'separator', label: t('Arrivo') },
    { key: 'scroll_entrance', label: t('Arrivo con lo scorrimento'), type: 'select', options: [
      { value: '', label: t('Nessuno') },
      { value: 'piega', label: t('Piega') },
    ], condition: { field: 'sticky_effect', op: 'in', value: ['none', ''] },
      description: t('Piega: la sezione sale dal fondo dello schermo inclinata all’indietro, come un foglio che si piega sotto il '
        + 'bordo del monitor, e si raddrizza mentre sale. Arrivata, resta piatta.') },

    { type: 'separator', label: t('Atmosfera') },
    { key: 'light_color', label: t('Colore luce'), type: 'color',
      description: t('Con la tile "Luce di pagina" in pagina, la luce di sfondo assume questo colore quando la sezione è visibile.') },
    { key: 'light_text', label: t('Colore testo con la luce'), type: 'color', condition: { field: 'light_color', op: 'notEmpty' },
      description: t('Con la Luce di pagina "Tutta la pagina": mentre la sezione è in vista il testo di tutta la pagina prende questo colore, insieme al fondo. Vuoto = il testo del tema.') },

    { type: 'separator', label: t('Scroll Snap') },
    { key: 'scroll_snap', label: t('Sezione full-screen con snap'), type: 'toggle' },
    { key: 'snap_dots', label: t('Navigazione pallini'), type: 'toggle',
      condition: { field: 'scroll_snap', op: 'eq', value: true } },
    { key: 'snap_dot_color', label: t('Colore pallini'), type: 'color',
      condition: { field: 'snap_dots', op: 'eq', value: true } },
    { key: 'snap_dot_active_color', label: t('Colore pallino attivo'), type: 'color',
      condition: { field: 'snap_dots', op: 'eq', value: true } },
    { key: 'snap_dot_position', label: t('Posizione pallini'), type: 'select', options: [
      { value: 'right', label: t('Destra') },
      { value: 'left', label: t('Sinistra') },
    ], condition: { field: 'snap_dots', op: 'eq', value: true } },

    ...flexContainerFields,
    ...cssGridFields,
    { type: 'separator', label: t('Sfondo mentre scorri') },
    { key: 'sfondo_scorrendo', label: t('Colore mentre scorri'), type: 'color',
      description: t('Lo sfondo passa a questo colore mentre si scorre la pagina. Funziona su Chrome, Edge e Safari recenti; negli altri browser lo sfondo resta quello di sempre.') },
    { key: 'sfondo_scorrendo_tratto', label: t('Quando'), type: 'select', options: [
      { value: 'entra', label: t('Mentre entra, e resta') },
      { value: 'ritorna', label: t('A metà, e torna mentre esce') },
    ], show: (s) => !!s.sfondo_scorrendo },
  ],
};
