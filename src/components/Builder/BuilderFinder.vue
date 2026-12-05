<template>
  <Teleport to="body">
    <transition name="finder-fade">
      <div
        v-if="visible"
        class="mb-fixed mb-inset-0 mb-z-[99999] mb-flex mb-items-start mb-justify-center mb-pt-[12vh]"
        @click.self="close"
        @keydown.escape="close"
      >
        <div class="mb-absolute mb-inset-0 mb-bg-black/25" @click="close"></div>

        <div
          class="finder-dialog mb-relative mb-w-full mb-max-w-lg mb-rounded-xl mb-shadow-2xl mb-border mb-overflow-hidden"
          role="dialog"
          :aria-label="t('Cerca elementi')"
        >
          <!-- Input ricerca -->
          <div class="finder-header mb-flex mb-items-center mb-gap-2 mb-px-4 mb-py-3 mb-border-b">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="mb-shrink-0" style="color: #999">
              <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
            </svg>
            <input
              ref="inputRef"
              v-model="query"
              type="text"
              :placeholder="targetColumnId ? t('Cerca una tile da inserire…') : t('Cerca una tile da aggiungere o già nel canvas…')"
              class="finder-input mb-flex-1 mb-bg-transparent mb-text-sm mb-outline-none"
              @keydown.down.prevent="moveSelection(1)"
              @keydown.up.prevent="moveSelection(-1)"
              @keydown.enter.prevent="selectCurrent"
            />
            <kbd class="finder-kbd mb-text-[10px] mb-px-1.5 mb-py-0.5 mb-rounded mb-font-mono">ESC</kbd>
          </div>

          <!-- Risultati -->
          <div class="mb-max-h-[50vh] mb-overflow-y-auto mb-py-1">
            <!-- Vuoto -->
            <div
              v-if="allResults.length === 0 && query.length > 0"
              class="mb-px-4 mb-py-6 mb-text-center mb-text-sm" style="color: #999"
            >
              {{ t('Nessun risultato per') }} «{{ query }}»
            </div>

            <div
              v-if="allResults.length === 0 && query.length === 0 && !targetColumnId"
              class="mb-px-4 mb-py-6 mb-text-center mb-text-sm" style="color: #999"
            >
              {{ t('Scrivi il nome di una tile da aggiungere o già nel canvas') }}
            </div>

            <!-- Sezione: Aggiungi elemento -->
            <template v-if="addResults.length > 0">
              <div class="finder-section-label mb-px-4 mb-py-1.5 mb-text-[10px] mb-font-semibold mb-uppercase mb-tracking-wider mb-border-b">
                {{ query.length === 0 ? t('Le essenziali (scrivi per cercarle tutte)') : t('Aggiungi una tile') }}
              </div>
              <button
                v-for="(item, idx) in addResults"
                :key="'add-' + item.type"
                @click="addElement(item.type)"
                @mousemove="alPassaggio(idx, $event)"
                :class="[
                  'finder-result mb-w-full mb-flex mb-items-center mb-gap-3 mb-px-4 mb-py-2 mb-text-left mb-transition-colors',
                  idx === selectedIndex ? 'finder-result--active' : ''
                ]"
              >
                <span class="mb-w-6 mb-h-6 mb-flex mb-items-center mb-justify-center mb-rounded mb-text-xs mb-shrink-0" style="background: rgba(232,98,42,0.12); color: #e8622a">+</span>
                <div class="mb-flex-1 mb-min-w-0">
                  <div class="mb-text-sm mb-font-medium">{{ item.name }}</div>
                  <div class="mb-text-xs" style="color: #999">{{ item.categoryLabel }}</div>
                </div>
              </button>
            </template>

            <!-- Sezione: Tile nel canvas -->
            <template v-if="canvasResults.length > 0">
              <div class="finder-section-label mb-px-4 mb-py-1.5 mb-text-[10px] mb-font-semibold mb-uppercase mb-tracking-wider mb-border-b" :class="addResults.length > 0 ? 'mb-mt-1 mb-border-t' : ''">
                {{ targetColumnId ? t('Copia una tile dal canvas') : t('Tile nel canvas') }}
              </div>
              <button
                v-for="(item, idx) in canvasResults"
                :key="item.id"
                @click="selectCanvasTile(item)"
                @mousemove="alPassaggio(addResults.length + idx, $event)"
                :class="[
                  'finder-result mb-w-full mb-flex mb-items-center mb-gap-3 mb-px-4 mb-py-2 mb-text-left mb-transition-colors',
                  (addResults.length + idx) === selectedIndex ? 'finder-result--active' : ''
                ]"
              >
                <span v-if="iconaTile(item.type, 16)" class="finder-type-icon mb-w-6 mb-h-6 mb-flex mb-items-center mb-justify-center mb-rounded mb-shrink-0" v-html="iconaTile(item.type, 16)"></span>
                <span v-else class="finder-type-icon mb-w-6 mb-h-6 mb-flex mb-items-center mb-justify-center mb-rounded mb-text-xs mb-shrink-0 mb-font-mono">
                  {{ typeIcon(item.type) }}
                </span>
                <div class="mb-flex-1 mb-min-w-0">
                  <div class="mb-text-sm mb-font-medium mb-truncate">{{ item.label }}</div>
                  <div class="mb-text-xs mb-truncate" style="color: #999">{{ item.typeName }} &middot; {{ item.id.substring(0, 8) }}</div>
                </div>
                <span
                  v-if="item.preview"
                  class="mb-text-xs mb-truncate mb-max-w-[140px]" style="color: #999"
                >{{ item.preview }}</span>
              </button>
            </template>
          </div>

          <!-- Footer -->
          <div class="finder-footer mb-flex mb-items-center mb-justify-between mb-px-4 mb-py-2 mb-border-t mb-text-[10px]">
            <span>{{ allResults.length }} risultati</span>
            <span>
              <kbd class="finder-kbd mb-px-1 mb-rounded mb-font-mono">&#8593;&#8595;</kbd> naviga
              <kbd class="finder-kbd mb-px-1 mb-rounded mb-font-mono mb-ml-1">&#9166;</kbd> seleziona
            </span>
          </div>
        </div>
      </div>
    </transition>
  </Teleport>
