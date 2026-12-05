<template>
  <div class="olo-sb-root mb-bg-white mb-border-r mb-border-gray-200 mb-shrink-0">
    <!-- Tab switcher -->
    <div class="sidebar-tabs">
      <button
        class="sidebar-tab"
        :class="{ 'sidebar-tab--active': activeTab === 'tiles' }"
        @click="activeTab = 'tiles'"
      >
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <rect x="3" y="3" width="7" height="7" rx="1"/>
          <rect x="14" y="3" width="7" height="7" rx="1"/>
          <rect x="3" y="14" width="7" height="7" rx="1"/>
          <rect x="14" y="14" width="7" height="7" rx="1"/>
        </svg>
        {{ t('Elementi') }}
      </button>
      <button
        class="sidebar-tab"
        :class="{ 'sidebar-tab--active': activeTab === 'structure' }"
        @click="activeTab = 'structure'"
      >
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M3 12h4l3-9 4 18 3-9h4"/>
        </svg>
        {{ t('Struttura') }}
      </button>
    </div>

    <!-- Insert-after banner -->
    <div v-if="builderStore.insertAfterTileId" class="tp-insert-banner">
      <span>⊕ {{ t('Seleziona un elemento da inserire') }}</span>
      <button class="tp-insert-cancel" @click="builderStore.insertAfterTileId = null">✕</button>
    </div>

    <!-- Tiles tab — V2 layout: 56px rail + 1fr panel -->
    <div v-if="activeTab === 'tiles'" class="olo-sb-body">
      <!-- Rail: vertical category buttons -->
      <div class="olo-sb-rail olo-sb-rail--cats" role="tablist" :aria-label="t('Categorie elementi')">
        <button
          v-for="cat in railCategories"
          :key="cat.id"
          class="olo-sb-rail-btn"
          :class="{ 'on': activeCategory === cat.id && !tileSearch.trim() }"
          role="tab"
          :aria-selected="activeCategory === cat.id"
          :title="cat.label"
          @click="onSelectCategory(cat.id)"
        >
          <span class="bar"></span>
          <span class="ic" v-html="catIcon(cat.id)"></span>
          <span class="lbl">{{ cat.label }}</span>
        </button>
      </div>

      <!-- Panel: header + search + grid -->
      <div class="olo-sb-panel">
        <div class="olo-sb-panel-head olo-sb-panel-head--cats">
          <h3 class="olo-sb-ph-title">
            <span class="t">{{ tileSearch.trim() ? t('Risultati') : activeCategoryLabel }}</span>
            <span class="olo-sb-ph-count">· {{ panelCount }}</span>
          </h3>
          <span class="olo-sb-ph-hint">{{ t('trascina nel canvas') }}</span>
        </div>

        <div class="olo-sb-search">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
          <input v-model="tileSearch" type="text" :placeholder="tileSearch ? '' : t('Cerca in') + ' ' + activeCategoryLabel + '…'" />
          <button v-if="tileSearch" class="ic-x" :title="t('Pulisci')" @click="tileSearch = ''">
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M18 6L6 18M6 6l12 12"/></svg>
          </button>
        </div>

        <div class="olo-sb-grid">
          <!-- Global widgets cards (only when category is _global) -->
          <template v-if="activeCategory === '_global' && !tileSearch.trim()">
            <div
              v-for="gw in tilesStore.globalWidgets"
              :key="'gw-' + gw.id"
              class="olo-sb-card olo-sb-card--global"
              role="button"
              tabindex="0"
              v-olo-draggable="draggableGlobalWidgetOpts(gw.id)"
              @click="addGlobalWidget(gw.id)"
              @keydown.enter.prevent="addGlobalWidget(gw.id)"
              @keydown.space.prevent="addGlobalWidget(gw.id)"
              :title="gw.name"
            >
              <div class="ic" v-html="globeIcon"></div>
              <div class="lbl">{{ gw.name }}</div>
              <button class="del" :title="t('Elimina widget globale')" @click.stop="deleteGlobal(gw.id, gw.name)">×</button>
            </div>
            <div v-if="!tilesStore.globalWidgets.length" class="olo-sb-empty">
              {{ t('Nessun widget globale') }}
            </div>
          </template>

          <!-- Standard tile cards -->
          <template v-else>
            <div
              v-for="tile in displayedTiles"
              :key="(tile.cat || activeCategory) + '-' + tile.type"
              class="olo-sb-card"
              role="button"
              tabindex="0"
              v-olo-draggable="draggableTileOpts(tile.type)"
              @click="addTile(tile.type)"
              @keydown.enter.prevent="addTile(tile.type)"
              @keydown.space.prevent="addTile(tile.type)"
              :title="t(tile.name)"
            >
              <div class="ic" v-html="tileIcon(tile.type)"></div>
              <div class="lbl">{{ t(tile.name) }}</div>
              <div
                v-if="tileSearch.trim() && tile.cat"
                class="bdg"
                :style="{ background: 'color-mix(in srgb, ' + catColor(tile.cat) + ' 13%, transparent)', color: catColor(tile.cat) }"
              >{{ categoryLabel(tile.cat) }}</div>
              <span
                v-if="!tileSearch.trim() && activeCategory !== '_recent' && activeCategory !== '_favorites'"
                class="fav"
                :class="{ 'on': isFavorite(tile.type) }"
                :title="isFavorite(tile.type) ? t('Rimuovi dai preferiti') : t('Aggiungi ai preferiti')"
                @click.stop="toggleFavorite(tile.type)"
              >★</span>
              <span class="grip" aria-hidden="true">
                <svg width="10" height="10" viewBox="0 0 24 24" fill="currentColor"><circle cx="9" cy="6" r="1.5"/><circle cx="15" cy="6" r="1.5"/><circle cx="9" cy="12" r="1.5"/><circle cx="15" cy="12" r="1.5"/><circle cx="9" cy="18" r="1.5"/><circle cx="15" cy="18" r="1.5"/></svg>
              </span>
            </div>
            <div v-if="!displayedTiles.length" class="olo-sb-empty">
              <template v-if="tileSearch.trim()">{{ t('Nessun elemento per') }} "<b>{{ tileSearch }}</b>"</template>
              <template v-else>{{ t('Nessun elemento in questa categoria') }}</template>
            </div>
          </template>
        </div>
      </div>
    </div>

    <!-- Structure tab — V2 layout: 56px rail + 1fr panel -->
    <div v-else class="olo-sb-body olo-sb-body--struct">
      <!-- Rail: zone filters -->
      <div class="olo-sb-rail" role="tablist" aria-label="Filtri vista struttura">
        <button
          v-for="f in structFilters"
          :key="f.id"
          class="olo-sb-rail-btn"
          :class="['tone-' + f.tone, { 'on': structFilter === f.id }]"
          role="tab"
          :aria-selected="structFilter === f.id"
          :title="f.label"
          @click="structFilter = f.id"
        >
          <span class="bar"></span>
          <span class="ic" v-html="f.icon"></span>
          <span class="lbl">{{ f.label }}</span>
          <span v-if="f.count !== null" class="cnt">{{ f.count }}</span>
        </button>
      </div>

      <!-- Panel: header + search + toolbar + tree + breadcrumb -->
      <div class="olo-sb-panel olo-sb-panel--struct">
        <div class="olo-sb-panel-head">
          <span class="dot" style="background: var(--olo-ui-accent)"></span>
          <h3>{{ t('Struttura pagina') }}</h3>
          <span class="cnt">{{ structureCount }}</span>
        </div>

        <div class="olo-sb-search">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
          <input v-model="structSearch" type="text" :placeholder="t('Cerca un blocco…')" />
          <button v-if="structSearch" class="ic-x" :title="t('Pulisci')" @click="structSearch = ''">
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M18 6L6 18M6 6l12 12"/></svg>
          </button>
        </div>

        <div class="olo-sb-tools">
          <button type="button" :title="t('Comprimi tutto')" @click="structureRef?.collapseAll()">
            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="transform:rotate(-90deg)"><polyline points="6 9 12 15 18 9"/></svg>
            {{ t('Comprimi tutto') }}
          </button>
          <button type="button" :title="t('Espandi tutto')" @click="structureRef?.expandAll()">
            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
            {{ t('Espandi tutto') }}
          </button>
          <span class="spc"></span>
          <button
            type="button"
            class="iso"
            :class="{ 'on': onlySelected }"
            :title="t('Mostra solo selezione')"
            @click="onlySelected = !onlySelected"
          >
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
          </button>
        </div>

        <StructureTree
          ref="structureRef"
          :filter="structFilter"
          :search-query="structSearch"
          :only-selected="onlySelected"
          @save-as-template="section => $emit('save-as-template', section)"
        />

        <div v-if="selectedBreadcrumb.length" class="olo-sb-breadcrumb">
          <span class="lbl">{{ t('Selezionato') }}</span>
          <div class="path">
            <template v-for="(item, i) in selectedBreadcrumb" :key="i">
              <span v-if="i < selectedBreadcrumb.length - 1" class="seg" :title="item.label">{{ item.label }}</span>
              <span v-else class="cur">
                <span v-if="item.icon" class="ic" v-html="item.icon"></span>
                {{ item.label }}
              </span>
              <svg
                v-if="i < selectedBreadcrumb.length - 1"
                class="chev"
                width="9"
                height="9"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2.5"
                stroke-linecap="round"
                stroke-linejoin="round"
              ><polyline points="9 6 15 12 9 18"/></svg>
            </template>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { useTilesStore } from '@/stores/tiles';
