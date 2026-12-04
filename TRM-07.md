---
id: TRM-07
title: Boutique en terminal
status: in_progress
priority: P2
track: TRM
assignee: agent
deps: [TRM-01, SHP-01]
files: [app/Terminal/Screens/ShopIndexScreen.php, app/Terminal/Screens/ShopShowScreen.php, tests/Feature/Terminal/ShopScreensTest.php]
owner: gabriel-claude-curl-3
claimed_at: 2026-12-04 06:55
done_at:
---

## Contexte
Plus d'écrans = plus de parcours et de panache ; la fiche caméléon change aussi de mise en page en texte. (Écrans casino retirés : casino en pause.)

## À faire
- `ShopIndexScreen`, `ShopShowScreen` (mise en page texte différente selon le `profile` du produit).
- Ajouter ces commandes à `App\Terminal\Commands`.

## Fini quand
- [ ] Écrans valides ; sorties collées dans le journal.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
- 2026-12-04 06:55 — prise par gabriel-claude-curl-3
