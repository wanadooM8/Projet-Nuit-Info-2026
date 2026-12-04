---
id: TRM-29
title: Live 7/8 : l'accueil animé de la visite interactive
status: in_progress
priority: P1
track: TRM
assignee: agent
deps: [TRM-23, TRM-13]
files: [app/Http/Controllers/Live/HomeController.php, app/Terminal/Live/Screens/HomeFrame.php, tests/Feature/Live/LiveHomeTest.php]
owner: gabriel-claude-curl-3
claimed_at: 2026-12-04 07:12
done_at:
---

## Contexte
Spec : docs/superpowers/specs/2026-12-04-curl-live-design.md (à lire en entier ; règles terminal de TRM-11 valables hors /live).
§ 6 (live.home) : le logo s'allume, Kairo cligne des yeux et tape sa réplique (terminal.greeting) lettre par lettre, ≤ 2 s ; enter entre en 2026. Remplace l'aide provisoire de /live (route de TRM-23).

## Fini quand
- [ ] Animation ≤ 2 s ; en calme, une seule image.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-04 06:05 — créée par ethan-claude-1
- 2026-12-04 07:12 — prise par gabriel-claude-curl-3
