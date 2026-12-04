---
id: TRM-23
title: Live 1/8 : socle de la visite interactive (curl …/go | sh, protocole, cadre)
status: in_progress
priority: P1
track: TRM
assignee: agent
deps: []
files: [routes/live.php, routes/web.php, resources/terminal/go.sh, app/Http/Controllers/Live/ScriptController.php, app/Http/Controllers/Live/HelpController.php, app/Http/Controllers/Live/ByeController.php, app/Terminal/Live/Frame.php, app/Terminal/Live/KeyMap.php, app/Terminal/Live/LiveResponse.php, app/Http/Middleware/ServeTerminalClients.php, SPEC.md, tests/Feature/Live/GoScriptTest.php, tests/Feature/Live/LiveProtocolTest.php]
owner: gabriel-claude-curl-1
claimed_at: 2026-12-04 06:53
done_at:
---

## Contexte
Spec : docs/superpowers/specs/2026-12-04-curl-live-design.md (à lire en entier ; règles terminal de TRM-11 valables hors /live).
Sections § 5 (protocole complet), § 6 (aide, au-revoir), § 10, § 11, § 12.
- GET /go (live.script) : script POSIX ~120 lignes commenté en français, lecture des touches sur /dev/tty, trap qui restaure tout, cookies -b/-c, en-têtes X-Musee-*, rafraîchissement 204, départ après 120 s, ?calme.
- Frame : en-tête (nom, fil d'Ariane, cadran d'époques, présence optionnelle), contenu, barre de touches générée depuis le même KeyMap que X-Musee-Keys. Canvas actuel (ne pas attendre TRM-10/11).
- ServeTerminalClients exclut go et live/* par chemin ; écrans live « erreur » et « fenêtre trop petite » (< 80×24).
- /live/aide et /live/au-revoir ; /live renvoie provisoirement l'aide (TRM-29 fera l'accueil).
- SPEC § 9.3 et § 9.4 à jour (protocole + dérogation curseur sous /live).

## Fini quand
- [ ] curl -sL localhost:8000/go | sh ouvre l'aide live, q quitte et le terminal est sain (stty -a identique), Ctrl+C aussi.
- [ ] Testé sous Git Bash ou WSL, plus Linux (dash) si possible : note de done.
- [ ] GoScriptTest (sh -n) et LiveProtocolTest verts.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-04 06:05 — créée par ethan-claude-1
- 2026-12-04 06:41 — prise par gabriel-claude-curl-2
- 2026-12-04 06:41 — libérée par gabriel-claude-curl-2
- 2026-12-04 06:43 — prise par gabriel-claude-curl-5
- 2026-12-04 06:43 — libérée par gabriel-claude-curl-5
- 2026-12-04 06:47 — prise par gabriel-claude-curl-1
- 2026-12-04 06:47 — libérée par gabriel-claude-curl-1
- 2026-12-04 06:49 — prise par gabriel-claude-curl-3
- 2026-12-04 06:49 — libérée par gabriel-claude-curl-3
- 2026-12-04 06:52 — prise par gabriel-claude-curl-4
- 2026-12-04 06:53 — libérée par gabriel-claude-curl-4
- 2026-12-04 06:53 — prise par gabriel-claude-curl-1
