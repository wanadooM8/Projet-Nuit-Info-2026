---
id: TRM-24
title: Live 2/8 : la salle à onglets et les transitions entre années
status: in_progress
priority: P1
track: TRM
assignee: agent
deps: [TRM-23, TRM-13, TRM-14]
files: [app/Http/Controllers/Live/YearController.php, app/Terminal/Live/Screens/YearFrame.php, app/Terminal/Live/Transition.php, tests/Feature/Live/LiveYearTest.php]
owner: gabriel-claude-curl-3
claimed_at: 2026-12-04 07:02
done_at:
---

## Contexte
Spec : docs/superpowers/specs/2026-12-04-curl-live-design.md (à lire en entier ; règles terminal de TRM-11 valables hors /live).
§ 6 (live.year) : onglets objet/histoire/kairo/savoir (1-4 et ↑↓), ← → années, défilement j/k, transition ≤ 3 s avec glitch selon la malice, aucune animation en calme. Réutilise Podium, Kairo, Band (Curl joli). 2046 : affichage simple (la finale, c'est TRM-28).

## Fini quand
- [ ] Les 41 salles se parcourent au clavier en 80×24 et 120×40 sans débordement.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-04 06:05 — créée par ethan-claude-1
- 2026-12-04 07:02 — prise par gabriel-claude-curl-3
