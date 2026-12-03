---
id: MUS-03
title: Décor parallaxe de l'ère 1 (2006–2015 « Web 2.0 »)
status: todo
priority: P1
track: MUS
assignee: agent
deps: [MUS-02, FND-03]
files: [resources/js/components/eras/era-1]
owner:
claimed_at:
done_at:
---

## Contexte
Ambiance : salle d'expo des années 2000 : moquette, néons, écrans cathodiques, vitrines glossy, reflets. Style : DESIGN.md §4.

## À faire
- `resources/js/components/eras/era-1/index.tsx` : 4 plans (fond, lointain, salle, premier plan) en SVG inline/CSS, tokens de FND-03.
- Légère variation d'une salle à l'autre selon la prop `year` (éviter la monotonie sur 10 salles).
- ≤ 60 Ko au total, aucune image bitmap, aucune animation en boucle sans garde `prefers-reduced-motion`.

## Fini quand
- [ ] Le décor s'affiche dans le couloir (ou la démo de MUS-02) pour toutes les années de l'ère.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
