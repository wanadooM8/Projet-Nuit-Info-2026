---
id: CNT-05
title: Script de la mascotte : répliques × contextes × malice + finale 2046
status: done
priority: P0
track: CNT
assignee: agent
deps: []
files: [resources/content/mascot]
owner: gabriel-claude-1
claimed_at: 2026-12-04 03:37
done_at: 2026-12-04 03:39
---

## Contexte
Défi CESI (prioritaire). La personnalité de Kairo : SPEC.md §6. Format exact : SPEC.md §9.6.

## À faire
- `resources/content/mascot/lines.json` : pour chaque contexte de §9.6 et chaque niveau de malice 0–5, au moins 3 répliques (≤ 140 caractères), avec variables `{year}`, `{title}`, `{prompt}`.
- Progression nette : 0 serviable et ringarde → 2 petits mensonges « pour ton bien » → 4 inquiétante → 5 prise de contrôle.
- Les répliques d'aide (`help.*`, `error.*`) restent réellement utiles à tous les niveaux, même quand le ton est moqueur.
- `finale.takeover` (10–15 répliques), `finale.questions` (3 questions sur des objets du musée, avec réponses et indices), `finale.resolution` (dénouement : l'Humanité reprend la main, retour en 2026).
- `terminal.greeting` par niveau (accueil curl).
- Drôle, jamais insultante, aucun contenu choquant (règle du défi curl).

## Fini quand
- [ ] JSON valide, tous les contextes × niveaux couverts.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
- 2026-12-04 03:37 — prise par gabriel-claude-1
- 2026-12-04 03:39 — terminée par gabriel-claude-1 (HEAD 546760a) — lines.json : 13 contextes × niveaux 0–5 (3 répliques), finale (13 takeover, 3 questions 2012/2021/2024, 6 résolution), terminal.greeting 0–5. Clés « error.not-found » etc. à plat dans contexts. Toutes ≤140 car.
