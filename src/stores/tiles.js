import { defineStore } from 'pinia';
import { TEMPLATES_MAP } from '../config/gridTemplates.js';
import {
  generateId, createSection, createRow, createColumn, createInnerColumn,
  CONTAINER_TYPES, migrateLegacyContent, isLegacyFormat, deepCloneWithNewIds,
  findNodeById, findAncestorPath, findParentAndIndex, findNodeWithChildrenArray,
  normalizeNodes, countNodes, posizioneIncolla, liberaPostoGriglia,
} from './treeUtils.js';
import { migrateTreeBackgrounds, chiaviVecchieDaSvuotare } from '@/utils/bgMigrate';
import { migraTorciaBlendText } from '@/utils/torciaMigra';
import { migraImpostazioni } from '@/utils/migraImpostazioni';
import { getElementDef } from '@/config/elementRegistry';
import { incollaImpostazioni } from '@/utils/incollaStile';
import { PALETTE_CATEGORIES, STRUCTURE_CATEGORY, paletteCategoryOf } from '@/config/paletteCategories';

const oloData = window.oloData || {};

// «Copia stile» vale fra le schede del browser: la copia sta in localStorage (stessa
// origine = stesso sito), e ogni scheda la legge all'avvio e quando un'altra la cambia.
// Prima la scheda la teneva solo in memoria: nell'altra «Incolla stile» restava grigio
// (il menu guarda clipboardStyle) e, con una copia vecchia in memoria, incollava quella.
const CHIAVE_COPIA_STILE = 'olo_clipboard_style';
function leggiCopiaStile() {
  try {
    const s = localStorage.getItem(CHIAVE_COPIA_STILE);
    const v = s ? JSON.parse(s) : null;
    return v && typeof v === 'object' ? v : null;
  } catch (e) {
    return null;
  }
}

// Dati del master di un widget globale: la tile senza id, figli e global_id.
function datiMaster(tile) {
  const dati = JSON.parse(JSON.stringify(tile));
  delete dati.id;
  delete dati.children;
  delete dati.global_id;
  return dati;
}

// Le quattro misure della «Larghezza responsive» di una colonna: width_<m> nelle
// righe Flex, grid_width_<m> nelle righe a griglia (column.js).
const LARGHEZZE_MISURE = ['default', 'small', 'medium', 'large'];

// Preparazione del caricamento di una pagina, UNICA per chi porta nodi da fuori
// (template aperto, header, footer, blocchi della libreria): il contenuto legacy si
// avvolge in sezioni, i {} che json_decode del PHP rende [] tornano oggetti coi
// default del config (normalizeNodes), i campi sfondo legacy si uniscono in media_bg e la
// torcia della Blend Text passa negli Effetti mouse (torciaMigra).
function preparaContenuto(content) {
  const nodi = isLegacyFormat(content) ? migrateLegacyContent(content) : (content || []);
  normalizeNodes(nodi);
  migrateTreeBackgrounds(nodi);
  migraTorciaBlendText(nodi);
  migraImpostazioni(nodi);
  return nodi;
}

// Re-export tree utilities so existing imports from tiles.js keep working
export { generateId, createSection, createRow, createColumn, createInnerColumn, CONTAINER_TYPES, migrateLegacyContent, isLegacyFormat, deepCloneWithNewIds };

