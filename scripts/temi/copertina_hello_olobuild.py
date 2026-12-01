# -*- coding: utf-8 -*-
"""
La copertina di Hello Olobuild in Aspetto → Temi (includes/theme-bundle/screenshot.png, 1200×900 come chiede
WordPress). Senza, il tema attivo compariva come un riquadro a scacchi e non si riconosceva (1 dic 2026).
Si può rilanciare.
"""
import os
from PIL import Image, ImageDraw, ImageFont

RADICE = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
USCITA = os.path.join(RADICE, 'includes', 'theme-bundle', 'screenshot.png')
LOGO = os.path.join(RADICE, 'assets', 'img', 'olobuild-1000-orizz-w.png')
FONT = r'C:\Windows\Fonts\segoeui.ttf'
FONT_B = r'C:\Windows\Fonts\segoeuib.ttf'

W, H = 1200, 900
FONDO = (20, 20, 26)
ROSSO = (225, 71, 79)        # rosso del marchio
TESTO = (238, 238, 242)
TENUE = (150, 150, 162)

img = Image.new('RGB', (W, H), FONDO)
d = ImageDraw.Draw(img)

# una griglia leggera di tessere, come le tile del builder
passo = 60
for x in range(0, W, passo):
    for y in range(0, H, passo):
        d.rounded_rectangle([x + 6, y + 6, x + passo - 6, y + passo - 6], radius=6, outline=(32, 32, 40), width=1)

# il riquadro centrale
cx0, cy0, cx1, cy1 = 150, 210, 1050, 690
d.rounded_rectangle([cx0, cy0, cx1, cy1], radius=16, fill=(28, 28, 36), outline=(48, 48, 58), width=2)
d.rounded_rectangle([cx0, cy0, cx0 + 10, cy1], radius=4, fill=ROSSO)

logo = Image.open(LOGO).convert('RGBA')
lw = 520
logo = logo.resize((lw, round(logo.height * lw / logo.width)), Image.LANCZOS)
img.paste(logo, ((W - lw) // 2, 280), logo)

def centrato(testo, font, y, colore):
    l, t, r, b = d.textbbox((0, 0), testo, font=font)
    d.text(((W - (r - l)) // 2, y), testo, font=font, fill=colore)

centrato('Hello Olobuild', ImageFont.truetype(FONT_B, 64), 470, TESTO)
centrato('Il tema leggero per le pagine di OLObuild', ImageFont.truetype(FONT, 32), 560, TENUE)

img.save(USCITA, optimize=True)
print(USCITA, os.path.getsize(USCITA))
