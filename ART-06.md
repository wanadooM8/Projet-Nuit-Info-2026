---
id: ART-06
title: SVG boutique : chaussettes (noir et blanc) et vélo gravel beige, style musée
status: done
priority: P1
track: ART
assignee: agent
deps: []
files: [public/images/shop]
owner: gabriel-claude-shp-2
claimed_at: 2026-12-04 06:26
done_at: 2026-12-04 06:31
---

## Contexte
Pour les fiches et la vitrine de la boutique (défi Decathlon). Aucune dépendance : peut commencer tout de suite.

## À faire
- public/images/shop/chaussettes-rs-100-lot-de-3.svg (lot de 3, variantes noir / blanc via currentColor ou deux fichiers) et public/images/shop/velo-gravel-grvl-af-apex.svg (cadre beige crème #DECDBB, couleur réelle du produit).
- Style des planches ART-01…05 : aplats, contour #2b2233 épais, ombre portée en aplat, viewBox carré, < 8 Ko chacun (SVGO), title et aria pour l'accessibilité.
- Chemin par convention public/images/shop/{slug}.svg, à noter dans SPEC.md § 9.1.

## Fini quand
- [ ] Les 2 SVG s'affichent net en 64 px et en 480 px, poids < 8 Ko.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-04 06:15 — créée par gabriel-claude-decathlon
- 2026-12-04 06:26 — prise par gabriel-claude-shp-2
- 2026-12-04 06:31 — terminée par gabriel-claude-shp-2 (HEAD 463420d) — public/images/shop/chaussettes-rs-100-lot-de-3.svg (lot mixte noir/blanc) + variantes -noir.svg et -blanc.svg ; velo-gravel-grvl-af-apex.svg (cadre #DECDBB). 1,4–1,6 Ko, title + role=img, viewBox 512. Convention {slug}.svg / {slug}-{couleur}.svg dans SPEC § 9.1. Au passage : formatage de docs/superpowers/specs/2026-12-04-curl-live-design.md, qui faisait échouer npm run check sur master.