import { useBuilderStore } from '@/stores/builder';
import { useDnDStore } from '@/stores/dnd';
import { useDragDrop } from '@/composables/useDragDrop';
import { vOloDraggable, makeSidebarPayload, makeGlobalWidgetPayload, setCustomNativeDragPreview } from '@/composables/useDnD';
import { createSection, createRow, createColumn, generateId, CONTAINER_TYPES } from '@/stores/tiles';
import { requestScrollToTile } from '@/utils/scrollToTileChannel';
import { postToPreview } from '@/utils/previewOrigin';
import StructureTree from './StructureTree.vue';
import { t } from '@/i18n';
import { getElementDef } from '@/config/elementRegistry';
import { iconaTile } from '@/config/tileIcons';
import { PALETTE_CATEGORIES, paletteCategory, paletteCategoryOf } from '@/config/paletteCategories';

const tilesStore = useTilesStore();
const builderStore = useBuilderStore();
const dndStore = useDnDStore();
const { handleDropFromSidebar, createTileFromType } = useDragDrop();

const tileSearch = ref('');
const searchResults = computed(() => {
  const q = tileSearch.value.trim().toLowerCase();
  if (!q) return [];
  const all = tilesStore.paletteTiles || [];
  return all
    // Le parole in qualsiasi ordine (prova su olo03, 24 nov: «Pro Slider» non trovava la tile «Pro Slider»).
    .filter(t => { const dove = ((t.name || '') + ' ' + (t.type || '')).toLowerCase(); return q.split(/\s+/).every(w => dove.includes(w)); })
    .map(t => ({ ...t, cat: paletteCategoryOf(t.category) }));
});

import { onUnmounted } from 'vue';

