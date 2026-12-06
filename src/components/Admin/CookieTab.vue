<template>
  <div class="cfg-page-head">
    <div>
      <h1>{{ t('Cookie Consent') }} <em>{{ t('& GDPR') }}</em></h1>
      <p>{{ t('Banner di consenso, categorie di cookie, e gestione delle preferenze utente in conformità al GDPR.') }}</p>
    </div>
    <div class="head-actions">
      <button class="cfg-btn cfg-btn-secondary" @click="previewBanner">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg>
        {{ t('Anteprima banner') }}
      </button>
    </div>
  </div>

  <!-- Senza la lettura i controlli restano bloccati: lo si dice, con lo stato della risposta. -->
  <div v-if="!loaded && loadError" class="cookie-load-error" role="alert">
    {{ t('Lettura delle impostazioni cookie non riuscita') }} ({{ loadError }}). {{ t('Ricarica la pagina: finché i dati non arrivano la scheda non si può modificare.') }}
  </div>

  <!-- Stato e consenso -->
  <div class="cfg-card">
    <div class="cfg-card-head">
      <div class="head-ic">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="8" cy="14" r="4"/><path d="m11 12 9-9 3 3-3 3-2-2-2 2-2-2-3 3"/></svg>
      </div>
      <div>
        <h3>{{ t('Stato e consenso') }} <InfoTip :titolo="t('Stato e consenso')" :testo="t('Il banner viene mostrato al primo accesso e ai visitatori che non hanno ancora scelto.')" /></h3>
      </div>
    </div>
    <div class="cfg-card-body tight">
      <div class="cfg-row">
        <div class="label-col">
          <label>{{ t('Cookie banner') }}</label>
          <InfoTip :titolo="t('Cookie banner')" :testo="t('Disattiva solo se il sito non usa cookie non-essenziali.')" />
        </div>
        <div class="control-col">
          <button type="button" ref="switchEl" class="cfg-switch cookie-enabled" :class="{ 'is-on': form.enabled }" :disabled="!loaded" @click="onToggleEnabled" role="switch" :aria-checked="form.enabled ? 'true' : 'false'" :aria-label="t('Cookie banner')"></button>
        </div>
      </div>
      <!-- Accendere il banner cambia il sito pubblico: prima lo si dice (dai valori del runtime). -->
      <div v-if="confirmOn" class="cookie-confirm" role="alertdialog" aria-labelledby="cookie-confirm-title" aria-describedby="cookie-confirm-list" @keydown.esc.stop="annullaAccensione">
        <b id="cookie-confirm-title">{{ t('Accendere il banner sul sito pubblico?') }}</b>
        <ul id="cookie-confirm-list">
          <li>{{ t('Il banner compare a ogni visitatore che non ha ancora scelto.') }}</li>
          <li v-if="form.auto_block">{{ t('Gli script noti di analytics e marketing (Google Analytics, Meta Pixel, Hotjar…) non partono finché il visitatore non accetta.') }}</li>
          <li v-if="form.block_iframes">{{ t('Video YouTube e Vimeo, mappe Google e contenuti incorporati di Facebook e Instagram restano bloccati finché il visitatore non accetta.') }}</li>
          <li>{{ t('Testi in uso:') }} {{ testi.banner_title ? '«' + testi.banner_title + '» ' : '' }}{{ testi.banner_message }}</li>
          <li>{{ t('Vale dopo «Salva impostazioni».') }}</li>
        </ul>
        <div class="cookie-confirm-actions">
          <button type="button" ref="confirmBtn" class="cfg-btn cfg-btn-primary" @click="confermaAccensione">{{ t('Accendi il banner') }}</button>
          <button type="button" class="cfg-btn cfg-btn-secondary" @click="annullaAccensione">{{ t('Annulla') }}</button>
        </div>
      </div>
      <div class="cfg-row">
        <div class="label-col">
          <label>{{ t('Blocca script fino al consenso') }}</label>
          <InfoTip :titolo="t('Blocca script fino al consenso')" :testo="t('Gli script noti di statistiche e marketing (Google Analytics, Meta Pixel, Hotjar…) non partono finché il visitatore non accetta la loro categoria o il loro servizio.')" />
        </div>
        <div class="control-col">
          <button class="cfg-switch" :class="{ 'is-on': form.auto_block }" :disabled="!loaded" @click="set('auto_block', !form.auto_block)" role="switch" :aria-checked="form.auto_block ? 'true' : 'false'" :aria-label="t('Blocca script fino al consenso')"></button>
        </div>
      </div>
      <div class="cfg-row">
        <div class="label-col">
          <label>{{ t('Blocca video e mappe fino al consenso') }}</label>
          <InfoTip :titolo="t('Blocca video e mappe fino al consenso')" :testo="t('Video di YouTube e Vimeo, mappe e contenuti incorporati dei servizi esterni mostrano un riquadro «Accetta e carica» finché il visitatore non accetta il loro servizio.')" />
        </div>
        <div class="control-col">
          <button class="cfg-switch" :class="{ 'is-on': form.block_iframes }" :disabled="!loaded" @click="set('block_iframes', !form.block_iframes)" role="switch" :aria-checked="form.block_iframes ? 'true' : 'false'" :aria-label="t('Blocca video e mappe fino al consenso')"></button>
        </div>
      </div>
      <div class="cfg-row">
        <div class="label-col">
          <label>{{ t('Google Consent Mode v2') }}</label>
          <InfoTip :titolo="t('Google Consent Mode v2')" :testo="t('Dice a Google Analytics, Google Ads e Tag Manager cosa ha accettato il visitatore: parte tutto «negato» e cambia con la sua scelta. Serve se usi i servizi di Google.')" />
        </div>
        <div class="control-col">
          <button class="cfg-switch" :class="{ 'is-on': form.gcm_enabled }" :disabled="!loaded" @click="set('gcm_enabled', !form.gcm_enabled)" role="switch" :aria-checked="form.gcm_enabled ? 'true' : 'false'" :aria-label="t('Google Consent Mode v2')"></button>
        </div>
      </div>
      <div class="cfg-row">
        <div class="label-col">
          <label>{{ t('Durata del consenso') }}</label>
          <InfoTip :titolo="t('Durata del consenso')" :testo="t('Per quanti giorni il browser ricorda la scelta del visitatore.')" />
        </div>
        <div class="control-col">
          <CfgNumber :model-value="form.consent_duration" :min="1" :max="730" :suffix="t('giorni')" :disabled="!loaded" @update:model-value="set('consent_duration', $event)" />
        </div>
      </div>
      <div class="cfg-row">
        <div class="label-col">
          <label>{{ t('Chiedi di nuovo dopo') }}</label>
          <InfoTip :titolo="t('Chiedi di nuovo dopo')" :testo="t('Passati tanti mesi dalla scelta, il banner ricompare al visitatore. 0 = mai, fino alla fine della durata del consenso.')" />
        </div>
        <div class="control-col">
          <CfgNumber :model-value="Math.round((form.reshow_days || 0) / 30)" :min="0" :max="36" :suffix="t('mesi')" :disabled="!loaded" @update:model-value="set('reshow_days', ($event || 0) * 30)" />
        </div>
      </div>
      <div class="cfg-row no-divider">
        <div class="label-col">
          <label>{{ t('Chiedi di nuovo a tutti') }}</label>
          <InfoTip :titolo="t('Chiedi di nuovo a tutti')" :testo="t('Da usare quando cambi l\'informativa o aggiungi un servizio: dopo «Salva impostazioni» il banner ricompare a ogni visitatore, anche a chi aveva già scelto.')" />
        </div>
        <div class="control-col">
          <button type="button" class="cfg-btn cfg-btn-secondary" :disabled="!loaded || versioneAlzata" @click="chiediDiNuovo">{{ versioneAlzata ? t('Fatto: vale dopo il salvataggio') : t('Chiedi di nuovo') }}</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Disposizione del banner -->
  <div class="cfg-card">
    <div class="cfg-card-head">
      <div class="head-ic">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 15h18"/></svg>
      </div>
      <div>
        <h3>{{ t('Disposizione del banner') }} <InfoTip :titolo="t('Disposizione del banner')" :testo="t('Striscia: tutta la larghezza, in alto o in basso. Card: un riquadro staccato dal bordo con titolo, testo e pulsanti. Notifica: una striscia piccola, testo e pulsanti in una riga. Sul telefono card e notifica si allargano in basso.')" /></h3>
      </div>
    </div>
    <div class="cfg-card-body">
      <div class="disp-grid" role="radiogroup" :aria-label="t('Disposizione del banner')">
        <button v-for="d in DISPOSIZIONI" :key="d.v" type="button" class="disp-opt" :class="{ 'is-on': form.disposizione === d.v }"
          role="radio" :aria-checked="form.disposizione === d.v ? 'true' : 'false'" :disabled="!loaded" @click="set('disposizione', d.v)">
          <svg viewBox="0 0 80 52" aria-hidden="true">
            <rect x="1" y="1" width="78" height="50" rx="3" class="disp-schermo"/>
            <rect :x="d.r[0]" :y="d.r[1]" :width="d.r[2]" :height="d.r[3]" rx="1.5" class="disp-banner"/>
            <path :d="'M' + (d.r[0] + 3) + ' ' + (d.r[1] + 3.5) + 'h' + Math.min(14, d.r[2] - 6) + 'M' + (d.r[0] + 3) + ' ' + (d.r[1] + 6.5) + 'h' + Math.min(9, d.r[2] - 6)" class="disp-righe"/>
          </svg>
          <span>{{ t(d.label) }}</span>
        </button>
      </div>
    </div>
  </div>

  <!-- Aspetto del banner -->
  <div class="cfg-card">
    <div class="cfg-card-head">
      <div class="head-ic">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="13.5" cy="6.5" r="1.5"/><circle cx="17.5" cy="10.5" r="1.5"/><circle cx="8.5" cy="7.5" r="1.5"/><circle cx="6.5" cy="12.5" r="1.5"/><path d="M12 2a10 10 0 1 0 0 20c1 0 1.5-.8 1.5-1.6 0-.5-.2-.8-.5-1.1-.3-.3-.5-.7-.5-1.1 0-.9.7-1.6 1.6-1.6H16a6 6 0 0 0 6-6c0-4.9-4.5-8.6-10-8.6z"/></svg>
      </div>
      <div>
        <h3>{{ t('Aspetto del banner') }} <InfoTip :titolo="t('Aspetto del banner')" :testo="t('Colori, angoli e pulsanti del banner e della finestra delle preferenze.')" /></h3>
      </div>
    </div>
    <div class="cfg-card-body tight">
      <div class="cfg-row">
        <div class="label-col"><label>{{ t('Colori') }}</label></div>
        <div class="control-col">
          <div class="cc-colori">
            <label v-for="c in COLORI" :key="c.k" class="cc-colore">
              <input type="color" :value="form[c.k] || c.base" :disabled="!loaded" @input="set(c.k, $event.target.value)" :aria-label="t(c.label)" />
              <span>{{ t(c.label) }}</span>
            </label>
          </div>
        </div>
      </div>
      <div class="cfg-row">
        <div class="label-col">
          <label>{{ t('Finestra delle preferenze') }}</label>
          <InfoTip :titolo="t('Finestra delle preferenze')" :testo="t('Elenco: categorie e servizi tutti in vista. A interruttori: ogni categoria ha un interruttore e i suoi servizi si aprono da «Servizi». A fisarmonica: si vedono solo i nomi delle categorie, e descrizione e servizi si aprono con la freccia.')" />
        </div>
        <div class="control-col">
          <div class="cfg-segment">
            <button v-for="f in FINESTRE" :key="f.v" :class="{ 'is-on': form.finestra === f.v }" :disabled="!loaded" @click="set('finestra', f.v)">{{ t(f.label) }}</button>
          </div>
        </div>
      </div>
      <div class="cfg-row">
        <div class="label-col"><label>{{ t('Raggio') }}</label></div>
        <div class="control-col">
          <CfgNumber :model-value="form.border_radius" :min="0" :max="30" suffix="px" :disabled="!loaded" @update:model-value="set('border_radius', $event)" />
        </div>
      </div>
      <div class="cfg-row">
        <div class="label-col">
          <label>{{ t('Sfondo scuro dietro') }}</label>
          <InfoTip :titolo="t('Sfondo scuro dietro')" :testo="t('Scurisce la pagina finché il visitatore non sceglie.')" />
        </div>
        <div class="control-col">
          <button class="cfg-switch" :class="{ 'is-on': form.overlay }" :disabled="!loaded" @click="set('overlay', !form.overlay)" role="switch" :aria-checked="form.overlay ? 'true' : 'false'" :aria-label="t('Sfondo scuro dietro')"></button>
        </div>
      </div>
      <div class="cfg-row">
        <div class="label-col"><label>{{ t('Pulsante «Rifiuta tutti»') }}</label></div>
        <div class="control-col">
          <button class="cfg-switch" :class="{ 'is-on': form.show_reject_all }" :disabled="!loaded" @click="set('show_reject_all', !form.show_reject_all)" role="switch" :aria-checked="form.show_reject_all ? 'true' : 'false'" :aria-label="t('Pulsante «Rifiuta tutti»')"></button>
        </div>
      </div>
      <div class="cfg-row no-divider">
        <div class="label-col"><label>{{ t('Pulsante «Personalizza»') }}</label></div>
        <div class="control-col">
          <button class="cfg-switch" :class="{ 'is-on': form.show_preferences }" :disabled="!loaded" @click="set('show_preferences', !form.show_preferences)" role="switch" :aria-checked="form.show_preferences ? 'true' : 'false'" :aria-label="t('Pulsante «Personalizza»')"></button>
        </div>
      </div>
    </div>
  </div>

  <!-- Categorie e servizi -->
  <div class="cfg-card">
    <div class="cfg-card-head">
      <div class="head-ic">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m12 2 9 5-9 5-9-5 9-5z"/><path d="m3 17 9 5 9-5"/><path d="m3 12 9 5 9-5"/></svg>
      </div>
      <div>
        <h3>{{ t('Categorie e servizi') }} <InfoTip :titolo="t('Categorie e servizi')" :testo="t('Nella finestra delle preferenze il visitatore accetta ogni categoria, oppure i singoli servizi elencati sotto. Accendi solo i servizi che il sito usa davvero: quelli spenti non compaiono e seguono la loro categoria. Un video o una mappa bloccati si sbloccano col consenso al loro servizio.')" /></h3>
      </div>
    </div>
    <div class="cfg-card-body" style="padding: 0;">
      <div v-for="cat in CATEGORIE" :key="cat.id" class="srv-cat">
        <div class="srv-cat-head">
          <span class="srv-cat-nome">{{ testi[cat.k] || t(cat.nome) }}</span>
          <span v-if="cat.id === 'necessary'" class="cfg-pill off cat-required"><span class="dot"></span> {{ t('Sempre attivo') }}</span>
          <span class="srv-cat-conto">{{ elencati(cat.id) }} / {{ serviziDi(cat.id).length }} {{ t('elencati') }}</span>
        </div>
        <div v-if="!serviziDi(cat.id).length" class="srv-vuoto">{{ t('Nessun servizio') }}</div>
        <div v-for="sv in serviziDi(cat.id)" :key="sv.id" class="srv-row">
          <button type="button" class="cfg-switch" :class="{ 'is-on': sv.mostra }" :disabled="!loaded" role="switch"
            :aria-checked="sv.mostra ? 'true' : 'false'" :aria-label="t('Elenca nella finestra') + ': ' + sv.nome" @click="setServizio(sv, 'mostra', !sv.mostra)"></button>
          <div class="srv-nome">
            <b>{{ sv.nome }}</b>
            <span class="srv-domini">{{ (sv.domini || []).join(', ') || t('nessun dominio') }}</span>
          </div>
          <CfgSelect class="srv-cat-sel" size="sm" :model-value="sv.categoria" :options="opzioniCategoria" :disabled="!loaded" @update:model-value="setServizio(sv, 'categoria', $event)" />
          <button v-if="sv.proprio" type="button" class="cfg-btn cfg-btn-secondary srv-togli" :disabled="!loaded" :aria-label="t('Togli') + ': ' + sv.nome" @click="togliServizio(sv)">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14"/></svg>
          </button>
          <span v-else class="srv-togli-vuoto"></span>
        </div>
      </div>
      <div class="srv-nuovo">
        <div class="cfg-input srv-nuovo-nome"><input v-model="nuovo.nome" type="text" :placeholder="t('Nome del servizio')" :aria-label="t('Nome del servizio')" :disabled="!loaded" /></div>
        <div class="cfg-input srv-nuovo-domini"><input v-model="nuovo.domini" type="text" :placeholder="t('Domini, separati da virgole')" :aria-label="t('Domini, separati da virgole')" :disabled="!loaded" /></div>
        <CfgSelect class="srv-cat-sel" size="sm" :model-value="nuovo.categoria" :options="opzioniCategoria" :disabled="!loaded" @update:model-value="nuovo.categoria = $event" />
        <button type="button" class="cfg-btn cfg-btn-secondary" :disabled="!loaded || !nuovo.nome.trim()" @click="aggiungiServizio">{{ t('Aggiungi servizio') }}</button>
      </div>
      <div class="srv-script">
        <span>{{ t('Google Analytics, Tag Manager, Meta Pixel, Clarity, Hotjar e i tuoi script si inseriscono in Tracking & Analytics: partono solo col consenso del visitatore.') }}</span>
        <a class="cfg-btn cfg-btn-secondary" href="admin.php?page=olobuilder-settings&amp;tab=analytics">{{ t('Apri Tracking & Analytics') }}</a>
      </div>
    </div>
  </div>

  <!-- Copy banner -->
  <div class="cfg-card">
    <div class="cfg-card-head">
      <div class="head-ic">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7V5h16v2"/><path d="M9 20h6"/><path d="M12 5v15"/></svg>
      </div>
      <div>
        <h3>{{ t('Testi del banner') }} <InfoTip :titolo="t('Testi del banner')" :testo="t('Testi mostrati al visitatore, in ogni lingua del sito.')" /></h3>
      </div>
    </div>
    <div class="cfg-card-body tight">
      <div v-if="lingue.length > 1" class="cfg-row">
        <div class="label-col">
          <label>{{ t('Lingua') }}</label>
          <InfoTip :titolo="t('Lingua')" :testo="t('Nelle altre lingue, un testo vuoto resta quello della lingua principale.')" />
        </div>
        <div class="control-col">
          <div class="cfg-segment">
            <button v-for="l in lingue" :key="l.codice" :class="{ 'is-on': activeLang === l.codice }" @click="activeLang = l.codice">{{ l.nome }}</button>
          </div>
        </div>
      </div>
      <div v-for="campo in CAMPI_TESTO" :key="campo.k" class="cfg-row">
        <div class="label-col"><label :for="'cc-' + campo.k">{{ t(campo.label) }}</label></div>
        <div class="control-col">
          <div v-if="campo.lungo" class="cfg-textarea"><textarea :id="'cc-' + campo.k" rows="3" :value="testo(campo.k)" :placeholder="segnaposto(campo.k)" :disabled="!loaded" @input="setTesto(campo.k, $event.target.value)"></textarea></div>
          <div v-else class="cfg-input"><input :id="'cc-' + campo.k" type="text" :value="testo(campo.k)" :placeholder="segnaposto(campo.k)" :disabled="!loaded" @input="setTesto(campo.k, $event.target.value)" /></div>
        </div>
      </div>
      <div class="cfg-row">
        <div class="label-col">
          <label for="cc-privacy-url">{{ t('Pagina dell\'informativa privacy') }}</label>
          <InfoTip :titolo="t('Pagina dell\'informativa privacy')" :testo="t('L\'indirizzo della pagina: il banner mostra il link col testo scritto sopra.')" />
        </div>
        <div class="control-col"><div class="cfg-input"><input id="cc-privacy-url" type="url" :value="form.privacy_url" placeholder="https://" :disabled="!loaded" @input="set('privacy_url', $event.target.value)" /></div></div>
      </div>
      <div class="cfg-row no-divider">
        <div class="label-col"><label for="cc-policy-url">{{ t('Pagina della cookie policy') }}</label></div>
        <div class="control-col"><div class="cfg-input"><input id="cc-policy-url" type="url" :value="form.cookie_policy_url" placeholder="https://" :disabled="!loaded" @input="set('cookie_policy_url', $event.target.value)" /></div></div>
      </div>
    </div>
  </div>

  <!-- Tabella dei cookie -->
  <div class="cfg-card">
    <div class="cfg-card-head">
      <div class="head-ic">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 10h18M9 10v10"/></svg>
      </div>
      <div>
        <h3>{{ t('Tabella dei cookie') }} <InfoTip :titolo="t('Tabella dei cookie')" :testo="t('I cookie che il sito usa, mostrati al visitatore in fondo alla finestra delle preferenze («Dettaglio cookie utilizzati»).')" /></h3>
      </div>
    </div>
    <div class="cfg-card-body" style="padding: 0;">
      <div v-if="!tabella.length" class="srv-vuoto cc-tab-vuota">{{ t('Nessun cookie in tabella') }}</div>
      <div v-for="(r, i) in tabella" :key="i" class="cc-tab-riga">
        <div class="cfg-input"><input type="text" :value="r.name" :placeholder="t('Nome')" :aria-label="t('Nome')" :disabled="!loaded" @input="setRiga(r, 'name', $event.target.value)" /></div>
        <div class="cfg-input"><input type="text" :value="r.provider" :placeholder="t('Fornitore')" :aria-label="t('Fornitore')" :disabled="!loaded" @input="setRiga(r, 'provider', $event.target.value)" /></div>
        <div class="cfg-input"><input type="text" :value="r.purpose" :placeholder="t('Scopo')" :aria-label="t('Scopo')" :disabled="!loaded" @input="setRiga(r, 'purpose', $event.target.value)" /></div>
        <div class="cfg-input"><input type="text" :value="r.expiry" :placeholder="t('Scadenza')" :aria-label="t('Scadenza')" :disabled="!loaded" @input="setRiga(r, 'expiry', $event.target.value)" /></div>
        <CfgSelect size="sm" :model-value="r.category || 'necessary'" :options="opzioniCategoria" :disabled="!loaded" @update:model-value="setRiga(r, 'category', $event)" />
        <button type="button" class="cfg-btn cfg-btn-secondary srv-togli" :disabled="!loaded" :aria-label="t('Togli')" @click="togliRiga(i)">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14"/></svg>
        </button>
      </div>
      <div class="cc-tab-azioni">
        <button type="button" class="cfg-btn cfg-btn-secondary" :disabled="!loaded" @click="aggiungiRiga">{{ t('Aggiungi cookie') }}</button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, inject, nextTick, onMounted, onBeforeUnmount } from 'vue';
