---
id: OPS-01
title: CI GitHub (faite par l'équipe)
status: done
priority: P1
track: OPS
assignee: agent
deps: []
files: [.github/workflows]
owner: equipe
claimed_at:
done_at: 2026-12-03 21:46
---

## Contexte
`ci-cd.yml` lance lint, PHPStan, tests et build à chaque push, et déploie master.

## À faire
- Rien : les commits du CLI de tâches portent `[skip ci]` pour ne pas lancer la CI sur la branche `tasks`.

## Fini quand
- [ ] CI en place.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
- 2026-12-03 21:46 — terminée : remplacée par ci-cd.yml de l'équipe
