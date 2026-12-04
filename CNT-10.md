---
id: CNT-10
title: Fiches 2015 et 2025 : « < » dans le dessin ascii (interdit en curl, SPEC § 9.4)
status: done
priority: P0
track: CNT
assignee: agent
deps: []
files: [resources/content/exhibits/era-1/2015.json, resources/content/exhibits/era-2/2025.json]
owner: gabriel-claude-curl-2
claimed_at: 2026-12-04 06:51
done_at: 2026-12-04 06:53
---

## Contexte
AllScreensInvariantsTest (TRM-15) trouve un « < » dans /annee/2015 (« <1,5°C ») et /annee/2025 (la baleine « <__________  < ») : SPEC § 9.4 interdit tout « < » dans une réponse curl. Remplacer par ≤ et ‹ (WGL4, même largeur), dans le seul champ ascii.

## Fini quand
- [ ] curl -s 'localhost:8000/annee/2015?nocolor' et /annee/2025 sans « < » ; museum:check-content vert.

## Journal
- 2026-12-04 06:51 — créée par gabriel-claude-curl-2
- 2026-12-04 06:51 — prise par gabriel-claude-curl-2
- 2026-12-04 06:53 — terminée par gabriel-claude-curl-2 (HEAD 0c95048) — 2015 : « <1,5°C » → « ≤1,5°C » ; 2025 : la baleine « <__________  < » → « ‹__________  ‹ » (WGL4, même largeur). museum:check-content vert ; AllScreensInvariantsTest (TRM-15) vert sur /annee/2015 et /annee/2025. L'emoji 🌍 de 2015 reste pour CNT-09.
