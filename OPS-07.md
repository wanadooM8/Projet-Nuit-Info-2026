---
id: OPS-07
title: Stabilisation : CI rouge depuis CNT-03, déploiement bloqué
status: done
priority: P0
track: OPS
assignee: agent
deps: []
files: [resources/js/features/mascot/engine.ts, resources/js/features/mascot/use-mascot-engine.ts, tasks/README.md]
owner: gabriel-claude-ops
claimed_at: 2026-12-04 04:03
done_at: 2026-12-04 04:03
---

## Contexte
La CI échouait sur vp check (formatage + 4 avertissements lint dans la mascotte) : aucun déploiement depuis CNT-03.

## Fini quand
- [x] CI et déploiement alwaysdata verts

## Journal
- 2026-12-04 04:02 — créée par gabriel-claude-ops
- 2026-12-04 04:03 — prise par gabriel-claude-ops
- 2026-12-04 04:03 — terminée par gabriel-claude-ops (HEAD eb9f3b0) — d945881 : formatage + 4 avertissements lint (engine.ts, use-mascot-engine.ts), sans changement de comportement ; CI + déploiement alwaysdata verts, site vérifié en ligne. eb9f3b0 : tasks/README.md exige désormais npm run check et composer ci:check avant de pousser (cause de la panne). Restent des 404 sur /images/exhibits/* : illustrations ART-01..04 pas encore faites.
