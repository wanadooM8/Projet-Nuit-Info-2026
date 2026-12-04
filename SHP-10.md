---
id: SHP-10
title: La boutique dans le parcours : entrées depuis le plan, la finale et la salle 2026
status: done
priority: P1
track: SHP
assignee: agent
deps: []
files: [resources/js/pages/museum/map.tsx, resources/js/components/finale/index.tsx, resources/js/components/exhibit-detail/index.tsx]
owner: gabriel-claude-shp-3
claimed_at: 2026-12-04 06:26
done_at: 2026-12-04 06:30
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
- 2026-12-04 06:30 — terminée par gabriel-claude-shp-3 (HEAD 7eefe41) — Plan : encart sticker « Boutique du musée » (shop.index) en fin de plan. Finale : la logique est dans finale/dialog.tsx (pas index.tsx) : réplique de Kairo + bouton « Sortir par la boutique » à la résolution. Fiche objet : lien vers /boutique ; si exhibitDetail.replica {slug,title} est fourni côté serveur, le lien devient « La réplique est en boutique » vers shop.show (suite : SHP-12). Au passage : formatage de docs/superpowers/specs/2026-12-04-curl-live-design.md qui rendait npm run check rouge sur master.
