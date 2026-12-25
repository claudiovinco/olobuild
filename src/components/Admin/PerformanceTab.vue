<template>
  <div class="cfg-page-head">
    <div>
      <h1>{{ t('Performance') }} <em>{{ t('& Cache') }}</em></h1>
      <p>{{ t('Ottimizzazioni che migliorano i Core Web Vitals senza toccare il design. Critical CSS, defer JS, lazy load, resource hints.') }}</p>
    </div>
    <div class="head-actions">
      <button class="cfg-btn cfg-btn-secondary" @click="purgeAll" :disabled="purging">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-3-6.7l3 2.7"/><path d="M21 3v6h-6"/></svg>
        {{ t('Svuota tutto') }}
      </button>
    </div>
  </div>

  <!-- Stato cache -->
  <div class="cfg-card">
    <div class="cfg-card-head">
      <div class="head-ic">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 14 8 10"/><circle cx="12" cy="14" r="9"/><path d="M3 14a9 9 0 0 1 18 0"/></svg>
      </div>
      <div>
        <h3>{{ t('Stato cache') }}</h3>
        <p>{{ t('Ultimo svuotamento') }}: {{ stats.last_purge || '—' }}</p>
      </div>
      <div class="head-actions">
        <button class="cfg-btn cfg-btn-secondary" @click="regenerateCache">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-3-6.7l3 2.7"/><path d="M21 3v6h-6"/></svg>
          {{ t('Rigenera critical CSS') }}
        </button>
      </div>
    </div>
    <div class="cfg-card-body">
      <div class="usage-grid">
        <div class="usage-card">
          <div class="usage-label">{{ t('Pagine in cache') }}</div>
          <div class="usage-value">{{ stats.fpc.pagine }}</div>
          <div class="usage-trend">{{ stats.fpc.attiva ? stats.fpc_size : t('Full-page cache non attiva') }}</div>
        </div>
        <div class="usage-card">
          <div class="usage-label">{{ t('File CSS') }}</div>
          <div class="usage-value">{{ stats.css_files }}</div>
          <div class="usage-trend">{{ stats.css_size }}</div>
        </div>
        <div class="usage-card">
          <div class="usage-label">{{ t('Critical CSS') }}</div>
          <div class="usage-value">{{ stats.critical_pages }}</div>
          <div class="usage-trend">{{ form.critical_css_enabled ? t('pagine generate') : t('spento') }}</div>
        </div>
        <div class="usage-card">
          <div class="usage-label">{{ t('Flag attivi') }}</div>
          <div class="usage-value">{{ activeFlags }}<span class="of-total">/{{ FLAG_KEYS.length }}</span></div>
          <div class="usage-trend">{{ t('configurati') }}</div>
        </div>
      </div>
    </div>
  </div>

  <!-- Critical CSS -->
  <div class="cfg-card">
    <div class="cfg-card-head">
      <div class="head-ic">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/></svg>
      </div>
      <div>
        <h3>{{ t('Critical CSS') }} <InfoTip :titolo="t('Critical CSS')" :testo="t('Inietta inline il CSS above-the-fold per ogni pagina, defera il resto. Boost diretto su FCP e LCP.')" /></h3>
      </div>
    </div>
    <div class="cfg-card-body tight">
      <div class="cfg-row">
        <div class="label-col">
          <label>{{ t('Abilita Critical CSS') }}</label>
          <InfoTip :titolo="t('Abilita Critical CSS')" :testo="t('Genera e inietta il CSS critico per ogni pagina visitata.')" />
        </div>
        <div class="control-col"><button class="cfg-switch" :class="{ 'is-on': form.critical_css_enabled }" @click="set('critical_css_enabled', !form.critical_css_enabled)" role="switch"></button></div>
      </div>
      <div class="cfg-row">
        <div class="label-col">
          <label>{{ t('Durata cache (giorni)') }}</label>
          <InfoTip :titolo="t('Durata cache (giorni)')" :testo="t('Dopo quanti giorni il critical CSS viene rigenerato. Invalidato comunque al save di un template.')" />
        </div>
        <div class="control-col">
          <CfgNumber :min="1" :max="30" :suffix="t('giorni')" :model-value="form.critical_css_ttl" @update:model-value="set('critical_css_ttl', $event)" />
        </div>
      </div>
      <div class="cfg-row no-divider">
        <div class="label-col">
          <label>{{ t('Sezioni above-the-fold') }}</label>
          <InfoTip :titolo="t('Sezioni above-the-fold')" :testo="t('Quante sezioni iniziali analizzare per estrarre il CSS critico.')" />
        </div>
        <div class="control-col">
          <CfgNumber :min="1" :max="5" :suffix="t('sezioni')" :model-value="form.critical_css_sections" @update:model-value="set('critical_css_sections', $event)" />
        </div>
      </div>
    </div>
  </div>

  <!-- Asset Optimizer -->
  <div class="cfg-card">
    <div class="cfg-card-head">
      <div class="head-ic">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m16 18 6-6-6-6M8 6l-6 6 6 6"/></svg>
      </div>
      <div>
        <h3>{{ t('Asset optimizer') }} <InfoTip :titolo="t('Asset optimizer')" :testo="t('Defer JS, cache file CSS, minify del CSS generato dai template.')" /></h3>
      </div>
    </div>
    <div class="cfg-card-body tight">
      <div class="cfg-row">
        <div class="label-col">
          <label>{{ t('Full-page cache') }}</label>
          <InfoTip :titolo="t('Full-page cache')" :testo="t('Salva l\'HTML generato e lo serve prima di WordPress: abbatte il tempo di risposta (TTFB). Esclude automaticamente utenti loggati, carrello/checkout WooCommerce e richieste POST. Installa il drop-in advanced-cache.php e attiva WP_CACHE; si svuota a ogni modifica di contenuto.')" />
        </div>
        <div class="control-col">
          <button class="cfg-switch" :class="{ 'is-on': form.full_page_cache }" @click="set('full_page_cache', !form.full_page_cache)" role="switch"></button>
          <span v-if="form.full_page_cache && motivoCache" class="cfg-pill warn"><span class="dot"></span> {{ motivoCache }}</span>
        </div>
      </div>
      <div v-if="form.full_page_cache" class="cfg-row">
        <div class="label-col">
          <label>{{ t('Riprepara le pagine') }}</label>
          <InfoTip :titolo="t('Riprepara le pagine')" :testo="t('Ogni modifica svuota la cache e la prima visita a ogni pagina aspetta. Acceso, il sito rifà da solo la home e le pagine del menu in alto, per computer e per telefono: parte dopo un minuto senza modifiche, lavora una pagina alla volta e ricomincia quando le copie scadono. È lavoro in più per il server: accendilo se la prima visita è lenta.')" />
        </div>
        <div class="control-col">
          <button class="cfg-switch" :class="{ 'is-on': form.full_page_preload }" @click="set('full_page_preload', !form.full_page_preload)" role="switch"></button>
          <span v-if="form.full_page_preload && ripresa.testo" class="cfg-pill" :class="ripresa.classe" :title="ripresa.intero || null"><span class="dot"></span> {{ ripresa.testo }}</span>
        </div>
      </div>
      <div v-if="form.full_page_cache && form.full_page_preload && stats.fpc.lingue > 1" class="cfg-row">
        <div class="label-col">
          <label>{{ t('Riprepara anche le altre lingue') }}</label>
          <InfoTip :titolo="t('Riprepara anche le altre lingue')" :testo="t('Le stesse pagine in tutte le lingue attive di OLOlang, dopo quelle della lingua principale. Il lavoro cresce con il numero di lingue.')" />
        </div>
        <div class="control-col"><button class="cfg-switch" :class="{ 'is-on': form.full_page_preload_lang }" @click="set('full_page_preload_lang', !form.full_page_preload_lang)" role="switch"></button></div>
      </div>
      <div class="cfg-row">
        <div class="label-col">
          <label>{{ t('Defer JavaScript') }}</label>
          <InfoTip :titolo="t('Defer JavaScript')" :testo="t('Aggiunge defer agli script frontend di Olobuild. Non blocca il rendering della pagina.')" />
        </div>
        <div class="control-col"><button class="cfg-switch" :class="{ 'is-on': form.defer_js }" @click="set('defer_js', !form.defer_js)" role="switch"></button></div>
      </div>
      <div class="cfg-row">
        <div class="label-col">
          <label>{{ t('Cache CSS su file statici') }}</label>
          <InfoTip :titolo="t('Cache CSS su file statici')" :testo="t('Salva il CSS dei template come file invece di iniettarlo inline. Migliora il caching del browser.')" />
        </div>
        <div class="control-col"><button class="cfg-switch" :class="{ 'is-on': form.css_cache_files }" @click="set('css_cache_files', !form.css_cache_files)" role="switch"></button></div>
      </div>
      <div class="cfg-row">
        <div class="label-col">
          <label>{{ t('Minifica CSS') }}</label>
          <InfoTip :titolo="t('Minifica CSS')" :testo="t('Rimuove commenti, spazi e newline dal CSS generato dai template e dal CSS frontend del plugin.')" />
        </div>
        <div class="control-col"><button class="cfg-switch" :class="{ 'is-on': form.minify_css }" @click="set('minify_css', !form.minify_css)" role="switch"></button></div>
      </div>
      <div class="cfg-row">
        <div class="label-col">
          <label>{{ t('CSS per-tile') }}</label>
          <InfoTip :titolo="t('CSS per-tile')" :testo="t('Serve solo le porzioni di CSS dei tile presenti in pagina (mappa, gallery, hero, postgrid…) invece dell\'intero foglio. Riduce il CSS inutilizzato; fallback automatico al CSS completo in caso di dubbio.')" />
        </div>
        <div class="control-col"><button class="cfg-switch" :class="{ 'is-on': form.css_per_tile }" @click="set('css_per_tile', !form.css_per_tile)" role="switch"></button></div>
      </div>
      <div class="cfg-row">
        <div class="label-col">
          <label>{{ t('UIkit subset') }}</label>
          <InfoTip :titolo="t('UIkit subset')" :testo="t('Serve solo i componenti UIkit usati dal sito, appresi automaticamente dalle pagine. Prima visita col CSS completo, poi subset; si ri-apprende al salvataggio dei template.')" />
        </div>
        <div class="control-col"><button class="cfg-switch" :class="{ 'is-on': form.uikit_subset }" @click="set('uikit_subset', !form.uikit_subset)" role="switch"></button></div>
      </div>
      <div class="cfg-row no-divider">
        <div class="label-col">
          <label>{{ t('Cache browser per i media (.htaccess)') }}</label>
          <InfoTip :titolo="t('Cache browser per i media (.htaccess)')" :testo="t('Scrive header Expires/Cache-Control per immagini, video e font (6 mesi) e CSS/JS (1 mese). Solo server Apache/LiteSpeed.')" />
        </div>
        <div class="control-col"><button class="cfg-switch" :class="{ 'is-on': form.browser_cache_headers }" @click="set('browser_cache_headers', !form.browser_cache_headers)" role="switch"></button></div>
      </div>
    </div>
  </div>

  <!-- Performance Hints -->
  <div class="cfg-card">
    <div class="cfg-card-head">
      <div class="head-ic">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
      </div>
      <div>
        <h3>{{ t('Resource hints & loading') }} <InfoTip :titolo="t('Resource hints & loading')" :testo="t('Suggerimenti al browser per precaricare risorse e ottimizzare il caricamento immagini.')" /></h3>
      </div>
    </div>
    <div class="cfg-card-body tight">
      <div class="cfg-row">
        <div class="label-col">
          <label>{{ t('DNS prefetch & preconnect automatici') }}</label>
          <InfoTip :titolo="t('DNS prefetch & preconnect automatici')" :testo="t('dns-prefetch verso YouTube e Vimeo nelle pagine che li contengono. I domini scritti più sotto escono sempre.')" />
        </div>
        <div class="control-col"><button class="cfg-switch" :class="{ 'is-on': form.resource_hints }" @click="set('resource_hints', !form.resource_hints)" role="switch"></button></div>
      </div>
      <div class="cfg-row">
        <div class="label-col">
          <label>{{ t('Preload font custom') }}</label>
          <InfoTip :titolo="t('Preload font custom')" :testo="t('Precarica i file dei caratteri di testo e titoli, al peso usato: il testo compare subito con il suo carattere.')" />
        </div>
        <div class="control-col"><button class="cfg-switch" :class="{ 'is-on': form.font_preload }" @click="set('font_preload', !form.font_preload)" role="switch"></button></div>
      </div>
      <div class="cfg-row">
        <div class="label-col">
          <label>{{ t('Lazy load video self-hosted') }}</label>
          <InfoTip :titolo="t('Lazy load video self-hosted')" :testo="t('I video autoplay (sfondi, filmreel, decorativi) si scaricano e partono solo quando entrano nel viewport. Risparmia decine di MB su pagine ricche di video.')" />
        </div>
        <div class="control-col"><button class="cfg-switch" :class="{ 'is-on': form.lazy_videos }" @click="set('lazy_videos', !form.lazy_videos)" role="switch"></button></div>
      </div>
      <div class="cfg-row no-divider">
        <div class="label-col">
          <label>{{ t('fetchpriority hero image') }}</label>
          <InfoTip :titolo="t('fetchpriority hero image')" :testo="t('La prima immagine della prima sezione parte subito e con priorità alta. Le altre restano pigre.')" />
        </div>
        <div class="control-col"><button class="cfg-switch" :class="{ 'is-on': form.fetchpriority }" @click="set('fetchpriority', !form.fetchpriority)" role="switch"></button></div>
      </div>
    </div>
  </div>

  <!-- Domini custom -->
  <div class="cfg-card">
    <div class="cfg-card-head">
      <div class="head-ic">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 014 10 15.3 15.3 0 01-4 10 15.3 15.3 0 01-4-10 15.3 15.3 0 014-10z"/></svg>
      </div>
      <div>
        <h3>{{ t('Domini custom') }} <InfoTip :titolo="t('Domini custom')" :testo="t('Aggiungi domini per dns-prefetch e preconnect personalizzati (uno per riga).')" /></h3>
      </div>
    </div>
    <div class="cfg-card-body tight">
      <div class="cfg-row">
        <div class="label-col">
          <label>{{ t('DNS prefetch') }}</label>
          <InfoTip :titolo="t('DNS prefetch')" :testo="t('Risolve il DNS in anticipo. Utile per CDN e servizi esterni.')" />
        </div>
        <div class="control-col">
          <div class="cfg-textarea">
            <textarea rows="3" :value="form.dns_prefetch_domains" @input="set('dns_prefetch_domains', $event.target.value)" placeholder="//cdn.example.com&#10;//api.example.com"></textarea>
          </div>
        </div>
      </div>
      <div class="cfg-row no-divider">
        <div class="label-col">
          <label>{{ t('Preconnect') }}</label>
          <InfoTip :titolo="t('Preconnect')" :testo="t('Apre connessione completa (DNS + TCP + TLS). Usare solo per risorse critiche.')" />
        </div>
        <div class="control-col">
          <div class="cfg-textarea">
            <textarea rows="3" :value="form.preconnect_domains" @input="set('preconnect_domains', $event.target.value)" placeholder="https://cdn.example.com&#10;https://api.example.com"></textarea>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Head cleanup -->
  <div class="cfg-card">
    <div class="cfg-card-head">
      <div class="head-ic">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><line x1="9" y1="9" x2="15" y2="15"/><line x1="15" y1="9" x2="9" y2="15"/></svg>
      </div>
      <div>
        <h3>{{ t('Pulizia head') }} <InfoTip :titolo="t('Pulizia head')" :testo="t('Rimuovi script e CSS non necessari dal <head> per ridurre richieste e peso.')" /></h3>
      </div>
    </div>
    <div class="cfg-card-body tight">
      <div class="cfg-row">
        <div class="label-col">
          <label>{{ t('Rimuovi jQuery Migrate') }}</label>
          <InfoTip :titolo="t('Rimuovi jQuery Migrate')" :testo="t('jquery-migrate.js (~10 KB). Necessario solo per plugin molto vecchi.')" />
        </div>
        <div class="control-col"><button class="cfg-switch" :class="{ 'is-on': form.remove_jquery_migrate }" @click="set('remove_jquery_migrate', !form.remove_jquery_migrate)" role="switch"></button></div>
      </div>
      <div class="cfg-row">
        <div class="label-col">
          <label>{{ t('Rimuovi emoji scripts') }}</label>
          <InfoTip :titolo="t('Rimuovi emoji scripts')" :testo="t('wp-emoji-release.min.js — i browser moderni gestiscono emoji nativamente.')" />
        </div>
        <div class="control-col"><button class="cfg-switch" :class="{ 'is-on': form.remove_emoji_scripts }" @click="set('remove_emoji_scripts', !form.remove_emoji_scripts)" role="switch"></button></div>
      </div>
      <div class="cfg-row">
        <div class="label-col">
          <label>{{ t('Rimuovi Block CSS') }}</label>
          <InfoTip :titolo="t('Rimuovi Block CSS')" :testo="t('wp-block-library-css (~30 KB). Solo se non usi blocchi Gutenberg nel frontend.')" />
        </div>
        <div class="control-col"><button class="cfg-switch" :class="{ 'is-on': form.remove_block_css }" @click="set('remove_block_css', !form.remove_block_css)" role="switch"></button></div>
      </div>
      <div class="cfg-row no-divider">
        <div class="label-col">
          <label>{{ t('Rimuovi Classic Theme CSS') }}</label>
          <InfoTip :titolo="t('Rimuovi Classic Theme CSS')" :testo="t('classic-theme-styles-css. Inutile se non usi un tema classico WordPress.')" />
        </div>
        <div class="control-col"><button class="cfg-switch" :class="{ 'is-on': form.remove_classic_theme }" @click="set('remove_classic_theme', !form.remove_classic_theme)" role="switch"></button></div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, inject, onMounted, onBeforeUnmount } from 'vue';
