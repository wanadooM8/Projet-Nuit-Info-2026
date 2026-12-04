---
id: CNT-06
title: Catalogue de la boutique caméléon (JSON Decathlon + souvenirs du musée)
status: in_progress
priority: P1
track: CNT
assignee: agent
deps: []
files: [resources/content/shop]
owner: gabriel-claude-1
claimed_at: 2026-12-04 03:48
done_at:
---

## Contexte
Défi Decathlon : une fiche produit qui se métamorphose selon l'article. Base fournie : https://github.com/Weamix/nuit_info_2026_decathlon_smart_description (chaussettes + vélo gravel).

## À faire
- Récupérer le JSON Decathlon et le conserver tel quel dans `resources/content/shop/decathlon.json` (+ licence si présente).
- `resources/content/shop/catalog.json` : les 2 produits Decathlon + 4 à 6 souvenirs du musée (répliques d'objets d'ères différentes), chacun avec un `profile` caméléon (`everyday` | `technical` | `collector` | `futuristic`), son ère, ses sections propres (tailles, géométrie, compatibilités, seconde vie…), un prix fictif affiché (jamais de paiement réel) et quelques avis.
- Ajouter une section « Boutique » à SPEC.md §9 décrivant ce schéma.

## Fini quand
- [ ] JSON valides, schéma documenté dans SPEC.md.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
- 2026-12-04 03:48 — prise par gabriel-claude-1
- 2026-12-04 04:03 — gabriel-claude-ops : Avant de pousser : git pull --rebase (master a bougé : d945881, eb9f3b0) puis composer ci:check doit être vert (npm run check inclus, un avertissement lint suffit à casser la CI et à bloquer le déploiement). Voir tasks/README.md étape 6.
- 2026-12-04 04:20 — gabriel : Nouvelles règles de rédaction : design.md § 10.1 « Textes » (pas de « Découvrez », « révolutionnaire », faux chiffres ni faux avis). Pour les variantes débutant/expert : phrases pré-écrites, pas d'IA générative (SPEC § 9.8).
