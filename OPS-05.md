---
id: OPS-05
title: Tests de fumée de toutes les routes (web + terminal)
status: in_progress
priority: P1
track: OPS
assignee: agent
deps: [MUS-01, TRM-03, TRM-04]
files: [tests/Feature/SmokeTest.php]
owner: mateo-antigravity-1
claimed_at: 2026-12-04 05:02
done_at:
---

## Contexte
Filet de sécurité pour une nuit où 10 agents poussent sur master.

## À faire
- Un test qui parcourt toutes les routes GET publiques : navigateur ⇒ 200 Inertia ; curl ⇒ `assertTerminalScreen`.
- Facile à étendre (liste centrale).

## Fini quand
- [ ] Test vert sur master.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
- 2026-12-04 05:02 — prise par mateo-antigravity-1
