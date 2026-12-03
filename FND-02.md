---
id: FND-02
title: Coquille de l'app : toutes les routes, contrôleurs stub, layout, bus d'événements
status: todo
priority: P0
track: FND
assignee: agent
deps: []
files: [routes, app/Http/Controllers, resources/js/app.tsx, resources/js/layouts, resources/js/lib/events.ts, resources/js/pages, resources/js/components/mascot, resources/js/components/time-elevator, resources/js/components/tokens, resources/js/components/intro, resources/js/components/finale, resources/js/components/eras, resources/views/app.blade.php, tests/Feature/RoutesTest.php]
owner:
claimed_at:
done_at:
---

## Contexte
Débloque la majorité des pistes. But : que chaque tâche suivante ne touche QUE ses propres fichiers (zéro conflit entre agents). Activer le skill inertia-react-development.

## À faire
- `routes/web.php` inclut `routes/museum.php`, `routes/casino.php`, `routes/shop.php`. Déclarer TOUTES les routes nommées de DESIGN.md §9.3 (contrainte d'année 2006–2046), chacune vers son contrôleur stub qui rend une page Inertia placeholder (les POST renvoient `back()`).
- Layout `resources/js/layouts/museum-layout.tsx` : `lang="fr"`, lien d'évitement, racine avec `data-era`, et montage des placeholders (composants qui renvoient `null`) : `@/components/mascot`, `@/components/time-elevator`, `@/components/tokens`, `@/components/intro`, `@/components/finale`, et `EraBackdrop` exporté par `@/components/eras`. Chaque piste remplacera SON placeholder sans toucher au layout.
- `resources/js/lib/events.ts` : bus typé exactement selon DESIGN.md §9.5 — `emit`, `on` (renvoie un unsubscribe), hook `useMuseumEvent`.
- Supprimer la page `welcome` ; `/` rend le couloir placeholder sur 2026 ; page `/aide` simple (raccourcis DESIGN.md §9.7).
- Tests feature : chaque GET de §9.3 répond 200, chaque POST 302, année hors bornes 404.

## Fini quand
- [ ] `php artisan route:list` montre toutes les routes de §9.3.
- [ ] Pages placeholder visibles, `npm run build` OK.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