</template>

<script setup>
import { t } from '@/i18n';
import { ref, computed, watch, nextTick, onMounted, onUnmounted } from 'vue';
import { useTilesStore, deepCloneWithNewIds, generateId as oloGenerateId } from '../../stores/tiles';
import { useBuilderStore } from '../../stores/builder';
import { useDragDrop } from '../../composables/useDragDrop';
import { requestScrollToTile } from '../../utils/scrollToTileChannel';
import { getElementDef } from '../../config/elementRegistry';
import { iconaTile } from '../../config/tileIcons';
import { STRUCTURE_CATEGORY, paletteCategory } from '../../config/paletteCategories';
import { useToast } from '../../composables/useToast';

const tilesStore = useTilesStore();
const builderStore = useBuilderStore();
const { handleDropFromSidebar, handleDropIntoColumn, createTileFromType } = useDragDrop();

const visible = ref(false);
const query = ref('');
const selectedIndex = ref(0);
const inputRef = ref(null);
const targetColumnId = ref(null);

// Tile strutturali da escludere dalla ricerca
const STRUCTURAL = new Set(['section', 'row', 'column', 'inner-columns']);

// ─── Elementi disponibili (per "Aggiungi") ───
// Il catalogo sono le tile davvero registrate e non ritirate (paletteTiles), la stessa
// fonte della sidebar, con nome dal config. Prima veniva dai file di config JS: proponeva
// tile che il PHP non registra (Off-Canvas, le «Sale» di olo-space senza il plugin) e che
// scelte non facevano nulla, e non trovava quelle registrate senza config (CRT).
const availableElements = computed(() => {
  return (tilesStore.paletteTiles || [])
    .filter(el => el.category !== STRUCTURE_CATEGORY && !STRUCTURAL.has(el.type))
    .map(el => ({
      type: el.type,
      name: getElementDef(el.type)?.name || t(el.name || el.type),
      nomePhp: el.name || '',
      categoryLabel: t(paletteCategory(el.category).label),
      categoria: el.category,
    }));
});

const addResults = computed(() => {
  const q = query.value.trim().toLowerCase();
  // Senza parole, inserendo in una colonna (il «+», «Aggiungi una tile qui»): le tile essenziali subito sotto il
  // dito, nell'ordine della barra; prima la finestra restava vuota finché non si scriveva (1.4.1511).
  if (!q) return targetColumnId.value ? availableElements.value.filter((el) => el.categoria === 'essential') : [];

  // Il nome cercato prima (18 nov 2026): si prendevano le prime otto tile nell'ordine della barra, così «Video»
  // proponeva «Video Playlist» e «Testo» lo Specimen variabile, e la tile col nome esatto poteva restare fuori.
  // Ordine: nome uguale, nome che comincia così, una parola del nome che comincia così, nome che lo contiene, poi
  // il tipo e la categoria; a pari merito l'ordine della barra.
  const punti = (el) => {
    const nome = String(el.name || '').toLowerCase();
    if (nome === q) return 0;
    if (nome.startsWith(q)) return 1;
    if (nome.split(/[\s\-–—·/()]+/).some((p) => p.startsWith(q))) return 2;
    if (nome.includes(q)) return 3;
    if (`${el.type} ${el.nomePhp}`.toLowerCase().includes(q)) return 4;
    if (String(el.categoryLabel || '').toLowerCase().includes(q)) return 5;
    return -1;
  };
  return availableElements.value
    .map((el, i) => ({ el, p: punti(el), i }))
    .filter((x) => x.p >= 0)
    .sort((a, b) => a.p - b.p || a.i - b.i)
    .slice(0, 8)
    .map((x) => x.el);
});