function onOpenElementsPanel() {
  activeTab.value = 'tiles';
}
window.addEventListener('olo:open-elements-panel', onOpenElementsPanel);
onUnmounted(() => {
  window.removeEventListener('olo:open-elements-panel', onOpenElementsPanel);
});

onMounted(() => {
  tilesStore.fetchGlobalWidgets();
});

const activeTab = ref('tiles');
const tilesByCategory = computed(() => tilesStore.tilesByCategory);

// ── Favorites ──
const FAV_KEY = 'olo_favorite_tiles';
const favorites = ref(new Set(JSON.parse(localStorage.getItem(FAV_KEY) || '[]')));

function isFavorite(type) { return favorites.value.has(type); }

function toggleFavorite(type) {
  const s = new Set(favorites.value);
  if (s.has(type)) { s.delete(type); } else { s.add(type); }
  favorites.value = s;
  try { localStorage.setItem(FAV_KEY, JSON.stringify([...s])); } catch {}
}

const favoriteTilesList = computed(() => {
  const all = tilesStore.paletteTiles || [];
  return all.filter(t => favorites.value.has(t.type));
});

// ── Recent tiles ──
const RECENT_KEY = 'olo_recent_tiles';
const MAX_RECENT = 8;
const recentTypes = ref(JSON.parse(localStorage.getItem(RECENT_KEY) || '[]'));

function trackRecent(type) {
  const arr = recentTypes.value.filter(t => t !== type);
  arr.unshift(type);
  if (arr.length > MAX_RECENT) arr.length = MAX_RECENT;
  recentTypes.value = arr;
  try { localStorage.setItem(RECENT_KEY, JSON.stringify(arr)); } catch {}
}

const recentTilesList = computed(() => {
  const all = tilesStore.paletteTiles || [];
  const map = {};
  all.forEach(t => { map[t.type] = t; });
  return recentTypes.value.map(type => map[type]).filter(Boolean);
});

// Collapsible categories — persisted in localStorage
const STORAGE_KEY = 'olo_sidebar_collapsed';
function loadCollapsed() {
  try {
    const saved = localStorage.getItem(STORAGE_KEY);
    return saved ? new Set(JSON.parse(saved)) : new Set();
  } catch { return new Set(); }
}
const collapsedCategories = ref(loadCollapsed());

function toggleCategory(category) {
  const s = new Set(collapsedCategories.value);
  if (s.has(category)) {
    s.delete(category);
  } else {
    s.add(category);
  }
  collapsedCategories.value = s;
  try { localStorage.setItem(STORAGE_KEY, JSON.stringify([...s])); } catch {}
}

function isCategoryOpen(category) {
  return !collapsedCategories.value.has(category);
}

// Categorie della palette (etichette, colori, icone, ordine): src/config/paletteCategories.js.
function categoryLabel(category) {
  if (category === '_recent') return t('Recenti');
  if (category === '_favorites') return t('Preferiti');
  if (category === '_global') return t('Globali');
  return t(paletteCategory(category).label);
}

function catColor(category) {
  if (category === '_recent') return '#8B5CF6';
  if (category === '_favorites') return '#EAB308';
  if (category === '_global') return '#D97706';
  return paletteCategory(category).color;
}

// ── V2 Rail icons: le tre voci speciali (le categorie le prendono dal config) ──
const catIcons = {
  '_recent':    '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>',
  '_favorites': '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>',
  '_global':    '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>',
};

function catIcon(category) {
  return catIcons[category] || paletteCategory(category).icon;
}

const globeIcon = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>';

// ── V2 active category state ──
const ACTIVE_CAT_KEY = 'olo_sb_active_cat';
const activeCategory = ref(localStorage.getItem(ACTIVE_CAT_KEY) || 'essential');

function onSelectCategory(catId) {
  activeCategory.value = catId;
  tileSearch.value = '';
  try { localStorage.setItem(ACTIVE_CAT_KEY, catId); } catch {}
}

// Rail categories: built dynamically from current tile inventory
const railCategories = computed(() => {
  const out = [];
  if (recentTilesList.value.length) {
    out.push({ id: '_recent', label: t('Recenti'), count: recentTilesList.value.length });
  }
  if (favoriteTilesList.value.length) {
    out.push({ id: '_favorites', label: t('Preferiti'), count: favoriteTilesList.value.length });
  }
  for (const { key } of PALETTE_CATEGORIES) {
    const tiles = (tilesByCategory.value || {})[key] || [];
    if (!tiles.length) continue;
    out.push({ id: key, label: categoryLabel(key), count: tiles.length });
  }
  if ((tilesStore.globalWidgets || []).length) {
    out.push({ id: '_global', label: t('Globali'), count: tilesStore.globalWidgets.length });
  }
  return out;
});

// Tiles to display in panel grid (category-scoped or search-scoped)
const displayedTiles = computed(() => {
  if (tileSearch.value.trim()) return searchResults.value;
  if (activeCategory.value === '_recent') return recentTilesList.value;
  if (activeCategory.value === '_favorites') return favoriteTilesList.value;
  if (activeCategory.value === '_global') return [];
  return (tilesByCategory.value || {})[activeCategory.value] || [];
});

const activeCategoryLabel = computed(() => categoryLabel(activeCategory.value));

const panelCount = computed(() => {
  if (tileSearch.value.trim()) return searchResults.value.length;
  if (activeCategory.value === '_global') return (tilesStore.globalWidgets || []).length;
  return displayedTiles.value.length;
});

// ── Structure tab: zone filters ──
const STRUCT_FILTER_KEY = 'olo_sb_struct_filter';
const structFilter = ref(localStorage.getItem(STRUCT_FILTER_KEY) || 'all');
import { watch } from 'vue';
watch(structFilter, v => { try { localStorage.setItem(STRUCT_FILTER_KEY, v); } catch {} });

