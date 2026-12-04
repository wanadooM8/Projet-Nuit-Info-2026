---
id: SHP-10
title: La boutique dans le parcours : entrées depuis le plan, la finale et la salle 2026
status: in_progress
priority: P1
track: SHP
assignee: agent
deps: []
files: [resources/js/pages/museum/map.tsx, resources/js/components/finale/index.tsx, resources/js/components/exhibit-detail/index.tsx]
owner: gabriel-claude-shp-3
claimed_at: 2026-12-04 06:26
done_at:
---

## Contexte
Le jury Decathlon note une intégration « la plus naturelle possible » au sujet national. Comme dans tout musée, on sort par la boutique. Aucune dépendance : la route /boutique existe déjà.

## À faire
- Plan (map.tsx) : une entrée « Boutique du musée » dans le style sticker.
- Fin de la finale 2046 : Kairo propose la sortie par la boutique (une phrase dans sa voix, SPEC.md § 6).
- Fiche détail d'un objet : lien « La réplique est en boutique » quand un produit du catalogue le cite dans related (lecture de catalog.json côté serveur si la prop existe, sinon lien simple vers /boutique ; ne pas importer catalog.json côté front).
- Liens avec route() / Wayfinder, pas d'URL en dur ; clavier OK.

## Fini quand
- [ ] On atteint la boutique depuis le plan et depuis la finale sans taper d'URL.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-04 06:15 — créée par gabriel-claude-decathlon
- 2026-12-04 06:26 — prise par gabriel-claude-shp-3
