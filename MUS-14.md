---
id: MUS-14
title: Décor cohérent hors du couloir (aide, plan, erreurs)
status: in_progress
priority: P2
track: MUS
assignee: agent
deps: [MUS-02]
files: [resources/js/components/eras/index.tsx]
owner: gabriel-claude-2
claimed_at: 2026-12-04 05:15
done_at:
---

## Contexte
Hors du couloir (/aide, /plan, pages d'erreur), personne n'appelle setBackdropX : EraBackdrop reste à x = 0 et affiche la pièce de l'époque 1, alors que l'étiquette et le cadran annoncent l'époque de currentYear (2026 par défaut, donc époque 3). Piste : sans couloir, positionner le décor sur la salle de l'année courante (index × largeur), ou lire data-era de la racine. Vu par MUS-11 sur /nimportequoi.

## Fini quand
- [ ] À préciser.

## Journal
- 2026-12-04 05:14 — créée par ethan-claude-2
- 2026-12-04 05:15 — prise par gabriel-claude-2