import { t } from '@/i18n';
import InfoTip from '@/components/Builder/InfoTip.vue';
import CfgNumber from './controls/CfgNumber.vue';
import CfgSelect from './controls/CfgSelect.vue';
import { okOrThrow, cfgJob, assertLoaded, reloadJob } from './cfgSave';
import { useCfgLettura } from './composables/useCfgLettura';

const TAB_ID = 'cookie';
const shellDirty = inject('setDirty', () => {});
const setDirty = (v) => shellDirty(v, TAB_ID);
const loaded = ref(false);
// Prima lettura: finché non riesce la shell mostra scheletro o errore al posto della scheda.
const lettura = useCfgLettura(TAB_ID, loaded, () => loadSettings());
// Esito della lettura fallita (stato HTTP o «nessuna risposta valida»): con la
// scheda bloccata, senza questa riga non si capiva perché nulla rispondesse.
const loadError = ref('');

// Valori della prima apertura: ogni lettura riparte da qui (vedi loadSettings).
const copia = (v) => JSON.parse(JSON.stringify(v));
// Le chiavi del banner (Olobuild_Cookie_Consent::get_options()), coi suoi stessi valori iniziali: la scheda
// mostra e salva solo ciò che il banner legge davvero.
const INIZIALE_FORM = {
  // Spento come il default del runtime: un sito mai salvato NON ha il banner.
  enabled: false,
  auto_block: true,
  block_iframes: true,
  gcm_enabled: false,
  consent_duration: 365,
  reshow_days: 0,
  banner_version: 1,
  disposizione: 'striscia-basso',
  finestra: 'elenco',
  bg_color: '#ffffff',
  text_color: '#1f2937',
  btn_primary_bg: '#2563eb',
  btn_primary_text: '#ffffff',
  btn_secondary_bg: '#e5e7eb',
  btn_secondary_text: '#374151',
  border_radius: 12,
  overlay: true,
  show_reject_all: true,
  show_preferences: true,
  privacy_url: '',
  cookie_policy_url: '',
};
const FINESTRE = [
  { v: 'elenco', label: 'Elenco' },
  { v: 'interruttori', label: 'A interruttori' },
  { v: 'fisarmonica', label: 'A fisarmonica' },
];
const BOOLEANI = ['enabled', 'auto_block', 'block_iframes', 'gcm_enabled', 'overlay', 'show_reject_all', 'show_preferences'];
const COLORI = [
  { k: 'bg_color', label: 'Sfondo', base: '#ffffff' },
  { k: 'text_color', label: 'Testo', base: '#1f2937' },
  { k: 'btn_primary_bg', label: 'Pulsante principale', base: '#2563eb' },
  { k: 'btn_primary_text', label: 'Testo del pulsante principale', base: '#ffffff' },
  { k: 'btn_secondary_bg', label: 'Altri pulsanti', base: '#e5e7eb' },
  { k: 'btn_secondary_text', label: 'Testo degli altri pulsanti', base: '#374151' },
];
// «Chiedi di nuovo a tutti»: alza banner_version una volta per salvataggio.
const versioneAlzata = ref(false);
function chiediDiNuovo() {
  set('banner_version', (parseInt(form.value.banner_version, 10) || 1) + 1);
  versioneAlzata.value = true;
}
// Tabella dei cookie (cookie_table): righe nome, fornitore, scopo, scadenza, categoria.
const tabella = ref([]);
function setRiga(r, k, v) {
  if (r[k] === v) return;
  r[k] = v;
  setDirty(true);
}
function aggiungiRiga() {
  tabella.value.push({ name: '', provider: '', purpose: '', expiry: '', category: 'necessary' });
  setDirty(true);
}
function togliRiga(i) {
  tabella.value.splice(i, 1);
  setDirty(true);
}
const form = ref(copia(INIZIALE_FORM));

