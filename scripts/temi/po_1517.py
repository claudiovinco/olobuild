# -*- coding: utf-8 -*-
"""
Le scritte nuove della 1.4.1517 (Pro Slider, «Senza articoli tieni la slide») nei .po di de_DE, en_GB,
en_US, es_ES, fr_FR (+ .mo). Si può rilanciare: aggiunge solo le voci che mancano.
"""
import os
import subprocess
import sys

VERSIONE = '1.4.1517'
LANG = r'T:\TECNICA\olobuild\languages'
MSGFMT = os.path.join(os.path.dirname(sys.executable), 'Tools', 'i18n', 'msgfmt.py')

# italiano: (de, en, es, fr)
V = {
    'Senza articoli tieni la slide': ('Ohne Beiträge die Folie behalten', 'Keep the slide with no posts', 'Sin entradas, mantener la diapositiva', 'Sans articles, garder la diapositive'),
    'Se la ricerca non trova niente la slide modello resta, senza i livelli coi dati dell’articolo e senza gli altri livelli del loro Gruppo (un riquadro, un fondo, un titoletto); spento, sul sito la slide non c’è.': (
        'Wenn die Suche nichts findet, bleibt die Vorlagenfolie, ohne die Ebenen mit den Daten des Beitrags und ohne die anderen Ebenen ihrer Gruppe (ein Kasten, ein Hintergrund, eine Überzeile); ausgeschaltet gibt es die Folie auf der Website nicht.',
        'If the search finds nothing the template slide stays, without the layers with the post data and without the other layers of their Group (a box, a background, a small heading); off, the slide is not on the site.',
        'Si la búsqueda no encuentra nada, la diapositiva modelo se queda, sin las capas con los datos de la entrada y sin las demás capas de su Grupo (un recuadro, un fondo, un antetítulo); apagado, la diapositiva no aparece en el sitio.',
        'Si la recherche ne trouve rien, la diapositive modèle reste, sans les calques avec les données de l’article et sans les autres calques de leur Groupe (un cadre, un fond, un surtitre) ; désactivé, la diapositive n’apparaît pas sur le site.'),
    'Il gruppo in cui il livello sta nel pannello Livelli. Vuoto, va da solo nel gruppo di quello che fa: una scelta, i veli, i testi e i pulsanti… Sul sito non si vede; conta solo con «Senza articoli tieni la slide»: se un livello del gruppo ha i dati dell’articolo, senza articoli sparisce tutto il gruppo.': (
        'Die Gruppe, in der die Ebene im Ebenen-Bereich steht. Leer kommt sie von selbst in die Gruppe dessen, was sie tut: eine Auswahl, die Schleier, die Texte und die Schaltflächen… Auf der Website sieht man sie nicht; sie zählt nur mit «Ohne Beiträge die Folie behalten»: hat eine Ebene der Gruppe die Daten des Beitrags, verschwindet ohne Beiträge die ganze Gruppe.',
        'The group the layer sits in, in the Layers panel. Empty, it goes by itself into the group of what it does: a choice, the veils, the texts and the buttons… It is not seen on the site; it only counts with «Keep the slide with no posts»: if a layer of the group has the post data, with no posts the whole group disappears.',
        'El grupo en el que está la capa en el panel Capas. Vacío, va solo al grupo de lo que hace: una elección, los velos, los textos y los botones… En el sitio no se ve; solo cuenta con «Sin entradas, mantener la diapositiva»: si una capa del grupo tiene los datos de la entrada, sin entradas desaparece todo el grupo.',
        'Le groupe dans lequel le calque se trouve dans le panneau Calques. Vide, il va tout seul dans le groupe de ce qu’il fait : un choix, les voiles, les textes et les boutons… Il ne se voit pas sur le site ; il ne compte qu’avec « Sans articles, garder la diapositive » : si un calque du groupe a les données de l’article, sans articles tout le groupe disparaît.'),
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
