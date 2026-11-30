import { textEffectsFields, textEffectsDefaults, borderFields, borderDefault, borderHoverDefault, borderEffectDefaults, withHover } from './_shared.js';
import { buildDefaults } from '@/composables/oloTileDefaults';
import { t } from '@/i18n';

/**
 * Tile Button — split CONTENUTO/STILE (regola universale Olobuild).
 *   fields[]      → testo, icona, URL, target, allineamento (semantica)
 *   styleFields[] → preset, colori, tipografia, icona, padding, bordo, ombra, hover
 *   AVANZATE      → meta tecnico
 */
export default {
  type: 'button',
  name: t('Pulsante'),
  icon: 'dashicons-button',
  category: 'essential',
  // Default da FONTE UNICA (buildDefaults): bg_color:'', text_color:'',
  // border_radius:10, tile_padding(SPACE), font_size:16, font_weight:600,
  // shadow:'sm', hover_effect:'lift', icon_size:20, icon_color:'', text. Le chiavi
  // salvate restano identiche.
  defaults: {
    ...buildDefaults('button'),
    text: t('Clicca qui'),        // i18n (sovrascrive la stringa non tradotta)
    preset: 'custom',
    url: '#',
    target: '_self',
    alignment: 'center',
    full_width: false,
    wrap_padding_y: 16,

    typography_preset: '',
    font_family: '',
    bg: { type: 'none' },
    letter_spacing: '0',
    text_transform: 'none',
    icon: '',
    icon_position: 'before',
    icon_spacing: '8',
    border: { ...borderDefault },
    border_hover: { ...borderHoverDefault },
    border_hover_duration: 300,
    ...borderEffectDefaults,

    hover_bg_color: '',
    hover_text_color: '',
    // Ombra normale custom
    shadow_h: 0, shadow_v: 0, shadow_blur: 0, shadow_spread: 0, shadow_color: 'rgba(0,0,0,0.15)', shadow_inset: false,
    // Ombra hover ('' = invariata) + custom
    hover_shadow: '',
    hover_shadow_h: 0, hover_shadow_v: 0, hover_shadow_blur: 0, hover_shadow_spread: 0, hover_shadow_color: 'rgba(0,0,0,0.15)', hover_shadow_inset: false,
    hover_image: '',
    hover_video: '',
    ...textEffectsDefaults,
    text_effect_target: 'text',
  },

  // Appena nato: un invito all'azione vero — pieno del colore primario, raggio della scala
  // condivisa, ombra leggera, freccia dopo il testo e sollevamento al passaggio.
  partenza: {
    text: t('Richiedi un preventivo'),
    icon: 'arrow-right',
    icon_position: 'after',
    border_radius: 10,
    shadow: 'sm',
  },

  // ─── CONTENUTO ─────────────────────────────────────────────
  fields: [
    { key: 'text', label: t('Testo pulsante'), type: 'text' },
    { key: 'icon', label: t('Icona'), type: 'icon' },
    { key: 'url', label: t('URL'), type: 'link' },
    { key: 'target', label: t('Apri in'), type: 'select', options: [
      { value: '_self', label: t('Stessa finestra') },
      { value: '_blank', label: t('Nuova scheda') },
      // 1.4.1492 (utente: «aggiungi la funzione al pulsante che faccia anche popup video»): olo-video-finestra.js
      { value: 'video', label: t('Video o PDF in una finestra') },
    ], description: t('Video o PDF in una finestra: un video di YouTube (anche uno short), di Vimeo o un file mp4, un PDF di Google Drive o un file .pdf si aprono sopra la pagina; il video parte solo al clic, il PDF ha anche «Apri in una nuova scheda». Si chiude con la ×, con Esc o cliccando fuori. Sul telefono un file .pdf si apre in una nuova scheda; un indirizzo che non è un video né un PDF apre la pagina nella stessa scheda.') },
  ],

  // ─── STILE ─────────────────────────────────────────────────
  styleFields: [
    { type: 'separator', label: t('Preset stilistico') },
    { key: 'preset', label: t('Stile'), type: 'select', options: [
      { value: 'modern-clean',    label: t('Modern Clean') },
      { value: 'minimal-mono',    label: t('Minimal Mono') },
      { value: 'magazine-bold',   label: t('Magazine Bold') },
      { value: 'editorial-serif', label: t('Editorial Serif') },
      { value: 'compact-inline',  label: t('Compact Inline') },
      { value: 'glass-pill',      label: t('Glass Pill') },
      { value: 'neon-glow',       label: t('Neon Glow') },
      { value: 'brutalist-stamp', label: t('Brutalist Stamp') },
      { value: 'gradient-aurora', label: t('Gradient Aurora') },
      { value: 'sticker-fun',     label: t('Sticker Fun') },
      { value: 'retro-terminal',  label: t('Retro Terminal') },
      { value: 'tilt-3d',         label: t('3D Tilt') },
      { value: 'custom',          label: t('Personalizzato') },
    ]},

    { type: 'separator', label: t('Layout') },
    { key: 'alignment', label: t('Allineamento'), type: 'select', responsive: true, options: [
      { value: 'left', label: t('Sinistra') },
      { value: 'center', label: t('Centro') },
      { value: 'right', label: t('Destra') },
    ]},
    { key: 'full_width', label: t('Larghezza piena'), type: 'toggle' },

    ...textEffectsFields([ { value: 'text', label: t('Solo Testo') } ]),

    { type: 'separator', label: t('Tipografia') },
    { key: 'typography_preset', label: t('Stile tipografico'), type: 'select', optionsSource: 'globalTypography' },
    // Dallo stile tipografico il pulsante prende famiglia e peso (e interlinea);
    // maiuscolo e spaziatura, se impostati qui, restano suoi. A stile collegato
    // si nascondono quindi solo «Famiglia» e «Peso».
    { type: 'typography', label: t('Testo'),
      linkedPresetKey: 'typography_preset',
      linkedPresetGoverns: ['family', 'weight'],
      responsiveKeys: [],
      keys: {
        family:        'font_family',
        size:          'font_size',
        weight:        'font_weight',
        transform:     'text_transform',
        letterSpacing: 'letter_spacing',
        color:         'text_color',
      },
      sizeMin: 12, sizeMax: 32,
      letterSpacingUnit: 'px',
    },

    // Zona della parte «Icona»: tutti e quattro i controlli agiscono solo se nel
    // Contenuto è scelta un'icona, quindi la condizione sta sul separatore e vale per
    // l'intera sezione (isSectionVisible). Dimensione in px (20 = la resa storica,
    // uk-icon ratio 1) e colore ('' = quello del testo, anche in hover): letti da
    // icona_pulsante() in class-button-tile.php e da ButtonTile.vue.
    { type: 'separator', label: t('Icona'), condition: { field: 'icon', op: 'notEmpty' } },
    { key: 'icon_size', label: t('Dimensione icona'), type: 'range', min: 10, max: 64, step: 1, unit: 'px' },
    { key: 'icon_color', label: t('Colore icona'), type: 'color' },
    { key: 'icon_position', label: t('Posizione icona'), type: 'select', options: [
      { value: 'before', label: t('Prima del testo') },
      { value: 'after', label: t('Dopo il testo') },
    ]},
    { key: 'icon_spacing', label: t('Spazio icona'), type: 'range', min: 0, max: 24, step: 2, unit: 'px' },

    { type: 'separator', label: t('Sfondo & colori') },
    // bg_color e text_color: toggle Normale/Hover unificato (withHover) — chiavi salvate
    // INVARIATE (hover_bg_color / hover_text_color), già lette dal renderer PHP.
    withHover({ key: 'bg_color', label: t('Colore sfondo (semplice)'), type: 'color' }, { hoverKey: 'hover_bg_color' }),
    withHover({ key: 'text_color', label: t('Colore testo'), type: 'color' }, { hoverKey: 'hover_text_color' }),

    { type: 'separator', label: t('Forma') },
    withHover({ key: 'border_radius', label: t('Raggio'), type: 'border-radius' }),
    { key: 'tile_padding', label: t('Padding'), type: 'spacing', max: 80 },
    { key: 'wrap_padding', label: t('Padding attorno al pulsante'), type: 'spacing', min: 0, max: 80,
      legacyKeys: { y: 'wrap_padding_y' } },

    // Ombra con toggle Normale/Hover: il select pilota `shadow` (normale) o `hover_shadow`
    // (hover) — stesse chiavi che il PHP legge. I 6 sotto-campi custom compaiono solo se il
    // rispettivo preset è 'custom' (normale → shadow=custom; hover → hover_shadow=custom).
    withHover({ key: 'shadow', label: t('Ombra'), type: 'select', options: [
      { value: '',       label: t('Invariata (come normale)') },
      { value: 'none',   label: t('Nessuna') },
      { value: 'sm',     label: t('Leggera') },
      { value: 'md',     label: t('Media') },
      { value: 'lg',     label: t('Forte') },
      { value: 'xl',     label: t('Molto forte') },
      { value: 'custom', label: t('Personalizzata') },
    ] }, { hoverKey: 'hover_shadow', defaultDuration: 250 }),
    // custom — ombra NORMALE
    { key: 'shadow_custom', label: t('Ombra personalizzata'), type: 'box-shadow',
      legacyKeys: { h: 'shadow_h', v: 'shadow_v', blur: 'shadow_blur', spread: 'shadow_spread', color: 'shadow_color', inset: 'shadow_inset' },
      condition: { field: 'shadow', op: 'eq', value: 'custom' } },
    // custom — ombra HOVER
    { key: 'hover_shadow_custom', label: t('Ombra personalizzata'), type: 'box-shadow',
      legacyKeys: { h: 'hover_shadow_h', v: 'hover_shadow_v', blur: 'hover_shadow_blur', spread: 'hover_shadow_spread', color: 'hover_shadow_color', inset: 'hover_shadow_inset' },
      condition: { field: 'hover_shadow', op: 'eq', value: 'custom' } },

    // Il bordo dei pulsanti più vecchi stava in border_width + border_color: il controllo parte da lì.
    ...borderFields({ legacyKeys: { width: 'border_width', color: 'border_color' } }),

    // "Stato hover" residuo: NON sono "hover di una property CSS" (gestiti dal toggle)
    // ma feature a sé — effetto transform e media alternativi al passaggio del mouse.
    { type: 'separator', label: t('Stato hover') },
    { key: 'hover_effect', label: t('Effetto hover'), type: 'select', options: [
      { value: 'none', label: t('Nessuno') },
      { value: 'lift', label: t('Solleva (↑)') },
      { value: 'grow', label: t('Ingrandisci') },
      { value: 'shrink', label: t('Rimpicciolisci') },
      { value: 'glow', label: t('Bagliore') },
      { value: 'pulse', label: t('Pulsazione') },
    ]},
    { key: 'hover_image', label: t('Immagine hover'), type: 'image' },
    { key: 'hover_video', label: t('Video hover (mp4)'), type: 'media' },
  ],
};
