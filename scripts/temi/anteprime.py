# -*- coding: utf-8 -*-
"""Le anteprime dei temi per la Vetrina e per il selettore del builder, rifatte dalle demo:
  screenshot-<v>.jpg         la home al computer, 600 px di larghezza (dai primi 6400 px di pagina a 1440)
  screenshot-mobile-<v>.jpg  la home al telefono, 260 px (dai primi 6400 px a 390)
  anteprima-<v>.mp4          dieci secondi della pagina vera che scorre, 640×480

Il numero <v> è quello del theme.json + 1: un file già pubblicato non si sovrascrive mai (i siti con la versione di
prima lo usano ancora). Le foto si scattano col «movimento ridotto»: così i passaggi fra le sezioni non lasciano spazi
vuoti e i titoli animati sono al loro posto. Il video no: lì il movimento è quello che si vuole far vedere.

Poi: python anteprime.py <cartella> --numeri scrive nei theme.json i numeri dei file che la cartella contiene, e la
cartella si carica nella libreria (olobuild-library/themes/<tema>/) PRIMA di pubblicare la versione.

uso: python anteprime.py <cartella> [--base http://…/demo] [--foto] [--video] [--insieme 3] tema [tema …]
     python anteprime.py <cartella> --numeri"""
import asyncio
import glob
import io
import json
import os
import re
import subprocess
import sys
import tempfile
import time

QUI = os.path.dirname(os.path.abspath(__file__))
TEMI = os.path.join(QUI, '..', '..', 'assets', 'data', 'themes')
CHIAVI = {'preview_v': 'screenshot-%s.jpg', 'preview_mobile_v': 'screenshot-mobile-%s.jpg', 'preview_video_v': 'anteprima-%s.mp4'}
# Ciò che non è del tema: il cursore fermo nell'angolo, il «torna in cima», la barra di WordPress, il piede del server di prova.
NASCONDI = ('#wpadminbar,#turnkey-credit,[class*="olo-cursor"],[id*="olo-cursor"],[class*="back-to-top"],[class*="backtotop"]'
            '{display:none!important}html{margin-top:0!important;scrollbar-width:none}::-webkit-scrollbar{display:none}'
            '[data-corto]{height:var(--corto)!important;min-height:0!important}[data-nitido]{filter:none!important}'
            '[data-srotolato]{display:none!important}')
# La corsa dei passaggi (la sezione o il Pro Slider fermi mentre si scorre) in una foto sarebbe spazio vuoto: il contenitore
# torna alto quanto ciò che tiene fermo (dal foglio di stile: l'altezza in linea la riscrive lo script a ogni ridimensionamento). E via le barre fissate in fondo allo schermo, che finirebbero a metà pagina.
# I passaggi (percorso, prismi, mazzo…) si srotolano: le tappe una sotto l'altra.
# Una tappa senza foto né video di sfondo si stringe attorno a ciò che contiene: a schermo intero, ferma, sarebbe mezza vuota.
ACCORCIA = """() => { const spoglia = x => getComputedStyle(x).backgroundImage === 'none' && ![...x.children].some(c => !c.matches('.uk-container,style,script')
     && (c.matches('img,video,picture') || c.querySelector('img,video') || getComputedStyle(c).backgroundImage !== 'none'));
   document.querySelectorAll('.olo-h-group').forEach(g => { const t = g.querySelector('.olo-h-track'); if (!t) return;
    [...t.children].forEach(x => { if (x.matches('.uk-section') && spoglia(x)) x.dataset.stretta = ''; if (x.matches('.uk-section')) Object.entries({position: 'relative', inset: 'auto', transform: 'none', 'clip-path': 'none',
      opacity: '1', visibility: 'visible', width: '100%', ...(spoglia(x) ? {'min-height': '0', height: 'auto'} : {})}).forEach(([k, v]) => x.style.setProperty(k, v, 'important')); x.querySelectorAll(':scope > .uk-container').forEach(c => { ['transform', 'opacity'].forEach(k => { if (c.style[k]) c.style.setProperty(k, k == 'opacity' ? '1' : 'none', 'important'); }); }); g.parentNode.insertBefore(x, g); }); g.dataset.srotolato = ''; });
   const m = document.querySelector('#olo-main-content') || document.body; let n = 0;
  [...m.querySelectorAll('*')].reverse().forEach(e => { const h = e.getBoundingClientRect().height; if (h < innerHeight + 300) return;
    const f = [...e.children].filter(x => !/^(STYLE|SCRIPT|TEMPLATE)$/.test(x.tagName) && getComputedStyle(x).display !== 'none' && getComputedStyle(x).position !== 'absolute');
    if (!f.some(x => /sticky|fixed/.test(getComputedStyle(x).position)) && !e.classList.contains('mps-scroll-fixed-wrapper')) return;
    const k = f.reduce((a, x) => a + x.getBoundingClientRect().height, 0);
    if (k > 200 && h - k > 250) { e.style.setProperty('--corto', Math.round(k) + 'px'); e.dataset.corto = ''; n++; } });
  return n; }"""
