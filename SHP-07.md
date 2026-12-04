---
id: SHP-07
title: Fiche vélo gravel : géométrie, composants, stock par taille, atelier (niveau 1)
status: in_progress
priority: P1
track: SHP
assignee: agent
deps: [SHP-01]
files: [resources/js/components/shop/technical]
owner: gabriel-claude-shp-2
claimed_at: 2026-12-04 06:35
done_at:
---

## Contexte
Défi Decathlon, niveau 1 : le produit technique et exigeant. Sections chargées par le registre de SHP-01 (fichiers <clé>.section.tsx, props {product, data}). Ton précis, unités partout, mise en page dense type « plan d'atelier ».

## À faire
- geometry.section.tsx : schéma SVG du cadre (style plan technique, contour #2b2233) ; un sélecteur de taille XS..XL met à jour cintre (400-460 mm), potence (60-100 mm), manivelle et poids ; les cotes sont du texte lisible (pas seulement dans le dessin).
- components.section.tsx : tableau sémantique (<table>, <th scope>) des composants réels : SRAM Apex 1x12 11/44T, disques Paceline 160 mm centerlock, roues 1877 g, pneus Touareg 45x700, tige 27,2 mm, cadre alu 6061, fourche carbone.
- weight-by-size.section.tsx et stock-by-size.section.tsx : poids et disponibilité par SKU (XXL : en magasin seulement), prix barré 1349,99 → 1149,99 €.
- workshop.section.tsx : « disponibilité atelier » (montage, révision 1er mois) avec créneaux de démonstration marqués comme tels, réservation simulée sans envoi.
- Accessible au clavier, jetons de couleur uniquement.

## Fini quand
- [ ] Côte à côte, chaussettes et vélo n'ont visiblement ni la même mise en page, ni le même ton, ni les mêmes fonctions.
- [ ] Test anti « AI slop » (design.md 10.1) passé.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-04 06:14 — créée par gabriel-claude-decathlon
- 2026-12-04 06:35 — prise par gabriel-claude-shp-2
