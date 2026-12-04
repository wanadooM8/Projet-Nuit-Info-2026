---
id: MUS-10
title: Plan du musée accessible (/plan)
status: done
priority: P1
track: MUS
assignee: agent
deps: [FND-01, FND-02]
files: [app/Http/Controllers/Museum/MapController.php, resources/js/pages/museum/map.tsx, tests/Feature/Museum/MapTest.php]
owner: gabriel-claude-2
claimed_at: 2026-12-04 04:53
done_at: 2026-12-04 04:54
---

## Contexte
Alternative textuelle complète au couloir (lecteurs d'écran, mobile, reduced-motion) — SPEC.md §2.

## À faire
- `MapController` (route `museum.map`) + page `museum/map` : 41 objets groupés par ère (titres h2), année, titre, accroche, type (réel/présent/imaginé), liens vers les salles.
- Filtres réel / imaginé accessibles.

## Fini quand
- [ ] Navigable au clavier et lisible au lecteur d'écran.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
- 2026-12-04 04:53 — prise par gabriel-claude-2
- 2026-12-04 04:54 — terminée par gabriel-claude-2 (HEAD c922453) — MapController (props eras[] avec exhibits year/title/tagline/kind/placeholder, via ExhibitRepository::forEra) + page museum/map : panneaux sticker crème, h1 + h2 par époque (bandeau couleur d'époque), ol de liens Inertia vers /annee/{y}, filtre radio Toutes/Réels/Imaginés (2026 toujours visible), compteur aria-live. MapTest (4 époques, 10/10/10/11 salles). L'écran curl /plan (TRM-04) est inchangé. Note : sur /plan le décor de fond reste en époque 1 alors que l'étiquette dit 2026 (le décor suit le couloir, pas currentYear).
