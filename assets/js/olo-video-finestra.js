/**
 * OLObuild — «Video o PDF in una finestra» (1.4.1492; i PDF dalla 1.4.1494, vedi sorgente()).
 *
 * Un collegamento con data-olo-video (il Pulsante con «Apri in: Video in una finestra», il pulsante di un livello
 * del Pro Slider con la stessa destinazione) apre il video sopra la pagina, in una finestra, invece di portare su
 * YouTube. Utente, 30 nov 2026: «i video potrebbero partire all'interno del sito come popup? … aggiungi la funzione
 * al pulsante, così tutti possono approfittarne».
 *
 * - YouTube (watch, youtu.be, shorts, embed, live) → youtube-nocookie.com, con l'autoplay: il video si carica solo al
 *   clic, come la tile Video. Gli short stanno in verticale (9:16).
 * - Vimeo → player.vimeo.com; un file .mp4/.webm/.ogg/.mov → <video> coi controlli.
 * - Un indirizzo che non è un video: il collegamento fa quello di sempre (si apre nella stessa scheda).
 * Si chiude con Esc, con la ×, con un clic fuori dal video; il fuoco torna sul pulsante. Colori dalla palette.
 */
(function () {
  'use strict';
  if (window.oloVideoFinestra) { return; }

  function sorgente(url) {
    var u;
    try { u = new URL(url, location.href); } catch (e) { return null; }
    var host = u.hostname.replace(/^www\.|^m\./, '');
    var id = '', verticale = false;
    if (host === 'youtu.be') {
      id = u.pathname.split('/')[1] || '';
    } else if (/(^|\.)youtube(-nocookie)?\.com$/.test(host)) {
      var p = u.pathname.split('/');
      if (p[1] === 'watch') { id = u.searchParams.get('v') || ''; }
      else if (p[1] === 'shorts') { id = p[2] || ''; verticale = true; }
      else if (p[1] === 'embed' || p[1] === 'live' || p[1] === 'v') { id = p[2] || ''; }
    }
    if (id && /^[\w-]{6,}$/.test(id)) {
      var inizio = parseInt(u.searchParams.get('t') || u.searchParams.get('start') || '0', 10) || 0;
      return { tipo: 'iframe', verticale: verticale,
        src: 'https://www.youtube-nocookie.com/embed/' + id + '?autoplay=1&rel=0&playsinline=1' + (inizio ? '&start=' + inizio : '') };
    }
    if (host === 'vimeo.com' || host === 'player.vimeo.com') {
      var m = u.pathname.match(/(\d{5,})/);
      if (m) { return { tipo: 'iframe', src: 'https://player.vimeo.com/video/' + m[1] + '?autoplay=1' }; }
    }
    if (/\.(mp4|webm|ogg|ogv|mov)$/i.test(u.pathname)) { return { tipo: 'video', src: u.href }; }
    // PDF e documenti (1.4.1494, utente: «quando il pulsante è "apri il pdf" anche qui si può fare pop-up?»):
    // un file di Google Drive o un documento di Google si vede con la loro anteprima (/preview); un .pdf con il
    // lettore del browser. Sul telefono Android e iOS un .pdf in una finestra non si legge (si vede solo la prima
    // pagina o niente): lì il .pdf si apre in una nuova scheda.
    var drive = host === 'drive.google.com' && u.pathname.match(/\/file\/d\/([\w-]{10,})/);
    if (drive) { return { tipo: 'iframe', documento: true, src: 'https://drive.google.com/file/d/' + drive[1] + '/preview', apri: u.href }; }
    var gdoc = host === 'docs.google.com' && u.pathname.match(/^\/(document|presentation|spreadsheets)\/d\/([\w-]{10,})/);
    if (gdoc) { return { tipo: 'iframe', documento: true, src: 'https://docs.google.com/' + gdoc[1] + '/d/' + gdoc[2] + '/preview', apri: u.href }; }
    if (/\.pdf$/i.test(u.pathname)) {
      if (/Android|iPhone|iPad|iPod/i.test(navigator.userAgent)) { return { tipo: 'scheda', src: u.href }; }
      return { tipo: 'iframe', documento: true, src: u.href, apri: u.href };
    }
    return null;
  }

  var stile = false;
  function aggiungiStile() {
    if (stile) { return; }
    stile = true;
    var css = '.olo-vf{position:fixed;inset:0;z-index:2147483000;display:flex;align-items:center;justify-content:center;'
      + 'padding:max(56px,env(safe-area-inset-top)) 16px max(24px,env(safe-area-inset-bottom));'
      + 'background:color-mix(in srgb,var(--olo-color-dark,#000) 88%,transparent);opacity:0;transition:opacity .25s ease}'
      + '.olo-vf.is-aperta{opacity:1}'
      + '.olo-vf-schermo{position:relative;width:min(1100px,100%,calc((100vh - 120px) * 16 / 9));aspect-ratio:16/9;'
      + 'background:var(--olo-color-dark,#000);box-shadow:0 30px 80px color-mix(in srgb,var(--olo-color-dark,#000) 60%,transparent);'
      + 'transform:scale(.96);transition:transform .25s ease}'
      + '.olo-vf.is-aperta .olo-vf-schermo{transform:none}'
      + '.olo-vf-schermo.is-verticale{width:min(420px,100%,calc((100vh - 120px) * 9 / 16));aspect-ratio:9/16}'
      + '.olo-vf-schermo.is-documento{width:min(1000px,100%);height:calc(100vh - 100px);height:calc(100dvh - 100px);aspect-ratio:auto;'
      + 'background:var(--olo-color-light,#fff)}'
      + '.olo-vf-apri{position:absolute;top:max(12px,env(safe-area-inset-top));right:max(64px,calc(env(safe-area-inset-right) + 52px));'
      + 'height:44px;padding:0 16px;border-radius:22px;display:flex;align-items:center;gap:8px;text-decoration:none;font:600 13px/1 inherit;'
      + 'background:color-mix(in srgb,var(--olo-color-light,#fff) 14%,transparent);color:var(--olo-color-light,#fff)}'
      + '.olo-vf-apri:hover{background:color-mix(in srgb,var(--olo-color-light,#fff) 26%,transparent)}'
      + '.olo-vf-apri:focus-visible{outline:2px solid var(--olo-color-primary,#e1474f);outline-offset:3px}'
      + '.olo-vf-schermo iframe,.olo-vf-schermo video{position:absolute;inset:0;width:100%;height:100%;border:0;display:block}'
      + '.olo-vf-chiudi{position:absolute;top:max(12px,env(safe-area-inset-top));right:max(12px,env(safe-area-inset-right));'
      + 'width:44px;height:44px;border:0;border-radius:50%;cursor:pointer;display:flex;align-items:center;justify-content:center;'
      + 'background:color-mix(in srgb,var(--olo-color-light,#fff) 14%,transparent);color:var(--olo-color-light,#fff)}'
      + '.olo-vf-chiudi:hover{background:color-mix(in srgb,var(--olo-color-light,#fff) 26%,transparent)}'
      + '.olo-vf-chiudi:focus-visible{outline:2px solid var(--olo-color-primary,#e1474f);outline-offset:3px}'
      + '@media (prefers-reduced-motion:reduce){.olo-vf,.olo-vf-schermo{transition:none}}';
    var s = document.createElement('style');
    s.id = 'olo-video-finestra-css';
    s.textContent = css;
    document.head.appendChild(s);
  }

  var aperta = null;
  function chiudi() {
    if (!aperta) { return; }
    var a = aperta;
    aperta = null;
    document.removeEventListener('keydown', a.tasti, true);
    document.documentElement.style.overflow = a.overflow;
    a.el.classList.remove('is-aperta');
    setTimeout(function () { if (a.el.parentNode) { a.el.parentNode.removeChild(a.el); } }, 260);
    if (a.ritorno && a.ritorno.focus) { try { a.ritorno.focus({ preventScroll: true }); } catch (e) { /* niente */ } }
  }

  function apri(src, titolo, ritorno) {
    chiudi();
    aggiungiStile();
    var el = document.createElement('div');
    el.className = 'olo-vf';
    el.setAttribute('role', 'dialog');
    el.setAttribute('aria-modal', 'true');
    el.setAttribute('aria-label', titolo || 'Video');
    var schermo = document.createElement('div');
    schermo.className = 'olo-vf-schermo' + (src.verticale ? ' is-verticale' : '') + (src.documento ? ' is-documento' : '');
    var media;
    if (src.tipo === 'video') {
      media = document.createElement('video');
      media.src = src.src;
      media.controls = true;
      media.autoplay = true;
      media.playsInline = true;
    } else {
      media = document.createElement('iframe');
      media.src = src.src;
      media.title = titolo || 'Video';
      media.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
      media.allowFullscreen = true;
      // Aperto da un clic del visitatore: per il banner dei cookie vale come consenso al servizio del video.
      media.setAttribute('data-olo-clic', '1');
    }
    schermo.appendChild(media);
    var x = document.createElement('button');
    x.type = 'button';
    x.className = 'olo-vf-chiudi';
    x.setAttribute('aria-label', (window.oloVideoFinestraTesti && window.oloVideoFinestraTesti.chiudi) || 'Chiudi');
    x.innerHTML = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>';
    el.appendChild(schermo);
    el.appendChild(x);
    // un documento si può anche aprire a tutta pagina (stampare, scaricare): «Apri in una nuova scheda»
    var nuova = null;
    if (src.apri) {
      nuova = document.createElement('a');
      nuova.className = 'olo-vf-apri';
      nuova.href = src.apri;
      nuova.target = '_blank';
      nuova.rel = 'noopener noreferrer';
      nuova.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/></svg>';
      nuova.appendChild(document.createTextNode((window.oloVideoFinestraTesti && window.oloVideoFinestraTesti.nuova) || 'Apri in una nuova scheda'));
      el.appendChild(nuova);
    }
    el.addEventListener('click', function (e) { if (!schermo.contains(e.target) && (!nuova || !nuova.contains(e.target))) { chiudi(); } });
    var tasti = function (e) {
      if (e.key === 'Escape') { e.preventDefault(); chiudi(); }
      else if (e.key === 'Tab') { // il fuoco resta fra i comandi della finestra
        e.preventDefault();
        if (nuova && document.activeElement === x) { nuova.focus(); } else { x.focus(); }
      }
    };
    document.addEventListener('keydown', tasti, true);
    aperta = { el: el, tasti: tasti, ritorno: ritorno, overflow: document.documentElement.style.overflow };
    document.documentElement.style.overflow = 'hidden';
    document.body.appendChild(el);
    requestAnimationFrame(function () { el.classList.add('is-aperta'); x.focus({ preventScroll: true }); });
  }

  document.addEventListener('click', function (e) {
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) { return; }
    var a = e.target && e.target.closest ? e.target.closest('a[data-olo-video]') : null;
    if (!a) { return; }
    // nell'anteprima del builder il clic seleziona la tile: niente finestra
    if (document.documentElement.classList.contains('olo-builder-iframe') || window.OLO_IFRAME_MODE) { return; }
    var src = sorgente(a.getAttribute('href') || '');
    if (!src) { return; }
    e.preventDefault();
    if (src.tipo === 'scheda') { window.open(src.src, '_blank', 'noopener'); return; }
    apri(src, (a.textContent || '').trim(), a);
  });

  window.oloVideoFinestra = { apri: function (url, titolo) { var s = sorgente(url); if (s) { apri(s, titolo, document.activeElement); } }, chiudi: chiudi, sorgente: sorgente };
})();
