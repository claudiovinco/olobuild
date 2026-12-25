# -*- coding: utf-8 -*-
"""
Le scritte nuove della 1.4.1544 («Riprepara le pagine» nella scheda Performance) nei .po di de_DE, en_GB,
en_US, es_ES, fr_FR (+ .mo). Si può rilanciare: aggiunge solo le voci che mancano.
"""
import os
import subprocess
import sys

VERSIONE = '1.4.1544'
LANG = r'T:\TECNICA\olobuild\languages'
MSGFMT = os.path.join(os.path.dirname(sys.executable), 'Tools', 'i18n', 'msgfmt.py')

# italiano: (de, en, es, fr)
V = {
    'Riprepara le pagine': ('Seiten neu vorbereiten', 'Prepare pages again', 'Volver a preparar las páginas', 'Préparer à nouveau les pages'),
    'Ogni modifica svuota la cache e la prima visita a ogni pagina aspetta. Acceso, il sito rifà da solo la home e le pagine del menu in alto, per computer e per telefono: parte dopo un minuto senza modifiche, lavora una pagina alla volta e ricomincia quando le copie scadono. È lavoro in più per il server: accendilo se la prima visita è lenta.': (
        'Jede Änderung leert den Cache, und der erste Besuch jeder Seite muss warten. Eingeschaltet erstellt die Website die Startseite und die Seiten des oberen Menüs selbst neu, für Computer und Handy: Sie beginnt nach einer Minute ohne Änderungen, arbeitet Seite für Seite und fängt wieder an, wenn die Kopien ablaufen. Das ist zusätzliche Arbeit für den Server: Schalte es ein, wenn der erste Besuch langsam ist.',
        'Every change empties the cache, and the first visit to each page has to wait. When on, the site rebuilds the home page and the pages of the top menu by itself, for computer and phone: it starts after one minute without changes, works on one page at a time and starts again when the copies expire. It is extra work for the server: turn it on if the first visit is slow.',
        'Cada cambio vacía la caché y la primera visita a cada página tiene que esperar. Activado, el sitio rehace solo la portada y las páginas del menú superior, para ordenador y para móvil: empieza tras un minuto sin cambios, trabaja página a página y vuelve a empezar cuando caducan las copias. Es más trabajo para el servidor: actívalo si la primera visita es lenta.',
        'Chaque modification vide le cache, et la première visite de chaque page doit attendre. Activé, le site refait tout seul l’accueil et les pages du menu du haut, pour ordinateur et pour téléphone : il démarre après une minute sans modification, travaille une page à la fois et recommence quand les copies expirent. C’est du travail en plus pour le serveur : active-le si la première visite est lente.'),
    'Riprepara anche le altre lingue': ('Auch die anderen Sprachen vorbereiten', 'Prepare the other languages too', 'Preparar también los otros idiomas', 'Préparer aussi les autres langues'),
    'Le stesse pagine in tutte le lingue attive di OLOlang, dopo quelle della lingua principale. Il lavoro cresce con il numero di lingue.': (
        'Dieselben Seiten in allen aktiven Sprachen von OLOlang, nach denen der Hauptsprache. Die Arbeit wächst mit der Zahl der Sprachen.',
        'The same pages in all the active languages of OLOlang, after those in the main language. The work grows with the number of languages.',
        'Las mismas páginas en todos los idiomas activos de OLOlang, después de las del idioma principal. El trabajo crece con el número de idiomas.',
        'Les mêmes pages dans toutes les langues actives d’OLOlang, après celles de la langue principale. Le travail augmente avec le nombre de langues.'),
    'In attesa': ('Wartet', 'Waiting', 'En espera', 'En attente'),
    'Al lavoro': ('In Arbeit', 'Working', 'Trabajando', 'En cours'),
    'Copie pronte': ('Kopien bereit', 'Copies ready', 'Copias listas', 'Copies prêtes'),
    'Il sito non riesce ad aprire le sue pagine': ('Die Website kann ihre eigenen Seiten nicht öffnen', 'The site cannot open its own pages', 'El sitio no consigue abrir sus propias páginas', 'Le site n’arrive pas à ouvrir ses propres pages'),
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
