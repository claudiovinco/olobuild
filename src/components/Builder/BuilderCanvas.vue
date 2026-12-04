<template>
  <div class="mb-flex mb-flex-col mb-flex-1 mb-overflow-hidden">
    <!-- ═══ LIVE IFRAME PREVIEW ═══ -->
    <div v-if="builderStore.livePreviewMode" ref="liveWrapRef" class="mb-flex-1 mb-relative mb-overflow-hidden" style="background: #f3f4f6">
      <iframe
        ref="iframeRef"
        :src="iframeSrc"
        class="olo-live-iframe"
        :class="{ 'olo-iframe-no-drag': dndStore.isDragging }"
        :style="iframeStyle"
        allow="autoplay"
      ></iframe>
      <!-- Overlay parent-side Pragmatic: visibile solo durante drag dalla sidebar -->
      <CanvasDragOverlay :iframe-ref="iframeRef" />
      <ContextMenu ref="iframeContextMenuRef" />
    </div>

    <!-- ═══ CLASSIC VUE CANVAS (fallback) ═══ -->
    <div v-else
      ref="canvasRef"
      :class="['mb-flex-1 mb-bg-white', deviceFrame ? 'mb-overflow-hidden' : 'mb-overflow-y-auto', builderStore.cleanMode && !builderStore.previewMode ? 'mb-p-0' : 'mb-p-6']"
      @click.self="onCanvasClick"
    >
      <!-- Device frame wrapper for responsive modes -->
      <div v-if="deviceFrame" class="olo-device-wrapper mb-mx-auto mb-transition-all mb-duration-300" :class="['olo-device--' + deviceType, isLandscape ? 'olo-device--landscape' : '']" :style="deviceWrapperStyle">
        <!-- Device chrome top (webcam) -->
        <div class="olo-device-chrome-top" :class="'olo-device-chrome--' + deviceType">
          <span class="olo-device-webcam"></span>
        </div>
        <!-- Screen area — altezza fissa, il contenuto scrolla dentro -->
        <div class="olo-device-screen-wrap">
          <!-- ═══ Unified: Header zone ═══ -->
          <div v-if="builderStore.unifiedMode && builderStore.headerTemplate && !builderStore.previewMode"
            class="olo-unified-zone olo-unified-zone--header"
            :class="{ 'olo-unified-zone--active': builderStore.activeZone === 'header', 'olo-unified-zone--clean': builderStore.cleanMode }"
            @click.self="onZoneClick('header')"
          >
            <div v-if="!builderStore.cleanMode" class="olo-zone-label">
              <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="6" rx="2"/><line x1="3" y1="13" x2="21" y2="13" opacity="0.3"/><line x1="3" y1="17" x2="21" y2="17" opacity="0.3"/></svg>
              <span>{{ t('Header') }}</span>
            </div>
            <div :class="['olo-template', { 'clean-mode': builderStore.cleanMode }]">
              <OlobuilderGrid zone="header" />
            </div>
          </div>
          <!-- Preview header (non-unified or preview mode) -->
          <div v-else-if="builderStore.previewMode && builderStore.previewHeaderContent" class="olo-preview-header olo-template" v-html="builderStore.previewHeaderContent"></div>

          <!-- ═══ Body zone ═══ -->
          <div
            v-if="builderStore.unifiedMode && !builderStore.previewMode"
            class="olo-unified-zone olo-unified-zone--body"
            :class="{ 'olo-unified-zone--active': builderStore.activeZone === 'body', 'olo-unified-zone--clean': builderStore.cleanMode }"
            @click.self="onZoneClick('body')"
          >
            <div v-if="!builderStore.cleanMode" class="olo-zone-label">
              <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="3" y1="9" x2="21" y2="9"/></svg>
              <span>{{ t('Body') }}</span>
            </div>
            <div
              :class="[canvasClasses, { 'clean-mode': builderStore.cleanMode, 'wireframe-mode': builderStore.wireframeMode }]"
              :style="canvasStyle"
              class="olo-template olo-device-screen mb-mx-auto mb-relative"
            >
              <div
                v-if="pageBg.type !== 'none' && pageBg.overlay_opacity > 0"
                class="mb-absolute mb-inset-0 mb-pointer-events-none"
                :style="{ backgroundColor: pageBg.overlay_color || '#000000', opacity: (pageBg.overlay_opacity || 0) / 100, zIndex: 1 }"
              ></div>
              <div
                v-if="tilesStore.canvasTiles.length === 0"
                class="mb-flex mb-flex-col mb-items-center mb-justify-center mb-h-96 mb-text-gray-500 mb-relative"
                style="z-index: 2"
              >
                <svg class="mb-mb-4 mb-opacity-20" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round">
                  <rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/>
                  <rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>
                </svg>
                <p class="mb-text-lg mb-font-medium">{{ t('Trascina una tile qui per iniziare') }}</p>
              </div>
              <div v-else class="mb-relative" style="z-index: 2">
                <OlobuilderGrid zone="body" />
              </div>
            </div>
          </div>
          <!-- Non-unified body (original) -->
          <div v-else-if="!builderStore.unifiedMode || builderStore.previewMode"
            :class="[canvasClasses, { 'preview-mode': builderStore.previewMode, 'clean-mode': builderStore.cleanMode && !builderStore.previewMode, 'wireframe-mode': builderStore.wireframeMode }]"
            :style="canvasStyle"
            class="olo-template olo-device-screen mb-mx-auto mb-relative"
          >
            <div
              v-if="pageBg.type !== 'none' && pageBg.overlay_opacity > 0"
              class="mb-absolute mb-inset-0 mb-pointer-events-none"
              :style="{ backgroundColor: pageBg.overlay_color || '#000000', opacity: (pageBg.overlay_opacity || 0) / 100, zIndex: 1 }"
            ></div>
            <div
              v-if="tilesStore.canvasTiles.length === 0"
              class="mb-flex mb-flex-col mb-items-center mb-justify-center mb-h-96 mb-text-gray-500 mb-relative"
              style="z-index: 2"
            >
              <svg class="mb-mb-4 mb-opacity-20" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/>
                <rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>
              </svg>
              <p class="mb-text-lg mb-font-medium">{{ t('Trascina una tile qui per iniziare') }}</p>
            </div>
            <div v-else class="mb-relative" style="z-index: 2">
              <OlobuilderGrid />
            </div>
          </div>

          <!-- ═══ Unified: Footer zone ═══ -->
          <div v-if="builderStore.unifiedMode && builderStore.footerTemplate && !builderStore.previewMode"
            class="olo-unified-zone olo-unified-zone--footer"
            :class="{ 'olo-unified-zone--active': builderStore.activeZone === 'footer', 'olo-unified-zone--clean': builderStore.cleanMode }"
            @click.self="onZoneClick('footer')"
          >
            <div v-if="!builderStore.cleanMode" class="olo-zone-label">
              <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="6" rx="2" opacity="0.3"/><line x1="3" y1="13" x2="21" y2="13" opacity="0.3"/><rect x="3" y="17" width="18" height="4" rx="1"/></svg>
              <span>{{ t('Footer') }}</span>
            </div>
            <div :class="['olo-template', { 'clean-mode': builderStore.cleanMode }]">
              <OlobuilderGrid zone="footer" />
            </div>
          </div>
          <!-- Preview footer (non-unified or preview mode) -->
          <div v-else-if="builderStore.previewMode && builderStore.previewFooterContent" class="olo-preview-footer olo-template" v-html="builderStore.previewFooterContent"></div>
        </div>
        <!-- Device chrome bottom (home bar) -->
        <div class="olo-device-chrome-bottom" :class="'olo-device-chrome--' + deviceType">
          <div v-if="deviceType === 'phone'" class="olo-phone-home-bar"></div>
        </div>
      </div>

      <!-- Desktop / no frame -->
      <div v-else>
        <!-- ═══ Unified: Header zone (desktop) ═══ -->
        <div v-if="builderStore.unifiedMode && builderStore.headerTemplate && !builderStore.previewMode"
          class="olo-unified-zone olo-unified-zone--header mb-mx-auto"
          :class="{ 'olo-unified-zone--active': builderStore.activeZone === 'header', 'olo-unified-zone--clean': builderStore.cleanMode }"
          @click.self="onZoneClick('header')"
        >
          <div v-if="!builderStore.cleanMode" class="olo-zone-label">
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="6" rx="2"/><line x1="3" y1="13" x2="21" y2="13" opacity="0.3"/><line x1="3" y1="17" x2="21" y2="17" opacity="0.3"/></svg>
            <span>{{ t('Header') }}</span>
          </div>
          <div :class="['olo-template', { 'clean-mode': builderStore.cleanMode }]">
            <OlobuilderGrid zone="header" />
          </div>
        </div>
        <!-- Preview header -->
        <div v-else-if="builderStore.previewMode && builderStore.previewHeaderContent" class="olo-preview-header olo-template mb-mx-auto" v-html="builderStore.previewHeaderContent"></div>

        <!-- ═══ Body zone (desktop) ═══ -->
        <div v-if="builderStore.unifiedMode && !builderStore.previewMode"
          class="olo-unified-zone olo-unified-zone--body mb-mx-auto"
          :class="{ 'olo-unified-zone--active': builderStore.activeZone === 'body', 'olo-unified-zone--clean': builderStore.cleanMode }"
          @click.self="onZoneClick('body')"
        >
          <div v-if="!builderStore.cleanMode" class="olo-zone-label">
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="3" y1="9" x2="21" y2="9"/></svg>
            <span>{{ t('Body') }}</span>
          </div>
          <div
            :class="[canvasClasses, { 'clean-mode': builderStore.cleanMode, 'wireframe-mode': builderStore.wireframeMode }]"
            :style="canvasStyle"
            class="olo-template mb-mx-auto mb-min-h-full mb-transition-all mb-duration-300 mb-relative mb-overflow-hidden"
          >
            <div
              v-if="pageBg.type !== 'none' && pageBg.overlay_opacity > 0"
              class="mb-absolute mb-inset-0 mb-pointer-events-none"
              :style="{ backgroundColor: pageBg.overlay_color || '#000000', opacity: (pageBg.overlay_opacity || 0) / 100, zIndex: 1 }"
            ></div>
            <div
              v-if="tilesStore.canvasTiles.length === 0"
              class="mb-flex mb-flex-col mb-items-center mb-justify-center mb-h-96 mb-text-gray-500 mb-relative"
              style="z-index: 2"
            >
              <svg class="mb-mb-4 mb-opacity-20" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/>
                <rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>
              </svg>
              <p class="mb-text-lg mb-font-medium">{{ t('Trascina una tile qui per iniziare') }}</p>
              <p class="mb-text-sm mb-mt-1 mb-opacity-60">{{ t('Trascina le tile dalla barra laterale a sinistra') }}</p>
            </div>
            <div v-else class="mb-relative" style="z-index: 2">
              <OlobuilderGrid zone="body" />
            </div>
          </div>
        </div>
        <!-- Non-unified body (original) -->
        <div v-else-if="!builderStore.unifiedMode || builderStore.previewMode"
          :class="[canvasClasses, { 'preview-mode': builderStore.previewMode, 'clean-mode': builderStore.cleanMode && !builderStore.previewMode, 'wireframe-mode': builderStore.wireframeMode }]"
          :style="canvasStyle"
          class="olo-template mb-mx-auto mb-min-h-full mb-transition-all mb-duration-300 mb-relative mb-overflow-hidden"
        >
          <div
            v-if="pageBg.type !== 'none' && pageBg.overlay_opacity > 0"
            class="mb-absolute mb-inset-0 mb-pointer-events-none"
            :style="{ backgroundColor: pageBg.overlay_color || '#000000', opacity: (pageBg.overlay_opacity || 0) / 100, zIndex: 1 }"
          ></div>
          <div
            v-if="tilesStore.canvasTiles.length === 0"
            class="mb-flex mb-flex-col mb-items-center mb-justify-center mb-h-96 mb-text-gray-500 mb-relative"
            style="z-index: 2"
          >
            <svg class="mb-mb-4 mb-opacity-20" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round">
              <rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/>
              <rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>
            </svg>
            <p class="mb-text-lg mb-font-medium">{{ t('Trascina una tile qui per iniziare') }}</p>
            <p class="mb-text-sm mb-mt-1 mb-opacity-60">{{ t('Trascina le tile dalla barra laterale a sinistra') }}</p>
          </div>
          <div v-else class="mb-relative" style="z-index: 2">
            <OlobuilderGrid />
          </div>
        </div>

        <!-- ═══ Unified: Footer zone (desktop) ═══ -->
        <div v-if="builderStore.unifiedMode && builderStore.footerTemplate && !builderStore.previewMode"
          class="olo-unified-zone olo-unified-zone--footer mb-mx-auto"
          :class="{ 'olo-unified-zone--active': builderStore.activeZone === 'footer', 'olo-unified-zone--clean': builderStore.cleanMode }"
          @click.self="onZoneClick('footer')"
        >
          <div v-if="!builderStore.cleanMode" class="olo-zone-label">
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="6" rx="2" opacity="0.3"/><line x1="3" y1="13" x2="21" y2="13" opacity="0.3"/><rect x="3" y="17" width="18" height="4" rx="1"/></svg>
            <span>{{ t('Footer') }}</span>
          </div>
          <div :class="['olo-template', { 'clean-mode': builderStore.cleanMode }]">
            <OlobuilderGrid zone="footer" />
          </div>
        </div>
        <!-- Preview footer -->
        <div v-else-if="builderStore.previewMode && builderStore.previewFooterContent" class="olo-preview-footer olo-template mb-mx-auto" v-html="builderStore.previewFooterContent"></div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { t } from '@/i18n';
