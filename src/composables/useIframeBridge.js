/**
 * useIframeBridge — manages postMessage communication between parent builder and preview iframe.
 */
import { ref, watch, onMounted, onUnmounted } from 'vue';
import { useTilesStore, createRow, createColumn } from '@/stores/tiles';
import { useBuilderStore } from '@/stores/builder';
import { useDragDrop } from '@/composables/useDragDrop';
import { useTileActions } from '@/composables/useTileActions';
import { onScrollToTileRequest } from '@/utils/scrollToTileChannel';
import { loadScrollFlashPrefs } from '@/utils/scrollFlashPrefs';
import { isFromPreview, postToPreview, resetPreviewOrigin } from '@/utils/previewOrigin';
import { zoneOrigin } from '@/utils/zoneOrigin';
import { ricordaRitorno } from '@/utils/ritornoZona';
import { useToast } from '@/composables/useToast';
import { t } from '@/i18n';

let debounceTimer = null;
// Zone condivise già segnalate alla prima modifica ('header:12'): una volta per
// template finché la pagina del builder resta aperta.
const zoneAvvisate = new Set();
let patchTimer = null;
const patchQueue = new Set();   // tile da patchare allo scadere di patchTimer
const patchPending = new Set(); // patch chieste mentre una richiesta era in volo
let zonePending = null;          // zona header/footer chiesta durante una richiesta in volo
let zoneTimer = null;
let lastTileSnapshot = null;
let renderInFlight = false;

// JSON.parse(JSON.stringify) — robusto su tutti i payload Pinia/Vue.
//
// Avevamo provato `structuredClone` per performance ma fallisce con DataCloneError
// su payload provenienti da Pinia reactive (proxy/function/symbol non-clonabili,
// es. funzioni getter sui derived state). Il fallback try/catch sarebbe stato un
// flag di errore globale — meglio restare su JSON, che è "schema-safe": cloni
// solo i dati serializzabili, e quelli sono esattamente quelli che la REST
// builder/render accetta come body.
function deepClone(obj) {
  return JSON.parse(JSON.stringify(obj));
}

