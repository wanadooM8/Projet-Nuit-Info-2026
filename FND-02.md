---
id: FND-02
title: Coquille de l'app : routes, contrôleurs stub, layout, bus d'événements
status: done
priority: P0
track: FND
assignee: agent
deps: []
files: [routes, app/Http/Controllers, resources/js/app.tsx, resources/js/layouts, resources/js/lib/events.ts, resources/js/pages, resources/js/components/mascot, resources/js/components/year-menu, resources/js/components/intro, resources/js/components/finale, resources/js/components/eras, resources/views/app.blade.php, tests/Feature/RoutesTest.php, tests/Feature/HomePageTest.php]
owner: gabriel-claude-0
claimed_at: 2026-12-04 03:23
done_at: 2026-12-04 03:26
---

## Contexte
Débloque la majorité des pistes. But : que chaque tâche suivante ne touche QUE ses propres fichiers (zéro conflit entre agents). Activer le skill inertia-react-development.

## À faire
- `routes/web.php` inclut `routes/museum.php` et `routes/shop.php`. Déclarer les routes nommées de SPEC.md §9.3 (pas celles du casino, en pause ; contrainte d'année 2006–2046), chacune vers son contrôleur stub qui rend une page Inertia placeholder (les POST renvoient `back()`).
- Layout `resources/js/layouts/museum-layout.tsx` : `lang="fr"`, lien d'évitement, racine avec `data-era`, polices de design.md §9, et montage des placeholders (composants qui renvoient `null`) : `@/components/mascot`, `@/components/year-menu`, `@/components/intro`, `@/components/finale`, et `EraBackdrop` exporté par `@/components/eras`. Chaque piste remplacera SON placeholder sans toucher au layout.
- `resources/js/lib/events.ts` : bus typé exactement selon SPEC.md §9.5 — `emit`, `on` (renvoie un unsubscribe), hook `useMuseumEvent`.
- Supprimer la page `welcome` et adapter `tests/Feature/HomePageTest.php` ; `/` rend le couloir placeholder sur 2026 ; page `/aide` simple (gestes et raccourcis, SPEC.md §9.7).
- Tests feature : chaque GET de §9.3 répond 200, chaque POST 302, année hors bornes 404.

## Fini quand
- [ ] `php artisan route:list` montre les routes de §9.3.
- [ ] Pages placeholder visibles, `npm run build` OK, CI verte.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
- 2026-12-04 03:23 — prise par gabriel-claude-0
- 2026-12-04 03:26 — terminée par gabriel-claude-0 (HEAD 0411dd4) — 10 routes de SPEC §9.3 (casino exclu), layout global via l'option layout de createInertiaApp, placeholders components/{mascot,year-menu,intro,finale,eras}, bus lib/events.ts, page /aide. Polices de design.md §9 laissées à FND-03 (vite.config). Le titre affiche APP_NAME : à changer dans le .env.