import { ref, computed, watch, watchEffect, onMounted, onUnmounted } from 'vue';
import { useBuilderStore } from '@/stores/builder';
import { useTilesStore } from '@/stores/tiles';
import { useStylesStore } from '@/stores/styles';
import { useDnDStore } from '@/stores/dnd';
import { useInlineEdit } from '@/composables/useInlineEdit';
import { useIframeBridge } from '@/composables/useIframeBridge';
import { useDragDrop } from '@/composables/useDragDrop';
import { useDragMonitor, useAutoScroll, installDnDSafetyNet, isOloData } from '@/composables/useDnD';
import OlobuilderGrid from '@/components/Grid/OlobuilderGrid.vue';
import ContextMenu from '@/components/Builder/ContextMenu.vue';
import CanvasDragOverlay from '@/components/Builder/CanvasDragOverlay.vue';

const canvasRef = ref(null);
const iframeRef = ref(null);
const iframeContextMenuRef = ref(null);
// Contenitore dell'iframe: la sua misura serve a dare all'iframe una larghezza in px
// e a centrarlo a mano (vedi iframeStyle).
const liveWrapRef = ref(null);
const liveWrap = ref({ w: 0, h: 0 });
let liveWrapObserver = null;
watch(liveWrapRef, (el) => {
  if (liveWrapObserver) { liveWrapObserver.disconnect(); liveWrapObserver = null; }
  if (!el) return;
  const misura = () => { liveWrap.value = { w: el.clientWidth, h: el.clientHeight }; };
  misura();
  if (typeof ResizeObserver !== 'undefined') {
    liveWrapObserver = new ResizeObserver(misura);
    liveWrapObserver.observe(el);
  }
}, { flush: 'post' });
const emit = defineEmits(['zone-click']);
useInlineEdit(canvasRef);