# La messa a fuoco che segue lo scorrimento: in una foto intera ciò che sta sotto il primo schermo resterebbe sfocato.
A_FUOCO = """() => document.querySelectorAll('.olo-frontend-tile').forEach(e => { if (/blur/.test(getComputedStyle(e).filter)) e.dataset.nitido = ''; })"""
VIA_BARRE = """() => {document.querySelectorAll('body *').forEach(e => { const c = getComputedStyle(e); if (c.position === 'fixed' && e.getBoundingClientRect().top > innerHeight * .4) e.style.setProperty('display', 'none', 'important'); }); }"""
# Le scene del Pro Slider non girano da sole: l'anteprima è sempre la prima.
PRIMA_SCENA = """(() => { const p = JSON.parse; JSON.parse = function () { const o = p.apply(this, arguments);
  if (o && typeof o === 'object' && 'autoplaySpeed' in o) o.autoplay = false; return o; }; })()"""
SCORRI = """async ([passi]) => { const q = t => t < .5 ? 4*t*t*t : 1 - Math.pow(-2*t + 2, 3) / 2; let y0 = scrollY;
  for (const [attesa, corsa, durata] of passi) { await new Promise(r => setTimeout(r, attesa)); const a = scrollY, t0 = performance.now();
    await new Promise(r => { const f = n => { const k = Math.min(1, (n - t0) / durata); scrollTo({top: a + corsa * q(k), behavior: 'instant'}); k < 1 ? requestAnimationFrame(f) : r(); }; requestAnimationFrame(f); }); } }"""


def numero(tema, chiave):
    j = json.load(open(os.path.join(TEMI, tema, 'theme.json'), encoding='utf-8'))
    v = str(j.get(chiave) or '0')
    return int(v) + 1 if v.isdigit() else 1


PESANTI = ('stylesheet', 'script', 'font', 'image', 'fetch', 'xhr')


def guarda(pg):
    """Fogli di stile, script, caratteri e foto che non arrivano (persi) o sono ancora in viaggio: una pagina incompleta non
    diventa un'anteprima."""
    persi, viaggio = [], set()

    def fine(q, rotta=False):
        viaggio.discard(q)
        if rotta and q.resource_type in PESANTI and 'ABORTED' not in (q.failure or ''):
            persi.append(q.url)
    pg.on('request', lambda q: viaggio.add(q) if q.resource_type in PESANTI else None)
    pg.on('requestfinished', fine)
    pg.on('requestfailed', lambda q: fine(q, True))
    pg.on('response', lambda x: persi.append(x.url) if x.status >= 500 else None)
    return persi, viaggio


async def arrivato(pg, viaggio, quanto=45):
    """Aspetta che non ci sia più niente in viaggio per un secondo intero."""
    calmo, t0 = 0, time.time()
    while calmo < 5:
        if time.time() - t0 > quanto:
            raise RuntimeError('ancora in viaggio dopo %d s: %s' % (quanto, next(iter(viaggio)).url if viaggio else '?'))
        await pg.wait_for_timeout(200)
        calmo = 0 if viaggio else calmo + 1


# Le scene a metà pagina che si compongono scorrendo (lo slider resta fermo e la pagina lo fa avanzare).
SCENE = '''() => [...document.querySelectorAll('.mps-scroll-fixed-wrapper')].filter(e => e.firstElementChild && e.getBoundingClientRect().top + scrollY > innerHeight)
  .map(e => { const s = e.firstElementChild.getBoundingClientRect(), w = e.getBoundingClientRect(); return [Math.round(w.top + scrollY), Math.round(w.height), Math.round(s.top + scrollY), Math.round(s.height)]; })'''


async def scena_finita(b, url, vista, telefono, n):
    """Col movimento ridotto la scena resta all'inizio (il foglio bianco, il piatto vuoto): si fotografa a parte, col movimento
    normale, quasi a fine corsa."""
    from PIL import Image
    pg = await b.new_page(viewport=vista, has_touch=telefono)
    try:
        await pg.goto(url, wait_until='load', timeout=45000)
        await pg.add_style_tag(content=NASCONDI)
        for y in range(0, 9600, 480):
            await pg.evaluate('y => scrollTo({top: y, behavior: "instant"})', y)
            await pg.wait_for_timeout(150)
        await pg.wait_for_timeout(800)
        fatte = []
        for i in range(n):
            for k in (0, .5, .97):  # la pagina può allungarsi mentre si scorre: la misura si riprende ogni volta
                su, alta, _, h = (await pg.evaluate(SCENE))[i]
                await pg.evaluate('y => scrollTo({top: y, behavior: "instant"})', su + (alta - h) * k)
                await pg.wait_for_timeout(600)
            await pg.wait_for_timeout(1200)
            await pg.evaluate(VIA_BARRE)  # il «torna in cima» compare solo dopo aver scorso
            fatte.append(Image.open(io.BytesIO(await pg.screenshot())).convert('RGB').crop((0, 0, vista['width'], min(h, vista['height']))))
        return fatte
    finally:
        await pg.close()


