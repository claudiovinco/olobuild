import { textEffectsFields, textEffectsDefaults, borderFields, borderDefault, borderHoverDefault, borderEffectDefaults } from './_shared';
import { shadowField } from './_shared.js';
import { TILE_DEFAULTS } from '@/composables/oloTileDefaults';
import { t } from '@/i18n';

/**
 * Tile Headline — split CONTENUTO/STILE (regola universale Olobuild).
 *   fields[]      → solo dati testuali (heading, subtitle, tag HTML)
 *   styleFields[] → tutto l'aspetto (preset, colori, tipografia, decorazione, effetti, ombra, bordo)
 *   AVANZATE      → meta tecnico (id/class/condizioni)
 */
export default {
  type: 'headline',
  name: t('Titolo'),
  icon: 'dashicons-heading',
  category: 'essential',
  defaults: {
    bg: { type: 'none' },
    preset: 'custom',
    heading: t('Nuovo Titolo'),
    accent_text: '',
    accent_color: '',
    accent_italic: false,
    subtitle: '',
    icona: '',
    immagine: '',
    icona_posizione: 'prima',
    icona_dimensione: 1,
    icona_spazio: 0.35,
    icona_colore: '',
    tag: 'h2',
    heading_font: 'inherit',
    alignment: 'center',
    typography_preset: '',
    heading_size: 'lg',
    heading_font_size: '0',
    heading_font_size_tablet: '',
    heading_font_size_mobile: '',
    subtitle_font_size: '0',
    subtitle_font_family: '',
    subtitle_font_weight: '',
    heading_color: '',
    heading_italic: false,
    heading_uppercase: false,
    heading_weight: '',
    decoration: 'line',
    decoration_color: '',
    subtitle_color: '',
    text_stroke: '0',
    text_stroke_color: '',
    text_shadow: '',
    gradient_text: false,
    gradient_from: '',
    gradient_to: '',
    gradient_angle: '90',
    blend_mode: 'normal',
    shadow: 'none',
    ...textEffectsDefaults,
    border: { ...borderDefault },
    border_hover: { ...borderHoverDefault },
    border_hover_duration: 300,
    ...borderEffectDefaults,
  },

  // Appena nato: un titolo di sezione vero e breve (le linee decorative ai lati restano
  // visibili) con le parole d'accento nel colore primario e in corsivo, e un sottotitolo.
  partenza: {
    heading: t('Progetti su misura'),
    accent_text: t('su misura'),
    accent_italic: true,
    subtitle: t('Dall\'idea alla consegna: ascoltiamo, progettiamo e realizziamo ogni dettaglio, con tempi e costi chiari fin dal primo giorno.'),
    subtitle_font_size: '18',
  },

  // ─── CONTENUTO ─────────────────────────────────────────────
  fields: [
    { key: 'heading', label: t('Titolo'), type: 'textarea' },
    { key: 'accent_text', label: t('Testo accento'), type: 'text',
      description: t('Se compare nel titolo, la prima occorrenza viene colorata (es. il "." di clod.eu).') },
    { key: 'subtitle', label: t('Sottotitolo'), type: 'textarea' },
    { key: 'icona', label: t('Icona'), type: 'icon' },
    // segnaposto: false — vuota vuol dire «niente immagine»: col segnaposto grigio il Titolo nasceva con un riquadro accanto.
    { key: 'immagine', label: t('Immagine'), type: 'image', segnaposto: false,
      description: t('Un’icona o una piccola immagine (un logo, un simbolo) accanto al titolo. Se ci sono tutte e due vale l’immagine.') },
  ],

  // ─── STILE ─────────────────────────────────────────────────
  styleFields: [
    { type: 'separator', label: t('Preset stilistico') },
    { key: 'preset', label: t('Stile'), type: 'select', options: [
      { value: 'modern-clean', label: t('Modern Clean') },
      { value: 'minimal-mono', label: t('Minimal Mono') },
      { value: 'magazine-editorial', label: t('Magazine Editorial') },
      { value: 'editorial-serif', label: t('Editorial Serif') },
      { value: 'compact-inline', label: t('Compact Inline') },
      { value: 'glass-overlay', label: t('Glass Overlay') },
      { value: 'neon-glow', label: t('Neon Glow') },
      { value: 'brutalist-mega', label: t('Brutalist Mega') },
      { value: 'gradient-aurora', label: t('Gradient Aurora') },
      { value: 'sticker-fun', label: t('Sticker Fun') },
      { value: 'retro-terminal', label: t('Retro Terminal') },
      { value: 'tilt-3d', label: t('3D Tilt') },
      { value: 'custom', label: t('Personalizzato') },
    ]},
    ...textEffectsFields([
      { value: 'heading', label: t('Solo Titolo') },
      { value: 'subtitle', label: t('Solo Sottotitolo') },
      { value: 'all', label: t('Tutti gli elementi testuali') },
    ]),

    { key: 'accent_color', label: t('Colore accento'), type: 'color',
      description: t('Vuoto = primario del tema.') },
    { type: 'separator', label: t('Tipografia') },
    { key: 'typography_preset', label: t('Stile tipografico'), type: 'select', optionsSource: 'globalTypography' },
    { type: 'typography', label: t('Titolo'),
      responsiveKeys: ['size'],
      keys: {
        tag:       'tag',
        size:      'heading_font_size',
        color:     'heading_color',
        weight:    'heading_weight',
        family:    'heading_font',
        uppercase: 'heading_uppercase',
        italic:    'heading_italic',
        letterSpacing: 'heading_letter_spacing',
      },
      // fino a 320: le scritte giganti dei piè di pagina dei temi arrivano a 240 px
      sizeMin: 0, sizeMax: 320, sizeStep: 1,
    },
    { type: 'typography', label: t('Sottotitolo'),
      responsiveKeys: [],
      keys: {
        family: 'subtitle_font_family',
        size:   'subtitle_font_size',
        weight: 'subtitle_font_weight',
        color:  'subtitle_color',
      },
      sizeMin: 0, sizeMax: 60, sizeStep: 1,
    },
    { key: 'heading_size', label: t('Dimensione (preset)'), type: 'select', responsive: true, options: [
      { value: 'sm', label: t('Piccolo') },
      { value: 'md', label: t('Medio') },
      { value: 'lg', label: t('Grande') },
      { value: 'xl', label: t('Extra grande') },
      { value: 'riempi', label: t('Riempie la larghezza') },
    ]},
    { key: 'alignment', label: t('Allineamento'), type: 'select', responsive: true, options: [
      { value: 'left', label: t('Sinistra') },
      { value: 'center', label: t('Centro') },
      { value: 'right', label: t('Destra') },
      { value: 'justify', label: t('Giustificato') },
    ]},

    { key: 'accent_italic', label: t('Accento in corsivo'), type: 'toggle',
      condition: { field: 'accent_text', operator: '!=', value: '' } },
    { type: 'separator', label: t('Icona'), show: (s) => !!(s.icona || s.immagine) },
    { key: 'icona_posizione', label: t('Posizione'), type: 'select', options: [
      { value: 'prima', label: t('Prima del testo') },
      { value: 'dopo', label: t('Dopo il testo') },
      { value: 'sopra', label: t('Sopra il testo') },
    ], show: (s) => !!(s.icona || s.immagine) },
    { key: 'icona_dimensione', label: t('Dimensione'), type: 'range', min: 0.5, max: 6, step: 0.1, unit: 'em', show: (s) => !!(s.icona || s.immagine) },
    { key: 'icona_spazio', label: t('Gap'), type: 'range', min: 0, max: 3, step: 0.05, unit: 'em', show: (s) => !!(s.icona || s.immagine) },
    { key: 'icona_colore', label: t('Colore icona'), type: 'color', show: (s) => !!s.icona && !s.immagine },
    { type: 'separator', label: t('Decorazione') },
    { key: 'decoration', label: t('Tipo'), type: 'select', options: [
      { value: 'none', label: t('Nessuna') },
      { value: 'line', label: t('Linea') },
      { value: 'divider', label: t('Divisore') },
      { value: 'dot', label: t('Punto') },
      { value: 'star', label: t('Stella') },
    ]},
    // `default`: valore del doppio clic (UI, non una chiave salvata). Senza, il reset
    // scriveva il minimo (1 e 2) mentre i renderer partono da 3 e 6 (PHP ?? 3/6, Vue
    // buildDefaults('headline')): stessa costante del render Vue.
    { key: 'decoration_count', label: t('Quantità'), type: 'range', min: 1, max: 9, step: 1,
      default: TILE_DEFAULTS.headline.decoration_count,
      condition: { field: 'decoration', value: ['dot', 'star'] } },
    { key: 'decoration_spacing', label: t('Spaziatura'), type: 'range', min: 2, max: 20, step: 1,
      default: TILE_DEFAULTS.headline.decoration_spacing,
      condition: { field: 'decoration', value: ['dot', 'star'] } },
    { key: 'decoration_color', label: t('Colore decorazione'), type: 'color',
      condition: { field: 'decoration', operator: '!=', value: 'none' } },

    { type: 'separator', label: t('Effetti testo') },
    { key: 'gradient_text', label: t('Testo gradiente'), type: 'toggle' },
    { key: 'gradient_from', label: t('Gradiente da'), type: 'color',
      condition: { field: 'gradient_text', operator: '==', value: true } },
    { key: 'gradient_to', label: t('Gradiente a'), type: 'color',
      condition: { field: 'gradient_text', operator: '==', value: true } },
    { key: 'gradient_angle', label: t('Angolo gradiente (°)'), type: 'range', min: 0, max: 360, step: 15,
      condition: { field: 'gradient_text', operator: '==', value: true } },
    { key: 'text_stroke', label: t('Contorno testo'), type: 'range', min: 0, max: 5, step: 1 },
    { key: 'text_stroke_color', label: t('Colore contorno'), type: 'color',
      condition: { field: 'text_stroke', operator: '>', value: '0' } },
    { key: 'text_shadow', label: t('Ombra testo'), type: 'select', options: [
      { value: '', label: t('Nessuna') },
      { value: '2px 2px 4px rgba(0,0,0,0.3)', label: t('Leggera') },
      { value: '3px 3px 6px rgba(0,0,0,0.4)', label: t('Media') },
      { value: '4px 4px 10px rgba(0,0,0,0.5)', label: t('Forte') },
      { value: '0 0 10px var(--olo-color-primary)', label: t('Bagliore') },
      { value: '0 0 20px var(--olo-color-primary)', label: t('Bagliore forte') },
      // Value legacy (indaco hardcoded) mantenute riconosciute per i template esistenti:
      // i renderer emettono la stringa as-is, quindi la resa salvata resta identica.
      { value: '0 0 10px rgba(99,102,241,0.6)', label: t('Bagliore (legacy)') },
      { value: '0 0 20px rgba(99,102,241,0.8)', label: t('Bagliore forte (legacy)') },
      { value: 'custom', label: t('Personalizzata') },
    ]},
    // Un solo controllo (X, Y, sfocatura, colore) invece di quattro campi in
    // fila: è lo stesso FieldTextShadow del pannello Stile. Le quattro chiavi
    // storiche restano scritte dal ponte legacy, il renderer non cambia.
    { key: 'text_shadow_custom', label: t('Ombra personalizzata'), type: 'text-shadow',
      legacyKeys: { h: 'text_shadow_h', v: 'text_shadow_v', blur: 'text_shadow_blur', color: 'text_shadow_color' },
      condition: { field: 'text_shadow', op: 'eq', value: 'custom' } },
    { key: 'blend_mode', label: t('Blend mode'), type: 'select', options: [
      { value: 'normal', label: t('Normale') },
      { value: 'multiply', label: t('Moltiplica') },
      { value: 'screen', label: t('Schermo') },
      { value: 'overlay', label: t('Sovrapposizione') },
      { value: 'difference', label: t('Differenza') },
    ]},

    ...shadowField,
    ...borderFields(),
  ],
};
