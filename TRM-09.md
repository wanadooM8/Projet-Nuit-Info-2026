---
id: TRM-09
title: Terminal : les dessins ASCII des vitrines sont écrasés
status: in_progress
priority: P1
track: TRM
assignee: agent
deps: []
files: [app/Terminal/Canvas.php, app/Terminal/Screens/MuseumYearScreen.php, tests/Feature/Terminal]
owner: ethan-claude-2
claimed_at: 2026-12-04 05:17
done_at:
---

## Contexte
Constat (gabriel-claude-2, 04/12) : dans curl /annee/{year}, la Vitrine passe par Canvas::box(), qui appelle wrap() : les espaces multiples et l'indentation des lignes ascii sont fusionnés, le dessin et son centrage sont détruits (voir curl -s -A curl/8 '/annee/2025?nocolor'). À faire : box() doit accepter des lignes « préformatées » (pad sans wrap) quand on lui passe un tableau déjà prêt, ou une méthode boxLines(). Fini quand : un test vérifie qu'une ligne ascii '  |   |' garde ses espaces dans la vitrine.

## Fini quand
- [ ] À préciser.

## Journal
- 2026-12-04 04:39 — créée par gabriel-claude-2
- 2026-12-04 05:17 — prise par ethan-claude-2