async def foto(b, base, tema, dove, largo):
    from PIL import Image, ImageChops, ImageStat
    telefono = largo < 800
    pg = await b.new_page(viewport={'width': largo, 'height': 844 if telefono else 900}, reduced_motion='reduce', has_touch=telefono)
    try:
        await pg.add_init_script(PRIMA_SCENA)
        persi, viaggio = guarda(pg)
        await pg.goto('%s/%s/' % (base, tema), wait_until='load', timeout=45000)
        await pg.add_style_tag(content=NASCONDI)
        await arrivato(pg, viaggio)
        await pg.wait_for_timeout(2600)
        await pg.evaluate(VIA_BARRE)
        # la prima schermata si scatta appena caricata, prima di accorciare: dopo, il Pro Slider si crede a fine corsa e i livelli escono di scena
        fondo = await pg.evaluate('''() => { const e = document.querySelector('.mps-scroll-fixed-wrapper > *'); const b = e ? e.getBoundingClientRect() : 0;
            return Math.round(b && b.top < innerHeight / 2 && b.height < innerHeight * 1.3 ? b.bottom : innerHeight); }''')
        cima = Image.open(io.BytesIO(await pg.screenshot())).convert('RGB')
        if fondo > cima.height:  # la testata più uno slider alto quanto lo schermo: serve anche la striscia sotto
            tutta = Image.open(io.BytesIO(await pg.screenshot(full_page=True, clip={'x': 0, 'y': 0, 'width': largo, 'height': fondo}))).convert('RGB')
            diverse = ImageStat.Stat(ImageChops.difference(cima, tutta.crop((0, 0) + cima.size))).mean
            if max(diverse) < 25:  # lo scatto intero può azzerare gli effetti che seguono lo scorrimento: solo la striscia
                tutta.paste(cima, (0, 0))
                cima = tutta
        y = 0
        while y < min(10500, await pg.evaluate('document.documentElement.scrollHeight')):
            await pg.evaluate('y => scrollTo({top: y, behavior: "instant"})', y)
            await pg.wait_for_timeout(200)
            y += 480
        await arrivato(pg, viaggio)  # le foto pigre comprese; poi si torna in cima e si lascia assestare la pagina
        await pg.evaluate('scrollTo({top: 0, behavior: "instant"})')
        await pg.wait_for_timeout(700)
        await pg.evaluate(ACCORCIA)
        await pg.evaluate('dispatchEvent(new Event("resize"))')
        await pg.wait_for_timeout(1600)
        await pg.evaluate(A_FUOCO)
        alta = min(6400, await pg.evaluate('document.documentElement.scrollHeight'))
        im = Image.open(io.BytesIO(await pg.screenshot(full_page=True, clip={'x': 0, 'y': 0, 'width': largo, 'height': alta}))).convert('RGB')
        # dalla prima sezione stretta in giù la prima schermata non combacia più
        fino = await pg.evaluate('() => { const e = document.querySelector("[data-stretta]"); return e ? Math.round(e.getBoundingClientRect().top + scrollY) : 1e6; }')
        im.paste(cima.crop((0, 0, cima.width, min(cima.height, fino))), (0, 0))
        scene = [x for x in await pg.evaluate(SCENE) if x[2] < alta]
        if scene:
            finite = await scena_finita(b, '%s/%s/' % (base, tema), pg.viewport_size, telefono, len(scene))
            for (_, _, su, h), q in zip(scene, finite):
                if abs(q.height - h) < 3:
                    im.paste(q, (0, su))
        fine = 260 if telefono else 600
        scambio = await pg.evaluate('''() => [...document.querySelectorAll('.olo-sechead__headline')].filter(e => getComputedStyle(e).getPropertyValue('--olo-sh-fs-now').trim()).length''')
        if scambio and not telefono:
            raise RuntimeError('titoli con la misura del telefono')
        if persi:
            raise RuntimeError('non arrivati %d file, il primo %s' % (len(persi), persi[0]))
        im = im.resize((fine, round(alta * fine / largo)), Image.LANCZOS)
        im.save(dove, quality=80, optimize=True, progressive=True)
    finally:
        await pg.close()


