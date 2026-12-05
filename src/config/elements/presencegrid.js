import { borderFields, borderDefault, borderHoverDefault, borderEffectDefaults, withHover } from './_shared';
import { t } from '@/i18n';

/**
 * Tile PresenceGrid — griglia membri con stato online live (famiglia E · bucket C).
 * Riferimento: handoff-tile-speciali/temi/60-tema-community-gamer.html (#wall).
 *
 *   fields[]      → source (manual/query/endpoint), members[] (repeater: name+avatar+role+online),
 *                   pollInterval, endpoint_url, show_ranks, ticker (show+text), columns (responsive)
 *   styleFields[] → preset, card bg/colore, pallino online/offline + colori, avatar dimensione/forma,
 *                   tipografia (nome/ruolo), raggio card + hover, ticker aspetto, bordi
 *
 * Contratto §2:
 * - tutto parametrico (zero hardcode); colori via token / color picker
 * - SSR: la griglia è renderizzata server-side già visibile; il JS arricchisce (poll/flip)
 * - lo stato online è comunicato ANCHE a testo ("Online"/"Offline") → a11y, non solo col pallino
 * - chiavi salvate additive
 */
export default {
  type: 'presencegrid',
  name: t('Griglia Presenze'),
  icon: 'dashicons-groups',
  category: 'dynamic',
  defaults: {
    typography_preset: '',
    preset: 'custom',
    bg: { type: 'none' },

    // ── Origine dati ──
    source: 'manual',
    endpoint_url: '',
    poll_interval: 4000,

    members: [
      { id: 'pg-1', name: 'KiraByte',   avatar: '', role: 'Diamante', online: true,  color: '' },
      { id: 'pg-2', name: 'nott2late',  avatar: '', role: 'Platino',  online: true,  color: '' },
      { id: 'pg-3', name: 'pixelmom',   avatar: '', role: 'Oro',      online: true,  color: '' },
      { id: 'pg-4', name: 'grumpyTank', avatar: '', role: 'Argento',  online: false, color: '' },
      { id: 'pg-5', name: 'luna404',    avatar: '', role: 'Maestro',  online: true,  color: '' },
      { id: 'pg-6', name: 'frostbyte',  avatar: '', role: 'Bronzo',   online: false, color: '' },
      { id: 'pg-7', name: 'wasd_',      avatar: '', role: 'Oro',      online: true,  color: '' },
      { id: 'pg-8', name: 'glhf',       avatar: '', role: 'Platino',  online: true,  color: '' },
    ],

    // ── Layout ──
    columns: 6,
    columns_tablet: 4,
    columns_mobile: 2,
    gap: 14,

    show_ranks: true,

    // ── Etichette stato (testuali, a11y) ──
    online_label: 'Online',
    offline_label: 'Offline',

    // Davanti al nome (stile nickname); stesso default del PHP.
    name_prefix: '@',

    // ── Ticker attività (opzionale) ──
    show_ticker: false,
    ticker_text: '@KiraByte ha sbloccato Diamante I · torneo FIFA Cup domenica 21:00 · @pixelmom ha vinto MVP · nuovo record clan: +18.000 XP',
    ticker_speed: 26,
    ticker_bg: '',
    ticker_color: '',

    // ── Aspetto card ──
    card_bg: '',
    card_color: '',
    role_color: '',
    avatar_size: 54,
    avatar_shape: 'circle',
    online_color: '',
    offline_color: '',
    dot_size: 13,

    name_size: 14,
    name_weight: '600',
    role_size: 10,

    card_radius: { tl: 14, tr: 14, br: 14, bl: 14, linked: true },
    card_radius_hover: null,
    card_radius_hover_duration: 300,

    card_hover_effect: 'lift',

    border: { ...borderDefault },
    border_hover: { ...borderHoverDefault },
    border_hover_duration: 300,
    ...borderEffectDefaults,
  },

  // Come nasce dalla palette: la squadra di un'attività qualunque con chi è disponibile adesso, sei
  // card chiare con l'iniziale nel cerchio, il reparto sotto il nome e lo stato scritto oltre che col
  // pallino. Ruolo e stato «assente» in testo tenue (di serie usavano il colore delle superfici e su
  // fondo chiaro non si leggevano).
  partenza: {
    members: [
      { id: 'pg-1', name: 'Giulia', avatar: '', role: t('Assistenza clienti'), online: true, color: '' },
      { id: 'pg-2', name: 'Marco', avatar: '', role: t('Commerciale'), online: true, color: '' },
      { id: 'pg-3', name: 'Sara', avatar: '', role: t('Amministrazione'), online: false, color: '' },
      { id: 'pg-4', name: 'Luca', avatar: '', role: t('Supporto tecnico'), online: true, color: '' },
      { id: 'pg-5', name: 'Elena', avatar: '', role: t('Progettazione'), online: true, color: '' },
      { id: 'pg-6', name: 'Paolo', avatar: '', role: t('Logistica'), online: false, color: '' },
    ],
    columns_tablet: 3,
    // Nomi di persona, non nickname: niente «@» davanti.
    name_prefix: '',
    online_label: t('Disponibile'),
    offline_label: t('Assente'),
    // Vuoto = la superficie del tema (il PHP), che segue il tema come il testo: col «light» fisso, in un tema scuro
    // le schede restavano bianche con i nomi nel colore chiaro del testo, illeggibili (5/12/2026).
    card_bg: '',
    card_color: 'var(--olo-color-text)',
    role_color: 'var(--olo-color-text-muted)',
    offline_color: 'var(--olo-color-text-muted)',
    name_size: 15,
    role_size: 12,
  },

  // ═══ CONTENUTO ═══════════════════════════════════════════════
  fields: [
    { type: 'separator', label: t('Origine dati') },
    { key: 'source', label: t('Sorgente'), type: 'select', options: [
      { value: 'manual',   label: t('Manuale (elenco sotto)') },
      { value: 'query',    label: t('Query utenti del sito') },
      { value: 'endpoint', label: t('Endpoint REST (poll live)') },
    ], description: t('Manuale = elenco curato qui sotto. Query/Endpoint aggiornano lo stato in tempo reale; se non rispondono, resta lo stato demo qui sotto.') },
    { key: 'endpoint_url', label: t('URL endpoint'), type: 'text',
      placeholder: t('es. /wp-json/olobuild/v1/presence'),
      description: t('Deve restituire JSON: array di { name, avatar, role, online } o { members: [...] }.'),
      condition: { field: 'source', op: 'eq', value: 'endpoint' } },
    { key: 'poll_interval', label: t('Intervallo aggiornamento'), type: 'range', min: 2000, max: 60000, step: 1000,
      description: t('Ogni quanto ricontrollare lo stato. Debounced; si ferma fuori dal viewport.'),
      condition: { field: 'source', op: 'in', value: ['query', 'endpoint'] } },

    { type: 'separator', label: t('Membri') },
    { key: 'members', label: t('Membri'), type: 'content-items',
      itemLabel: t('Membro'),
      defaults: { name: t('Nuovo membro'), avatar: '', role: '', online: true, color: '' },
      newItemDefaults: { name: t('Nuovo membro'), avatar: '', role: '', online: true, color: '' },
      itemFields: [
        { key: 'name',   label: t('Nome / username'), type: 'text' },
        { key: 'avatar', label: t('Avatar'), type: 'image' },
        { key: 'role',   label: t('Ruolo / rango (opzionale)'), type: 'text', placeholder: t('es. Diamante') },
        { key: 'online', label: t('Online'), type: 'toggle' },
      ],
      description: t('Usato come elenco (sorgente Manuale) oppure come stato demo/placeholder quando query/endpoint non rispondono.'),
    },
    { key: 'name_prefix', label: t('Prefisso nome'), type: 'text', placeholder: '@',
      description: t('Scritto davanti a ogni nome: «@» per i nickname di una community, vuoto per i nomi di persona.') },

    { type: 'separator', label: t('Stato (testo accessibile)') },
    { key: 'online_label',  label: t('Etichetta "online"'),  type: 'text',
      description: t('Lo stato è comunicato anche a parole, non solo col colore del pallino.') },
    { key: 'offline_label', label: t('Etichetta "offline"'), type: 'text' },

    { type: 'separator', label: t('Layout') },
    { key: 'show_ranks', label: t('Mostra ruolo / rango'), type: 'toggle' },

    { type: 'separator', label: t('Ticker attività (opzionale)') },
    { key: 'show_ticker', label: t('Mostra ticker sopra la griglia'), type: 'toggle' },
    { key: 'ticker_text', label: t('Testo ticker'), type: 'textarea',
      condition: { field: 'show_ticker', op: 'eq', value: true } },
    { key: 'ticker_speed', label: t('Durata ciclo ticker'), type: 'range', min: 8, max: 80, step: 2,
      condition: { field: 'show_ticker', op: 'eq', value: true } },
  ],

  // ═══ STILE ════════════════════════════════════════════════════
  styleFields: [
    { type: 'separator', label: t('Preset stilistico') },
    { key: 'preset', label: t('Stile'), type: 'select', options: [
      { value: 'modern-clean',    label: t('Modern Clean') },
      { value: 'minimal-mono',    label: t('Minimal Mono') },
      { value: 'magazine-bold',   label: t('Magazine Bold') },
      { value: 'editorial-serif', label: t('Editorial Serif') },
      { value: 'compact-inline',  label: t('Compact Inline') },
      { value: 'glass-frosted',   label: t('Glass Frosted') },
      { value: 'neon-glow',       label: t('Neon Glow') },
      { value: 'brutalist-stamp', label: t('Brutalist Stamp') },
      { value: 'gradient-aurora', label: t('Gradient Aurora') },
      { value: 'sticker-fun',     label: t('Sticker Fun') },
      { value: 'retro-terminal',  label: t('Retro Terminal') },
      { value: 'tilt-3d',         label: t('3D Tilt') },
      { value: 'custom',          label: t('Personalizzato') },
    ] },

    { type: 'separator', label: t('Card') },
    { key: 'card_bg',    label: t('Sfondo card'),  type: 'color' },
    withHover({ key: 'card_radius', label: t('Raggio card'), type: 'border-radius' },
      { hoverKey: 'card_radius_hover', hoverDurationKey: 'card_radius_hover_duration' }),
    { key: 'card_hover_effect', label: t('Effetto hover card'), type: 'select', options: [
      { value: 'none',  label: t('Nessuno') },
      { value: 'lift',  label: t('Sollevamento') },
      { value: 'scale', label: t('Scala') },
      { value: 'glow',  label: t('Bagliore bordo') },
    ]},

    { type: 'separator', label: t('Avatar') },
    { key: 'avatar_size', label: t('Dimensione avatar'), type: 'range', min: 32, max: 96, step: 2 },
    { key: 'avatar_shape', label: t('Forma avatar'), type: 'select', options: [
      { value: 'circle',  label: t('Cerchio') },
      { value: 'rounded', label: t('Angoli arrotondati') },
      { value: 'square',  label: t('Quadrato') },
    ]},

    { type: 'separator', label: t('Pallino stato') },
    { key: 'online_color',  label: t('Colore online'),  type: 'color' },
    { key: 'offline_color', label: t('Colore offline'), type: 'color' },
    { key: 'dot_size', label: t('Dimensione pallino'), type: 'range', min: 6, max: 22, step: 1 },

    // Un controllo per elemento di testo: dimensione, peso e colore del nome
    // stanno insieme (i colori arrivavano dalla sezione «Card»). Chiavi invariate.
    { type: 'separator', label: t('Tipografia') },
    { key: 'typography_preset', label: t('Stile tipografico'), type: 'select', optionsSource: 'globalTypography' },
    { type: 'typography', label: t('Nome'), responsiveKeys: [],
      keys: { size: 'name_size', weight: 'name_weight', color: 'card_color' },
      sizeMin: 10, sizeMax: 24 },
    { type: 'typography', label: t('Ruolo'), responsiveKeys: [],
      keys: { size: 'role_size', color: 'role_color' },
      sizeMin: 8, sizeMax: 16 },

    { type: 'separator', label: t('Ticker — Aspetto'),
      condition: { field: 'show_ticker', op: 'eq', value: true } },
    { key: 'ticker_bg', label: t('Sfondo ticker'), type: 'color',
      condition: { field: 'show_ticker', op: 'eq', value: true } },
    { key: 'ticker_color', label: t('Colore testo ticker'), type: 'color',
      condition: { field: 'show_ticker', op: 'eq', value: true } },

    ...borderFields(),
    { type: 'separator', label: t('Membri') },
    { key: 'members', type: 'content-items', label: t('Membri'), itemLabel: t('Membro'), etichettaDa: 'name', miniaturaDa: 'avatar', itemFields: [
        { key: 'color',  label: t('Colore avatar (override)'), type: 'color' },
    ] },
    { type: 'separator', label: t('Disposizione') },
    { key: 'columns', label: t('Colonne'), type: 'range', min: 1, max: 10, step: 1, responsive: true },
    { key: 'columns_tablet', label: t('Colonne (tablet)'), type: 'range', min: 1, max: 8, step: 1 },
    { key: 'columns_mobile', label: t('Colonne (mobile)'), type: 'range', min: 1, max: 6, step: 1 },
    { key: 'gap', label: t('Gap card'), type: 'range', min: 0, max: 40, step: 2 },
  ],
};
