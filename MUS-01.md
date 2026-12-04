---
id: MUS-01
title: Couloir horizontal, podiums 3D et plaques (port du prototype)
status: in_progress
priority: P0
track: MUS
assignee: agent
deps: [FND-01, FND-02]
files: [app/Http/Controllers/Museum/CorridorController.php, resources/js/pages/museum/corridor.tsx, resources/js/components/museum, tests/Feature/Museum/CorridorTest.php]
owner: gabriel-claude-1
claimed_at: 2026-12-04 03:43
done_at:
---

## Contexte
Cœur du musée : design.md §2, §3, §6.3, §6.4, §7, §8 (fait loi) + SPEC.md §3. Si le prototype `musee-v3.html` est dans le dépôt (HUM-06), le porter en React plutôt que repartir de zéro. Activer le skill inertia-react-development.

## À faire
- `CorridorController` (routes `home` et `museum.year`) : props `exhibits` (version légère : year, slug, title, tagline, kind, era, emoji, image_alt), `currentYear`, `eras`. Les données viennent du repository (FND-01), plus du tableau `D` du prototype.
- Page `museum/corridor` : piste qui défile en `translate3d(-x)` avec inertie (`x += (tx - x) * 0.11`), swipe souris/doigt, molette et ← → une année à la fois, démarre sur `currentYear`, URL synchronisée `/annee/{year}` sans rechargement. Pas de flèches à l'écran.
- Podium cube 3D (faces avant/gauche/droite/dessus, `preserve-3d`, perspective de `.view`), objet = SVG par convention sinon `emoji` empilé en profondeur, rotation lente, saut + étincelles au clic, inclinaison selon la vitesse.
- Plaque laiton (année, titre, accroche, « objet imaginé » dès 2026) + bouton « Découvrir » (fiche MUS-08) ; indice « ← glisse pour avancer dans le temps → » qui disparaît.
- Unité `--u = min(1vh, 2.2vw)` ; seules les salles ±3 sont visibles.
- Émet `museum:room-entered` et `museum:era-changed` ; met à jour `data-era` de la racine ; rend `<EraBackdrop x={x} />` (placeholder FND-02, rempli par MUS-02).
- `prefers-reduced-motion` : pas d'inertie ni de rotation, changement d'année direct.
- Tests feature des props et des 404.

## Fini quand
- [ ] On parcourt les 41 salles à la souris, au doigt et au clavier ; l'URL suit.
- [ ] Rendu conforme à design.md (relu par un humain : `note`).
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
- 2026-12-04 03:30 — ethan-claude-1 : ⚠ Visuel changé (FND-04, 04/12) : suivre la maquette docs/maquettes/les-4-salles.png et design.md réécrit §3.3 : podium de forme différente par époque (table bois, socle hexagonal néon, pot terre cuite, coupe flottante), plaque §6.3.
- 2026-12-04 03:43 — prise par gabriel-claude-1
