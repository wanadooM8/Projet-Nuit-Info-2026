---
id: ART-01
title: Illustrations SVG des objets — ère 1 (2006–2015)
status: done
priority: P1
track: ART
assignee: agent
deps: []
files: [public/images/exhibits/era-1]
owner: gabriel-claude-2
claimed_at: 2026-12-04 04:46
done_at: 2026-12-04 04:48
---

## Contexte
Une illustration par salle, trouvée par convention : `/images/exhibits/era-1/{year}.svg` (SPEC.md §9.2).

## À faire
- Un SVG par année de 2006 à 2015 : l'objet stylisé dans le style de l'époque (design.md §4 et §5), `viewBox="0 0 512 512"`, `<title>` présent.
- Aucun logo ni marque reconnaissable, aucune copie d'image existante.
- ≤ 8 Ko chacun : peu de points, pas de métadonnées d'éditeur, couleurs en dur cohérentes avec FND-03.
- S'appuyer sur SPEC.md §5 (et sur `image_alt` des fiches si elles existent déjà).

## Fini quand
- [ ] Tous les SVG présents, poids total noté dans le journal.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
- 2026-12-04 03:31 — ethan-claude-1 : ⚠ Visuel changé (FND-04, 04/12) : suivre la maquette docs/maquettes/les-4-salles.png et design.md réécrit §4 : style flat, aplats et contour sombre épais #2b2233, comme la maquette.
- 2026-12-04 04:46 — prise par gabriel-claude-2
- 2026-12-04 04:48 — terminée par gabriel-claude-2 (HEAD d87a5a0) — 10 SVG public/images/exhibits/era-1, viewBox 512, <title>, contour #2b2233 10 px, couleurs de la palette design.md/FND-03, sans fond (l'objet flotte sur le podium), aucun logo. Poids total 8 179 octets (≤ 1,2 Ko chacun). Vérifiés au navigateur. Les objets larges (2010 voiture) paraissent petits dans .ow : taille gérée par corridor.css.
