import { textEffectsFields, textEffectsDefaults, borderFields, borderDefault, borderHoverDefault, borderEffectDefaults, widgetTemplateField, wowEffectsFields, wowEffectsDefaults } from './_shared';
import { shadowField } from './_shared.js';
import { ratioOptions } from './_imageFrame.js';
import { demo } from '../demoMedia.js';
import { t } from '@/i18n';

/**
 * Tile Overlay Slider — split CONTENUTO/STILE (regola universale Olobuild).
 *   fields[]      → slides (content-items), colonne (responsive), proporzione/altezza/adattamento immagine,
 *                   posizione overlay, dimensione titolo, hover_effect/hover_overlay (comportamento),
 *                   visibilità frecce/dots, visibilità CTA + testo CTA, posizione ribbon
 *   styleFields[] → preset, sfondo, tipografia, tweak effetto preset, gap, allineamento testo,
 *                   stile overlay (primary/default), padding overlay, raggio slide,
 *                   colore overlay/gradiente, colori/peso/spacing titolo+sottotitolo, stile CTA,
 *                   colori ribbon, text effects, ombra, bordi
 *   AVANZATE      → meta tecnico (id/class/condizioni)
 */
export default {
  type: 'overlayslider',
  name: t('Overlay Slider'),
  // Ritirata dall'elenco (5/12/2026): è Overlay Grid con «Disposizione: A scorrimento» (stesse schede, stili nuovi).
  // Resta registrata per le pagine che la usano.
  hidden: true,
  icon: 'dashicons-format-gallery',
  category: 'media',
  defaults: {
    typography_preset: '',
    bg: { type: 'none' },
    // Testi neutri e nessuna foto esterna (stessi default del PHP): senza immagine
    // la slide mostra il fondo scuro della palette e il testo resta leggibile.
    slides: [
      { id: 'os-1', image: '', title: t('Benvenuti'), subtitle: t('Una breve presentazione di chi siamo'), link: '' },
      { id: 'os-2', image: '', title: t('I nostri servizi'), subtitle: t('Soluzioni pensate per ogni esigenza'), link: '' },
      { id: 'os-3', image: '', title: t('Parliamone'), subtitle: t('Scrivici per un primo incontro senza impegno'), link: '' },
    ],
    columns: '1',
    gap: 'default',
    image_ratio: '21/9',
    image_height: '400',
    image_fit: 'cover',
    object_position: 'center center',
    height: '400',
    overlay_position: 'bottom',
    overlay_horizontal: 'left',
    overlay_style: 'overlay-primary',
    overlay_padding: 'medium',
    title_size: 'h2',
    hover_effect: 'zoom',
    hover_overlay: 'always',
    show_arrows: true,
    show_dots: true,
    ribbon_position: 'top-right',
    ribbon_bg: '',
    ribbon_color: '',
    shadow: 'lg',

    // ── Preset & granular controls (V3.26.0) ──
    preset: 'cinematic-overlay',
    slide_radius: 0,
    overlay_color: 'rgba(0,0,0,0.45)',
    overlay_gradient: true,
    title_color: 'var(--olo-color-light, #f8f9fa)',
    title_weight: '700',
    title_letter_spacing: 0,
    title_uppercase: false,
    subtitle_color: 'rgba(255,255,255,0.85)',
    subtitle_size: 16,
    show_cta: false,
    cta_text: 'Scopri di più',
    cta_style: 'underline',

    // Effect tweaks (audacious presets only)
    effect_color: '',
    effect_intensity: 'medium',
    effect_speed: 0,

    ...textEffectsDefaults,
    text_effect_target: 'title',
    border: { ...borderDefault },
    border_hover: { ...borderHoverDefault },
    border_hover_duration: 300,
    ...borderEffectDefaults,
    ...wowEffectsDefaults,
  },

  // Appena trascinato: i progetti di uno studio, due slide per volta su quattro (frecce e puntini
  // servono davvero), foto 3:2 con angoli morbidi, velo scuro sfumato e un nastrino sul più recente.
  partenza: {
    slides: [
      { id: 'os-1', image: demo('architettura'), title: t('Residenze sul parco'), subtitle: t('Milano · 24 appartamenti in classe A'), link: '', ribbon: t('Nuovo') },
      { id: 'os-2', image: demo('facciata-vetro'), title: t('Torre per uffici'), subtitle: t('Torino · facciata in vetro e acciaio'), link: '', ribbon: '' },
      { id: 'os-3', image: demo('citta-tetti'), title: t('Recupero nel centro storico'), subtitle: t('Bologna · sei case in un palazzo del Seicento'), link: '', ribbon: '' },
      { id: 'os-4', image: demo('ufficio'), title: t('Uffici con vista'), subtitle: t('Genova · open space di 400 m²'), link: '', ribbon: '' },
    ],
    columns: '2',
    image_ratio: '3/2',
    gap: 'medium',
    slide_radius: 16,
    title_size: 'h3',
    overlay_color: 'color-mix(in srgb, var(--olo-color-dark, #16263d) 85%, transparent)',
    title_color: 'var(--olo-color-light, #f8f9fa)',
    shadow: 'md',
  },

  // ─── CONTENUTO ─────────────────────────────────────────────
  fields: [
    { type: 'separator', label: t('Slide') },
    { key: 'slides', label: t('Slide'), type: 'content-items', supportsDynamic: true,
      itemFields: [
        widgetTemplateField,
        { key: 'image', label: t('Immagine'), type: 'image' },
        { key: 'hover_image', label: t('Immagine hover'), type: 'image' },
        { key: 'hover_video', label: t('Video hover'), type: 'media' },
        { key: 'title', label: t('Titolo'), type: 'text' },
        { key: 'subtitle', label: t('Sottotitolo'), type: 'text' },
        { key: 'link', label: t('Link'), type: 'link', placeholder: t('https://...') },
        { key: 'ribbon', label: t('Ribbon'), type: 'text' },
      ],
      newItemDefaults: { image: '', hover_image: '', hover_video: '', title: t('Nuova slide'), subtitle: '', link: '', ribbon: '', widget_template_id: 0 },
      itemLabel: 'Slide',
    },



    { type: 'separator', label: t('Effetti hover (comportamento)') },
    { key: 'hover_overlay', label: t('Overlay'), type: 'select', options: [
      { value: 'always', label: t('Sempre visibile') },
      { value: 'fade', label: t('Fade in') },
      { value: 'slide-bottom', label: t('Scorre dal basso') },
      { value: 'slide-top', label: "Scorre dall'alto" },
      { value: 'slide-left', label: t('Scorre da sinistra') },
      { value: 'slide-right', label: t('Scorre da destra') },
    ]},
    { key: 'show_arrows', label: t('Mostra frecce'), type: 'toggle' },
    { key: 'show_dots', label: t('Mostra indicatori'), type: 'toggle' },

    { type: 'separator', label: t('Call to action') },
    { key: 'show_cta', label: t('Mostra CTA su ogni slide'), type: 'toggle' },
    { key: 'cta_text', label: t('Testo CTA'), type: 'text',
      condition: { field: 'show_cta', op: 'eq', value: true } },

  ],

  // ─── STILE ─────────────────────────────────────────────────
  styleFields: [
    // ────────── Preset stile ──────────
    { type: 'separator', label: t('Preset stile') },
    { key: 'preset', label: t('Stile'), type: 'select', options: [
      { value: 'cinematic-overlay', label: t('Cinematic Overlay (default)') },
      { value: 'minimal-caption',   label: t('Minimal Caption (testo sotto)') },
      { value: 'magazine-cover',    label: t('Magazine Cover (editorial)') },
      { value: 'split-frame',       label: t('Split Frame (cornice doppia)') },
      { value: 'gradient-bottom',   label: t('Gradient Bottom (gradient soft)') },
      { value: 'liquid-glass',      label: t('Liquid Glass (Vision Pro)') },
      { value: 'neon-cyber',        label: t('Neon Cyberpunk (Tron)') },
      { value: 'brutalist-block',   label: t('Brutalist Block (neo-brutalist)') },
      { value: 'magnetic-liquid',   label: t('Magnetic Liquid (next-gen)') },
      { value: 'sticker',           label: t('Sticker / Scrapbook') },
      { value: 'retro-terminal',    label: t('Retro Terminal (CRT)') },
      { value: '3d-tilt',           label: t('3D Card Tilt') },
      { value: 'custom',            label: t('Personalizzato (usa controlli sotto)') },
    ]},
    { key: 'typography_preset', label: t('Stile tipografico'), type: 'select', optionsSource: 'globalTypography' },

    // ────────── Tweak effetti (solo preset audaci) ──────────
    { type: 'separator', label: t('Tweak effetto preset'),
      condition: { field: 'preset', op: 'in', value: ['liquid-glass','neon-cyber','brutalist-block','magnetic-liquid','sticker','retro-terminal','3d-tilt'] } },
    { key: 'effect_color', label: t('Colore effetto'), type: 'color',
      description: t('Colore principale degli accent del preset.'),
      condition: { field: 'preset', op: 'in', value: ['neon-cyber','brutalist-block','magnetic-liquid','sticker','retro-terminal'] } },
    { key: 'effect_intensity', label: t('Intensità effetto'), type: 'select',
      options: [
        { value: 'low',    label: t('Bassa') },
        { value: 'medium', label: t('Media (default)') },
        { value: 'high',   label: t('Alta') },
      ],
      condition: { field: 'preset', op: 'in', value: ['liquid-glass','neon-cyber','brutalist-block','magnetic-liquid','sticker','retro-terminal','3d-tilt'] } },
    { key: 'effect_speed', label: t('Velocità animazioni'), type: 'range',
      min: 0, max: 4000, step: 100,
      description: t('0 = default del preset.'),
      condition: { field: 'preset', op: 'in', value: ['neon-cyber','magnetic-liquid','retro-terminal','3d-tilt'] } },

    ...textEffectsFields([
      { value: 'title', label: t('Solo Titolo') },
      { value: 'subtitle', label: t('Solo Sottotitolo') },
      { value: 'all', label: t('Tutti gli elementi testuali') },
    ]),

    { type: 'separator', label: t('Gap tra slide') },
    { key: 'gap', label: t('Gap slide'), type: 'select', options: [
      { value: 'collapse', label: t('Collassato') },
      { value: 'small', label: t('Piccolo') },
      { value: 'default', label: t('Predefinito') },
      { value: 'medium', label: t('Medio') },
      { value: 'large', label: t('Grande') },
    ]},

    { type: 'separator', label: t('Overlay — aspetto') },
    { key: 'overlay_horizontal', label: t('Allineamento testo'), type: 'select', options: [
      { value: 'left', label: t('Sinistra') },
      { value: 'center', label: t('Centro') },
      { value: 'right', label: t('Destra') },
    ]},
    // Con la didascalia «Sotto l'immagine» non c'è velo: stile e colore del velo non agiscono.
    { key: 'overlay_style', label: t('Stile overlay'), type: 'select',
      condition: { field: 'overlay_position', op: 'neq', value: 'below' },
      options: [
      { value: 'overlay-primary', label: t('Primary') },
      { value: 'overlay-default', label: t('Predefinito') },
    ]},
    { key: 'overlay_padding', label: t('Padding overlay'), type: 'select', options: [
      { value: 'small', label: t('Piccolo') },
      { value: 'medium', label: t('Medio') },
      { value: 'large', label: t('Grande') },
    ]},

    { key: 'overlay_position', label: t('Posizione verticale'), type: 'select',
      description: t('«Sotto l\'immagine» porta il testo fuori dalla foto, senza velo: titolo e sottotitolo prendono i colori scelti in Tipografia.'),
      options: [
      { value: 'bottom', label: t('In basso') },
      { value: 'below', label: t('Sotto l\'immagine') },
      { value: 'top', label: t('In alto') },
      { value: 'center', label: t('Centro') },
      { value: 'cover', label: t('Copertura') },
      { value: 'bottom-left', label: t('Basso-sinistra') },
      { value: 'bottom-center', label: t('Basso-centro') },
      { value: 'bottom-right', label: t('Basso-destra') },
      { value: 'top-left', label: t('Alto-sinistra') },
      { value: 'top-center', label: t('Alto-centro') },
      { value: 'top-right', label: t('Alto-destra') },
      { value: 'center-left', label: t('Centro-sinistra') },
      { value: 'center-right', label: t('Centro-destra') },
    ]},
    { key: 'title_size', label: t('Dimensione titolo'), type: 'select', options: [
      { value: 'h1', label: t('H1') },
      { value: 'h2', label: t('H2') },
      { value: 'h3', label: t('H3') },
      { value: 'h4', label: t('H4') },
    ]},
    { type: 'separator', label: t('Stile slide') },
    { key: 'slide_radius', label: t('Raggio slide'), type: 'border-radius' },
    { key: 'overlay_color', label: t('Colore overlay'), type: 'color',
      condition: { field: 'overlay_position', op: 'neq', value: 'below' } },
    { key: 'overlay_gradient', label: t('Overlay gradiente (alto→basso)'), type: 'toggle',
      condition: { field: 'overlay_position', op: 'neq', value: 'below' } },

    { key: 'columns', label: t('Colonne'), type: 'select', responsive: true,
      description: t('Slide visibili insieme. Senza valori per tablet e telefono, sotto i 960px si vede una slide per volta; appena ne imposti uno, i dispositivi non impostati ereditano dal più largo.'),
      options: [
      { value: '1', label: t('1 colonna') },
      { value: '2', label: t('2 colonne') },
      { value: '3', label: t('3 colonne') },
      { value: '4', label: t('4 colonne') },
      { value: '5', label: t('5 colonne') },
    ]},
    // Elenco canonico: la tile ne offriva 7 su 9 (mancavano 4:5 e 9:16). Valori
    // salvati identici, con la barra: entrambi i renderer scrivono il rapporto
    // tale e quale nel CSS, non c'è nessuna tabella da allargare.
    { key: 'image_ratio', label: t('Proporzioni'), type: 'select', options: ratioOptions(),
      description: t('Auto: usa altezza fissa. Altrimenti la larghezza determina l\'altezza') },
    { key: 'image_height', label: t('Altezza fissa'), type: 'range', min: 150, max: 900, step: 10,
      condition: { field: 'image_ratio', op: 'eq', value: 'auto' } },
    { key: 'image_fit', label: t('Adattamento'), type: 'select', options: [
      { value: 'cover', label: t('Copri (riempie e taglia)') },
      { value: 'contain', label: t('Contieni (visibile interamente)') },
      { value: 'fill', label: t('Riempi (deforma)') },
    ]},
    { key: 'object_position', label: t('Punto focale'), type: 'object-position', reveal: true,
      contextKeys: { fit: 'image_fit', ratio: 'image_ratio' } },
    { type: 'separator', label: t('Tipografia') },
    { type: 'typography', label: t('Titolo'),
      responsiveKeys: [],
      letterSpacingUnit: 'em',
      keys: {
        weight:        'title_weight',
        letterSpacing: 'title_letter_spacing',
        color:         'title_color',
      },
    },
    { type: 'typography', label: t('Sottotitolo'),
      responsiveKeys: [],
      keys: {
        size:  'subtitle_size',
        color: 'subtitle_color',
      },
      sizeMin: 11, sizeMax: 24, sizeStep: 1,
    },
    { key: 'title_uppercase', label: t('Titolo maiuscolo'), type: 'toggle' },

    { type: 'separator', label: t('Call to action — stile') },
    { key: 'cta_style', label: t('Stile CTA'), type: 'select',
      condition: { field: 'show_cta', op: 'eq', value: true },
      options: [
        { value: 'underline', label: t('Underline') },
        { value: 'arrow',     label: t('Arrow link') },
        { value: 'pill',      label: t('Pill rounded') },
        { value: 'text',      label: t('Solo testo') },
      ]},

    { type: 'separator', label: t('Ribbon — colori') },
    { key: 'ribbon_bg', label: t('Sfondo ribbon'), type: 'color',
      description: t('Vuoto = colore primario della palette.') },
    { key: 'ribbon_color', label: t('Testo ribbon'), type: 'color',
      description: t('Vuoto = colore di contrasto del primario.') },

    ...shadowField,
    ...wowEffectsFields(),
    ...borderFields(),
    { key: 'ribbon_position', label: t('Posizione ribbon'), type: 'select', options: [
      { value: 'top-left', label: t('Alto sinistra') },
      { value: 'top-right', label: t('Alto destra') },
    ]},
    { type: 'separator', label: t('Effetti hover') },
    { key: 'hover_effect', label: t('Effetto immagine'), type: 'select', options: [
      { value: 'none', label: t('Nessuno') },
      { value: 'zoom', label: t('Zoom') },
      { value: 'zoom-rotate', label: t('Zoom + rotazione') },
      { value: 'brightness', label: t('Luminosità') },
      { value: 'desaturate', label: t('Desatura → colore') },
      { value: 'blur-in', label: t('Sfocatura → nitido') },
    ]},
  ],
};
