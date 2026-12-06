import { textEffectsFields, textEffectsDefaults, shadowField, borderFields, borderDefault, borderHoverDefault, borderEffectDefaults, withHover } from './_shared.js';
import { t } from '@/i18n';

// File = Sorgente «File» oppure un «URL video» diretto (.mp4/.m4v/.mov/.webm/.ogv/.ogg), come is_direct_video() in
// class-video-tile.php: guardare solo source_type lasciava facciata e privacy visibili e inerti.
const isFile = (s) => s.source_type === 'file' || /\.(mp4|m4v|mov|webm|ogv|ogg)(\?.*)?$/i.test(s.video_url || '');
// Il pulsante play disegnato: sugli embed è la copertina della «facciata», sui file un pulsante
// sopra il video che con la riproduzione automatica non c'è (class-video-tile.php, play_su_file()).
const playDisegnato = (s) => (isFile(s) ? !s.autoplay : s.facade !== false);

/**
 * Tile Video — split CONTENUTO/STILE (regola universale Olobuild).
 *   fields[]      → sorgente (YouTube/Vimeo/file), URL, poster, didascalia, overlay testo, opzioni privacy/playback (autoplay/mute/loop/controls/start/end/facade)
 *   styleFields[] → preset, typo, display_mode + height, border-radius, text-effects, play icon aspect, overlay aspect, ombra, bordo
 *   AVANZATE      → meta tecnico
 */