export const useTilesStore = defineStore('tiles', {
  state: () => ({
    registeredTiles: [],
    canvasTiles: [],    // Array of Section nodes (tree root) — body zone
    headerTiles: [],    // Array of Section nodes — header zone (unified editing)
    footerTiles: [],    // Array of Section nodes — footer zone (unified editing)
    clipboardTile: null,   // Deep-cloned tile for copy/paste
    clipboardStyle: leggiCopiaStile(),  // Copia di «Copia stile», condivisa fra le schede (localStorage)
    globalWidgets: [],     // Global widgets from DB
    tilesVersion: 0,       // Incremented on structural changes — watchers use this instead of deep watch
    _tileIndex: new Map(), // id → node index for O(1) lookups
  }),

  getters: {
    // Tile proponibili nella palette: esclude le tile ritirate (`hidden: true` nel
    // config JS — unificazione hero Fase 2, OLOX, …). `registeredTiles` resta COMPLETO
    // di proposito: StructureTree/InspectorField/DnD lo usano per risolvere le tile
    // dei template esistenti, che devono continuare a funzionare.
    paletteTiles(state) {
      return state.registeredTiles.filter((t) => {
        const def = getElementDef(t.type);
        // `t.hidden`: ritirata dal PHP (Olobuild_Tile_Base::$hidden), per le tile senza config JS
        return !(def && def.hidden) && !t.hidden;
      });
    },

    // Tile della palette per categoria, nell'ordine di PALETTE_CATEGORIES: la fonte del
    // rail della sidebar e del pannello Inserisci. Una categoria fuori elenco finisce in
    // «Altro» (paletteCategoryOf), così nessuna tile resta irraggiungibile.
    tilesByCategory() {
      const perCategoria = {};
      for (const tile of this.paletteTiles) {
        if (tile.category === STRUCTURE_CATEGORY) continue;
        const cat = paletteCategoryOf(tile.category);
        (perCategoria[cat] = perCategoria[cat] || []).push(tile);
      }
      const groups = {};
      for (const { key } of PALETTE_CATEGORIES) {
        if (perCategoria[key]) groups[key] = perCategoria[key];
      }
      return groups;
    },

    getTileById(state) {
      return (id) => {
        // Fast path: O(1) lookup from index
        if (state._tileIndex.has(id)) {
          const cached = state._tileIndex.get(id);
          // Verify node is still valid (id matches)
          if (cached && cached.id === id) return cached;
        }
        // Slow path: tree traversal + cache result
        const node = findNodeById(state.canvasTiles, id)
          || findNodeById(state.headerTiles, id)
          || findNodeById(state.footerTiles, id);
        if (node) state._tileIndex.set(id, node);
        return node;
      };
    },

    totalElementCount(state) {
      return countNodes(state.canvasTiles)
        + countNodes(state.headerTiles)
        + countNodes(state.footerTiles);
    },
  },

  actions: {
    findSectionIndexForTile(tileId) {
      for (let i = 0; i < this.canvasTiles.length; i++) {
        if (findNodeById([this.canvasTiles[i]], tileId)) return i;
      }
      return -1;
    },

    async fetchRegisteredTiles() {
      try {
        const res = await fetch(`${oloData.restUrl}tiles`, {
          headers: { 'X-WP-Nonce': oloData.nonce },
        });
        if (!res.ok) throw new Error('Failed to fetch tiles');
        this.registeredTiles = await res.json();
      } catch (err) {
        console.error('fetchRegisteredTiles error:', err);
        this.registeredTiles = [
          // Tile struttura (non mostrate nella sidebar)
          { type: 'section', name: 'Sezione', icon: 'dashicons-align-center', category: 'structure', defaults: { style: 'default', width: 'default', padding: 'default' } },
          { type: 'column', name: 'Colonna', icon: 'dashicons-editor-insertmore', category: 'structure', defaults: { width_default: '', width_small: '', width_medium: '', width_large: '' } },
          // Tile layout
          { type: 'hero', name: 'Hero', icon: 'dashicons-cover-image', category: 'layout', defaults: { title: 'Benvenuto nel nostro sito', subtitle: 'Scopri qualcosa di straordinario', background_color: '#6366F1', text_color: '#FFFFFF', cta_text: 'Inizia ora', cta_url: '#' } },
          { type: 'row', name: 'Riga / Colonne', icon: 'dashicons-columns', category: 'layout', defaults: { layout: '50-50', gap: '16', column_gap: 'default', vertical_align: 'stretch', stack_mobile: true } },
          { type: 'inner-columns', name: 'Colonne interne', icon: 'dashicons-table-col-after', category: 'layout', defaults: { layout: '50-50', gap: '16', vertical_align: 'stretch', stack_mobile: true } },
          { type: 'spacer', name: 'Spaziatore', icon: 'dashicons-arrows-alt', category: 'essential', defaults: { height: '60', show_divider: false, divider_color: '', divider_width: '100', divider_thickness: '1' } },
          { type: 'divider', name: 'Divisore', icon: 'dashicons-minus', category: 'essential', defaults: { style: 'solid', width: '100', thickness: '1', color: '', alignment: 'center', text: '', text_color: '', icon_emoji: '' } },
          // Tile essenziale
          { type: 'content', name: 'Contenuto', icon: 'dashicons-text-page', category: 'essential', defaults: { heading: 'Titolo sezione', text: 'Aggiungi il tuo contenuto qui.', image: '' } },
          { type: 'button', name: 'Pulsante', icon: 'dashicons-button', category: 'essential', defaults: { text: 'Clicca qui', url: '#', target: '_self', alignment: 'center', bg_color: '', text_color: '#FFFFFF', border_radius: '6', padding_x: '32', padding_y: '14', font_size: '16', full_width: false } },
          { type: 'headline', name: 'Titolo', icon: 'dashicons-heading', category: 'essential', defaults: { heading: 'Titolo sezione', subtitle: 'Un breve sottotitolo va qui', tag: 'h2', alignment: 'center', decoration: 'line', decoration_color: '', heading_color: '', subtitle_color: '', heading_size: 'lg' } },
          { type: 'testimonial', name: 'Testimonianza', icon: 'dashicons-format-quote', category: 'marketing', defaults: { quote: 'Un prodotto fantastico!', author_name: 'Mario Rossi', author_role: 'CEO', avatar: '', rating: '5', bg_color: '', text_color: '' } },
          { type: 'pricing', name: 'Listino prezzi', icon: 'dashicons-money-alt', category: 'marketing', defaults: { plan_name: 'Piano Pro', price: '29', period: '/mese', features: 'Progetti illimitati\n10 GB di spazio', cta_text: 'Inizia ora', cta_url: '#', is_popular: false, bg_color: '', accent_color: '', text_color: '' } },
          { type: 'counter', name: 'Contatore', icon: 'dashicons-performance', category: 'marketing', defaults: { number: '1250', label: 'Clienti soddisfatti', prefix: '', suffix: '+', icon_emoji: 'bolt', text_color: '' } },
          { type: 'iconbox', name: 'Riquadro icona', icon: 'dashicons-star-filled', category: 'marketing', defaults: { icon_emoji: 'star', title: 'Titolo funzionalità', description: 'Una breve descrizione.', link_url: '', link_text: 'Scopri di più', alignment: 'center', text_color: '' } },
          { type: 'alert', name: 'Avviso', icon: 'dashicons-warning', category: 'text', defaults: { alert_type: 'info', title: 'Attenzione!', message: 'Questo è un avviso informativo.', show_icon: true } },
          { type: 'team', name: 'Membro team', icon: 'dashicons-businessperson', category: 'marketing', defaults: { photo: '', name: 'Maria Bianchi', role: 'Lead Designer', bio: 'Appassionata di UX e design.', link_url: '', bg_color: '', text_color: '' } },
          { type: 'accordion', name: 'Fisarmonica', icon: 'dashicons-list-view', category: 'interactive', defaults: { panels: [ { id: 'p-1', title: 'Cos\'è Olobuild?', content: 'Un potente page builder.' }, { id: 'p-2', title: 'Come funziona?', content: 'Trascina e rilascia le tile.' } ], toggle_mode: false, default_open: 'first', icon_position: 'right', icon_style: 'chevron', animate_icon: true, animation_speed: '300', header_bg: '', header_bg_active: '', header_text_color: '', content_bg: '', border_color: '', text_color: '', gap: '0', border_radius: '8', faq_schema: false, separator_style: 'border' } },
          { type: 'tabs', name: 'Schede', icon: 'dashicons-category', category: 'interactive', defaults: { tabs_data: 'Scheda 1\nContenuto della prima scheda.\n---\nScheda 2\nContenuto della seconda scheda.', accent_color: '', text_color: '' } },
          { type: 'social', name: 'Link social', icon: 'dashicons-share', category: 'marketing', defaults: { links: 'facebook|https://facebook.com\ntwitter|https://twitter.com', size: '32', alignment: 'center', gap: '12' } },
          { type: 'countdown', name: 'Conto alla rovescia', icon: 'dashicons-clock', category: 'marketing', defaults: { target_date: '2026-12-31T23:59', show_days: true, show_hours: true, show_minutes: true, show_seconds: true, expired_message: 'L\'evento è iniziato!', label_days: 'Giorni', label_hours: 'Ore', label_minutes: 'Minuti', label_seconds: 'Secondi', separator: ':', bg_color: '', text_color: '', accent_color: '' } },
          { type: 'html', name: 'HTML / Codice', icon: 'dashicons-editor-code', category: 'text', defaults: { html_content: '<div style="padding:20px;text-align:center;color:#9CA3AF;">HTML personalizzato</div>', sandbox: false } },
          { type: 'list', name: 'Lista', icon: 'dashicons-editor-ul', category: 'text', defaults: { items: 'check|Funzionalità uno\ncheck|Funzionalità due\ncheck|Funzionalità tre', icon_default: 'check', icon_color: '', text_color: '', spacing: '12', icon_size: '18' } },
          { type: 'table', name: 'Tabella', icon: 'dashicons-editor-table', category: 'text', defaults: { table_data: 'Funzionalità|Base|Pro\nSpazio|5 GB|50 GB\nUtenti|1|10', striped: true, bordered: true, hover_effect: true, header_bg: '', header_text_color: '', text_color: '', border_color: '' } },
          { type: 'progress', name: 'Barra progresso', icon: 'dashicons-chart-bar', category: 'marketing', defaults: { bars: 'HTML|90\nJavaScript|80\nVue.js|75', bar_color: '', bar_bg: '', text_color: '', height: '20', show_percentage: true, animated: true, border_radius: '10' } },
          { type: 'desclist', name: 'Lista descrittiva', icon: 'dashicons-editor-justify', category: 'text', defaults: { items: 'Framework|Vue.js 3\nLinguaggio|PHP 7.4+', layout: 'stacked', term_color: '', definition_color: '', separator: true, border_color: '' } },
          // Tile essenziale (media)
          { type: 'image', name: 'Immagine', icon: 'dashicons-format-image', category: 'essential', defaults: { image_url: '', alt_text: '', caption: '', link_url: '', link_target: '_self', object_fit: 'cover', height: '300px' } },
          { type: 'video', name: 'Video', icon: 'dashicons-video-alt3', category: 'essential', defaults: { video_url: '', aspect_ratio: '16:9', autoplay: false, muted: false, caption: '' } },
          { type: 'gallery', name: 'Galleria', icon: 'dashicons-format-gallery', category: 'media', defaults: { images: [], columns: '3', gap: '8', img_height: '200px', object_fit: 'cover' } },
          { type: 'map', name: 'Mappa', icon: 'dashicons-location', category: 'media', defaults: { address: 'Roma, Italia', zoom: '13', height: '350' } },
          { type: 'slideshow', name: 'Slideshow', icon: 'dashicons-slides', category: 'media', defaults: { slides: [ { id: 's-1', image: '', title: 'Slide uno', subtitle: 'Prima slide', link: '' } ], autoplay: true, autoplay_speed: '5000', show_arrows: true, show_dots: true, slide_height: '400', overlay_color: '#000000', text_color: '#FFFFFF', transition: 'slide' } },
          { type: 'overlay', name: 'Overlay', icon: 'dashicons-format-image', category: 'media', defaults: { image_url: '', title: 'Titolo progetto', description: 'Descrizione.', link_url: '', link_target: '_self', overlay_color: '#000000', text_color: '#FFFFFF', hover_effect: 'fade', overlay_opacity: '70', border_radius: '8', height: '300' } },
        ];
      }
    },

    /**
     * Set canvas tiles, auto-migrating legacy format
     */
    setCanvasTiles(content) {
      if (isLegacyFormat(content)) {
        console.log('[OlobuilderBuilder] Migrating legacy content to tree format');
      }
      // Fix PHP json_decode round-trip: {} → [] → Array (named props lost in JSON.stringify)
      this.canvasTiles = preparaContenuto(content);
    },

    /**
     * Set header tiles for unified editing
     */
    setHeaderTiles(content) {
      this.headerTiles = preparaContenuto(content);
    },

    /**
     * Set footer tiles for unified editing
     */
    setFooterTiles(content) {
      this.footerTiles = preparaContenuto(content);
    },

    /**
     * Inserisce nodi venuti da fuori (i blocchi della libreria) nella zona e alla
     * posizione date, come se arrivassero col caricamento della pagina: copia con id
     * nuovi, la stessa preparazione di setCanvasTiles e, come al caricamento, i widget
     * globali riallineati al master (un'istanza vecchia salvata in un template
     * personale lo riscriverebbe al primo salvataggio). replace = sostituisce tutta la
     * zona. L'indice si limita alla lunghezza dell'array letto ORA (assente = in fondo).
     * Restituisce i nodi inseriti.
     */
    inserisciContenuto(content, { zone = 'body', index, replace = false } = {}) {
      const copie = (Array.isArray(content) ? content : [])
        .filter((n) => n && typeof n === 'object')
        .map((n) => deepCloneWithNewIds(n));
      const nodi = preparaContenuto(copie);
      // Niente da inserire: la zona resta com'è (anche con replace).
      if (!nodi.length) return nodi;
      this.syncGlobalWidgetsOnLoad([nodi]);
      const arr = this.getZoneTiles(zone);
      if (replace) {
        arr.splice(0, arr.length, ...nodi);
      } else {
        const i = Number.isInteger(index) ? Math.min(Math.max(index, 0), arr.length) : arr.length;
        arr.splice(i, 0, ...nodi);
      }
      // Anche per svuotare la cache degli indici: dopo «Sostituisci» getTileById non
      // deve più trovare i nodi staccati (l'inspector resterebbe su una tile sparita).
      this._bumpVersion();
      return nodi;
    },

    /**
     * Determine which zone a tile belongs to
     * Returns 'header' | 'body' | 'footer' | null
     */
    getZoneForTile(tileId) {
      if (findNodeById(this.headerTiles, tileId)) return 'header';
      if (findNodeById(this.canvasTiles, tileId)) return 'body';
      if (findNodeById(this.footerTiles, tileId)) return 'footer';
      return null;
    },

    /**
     * Get the ancestor path from root to a tile.
     * Returns array of { id, type, label } objects.
     */
    getAncestorPath(tileId) {
      if (!tileId) return [];
      const path = findAncestorPath(this.headerTiles, tileId)
        || findAncestorPath(this.canvasTiles, tileId)
        || findAncestorPath(this.footerTiles, tileId);
      return path || [];
    },

    /**
     * Get the root tiles array for a given zone
     */
    getZoneTiles(zone) {
      if (zone === 'header') return this.headerTiles;
      if (zone === 'footer') return this.footerTiles;
      return this.canvasTiles;
    },

    // Invalidate tile index and bump version counter (call after structural changes)
    _bumpVersion() {
      this._tileIndex.clear();
      this.tilesVersion++;
    },

    // === CRUD Operations (tree-aware) ===

    addTile(tile) {
      this.canvasTiles.push(tile);
      this._bumpVersion();
    },

    /**
     * Add a child to a parent node's children array
     */
    addChild(parentId, child, index) {
      const parent = this.getTileById(parentId);
      if (!parent) return;
      if (!Array.isArray(parent.children)) parent.children = [];
      if (typeof index === 'number') {
        parent.children.splice(index, 0, child);
      } else {
        parent.children.push(child);
      }
      this._bumpVersion();
    },

    /**
     * Remove tile from anywhere in the tree (searches all zones).
     * Se il nodo rimosso è un ELEMENTO foglia, pota anche gli involucri
     * auto-generati rimasti vuoti (Colonna > Riga > Sezione del drop auto-wrap):
     * senza questo, eliminare l'unica tile di una sezione lasciava un guscio
     * che nel frontend rende una striscia vuota con padding.
     */
    removeTile(tileId) {
      const roots = [this.canvasTiles, this.headerTiles, this.footerTiles];
      for (const root of roots) {
        const result = findParentAndIndex(root, tileId);
        if (!result) continue;

        const removed = result.parent[result.index];
        // Path PRIMA della rimozione: [.. section, row, column, element]
        const path = findAncestorPath(root, tileId) || [];
        result.parent.splice(result.index, 1);

        // Prune solo per eliminazioni di elementi foglia (caso auto-wrap): evita
        // di far sparire sezioni quando l'utente elimina di proposito una riga/sezione.
        const isLeaf = removed && !CONTAINER_TYPES.includes(removed.type);
        if (isLeaf && path.length >= 2) {
          // Risali dagli antenati più profondi; fermati appena uno è "significativo".
          for (let i = path.length - 2; i >= 0; i--) {
            const anc = path[i];
            if (!this._isPrunableEmpty(anc)) break;
            const r = findParentAndIndex(root, anc.id);
            if (!r) break;
            // Righe/colonne: rimuovi SOLO se figlio unico (firma dell'auto-wrap
            // Section>Row>Column). In un layout multi-colonna/multi-riga voluto,
            // una colonna/riga svuotata resta (verrà segnalata come vuota), così
            // non si stravolge la struttura sotto le mani dell'utente. Una sezione
            // vuota invece è un blocco indipendente: si rimuove sempre.
            if (anc.type !== 'section' && r.parent.length > 1) break;
            r.parent.splice(r.index, 1);
          }
        }

        this._bumpVersion();
        return;
      }
    },

    /**
     * True se il nodo è un contenitore SENZA contenuto vivo e senza aspetto
     * proprio (sfondo/colore) → può essere potato in sicurezza.
     * Ricorsivo: un contenitore i cui figli sono tutti a loro volta gusci vuoti
     * è esso stesso vuoto. Un elemento foglia non è mai un "guscio".
     */
    _isPrunableEmpty(node) {
      if (!node) return false;
      if (!CONTAINER_TYPES.includes(node.type)) return false;
      if (this._hasVisualContent(node)) return false;
      const kids = Array.isArray(node.children) ? node.children : [];
      return kids.every(k => this._isPrunableEmpty(k));
    },

    /**
     * True se il nodo ha un aspetto proprio da preservare (variante colore
     * sezione, sfondo su settings o style). Conservativo: nel dubbio, mantiene.
     */
    _hasVisualContent(node) {
      const s = node.settings || {};
      if (s.style && s.style !== 'default') return true;
      if (s.bg_type && s.bg_type !== 'none') return true;
      if (s.bg_color || s.bg_image_url || s.bg_gradient_from) return true;
      const st = (node.style && !Array.isArray(node.style)) ? node.style : {};
      if (st.bg_type && st.bg_type !== 'none') return true;
      if (st.bg_color || st.bg_image_url || st.bg_gradient_from) return true;
      return false;
    },

    /**
     * True se la sezione (o qualsiasi contenitore) non contiene alcun elemento
     * foglia — usato dal canvas per marcare le sezioni "vuote" che nel frontend
     * renderebbero uno spazio bianco.
     */
    isEmptyContainer(nodeId) {
      const node = this.getTileById(nodeId);
      if (!node) return false;
      const hasLeaf = (n) => {
        const kids = Array.isArray(n.children) ? n.children : [];
        for (const k of kids) {
          if (!CONTAINER_TYPES.includes(k.type)) return true;
          if (hasLeaf(k)) return true;
        }
        return false;
      };
      return !hasLeaf(node);
    },

    /**
     * Update tile settings (merges into tile.settings)
     */
    updateTile(tileId, settings) {
      const tile = this.getTileById(tileId);
      if (tile) {
        // Cambiando il pannello dello sfondo si svuotano le chiavi vecchie che aveva preso al caricamento
        // (bgMigrate): altrimenti il renderer le riusava come ripiego e l'immagine tolta ricompariva.
        const vuote = {};
        for (const k of chiaviVecchieDaSvuotare(tile.type, Object.keys(settings || {}))) {
          if (tile.settings && tile.settings[k]) vuote[k] = '';
        }
        tile.settings = { ...tile.settings, ...vuote, ...settings };
      }
    },

    // Fase 3 unificazione hero: sostituisce tipo+settings di una tile legacy col
    // canonico mappato (heroConvert). styleFill (es. bg del wrapper) viene applicato
    // SOLO se lo style attuale non ha già uno sfondo proprio.
    convertTileType(tileId, newType, newSettings, styleFill = null, advancedFill = null) {
      const tile = this.getTileById(tileId);
      if (!tile) return false;
      tile.type = newType;
      tile.settings = newSettings;
      // Avanzate portate dalla conversione (la Pennellata al cursore della vecchia hero Smear): si aggiungono a quelle
      // della tile, senza toglierne nessuna.
      if (advancedFill && typeof advancedFill === 'object') {
        const adv = (!tile.advanced || Array.isArray(tile.advanced)) ? {} : tile.advanced;
        tile.advanced = { ...adv, ...advancedFill };
      }
      if (styleFill && typeof styleFill === 'object') {
        const existing = (!tile.style || Array.isArray(tile.style)) ? {} : tile.style;
        const hasBg = existing.bg && existing.bg.type && existing.bg.type !== 'none';
        if (!hasBg) tile.style = { ...existing, ...styleFill };
      }
      this.tilesVersion++;
      return true;
    },

    /**
     * «Converti in Hero» di una hero firma che diventa più tile (2 nov 2026). La Hero prende il posto della tile; le
     * tile vere che la tile di prima disegnava al suo interno vanno accanto: `dopo` subito sotto nella stessa colonna
     * (Newsletter e Testo della Terminale), `sezionePrima` in una sezione sopra la sua (la testata della Masthead).
     * Lo sfondo: se la tile stava da sola nella sua sezione passa alla sezione e vale per tutte, se no lo prende
     * ogni tile nuova. La sezione nuova ha lo stesso sfondo e la stessa larghezza.
     */
    convertiHero(tileId, conv) {
      const dopo = conv.dopo || [];
      const sezionePrima = conv.sezionePrima || null;
      if (!dopo.length && !sezionePrima) {
        return this.convertTileType(tileId, conv.type, conv.settings, conv.styleBg, conv.advanced);
      }
      const tile = this.getTileById(tileId);
      if (!tile) return false;
      const radici = [this.canvasTiles, this.headerTiles, this.footerTiles];
      let percorso = null;
      let radice = null;
      for (const r of radici) {
        percorso = findAncestorPath(r, tileId);
        if (percorso) { radice = r; break; }
      }
      const posto = radice ? findParentAndIndex(radice, tileId) : null;
      if (!percorso || !posto) return false;
      const sezione = percorso.find((n) => n.type === 'section') || null;
      const stile = (!tile.style || Array.isArray(tile.style)) ? {} : tile.style;
      const proprio = stile.bg && stile.bg.type && stile.bg.type !== 'none' ? stile.bg : null;
      const sfondo = proprio || conv.styleBg?.bg || null;
      const foglie = (n) => (Array.isArray(n.children) ? n.children.reduce((t, c) => t + foglie(c), 0)
        : (CONTAINER_TYPES.includes(n.type) ? 0 : 1));
      const sezSf = sezione?.settings?.bg;
      const sezioneLibera = sezione && foglie(sezione) === 1 && !(sezSf && sezSf.type && sezSf.type !== 'none');

      tile.type = conv.type;
      tile.settings = conv.settings;
      if (conv.advanced) {
        const adv = (!tile.advanced || Array.isArray(tile.advanced)) ? {} : tile.advanced;
        tile.advanced = { ...adv, ...conv.advanced };
      }
      if (sfondo && sezioneLibera) {
        sezione.settings = { ...sezione.settings, bg: sfondo, bg_scope: 'section' };
        if (proprio) tile.style = { ...stile, bg: { type: 'none' } };
      } else if (sfondo && !proprio) {
        tile.style = { ...stile, bg: sfondo };
      }
      const nuove = dopo.map((n) => {
        const c = deepCloneWithNewIds(n);
        if (sfondo && !sezioneLibera) c.style = { ...(c.style || {}), bg: sfondo };
        return c;
      });
      posto.parent.splice(posto.index + 1, 0, ...nuove);
      if (sezionePrima && sezione) {
        const sopra = deepCloneWithNewIds(sezionePrima);
        sopra.settings = { ...sopra.settings, width: sezione.settings?.width || 'default' };
        if (sfondo) {
          sopra.settings.bg = sfondo;
          sopra.settings.bg_scope = 'section';
        }
        const dove = findParentAndIndex(radice, sezione.id);
        if (dove) dove.parent.splice(dove.index, 0, sopra);
      }
      this.tilesVersion++;
      return true;
    },

    updateTileStyle(tileId, styleProps) {
      const tile = this.getTileById(tileId);
      if (tile) {
        const existing = (!tile.style || Array.isArray(tile.style)) ? {} : tile.style;
        tile.style = { ...existing, ...styleProps };
      }
    },

    applyStylePreset(tileId, styleObj) {
      const tile = this.getTileById(tileId);
      if (!tile) return;
      const existing = (!tile.style || Array.isArray(tile.style)) ? {} : tile.style;
      const presetCopy = JSON.parse(JSON.stringify(styleObj || {}));
      tile.style = { ...existing, ...presetCopy };
    },

    updateTileAdvanced(tileId, advancedProps) {
      const tile = this.getTileById(tileId);
      if (tile) {
        const existing = (!tile.advanced || Array.isArray(tile.advanced)) ? {} : tile.advanced;
        tile.advanced = { ...existing, ...advancedProps };
      }
    },

    updateTileHover(tileId, hoverProps) {
      const tile = this.getTileById(tileId);
      if (tile) {
        if (!tile.style || Array.isArray(tile.style)) tile.style = {};
        tile.style.hover = { ...(tile.style.hover || {}), ...hoverProps };
      }
    },

    updateTileTransition(tileId, transitionProps) {
      const tile = this.getTileById(tileId);
      if (tile) {
        if (!tile.style || Array.isArray(tile.style)) tile.style = {};
        tile.style.transition = { ...(tile.style.transition || {}), ...transitionProps };
      }
    },

    updateTileDynamic(tileId, dynamicProps) {
      const tile = this.getTileById(tileId);
      if (tile) {
        tile.dynamic = { ...(tile.dynamic || {}), ...dynamicProps };
      }
    },

    removeTileDynamicField(tileId, fieldKey) {
      const tile = this.getTileById(tileId);
      if (tile && tile.dynamic) {
        delete tile.dynamic[fieldKey];
        if (Object.keys(tile.dynamic).length === 0) {
          delete tile.dynamic;
        }
      }
    },

    moveTile(fromIndex, toIndex) {
      const [moved] = this.canvasTiles.splice(fromIndex, 1);
      this.canvasTiles.splice(toIndex, 0, moved);
      this._bumpVersion();
    },

    duplicateTile(tileId) {
      const result = findParentAndIndex(this.canvasTiles, tileId)
        || findParentAndIndex(this.headerTiles, tileId)
        || findParentAndIndex(this.footerTiles, tileId);
      if (!result) return;
      const original = result.parent[result.index];
      const clone = liberaPostoGriglia(deepCloneWithNewIds(original));
      result.parent.splice(result.index + 1, 0, clone);
      this._bumpVersion();
      return clone;
    },

    copyTile(tileId) {
      const tile = this.getTileById(tileId);
      if (tile) {
        this.clipboardTile = JSON.parse(JSON.stringify(tile));
      }
    },

    pasteTile(parentId, index) {
      if (!this.clipboardTile) return null;
      const clone = deepCloneWithNewIds(this.clipboardTile);
      if (parentId) {
        this.addChild(parentId, clone, index);
      } else {
        this.canvasTiles.push(clone);
        this._bumpVersion();
      }
      return clone;
    },

    // Incolla accanto alla tile (o dentro, se è il contenitore giusto), nella SUA zona:
    // un pulsante su una sezione va nella prima colonna, una sezione su un pulsante dopo
    // la sua sezione, mai un non-sezione alla radice (posizioneIncolla in treeUtils).
    // Senza tile: avvolto fino a sezione in fondo al body. Restituisce la copia (non
    // l'eventuale involucro) oppure null se lì non si può incollare.
    pasteAfterTile(tileId) {
      if (!this.clipboardTile) return null;
      const clone = liberaPostoGriglia(deepCloneWithNewIds(this.clipboardTile));
      const spot = posizioneIncolla([this.canvasTiles, this.headerTiles, this.footerTiles], tileId || null, clone);
      if (!spot) return null;
      spot.list.splice(spot.index, 0, spot.node);
      this._bumpVersion();
      return clone;
    },

    copyStyle(tileId) {
      const tile = this.getTileById(tileId);
      if (tile) {
        this.clipboardStyle = {
          type: tile.type,
          style: JSON.parse(JSON.stringify(tile.style || {})),
          settings: JSON.parse(JSON.stringify(tile.settings || {})),
        };
        // Colonna: la «Larghezza responsive» che MOSTRA (width_* in una riga Flex,
        // grid_width_* in una riga a griglia; l'altro gruppo è nascosto e spento)
        // e il tipo della riga, perché si incolla solo su una riga dello stesso tipo.
        // Colonna di una riga Flex con misure personalizzate (width_custom > 0): la
        // larghezza gliela dà width_custom e render_column_node ignora i width_*
        // (quelli che mostra sono un residuo, applyCustomWidths scrive width_medium
        // '1-1'): nessuna larghezza «vista» da copiare, il bersaglio resta com'è.
        const griglia = tile.type === 'column' && this._colonnaInGriglia(tileId);
        if (tile.type === 'column' && (griglia || !(parseFloat(tile.settings?.width_custom) > 0))) {
          const pre = griglia ? 'grid_width_' : 'width_';
          this.clipboardStyle.larghezze = Object.fromEntries(
            LARGHEZZE_MISURE.map(m => [m, tile.settings?.[pre + m] ?? '']));
          this.clipboardStyle.larghezzeGriglia = griglia;
        }
        try { localStorage.setItem(CHIAVE_COPIA_STILE, JSON.stringify(this.clipboardStyle)); } catch(e) {}
      }
    },

    pasteStyle(tileId) {
      const tile = this.getTileById(tileId);
      // La copia più recente, anche se fatta in un'altra scheda.
      const ultima = leggiCopiaStile();
      if (ultima) this.clipboardStyle = ultima;
      if (!tile || !this.clipboardStyle) return;
      const clip = this.clipboardStyle;

      // Contenitore: tile.style è tutto Stile › Contenitore (lo scrive solo quel blocco
      // dell'inspector), quindi la destinazione prende quello della sorgente, intero.
      // Prima passava un elenco fisso di chiavi storiche (bg_color, border_width…) e
      // sfondo, bordo, trasformazione di oggi restavano indietro. Le copie vecchie
      // erano lo stile e basta, senza type/settings.
      const s = (clip.type !== undefined || clip.settings !== undefined) ? clip.style : clip;
      tile.style = (s && typeof s === 'object' && !Array.isArray(s)) ? JSON.parse(JSON.stringify(s)) : {};

      // Stessa tile: anche lo stile dell'elemento, cioè SOLO le chiavi dei campi del tab
      // Stile; il Contenuto resta com'è (utils/incollaStile.js).
      if (clip.type === tile.type && clip.settings) {
        // Colonna: la larghezza si incolla com'è VISTA, e solo fra righe dello
        // stesso tipo (Flex→Flex, griglia→griglia). Le chiavi grezze non passano
        // mai: i width_* spenti di una griglia, su una Flex, si accenderebbero, e
        // width_custom è il posto della colonna nelle misure personalizzate della
        // riga Flex di origine (con un valore la colonna va al 100%). Fra tipi
        // diversi nessuno dei due gruppi cambia: il width_medium che il layout dà a
        // ogni colonna Flex, su una griglia, la farebbe andare a capo TUTTA. Una
        // copia salvata da una versione precedente non ha `larghezze`: nessuna.
        const colonna = tile.type === 'column';
        const larghezzaGrezza = (key) => colonna && /^((grid_)?width_(default|small|medium|large)|width_custom)$/.test(key);
        const tgtSettings = incollaImpostazioni(tile.settings, clip.settings, tile.type, larghezzaGrezza);
        const larghezze = clip.larghezze;
        const griglia = colonna && this._colonnaInGriglia(tileId);
        if (colonna && larghezze && clip.larghezzeGriglia === griglia) {
          const pre = griglia ? 'grid_width_' : 'width_';
          for (const m of LARGHEZZE_MISURE) tgtSettings[pre + m] = larghezze[m] ?? '';
        }
        tile.settings = tgtSettings;
      }
    },

    // Tiene la copia di «Copia stile» allineata con le altre schede: l'evento 'storage'
    // arriva quando un'altra scheda dello stesso sito scrive in localStorage.
    collegaCopiaStileFraSchede() {
      if (this._copiaStileCollegata || typeof window === 'undefined') return;
      this._copiaStileCollegata = true;
      window.addEventListener('storage', (e) => {
        if (e.key === CHIAVE_COPIA_STILE || e.key === null) this.clipboardStyle = leggiCopiaStile();
      });
    },

    // La colonna sta in una riga a griglia? (il genitore è il penultimo del percorso)
    _colonnaInGriglia(colonnaId) {
      const percorso = this.getAncestorPath(colonnaId);
      const riga = percorso[percorso.length - 2];
      return !!riga && riga.type === 'row' && riga.settings?.layout_mode === 'grid';
    },

    moveUp(tileId) {
      const result = findParentAndIndex(this.canvasTiles, tileId)
        || findParentAndIndex(this.headerTiles, tileId)
        || findParentAndIndex(this.footerTiles, tileId);
      if (!result || result.index === 0) return;
      const [item] = result.parent.splice(result.index, 1);
      result.parent.splice(result.index - 1, 0, item);
      this._bumpVersion();
    },

    moveDown(tileId) {
      const result = findParentAndIndex(this.canvasTiles, tileId)
        || findParentAndIndex(this.headerTiles, tileId)
        || findParentAndIndex(this.footerTiles, tileId);
      if (!result || result.index >= result.parent.length - 1) return;
      const [item] = result.parent.splice(result.index, 1);
      result.parent.splice(result.index + 1, 0, item);
      this._bumpVersion();
    },

    /**
     * Move a tile to the adjacent column (left or right).
     * direction: -1 = previous column, +1 = next column
     */
    moveToSiblingColumn(tileId, direction) {
      const allRoots = [this.canvasTiles, this.headerTiles, this.footerTiles];

      // Find the tile and the column it's in
      for (const root of allRoots) {
        const tileResult = findParentAndIndex(root, tileId);
        if (!tileResult) continue;

        // The parent array is the column's children — find the column node
        // Walk the tree to find the column that contains this parent array
        const colInfo = findNodeWithChildrenArray(root, tileResult.parent);
        if (!colInfo || (colInfo.type !== 'column' && colInfo.type !== 'inner-column')) continue;

        // Now find the column's parent (the row) and its index
        const colResult = findParentAndIndex(root, colInfo.id);
        if (!colResult) continue;

        const siblingIdx = colResult.index + direction;
        if (siblingIdx < 0 || siblingIdx >= colResult.parent.length) return; // No sibling

        const siblingCol = colResult.parent[siblingIdx];
        if (!siblingCol || !Array.isArray(siblingCol.children)) return;

        // Remove from current column
        const [item] = tileResult.parent.splice(tileResult.index, 1);
        // Add to sibling column (at the end)
        siblingCol.children.push(item);
        this._bumpVersion();
        return;
      }
    },

    /**
     * Insert a tile after another tile (same parent array).
     */
    insertAfter(targetTileId, newTile) {
      const allRoots = [this.canvasTiles, this.headerTiles, this.footerTiles];
      for (const root of allRoots) {
        const result = findParentAndIndex(root, targetTileId);
        if (result) {
          result.parent.splice(result.index + 1, 0, newTile);
          this._bumpVersion();
          return true;
        }
      }
      return false;
    },

    /**
     * Move a node near another node (before or after).
     * Works across all zones and at any tree depth.
     */
    moveNodeNear(sourceId, targetId, before) {
      const allRoots = [this.canvasTiles, this.headerTiles, this.footerTiles];

      // Don't move structural containers (section, row, column) via grip drag
      // to avoid breaking the tree structure
      let sourceCheck = null;
      for (const root of allRoots) {
        sourceCheck = findNodeById(root, sourceId);
        if (sourceCheck) break;
      }
      if (!sourceCheck) return;
      const structuralTypes = ['section', 'row', 'column', 'inner-column'];

      // Find target node to check its type
      let targetNode = null;
      for (const root of allRoots) {
        targetNode = findNodeById(root, targetId);
        if (targetNode) break;
      }
      if (!targetNode) return;

      // If target is a column/inner-column and source is a regular element,
      // insert INTO the column's children instead of next to it
      if ((targetNode.type === 'column' || targetNode.type === 'inner-column') &&
          !structuralTypes.includes(sourceCheck.type)) {
        // Remove source from its current position
        for (const root of allRoots) {
          const result = findParentAndIndex(root, sourceId);
          if (result) {
            result.parent.splice(result.index, 1);
            break;
          }
        }
        if (!Array.isArray(targetNode.children)) targetNode.children = [];
        if (before) {
          targetNode.children.unshift(sourceCheck);
        } else {
          targetNode.children.push(sourceCheck);
        }
        this._bumpVersion();
        return;
      }

      // If target is a section or row and source is a regular element, skip
      // (don't insert elements at section/row level)
      if ((targetNode.type === 'section' || targetNode.type === 'row') &&
          !structuralTypes.includes(sourceCheck.type)) {
        return;
      }

      // Find and remove source
      let sourceNode = null;
      for (const root of allRoots) {
        const result = findParentAndIndex(root, sourceId);
        if (result) {
          sourceNode = result.parent.splice(result.index, 1)[0];
          break;
        }
      }
      if (!sourceNode) return;

      // Find target and insert near it
      for (const root of allRoots) {
        const result = findParentAndIndex(root, targetId);
        if (result) {
          const idx = before ? result.index : result.index + 1;
          result.parent.splice(idx, 0, sourceNode);
          this._bumpVersion();
          return;
        }
      }

      // Fallback: put it back in canvasTiles
      this.canvasTiles.push(sourceNode);
      this._bumpVersion();
    },

    /**
     * Move a node to a specific parent + index.
     * parentId=null significa zone root (canvasTiles, headerTiles o footerTiles a seconda della zona originale).
     * Usato dal sistema DnD Pragmatic per reorder deterministico.
     */
    moveNodeTo(sourceId, newParentId, newIndex) {
      const allRoots = [this.canvasTiles, this.headerTiles, this.footerTiles];

      // Rimuovi sorgente dalla sua posizione attuale
      let sourceNode = null;
      let sourceRoot = null;
      for (const root of allRoots) {
        const result = findParentAndIndex(root, sourceId);
        if (result) {
          sourceNode = result.parent.splice(result.index, 1)[0];
          sourceRoot = root;
          break;
        }
      }
      if (!sourceNode) return;

      // Inserisci nel nuovo parent
      if (newParentId === null || newParentId === undefined) {
        const arr = sourceRoot || this.canvasTiles;
        const at = Math.max(0, Math.min(newIndex, arr.length));
        arr.splice(at, 0, sourceNode);
        this._bumpVersion();
        return;
      }
      // Parent è un nodo (section/row/column)
      for (const root of allRoots) {
        const parentNode = findNodeById(root, newParentId);
        if (parentNode) {
          if (!Array.isArray(parentNode.children)) parentNode.children = [];
          const at = Math.max(0, Math.min(newIndex, parentNode.children.length));
          parentNode.children.splice(at, 0, sourceNode);
          this._bumpVersion();
          return;
        }
      }
      // Fallback
      this.canvasTiles.push(sourceNode);
      this._bumpVersion();
    },

    /**
     * Sposta un nodo di una posizione su/giù dentro il suo parent (Alt+↑/↓).
     * delta: -1 = su, +1 = giù. Ritorna true se lo spostamento è avvenuto.
     */
    nudgeNode(nodeId, delta) {
      const allRoots = [this.canvasTiles, this.headerTiles, this.footerTiles];
      for (const root of allRoots) {
        const result = findParentAndIndex(root, nodeId);
        if (!result) continue;
        const { parent, index } = result;
        const to = index + delta;
        if (to < 0 || to >= parent.length) return false;
        const node = parent.splice(index, 1)[0];
        parent.splice(to, 0, node);
        this._bumpVersion();
        return true;
      }
      return false;
    },

    // === Row layout restructuring ===

    changeRowLayout(rowId, layoutKey) {
      const layoutColWidths = {
        '100': ['1-1'],
        '50-50': ['1-2', '1-2'],
        '33-33-33': ['1-3', '1-3', '1-3'],
        '25-50-25': ['1-4', '1-2', '1-4'],
        '25-25-25-25': ['1-4', '1-4', '1-4', '1-4'],
        '66-33': ['2-3', '1-3'],
        '33-66': ['1-3', '2-3'],
      };
      const row = this.getTileById(rowId);
      if (!row || row.type !== 'row') return;

      if (layoutKey === 'custom') {
        row.settings = { ...row.settings, layout: 'custom' };
        return;
      }

      const newWidths = layoutColWidths[layoutKey] || layoutColWidths['50-50'];
      const currentCols = row.children || [];
      row.settings = { ...row.settings, layout: layoutKey, custom_widths: '' };

      const newCols = newWidths.map((width, i) => {
        if (currentCols[i]) {
          currentCols[i].settings = { ...currentCols[i].settings, width_medium: width, width_custom: '' };
          return currentCols[i];
        }
        return createColumn(width, []);
      });

      if (currentCols.length > newCols.length) {
        const lastCol = newCols[newCols.length - 1];
        for (let i = newCols.length; i < currentCols.length; i++) {
          if (Array.isArray(currentCols[i].children)) {
            lastCol.children = [...(lastCol.children || []), ...currentCols[i].children];
          }
        }
      }

      row.children = newCols;
      this._bumpVersion();
    },

    /**
     * Add a new empty column to a row after the specified column index.
     * Redistributes column widths equally.
     */
    addColumnToRow(rowId, afterColIndex) {
      const row = this.getTileById(rowId);
      if (!row || row.type !== 'row') return;

      const cols = row.children || [];
      const newCol = createColumn('', []);
      cols.splice(afterColIndex + 1, 0, newCol);

      // Redistribute widths equally using standard layouts when possible
      const count = cols.length;
      const equalLayouts = { 1: '100', 2: '50-50', 3: '33-33-33', 4: '25-25-25-25' };
      const layoutKey = equalLayouts[count];

      if (layoutKey) {
        this.changeRowLayout(rowId, layoutKey);
      } else {
        // 5+ columns: set custom equal widths
        const pct = (100 / count).toFixed(1);
        row.settings = { ...row.settings, layout: 'custom', custom_widths: Array(count).fill(pct).join(',') };
        for (const col of cols) {
          col.settings = { ...col.settings, width_medium: '', width_custom: pct };
        }
      }
      if (typeof this._bumpVersion === 'function') this._bumpVersion();
    },

    /**
     * Find the row containing a tile and add a column after the tile's column.
     */
    addColumnForTile(tileId) {
      const allRoots = [this.canvasTiles, this.headerTiles, this.footerTiles];
      for (const root of allRoots) {
        const result = this._findRowAndColForTile(root, tileId);
        if (result) {
          this.addColumnToRow(result.rowId, result.colIndex);
          return;
        }
      }
    },

    /**
     * Helper: find the row and column index containing a tile.
     */
    _findRowAndColForTile(nodes, tileId, _depth = 0) {
      if (_depth > 20) return null;
      for (const node of nodes) {
        if (node.type === 'row' && Array.isArray(node.children)) {
          for (let ci = 0; ci < node.children.length; ci++) {
            const col = node.children[ci];
            if (col.id === tileId || (Array.isArray(col.children) && findNodeById(col.children, tileId))) {
              return { rowId: node.id, colIndex: ci };
            }
          }
        }
        if (Array.isArray(node.children)) {
          const r = this._findRowAndColForTile(node.children, tileId, _depth + 1);
          if (r) return r;
        }
      }
      return null;
    },

    /**
     * Switch a row to CSS Grid layout using a grid template.
     * Preserves existing children content.
     */
    changeRowToGrid(rowId, templateId) {
      const tpl = TEMPLATES_MAP[templateId];
      if (!tpl) return;

      const row = this.getTileById(rowId);
      if (!row || row.type !== 'row') return;

      const currentCols = row.children || [];
      const cellCount = tpl.cells.length;

      // Create new columns matching cell count
      const newCols = tpl.cells.map((cell, i) => {
        let col;
        if (currentCols[i]) {
          col = currentCols[i];
        } else {
          col = createColumn('1-1', []);
        }
        col.settings = {
          ...col.settings,
          grid_column: cell.gridColumn || '',
          grid_row: cell.gridRow || '',
        };
        // Nuovo template = nuova disposizione: le «Larghezza responsive» della
        // griglia precedente la scavalcherebbero nelle misure in cui erano impostate.
        LARGHEZZE_MISURE.forEach(m => { delete col.settings['grid_width_' + m]; });
        return col;
      });

      // If reducing cells, merge excess children into last cell
      if (currentCols.length > cellCount) {
        const lastCol = newCols[newCols.length - 1];
        for (let i = cellCount; i < currentCols.length; i++) {
          if (Array.isArray(currentCols[i].children)) {
            lastCol.children = [...(lastCol.children || []), ...currentCols[i].children];
          }
        }
      }

      row.settings = {
        ...row.settings,
        layout_mode: 'grid',
        grid_template: templateId,
        grid_columns: tpl.gridTemplateColumns,
        grid_rows: tpl.gridTemplateRows,
      };
      row.children = newCols;
      this._bumpVersion();
    },

    /**
     * Switch a grid row back to flex layout.
     */
    changeRowToFlex(rowId, layoutKey = '50-50') {
      const row = this.getTileById(rowId);
      if (!row || row.type !== 'row') return;

      // Clear grid settings
      row.settings = {
        ...row.settings,
        layout_mode: 'flex',
        grid_template: '',
        grid_columns: '',
        grid_rows: '',
      };

      // Clear grid placement from columns
      (row.children || []).forEach(col => {
        if (col.settings) {
          delete col.settings.grid_column;
          delete col.settings.grid_row;
        }
      });

      // Apply flex layout
      this.changeRowLayout(rowId, layoutKey);
    },

    changeInnerLayout(innerColsId, layoutKey) {
      const innerLayoutWidths = {
        '50-50': [50, 50],
        '33-33-33': [33.33, 33.33, 33.34],
        '25-75': [25, 75],
        '75-25': [75, 25],
        '25-50-25': [25, 50, 25],
      };
      const node = this.getTileById(innerColsId);
      if (!node || node.type !== 'inner-columns') return;

      const newWidths = innerLayoutWidths[layoutKey] || innerLayoutWidths['50-50'];
      const currentCols = node.children || [];
      node.settings = { ...node.settings, layout: layoutKey };

      const newCols = newWidths.map((w, i) => {
        if (currentCols[i]) {
          currentCols[i].settings = { ...currentCols[i].settings, width: String(w) };
          return currentCols[i];
        }
        return createInnerColumn(w, []);
      });

      // If reducing columns, move excess children to last column
      if (currentCols.length > newCols.length) {
        const lastCol = newCols[newCols.length - 1];
        for (let i = newCols.length; i < currentCols.length; i++) {
          if (Array.isArray(currentCols[i].children)) {
            lastCol.children = [...(lastCol.children || []), ...currentCols[i].children];
          }
        }
      }

      node.children = newCols;
      this._bumpVersion();
    },

    applyCustomWidths(rowId, value) {
      const row = this.getTileById(rowId);
      if (!row || row.type !== 'row') return;

      let parts = value.split(',').map(s => parseFloat(s.trim())).filter(n => !isNaN(n) && n > 0);
      if (parts.length === 0) return;
      if (parts.length > 12) parts = parts.slice(0, 12);

      const sum = parts.reduce((a, b) => a + b, 0);
      if (sum !== 100) {
        parts = parts.map(p => Math.round((p / sum) * 10000) / 100);
        const roundedSum = parts.reduce((a, b) => a + b, 0);
        parts[parts.length - 1] = Math.round((parts[parts.length - 1] + (100 - roundedSum)) * 100) / 100;
      }

      const widthsStr = parts.join(',');
      row.settings = { ...row.settings, layout: 'custom', custom_widths: widthsStr };

      const currentCols = row.children || [];
      const newCols = parts.map((pct, i) => {
        if (currentCols[i]) {
          currentCols[i].settings = { ...currentCols[i].settings, width_custom: pct, width_medium: '1-1' };
          return currentCols[i];
        }
        const col = createColumn('1-1', []);
        col.settings.width_custom = pct;
        return col;
      });

      if (currentCols.length > newCols.length) {
        const lastCol = newCols[newCols.length - 1];
        for (let i = newCols.length; i < currentCols.length; i++) {
          if (Array.isArray(currentCols[i].children)) {
            lastCol.children = [...(lastCol.children || []), ...currentCols[i].children];
          }
        }
      }

      row.children = newCols;
      this._bumpVersion();
      return widthsStr;
    },

    // === Legacy Row/Column support (kept for backward compatibility during migration) ===

    addTileToColumn(rowTileId, colIndex, newTile) {
      const rowTile = this.getTileById(rowTileId);
      if (!rowTile) return;

      // New format: Row has Column children
      if (Array.isArray(rowTile.children)) {
        const column = rowTile.children[colIndex];
        if (column && Array.isArray(column.children)) {
          column.children.push(newTile);
          this._bumpVersion();
          return;
        }
      }

      // Legacy format fallback
      if (rowTile.type === 'row' && rowTile.settings) {
        if (!Array.isArray(rowTile.settings.columns_data)) {
          rowTile.settings.columns_data = [];
        }
        while (rowTile.settings.columns_data.length <= colIndex) {
          rowTile.settings.columns_data.push({
            id: 'col-' + Date.now() + '-' + rowTile.settings.columns_data.length,
            tiles: [],
          });
        }
        if (!Array.isArray(rowTile.settings.columns_data[colIndex].tiles)) {
          rowTile.settings.columns_data[colIndex].tiles = [];
        }
        rowTile.settings.columns_data[colIndex].tiles.push(newTile);
      }
    },

    removeTileFromColumn(rowTileId, colIndex, childTileId) {
      const rowTile = this.getTileById(rowTileId);
      if (!rowTile) return;

      // New format
      if (Array.isArray(rowTile.children)) {
        const column = rowTile.children[colIndex];
        if (column && Array.isArray(column.children)) {
          const idx = column.children.findIndex(t => t.id === childTileId);
          if (idx !== -1) {
            column.children.splice(idx, 1);
            this._bumpVersion();
            return;
          }
        }
      }

      // Legacy fallback
      const col = rowTile.settings?.columns_data?.[colIndex];
      if (col && Array.isArray(col.tiles)) {
        const idx = col.tiles.findIndex(t => t.id === childTileId);
        if (idx !== -1) col.tiles.splice(idx, 1);
      }
    },

    // === Global Widgets ===

    async fetchGlobalWidgets() {
      try {
        const res = await fetch(`${oloData.restUrl}global-widgets`, {
          headers: { 'X-WP-Nonce': oloData.nonce },
        });
        if (!res.ok) throw new Error('Failed to fetch global widgets');
        this.globalWidgets = await res.json();
      } catch (err) {
        console.error('fetchGlobalWidgets error:', err);
      }
    },

    async saveAsGlobalWidget(tileId) {
      const tile = this.getTileById(tileId);
      if (!tile) return;

      const tileData = JSON.parse(JSON.stringify(tile));
      // Remove the id so the stored data is a clean snapshot
      delete tileData.id;
      delete tileData.children;
      delete tileData.global_id;

      const name = tile.settings?.heading || tile.settings?.title || tile.settings?.text || tile.type || 'Widget globale';

      try {
        const res = await fetch(`${oloData.restUrl}global-widgets`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-WP-Nonce': oloData.nonce,
          },
          body: JSON.stringify({ name, tile_data: tileData }),
        });
        if (!res.ok) throw new Error('Failed to save global widget');
        const result = await res.json();

        // Set global_id on the original tile
        tile.global_id = result.id;

        // Refresh list
        await this.fetchGlobalWidgets();
        return result;
      } catch (err) {
        console.error('saveAsGlobalWidget error:', err);
      }
    },

    /**
     * Scrive il master del widget globale con i dati della tile. `invia(url, metodo,
     * corpo)` è l'invio del salvataggio del builder (rinnova il nonce scaduto e
     * riprova una volta); senza, una fetch semplice. `dati` (facoltativo): i dati
     * del master già fotografati da chi salva; senza, quelli attuali della tile.
     * Restituisce l'esito { ok, status, … }: chi salva deve sapere se il master è
     * stato scritto.
     */
    async updateGlobalWidget(globalId, tileId, invia, dati) {
      let tileData = dati;
      if (!tileData) {
        const tile = this.getTileById(tileId);
        if (!tile) return { ok: true, status: 0 };
        tileData = datiMaster(tile);
      }

      const url = `${oloData.restUrl}global-widgets/${globalId}`;
      const corpo = JSON.stringify({ tile_data: tileData });
      let esito;
      try {
        if (typeof invia === 'function') {
          esito = await invia(url, 'PUT', corpo);
        } else {
          const res = await fetch(url, {
            method: 'PUT',
            headers: {
              'Content-Type': 'application/json',
              'X-WP-Nonce': oloData.nonce,
            },
            body: corpo,
          });
          esito = { ok: res.ok, status: res.status };
        }
      } catch (err) {
        esito = { ok: false, status: 0, rete: true };
      }
      if (!esito || !esito.ok) {
        console.error('updateGlobalWidget error:', globalId, esito);
        return esito || { ok: false, status: 0 };
      }
      await this.fetchGlobalWidgets();
      return esito;
    },

    detachGlobalWidget(tileId) {
      const tile = this.getTileById(tileId);
      if (tile) {
        delete tile.global_id;
      }
    },

    insertGlobalWidget(globalId) {
      const gw = this.globalWidgets.find(w => String(w.id) === String(globalId));
      if (!gw) return null;

      let tileData;
      if (typeof gw.tile_data === 'string') {
        try { tileData = JSON.parse(gw.tile_data); } catch { return null; }
      } else {
        tileData = JSON.parse(JSON.stringify(gw.tile_data));
      }

      // Create a new tile from the global widget data
      const newTile = {
        ...tileData,
        id: generateId(),
        global_id: parseInt(gw.id),
      };

      return newTile;
    },

    async deleteGlobalWidget(globalId) {
      try {
        const res = await fetch(`${oloData.restUrl}global-widgets/${globalId}`, {
          method: 'DELETE',
          headers: { 'X-WP-Nonce': oloData.nonce },
        });
        if (!res.ok) throw new Error('Failed to delete global widget');
        await this.fetchGlobalWidgets();
      } catch (err) {
        console.error('deleteGlobalWidget error:', err);
      }
    },

    /**
     * Al salvataggio: aggiorna il master nel DB per ogni tile con global_id.
     * `invia` come in updateGlobalWidget. I dati di TUTTI i master si fotografano
     * subito, prima della prima richiesta: nello stesso istante in cui chi salva
     * fotografa le zone, così una modifica fatta durante le richieste non finisce
     * in un master sì e nella sua zona no. Restituisce le tile il cui master NON
     * è stato scritto: [{ tileId, esito }] (vuoto = tutto scritto).
     */
    async syncGlobalWidgetsOnSave(invia) {
      const globals = [];
      const walk = (nodes) => {
        for (const n of nodes) {
          if (n.global_id) globals.push({ globalId: n.global_id, tileId: n.id, dati: datiMaster(n) });
          if (Array.isArray(n.children)) walk(n.children);
        }
      };
      walk(this.canvasTiles);
      walk(this.headerTiles);
      walk(this.footerTiles);
      const falliti = [];
      for (const g of globals) {
        const esito = await this.updateGlobalWidget(g.globalId, g.tileId, invia, g.dati);
        if (!esito || !esito.ok) falliti.push({ tileId: g.tileId, esito: esito || { ok: false, status: 0 } });
      }
      return falliti;
    },

    /**
     * Al caricamento: sostituisci i dati locali con quelli del master dal DB.
     * radici: gli array di nodi da riallineare (predefinito: body, header e footer).
     */
    syncGlobalWidgetsOnLoad(radici) {
      if (!this.globalWidgets.length) return;
      const gwMap = {};
      for (const gw of this.globalWidgets) {
        gwMap[String(gw.id)] = gw;
      }
      const walk = (nodes) => {
        for (const n of nodes) {
          if (n.global_id) {
            const master = gwMap[String(n.global_id)];
            if (master) {
              let masterData;
              if (typeof master.tile_data === 'string') {
                try { masterData = JSON.parse(master.tile_data); } catch { masterData = null; }
              } else {
                masterData = master.tile_data;
              }
              if (masterData) {
                // Sovrascrivi settings e style dal master, mantieni id, global_id, children
                n.type = masterData.type || n.type;
                n.settings = JSON.parse(JSON.stringify(masterData.settings || {}));
                n.style = JSON.parse(JSON.stringify(masterData.style || {}));
                if (masterData.advanced) n.advanced = JSON.parse(JSON.stringify(masterData.advanced));
              }
            }
          }
          if (Array.isArray(n.children)) walk(n.children);
        }
      };
      (radici || [this.canvasTiles, this.headerTiles, this.footerTiles]).forEach(walk);
    },
  },
});