const builderStore = useBuilderStore();
const tilesStore = useTilesStore();
const stylesStore = useStylesStore();
const dndStore = useDnDStore();
// La transizione solo quando cambiano dispositivo o zoom: mentre si trascina il bordo
// di un pannello la larghezza segue il contenitore a ogni frame e non deve inseguirlo.
const animaGeometria = ref(false);
let animaTimer = null;
watch(() => [builderStore.viewMode, builderStore.canvasZoom], () => {
  animaGeometria.value = true;
  clearTimeout(animaTimer);
  animaTimer = setTimeout(() => { animaGeometria.value = false; }, 350);
});
const { applyPragmaticDrop } = useDragDrop();

// Safety net globale DnD: Esc, blur, visibilitychange, pagehide, pointercancel
installDnDSafetyNet();

// Monitor globale Pragmatic: dispatcher unificato per tutti i drop del canvas
// (sidebar, Grid, StructureTree). Sempre montato perché BuilderCanvas
// è sempre montato quando il builder è attivo.
useDragMonitor({
  canMonitor: ({ source }) => isOloData(source.data),
  onDrop: (arg) => {
    applyPragmaticDrop(arg);
    if (!dndStore.isIdle) dndStore.endDrag();
  },
});

// Auto-scroll del canvas Vue classico durante un drag (in live preview il
// canvasRef non esiste e la risoluzione lazy ritorna null → no-op; lo scroll
// dell'iframe è gestito da CanvasDragOverlay via postMessage).
// Con device frame attivo il contenitore scrollabile è lo screen-wrap interno.
useAutoScroll(
  () => {
    const c = canvasRef.value;
    if (!c) return null;
    return c.querySelector('.olo-device-screen-wrap') || c;
  },
  { getAllowedAxis: () => 'vertical' }
);

