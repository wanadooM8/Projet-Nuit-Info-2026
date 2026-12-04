---
id: TRM-01
title: Moteur terminal : détection de curl + rendu texte 80 colonnes
status: done
priority: P0
track: TRM
assignee: agent
deps: []
files: [app/Terminal, app/Http/Middleware/ServeTerminalClients.php, bootstrap/app.php, tests/Concerns, tests/Feature/Terminal/TerminalEngineTest.php]
owner: ethan-claude-1
claimed_at: 2026-12-04 03:32
done_at: 2026-12-04 03:42
---

## Contexte
Défi « curl-moi ça » (prioritaire) : `curl -sL --max-time 10 https://site` reçoit le musée en texte, un navigateur le site normal. Mêmes URLs, mêmes données. Mécanisme imposé : SPEC.md §9.4.

## À faire
- `App\Terminal\TerminalClient::detect(Request)` : User-Agent `curl/`, `Wget`, `HTTPie`… ; `?format=txt` force le texte, `?format=html` force le web ; jamais si en-tête `X-Inertia`.
- Middleware `ServeTerminalClients` (groupe web) : exécute la route, puis pour un client terminal remplace la réponse par `App\Terminal\Screens\{NomDeRouteEnStudly}Screen` si la classe existe. Interface `Screen::render(Request $request, Response $original): string|Response` (string ⇒ `text/plain; charset=utf-8`). En-tête `Vary: User-Agent, Accept`.
- Sans écran pour la route ⇒ écran générique « pas encore disponible en terminal » + commandes ; 404/500 en texte.
- Boîte à outils `App\Terminal\Canvas` : largeur visible mb-aware (ignore les séquences ANSI), `wrap`, `center`, `box`, `table`, `rule`, `title`, couleurs (coupées par `?nocolor` ou `NO_COLOR`). Aucune ligne > 80 colonnes, jamais.
- Trait de test `Tests\Concerns\InteractsWithTerminal` : `getTerminal($uri)`, `assertTerminalScreen()` (text/plain, aucun `<`, lignes ≤ 80 colonnes visibles).

## Fini quand
- [ ] Un écran de démonstration passe `assertTerminalScreen`.
- [ ] SPEC.md §9.4 à jour si l'API diffère.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
- 2026-12-04 03:32 — prise par ethan-claude-1
- 2026-12-04 03:42 — terminée par ethan-claude-1 (HEAD 1f72a43) — Moteur en place : TerminalClient::detect, middleware GLOBAL ServeTerminalClients (voit aussi les 404), interface Screen, Canvas, fallbacks Unavailable/Error, trait InteractsWithTerminal. Pour créer un écran : classe App\Terminal\Screens\{Route}Screen implements Screen, utiliser Canvas::forRequest($request)->render([...]). CSRF des POST terminal NON fait (prévu par TRM-05). Les tests web ont besoin de npm run build (manifest Vite).