// Le 8 disposizioni del banner (Olobuild_Cookie_Consent::DISPOSIZIONI), con il rettangolo del disegnino
// dentro uno schermo 80×52: x, y, larghezza, altezza.
const DISPOSIZIONI = [
  { v: 'striscia-alto',     label: 'Striscia in alto',   r: [1, 1, 78, 11] },
  { v: 'card-sinistra',     label: 'Card a sinistra',    r: [6, 25, 28, 20] },
  { v: 'card-centro',       label: 'Card al centro',     r: [26, 25, 28, 20] },
  { v: 'card-destra',       label: 'Card a destra',      r: [46, 25, 28, 20] },
  { v: 'striscia-basso',    label: 'Striscia in basso',  r: [1, 40, 78, 11] },
  { v: 'notifica-sinistra', label: 'Notifica a sinistra', r: [5, 39, 34, 9] },
  { v: 'notifica-centro',   label: 'Notifica al centro', r: [23, 39, 34, 9] },
  { v: 'notifica-destra',   label: 'Notifica a destra',  r: [41, 39, 34, 9] },
];

// Le categorie vere del banner (Olobuild_Cookie_Consent::CATEGORIES), col nome scritto nei testi del banner.
const CATEGORIE = [
  { id: 'necessary',   k: 'cat_necessary_label',   nome: 'Necessari' },
  { id: 'preferences', k: 'cat_preferences_label', nome: 'Preferenze' },
  { id: 'analytics',   k: 'cat_analytics_label',   nome: 'Analitici' },
  { id: 'marketing',   k: 'cat_marketing_label',   nome: 'Marketing' },
];
const opzioniCategoria = CATEGORIE.map((c) => ({ value: c.id, get label() { return testi.value[c.k] || t(c.nome); } }));

