---
id: MUS-03
title: Décor de l'époque 1 (2006–2015)
status: done
priority: P1
track: MUS
assignee: agent
deps: [MUS-02, FND-03]
files: [resources/js/components/eras/era-1]
owner: mateo-antigravity-1
claimed_at: 2026-12-04 04:39
done_at: 2026-12-04 04:47
---

## Contexte
Ambiance imposée par design.md §5 : Salon pop : rayures rose pastel / crème, podium blanc lavande, lumière blanc chaud. Style « blocs plastique façon Roblox, un peu plus réaliste » (design.md §4).

## À faire
- `resources/js/components/eras/era-1/index.tsx` : mur, lambris et plafond de l'époque, chacun avec son facteur de vitesse (design.md §2).
- Décor propre à l'époque (lampes, plantes en blocs, portes de salle… design.md §11), chaque élément avec un facteur cohérent avec sa distance.
- Interdits (design.md §4) : pas de sol visible, pas de cadres au mur derrière le podium, pas de décor extérieur.
- ≤ 60 Ko, CSS/SVG uniquement, aucune animation en boucle sans garde `prefers-reduced-motion`.

## Fini quand
- [ ] Le décor s'affiche pour toutes les années de l'époque, avec un fondu propre aux frontières.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
- 2026-12-04 03:30 — ethan-claude-1 : ⚠ Visuel changé (FND-04, 04/12) : suivre la maquette docs/maquettes/les-4-salles.png et design.md réécrit §4/§5 : le sol, le mobilier et la vue extérieure sont désormais PERMIS (la consigne « pas de sol / pas d'extérieur » de la tâche est caduque). Reproduire la pièce de la maquette pour cette époque.
- 2026-12-04 04:39 — prise par mateo-antigravity-1
- 2026-12-04 04:47 — terminée par mateo-antigravity-1 (HEAD 23124c9) — Décor parallaxe époque 1 (era-1/index.tsx + era-1.css, ~7 Ko) conforme à la maquette et design.md §2/§4/§5 : papier peint cercles x0.5, murs latéraux orange fixes, plafond/plafonnier et sol/tapis rond x0.9, télé AV 1 + lampadaire x0.8, garde --k reduced-motion, checks verts.