// ── Live iframe preview ──
const { iframeReady, iframeHeight, postToIframe } = useIframeBridge(iframeRef);

// Cache-buster FISSATO all'apertura del template (e a ogni cambio di template): prima seguiva updated_at, che cambia a
// OGNI salvataggio, e l'anteprima si ricaricava dopo ogni «Salva»: un secondo di «Pagina vuota» e il canvas che tornava
// in cima alla pagina (16 nov 2026). Il contenuto lo manda comunque il builder (renderFull, col CSS della pagina).
const bustFissato = { id: null, v: '' };

const iframeSrc = computed(() => {
  const base = window.oloData?.siteInfo?.home_url || window.oloData?.home_url || window.location.origin;
  // Passa il template_id al PHP serve_builder_iframe: se trova un post che usa
  // questo template, redirezionerà l'iframe al permalink reale (in modo che
  // header/footer/regole vengano applicati come in produzione).
  const tplId = builderStore.currentTemplate?.id || 0;
  // Cache-buster da updated_at del template all'apertura: evita che il browser serva una response cached vecchia
  // (es. 403 dopo cambio capability), senza ricaricare l'anteprima a ogni salvataggio.
  if (bustFissato.id !== tplId) {
    bustFissato.id = tplId;
    bustFissato.v = builderStore.currentTemplate?.updated_at || '';
  }
  const buster = bustFissato.v ? '&v=' + encodeURIComponent(bustFissato.v) : '';
  // Pagina per cui il builder ha risolto header e footer (oloData.resolvedZones):
  // il PHP porta l'iframe lì, così il canvas mostra le zone che si modificano.
  // Sempre, anche 0 (olo_ctx): il contesto vale per tutta la sessione, e il PHP
  // non cerca un'altra pagina quando un salvataggio ne crea una collegata.
  const risolte = window.oloData?.resolvedZones;
  const pagina = Math.max(0, parseInt(risolte?.postId, 10) || 0);
  const post = tplId && risolte && typeof risolte === 'object' ? '&olo_ctx=1&olo_post=' + pagina : '';
  return base + '?olo_builder_iframe=1' + (tplId ? '&olo_tpl=' + tplId : '') + post + buster;
});