export default {
  type: 'video',
  // Le proporzioni stavano in aspect_ratio (o cover_mode), che il PHP legge ancora finché «Visualizzazione» è
  // 16:9: passano nel menu e le chiavi vecchie si svuotano. Senza svuotarle, scegliere 16:9 riportava il
  // video alle proporzioni di prima (src/utils/migraImpostazioni.js).
  migraAlCaricamento(s) {
    if (!s.display_mode || s.display_mode === '16:9') {
      if (s.cover_mode) s.display_mode = 'cover';
      else if (s.aspect_ratio && s.aspect_ratio !== '16:9') s.display_mode = s.aspect_ratio;
    }
    if (s.aspect_ratio) s.aspect_ratio = '';
    if (s.cover_mode) s.cover_mode = false;
  },
  name: t('Video'),
  icon: 'dashicons-video-alt3',
  category: 'essential',
  defaults: {
    typography_preset: '',
    preset: 'custom',
    source_type: 'embed',
    video_url: '',
    file_url: '',
    display_mode: '16:9',
    cover_height: '500',
    object_position: 'center center',
    border_radius: 0,
    border: { ...borderDefault },
    border_hover: { ...borderHoverDefault },
    border_hover_duration: 300,
    ...borderEffectDefaults,
    facade: true,
    autoplay: false,
    muted: false,
    loop: false,
    controls: true,
    start_time: '',
    end_time: '',
    poster_image: '',
    privacy_mode: false,
    show_play_icon: true,
    play_icon_size: '80',
    play_icon_color: '',
    overlay_text: '',
    overlay_color: 'var(--olo-color-dark, #16263d)',
    overlay_opacity: '0',
    overlay_text_size: '32',
    overlay_text_color: 'var(--olo-color-light, #f8f9fa)',
    overlay_text_weight: '700',
    overlay_text_align: 'center',
    overlay_text_valign: 'center',
    caption: '',
    shadow: 'none',
    ...textEffectsDefaults,
    text_effect_target: 'all',
  },

  // Appena nato: il riquadro 16:9 con angoli morbidi, ombra leggera, una didascalia e un video d'esempio.
  // Overlay con i colori del config (prima PHP e config divergevano).
  partenza: {
    // 5/12/2026: un video vero, il cortometraggio libero «Spring» di Blender Studio (lo stesso di Video Playlist),
    // invece del riquadro «Inserisci un URL video»: la tile appena trascinata mostra com'è fatta.
    source_type: 'embed',
    video_url: 'https://www.youtube.com/watch?v=WhWc3b3KhnY',
    border_radius: 12,
    shadow: 'md',
    caption: t('Spring, un cortometraggio di Blender Studio: al suo posto metti il tuo video.'),
    overlay_color: 'var(--olo-color-dark, #16263d)',
    overlay_text_color: 'var(--olo-color-light, #f8f9fa)',
    // Vuoto = il chiaro del tema (il PHP ha ancora #ffffff fisso nei default).
    play_icon_color: '',
  },

  // ─── CONTENUTO ─────────────────────────────────────────────
  fields: [
    { key: 'source_type', label: t('Sorgente'), type: 'select', options: [
      { value: 'embed', label: t('YouTube / Vimeo') },
      { value: 'file', label: t('File (MP4 / WebM)') },
    ]},
    { key: 'video_url', label: t('URL video'), type: 'text' },
    { key: 'file_url', label: t('File video'), type: 'media', accept: 'video' },
    { key: 'poster_image', label: t('Immagine poster'), type: 'image' },
    { key: 'overlay_text', label: t('Testo overlay'), type: 'textarea' },
    { key: 'caption', label: t('Didascalia'), type: 'text' },

    { type: 'separator', label: t('Riproduzione') },
    { key: 'autoplay', label: t('Riproduzione automatica'), type: 'toggle' },
    { key: 'muted', label: t('Silenziato'), type: 'toggle' },
    { key: 'loop', label: t('Ripeti'), type: 'toggle' },
    { key: 'controls', label: t('Mostra controlli'), type: 'toggle' },
    { key: 'start_time', label: t('Inizio (secondi)'), type: 'number', min: 0, step: 1 },
    { key: 'end_time', label: t('Fine (secondi)'), type: 'number', min: 0, step: 1 },
    // Facciata e modo privacy sono di YouTube e Vimeo: con un file non fanno niente.
    { key: 'facade', label: t('Carica il video al clic'), type: 'toggle', show: (s) => !isFile(s),
      description: t('Al posto del video c’è la sua copertina: YouTube o Vimeo si caricano solo quando il visitatore la clicca. La pagina è più veloce e, con il banner dei cookie, il clic vale come consenso a quel servizio. La copertina è l’Immagine poster o, se manca, quella del video copiata sul sito.') },
    { key: 'show_play_icon', label: t('Mostra icona play'), type: 'toggle', show: playDisegnato },

    { type: 'separator', label: t('Privacy'), show: (s) => !isFile(s) },
    { key: 'privacy_mode', label: t('Modo privacy (no-cookie)'), type: 'toggle' },
  ],

  // ─── STILE ─────────────────────────────────────────────────
  styleFields: [
    { type: 'separator', label: t('Preset stilistico') },
    { key: 'preset', label: t('Stile'), type: 'select', options: [
      { value: 'modern-clean', label: t('Modern Clean') },
      { value: 'minimal-frame', label: t('Minimal Frame') },
      { value: 'cinema-wide', label: t('Cinema Wide') },
      { value: 'magazine-bold', label: t('Magazine Bold') },
      { value: 'centered-large', label: t('Centered Large') },
      { value: 'glass-frame', label: t('Glass Frame') },
      { value: 'neon-glow', label: t('Neon Glow') },
      { value: 'brutalist-block', label: t('Brutalist Block') },
      { value: 'gradient-border', label: t('Gradient Border') },
      { value: 'sticker-tape', label: t('Sticker Tape') },
      { value: 'retro-vhs', label: t('Retro VHS') },
      { value: 'tilt-3d', label: t('3D Tilt') },
      { value: 'custom', label: t('Personalizzato') },
    ]},
    { key: 'typography_preset', label: t('Stile tipografico'), type: 'select', optionsSource: 'globalTypography' },

    { type: 'separator', label: t('Dimensioni') },
    { key: 'display_mode', label: t('Visualizzazione'), type: 'select', options: [
      { value: '21:9', label: t('21:9 (cinema)') },
      { value: '16:9', label: '16:9' },
      { value: '3:2', label: '3:2' },
      { value: '4:3', label: '4:3' },
      { value: '1:1', label: '1:1' },
      { value: '4:5', label: '4:5' },
      { value: '9:16', label: t('9:16 (verticale)') },
      { value: 'cover', label: t('Cover (altezza fissa)') },
    ]},
    { key: 'cover_height', label: t('Altezza'), type: 'range', min: 100, max: 1200, step: 10,
      condition: { field: 'display_mode', op: 'eq', value: 'cover' } },
    { key: 'object_position', label: t('Punto focale'), type: 'object-position', reveal: true,
      contextKeys: { src: 'poster_image', ratio: 'display_mode', fit: 'cover' } },
    withHover({ key: 'border_radius', label: t('Raggio'), type: 'border-radius' }),

    ...textEffectsFields([
      { value: 'overlay_text', label: t('Solo Testo overlay') },
      { value: 'caption', label: t('Solo Didascalia') },
      { value: 'all', label: t('Entrambi') },
    ]),

    { type: 'separator', label: t('Icona play — Aspetto'), show: (s) => playDisegnato(s) && s.show_play_icon !== false },
    { key: 'play_icon_size', label: t('Dimensione icona play'), type: 'range', min: 40, max: 160, step: 10 },
    { key: 'play_icon_color', label: t('Colore icona play'), type: 'color' },

    { type: 'separator', label: t('Overlay — Aspetto') },
    { key: 'overlay_color', label: t('Colore overlay'), type: 'color' },
    { key: 'overlay_opacity', label: t('Opacità overlay'), type: 'range', min: 0, max: 100, step: 5 },
    { type: 'typography', label: t('Testo sovrapposto'), responsiveKeys: [], keys: { size: 'overlay_text_size', weight: 'overlay_text_weight', color: 'overlay_text_color' }, sizeMin: 12, sizeMax: 120, condition: { field: 'overlay_text', op: 'notEmpty' } },
    { key: 'overlay_text_align', label: t('Allineamento testo'), type: 'select', options: [
      { value: 'left', label: t('Sinistra') },
      { value: 'center', label: t('Centro') },
      { value: 'right', label: t('Destra') },
    ], condition: { field: 'overlay_text', op: 'notEmpty' } },
    { key: 'overlay_text_valign', label: t('Posizione verticale'), type: 'select', options: [
      { value: 'top', label: t('In alto') },
      { value: 'center', label: t('Al centro') },
      { value: 'bottom', label: t('In basso') },
    ], condition: { field: 'overlay_text', op: 'notEmpty' } },

    ...shadowField,
    ...borderFields(),
  ],
};