async def video(b, base, tema, dove, tmp):
    c = await b.new_context(viewport={'width': 1440, 'height': 1080}, record_video_dir=tmp, record_video_size={'width': 1440, 'height': 1080})
    pg = await c.new_page()
    t0 = time.time()
    persi, viaggio = guarda(pg)
    try:
        await pg.add_init_script('addEventListener("DOMContentLoaded",()=>{const s=document.createElement("style");s.textContent=%s;document.head.append(s)})' % json.dumps(NASCONDI))
        await pg.goto('%s/%s/' % (base, tema), wait_until='load', timeout=45000)
        await pg.wait_for_timeout(700)
        da = time.time() - t0
        await pg.evaluate(SCORRI, [[[2300, 940, 2300], [1500, 900, 2300], [1900, 0, 10]]])
    finally:
        await c.close()
    grezzo = await pg.video.path()
    if persi:
        raise RuntimeError('non arrivati %d file, il primo %s' % (len(persi), persi[0]))
    r = await asyncio.create_subprocess_exec('ffmpeg', '-v', 'error', '-y', '-ss', '%.2f' % da, '-i', str(grezzo), '-t', '10', '-an', '-vf', 'scale=640:480:flags=lanczos,fps=30',
                                             '-c:v', 'libx264', '-profile:v', 'main', '-preset', 'slow', '-crf', '27', '-pix_fmt', 'yuv420p', '-movflags', '+faststart', dove)
    if await r.wait():
        raise RuntimeError('ffmpeg')
    os.remove(grezzo)


async def giro(cartella, base, temi, cosa, insieme):
    from playwright.async_api import async_playwright
    t0, rotti = time.time(), []
    async with async_playwright() as p:
        # un browser per larghezza: nello stesso processo due pagine con lo stesso <style> se ne scambiano le regole per
        # dispositivo, e al computer uscivano i titoli del telefono
        browser = {k: await p.chromium.launch(args=['--mute-audio']) for k in CHIAVI if k in cosa}
        porta = asyncio.Semaphore(insieme)
        with tempfile.TemporaryDirectory() as tmp:
            async def uno(tema):
                async with porta:
                    os.makedirs(os.path.join(cartella, tema), exist_ok=True)
                    for chiave, nome in CHIAVI.items():
                        if chiave not in cosa:
                            continue
                        dove = os.path.join(cartella, tema, nome % numero(tema, chiave))
                        if os.path.exists(dove):
                            continue
                        for prova in (1, 2):
                            try:
                                if chiave == 'preview_video_v':
                                    await video(browser[chiave], base, tema, dove, tmp)
                                else:
                                    await foto(browser[chiave], base, tema, dove, 390 if 'mobile' in chiave else 1440)
                                break
                            except Exception as e:
                                if prova == 2:
                                    rotti.append('%s %s: %s' % (tema, chiave, str(e)[:120]))
            await asyncio.gather(*[uno(t) for t in temi])
        for b in browser.values():
            await b.close()
    print(len(temi), 'temi in', round(time.time() - t0), 's; non riusciti:', rotti or 'nessuno')


def numeri(cartella):
    n = 0
    for tema in sorted(os.listdir(cartella)):
        p = os.path.join(TEMI, tema, 'theme.json')
        if not os.path.exists(p):
            continue
        j = json.load(open(p, encoding='utf-8'))
        prima = dict(j)
        for chiave, nome in CHIAVI.items():
            f = [int(m.group(1)) for x in glob.glob(os.path.join(cartella, tema, nome % '*')) if (m := re.fullmatch(re.escape(nome).replace('%s', r'(\d+)'), os.path.basename(x)))]
            if f:
                j[chiave] = str(max(f))
        if j != prima:
            n += 1
            with open(p, 'w', encoding='utf-8', newline='\n') as fh:
                fh.write(json.dumps(j, ensure_ascii=False, separators=(',', ':')))
    print('numeri aggiornati in', n, 'temi')


def main():
    sys.stdout.reconfigure(encoding='utf-8')
    a = sys.argv[1:]
    if len(a) < 2:
        sys.exit(__doc__)
    if '--numeri' in a:
        return numeri(a[0])
    base, insieme, temi, i = 'https://olotheme.com/olobuild/demo', 3, [], 1
    cosa = set()
    while i < len(a):
        if a[i] == '--base':
            base, i = a[i + 1].rstrip('/'), i + 1
        elif a[i] == '--insieme':
            insieme, i = int(a[i + 1]), i + 1
        elif a[i] == '--foto':
            cosa |= {'preview_v', 'preview_mobile_v'}
        elif a[i] == '--video':
            cosa.add('preview_video_v')
        else:
            temi.append(a[i])
        i += 1
    asyncio.run(giro(a[0], base, temi, cosa or set(CHIAVI), insieme))


if __name__ == '__main__':
    main()