// Una sola geometria per l'iframe, a ogni zoom e dispositivo: larghezza in px, scala da
// in alto a sinistra e posizione esplicita (centrato). Prima scalava attorno al centro
// mentre in Desktop stava a sinistra: a 200% il primo quarto della pagina usciva dal
// contenitore (tagliato), e sotto il 100% maxWidth impediva di vedere una pagina più
// larga. Overlay di drop e menu contestuale leggono la posizione vera dell'iframe.
const iframeStyle = computed(() => {
  const mode = builderStore.viewMode;
  const zoom = builderStore.canvasZoom / 100;
  const { w: cw, h: ch } = liveWrap.value;
  // Le larghezze dei dispositivi sono i breakpoint della pagina (le stesse soglie delle
  // media query del renderer). Desktop = tutto lo spazio del canvas.
  const bp = (builderStore.pageSettings && builderStore.pageSettings.breakpoints) || {};
  const base = {
    position: 'absolute',
    top: '0',
    border: 'none',
    display: 'block',
    transition: animaGeometria.value ? 'width 0.3s ease, left 0.3s ease, height 0.3s ease, transform 0.3s ease' : 'none',
    background: '#fff',
  };
  if (!cw) {
    // Prima della prima misura del contenitore: tutto lo spazio, senza scala.
    return { ...base, left: '0', width: '100%', height: '100%' };
  }
  const spazio = cw / zoom; // larghezza logica che riempie il canvas alla scala attuale
  let w = spazio;
  if (mode !== 'desktop' && bp[mode] != null) {
    // Mai più larga dello spazio (come prima a zoom 100%); a zoom ridotto il
    // dispositivo si vede alla sua larghezza vera.
    w = Math.min(parseInt(bp[mode], 10) || spazio, spazio);
  }
  const left = Math.max(0, (cw - w * zoom) / 2);
  const style = { ...base, left: left + 'px', width: w + 'px', height: (ch / zoom) + 'px' };
  if (zoom !== 1) {
    style.transform = `scale(${zoom})`;
    style.transformOrigin = 'top left';
  }
  return style;
});

// Hit-test + drop handling spostati in CanvasDragOverlay.vue (il sistema Pragmatic
// usa un overlay parent-side come drop target unico durante il drag sidebar→iframe).

// ── Context menu from iframe ──
watch(() => builderStore._iframeContextMenu, (ctx) => {
  if (ctx && (ctx.tileId || ctx.pagina) && iframeContextMenuRef.value) {
    iframeContextMenuRef.value.open({ clientX: ctx.x, clientY: ctx.y, preventDefault() {}, stopPropagation() {} }, ctx.tileId, ctx.pagina);
    builderStore._iframeContextMenu = null;
  }
});
watch(() => builderStore._chiudiMenuRapido, () => { iframeContextMenuRef.value?.close?.(); });


// Live style system: inject CSS into <head> reactively
const styleEl = document.createElement('style');
styleEl.id = 'olo-live-styles';
document.head.appendChild(styleEl);

