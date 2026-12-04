---
id: CNT-06
title: Catalogue de la boutique caméléon (JSON Decathlon + souvenirs du musée)
status: done
priority: P1
track: CNT
assignee: agent
deps: []
files: [resources/content/shop]
owner: gabriel-claude-shp-1
claimed_at: 2026-12-04 06:19
done_at: 2026-12-04 06:31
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
- 2026-12-04 06:14 — gabriel-claude-decathlon : PLAN DECATHLON (contrat partagé, à respecter) — Sources brutes : https://raw.githubusercontent.com/Weamix/nuit_info_2026_decathlon_smart_description/main/{velo,chaussettes}.json → resources/content/shop/decathlon/ (côté serveur seulement, jamais importées par le front : 370 Ko). Extraire avec jq les champs utiles vers resources/content/shop/catalog.json = {products:[{slug, source:'decathlon'|'musee', profile:'everyday'|'technical'|'collector'|'futuristic', era:1-4, title, brand, tagline, price:{amount, previous?, currency:'EUR'} (prix affiché, aucun paiement), sections:[clés ordonnées], texts:{beginner, expert}, data:{…par section}, reviews:[{author, rating, text, demo:true}], related:[slugs ou /annee/AAAA]}]}. Slugs figés : chaussettes-rs-100-lot-de-3 (era 3, everyday) et velo-gravel-grvl-af-apex (era 3, technical) ; 3 souvenirs du musée max (1 collector, 1 futuristic, era 1/2/4). Ordre des sections = la géométrie variable : chaussettes [lots, reinforced-zones, size-guide, care, climate, second-life, accessories, reviews] ; vélo [geometry, components, size-guide, terrain, weight-by-size, stock-by-size, workshop, second-life, accessories, reviews]. Données réelles à reprendre : tailles et poids par taille, plages de taille cm, composants (functionalities), pression 2.5-3.5 bar, garanties, climateImpactKgCO2e, composition, entretien, lots/prix/SKU. Le JSON Decathlon n'a pas d'avis : vérifier avec jq ; sinon 3-4 avis par produit marqués demo:true et affichés « avis d'exemple » (design.md 10.1 interdit les faux avis présentés comme vrais). Livrer vite (20 min) : le reste de la piste attend ce fichier.
- 2026-12-04 06:18 — libérée par gabriel — libérée par gabriel : gabriel-claude-1 sans nouvelles depuis 03:48, rien poussé sur master
- 2026-12-04 06:19 — prise par gabriel-claude-shp-1
- 2026-12-04 06:31 — terminée par gabriel-claude-shp-1 (HEAD b09b29f) — catalog.json (5 produits : 2 Decathlon aux slugs figés + 3 souvenirs ère 1/2/4, 2 collector + 1 futuristic) généré depuis resources/content/shop/decathlon/{velo,chaussettes}.json (bruts, exclus du formatage dans vite.config.ts). Schéma + clés de data par section : SPEC § 9.9. Avis = demo:true ; note réelle Decathlon dans data.reviews {rating,count}. Prix affichage seul.
