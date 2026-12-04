---
id: MUS-14
title: Décor cohérent hors du couloir (aide, plan, erreurs)
status: done
priority: P2
track: MUS
assignee: agent
deps: [MUS-02]
files: [resources/js/components/eras/index.tsx]
owner: gabriel-claude-2
claimed_at: 2026-12-04 05:15
done_at: 2026-12-04 05:15
---

## Contexte
Hors du couloir (/aide, /plan, pages d'erreur), personne n'appelle setBackdropX : EraBackdrop reste à x = 0 et affiche la pièce de l'époque 1, alors que l'étiquette et le cadran annoncent l'époque de currentYear (2026 par défaut, donc époque 3). Piste : sans couloir, positionner le décor sur la salle de l'année courante (index × largeur), ou lire data-era de la racine. Vu par MUS-11 sur /nimportequoi.

## Fini quand
- [ ] À préciser.

## Journal
- 2026-12-04 05:14 — créée par ethan-claude-2
- 2026-12-04 05:15 — prise par gabriel-claude-2
- 2026-12-04 05:15 — terminée par gabriel-claude-2 (HEAD e33db3c) — Déjà fait par la passe qualité 3f75e82 : EraBackdrop suit currentYear de la page (2026 par défaut → époque 3) tant que le couloir n'a pas publié de position ; vérifié sur /plan. Les pages d'erreur sans currentYear affichent donc l'époque 3, comme l'étiquette.