watchEffect(() => {
  styleEl.textContent = stylesStore.cssVariables;
});

// Load frontend CSS (UIkit, frontend.css, style system) when preview is active
const previewCssEls = [];
watch(() => builderStore.previewMode, (active) => {
  // Cleanup previous
  previewCssEls.forEach(el => el.remove());
  previewCssEls.length = 0;
  // Canvas live: la pagina è nell'iframe, coi suoi stili; qui toccherebbero il builder.
  if (builderStore.livePreviewMode) return;

  if (active) {
    // Inject external CSS URLs from server
    for (const url of builderStore.previewCssUrls) {
      const link = document.createElement('link');
      link.rel = 'stylesheet';
      link.className = 'olo-preview-css';
      link.href = url;
      document.head.appendChild(link);
      previewCssEls.push(link);
    }
    // Inject inline CSS (style system: fonts, custom properties, etc.)
    const inlineParts = [];
    if (builderStore.previewInlineCss) {
      inlineParts.push(builderStore.previewInlineCss);
    }
    // Hide interactive overlays/modals inside preview header/footer
    inlineParts.push(`
      .olo-preview-header .olo-ls-overlay,
      .olo-preview-footer .olo-ls-overlay,
      .olo-preview-header .olo-ls-dropdown,
      .olo-preview-footer .olo-ls-dropdown,
      .olo-preview-header .uk-modal,
      .olo-preview-footer .uk-modal,
      .olo-preview-header .uk-offcanvas,
      .olo-preview-footer .uk-offcanvas,
      .olo-preview-header .uk-drop,
      .olo-preview-footer .uk-drop,
      .olo-preview-header .uk-dropdown,
      .olo-preview-footer .uk-dropdown,
      .olo-preview-header .olo-ls-modal-hint,
      .olo-preview-footer .olo-ls-modal-hint { display: none !important; }
    `);
    if (inlineParts.length) {
      const style = document.createElement('style');
      style.className = 'olo-preview-css';
      style.textContent = inlineParts.join('\n');
      document.head.appendChild(style);
      previewCssEls.push(style);
    }
  }
});

onUnmounted(() => {
  if (liveWrapObserver) liveWrapObserver.disconnect();
  styleEl.remove();
  previewCssEls.forEach(el => el.remove());
  previewCssEls.length = 0;
});

const pageBg = computed(() => builderStore.pageSettings.page_bg);

const canvasClasses = computed(() => {
  const maxW = builderStore.pageSettings.content_max_width || 1200;
  const mode = builderStore.viewMode;
  if (mode === 'desktop' || mode === 'widescreen') {
    if (maxW >= 9999) return 'mb-max-w-full';
    return '';
  }
  // Responsive modes use inline max-width via canvasStyle
  return '';
});

const canvasStyle = computed(() => {
  const style = {};
  const maxW = builderStore.pageSettings.content_max_width || 1200;
  const bg = pageBg.value;

  // Dynamic max-width
  const mode = builderStore.viewMode;
  const bp = builderStore.pageSettings.breakpoints || {};
  if (mode === 'desktop' && maxW < 9999) {
    style.maxWidth = `${maxW}px`;
  } else if (mode === 'widescreen') {
    style.maxWidth = `${bp.widescreen || 1400}px`;
  } else if (mode === 'tablet_landscape') {
    style.maxWidth = `${bp.tablet_landscape || 1200}px`;
  } else if (mode === 'tablet') {
    style.maxWidth = `${bp.tablet || 960}px`;
  } else if (mode === 'mobile_landscape') {
    style.maxWidth = `${bp.mobile_landscape || 640}px`;
  } else if (mode === 'mobile') {
    style.maxWidth = `${bp.mobile || 480}px`;
  }

  // Page background
  if (bg.type === 'solid') {
    style.backgroundColor = bg.color || '#ffffff';
  } else if (bg.type === 'gradient') {
    style.background = `linear-gradient(${bg.gradient_angle || 180}deg, ${bg.gradient_from || '#ffffff'}, ${bg.gradient_to || '#000000'})`;
  } else if (bg.type === 'image' && bg.image_url) {
    style.backgroundImage = `url(${bg.image_url})`;
    style.backgroundSize = bg.image_size || 'cover';
    style.backgroundPosition = bg.image_position || 'center center';
    style.backgroundRepeat = 'no-repeat';
  } else {
    // Use style system background color, fallback to light gray
    style.backgroundColor = stylesStore.colors.background || '#f8f9fa';
    style.color = stylesStore.colors.text || '#333333';
  }

  // Container queries for responsive preview
  style.containerType = 'inline-size';
  style.containerName = 'olo-canvas';

  return style;
});