// V2: live search across nodes + isolation toggle ("show only selected path")
const structSearch = ref('');
const onlySelected = ref(false);
const structureRef = ref(null);

// Breadcrumb path of the currently selected tile
function _findNodePath(nodes, targetId, chain = []) {
  for (const node of (nodes || [])) {
    const newChain = [...chain, node];
    if (node.id === targetId) return newChain;
    if (node.children?.length) {
      const r = _findNodePath(node.children, targetId, newChain);
      if (r) return r;
    }
  }
  return null;
}

const _typeLabels = {
  section: 'Sezione', row: 'Riga', column: 'Colonna', 'inner-columns': 'Colonne', 'inner-column': 'Colonna',
};

const selectedBreadcrumb = computed(() => {
  const id = builderStore.selectedTileId;
  if (!id) return [];
  let path = _findNodePath(tilesStore.headerTiles || [], id);
  let zone = t('Header');
  if (!path) { path = _findNodePath(tilesStore.canvasTiles || [], id); zone = t('Body'); }
  if (!path) { path = _findNodePath(tilesStore.footerTiles || [], id); zone = t('Footer'); }
  if (!path) return [];
  const out = [{ label: zone, icon: '' }];
  for (const node of path) {
    // il nome della tile come la chiama il builder («Schede prodotto»), non il tipo interno («product-cards»)
    const lbl = node.settings?._label || (_typeLabels[node.type] ? t(_typeLabels[node.type]) : ((getElementDef(node.type) || {}).name || node.type));
    const ic = (node === path[path.length - 1]) ? iconaTile(node.type, 14) : '';
    out.push({ label: lbl, icon: ic });
  }
  return out;
});

// Recursive count of leaf elements in a tree
function _countTreeLeaves(nodes) {
  if (!Array.isArray(nodes)) return 0;
  let n = 0;
  for (const node of nodes) {
    const kids = node.children || [];
    if (kids.length === 0) { n += 1; }
    else { n += _countTreeLeaves(kids); }
  }
  return n;
}

const headerCount = computed(() => _countTreeLeaves(tilesStore.headerTiles || []));
const bodyCount   = computed(() => _countTreeLeaves(tilesStore.canvasTiles  || []));
const footerCount = computed(() => _countTreeLeaves(tilesStore.footerTiles  || []));

const structureCount = computed(() => {
  const total = headerCount.value + bodyCount.value + footerCount.value;
  return total === 1 ? `1 ${t('elemento')}` : `${total} ${t('elementi')}`;
});

const structFilters = computed(() => [
  { id: 'all',    icon: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2l9 4.5v11L12 22l-9-4.5v-11z"/><path d="M3 6.5L12 11l9-4.5M12 11v11"/></svg>',
    label: t('Tutto'), tone: 'neutral', count: headerCount.value + bodyCount.value + footerCount.value },
  { id: 'header', icon: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="6" rx="2"/><line x1="3" y1="13" x2="21" y2="13" opacity=".4"/><line x1="3" y1="17" x2="21" y2="17" opacity=".4"/></svg>',
    label: t('Header'), tone: 'info', count: headerCount.value },
  { id: 'body',   icon: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="3" y1="9" x2="21" y2="9"/></svg>',
    label: t('Body'), tone: 'brand', count: bodyCount.value },
  { id: 'footer', icon: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="7" x2="21" y2="7" opacity=".4"/><line x1="3" y1="11" x2="21" y2="11" opacity=".4"/><rect x="3" y="15" width="18" height="6" rx="2"/></svg>',
    label: t('Footer'), tone: 'success', count: footerCount.value },
]);

function tileIcon(type) {
  // Registro unico: src/config/tileIcons.js (anche per Inserisci, Struttura e ricerca).
  return iconaTile(type, 14) || '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="12" cy="12" r="2"/></svg>';
}

/**
 * Factory per le opzioni v-olo-draggable di un tile-type.
 * Richiede un layout snapshot aggiornato dall'iframe prima dell'hit-test.
 */
/**
 * Crea un elemento ghost custom per il drag — card con icona + label del tile,
 * stile coerente con la sidebar ma più spiccato (ombra, rotazione).
 */
function makeTileGhost(iconHtml, labelText, catColor) {
  const ghost = document.createElement('div');
  ghost.className = 'olo-dnd-tile-preview';
  ghost.style.cssText = [
    'display:inline-flex',
    'align-items:center',
    'gap:8px',
    'padding:8px 14px',
    'border-radius:10px',
    'background:#fff',
    'border:2px solid ' + (catColor || '#e8622a'),
    'box-shadow:0 10px 24px rgba(0,0,0,0.18),0 2px 6px rgba(0,0,0,0.1)',
    'font-family:inherit',
    'font-size:11px',
    'font-weight:600',
    'color:#1F2937',
    'transform:rotate(-2deg)',
    'white-space:nowrap',
    'pointer-events:none',
  ].join(';');
  ghost.innerHTML = `
    <span style="display:inline-flex;align-items:center;color:${catColor || '#e8622a'}">${iconHtml}</span>
    <span>${labelText}</span>
  `;
  return ghost;
}

