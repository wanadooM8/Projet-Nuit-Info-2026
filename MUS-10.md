---
id: MUS-10
title: Plan du musée accessible (/plan)
status: in_progress
priority: P1
track: MUS
assignee: agent
deps: [FND-01, FND-02]
files: [app/Http/Controllers/Museum/MapController.php, resources/js/pages/museum/map.tsx, tests/Feature/Museum/MapTest.php]
owner: gabriel-claude-2
claimed_at: 2026-12-04 04:53
done_at:
---

## Contexte
Alternative textuelle complète au couloir (lecteurs d'écran, mobile, reduced-motion) — SPEC.md §2.

## À faire
- `MapController` (route `museum.map`) + page `museum/map` : 41 objets groupés par ère (titres h2), année, titre, accroche, type (réel/présent/imaginé), liens vers les salles.
- Filtres réel / imaginé accessibles.

## Fini quand
- [ ] Navigable au clavier et lisible au lecteur d'écran.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
- 2026-12-04 04:53 — prise par gabriel-claude-2
