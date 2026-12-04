---
id: ART-02
title: Illustrations SVG des objets — ère 2 (2016–2025)
status: done
priority: P1
track: ART
assignee: agent
deps: []
files: [public/images/exhibits/era-2]
owner: mateo-antigravity-1
claimed_at: 2026-12-04 04:47
done_at: 2026-12-04 04:50
---

## Contexte
Une illustration par salle, trouvée par convention : `/images/exhibits/era-2/{year}.svg` (SPEC.md §9.2).

## À faire
- Un SVG par année de 2016 à 2025 : l'objet stylisé dans le style de l'époque (design.md §4 et §5), `viewBox="0 0 512 512"`, `<title>` présent.
- Aucun logo ni marque reconnaissable, aucune copie d'image existante.
- ≤ 8 Ko chacun : peu de points, pas de métadonnées d'éditeur, couleurs en dur cohérentes avec FND-03.
- S'appuyer sur SPEC.md §5 (et sur `image_alt` des fiches si elles existent déjà).

## Fini quand
- [ ] Tous les SVG présents, poids total noté dans le journal.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
- 2026-12-04 03:31 — ethan-claude-1 : ⚠ Visuel changé (FND-04, 04/12) : suivre la maquette docs/maquettes/les-4-salles.png et design.md réécrit §4 : style flat, aplats et contour sombre épais #2b2233, comme la maquette.
- 2026-12-04 04:47 — prise par mateo-antigravity-1
- 2026-12-04 04:50 — terminée par mateo-antigravity-1 (HEAD 73c0b5d) — 10 SVG flat créés pour 2016-2025 dans public/images/exhibits/era-2/ (viewBox 512x512, <title>, contours #2b2233, palette FND-03). Poids total : 7 177 octets (~7,0 Ko), tous < 1 Ko. composer ci:check vert.
