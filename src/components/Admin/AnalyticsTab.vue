<template>
  <div class="cfg-page-head">
    <div>
      <h1>{{ t('Tracking & Analytics') }}</h1>
      <p>{{ t('Codici di tracciamento (Google Analytics 4, Facebook Pixel, GTM, Clarity, Hotjar), eventi automatici, script custom in head/body.') }}</p>
    </div>
    <div class="head-actions">
      <span class="cfg-pill" :class="anyConnected ? 'ok' : 'off'">
        <span class="dot"></span>
        {{ anyConnected ? t('Tracker connessi') : t('Nessun tracker') }}
      </span>
    </div>
  </div>

  <!-- ─── Tracker IDs ─── -->
  <div class="cfg-card">
    <div class="cfg-card-head">
      <div class="head-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="M7 14l4-4 4 4 5-5"/></svg></div>
      <div>
        <h3>{{ t('ID dei tracker') }} <InfoTip :titolo="t('ID dei tracker')" :testo="t('Lascia vuoto per disattivare un tracker.')" /></h3>
      </div>
    </div>
    <div class="cfg-card-body">
      <div class="cfg-row">
        <div class="label-col"><label>{{ t('Google Analytics 4') }}</label><InfoTip :titolo="t('Google Analytics 4')" :testo="t('Measurement ID (es. G-XXXXXXXX).')" /></div>
        <div class="control-col"><div class="cfg-input mono cfg-w-md"><input type="text" :value="form.ga_id" @input="set('ga_id', $event.target.value)" placeholder="G-XXXXXXXX" /></div></div>
      </div>
      <div class="cfg-row">
        <div class="label-col"><label>{{ t('Facebook Pixel') }}</label></div>
        <div class="control-col"><div class="cfg-input mono cfg-w-md"><input type="text" :value="form.fb_pixel_id" @input="set('fb_pixel_id', $event.target.value)" placeholder="123456789012345" /></div></div>
      </div>
      <div class="cfg-row">
        <div class="label-col"><label>{{ t('Google Tag Manager') }}</label></div>
        <div class="control-col"><div class="cfg-input mono cfg-w-md"><input type="text" :value="form.gtm_id" @input="set('gtm_id', $event.target.value)" placeholder="GTM-XXXXXXX" /></div></div>
      </div>
      <div class="cfg-row">
        <div class="label-col"><label>{{ t('Microsoft Clarity') }}</label></div>
        <div class="control-col"><div class="cfg-input mono cfg-w-md"><input type="text" :value="form.clarity_id" @input="set('clarity_id', $event.target.value)" placeholder="xxxxxxxxx" /></div></div>
      </div>
      <div class="cfg-row">
        <div class="label-col"><label>{{ t('Hotjar Site ID') }}</label></div>
        <div class="control-col"><div class="cfg-input mono cfg-w-md"><input type="text" :value="form.hotjar_id" @input="set('hotjar_id', $event.target.value)" placeholder="1234567" /></div></div>
      </div>
    </div>
  </div>

  <!-- ─── Event tracking ─── -->
  <div class="cfg-card">
    <div class="cfg-card-head">
      <div class="head-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l1.5 4.5L18 9l-4.5 1.5L12 15l-1.5-4.5L6 9l4.5-1.5L12 3z"/></svg></div>
      <div>
        <h3>{{ t('Eventi automatici') }} <InfoTip :titolo="t('Eventi automatici')" :testo="t('Olobuild emette eventi GA4 / FB Pixel quando un utente interagisce con i tile.')" /></h3>
      </div>
    </div>
    <div class="cfg-card-body">
      <div v-for="ev in events" :key="ev.key" class="cfg-row">
        <div class="label-col"><label>{{ t(ev.label) }}</label><InfoTip :titolo="t(ev.label)" :testo="t(ev.hint)" /></div>
        <div class="control-col">
          <button class="cfg-switch" :class="{ 'is-on': form[ev.key] }" @click="set(ev.key, !form[ev.key])" role="switch"></button>
        </div>
      </div>
      <div class="cfg-row">
        <div class="label-col"><label>{{ t('Percentuali scroll (CSV)') }}</label><InfoTip :titolo="t('Percentuali scroll (CSV)')" :testo="t('Quando tracciare scroll depth, es. 25,50,75,100.')" /></div>
        <div class="control-col"><div class="cfg-input mono cfg-w-md"><input type="text" :value="form.scroll_milestones" @input="set('scroll_milestones', $event.target.value)" /></div></div>
      </div>
      <div class="cfg-row">
        <div class="label-col"><label>{{ t('Estensioni download (CSV)') }}</label></div>
        <div class="control-col"><div class="cfg-input mono cfg-w-md"><input type="text" :value="form.download_extensions" @input="set('download_extensions', $event.target.value)" placeholder="pdf,zip,docx" /></div></div>
      </div>
    </div>
  </div>

  <!-- ─── Privacy ─── -->
  <div class="cfg-card">
    <div class="cfg-card-head">
      <div class="head-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg></div>
      <div>
        <h3>{{ t('Privacy & Consenso') }}</h3>
      </div>
    </div>
    <div class="cfg-card-body">
      <div class="cfg-row">
        <div class="label-col"><label>{{ t('Anonimizza IP (GA4)') }}</label></div>
        <div class="control-col"><button class="cfg-switch" :class="{ 'is-on': form.anonymize_ip }" @click="set('anonymize_ip', !form.anonymize_ip)" role="switch"></button></div>
      </div>
      <div class="cfg-row">
        <div class="label-col"><label>{{ t('Rispetta Do-Not-Track') }}</label></div>
        <div class="control-col"><button class="cfg-switch" :class="{ 'is-on': form.respect_dnt }" @click="set('respect_dnt', !form.respect_dnt)" role="switch"></button></div>
      </div>
      <div class="cfg-row">
        <div class="label-col"><label>{{ t('Escludi amministratori') }}</label><InfoTip :titolo="t('Escludi amministratori')" :testo="t('Non tracciare le visite degli utenti loggati come admin.')" /></div>
        <div class="control-col"><button class="cfg-switch" :class="{ 'is-on': form.exclude_admins }" @click="set('exclude_admins', !form.exclude_admins)" role="switch"></button></div>
      </div>
      <div class="cfg-row">
        <div class="label-col"><label>{{ t('Richiedi consenso cookie') }}</label><InfoTip :titolo="t('Richiedi consenso cookie')" :testo="t('Carica i tracker solo dopo il consenso del banner.')" /></div>
        <div class="control-col"><button class="cfg-switch" :class="{ 'is-on': form.consent_required }" @click="set('consent_required', !form.consent_required)" role="switch"></button></div>
      </div>
    </div>
  </div>

  <!-- ─── Custom scripts ─── -->
  <div class="cfg-card">
    <div class="cfg-card-head">
      <div class="head-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m16 18 6-6-6-6M8 6l-6 6 6 6"/></svg></div>
      <div>
        <h3>{{ t('Script custom') }} <InfoTip :titolo="t('Script custom')" :testo="t('Codice arbitrario da iniettare nel sito. Usa con attenzione — possono rompere la pagina o esporre dati sensibili.')" /></h3>
      </div>
    </div>
    <div class="cfg-card-body">
      <div class="cfg-row">
        <div class="label-col"><label>{{ t('In <head>') }}</label><InfoTip :titolo="t('In <head>')" :testo="t('Meta tag, fonts, link prefetch, codice di verifica.')" /></div>
        <div class="control-col"><div class="cfg-textarea"><textarea rows="5" :value="form.head_scripts" @input="set('head_scripts', $event.target.value)" placeholder="<meta ...> <script>...</script>"></textarea></div></div>
      </div>
      <div class="cfg-row">
        <div class="label-col"><label>{{ t('Partono') }}</label><InfoTip :titolo="t('Partono')" :testo="t('Con il banner dei cookie acceso, gli script di una categoria partono solo quando il visitatore la accetta. «Sempre» va bene solo per codice che non usa cookie né dati dei visitatori (verifiche del sito, caratteri).')" /></div>
        <div class="control-col">
          <div class="cfg-segment">
            <button v-for="c in CATEGORIE_SCRIPT" :key="c.v" :class="{ 'is-on': (form.scripts_categoria || '') === c.v }" @click="set('scripts_categoria', c.v)">{{ t(c.label) }}</button>
          </div>
        </div>
      </div>
      <div class="cfg-row">
        <div class="label-col"><label>{{ t('In <body>') }}</label><InfoTip :titolo="t('In <body>')" :testo="t('Subito dopo l\'apertura del body (GTM noscript, chat widget…).')" /></div>
        <div class="control-col"><div class="cfg-textarea"><textarea rows="5" :value="form.body_scripts" @input="set('body_scripts', $event.target.value)"></textarea></div></div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, inject, onMounted, onBeforeUnmount } from 'vue';
