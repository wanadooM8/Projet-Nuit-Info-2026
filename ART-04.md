---
id: ART-04
title: Illustrations SVG des objets — ère 4 (2036–2046)
status: done
priority: P1
track: ART
assignee: agent
deps: []
files: [public/images/exhibits/era-4]
owner: ethan-claude-2
claimed_at: 2026-12-04 04:49
done_at: 2026-12-04 04:53
---

## Contexte
Une illustration par salle, trouvée par convention : `/images/exhibits/era-4/{year}.svg` (SPEC.md §9.2).

## À faire
- Un SVG par année de 2036 à 2046 : l'objet stylisé dans le style de l'époque (design.md §4 et §5), `viewBox="0 0 512 512"`, `<title>` présent.
- Aucun logo ni marque reconnaissable, aucune copie d'image existante.
- ≤ 8 Ko chacun : peu de points, pas de métadonnées d'éditeur, couleurs en dur cohérentes avec FND-03.
- S'appuyer sur SPEC.md §5 (et sur `image_alt` des fiches si elles existent déjà).

## Fini quand
- [ ] Tous les SVG présents, poids total noté dans le journal.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
- 2026-12-04 03:31 — ethan-claude-1 : ⚠ Visuel changé (FND-04, 04/12) : suivre la maquette docs/maquettes/les-4-salles.png et design.md réécrit §4 : style flat, aplats et contour sombre épais #2b2233, comme la maquette.
- 2026-12-04 04:49 — prise par ethan-claude-2
- 2026-12-04 04:53 — terminée par ethan-claude-2 (HEAD fe86af1) — 11 SVG (2036–2046) dans public/images/exhibits/era-4, d'après les image_alt de CNT-04. Style de l'ère 1 (objet seul, contour #2b2233 10 px, aplats), uniquement des couleurs de FND-03. Poids total 17 354 o, max 4 701 o (2045), tous < 8 Ko ; XML validé, rendu vérifié dans Chrome headless. Piège : les textes (03:14:07 en 2038, lettres en 2039) utilisent font-family monospace/sans-serif, car un SVG chargé en <img> ne peut pas charger Instrument Sans. Le script générateur n'est pas versionné (hors files) : retoucher directement les SVG.