import { t } from '@/i18n';
import InfoTip from '@/components/Builder/InfoTip.vue';
import CfgNumber from './controls/CfgNumber.vue';
import { okOrThrow, cfgJob, assertLoaded, reloadJob, conIniziali } from './cfgSave';
import { useCfgLettura } from './composables/useCfgLettura';

const TAB_ID = 'performance';
const showToast = inject('showToast', () => {});
const shellDirty = inject('setDirty', () => {});
const setDirty = (v) => shellDirty(v, TAB_ID);
const loaded = ref(false);
// Prima lettura: finché non riesce la shell mostra scheletro o errore al posto della scheda.
const lettura = useCfgLettura(TAB_ID, loaded, () => loadSettings());

const purging = ref(false);

const INIZIALE = {
  // Critical CSS
  critical_css_enabled: false,
  critical_css_ttl: 7,
  critical_css_sections: 2,
  // Asset Optimizer
  full_page_cache: false,
  full_page_preload: false,
  full_page_preload_lang: false,
  defer_js: true,
  css_cache_files: true,
  minify_css: true,
  css_per_tile: false,
  uikit_subset: false,
  // Performance Hints
  resource_hints: true,
  font_preload: true,
  fetchpriority: true,
  lazy_videos: true,
  browser_cache_headers: false,
  // Head cleanup
  remove_jquery_migrate: false,
  remove_emoji_scripts: false,
  remove_block_css: false,
  remove_classic_theme: false,
  // Custom domains
  dns_prefetch_domains: '',
  preconnect_domains: '',
};
const form = ref({ ...INIZIALE });

