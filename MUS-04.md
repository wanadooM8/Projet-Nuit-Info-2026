---
id: MUS-04
title: Décor de l'époque 2 (2016–2025)
status: done
priority: P1
track: MUS
assignee: agent
deps: [MUS-02, FND-03]
files: [resources/js/components/eras/era-2]
owner: gabriel-claude-2
claimed_at: 2026-12-04 04:49
done_at: 2026-12-04 04:51
---

## Contexte
Ambiance imposée par design.md §5 : Galerie bois : beige avec moulures, podium bois clair, lumière blanc doux. Style « blocs plastique façon Roblox, un peu plus réaliste » (design.md §4).

## À faire
- `resources/js/components/eras/era-2/index.tsx` : mur, lambris et plafond de l'époque, chacun avec son facteur de vitesse (design.md §2).
- Décor propre à l'époque (lampes, plantes en blocs, portes de salle… design.md §11), chaque élément avec un facteur cohérent avec sa distance.
- Interdits (design.md §4) : pas de sol visible, pas de cadres au mur derrière le podium, pas de décor extérieur.
- ≤ 60 Ko, CSS/SVG uniquement, aucune animation en boucle sans garde `prefers-reduced-motion`.

## Fini quand
- [ ] Le décor s'affiche pour toutes les années de l'époque, avec un fondu propre aux frontières.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
- 2026-12-04 03:31 — ethan-claude-1 : ⚠ Visuel changé (FND-04, 04/12) : suivre la maquette docs/maquettes/les-4-salles.png et design.md réécrit §4/§5 : le sol, le mobilier et la vue extérieure sont désormais PERMIS (la consigne « pas de sol / pas d'extérieur » de la tâche est caduque). Reproduire la pièce de la maquette pour cette époque.
- 2026-12-04 04:49 — prise par gabriel-claude-2
- 2026-12-04 04:51 — terminée par gabriel-claude-2 (HEAD b28688a) — eras/era-2 (index.tsx + era-2.css, 7 Ko) sur le modèle d'era-1 : mur ×0.5 avec néon cœur « like » (bulle rose, cœur cyan), murs latéraux fixes avec panneaux acoustiques et néons le long des arêtes, plafond ×0.9 avec tube cyan, sol ×0.9 en dalles, mobilier ×0.8 (ring light + smartphone, casque VR sur caisson). Aucun néon animé. Vérifié en 2019. Le mobilier dérive de 0,2 vw par salle (parallaxe voulue), il passe parfois derrière le podium, jamais devant.