// ─── Tile nel canvas ───
function flattenNodes(nodes, result = []) {
  if (!Array.isArray(nodes)) return result;
  for (const node of nodes) {
    result.push(node);
    if (Array.isArray(node.children)) {
      flattenNodes(node.children, result);
    }
  }
  return result;
}

const allCanvasTiles = computed(() =>
  flattenNodes(tilesStore.canvasTiles).filter(t => !STRUCTURAL.has(t.type))
);

const canvasResults = computed(() => {
  const q = query.value.trim().toLowerCase();
  if (!q) return [];

  const matched = [];
  for (const tile of allCanvasTiles.value) {
    if (matched.length >= 12) break;

    const type = tile.type || '';
    const id = tile.id || '';
    const settings = tile.settings || {};
    const elDef = getElementDef(type);

    const searchableTexts = [type, id, elDef?.name || ''];
    for (const val of Object.values(settings)) {
      if (typeof val === 'string') {
        searchableTexts.push(val);
      }
    }

    const combined = searchableTexts.join(' ').toLowerCase();
    if (combined.includes(q)) {
      matched.push({
        id: tile.id,
        type: tile.type,
        typeName: elDef?.name || tile.type,
        label: getLabel(tile),
        preview: getPreview(tile),
      });
    }
  }
  return matched;
});

const allResults = computed(() => [...addResults.value, ...canvasResults.value]);

function getLabel(tile) {
  const s = tile.settings || {};
  const textKeys = ['heading', 'title', 'text', 'name', 'plan_name', 'label', 'quote', 'alert_type'];
  for (const k of textKeys) {
    if (s[k] && typeof s[k] === 'string' && s[k].trim()) {
      const clean = s[k].replace(/<[^>]*>/g, '').trim();
      if (clean) return clean.substring(0, 60);
    }
  }
  const def = getElementDef(tile.type);
  return def?.name || (tile.type.charAt(0).toUpperCase() + tile.type.slice(1));
}

function getPreview(tile) {
  const s = tile.settings || {};
  const previewKeys = ['subtitle', 'description', 'message', 'html_content', 'url', 'image_url', 'link_url', 'video_url'];
  for (const k of previewKeys) {
    if (s[k] && typeof s[k] === 'string' && s[k].trim()) {
      const clean = s[k].replace(/<[^>]*>/g, '').trim();
      if (clean) return clean.substring(0, 50);
    }
  }
  return '';
}

function typeIcon(type) {
  const icons = {
    headline: 'H', button: 'B', image: 'I', content: 'T', video: 'V',
    gallery: 'G', form: 'F', hero: 'Hr', list: 'Li', table: 'Tb',
    accordion: 'Ac', alert: 'Al', social: 'So', icon: 'Ic', spacer: 'Sp',
    divider: 'Di', map: 'Mp', overlay: 'Ov', slideshow: 'Sl',
    countdown: 'Cd', counter: 'Co', pricing: 'Pr', progress: 'Pg',
    team: 'Tm', testimonial: 'Te',
  };
  return icons[type] || type.substring(0, 2).toUpperCase();
}

// ─── Azioni ───
function addElement(tileType) {
  // Rete di sicurezza: una tile che non si può creare (tipo non registrato) lo dice,
  // invece di chiudere il Finder e scorrere alla tile già selezionata in silenzio.
  if (!tilesStore.registeredTiles.some(r => r.type === tileType)) {
    useToast().warning(t('Elemento non disponibile'));
    return;
  }
  const afterId = builderStore.insertAfterTileId;
  let newId = null;

  if (afterId) {
    // createTileFromType: placeholder + children per i container (prima costruito
    // a mano → inner-columns/floatingpanel senza figli).
    const newTile = createTileFromType(tileType);
    if (newTile && tilesStore.insertAfter(afterId, newTile)) {
      builderStore.markDirtyForTile(newTile.id);
      builderStore.selectTile(newTile.id);
      newId = newTile.id;
    }
    builderStore.insertAfterTileId = null;
  } else if (targetColumnId.value) {
    const created = handleDropIntoColumn(tileType, targetColumnId.value);
    newId = created?.id || builderStore.selectedTileId;
  } else {
    const created = handleDropFromSidebar(tileType);
    newId = created?.id || builderStore.selectedTileId;
  }

  if (newId) requestScrollToTile(newId);
  close();
}

