---
id: SHP-04
title: Boutique niveau 4 : IA contextuelle (débutant ↔ expert, tri des avis)
status: todo
priority: P2
track: SHP
assignee: agent
deps: [SHP-01, CAS-04]
files: [resources/js/components/shop/ai, app/Http/Controllers/Shop/ShopAiController.php, tests/Feature/Shop/ShopAiTest.php]
owner:
claimed_at:
done_at:
---

## Contexte
Niveau 4 (bonus) du défi Decathlon : « allez au-delà du simple chatbot ».

## À faire
- Sélecteur de niveau ⇒ route `shop.explain` ⇒ `MascotBrain::explainFor()` réécrit la description (vulgarisée ou fiche technique).
- Tri intelligent des avis selon le niveau (`rankReviews`).
- Repli sans IA.

## Fini quand
- [ ] Fonctionne avec et sans clé.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
- 2026-12-04 04:15 — gabriel : Sans IA générative (SPEC § 9.8) : les versions débutant/expert sont des textes pré-écrits par produit, et le tri des avis se fait par règles simples. Ne pas présenter ça comme de l'IA au jury.