// I servizi (Olobuild_Cookie_Consent::servizi()): i noti con categoria ed «elencato», i propri anche da togliere.
const servizi = ref([]);
const nuovo = ref({ nome: '', domini: '', categoria: 'marketing' });
const serviziDi = (cat) => servizi.value.filter((sv) => sv.categoria === cat);
const elencati = (cat) => serviziDi(cat).filter((sv) => sv.mostra).length;
function setServizio(sv, k, v) {
  if (sv[k] === v) return;
  sv[k] = v;
  setDirty(true);
}
function togliServizio(sv) {
  servizi.value = servizi.value.filter((x) => x !== sv);
  setDirty(true);
}
function aggiungiServizio() {
  const nome = nuovo.value.nome.trim();
  if (!nome) return;
  const domini = nuovo.value.domini.split(',').map((d) => d.trim()).filter(Boolean);
  servizi.value.push({ id: '', nome, categoria: nuovo.value.categoria, domini, mostra: true, proprio: true });
  nuovo.value = { nome: '', domini: '', categoria: nuovo.value.categoria };
  setDirty(true);
}

// I testi che il banner del sito mostra davvero (Olobuild_Cookie_Consent::TESTI): nella lingua principale le chiavi
// del runtime, nelle altre lingue di OLOlang testi_lingue[lingua][chiave] (vuoto = il testo principale). Prima qui
// c'erano testi italiano/inglese che il banner non leggeva.
const CAMPI_TESTO = [
  { k: 'banner_title', label: 'Titolo banner' },
  { k: 'banner_message', label: 'Testo banner', lungo: true },
  { k: 'accept_all_text', label: 'Pulsante Accetta' },
  { k: 'reject_all_text', label: 'Pulsante Rifiuta' },
  { k: 'preferences_text', label: 'Pulsante Preferenze' },
  { k: 'save_text', label: 'Pulsante Salva preferenze' },
  { k: 'privacy_text', label: 'Link alla privacy' },
  { k: 'cookie_policy_text', label: 'Link alla cookie policy' },
  { k: 'cat_necessary_label', label: 'Cookie necessari: nome' },
  { k: 'cat_necessary_desc', label: 'Cookie necessari: descrizione', lungo: true },
  { k: 'cat_analytics_label', label: 'Cookie di statistica: nome' },
  { k: 'cat_analytics_desc', label: 'Cookie di statistica: descrizione', lungo: true },
  { k: 'cat_marketing_label', label: 'Cookie di marketing: nome' },
  { k: 'cat_marketing_desc', label: 'Cookie di marketing: descrizione', lungo: true },
  { k: 'cat_preferences_label', label: 'Cookie di preferenza: nome' },
  { k: 'cat_preferences_desc', label: 'Cookie di preferenza: descrizione', lungo: true },
];
const lingue = ref([]);
const principale = ref('');
const activeLang = ref('');
const testi = ref({});
const testiLingue = ref({});

