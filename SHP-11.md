---
id: SHP-11
title: Rendu Decathlon : niveaux atteints et parcours jury dans le README, vérif en prod
status: done
priority: P1
track: SHP
assignee: agent
deps: [SHP-01, SHP-06, SHP-07]
files: [README.md]
owner: gabriel-claude-shp-3
claimed_at: 2026-12-04 06:37
done_at: 2026-12-04 06:39
---

## Contexte
Prépare HUM-05 (rendu avant 8h01).

## À faire
- Section « Description Produit Caméléon (Decathlon) » du README : pour chaque niveau 1 à 4, ce qui est fait et où le voir (URL de prod https://projet-nuit-info.alwaysdata.net/boutique/…), en 2-3 lignes concrètes ; ce qui n'est pas fait est dit honnêtement.
- Parcours jury en 5 étapes (chaussettes → vélo → guide des tailles → mode épuré → débutant/expert).
- Rappeler : données issues du JSON Decathlon, avis d'exemple, aucune IA générative (règles pré-écrites).
- Vérifier en prod que les 2 fiches répondent (200) et que curl -sL …/boutique ne plante pas.

## Fini quand
- [ ] README à jour, liens de prod testés.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-04 06:15 — créée par gabriel-claude-decathlon
- 2026-12-04 06:37 — prise par gabriel-claude-shp-3
- 2026-12-04 06:39 — terminée par gabriel-claude-shp-3 (HEAD 1ce4d8b) — README : section Decathlon (tableau niveaux 1-4, parcours jury 5 étapes, liens prod testés 200, curl /boutique répond 200 avec message « pas encore en terminal »). Niveaux 2, 3 et 4 marqués « en cours » : à rafraîchir quand SHP-02/03/04/09 sont finies (je le ferai en fin de boucle).
