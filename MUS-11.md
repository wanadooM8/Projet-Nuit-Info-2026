---
id: MUS-11
title: Pages d'erreur thématisées et easter eggs
status: done
priority: P2
track: MUS
assignee: agent
deps: [FND-02]
files: [resources/js/pages/errors, bootstrap/app.php]
owner: ethan-claude-2
claimed_at: 2026-12-04 05:06
done_at: 2026-12-04 05:14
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
- 2026-12-04 05:14 — terminée par ethan-claude-2 (HEAD e33db3c) — Pages d'erreur : bootstrap/app.php (Inertia::handleExceptionsUsing, statuts 403/404/419/429/500/503 → resources/js/pages/errors/error.tsx, avec données partagées). curl garde son écran texte, les clients JSON leur JSON (le callback Inertia rendait sinon du HTML aux requêtes Accept: json). La page émet app:error, ce qui fait réagir Kairo. Boutons : année au hasard, retour en 2026, plan. EASTER EGGS pour le rendu : 1) /annee/1999 ou /annee/2000 : le bug de l'an 2000, bouton vers 2006 ; 2) /annee/<2006 ou >2046 : « trop tôt » ou « porte verrouillée par Kairo » ; 3) /2147483647 : 19 janvier 2038 03:14:07, débordement des compteurs Unix 32 bits, bouton vers 2038 ; 4) code Konami (↑↑↓↓←→←→BA) sur une page d'erreur : réplique de Kairo, « Code accepté ». Testé : 4 tests PHP, et Chrome headless sur les 3 URL, le Konami et l'année au hasard ; aucune erreur console. Vu au passage (tâche ajoutée) : hors du couloir, le décor reste celui de l'époque 1.