const stats = ref({
  fpc: { attiva: false, motivo: '', pagine: 0, lingue: 0, ripresa: { stato: '' } },
  fpc_size: '—',
  css_files: 0,
  css_size: '—',
  critical_pages: 0,
  last_purge: '',
});

// Perché la full-page cache, accesa, non lavora (Olobuild_FullPage_Cache::stato()).
const MOTIVI_CACHE = {
  foreign_dropin: 'Un altro plugin di cache usa già advanced-cache.php: disattivalo',
  wp_cache_off: 'wp-config.php non è scrivibile: aggiungi define(\'WP_CACHE\', true)',
  wp_cache_missing: 'In wp-config.php manca define(\'WP_CACHE\', true): spegni e riaccendi l\'interruttore',
  dropin_missing: 'Il file advanced-cache.php non è stato installato',
};
const motivoCache = computed(() => {
  const m = stats.value.fpc && stats.value.fpc.motivo;
  return m ? t(MOTIVI_CACHE[m] || m) : '';
});

// A che punto è «Riprepara le pagine» (Olobuild_Ripreparazione::stato()).
const ripresa = computed(() => {
  const r = (stats.value.fpc && stats.value.fpc.ripresa) || {};
  if (r.stato === 'attesa') return { testo: t('In attesa'), classe: 'off' };
  if (r.stato === 'lavora') return { testo: `${t('Al lavoro')}: ${r.pronte}`, classe: 'off' };
  if (r.stato === 'finita') return { testo: `${t('Copie pronte')}: ${r.pronte}`, classe: 'ok' };
  if (r.stato === 'ferma') {
    const codice = String(r.motivo || '').replace(/^cURL error (\d+):.*$/s, 'cURL $1');
    return { testo: t('Il sito non riesce ad aprire le sue pagine') + (codice ? ` (${codice})` : ''), classe: 'warn', intero: r.motivo };
  }
  return { testo: '', classe: '' };
});