function testo(k) {
  if (!activeLang.value || activeLang.value === principale.value) return testi.value[k] || '';
  return (testiLingue.value[activeLang.value] || {})[k] || '';
}
function segnaposto(k) {
  return activeLang.value && activeLang.value !== principale.value ? (testi.value[k] || '') : '';
}


const confirmOn = ref(false);
const switchEl = ref(null);
const confirmBtn = ref(null);

// Niente «modifiche» che lasciano il valore com'era: CfgNumber riemette il numero
// a ogni uscita dal campo, e bastava passarci col Tab perché «Salva impostazioni»
// rispedisse tutta la scheda. Prima della lettura i controlli sono disabilitati;
// una modifica che arrivasse comunque segna la scheda, e il salvataggio si ferma
// a voce alta con «dati non caricati» (assertLoaded) invece di perderla in silenzio.
function set(k, v) {
  if (form.value[k] === v) return;
  form.value[k] = v;
  setDirty(true);
}
function setTesto(k, v) {
  if (testo(k) === v) return;
  if (!activeLang.value || activeLang.value === principale.value) {
    testi.value[k] = v;
  } else {
    testiLingue.value[activeLang.value] = { ...(testiLingue.value[activeLang.value] || {}), [k]: v };
  }
  setDirty(true);
}

