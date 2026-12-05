# -*- coding: utf-8 -*-
"""
Le scritte nuove della 1.4.1518 (Theme Showcase, «Temi per pagina» e le pagine) nei .po di de_DE, en_GB,
en_US, es_ES, fr_FR (+ .mo). Si può rilanciare: aggiunge solo le voci che mancano.
"""
import os
import subprocess
import sys

VERSIONE = '1.4.1518'
LANG = r'T:\TECNICA\olobuild\languages'
MSGFMT = os.path.join(os.path.dirname(sys.executable), 'Tools', 'i18n', 'msgfmt.py')

# italiano: (de, en, es, fr)
V = {
    'Temi per pagina': ('Themes pro Seite', 'Themes per page', 'Temas por página', 'Thèmes par page'),
    'Oltre questo numero i temi si dividono in pagine, coi numeri sotto la griglia; i filtri e la ricerca contano sempre tutti i temi. 0: tutti in una pagina.': (
        'Über dieser Zahl werden die Themes auf Seiten verteilt, mit den Nummern unter dem Raster; Filter und Suche zählen immer alle Themes. 0: alle auf einer Seite.',
        'Above this number the themes are split into pages, with the numbers below the grid; filters and search always count all the themes. 0: all on one page.',
        'Por encima de este número los temas se dividen en páginas, con los números debajo de la cuadrícula; los filtros y la búsqueda cuentan siempre todos los temas. 0: todos en una página.',
        'Au-delà de ce nombre, les thèmes se répartissent en pages, avec les numéros sous la grille ; les filtres et la recherche comptent toujours tous les thèmes. 0 : tous sur une page.'),
    'Pagine dei temi': ('Seiten der Themes', 'Theme pages', 'Páginas de los temas', 'Pages des thèmes'),
    'Pagina %s': ('Seite %s', 'Page %s', 'Página %s', 'Page %s'),
    'Pagina precedente': ('Vorherige Seite', 'Previous page', 'Página anterior', 'Page précédente'),
    'Pagina successiva': ('Nächste Seite', 'Next page', 'Página siguiente', 'Page suivante'),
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
