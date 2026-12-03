---
id: MUS-01
title: Couloir horizontal et salles (page principale)
status: todo
priority: P0
track: MUS
assignee: agent
deps: [FND-01, FND-02]
files: [app/Http/Controllers/Museum/CorridorController.php, resources/js/pages/museum/corridor.tsx, resources/js/components/museum, tests/Feature/Museum/CorridorTest.php]
owner:
claimed_at:
done_at:
---

## Contexte
Cœur du musée : DESIGN.md §3. Activer le skill inertia-react-development.

## À faire
- `CorridorController` (routes `home` et `museum.year`) : props `exhibits` (version légère : year, slug, title, tagline, kind, era, image_alt), `currentYear`, `eras`.
- Page `museum/corridor` : défilement horizontal (scroll-snap), démarre sur `currentYear`, URL synchronisée `/annee/{year}` sans rechargement, boutons ◀ ▶ visibles, ← → / Début / Fin quand le couloir a le focus, glisser au doigt.
- Composant `Room` : vitrine (SVG par convention, repli si absent), année, titre, accroche, bouton « Découvrir » ; `aria-roledescription="salle"`, titres hiérarchisés.
- Seules les salles ±3 autour de la courante sont rendues en détail.
- Émet `museum:room-entered` ; met à jour `data-era` de la racine ; chaque salle rend `<EraBackdrop era year progress />` (placeholder de FND-02, rempli par MUS-02).
- Tests feature des props et des 404.

## Fini quand
- [ ] On parcourt les 41 salles à la souris, au clavier et au doigt ; l'URL suit.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