// Spegnere è immediato; accendere passa da una conferma in linea che dice
// cosa cambia sul sito pubblico.
function onToggleEnabled() {
  if (!loaded.value) return;
  if (form.value.enabled) {
    confirmOn.value = false;
    set('enabled', false);
    return;
  }
  confirmOn.value = true;
  nextTick(() => { if (confirmBtn.value) confirmBtn.value.focus(); });
}
function chiudiConferma() {
  confirmOn.value = false;
  nextTick(() => { if (switchEl.value) switchEl.value.focus(); });
}
function confermaAccensione() {
  set('enabled', true);
  chiudiConferma();
}
function annullaAccensione() { chiudiConferma(); }


function previewBanner() {
  // L'anteprima mostra anche la disposizione scelta e non ancora salvata (solo a chi amministra).
  window.open((window.oloData?.siteUrl || '/') + '?olo_cookie_preview=' + encodeURIComponent(form.value.disposizione || '1'), '_blank', 'noopener');
}

async function loadSettings() {
  loadError.value = '';
  try {
    // okOrThrow: un 403 (nonce scaduto, plugin di sicurezza) o un 500 diventa un errore con lo stato.
    const res = await okOrThrow(lettura.fetch(`${window.oloData.restUrl}cookie-consent`, { headers: { 'X-WP-Nonce': window.oloData.nonce } }));
    const data = await res.json();
    // Si riparte dai valori iniziali: l'option mai salvata vale [] e i rami qui
    // sotto non toccherebbero niente, lasciando a video ciò che «Annulla» deve togliere.
    form.value = copia(INIZIALE_FORM);
    servizi.value = [];
    testi.value = {};
    testiLingue.value = {};
    tabella.value = [];
    versioneAlzata.value = false;
    confirmOn.value = false;
    if (data) {
      // Il GET dà le opzioni del banner come le usa il sito (default + salvato).
      Object.keys(INIZIALE_FORM).forEach((k) => {
        if (data[k] === undefined || data[k] === null) return;
        form.value[k] = BOOLEANI.includes(k) ? !!data[k] : data[k];
      });
      if (Array.isArray(data.cookie_table)) tabella.value = copia(data.cookie_table);
      if (data.disposizione) form.value.disposizione = data.disposizione;
      if (Array.isArray(data.servizi)) servizi.value = copia(data.servizi);
      CAMPI_TESTO.forEach(({ k }) => { testi.value[k] = typeof data[k] === 'string' ? data[k] : ''; });
      testiLingue.value = data.testi_lingue && !Array.isArray(data.testi_lingue) ? copia(data.testi_lingue) : {};
      const l = data.lingue;
      principale.value = l && l.principale ? l.principale.codice : '';
      lingue.value = l ? [l.principale, ...(l.altre || [])].filter(Boolean) : [];
      if (!lingue.value.some((x) => x.codice === activeLang.value)) activeLang.value = principale.value;
    }
    loaded.value = true;
  } catch (e) {
    // Senza lettura la scheda resta bloccata (loaded false): si dice perché.
    // Rete assente o corpo non JSON non hanno uno stato HTTP da mostrare.
    loadError.value = e && /^\d{3}\b/.test(String(e.message)) ? String(e.message) : t('nessuna risposta valida');
  }
}