function draggableTileOpts(tileType) {
  return {
    getInitialData: () => makeSidebarPayload(tileType),
    onGenerateDragPreview: ({ nativeSetDragImage, source }) => {
      setCustomNativeDragPreview({
        getOffset: () => ({ x: 16, y: 16 }),
        render: ({ container }) => {
          const srcEl = source.element;
          const iconEl = srcEl.querySelector('.ic, .tp-btn-icon');
          // Le card si chiamano .ic/.lbl dal ridisegno della barra: coi vecchi nomi l'etichetta che segue il mouse
          // mostrava il tipo interno, «button» invece di «Pulsante», e nessuna icona (17 nov 2026).
          const labelEl = srcEl.querySelector('.lbl, .tp-btn-label');
          const catColor = getComputedStyle(srcEl).getPropertyValue('--cat-color').trim() || '#e8622a';
          const ghost = makeTileGhost(
            iconEl?.innerHTML || '',
            labelEl?.textContent || tileType,
            catColor
          );
          container.appendChild(ghost);
          return () => { try { container.removeChild(ghost); } catch (e) {} };
        },
        nativeSetDragImage,
      });
    },
    onDragStart: () => {
      dndStore.startDrag(makeSidebarPayload(tileType));
      // Richiedi layout snapshot fresh dall'iframe
      const iframe = document.querySelector('.olo-live-iframe');
      postToPreview(iframe, { type: 'olo:request-layout' });
    },
    onDrop: () => {
      if (!dndStore.isIdle) dndStore.endDrag();
    },
  };
}

/**
 * Factory per le opzioni v-olo-draggable di un global widget.
 */
function draggableGlobalWidgetOpts(globalId) {
  return {
    getInitialData: () => makeGlobalWidgetPayload(globalId),
    onGenerateDragPreview: ({ nativeSetDragImage, source }) => {
      setCustomNativeDragPreview({
        getOffset: () => ({ x: 16, y: 16 }),
        render: ({ container }) => {
          const srcEl = source.element;
          const labelEl = srcEl.querySelector('.lbl, .tp-btn-label');
          const ghost = makeTileGhost(
            '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>',
            labelEl?.textContent || 'Widget',
            '#D97706'
          );
          container.appendChild(ghost);
          return () => { try { container.removeChild(ghost); } catch (e) {} };
        },
        nativeSetDragImage,
      });
    },
    onDragStart: () => {
      dndStore.startDrag(makeGlobalWidgetPayload(globalId));
      const iframe = document.querySelector('.olo-live-iframe');
      postToPreview(iframe, { type: 'olo:request-layout' });
    },
    onDrop: () => {
      if (!dndStore.isIdle) dndStore.endDrag();
    },
  };
}

function addTile(tileType) {
  trackRecent(tileType);
  // Pragmatic sopprime il click dopo un drag: nessun flag temporale necessario.
  const afterId = builderStore.insertAfterTileId;
  let newId = null;

  if (afterId) {
    // Inserimento esplicito "dopo questa tile" (banner attivo), stessa colonna.
    // createTileFromType applica placeholder di contenuto e crea children per i
    // container (prima veniva costruito a mano → inner-columns senza colonne).
    const newTile = createTileFromType(tileType);
    if (newTile && tilesStore.insertAfter(afterId, newTile)) {
      builderStore.markDirtyForTile(newTile.id);
      builderStore.selectTile(newTile.id);
      newId = newTile.id;
    }
    builderStore.insertAfterTileId = null;
  } else {
    // Inserimento contestuale: con un ELEMENTO foglia selezionato, inserisci
    // subito dopo di esso invece che in fondo alla pagina (dove "sparirebbe").
    const sel = builderStore.selectedTileId ? tilesStore.getTileById(builderStore.selectedTileId) : null;
    const selIsLeaf = sel && !CONTAINER_TYPES.includes(sel.type);
    if (selIsLeaf && tileType !== 'section' && tileType !== 'row') {
      const newTile = createTileFromType(tileType);
      if (newTile && tilesStore.insertAfter(sel.id, newTile)) {
        builderStore.markDirtyForTile(newTile.id);
        builderStore.selectTile(newTile.id);
        newId = newTile.id;
      }
    }
    if (!newId) {
      const created = handleDropFromSidebar(tileType);
      newId = created?.id || builderStore.selectedTileId;
    }
  }

  // Porta la nuova tile in vista + flash: l'occhio la ritrova sempre.
  if (newId) requestScrollToTile(newId);
}

function addGlobalWidget(globalId) {
  const newTile = tilesStore.insertGlobalWidget(globalId);
  if (!newTile) return;
  // Wrap in Section > Row > Column
  const col = createColumn('1-1', [newTile]);
  const row = createRow('100', [col]);
  const section = createSection([row]);
  tilesStore.addTile(section);
  builderStore.isDirty = true;
}

async function deleteGlobal(globalId, name) {
  if (!confirm('Eliminare il widget globale "' + name + '"?\nLe istanze già inserite resteranno ma non saranno più sincronizzate.')) return;
  await tilesStore.deleteGlobalWidget(globalId);
}
</script>

<style scoped>
/* ── Root container ──────────────────────────────────────── */
.olo-sb-root {
  /* Accento CHROME del builder = arancio fisso #e8622a (identità prodotto). Definito qui in
     locale, indipendente da --olo-color-primary (che AIAssistant rimappa col colore del cliente):
     stesso pattern di InspectorField / StyleBoxStack / StyleEffectsStack. */
  --olo-ui-accent: #e8622a;
  height: 100%;
  display: flex;
  flex-direction: column;
  min-width: 0;
  overflow: hidden;
  container-type: inline-size;
}

