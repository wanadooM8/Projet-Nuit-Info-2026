---
id: MUS-02
title: Moteur de parallaxe multi-plans + EraBackdrop
status: todo
priority: P0
track: MUS
assignee: agent
deps: [FND-02]
files: [resources/js/components/parallax, resources/js/components/eras/index.tsx]
owner:
claimed_at:
done_at:
---

## Contexte
La « semi-3D » : DESIGN.md §3 (Parallaxe).

## À faire
- Composant générique `ParallaxScene` : plans empilés avec facteur de profondeur (0.2 / 0.5 / 1 / 1.3), piloté par une prop `progress` (position dans le couloir).
- Perf/éco : uniquement `transform: translate3d`, un seul rAF, listeners passifs, pause hors écran (IntersectionObserver), aucun recalcul de layout.
- `prefers-reduced-motion` ⇒ plans figés.
- Implémenter `EraBackdrop` (placeholder de FND-02) : charge `./era-{n}/index.tsx` par convention via `import.meta.glob` (les décors MUS-03…06 s'y branchent sans toucher ce fichier) ; repli = dégradé de l'ère.
- Un décor de démonstration à 4 plans.

## Fini quand
- [ ] La démo défile en parallaxe fluide, et reste figée en reduced-motion.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