function selectCanvasTile(item) {
  if (targetColumnId.value) {
    // Copia la tile esistente e inseriscila nella colonna target
    const original = tilesStore.getTileById(item.id);
    if (original) {
      const clone = deepCloneWithNewIds(original);
      tilesStore.addChild(targetColumnId.value, clone);
      builderStore.markDirtyForTile(clone.id);
      builderStore.selectTile(clone.id);
    }
  } else {
    builderStore.selectTile(item.id);
  }
  close();
}

// ─── Navigazione tastiera ───
function moveSelection(delta) {
  const len = allResults.value.length;
  if (len === 0) return;
  selectedIndex.value = (selectedIndex.value + delta + len) % len;
}

function selectCurrent() {
  const total = allResults.value.length;
  if (total === 0) return;
  const idx = selectedIndex.value;
  if (idx < addResults.value.length) {
    addElement(addResults.value[idx].type);
  } else {
    selectCanvasTile(canvasResults.value[idx - addResults.value.length]);
  }
}

watch(query, () => {
  selectedIndex.value = 0;
  ultimoPuntatore = null;
});

// La voce si sceglie col mouse solo se il puntatore si MUOVE (18 nov 2026): la finestra si apre (e i risultati cambiano
// a ogni lettera) sotto un puntatore fermo, e il passaggio «finto» del browser sceglieva la voce che ci capitava sotto;
// Invio inseriva quella («Testo» → HTML / Codice) invece della prima.
let ultimoPuntatore = null;
function alPassaggio(idx, e) {
  const qui = e.clientX + ',' + e.clientY;
  if (ultimoPuntatore === null || qui === ultimoPuntatore) {
    ultimoPuntatore = qui;
    return;
  }
  ultimoPuntatore = qui;
  selectedIndex.value = idx;
}

// ─── Apri/Chiudi ───
function open(columnId) {
  targetColumnId.value = columnId || null;
  visible.value = true;
  query.value = '';
  selectedIndex.value = 0;
  ultimoPuntatore = null;
  nextTick(() => {
    inputRef.value?.focus();
  });
}

function close() {
  visible.value = false;
  targetColumnId.value = null;
}

function toggle() {
  if (visible.value) {
    close();
  } else {
    open();
  }
}

// ─── Scorciatoia Ctrl+K ───
function handleKeydown(e) {
  if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
    e.preventDefault();
    toggle();
  }
}

onMounted(() => {
  document.addEventListener('keydown', handleKeydown);
});

onUnmounted(() => {
  document.removeEventListener('keydown', handleKeydown);
});

defineExpose({ open, close, toggle });
</script>

<style scoped>
.finder-fade-enter-active,
.finder-fade-leave-active {
  transition: opacity 0.15s ease;
}
.finder-fade-enter-from,
.finder-fade-leave-to {
  opacity: 0;
}

/* ── Light / Glass theme ── */
.finder-dialog {
  background: rgba(255, 255, 255, 0.92);
  backdrop-filter: blur(24px) saturate(180%);
  -webkit-backdrop-filter: blur(24px) saturate(180%);
  border-color: rgba(0, 0, 0, 0.1);
  color: #1a1a1a;
}
.finder-header {
  border-color: rgba(0, 0, 0, 0.08);
}
.finder-input {
  color: #1a1a1a;
}
.finder-input::placeholder {
  color: #999;
}
/* Il Cerca vive nel body (Teleport), fuori da #olobuilder-app: forms.css di WordPress
   gli disegnava bordo, padding e, al focus, il bordo blu (input[type=text]:focus,
   0,2,1). Il campo è solo testo: il riquadro è la finestra, e il cursore che lampeggia
   dice dove si scrive. */
.finder-header .finder-input[type="text"],
.finder-header .finder-input[type="text"]:focus {
  height: auto;
  min-height: 0;
  margin: 0;
  padding: 0;
  border: 0;
  border-radius: 0;
  background: transparent;
  box-shadow: none;
  outline: none;
  font-size: 14px;
  line-height: 1.5;
}
.finder-kbd {
  background: rgba(0, 0, 0, 0.06);
  color: #888;
}
.finder-section-label {
  color: #999;
  border-color: rgba(0, 0, 0, 0.06);
}
.finder-result {
  color: #333;
  background: transparent;
  border: none;
}
.finder-result:hover {
  background: rgba(0, 0, 0, 0.04);
}
.finder-result--active {
  background: rgba(232, 98, 42, 0.1) !important;
  color: #1a1a1a;
}
.finder-type-icon {
  background: rgba(0, 0, 0, 0.06);
  color: #888;
}
.finder-footer {
  border-color: rgba(0, 0, 0, 0.08);
  color: #999;
}
</style>