import { t } from '@/i18n';
import InfoTip from '@/components/Builder/InfoTip.vue';
import { okOrThrow, cfgJob, assertLoaded, reloadJob, conIniziali } from './cfgSave';
import { useCfgLettura } from './composables/useCfgLettura';

const TAB_ID = 'analytics';
const shellDirty = inject('setDirty', () => {});
const setDirty = (v) => shellDirty(v, TAB_ID);
const loaded = ref(false);
// Prima lettura: finché non riesce la shell mostra scheletro o errore al posto della scheda.
const lettura = useCfgLettura(TAB_ID, loaded, () => loadSettings());

// Quando partono gli script personalizzati (Olobuild_Analytics_Tracking::script_propri()).
const CATEGORIE_SCRIPT = [
  { v: '', label: 'Sempre' },
  { v: 'analytics', label: 'Col consenso alle statistiche' },
  { v: 'marketing', label: 'Col consenso al marketing' },
  { v: 'preferences', label: 'Col consenso alle preferenze' },
];

const events = [
  { key: 'track_buttons',   label: 'Click sui pulsanti',  hint: 'Emette event click su ogni button tile.' },
  { key: 'track_forms',     label: 'Invio form',          hint: 'Tracking submit di tutti i form tile.' },
  { key: 'track_video',     label: 'Riproduzione video',  hint: 'Play/pause su video tile.' },
  { key: 'track_scroll',    label: 'Profondità scroll',   hint: 'Vedi "Percentuali scroll" qui sotto.' },
  { key: 'track_pricing',   label: 'Click su pricing CTA',hint: 'CTA delle tile pricing.' },
  { key: 'track_downloads', label: 'Download file',       hint: 'Link verso file con estensioni elencate sotto.' },
  { key: 'track_outbound',  label: 'Link esterni',        hint: 'Click su link verso altri domini.' },
];

