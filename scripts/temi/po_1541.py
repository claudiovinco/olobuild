# -*- coding: utf-8 -*-
"""
Le scritte nuove della 1.4.1541 (proporzioni bloccate di un livello del Pro Slider) nei .po di de_DE, en_GB,
en_US, es_ES, fr_FR (+ .mo). Si può rilanciare: aggiunge solo le voci che mancano.
"""
import os
import subprocess
import sys

VERSIONE = '1.4.1541'
LANG = r'T:\TECNICA\olobuild\languages'
MSGFMT = os.path.join(os.path.dirname(sys.executable), 'Tools', 'i18n', 'msgfmt.py')

# italiano: (de, en, es, fr)
V = {
    'Libere': ('Frei', 'Free', 'Libres', 'Libres'),
    '1:1 (cerchio, quadrato)': ('1:1 (Kreis, Quadrat)', '1:1 (circle, square)', '1:1 (círculo, cuadrado)', '1:1 (cercle, carré)'),
    'Proporzioni su misura, larghezza:altezza': ('Eigenes Seitenverhältnis, Breite:Höhe', 'Custom proportions, width:height', 'Proporciones a medida, ancho:alto', 'Proportions sur mesure, largeur:hauteur'),
    'La forma mantiene queste proporzioni su ogni schermo: un cerchio resta un cerchio anche quando la finestra è più alta o più larga. Si regola la larghezza, l’altezza la segue; dove lo spazio non basta il livello si rimpicciolisce e resta al centro del suo posto.': (
        'Die Form behält dieses Seitenverhältnis auf jedem Bildschirm: Ein Kreis bleibt ein Kreis, auch wenn das Fenster höher oder breiter ist. Du stellst die Breite ein, die Höhe folgt; wo der Platz nicht reicht, wird die Ebene kleiner und bleibt in der Mitte ihres Platzes.',
        'The shape keeps these proportions on every screen: a circle stays a circle even when the window is taller or wider. You set the width and the height follows; where space is tight the layer shrinks and stays centered in its place.',
        'La forma mantiene estas proporciones en todas las pantallas: un círculo sigue siendo un círculo aunque la ventana sea más alta o más ancha. Se ajusta el ancho y el alto lo sigue; donde falta espacio la capa se reduce y queda en el centro de su sitio.',
        'La forme garde ces proportions sur tous les écrans : un cercle reste un cercle même quand la fenêtre est plus haute ou plus large. On règle la largeur, la hauteur suit ; là où la place manque, le calque se réduit et reste au centre de son emplacement.'),
}
FILE = {'de_DE': 0, 'en_GB': 1, 'en_US': 1, 'es_ES': 2, 'fr_FR': 3}


def esc(s):
    return s.replace('\\', '\\\\').replace('"', '\\"')


def main():
    for loc, i in FILE.items():
        po = os.path.join(LANG, 'olobuild-%s.po' % loc)
        testo = open(po, encoding='utf-8').read()
        nuove = []
        for it, tr in V.items():
            if '\nmsgid "%s"\n' % esc(it) in testo:
                continue
            nuove.append('\n#: %s\nmsgid "%s"\nmsgstr "%s"\n' % (VERSIONE, esc(it), esc(tr[i])))
        if nuove:
            if not testo.endswith('\n'):
                nuove[0] = '\n' + nuove[0]
            with open(po, 'a', encoding='utf-8', newline='\n') as f:
                f.write(''.join(nuove))
        subprocess.run([sys.executable, MSGFMT, '-o', po[:-3] + '.mo', po], check=True)
        print(loc, 'voci nuove:', len(nuove))


if __name__ == '__main__':
    main()
