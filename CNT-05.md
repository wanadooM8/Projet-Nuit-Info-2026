---
id: CNT-05
title: Script de la mascotte : répliques × contextes × malice + finale 2046
status: todo
priority: P0
track: CNT
assignee: agent
deps: []
files: [resources/content/mascot]
owner:
claimed_at:
done_at:
---

## Contexte
Défi CESI (prioritaire). La personnalité de Kairo : DESIGN.md §6. Format exact : DESIGN.md §9.6.

## À faire
- `resources/content/mascot/lines.json` : pour chaque contexte de §9.6 et chaque niveau de malice 0–5, au moins 3 répliques (≤ 140 caractères), avec variables `{year}`, `{title}`, `{tokens}`, `{prompt}`.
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