/* ── Top tabs (Elementi / Struttura) ─────────────────────── */
.sidebar-tabs {
  display: flex;
  height: 38px;
  border-bottom: 1px solid rgba(0, 0, 0, 0.08);
  background: #fff;
  flex-shrink: 0;
}
.sidebar-tab {
  flex: 1;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  padding: 0;
  font-size: 12px;
  font-weight: 500;
  color: #64748b;
  background: none;
  border: none;
  border-bottom: 2px solid transparent;
  cursor: pointer;
  transition: color 0.15s, border-color 0.15s;
  font-family: inherit;
}
.sidebar-tab:hover { color: #1e293b; }
.sidebar-tab--active {
  color: #1e293b;
  border-bottom-color: var(--olo-ui-accent);
}

/* ── Insert-after banner ─────────────────────────────────── */
.tp-insert-banner {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 8px 12px;
  margin: 6px 6px 0;
  background: rgba(232, 98, 42, 0.10);
  border: 1px solid rgba(232, 98, 42, 0.35);
  border-radius: 6px;
  color: #b04217;
  font-size: 12px;
  font-weight: 600;
  animation: tp-insert-pulse 1.5s ease-in-out infinite;
}
@keyframes tp-insert-pulse {
  0%, 100% { opacity: 1; }
  50% { opacity: 0.7; }
}
.tp-insert-cancel {
  background: none;
  border: none;
  color: #b04217;
  cursor: pointer;
  font-size: 14px;
  padding: 0 4px;
  opacity: 0.6;
}
.tp-insert-cancel:hover { opacity: 1; }

/* ── V2 body: rail (56px) + panel (1fr) ──────────────────── */
.olo-sb-body {
  flex: 1;
  display: grid;
  grid-template-columns: 78px 1fr;
  min-height: 0;
  overflow: hidden;
  background: #fff;
}
/* Tab Struttura: rail stretto invariato (le sue label brevi non servono più larghe) */
.olo-sb-body--struct { grid-template-columns: 56px 1fr; }

/* Rail — vertical category buttons */
.olo-sb-rail {
  background: #f9fafb;
  border-right: 1px solid #f1f5f9;
  display: flex;
  flex-direction: column;
  padding: 4px 0;
  overflow-y: auto;
  scrollbar-width: none;
}
.olo-sb-rail::-webkit-scrollbar { display: none; }

.olo-sb-rail-btn {
  position: relative;
  width: 100%;
  height: 56px;
  border: 0;
  background: transparent;
  cursor: pointer;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 3px;
  padding: 0 4px;
  font-family: inherit;
  color: #64748b;
  flex-shrink: 0;
  transition: background-color 0.15s, color 0.15s;
}
.olo-sb-rail-btn .bar {
  position: absolute;
  left: 0;
  top: 8px;
  bottom: 8px;
  width: 2px;
  background: transparent;
  border-radius: 0 2px 2px 0;
  transition: background-color 0.15s;
}
.olo-sb-rail-btn .ic {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 18px;
  height: 18px;
}
.olo-sb-rail-btn .ic :deep(svg) { width: 18px; height: 18px; }
.olo-sb-rail-btn .lbl {
  font-size: 10px;
  font-weight: 500;
  line-height: 1.1;
  text-align: center;
  letter-spacing: 0.1px;
  max-width: 100%;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.olo-sb-rail-btn .cnt {
  position: absolute;
  top: 5px;
  right: 6px;
  font-size: 9px;
  font-weight: 600;
  background: #f1f5f9;
  color: #64748b;
  padding: 1px 5px;
  border-radius: 99px;
  min-width: 14px;
  text-align: center;
  line-height: 1.4;
  font-variant-numeric: tabular-nums;
}
.olo-sb-rail-btn:not(.on):hover {
  color: #1e293b;
  background: rgba(0, 0, 0, 0.02);
}
.olo-sb-rail-btn.on {
  color: #1e293b;
  background: #fff;
}
.olo-sb-rail-btn.on .cnt {
  background: rgba(232, 98, 42, 0.12);
  color: #b04217;
}

/* ── Inserter Elementi: rail coerente ──────────────────────
   Label intere su 2 righe (no troncamento), accento arancio UNICO sulla categoria
   attiva (barretta 3px + icona), niente conteggi sull'icona. Scope --cats: il tab
   Struttura (toni per zona + conteggi) resta invariato. */
.olo-sb-rail--cats .olo-sb-rail-btn {
  height: auto;
  min-height: 60px;
  padding: 8px 4px;
  gap: 5px;
}
.olo-sb-rail--cats .olo-sb-rail-btn .bar { width: 3px; }
.olo-sb-rail--cats .olo-sb-rail-btn .lbl {
  white-space: normal;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow-wrap: anywhere;
  line-height: 1.15;
}
.olo-sb-rail--cats .olo-sb-rail-btn.on {
  box-shadow: inset 0 0 0 1px color-mix(in srgb, var(--olo-ui-accent) 22%, #fff);
}
.olo-sb-rail--cats .olo-sb-rail-btn.on .bar { background: var(--olo-ui-accent); }
.olo-sb-rail--cats .olo-sb-rail-btn.on .ic { color: var(--olo-ui-accent); }

/* Panel — header + search + grid */
.olo-sb-panel {
  display: flex;
  flex-direction: column;
  min-height: 0;
  min-width: 0;
  background: #fff;
}
.olo-sb-panel-head {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 12px 12px 8px;
  flex-shrink: 0;
}
.olo-sb-panel-head .dot {
  width: 8px;
  height: 8px;
  border-radius: 99px;
  flex-shrink: 0;
}
.olo-sb-panel-head h3 {
  margin: 0;
  font-size: 13px;
  font-weight: 700;
  color: #1e293b;
  flex: 0;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.olo-sb-panel-head .cnt {
  background: #f1f5f9;
  color: #64748b;
  font-size: 10px;
  font-weight: 600;
  padding: 1px 7px;
  border-radius: 99px;
  font-variant-numeric: tabular-nums;
  margin-left: auto;
}

/* ── Inserter Elementi: header parlante "Categoria · N" + hint, senza pallino ── */
.olo-sb-panel-head--cats { gap: 0; }
.olo-sb-panel-head--cats .olo-sb-ph-title {
  margin: 0;
  display: flex;
  align-items: baseline;
  gap: 5px;
  min-width: 0;
  flex: 0 1 auto;
  font-size: 13px;
  font-weight: 700;
  color: #1e293b;
}
.olo-sb-panel-head--cats .olo-sb-ph-title .t {
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.olo-sb-panel-head--cats .olo-sb-ph-count {
  color: var(--olo-ui-accent);
  font-weight: 700;
  font-variant-numeric: tabular-nums;
  flex-shrink: 0;
}
.olo-sb-panel-head--cats .olo-sb-ph-hint {
  margin-left: auto;
  padding-left: 10px;
  font-size: 11px;
  color: #94a3b8;
  white-space: nowrap;
  flex-shrink: 0;
}

.olo-sb-search {
  margin: 0 12px 10px;
  padding: 6px 10px;
  display: flex;
  align-items: center;
  gap: 8px;
  background: #f9fafb;
  border: 1px solid #f1f5f9;
  border-radius: 8px;
  flex-shrink: 0;
  transition: border-color 0.15s, background 0.15s, box-shadow 0.15s;
}
/* Il focus lo mostra TUTTA la casella, come la ricerca delle impostazioni nell'inspector:
   bordo d'accento e alone morbido di 3 px. */
.olo-sb-search:focus-within {
  border-color: var(--olo-ui-accent);
  background: #fff;
  box-shadow: 0 0 0 3px color-mix(in srgb, var(--olo-ui-accent) 12%, transparent);
}
.olo-sb-search > svg {
  color: #94a3b8;
  flex-shrink: 0;
}
.olo-sb-search input {
  flex: 1;
  border: 0;
  background: transparent;
  outline: 0;
  font: inherit;
  font-size: 12px;
  color: #1e293b;
  padding: 2px 0;
  min-width: 0;
}
/* Il campo è annegato nella casella: niente anello suo. Senza questa regola vinceva quello di
   forms.css di WordPress (input[type="text"]:focus, box-shadow 1,5 px blu) e dentro la casella
   compariva un rettangolo blu. */
.olo-sb-search input:focus {
  border: 0;
  outline: 0;
  box-shadow: none;
}
.olo-sb-search input::placeholder { color: #94a3b8; }
.olo-sb-search .ic-x {
  background: #f1f5f9;
  border: 0;
  width: 18px;
  height: 18px;
  border-radius: 4px;
  display: grid;
  place-items: center;
  cursor: pointer;
  color: #64748b;
  flex-shrink: 0;
  padding: 0;
}
.olo-sb-search .ic-x:hover { background: #e2e8f0; color: #1e293b; }

/* Grid of cards */
.olo-sb-grid {
  flex: 1;
  overflow-y: auto;
  /* padding-top: spazio per il sollevamento (translateY) + ombra della prima riga di card,
     altrimenti l'overflow le taglia in cima al passaggio del mouse. */
  padding: 8px 12px 14px;
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 8px;
  align-content: start;
}

.olo-sb-card {
  position: relative;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 9px;
  padding: 14px 8px;
  min-height: 104px;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  background: #fff;
  cursor: grab;
  text-align: center;
  font: inherit;
  color: #1e293b;
  font-family: inherit;
  min-width: 0;
  transition: background-color 0.15s, border-color 0.15s, box-shadow 0.15s, transform 0.15s;
  -webkit-user-drag: element;
  user-select: none;
  -webkit-user-select: none;
}
.olo-sb-card:active { cursor: grabbing; }
.olo-sb-card:hover {
  border-color: var(--olo-ui-accent);
  background: rgba(232, 98, 42, 0.04);
  box-shadow: 0 4px 14px -4px color-mix(in srgb, var(--olo-ui-accent) 30%, transparent);
  transform: translateY(-1px);
}
/* Affordance "in trascinamento" (solo CSS, nessuna logica DnD toccata): bordo+ombra arancio,
   translateY e icona piena — l'highlight che il mockup mostra sulla card "Galleria". */
.olo-sb-card:active {
  border-color: var(--olo-ui-accent);
  background: #fff;
  box-shadow: 0 8px 20px -5px color-mix(in srgb, var(--olo-ui-accent) 42%, transparent);
  transform: translateY(-2px);
}
.olo-sb-card:active .ic {
  background: var(--olo-ui-accent);
  color: #fff;
}
.olo-sb-card .ic {
  width: 40px;
  height: 40px;
  border-radius: 8px;
  background: #f1f5f9;
  color: #475569;
  display: grid;
  place-items: center;
  transition: background-color 0.15s, color 0.15s, box-shadow 0.15s;
}
.olo-sb-card .ic :deep(svg) { width: 24px; height: 24px; }
.olo-sb-card:hover .ic {
  background: #fff;
  color: var(--olo-ui-accent);
  box-shadow: 0 1px 2px rgba(16, 24, 40, 0.05);
}
.olo-sb-card .lbl {
  font-size: 11px;
  font-weight: 500;
  line-height: 1.2;
  color: #1e293b;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
  max-width: 100%;
}
.olo-sb-card .bdg {
  font-size: 9px;
  font-weight: 600;
  padding: 1px 6px;
  border-radius: 99px;
  align-self: center;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  line-height: 1.4;
}
.olo-sb-card .fav {
  position: absolute;
  top: 6px;
  right: 6px;
  font-size: 12px;
  line-height: 1;
  color: transparent;
  cursor: pointer;
  transition: color 0.15s, opacity 0.15s;
}
.olo-sb-card:hover .fav { color: #cbd5e1; }
.olo-sb-card .fav.on { color: #f59e0b; }
.olo-sb-card .fav:hover { color: #f59e0b; }

.olo-sb-card .grip {
  position: absolute;
  right: 6px;
  bottom: 6px;
  color: #cbd5e1;
  opacity: 0;
  transition: opacity 0.15s;
  pointer-events: none;
  display: flex;
}
.olo-sb-card:hover .grip { opacity: 1; }

/* Global widget card variant */
.olo-sb-card--global {
  border-color: rgba(217, 119, 6, 0.3);
  background: rgba(217, 119, 6, 0.05);
}
.olo-sb-card--global:hover {
  border-color: #D97706;
  background: rgba(217, 119, 6, 0.10);
}
.olo-sb-card--global .ic {
  background: rgba(217, 119, 6, 0.10);
  color: #b45309;
}
.olo-sb-card--global:hover .ic { background: #fff; color: #d97706; }
.olo-sb-card--global .del {
  position: absolute;
  top: -5px;
  right: -5px;
  width: 16px;
  height: 16px;
  border-radius: 50%;
  background: #dc2626;
  color: #fff;
  border: none;
  font-size: 12px;
  line-height: 1;
  cursor: pointer;
  opacity: 0;
  transition: opacity 0.15s;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 0;
  z-index: 2;
}
.olo-sb-card--global:hover .del { opacity: 1; }
.olo-sb-card--global .del:hover { background: #b91c1c; }

.olo-sb-empty {
  grid-column: 1 / -1;
  padding: 28px 16px;
  text-align: center;
  color: #94a3b8;
  font-size: 12px;
  line-height: 1.5;
}
.olo-sb-empty b { color: #1e293b; font-weight: 600; }

/* Narrow sidebar fallback (< 280px) — single column */
@container (max-width: 280px) {
  .olo-sb-grid { grid-template-columns: 1fr; }
}

/* ── V2 Structure tab ────────────────────────────────────── */
.olo-sb-rail-btn.tone-info.on    { background: #eff6ff; color: #1d4ed8; }
.olo-sb-rail-btn.tone-info.on .bar    { background: #3b82f6; }
.olo-sb-rail-btn.tone-info.on .cnt    { background: #dbeafe; color: #1d4ed8; }

.olo-sb-rail-btn.tone-brand.on   { background: #faf5ff; color: #7e22ce; }
.olo-sb-rail-btn.tone-brand.on .bar   { background: #a855f7; }
.olo-sb-rail-btn.tone-brand.on .cnt   { background: #f3e8ff; color: #7e22ce; }

.olo-sb-rail-btn.tone-success.on { background: #f0fdf4; color: #15803d; }
.olo-sb-rail-btn.tone-success.on .bar { background: #22c55e; }
.olo-sb-rail-btn.tone-success.on .cnt { background: #dcfce7; color: #15803d; }

.olo-sb-rail-btn.tone-neutral.on { background: #fff; color: #1e293b; }
.olo-sb-rail-btn.tone-neutral.on .bar { background: var(--olo-ui-accent); }

.olo-sb-panel--struct {
  display: flex;
  flex-direction: column;
  min-height: 0;
}
.olo-sb-panel--struct :deep(.st-root) {
  flex: 1;
  overflow-y: auto;
  padding: 4px 8px 8px;
  min-height: 0;
}

/* Toolbar (Comprimi/Espandi/Solo selezione) */
.olo-sb-tools {
  display: flex;
  align-items: center;
  gap: 4px;
  padding: 0 12px 8px;
  border-bottom: 1px solid #f1f5f9;
  margin-bottom: 4px;
  flex-shrink: 0;
}
.olo-sb-tools button {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  border: 0;
  background: transparent;
  cursor: pointer;
  font: inherit;
  font-family: inherit;
  font-size: 11px;
  color: #64748b;
  padding: 4px 6px;
  border-radius: 4px;
  transition: background-color 0.12s, color 0.12s;
}
.olo-sb-tools button:hover {
  background: #f1f5f9;
  color: #1e293b;
}
.olo-sb-tools .spc { flex: 1; }
.olo-sb-tools button.iso {
  width: 24px;
  height: 24px;
  padding: 0;
  display: grid;
  place-items: center;
}
.olo-sb-tools button.iso.on {
  background: rgba(232, 98, 42, 0.12);
  color: var(--olo-ui-accent);
}

/* Breadcrumb sticky bottom */
.olo-sb-breadcrumb {
  border-top: 1px solid #f1f5f9;
  background: #f9fafb;
  padding: 6px 12px 8px;
  display: flex;
  flex-direction: column;
  gap: 3px;
  flex-shrink: 0;
}
.olo-sb-breadcrumb .lbl {
  font-size: 9px;
  text-transform: uppercase;
  letter-spacing: 0.06em;
  color: #94a3b8;
  font-weight: 600;
}
.olo-sb-breadcrumb .path {
  display: flex;
  align-items: center;
  gap: 3px;
  font-size: 11px;
  color: #64748b;
  flex-wrap: wrap;
}
.olo-sb-breadcrumb .path .seg {
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  max-width: 80px;
}
.olo-sb-breadcrumb .path .chev {
  color: #cbd5e1;
  flex-shrink: 0;
}
.olo-sb-breadcrumb .path .cur {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  background: rgba(232, 98, 42, 0.12);
  color: var(--olo-ui-accent);
  font-weight: 600;
  padding: 1px 7px;
  border-radius: 99px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  max-width: 140px;
}
.olo-sb-breadcrumb .path .cur .ic {
  display: inline-flex;
  align-items: center;
  flex-shrink: 0;
}
.olo-sb-breadcrumb .path .cur .ic :deep(svg) { width: 11px; height: 11px; }
</style>
