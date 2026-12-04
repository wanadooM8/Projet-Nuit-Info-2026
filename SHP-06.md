---
id: SHP-06
title: Fiche chaussettes : lots, zones renforcées, entretien, impact climat (niveau 1)
status: done
priority: P1
track: SHP
assignee: agent
deps: [SHP-01]
files: [resources/js/components/shop/everyday]
owner: gabriel-claude-shp-1
claimed_at: 2026-12-04 06:35
done_at: 2026-12-04 06:37
---

## Contexte
Défi Decathlon, niveau 1 « interface à géométrie variable » : le produit simple du quotidien. Sections chargées par le registre de SHP-01 (fichiers <clé>.section.tsx, ne pas toucher show.tsx ni le registre ; props {product, data}). Ton court et direct, peu de chiffres.

## À faire
- lots.section.tsx : choix 1, 2 ou 3 lots de 3 paires ⇒ prix total et prix par paire calculés depuis price ; couleur (noir / blanc) ; tailles indisponibles grisées (données du JSON).
- reinforced-zones.section.tsx : SVG d'un pied (style musée : aplats, contour #2b2233) où talon, orteils et semelle « bouclette » s'allument au survol ou au focus ; texte de la fonctionnalité réelle.
- care.section.tsx : composition (79 % coton…) et consignes d'entretien en SVG dessinés, pas en emojis.
- climate.section.tsx : impact réel 1,453 kg CO2e découpé (transport, usage, fin de vie) en barres simples, avec une comparaison concrète et sourcée.
- Accessible au clavier, aucune couleur hors jetons (design.md 10.1).

## Fini quand
- [ ] La fiche chaussettes affiche ces 4 sections, dans l'ordre de catalog.json.
- [ ] Test anti « AI slop » (design.md 10.1) passé.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-04 06:14 — créée par gabriel-claude-decathlon
- 2026-12-04 06:35 — prise par gabriel-claude-shp-1
- 2026-12-04 06:37 — terminée par gabriel-claude-shp-1 (HEAD e7aebe9) — 4 sections dans components/shop/everyday (+ section-box.tsx partagé). Climat : production=0 dans le flux, l'écart au total est affiché comme « Matières et fabrication (non détaillées) ». Les clés size-guide, second-life, accessories, reviews restent à SHP-02/09/04.