const deviceFrame = computed(() => {
  const mode = builderStore.viewMode;
  return mode === 'mobile' || mode === 'mobile_landscape' || mode === 'tablet' || mode === 'tablet_landscape';
});

const deviceType = computed(() => {
  const mode = builderStore.viewMode;
  if (mode === 'mobile' || mode === 'mobile_landscape') return 'phone';
  return 'tablet';
});

const isLandscape = computed(() => {
  const mode = builderStore.viewMode;
  return mode === 'mobile_landscape' || mode === 'tablet_landscape';
});

// Proporzioni reali medie dei dispositivi (CSS pixels)
// Risoluzioni CSS reali: FHD phone 1920×1080 (CSS ~640×360 @3x), iPad 1024×768
const deviceWrapperStyle = computed(() => {
  const style = {};
  const mode = builderStore.viewMode;
  const bp = builderStore.pageSettings.breakpoints || {};
  const bezel = 16;
  let w = 480;
  if (mode === 'tablet_landscape') w = bp.tablet_landscape || 1024;
  else if (mode === 'tablet') w = bp.tablet || 768;
  else if (mode === 'mobile_landscape') w = bp.mobile_landscape || 640;
  else if (mode === 'mobile') w = bp.mobile || 390;
  style.maxWidth = `${w + bezel * 2}px`;
  style.padding = `0 ${bezel}px`;
  if (mode === 'tablet_landscape') {
    // iPad landscape 1024×768: ratio 4:3
    style.height = `min(${Math.round(w * 0.75)}px, calc(100vh - 120px))`;
  } else if (mode === 'mobile_landscape') {
    // Smartphone FHD landscape: 16:9
    style.height = `min(${Math.round(w * 0.5625)}px, calc(100vh - 120px))`;
  } else if (mode === 'tablet') {
    // iPad portrait 768×1024: ratio 3:4
    style.height = `min(${Math.round(w * 1.33)}px, calc(100vh - 120px))`;
  } else {
    // Smartphone portrait: 9:16
    style.height = `min(${Math.round(w * 1.78)}px, calc(100vh - 120px))`;
  }
  return style;
});

function onCanvasClick() {
  builderStore.togglePageSettings();
}

function onZoneClick(zone) {
  builderStore.setActiveZone(zone);
}
</script>