export function useIframeBridge(iframeRef) {
  const tilesStore = useTilesStore();
  const builderStore = useBuilderStore();
  const { handleDropFromSidebar, handleDropIntoColumn } = useDragDrop();
  const { removeTiles } = useTileActions();
  const iframeReady = ref(false);
  const iframeHeight = ref(800);
  // 'standalone' (default): l'iframe carica il template builder-iframe.php standalone,
  // il bridge inietta HTML completo (header + body + footer renderizzato dal REST).
  // 'inline': l'iframe carica una pagina WP reale (permalink del post associato);
  // header e footer sono già renderizzati dal tema/Olo_Header_Integration, quindi
  // qui dobbiamo iniettare SOLO il body — pena doppio header/footer.
  let iframeMode = 'standalone';

  function postToIframe(type, data) {
    // Solo all'origine dell'anteprima, mai '*' (utils/previewOrigin.js).
    postToPreview(iframeRef.value, Object.assign({ type }, data || {}));
  }

  // ── Zone condivise: il chip dell'anteprima dice da dove vengono header e footer ──
  // I testi li prepara il builder (t(), utils/zoneOrigin.js), anche per il badge
  // dell'inspector: il bridge li mostra e basta. Zona null = nessun chip.
  function zoneInfoPayload() {
    const zones = { header: null, footer: null };
    if (builderStore.unifiedMode) {
      ['header', 'footer'].forEach((z) => {
        const o = zoneOrigin(builderStore, z);
        if (o) zones[z] = { text: o.text, canOpen: o.id > 0 };
      });
    }
    return { zones, openLabel: t('Apri il template') };
  }

  function sendZoneInfo() {
    if (iframeReady.value) postToIframe('olo:zone-info', zoneInfoPayload());
  }

  // ── Full render via REST ──

  async function renderFull() {
    const tiles = tilesStore.canvasTiles;
    const headerTiles = tilesStore.headerTiles;
    const footerTiles = tilesStore.footerTiles;
    const pageSettings = builderStore.pageSettings || {};

    if ((!tiles || !tiles.length) && (!headerTiles || !headerTiles.length) && (!footerTiles || !footerTiles.length)) {
      const emptyHtml = (window.oloData && window.oloData.iframeEmptyHtml)
        || '<div class="olo-iframe-empty"><div class="olo-iframe-empty-card"><h3 class="olo-iframe-empty-title">Pagina vuota</h3><p class="olo-iframe-empty-text">Aggiungi una tile o scegli un layout per iniziare</p><div class="olo-iframe-empty-actions"><button type="button" class="olo-iframe-empty-btn" data-olo-empty-action="add-module"><span class="olo-iframe-empty-btn-icon"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" stroke-dasharray="3 3"/><path d="M12 8v8M8 12h8"/></svg></span><span class="olo-iframe-empty-btn-label">Aggiungi una tile</span></button><button type="button" class="olo-iframe-empty-btn" data-olo-empty-action="add-row"><span class="olo-iframe-empty-btn-icon"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg></span><span class="olo-iframe-empty-btn-label">Scegli layout</span></button></div></div></div>';
      postToIframe('olo:render', { html: emptyHtml });
      lastTileSnapshot = null;
      return;
    }

    renderInFlight = true;
    // Ciò che si INVIA è ciò che risulterà reso: le modifiche fatte durante la
    // richiesta restano fuori e le riprende dopoRichiesta().
    let inviati = null;
    try {
      inviati = deepClone(tiles);
      const body = { tiles: inviati, page_settings: pageSettings };
      // Include header/footer SOLO in modalità standalone. In modalità inline
      // (iframe = pagina WP reale) header e footer sono già renderizzati dal
      // tema; aggiungerli qui produrrebbe duplicati.
      if (iframeMode !== 'inline') {
        if (headerTiles && headerTiles.length) body.header_tiles = deepClone(headerTiles);
        if (footerTiles && footerTiles.length) body.footer_tiles = deepClone(footerTiles);
      }

      // For single templates, pass type and post_type so PHP can set up post context
      const tpl = builderStore.currentTemplate;
      if (tpl && tpl.type === 'single') {
        body.template_type = 'single';
        body.post_type = tpl.settings?.single_post_type || tpl.settings?.post_type || tpl.post_type || 'post';
        if (tpl.settings?.preview_post_id) {
          body.preview_post_id = tpl.settings.preview_post_id;
        }
      } else if (tpl && tpl.type === 'archive') {
        // Il template d'archivio: le tile con «Segui l'archivio aperto» mostrano i contenuti del suo tipo (18 nov 2026)
        body.template_type = 'archive';
        body.archive_post_type = tpl.settings?.archive_post_type || '';
      }

      console.log('[IframeBridge] POST /builder/render body.page_settings.page_bg:', body?.page_settings?.page_bg);
      const res = await fetch(window.oloData.restUrl + 'builder/render', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': window.oloData.nonce },
        body: JSON.stringify(body),
      });
      const data = await res.json();
      console.log('[IframeBridge] render response:', { htmlLen: (data.html||'').length, inline_css_has_body_bg: (data.inline_css||'').includes('html, body'), hasError: !!data.code, status: res.status });
      if (data.code) {
        console.error('[IframeBridge] REST error:', data.code, data.message);
      }
      if (data.html) {
        postToIframe('olo:render', { html: data.html, css: data.inline_css || '' });
      }
      lastTileSnapshot = inviati;
    } catch (err) {
      console.error('[IframeBridge] render error:', err);
      // Anche se fallisce, conta come tentato: senza, dopoRichiesta() riproverebbe
      // all'infinito (rete giù). La prossima modifica rifà il render.
      if (inviati) lastTileSnapshot = inviati;
    }
    renderInFlight = false;
    dopoRichiesta();
  }

  // Modifiche arrivate mentre una richiesta era in volo: prima si SCARTAVANO (return
  // silenzioso) e l'anteprima restava indietro — scrivendo un testo, le ultime lettere
  // non comparivano e sembrava un limite di caratteri. Ora si ricordano e si rifanno
  // appena la richiesta in corso finisce, con lo stato di quel momento.
  function dopoRichiesta() {
    if (renderInFlight || patchInFlight) return;
    if (zonePending) { const z = zonePending; zonePending = null; scheduleZoneRender(z); }
    if (patchPending.size) { const ids = [...patchPending]; patchPending.clear(); ids.forEach(schedulePatch); }
    onTilesChange(); // confronta ciò che è stato reso con lo stato attuale
  }

  // ── Patch single tile — incremental render via /builder/render-tile ──
  // Per modifiche settings/style di un singolo tile foglia, evitiamo il full
  // render dell'intero template (60-80% riduzione traffico REST in editing).
  // Su qualsiasi errore o tile non-patchable → fallback a scheduleFullRender().

  // Tile-type/condition NON patchabili: il single-tile render rompe la struttura
  // o richiede re-init JS che il bridge non gestisce in modo affidabile.
  const NON_PATCHABLE_TYPES = new Set([
    'section', 'row', 'inner-columns', 'inner-column', 'floatingpanel',
    'map', 'osmmap', // Leaflet: resetScriptGuards non è scoped al subtree, rischio race con altri map
  ]);

  function isPatchable(node) {
    if (!node) return false;
    if (NON_PATCHABLE_TYPES.has(node.type)) return false;
    const s = node.settings || {};
    if (s.widget_template_id || s.tile_template_id) return false; // espande template esterno
    if (s.loop_enabled)                              return false; // ripete tile N volte
    if (node.advanced?.html_id)                      return false; // ID custom: full render aggiorna tutti i selettori CSS
    // Richiama un'altra tile (il Selettore lingua o la Ricerca nella barra del menu): solo il render completo la toglie
    // dal suo posto e la mette nella barra; la patch del menu lasciava il selettore sotto la testata (1.4.1271).
    if (s.lang_tile_id || s.search_tile_id)          return false;
    // Colonna di una riga a griglia: render-tile la renderebbe da colonna Flex
    // (niente grid-column, uk-width-* dei width_* vecchi) e il CSS della sua
    // «Larghezza responsive» sta nella RIGA, che una patch non rigenera.
    if (node.type === 'column') {
      const percorso = tilesStore.getAncestorPath(node.id);
      const riga = percorso[percorso.length - 2];
      if (riga && riga.type === 'row' && riga.settings?.layout_mode === 'grid') return false;
    }
    return true;
  }

  let patchInFlight = false;

  async function patchTile(tileId) {
    if (renderInFlight || patchInFlight) { patchPending.add(tileId); return; }
    const node = findNodeById(tilesStore.canvasTiles, tileId);
    if (!node) { scheduleFullRender(); return; }
    if (!isPatchable(node)) { scheduleFullRender(); return; }

    // Leggi il css_id del nodo già renderizzato (es. "ms-118-3") per estrarre il
    // counter — così il nuovo render genera lo STESSO ID e gli hover/responsive
    // rules continuano a matchare.
    const iframe = iframeRef.value;
    const existingEl = iframe?.contentDocument?.querySelector('[data-olo-tile-id="' + tileId + '"]');
    const existingId = existingEl?.id || '';
    // Pattern: ms- (section), mr- (row), mc- (column), mt- (tile/element), ma- (advanced?)
    const counterMatch = existingId.match(/^m[srcatu]-\d+-(\d+)$/);
    const counterHint = counterMatch ? parseInt(counterMatch[1]) : 0;
    if (!counterHint) { scheduleFullRender(); return; } // ID non riconosciuto → safe fallback

    const olo = window.oloData || {};
    const tpl = builderStore.currentTemplate;
    const body = {
      tile:               deepClone(node),
      page_settings:      builderStore.pageSettings || {},
      // template_id: 0 — coerente con render_tiles_array() che hardcoda 0 per il
      // builder rendering. Il CSS ID risultante (mt-0-N) deve matchare quello già
      // nel DOM dell'iframe, sennò hover/responsive non si applicano al nuovo nodo.
      template_id:        0,
      tile_counter_hint:  counterHint,
      template_type:      tpl?.type || 'page',
      // Come il render completo: anche settings.post_type, se no la tile ritoccata si disegnava con un altro contenuto.
      post_type:          tpl?.settings?.single_post_type || tpl?.settings?.post_type || tpl?.post_type || 'post',
      preview_post_id:    tpl?.settings?.preview_post_id || 0,
      archive_post_type:  tpl?.settings?.archive_post_type || '',
    };

    patchInFlight = true;
    try {
      const res = await fetch(olo.restUrl + 'builder/render-tile', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': olo.nonce },
        body: JSON.stringify(body),
      });
      const data = await res.json();
      if (!res.ok || !data || !data.html) {
        console.warn('[IframeBridge] patch returned empty/error → full render', data?.code);
        scheduleFullRender();
        return;
      }
      postToIframe('olo:patch', {
        tileId,
        html:       data.html,
        scoped_css: data.scoped_css || '',
      });
    } catch (err) {
      console.error('[IframeBridge] patch error → full render:', err);
      scheduleFullRender();
    } finally {
      patchInFlight = false;
      dopoRichiesta();
    }
  }

  function findNodeById(nodes, id) {
    for (const n of nodes) {
      if (n.id === id) return n;
      if (n.children) {
        const found = findNodeById(n.children, id);
        if (found) return found;
      }
    }
    return null;
  }

  // ── Smart change detection ──

  function detectChange(oldTiles, newTiles) {
    if (!oldTiles || !newTiles) return { type: 'full' };
    if (oldTiles.length !== newTiles.length) return { type: 'full' };

    // Compare each top-level section
    for (let i = 0; i < newTiles.length; i++) {
      if (oldTiles[i].id !== newTiles[i].id) return { type: 'full' };
    }

    // Find which tile changed (deep comparison)
    const changedId = findChangedTile(oldTiles, newTiles);
    if (changedId) return { type: 'patch', tileId: changedId };

    // Fallback: if structures differ at any depth (add/remove/reorder), full render
    if (JSON.stringify(oldTiles) !== JSON.stringify(newTiles)) return { type: 'full' };

    return { type: 'none' };
  }

  function findChangedTile(oldNodes, newNodes) {
    if (!oldNodes || !newNodes) return null;
    if (oldNodes.length !== newNodes.length) return null;

    for (let i = 0; i < newNodes.length; i++) {
      const o = oldNodes[i], n = newNodes[i];
      if (o.id !== n.id) return null;

      // Compare settings/style/advanced (JSON stringify comparison)
      if (JSON.stringify(o.settings) !== JSON.stringify(n.settings) ||
          JSON.stringify(o.style) !== JSON.stringify(n.style) ||
          JSON.stringify(o.advanced) !== JSON.stringify(n.advanced)) {
        return n.id;
      }

      // Recurse into children
      if (o.children && n.children) {
        const childChanged = findChangedTile(o.children, n.children);
        if (childChanged) return childChanged;
      }
    }
    return null;
  }

  // ── Scheduling ──

  function scheduleFullRender() {
    clearTimeout(debounceTimer);
    clearTimeout(patchTimer);
    patchQueue.clear(); // il render completo copre anche le patch in attesa
    debounceTimer = setTimeout(renderFull, 300);
  }

  // Tile da patchare allo scadere del timer. Prima il timer di una seconda tile
  // cancellava quello della prima (es. «incolla stile» su più tile): la prima non
  // veniva mai resa. Una tile → patch; più tile insieme → un solo render completo.
  function schedulePatch(tileId) {
    clearTimeout(patchTimer);
    patchQueue.add(tileId);
    // 80ms vs 300ms del full: la patch è 5-10× più leggera, possiamo essere reattivi.
    // Componenti inspector hanno già debounce/throttle propri (color picker, range, ecc.)
    // quindi NON moltiplichiamo richieste.
    patchTimer = setTimeout(() => {
      const ids = [...patchQueue];
      patchQueue.clear();
      if (ids.length === 1) patchTile(ids[0]);
      else if (ids.length > 1) scheduleFullRender();
    }, 80);
  }

  // ── Render di una singola zona (header/footer) — usato in modalità INLINE ──
  // In inline mode l'header/footer è renderizzato dal tema FUORI da #olo-iframe-root,
  // quindi renderFull (che aggiorna solo il body) NON lo tocca: le modifiche all'header
  // (template/preset/stile) si salvano ma non si vedono live. Qui ri-renderizziamo SOLO
  // la zona via REST e la iniettiamo nell'iframe sostituendo il CONTENUTO della zona
  // (preservandone il wrapper <header>/<footer>, quindi overlay/sticky restano intatti).
  // Fail-safe: su qualsiasi errore non facciamo nulla → la zona resta com'era (= stato attuale).
  async function renderZone(zone) {
    if (renderInFlight || patchInFlight) { zonePending = zone; return; }
    const zoneTiles = zone === 'footer' ? tilesStore.footerTiles : tilesStore.headerTiles;
    if (!zoneTiles || !zoneTiles.length) return;
    const olo = window.oloData || {};
    const body = { page_settings: builderStore.pageSettings || {} };
    // SOLO i tile della zona richiesta (body tiles assenti → il REST rende solo la zona).
    if (zone === 'footer') body.footer_tiles = deepClone(zoneTiles);
    else body.header_tiles = deepClone(zoneTiles);
    try {
      const res = await fetch(olo.restUrl + 'builder/render', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': olo.nonce },
        body: JSON.stringify(body),
      });
      const data = await res.json();
      if (data && data.html) {
        postToIframe('olo:render-zone', { zone, html: data.html });
      }
    } catch (err) {
      console.error('[IframeBridge] zone render error:', err);
    }
  }

  function scheduleZoneRender(zone) {
    clearTimeout(zoneTimer);
    zoneTimer = setTimeout(() => renderZone(zone), 200);
  }

  function onTilesChange() {
    if (!iframeReady.value || renderInFlight) return;

    const newTiles = deepClone(tilesStore.canvasTiles);
    const change = detectChange(lastTileSnapshot, newTiles);

    if (change.type === 'full') {
      lastTileSnapshot = newTiles;
      scheduleFullRender();
    } else if (change.type === 'patch') {
      lastTileSnapshot = newTiles;
      schedulePatch(change.tileId);
    }
    // 'none' — no visual change needed
  }

  // ── Message handler ──

  // «Apri il template» di intestazione o piè: l'id lo decide il builder (il template che qui si modifica), mai
  // l'iframe. Stessa scheda: con modifiche non salvate il browser chiede conferma (beforeunload in App.vue).
  function apriTemplateZona(zona) {
    const zt = zona === 'footer' ? builderStore.footerTemplate
      : (zona === 'header' ? builderStore.headerTemplate : null);
    const zid = parseInt(zt && zt.id, 10) || 0;
    if (builderStore.unifiedMode && zid > 0) {
      // Il builder del template di zona offrirà «Torna a «…»» (utils/ritornoZona.js).
      ricordaRitorno({
        verso: zid,
        url: window.location.href,
        titolo: (builderStore.currentTemplate && builderStore.currentTemplate.title) || '',
        zona,
      });
      window.location.href = 'admin.php?page=olobuilder-templates&template_id=' + zid;
    }
  }
  window.__oloApriTemplateZona = apriTemplateZona;

  function onMessage(event) {
    // Solo dall'anteprima: finestra dell'iframe E origine ammessa. Un'altra
    // finestra (window.open, opener) o un sito esterno caricato nell'iframe non
    // deve pilotare il builder.
    if (!isFromPreview(event, iframeRef.value)) return;
    const d = event.data;
    if (!d || typeof d.type !== 'string' || d.type.indexOf('olo:') !== 0) return;

    switch (d.type) {
      case 'olo:ready':
        iframeMode = (d.mode === 'inline') ? 'inline' : 'standalone';
        iframeReady.value = true;
        renderFull();
        // A ogni caricamento dell'iframe (all'apertura e a ogni cambio di template; un salvataggio non lo ricarica più).
        sendZoneInfo();
        break;

      case 'olo:open-zone-template':
        // «Apri il template» del chip di zona (e del menu del tasto destro su intestazione e piè).
        apriTemplateZona(d.zone);
        break;

      case 'olo:chiudi-menu':
        builderStore._chiudiMenuRapido = Date.now();
        break;

      case 'olo:tile-click':
        // Un clic nel canvas chiude il menu rapido aperto (il clic destro lo riapre subito dopo, col suo messaggio)
        builderStore._chiudiMenuRapido = Date.now();
        if (d.tileId) {
          if (d.additive) builderStore.toggleTileSelection(d.tileId);
          else builderStore.selectTile(d.tileId);
        }
        break;

      case 'olo:canvas-click':
        builderStore._chiudiMenuRapido = Date.now();
        builderStore.deselectTile();
        break;

      case 'olo:canvas-contextmenu': {
        // Tasto destro fuori dalle tile: il menu della pagina (aggiungi, incolla, libreria) al posto di quello del browser.
        const iframe = iframeRef.value;
        if (iframe) {
          const rect = iframe.getBoundingClientRect();
          const zoom = (builderStore.canvasZoom || 100) / 100;
          builderStore._iframeContextMenu = {
            tileId: null,
            pagina: { zone: d.zone || 'body', dopo: d.dopo || null },
            x: d.x * zoom + rect.left,
            y: d.y * zoom + rect.top,
          };
        }
        break;
      }

      case 'olo:tile-contextmenu':
        if (d.tileId) {
          builderStore.selectTile(d.tileId);
          const iframe = iframeRef.value;
          if (iframe) {
            // d.x/d.y sono coordinate dell'iframe, che è scalato dallo zoom del canvas:
            // senza la scala il menu compariva lontano dal puntatore a zoom ≠ 100%.
            const rect = iframe.getBoundingClientRect();
            const zoom = (builderStore.canvasZoom || 100) / 100;
            builderStore._iframeContextMenu = {
              tileId: d.tileId,
              x: d.x * zoom + rect.left,
              y: d.y * zoom + rect.top,
            };
          }
        }
        break;

      case 'olo:tile-dblclick':
        // Handled in bridge now (inline contenteditable)
        break;

      case 'olo:inline-edit':
        if (d.tileId && d.field && d.value !== undefined) {
          // Gestisci campi array dotted (es. "headline_lines.0.text"): senza
          // questo split, updateTile salverebbe la chiave letterale con i punti,
          // lasciando intatto l'array originale e perdendo la modifica inline.
          if (d.field.indexOf('.') !== -1) {
            const parts = d.field.split('.');
            if (parts.length >= 3) {
              const arrayKey = parts[0];
              const index    = parseInt(parts[1], 10);
              const itemKey  = parts.slice(2).join('.');
              const tile     = tilesStore.getTileById(d.tileId);
              if (tile && tile.settings && Array.isArray(tile.settings[arrayKey])) {
                const newArr = tile.settings[arrayKey].map((item, i) =>
                  i === index ? { ...item, [itemKey]: d.value } : item
                );
                tilesStore.updateTile(d.tileId, { [arrayKey]: newArr });
              }
            }
          } else {
            tilesStore.updateTile(d.tileId, { [d.field]: d.value });
          }
          builderStore.markDirtyForTile(d.tileId || builderStore.selectedTileId);
        }
        break;

      case 'olo:layout-snapshot':
        builderStore.iframeLayout = { sections: d.sections || [], columns: d.columns || [], containers: d.containers || [], elements: d.elements || [] };
        break;

      case 'olo:open-finder-for':
        if (d.tileId) {
          builderStore.insertAfterTileId = null;
          const openFinder = window.__oloOpenFinder;
          if (openFinder) openFinder(d.tileId);
        }
        break;

      case 'olo:add-section': {
        // Il «+» inserisce nella sua zona. Header e footer valgono solo in modalità
        // unificata: altrimenti il canvas è il template aperto, reso come body.
        const zone = builderStore.unifiedMode && (d.zone === 'header' || d.zone === 'footer') ? d.zone : 'body';
        const arr = tilesStore.getZoneTiles(zone);
        let index = Number.isInteger(d.index) ? Math.min(Math.max(d.index, 0), arr.length) : undefined;
        // Gli id delle sezioni accanto al «+» valgono più dell'indice del DOM, che non
        // conta le sezioni nascoste da una condizione.
        const posizione = (id) => (id ? arr.findIndex((n) => n && n.id === id) : -1);
        const sotto = posizione(d.beforeId);
        const sopra = posizione(d.afterId);
        if (sotto >= 0) index = sotto;
        else if (sopra >= 0) index = sopra + 1;
        if (index === undefined) break;
        const openInsertPanel = window.__oloOpenInsertPanel;
        if (openInsertPanel) {
          openInsertPanel(index, undefined, zone);
        } else if (zone === 'body') {
          handleDropFromSidebar('section', index);
        }
        break;
      }

      case 'olo:empty-action': {
        const openInsertPanel = window.__oloOpenInsertPanel;
        if (openInsertPanel) {
          const tab = d.action === 'add-row' ? 'row' : 'module';
          openInsertPanel(0, tab);
        }
        break;
      }

      case 'olo:reorder':
        if (d.sourceId && d.targetId) {
          // La tile trascinata col grip (può non essere quella selezionata) e
          // moveNodeNear attraversa le zone: si segnano la zona di partenza,
          // letta prima dello spostamento, e quella di arrivo.
          const zonaPartenza = tilesStore.getZoneForTile(d.sourceId);
          tilesStore.moveNodeNear(d.sourceId, d.targetId, d.before);
          builderStore.markDirtyForTile(d.sourceId);
          if (zonaPartenza) builderStore.markZoneDirty(zonaPartenza);
        }
        break;

      case 'olo:add-tile-after':
        if (d.tileId) {
          // Il «+» di una colonna (o di una riga) inserisce DENTRO la colonna, in fondo: una tile accanto alle
          // colonne finiva figlia diretta della riga e la rompeva (18 nov 2026, la seconda colonna andava a capo).
          const bersaglio = tilesStore.getTileById(d.tileId);
          let colonnaId = null;
          if (bersaglio?.type === 'column') colonnaId = bersaglio.id;
          else if (bersaglio?.type === 'row') {
            const colonne = (bersaglio.children || []).filter((c) => c.type === 'column');
            colonnaId = colonne.length ? colonne[colonne.length - 1].id : null;
          }
          if (colonnaId && window.__oloOpenFinder) {
            builderStore.insertAfterTileId = null;
            window.__oloOpenFinder(colonnaId);
            break;
          }
          // Open Finder to insert a tile right after the clicked one (same column)
          builderStore.insertAfterTileId = d.tileId;
          window.dispatchEvent(new CustomEvent('olo:open-finder-after', { detail: { tileId: d.tileId } }));
        }
        break;

      case 'olo:add-column':
        if (d.tileId) {
          tilesStore.addColumnForTile(d.tileId);
          builderStore.markDirtyForTile(d.tileId);
        }
        break;

      case 'olo:add-row':
        if (d.sectionId) {
          const section = tilesStore.getTileById(d.sectionId);
          if (section) {
            const idx = typeof d.rowIndex === 'number' ? d.rowIndex : (section.children || []).length;
            const col1 = createColumn('1-2', []);
            const col2 = createColumn('1-2', []);
            const newRow = createRow('50-50', [col1, col2]);
            if (!Array.isArray(section.children)) section.children = [];
            section.children.splice(idx, 0, newRow);
            tilesStore._bumpVersion();
            builderStore.markDirtyForTile(d.sectionId);
            builderStore.selectTile(newRow.id);
          }
        }
        break;

      case 'olo:tile-action':
        if (d.tileId && d.action) {
          if (d.action === 'duplicate') {
            tilesStore.duplicateTile(d.tileId);
            builderStore.markDirtyForTile(d.tileId || builderStore.selectedTileId);
          } else if (d.action === 'delete') {
            removeTiles(d.tileId);
          } else if (d.action === 'moveup') {
            tilesStore.moveUp(d.tileId);
            builderStore.markDirtyForTile(d.tileId || builderStore.selectedTileId);
          } else if (d.action === 'movedown') {
            tilesStore.moveDown(d.tileId);
            builderStore.markDirtyForTile(d.tileId || builderStore.selectedTileId);
          } else if (d.action === 'moveleft') {
            tilesStore.moveToSiblingColumn(d.tileId, -1);
            builderStore.markDirtyForTile(d.tileId || builderStore.selectedTileId);
          } else if (d.action === 'moveright') {
            tilesStore.moveToSiblingColumn(d.tileId, 1);
            builderStore.markDirtyForTile(d.tileId || builderStore.selectedTileId);
          }
        }
        break;

      case 'olo:height':
        if (d.height) iframeHeight.value = d.height;
        break;
      case 'olo:request-full-render':
        scheduleFullRender();
        break;
    }
  }

  // ── Watchers ──

  // Sincronizza l'INTERO set di selezione verso l'iframe (multi-selezione ctrl-click).
  // selectedTileIds cambia insieme a selectedTileId, quindi questo copre anche il singolo.
  watch(() => builderStore.selectedTileIds.join('|'), () => inviaSelezione());
  function inviaSelezione() {
    const ids = builderStore.selectedTileIds.slice();
    if (ids.length) {
      // zone = dove sta la tile primaria: con una tile di header o footer il chip
      // di zona resta visibile (in modalità inline quelle tile non stanno nel DOM
      // che il bridge conosce, quindi glielo dice il builder).
      const zone = builderStore.unifiedMode ? tilesStore.getZoneForTile(ids[ids.length - 1]) : null;
      postToIframe('olo:select-set', { ids, zone });
    } else {
      postToIframe('olo:deselect');
    }
  }

  // Il chip segue ciò che il builder sa: template caricati, titoli, provenienza.
  watch(() => JSON.stringify(zoneInfoPayload()), sendZoneInfo);

  // Prima modifica di una zona condivisa (globale, da regola, assegnata a più
  // pagine): un avviso che non blocca niente, una volta per template.
  const toast = useToast();
  ['header', 'footer'].forEach((z) => {
    watch(() => builderStore[z + 'Dirty'], (ora, prima) => {
      if (!ora || prima || !builderStore.unifiedMode) return;
      const o = zoneOrigin(builderStore, z);
      if (!o || !o.shared) return;
      const chiave = z + ':' + o.id;
      if (zoneAvvisate.has(chiave)) return;
      zoneAvvisate.add(chiave);
      toast.info(z === 'header'
        ? t("Stai modificando l'header usato anche da altre pagine")
        : t('Stai modificando il footer usato anche da altre pagine'), 6000);
    });
  });

  // Use tilesVersion counter instead of deep watchers for better performance
  // tilesVersion is incremented on structural changes (add/remove/move)
  watch(() => tilesStore.tilesVersion, () => {
    onTilesChange(tilesStore.canvasTiles);
    if (iframeReady.value) scheduleFullRender();
  });

  // Still need deep watch on canvasTiles for property-level changes (settings, style)
  // but throttled with a shallow check first
  watch(() => tilesStore.canvasTiles, onTilesChange, { deep: true });

  // Header/footer → re-render. In INLINE mode l'header/footer è del tema (fuori da
  // #olo-iframe-root): il full render lo salta, quindi facciamo un re-render MIRATO
  // della zona. In STANDALONE il full render include già header_tiles/footer_tiles.
  watch(() => tilesStore.headerTiles, () => {
    if (!iframeReady.value) return;
    if (iframeMode === 'inline') scheduleZoneRender('header');
    else scheduleFullRender();
  }, { deep: true });
  watch(() => tilesStore.footerTiles, () => {
    if (!iframeReady.value) return;
    if (iframeMode === 'inline') scheduleZoneRender('footer');
    else scheduleFullRender();
  }, { deep: true });

  watch(() => builderStore.pageSettings, () => {
    if (iframeReady.value) scheduleFullRender();
  }, { deep: true });

  watch(() => builderStore.previewMode, (val) => {
    postToIframe('olo:preview-mode', { enabled: val });
    // Entrando l'iframe toglie la selezione dalla vista; uscendo la si rimanda (nello
    // store non è mai cambiata), così si riprende a modificare da dove si era.
    if (!val) inviaSelezione();
  });

  watch(() => builderStore.wireframeMode, (val) => {
    postToIframe('olo:wireframe-mode', { enabled: val });
  });

  // Force-hover: quando l'utente attiva l'editing hover dall'inspector,
  // mostra la tile selezionata "come fosse in hover" nel canvas (clone delle
  // regole CSS :hover applicato via [data-olo-force-hover]).
  function syncForceHover() {
    if (!iframeReady.value) return;
    postToIframe('olo:force-hover', {
      enabled: !!builderStore.editingHover,
      tileId: builderStore.selectedTileId || null,
    });
  }
  watch(() => builderStore.editingHover, syncForceHover);
  // Anche quando la tile selezionata cambia mentre editingHover è attivo,
  // dobbiamo spostare il force-hover sulla nuova tile.
  watch(() => builderStore.selectedTileId, () => {
    if (builderStore.editingHover) syncForceHover();
  });

  // ── Lifecycle ──

  // Canale scrollToTile: StructureTree → utility → questo listener → iframe.
  // Non passa dallo store (memoria: scroll-flash deve restare fuori da builder.js).
  let unsubScroll = null;

  // Backup: alcuni componenti (PageSettingsPanel onBgUpdate) richiedono full re-render
  // esplicitamente via CustomEvent, perché il watcher su pageSettings non sempre scatta
  // per nested mutations sui getter Pinia.
  function onForceRerender() {
    if (iframeReady.value) scheduleFullRender();
  }

  onMounted(() => {
    window.addEventListener('message', onMessage, false);
    window.addEventListener('olo:builder-force-rerender', onForceRerender);
    // Espone scheduleFullRender come fallback diretto. Quando il watcher su pageSettings
    // non scatta (es. nested mutation Pinia su getter ricomputato), PageSettingsPanel
    // può chiamare questa direttamente — è più affidabile del CustomEvent.
    window.__oloBridgeForceRerender = scheduleFullRender;
    window.__oloBridgePostToIframe = postToIframe;
    unsubScroll = onScrollToTileRequest((tileId) => {
      // Le prefs flash viaggiano nel messaggio: l'iframe non ha accesso al
      // localStorage del builder (origin/document diversi).
      if (tileId) postToIframe('olo:scroll-to', { tileId, flash: loadScrollFlashPrefs() });
    });
  });

  onUnmounted(() => {
    window.removeEventListener('message', onMessage, false);
    window.removeEventListener('olo:builder-force-rerender', onForceRerender);
    if (window.__oloBridgeForceRerender === scheduleFullRender) {
      delete window.__oloBridgeForceRerender;
    }
    if (window.__oloBridgePostToIframe === postToIframe) {
      delete window.__oloBridgePostToIframe;
    }
    if (unsubScroll) unsubScroll();
    resetPreviewOrigin();
    clearTimeout(debounceTimer);
    clearTimeout(patchTimer);
  });

  return { iframeReady, iframeHeight, renderFull, postToIframe };
}