async function saveSettings() {
  assertLoaded(loaded);
  await okOrThrow(fetch(`${window.oloData.restUrl}cookie-consent`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': window.oloData.nonce },
    body: JSON.stringify({ ...form.value, servizi: servizi.value, cookie_table: tabella.value.filter((r) => (r.name || '').trim()), ...testi.value, testi_lingue: testiLingue.value }),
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

<style scoped>
/* Disposizione: otto disegnini dello schermo col banner al suo posto */
.disp-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; }
@media (max-width: 700px) { .disp-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
.disp-opt {
  display: flex; flex-direction: column; align-items: center; gap: 6px;
  padding: 10px 8px 8px; border: 1px solid var(--c-line); border-radius: 8px;
  background: var(--c-surface, #fff); color: var(--c-text-mute); font-size: 12px; cursor: pointer;
  transition: border-color .15s, color .15s, background .15s;
}
.disp-opt svg { width: 100%; max-width: 110px; height: auto; }
.disp-opt:hover:not(:disabled) { border-color: var(--c-text-faint); color: var(--c-text); }
.disp-opt.is-on { border-color: var(--c-red); color: var(--c-navy); background: var(--c-red-soft); }
.disp-opt:focus-visible { outline: 2px solid var(--c-red); outline-offset: 2px; }
.disp-opt:disabled { opacity: .55; cursor: not-allowed; }
.disp-schermo { fill: none; stroke: currentColor; stroke-width: 1.5; opacity: .55; }
.disp-banner { fill: currentColor; opacity: .18; stroke: currentColor; stroke-width: 1.2; }
.disp-opt.is-on .disp-banner { fill: var(--c-red); opacity: .35; stroke: var(--c-red); }
.disp-righe { stroke: currentColor; stroke-width: 1.2; stroke-linecap: round; opacity: .7; }

/* Aspetto */
.cc-colori { display: grid; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); gap: 8px 14px; }
.cc-colore { display: flex; align-items: center; gap: 8px; font-size: 12.5px; color: var(--c-text); cursor: pointer; }
.cc-colore input { width: 30px; height: 26px; padding: 0; border: 1px solid var(--c-line); border-radius: 6px; background: none; cursor: pointer; flex: 0 0 auto; }
.cc-colore input:focus-visible { outline: 2px solid var(--c-red); outline-offset: 2px; }
/* Tabella dei cookie */
.cc-tab-vuota { padding: 12px 22px 0; }
.cc-tab-riga { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr) minmax(0, 1.6fr) minmax(0, .8fr) 140px 34px; gap: 8px; align-items: center; padding: 8px 22px 0; }
.cc-tab-azioni { padding: 12px 22px; }
@media (max-width: 900px) { .cc-tab-riga { grid-template-columns: 1fr 1fr; padding-bottom: 8px; border-bottom: 1px solid var(--c-line-soft); } }
.srv-script { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; padding: 12px 22px; border-top: 1px solid var(--c-line-soft); font-size: 12.5px; color: var(--c-text-mute); }
.srv-script span { flex: 1 1 320px; min-width: 0; }
.srv-script a { text-decoration: none; }

/* Categorie e servizi */
.srv-cat { border-bottom: 1px solid var(--c-line-soft); padding: 10px 22px 6px; }
.srv-cat-head { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 4px; }
.srv-cat-nome { font-weight: 600; font-size: 14px; color: var(--c-navy); }
.srv-cat-conto { margin-left: auto; font-size: 12px; font-family: var(--c-mono); color: var(--c-text-mute); }
.srv-vuoto { font-size: 12px; color: var(--c-text-faint); padding: 2px 0 6px; }
.srv-row { display: grid; grid-template-columns: auto minmax(0, 1fr) 150px 34px; gap: 12px; align-items: center; padding: 5px 0; }
.srv-nome { min-width: 0; display: flex; flex-direction: column; }
.srv-nome b { font-size: 13px; font-weight: 600; color: var(--c-text); }
.srv-domini { font-size: 11.5px; color: var(--c-text-mute); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.srv-togli { padding: 0; width: 34px; height: 30px; display: inline-flex; align-items: center; justify-content: center; }
.srv-togli svg { width: 15px; height: 15px; }
.srv-nuovo { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1.4fr) 150px auto; gap: 8px; align-items: center; padding: 12px 22px; }
@media (max-width: 760px) {
  .srv-row { grid-template-columns: auto minmax(0, 1fr) 34px; }
  .srv-row .srv-cat-sel { grid-column: 2 / 3; }
  .srv-nuovo { grid-template-columns: 1fr; }
}
.cat-required { font-size: 9px; padding: 1px 5px; }
.cat-required .dot { width: 5px; height: 5px; }
.cookie-confirm {
  display: grid; gap: 10px;
  margin: 4px 0 14px;
  padding: 14px 18px;
  background: var(--c-warning-soft);
  border: 1px solid var(--c-warning-soft);
  border-left: 3px solid var(--c-warning);
  border-radius: 10px;
  font-size: 13px;
  color: var(--c-text);
}
.cookie-confirm b { color: var(--c-navy); }
.cookie-confirm ul { margin: 0; padding-left: 18px; display: grid; gap: 4px; line-height: 1.5; }
.cookie-confirm ul li { margin: 0; list-style: disc; }
.cookie-confirm-actions { display: flex; flex-wrap: wrap; gap: 8px; }
.cookie-confirm .cfg-btn:focus-visible,
.cookie-enabled:focus-visible { outline: 2px solid var(--c-red); outline-offset: 2px; }
.cookie-load-error {
  margin: 0 0 16px;
  padding: 12px 16px;
  background: var(--c-red-soft);
  border: 1px solid var(--c-red-soft-2);
  border-left: 3px solid var(--c-red);
  border-radius: 10px;
  font-size: 13px;
  color: var(--c-red-dark);
}
/* Finché la lettura non arriva i controlli sono disabilitati, e deve vedersi
   (l'interruttore ha già lo stile :disabled globale). */
.cfg-segment button:disabled,
.cfg-input input:disabled,
.cfg-textarea textarea:disabled,
.cfg-number :deep(input:disabled) { opacity: .55; cursor: not-allowed; }
.cta-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; }
@media (max-width: 900px) { .cta-grid { grid-template-columns: 1fr; } }
</style>