<style scoped>
/* === Device Frame === */
.olo-device-wrapper {
  display: flex;
  flex-direction: column;
  height: calc(100vh - 120px);
  border-radius: 28px;
  background: linear-gradient(160deg, #2a2a2a 0%, #111 40%, #1a1a1a 100%);
  box-shadow:
    0 30px 60px -15px rgba(0, 0, 0, 0.5),
    0 0 0 1px rgba(255, 255, 255, 0.08),
    inset 0 1px 0 rgba(255, 255, 255, 0.1),
    inset 0 -1px 0 rgba(255, 255, 255, 0.04);
}
.olo-device--phone {
  border-radius: 40px;
}
.olo-device--landscape {
  border-radius: 24px;
}
.olo-device--phone.olo-device--landscape {
  border-radius: 28px;
}

/* Screen wrap — occupa tutto lo spazio tra top e bottom chrome */
.olo-device-screen-wrap {
  flex: 1;
  overflow-y: auto;
  overflow-x: hidden;
  min-height: 0;
}
.olo-device-screen {
  min-height: 100%;
}

/* === Chrome Top (webcam) === */
.olo-device-chrome-top {
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}
.olo-device-chrome--phone.olo-device-chrome-top {
  height: 40px;
}
.olo-device-chrome--tablet.olo-device-chrome-top {
  height: 28px;
}
.olo-device-webcam {
  width: 10px;
  height: 10px;
  border-radius: 50%;
  background: radial-gradient(circle at 30% 30%, #3a3a4a, #0a0a12);
  box-shadow: 0 0 0 2px #222, 0 0 6px rgba(59, 130, 246, 0.15);
}
.olo-device-chrome--phone .olo-device-webcam {
  width: 12px;
  height: 12px;
}

/* === Chrome Bottom === */
.olo-device-chrome-bottom {
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}
.olo-device-chrome--phone.olo-device-chrome-bottom {
  height: 28px;
  padding-bottom: 6px;
}
.olo-device-chrome--tablet.olo-device-chrome-bottom {
  height: 20px;
}
.olo-phone-home-bar {
  width: 110px;
  height: 5px;
  border-radius: 3px;
  background: #444;
}

/* === Preview header/footer (rendered HTML from PHP) === */
.olo-preview-header,
.olo-preview-footer {
  pointer-events: none;
  position: relative;
}
.olo-preview-header {
  border-bottom: 2px dashed rgba(232, 98, 42, 0.3);
}
.olo-preview-footer {
  border-top: 2px dashed rgba(232, 98, 42, 0.3);
}

/* === Unified Editing Zones === */
.olo-unified-zone {
  position: relative;
  transition: box-shadow 0.2s, border-color 0.2s;
}
.olo-unified-zone--header {
  border-bottom: 2px dashed rgba(59, 130, 246, 0.25);
}
.olo-unified-zone--body {
  min-height: 200px;
}
.olo-unified-zone--footer {
  border-top: 2px dashed rgba(59, 130, 246, 0.25);
}
.olo-unified-zone--active {
  box-shadow: inset 0 0 0 2px rgba(232, 98, 42, 0.35);
}
.olo-unified-zone--active.olo-unified-zone--header {
  border-bottom-color: rgba(232, 98, 42, 0.5);
}
.olo-unified-zone--active.olo-unified-zone--footer {
  border-top-color: rgba(232, 98, 42, 0.5);
}

/* Zone label */
.olo-zone-label {
  position: sticky;
  top: 0;
  z-index: 30;
  display: flex;
  align-items: center;
  gap: 5px;
  padding: 3px 10px;
  font-size: 10px;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  color: #9CA3AF;
  background: rgba(17, 24, 39, 0.85);
  backdrop-filter: blur(8px);
  border-bottom: 1px solid rgba(255, 255, 255, 0.06);
  cursor: pointer;
  user-select: none;
}
.olo-unified-zone--active .olo-zone-label {
  color: #F6A06B;
  background: rgba(232, 98, 42, 0.12);
  border-bottom-color: rgba(232, 98, 42, 0.2);
}
.olo-zone-label:hover {
  color: #C8CCD0;
}

/* Clean mode: zones merge seamlessly — zero gap */
.olo-unified-zone--clean {
  box-shadow: none !important;
  margin: 0 !important;
  padding: 0 !important;
}
.olo-unified-zone--clean.olo-unified-zone--header {
  border-bottom: none;
}
.olo-unified-zone--clean.olo-unified-zone--footer {
  border-top: none;
}
/* In clean mode, subtle separator on hover between zones */
.olo-unified-zone--clean:hover {
  outline: 1px dashed rgba(232, 98, 42, 0.15);
  outline-offset: -1px;
}
.olo-unified-zone--clean.olo-unified-zone--active {
  outline: 1px dashed rgba(232, 98, 42, 0.3);
  outline-offset: -1px;
}
/* Reduce gap between zones in normal editing mode */
.olo-unified-zone--header + .olo-unified-zone--body {
  margin-top: 0;
}
.olo-unified-zone--body + .olo-unified-zone--footer {
  margin-top: 0;
}
/* === Live iframe preview === */
.olo-live-iframe {
  border: none;
  display: block;
  background: #fff;
}

/* Disable iframe pointer events during sidebar drag */
.olo-iframe-no-drag {
  pointer-events: none !important;
}

/* === Wireframe / Gabbia mode === */
.wireframe-mode :deep(.olo-section-body) {
  outline: 2px dashed rgba(245, 158, 11, 0.35) !important;
  outline-offset: -2px;
  position: relative;
}
.wireframe-mode :deep(.olo-row-block) {
  outline: 1px dashed rgba(232, 98, 42, 0.35) !important;
  outline-offset: -1px;
}
.wireframe-mode :deep(.olo-grid-cell) {
  outline: 1px solid rgba(59, 130, 246, 0.2) !important;
  outline-offset: -1px;
}
.wireframe-mode :deep(.olo-grid-cell:hover) {
  outline-color: rgba(59, 130, 246, 0.5) !important;
}
.wireframe-mode :deep(.olo-section-bar)::after {
  content: 'SEZIONE';
  font-size: 9px;
  font-weight: 700;
  letter-spacing: 1px;
  color: rgba(245, 158, 11, 0.6);
  margin-left: 8px;
}
.wireframe-mode :deep(.olo-row-bar)::after {
  content: 'RIGA';
  font-size: 9px;
  font-weight: 700;
  letter-spacing: 1px;
  color: rgba(232, 98, 42, 0.5);
  margin-left: 8px;
}
</style>