const FLAG_KEYS = [
  'critical_css_enabled', 'full_page_cache', 'defer_js', 'css_cache_files', 'minify_css',
  'css_per_tile', 'uikit_subset', 'resource_hints', 'font_preload',
  'fetchpriority', 'lazy_videos', 'browser_cache_headers',
  'remove_jquery_migrate', 'remove_emoji_scripts',
];
const activeFlags = computed(() => FLAG_KEYS.filter(k => !!form.value[k]).length);


function set(k, v) { form.value[k] = v; setDirty(true); }

async function purgeAll() {
  if (purging.value || !confirm(t('Svuotare tutta la cache?'))) return;
  purging.value = true;
  try {
    const body = new FormData();
    body.append('action', 'olobuild_perf_purge_all');
    body.append('_nonce', window.oloData.perfNonce);
    const res = await fetch(window.oloData.ajaxUrl, { method: 'POST', body, credentials: 'same-origin' });
    const d = res.ok ? await res.json() : null;
    if (!d || !d.success) throw new Error(d && d.data ? d.data : 'ajax');
    showToast(d.data.message || t('Cache svuotata'), 'success');
    await loadStats();
  } catch (e) { showToast(t('Errore svuotamento cache'), 'error'); }
  finally { purging.value = false; }
}

async function regenerateCache() {
  try {
    const body = new FormData();
    body.append('action', 'olobuild_perf_regenerate_critical');
    body.append('_nonce', window.oloData.perfNonce);
    const res = await fetch(window.oloData.ajaxUrl, { method: 'POST', body, credentials: 'same-origin' });
    const d = res.ok ? await res.json() : null;
    if (!d || !d.success) throw new Error(d && d.data ? d.data : 'ajax');
    showToast(d.data.message || t('Rigenerazione completata'), 'success');
    await loadStats();
  } catch (e) { showToast(t('Errore rigenerazione'), 'error'); }
}

