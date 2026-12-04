---
id: TRM-25
title: Live 3/8 : le plan navigable (frise par époque, sélection ↑↓)
status: done
priority: P1
track: TRM
assignee: agent
deps: [TRM-23, TRM-12]
files: [app/Http/Controllers/Live/MapController.php, app/Terminal/Live/Screens/MapFrame.php, tests/Feature/Live/LiveMapTest.php]
owner: gabriel-claude-curl-1
claimed_at: 2026-12-04 07:02
done_at: 2026-12-04 07:05
---

## Contexte
Spec : docs/superpowers/specs/2026-12-04-curl-live-design.md (à lire en entier ; règles terminal de TRM-11 valables hors /live).
§ 6 (live.map) : ← → époque, ↑↓ sélection, enter entre dans la salle ; top des votes si la place le permet.

## Fini quand
- [ ] Depuis le plan, on atteint n'importe quelle année en moins de 10 touches.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-04 06:05 — créée par ethan-claude-1
- 2026-12-04 07:02 — prise par gabriel-claude-curl-1
- 2026-12-04 07:05 — terminée par gabriel-claude-curl-1 (HEAD 6611ffa) — Fait (6611ffa). GET /live/plan/{année?} (live.map, 2026 par défaut ; ajouté à routes/live.php et SPEC § 9.3) → App\Terminal\Live\Screens\MapFrame::render(request, repo, année) : Band::era de l'époque, liste des salles (année choisie en surbrillance fg:eraN-on bg:eraN, ► sans couleurs, ♥ n à droite), onglets des 4 époques (Frame tabs), cadran (Frame era), Timeline et « Les plus aimées : … » seulement si la place le permet (80×24 tient même pour les 11 salles de l'époque 4). Touches : ↑↓ une année en boucle dans l'époque, ← → époque voisine au même rang (borné : 2046 → 2035), Entrée → /live/annee/{année} seulement si Route::has('live.year') (TRM-24), ? aide, q. Test en largeur sur les 41 plans : de n'importe quelle année, toute autre est à ≤ 8 touches (+ Entrée < 10). Hors fichiers de la tâche, minimal : l'aide live (/live, /live/aide) gagne m → plan, sinon le plan était inaccessible depuis le script ; LiveProtocolTest ajusté (en-tête m=GET:/live/plan …). TRM-29 (accueil animé) devrait garder m → /live/plan.
