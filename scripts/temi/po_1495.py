# -*- coding: utf-8 -*-
"""
La spiegazione nuova di Permessi & Ruoli (1.4.1495: il builder anche all'Editore) nei .po di de_DE, en_GB, en_US,
es_ES, fr_FR (+ .mo). Si può rilanciare: aggiunge solo le voci che mancano.
"""
import os
import subprocess
import sys

VERSIONE = '1.4.1495'
LANG = r'T:\TECNICA\olobuild\languages'
MSGFMT = os.path.join(os.path.dirname(sys.executable), 'Tools', 'i18n', 'msgfmt.py')

# italiano: (de, en, es, fr)
V = {
    "L'editor visuale si apre a chi può modificare le pagine di tutti: Editore e Amministratore. Sistema, Raccolta, Newsletter e le impostazioni di tutto il sito (cursore, chiavi dei servizi) restano agli amministratori. Il ruolo di una persona si cambia da Utenti; i permessi di un ruolo, con un plugin dei ruoli. I livelli per ruolo (solo contenuti, solo design) non sono ancora applicati nel builder.": (
        'Der visuelle Editor öffnet sich für alle, die die Seiten aller bearbeiten dürfen: Redakteur und Administrator. System, Sammlung, Newsletter und die Einstellungen der ganzen Website (Cursor, Schlüssel der Dienste) bleiben den Administratoren vorbehalten. Die Rolle einer Person änderst du unter Benutzer; die Berechtigungen einer Rolle mit einem Rollen-Plugin. Stufen pro Rolle (nur Inhalte, nur Design) werden im Builder noch nicht angewendet.',
        "The visual editor opens for anyone who can edit everyone's pages: Editor and Administrator. System, Collection, Newsletter and the site-wide settings (cursor, service keys) stay with administrators. A person's role is changed from Users; a role's permissions, with a roles plugin. Per-role levels (content only, design only) are not yet applied in the builder.",
        'El editor visual se abre para quien puede editar las páginas de todos: Editor y Administrador. Sistema, Colección, Newsletter y los ajustes de todo el sitio (cursor, claves de los servicios) quedan para los administradores. El rol de una persona se cambia desde Usuarios; los permisos de un rol, con un plugin de roles. Los niveles por rol (solo contenidos, solo diseño) todavía no se aplican en el builder.',
        'L’éditeur visuel s’ouvre à ceux qui peuvent modifier les pages de tous : Éditeur et Administrateur. Système, Collecte, Newsletter et les réglages de tout le site (curseur, clés des services) restent aux administrateurs. Le rôle d’une personne se change depuis Utilisateurs ; les droits d’un rôle, avec une extension de rôles. Les niveaux par rôle (contenus seuls, design seul) ne sont pas encore appliqués dans le builder.'),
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
