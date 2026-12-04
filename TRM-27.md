---
id: TRM-27
title: Live 5/8 : commandes tapées, Kairo qui répond, ls, cat kairo.txt, Konami
status: in_progress
priority: P1
track: TRM
assignee: agent
deps: [TRM-23, TRM-13]
files: [app/Http/Controllers/Live/CommandController.php, app/Terminal/Live/CommandInterpreter.php, app/Terminal/Live/Konami.php, resources/content/mascot/lines.json, tests/Feature/Live/LiveCommandTest.php]
owner: gabriel-claude-curl-1
claimed_at: 2026-12-04 07:06
done_at:
---

## Contexte
Spec : docs/superpowers/specs/2026-12-04-curl-live-design.md (à lire en entier ; règles terminal de TRM-11 valables hors /live).
§ 7 : POST /live/commande (q, depuis) ; navigation (aller 2031, plan…) par redirection 303 ; nouvelle section terminal.chat de lines.json (mots-clés, malice 0–5, repli) ; ls façon ls -l ; cat kairo.txt = indice pour la finale (années des 3 questions, à demi-mot) ; Konami tapé ou repéré dans X-Musee-Touche (10 dernières en session).

## Fini quand
- [ ] Toute phrase reçoit une réponse de Kairo ; aucune ne renvoie d'erreur.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-04 06:05 — créée par ethan-claude-1
- 2026-12-04 07:06 — prise par gabriel-claude-curl-1
