---
id: OPS-01
title: CI GitHub sur master
status: todo
priority: P1
track: OPS
assignee: agent
deps: []
files: [.github/workflows/tests.yml]
owner:
claimed_at:
done_at:
---

## Contexte
Le workflow existant ne se déclenche que sur `main` ; notre branche est `master`.

## À faire
- Déclencher sur `master` (push + PR), PHP 8.4, cache composer/npm.
- Ne pas déclencher sur la branche `tasks`.

## Fini quand
- [ ] Un push sur master lance la CI.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
