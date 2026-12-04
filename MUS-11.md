---
id: MUS-11
title: Pages d'erreur thématisées et easter eggs
status: in_progress
priority: P2
track: MUS
assignee: agent
deps: [FND-02]
files: [resources/js/pages/errors, bootstrap/app.php]
owner: ethan-claude-2
claimed_at: 2026-12-04 05:06
done_at:
---

## Contexte
Plaisir du visiteur (et bonus du défi CGI si le casino est relancé).

## À faire
- Pages d'erreur Inertia (404/500/503) : « Cette salle n'existe pas… encore », mascotte moqueuse, bouton « année au hasard ».
- Easter eggs : code Konami, la salle 2038 (bug de l'an 2038), `/annee/1999` ⇒ 404 spéciale…
- Lister chaque easter egg dans la note du `done` (pour le rendu).

## Fini quand
- [ ] 404 thématisée visible sur `/nimportequoi`.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
- 2026-12-04 05:06 — prise par ethan-claude-2