const INIZIALE = {
  ga_id: '', fb_pixel_id: '', gtm_id: '', clarity_id: '', hotjar_id: '',
  track_buttons: true, track_forms: true, track_video: true,
  track_scroll: true, track_pricing: true, track_downloads: true, track_outbound: true,
  scroll_milestones: '25,50,75,100',
  download_extensions: 'pdf,zip,doc,docx,xls,xlsx',
  anonymize_ip: true, respect_dnt: false, exclude_admins: true, consent_required: true,
  head_scripts: '', body_scripts: '', scripts_categoria: '',
};
const form = ref({ ...INIZIALE });

const anyConnected = computed(() => !!(form.value.ga_id || form.value.fb_pixel_id || form.value.gtm_id || form.value.clarity_id || form.value.hotjar_id));

function set(k, v) { form.value[k] = v; setDirty(true); }

async function loadSettings() {
  try {
    const res = await lettura.fetch(`${window.oloData.restUrl}analytics`, { headers: { 'X-WP-Nonce': window.oloData.nonce } });
    if (res.ok) { form.value = conIniziali(INIZIALE, await res.json()); loaded.value = true; }
  } catch (e) { /* defaults */ }
}

async function saveSettings() {
  assertLoaded(loaded);
  await okOrThrow(fetch(`${window.oloData.restUrl}analytics`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': window.oloData.nonce },
    body: JSON.stringify(form.value),
  }));
}

const onSave = cfgJob(TAB_ID, saveSettings);
const onDiscard = cfgJob(TAB_ID, reloadJob(loaded, loadSettings));

onMounted(() => {
  lettura.leggi();
  window.addEventListener('olo-cfg-save', onSave);
  window.addEventListener('olo-cfg-discard', onDiscard);
});
onBeforeUnmount(() => {
  window.removeEventListener('olo-cfg-save', onSave);
  window.removeEventListener('olo-cfg-discard', onDiscard);
});
</script>
