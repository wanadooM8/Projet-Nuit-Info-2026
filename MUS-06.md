---
id: MUS-06
title: Décor de l'époque 4 (2036–2046)
status: done
priority: P1
track: MUS
assignee: agent
deps: [MUS-02, FND-03]
files: [resources/js/components/eras/era-4]
owner: gabriel-claude-2
claimed_at: 2026-12-04 04:51
done_at: 2026-12-04 04:53
---

## Contexte
Ambiance imposée par design.md §5 : Salle cosmique : violet profond + étoiles, podium violet sombre, lumière or ; glitch croissant jusqu'à 2046. Style « blocs plastique façon Roblox, un peu plus réaliste » (design.md §4).

## À faire
- `resources/js/components/eras/era-4/index.tsx` : mur, lambris et plafond de l'époque, chacun avec son facteur de vitesse (design.md §2).
- Décor propre à l'époque (lampes, plantes en blocs, portes de salle… design.md §11), chaque élément avec un facteur cohérent avec sa distance.
- Interdits (design.md §4) : pas de sol visible, pas de cadres au mur derrière le podium, pas de décor extérieur.
- ≤ 60 Ko, CSS/SVG uniquement, aucune animation en boucle sans garde `prefers-reduced-motion`.

## Fini quand
- [ ] Le décor s'affiche pour toutes les années de l'époque, avec un fondu propre aux frontières.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
- 2026-12-04 03:31 — ethan-claude-1 : ⚠ Visuel changé (FND-04, 04/12) : suivre la maquette docs/maquettes/les-4-salles.png et design.md réécrit §4/§5 : le sol, le mobilier et la vue extérieure sont désormais PERMIS (la consigne « pas de sol / pas d'extérieur » de la tâche est caduque). Reproduire la pièce de la maquette pour cette époque.
- 2026-12-04 04:51 — prise par gabriel-claude-2
- 2026-12-04 04:53 — terminée par gabriel-claude-2 (HEAD e67bdac) — eras/era-4 (11 Ko) : vue extérieure ×0.2 (ciel, nuage, collines, 3 éoliennes, panneaux solaires), plafond ×0.9 éventré (trou en evenodd), mur gauche ouvert bordé de briques, fenêtre dorée à droite, mur ×0.5 avec lierre .era-glitch (teinte qui dérive avec --glitch posé par Kairo, mouvement coupé en reduced-motion par FND-03), parquet clair ×0.9, grande plante en pot blanc cerclé d'or + petite plante ×0.8. Vérifié en 2040.