async function loadSettings() {
  try {
    const res = await lettura.fetch(`${window.oloData.restUrl}performance`, { headers: { 'X-WP-Nonce': window.oloData.nonce } });
    if (res.ok) { form.value = conIniziali(INIZIALE, await res.json()); loaded.value = true; }
  } catch (e) { /* defaults */ }
}
async function loadStats() {
  try {
    const res = await fetch(`${window.oloData.restUrl}performance/stats`, { headers: { 'X-WP-Nonce': window.oloData.nonce } });
    if (res.ok) Object.assign(stats.value, await res.json());
  } catch (e) { /* keep dashes */ }
}

async function saveSettings() {
  assertLoaded(loaded);
  await okOrThrow(fetch(`${window.oloData.restUrl}performance`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': window.oloData.nonce },
    body: JSON.stringify(form.value),
  }));
  await loadStats(); // stato della cache dopo il salvataggio (non fa fallire il salvataggio)
}

const onSave = cfgJob(TAB_ID, saveSettings);
const onDiscard = cfgJob(TAB_ID, reloadJob(loaded, loadSettings));

// Mentre le pagine si ripreparano il conto si aggiorna da solo.
let giroStati = 0;
onMounted(() => {
  lettura.leggi();
  loadStats();
  giroStati = setInterval(() => {
    const s = stats.value.fpc && stats.value.fpc.ripresa && stats.value.fpc.ripresa.stato;
    if (!document.hidden && (s === 'attesa' || s === 'lavora')) loadStats();
  }, 15000);
  window.addEventListener('olo-cfg-save', onSave);
  window.addEventListener('olo-cfg-discard', onDiscard);
});
onBeforeUnmount(() => {
  clearInterval(giroStati);
  window.removeEventListener('olo-cfg-save', onSave);
  window.removeEventListener('olo-cfg-discard', onDiscard);
});
</script>

<style scoped>
/* i quattro riquadri in fila finché ci stanno (si misura lo spazio della scheda, non la finestra) */
.usage-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 10px; }
.usage-card { background: var(--c-bg); border-radius: 10px; padding: 10px 12px; }
.usage-label { font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: .06em; color: var(--c-text-mute); }
.usage-value { font-family: var(--c-display); font-size: 26px; line-height: 1; margin-top: 4px; color: var(--c-navy); }
.usage-value .of-total { font-size: 16px; color: var(--c-text-faint); margin-left: 2px; }
.usage-trend { font-size: 11px; color: var(--c-text-faint); margin-top: 4px; }
</style>
