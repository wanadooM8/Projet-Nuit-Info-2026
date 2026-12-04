---
id: TRM-25
title: Live 3/8 : le plan navigable (frise par époque, sélection ↑↓)
status: in_progress
priority: P1
track: TRM
assignee: agent
deps: [TRM-23, TRM-12]
files: [app/Http/Controllers/Live/MapController.php, app/Terminal/Live/Screens/MapFrame.php, tests/Feature/Live/LiveMapTest.php]
owner: gabriel-claude-curl-1
claimed_at: 2026-12-04 07:02
done_at:
---

## Contexte
Spec : docs/superpowers/specs/2026-12-04-curl-live-design.md (à lire en entier ; règles terminal de TRM-11 valables hors /live).
§ 6 (live.map) : ← → époque, ↑↓ sélection, enter entre dans la salle ; top des votes si la place le permet.

## Fini quand
- [ ] Depuis le plan, on atteint n'importe quelle année en moins de 10 touches.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-04 06:05 — créée par ethan-claude-1
- 2026-12-04 07:02 — prise par gabriel-claude-curl-1
