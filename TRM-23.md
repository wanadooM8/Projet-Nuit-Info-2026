---
id: TRM-23
title: Live 1/8 : socle de la visite interactive (curl …/go | sh, protocole, cadre)
status: done
priority: P1
track: TRM
assignee: agent
deps: []
files: [routes/live.php, routes/web.php, resources/terminal/go.sh, app/Http/Controllers/Live/ScriptController.php, app/Http/Controllers/Live/HelpController.php, app/Http/Controllers/Live/ByeController.php, app/Terminal/Live/Frame.php, app/Terminal/Live/KeyMap.php, app/Terminal/Live/LiveResponse.php, app/Http/Middleware/ServeTerminalClients.php, SPEC.md, tests/Feature/Live/GoScriptTest.php, tests/Feature/Live/LiveProtocolTest.php]
owner: gabriel-claude-curl-1
claimed_at: 2026-12-04 06:53
done_at: 2026-12-04 07:02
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
- 2026-12-04 07:02 — terminée par gabriel-claude-curl-1 (HEAD 60bcdee) — Fait (60bcdee). /go sert resources/terminal/go.sh (POSIX, 130 lignes commentées, BASE = config('app.url'), ?calme ou MUSEE_CALME=1). App\Terminal\Live\KeyMap (get/post/quit/retry → header() pour X-Musee-Keys et bar() pour la barre du bas : une seule source ; touches = 1 caractère ASCII sauf espace, = et chevron, ou left/right/up/down/enter/esc), Frame::render(canvas, cols, lines, breadcrumb, content, keys, tabs?, era?, presence) → ESC[H ESC[2J + exactement lines lignes ≤ cols (dernière ≤ cols−1), contenu trop long coupé, LiveResponse::page()/image()/error()/tooSmall()/size()/isCalm()/guard() (bornes 80–120 × 24–60, 204 si X-Musee-If = etag, etag = md5 de l'image ou passé en option). /live (provisoire = aide, TRM-29 le remplacera), /live/aide, /live/au-revoir (X-Musee-Keys vide → le script sort après 2 s). ServeTerminalClients : /go jamais remplacé, /live/* → LiveResponse::guard (image « Oups » r=RETRY q=QUIT au lieu de l'écran classique). SPEC § 9.3 et § 9.4 à jour (contrat modifié : nouvelles routes live.*, en-têtes X-Musee-*, dérogation curseur sous /live). Tests : GoScriptTest (5, dont sh/bash/zsh -n) et LiveProtocolTest (11). Testé à la main dans un pseudo-terminal (script -c) sous Linux : sh (bash), bash --posix, zsh --emulate sh → q = code 0, Ctrl+C = code 130, stty -g identique avant/après, touches inconnues ignorées, rafraîchissement 10 s en 204 sans redessin. PAS testé : dash, Git Bash, WSL, macOS (non disponibles ici) → à faire par un humain (HUM-07 ou OPS-08). Reste pour les suivantes : défilement j/k (Frame coupe seulement), animations (plusieurs images en flux), X-Musee-Input (TRM-27), présence. Pièges : curl -X POST garde POST après un 303 (le script utilise --data-urlencode seul) ; ne pas mettre de saut de ligne final dans une image (le terminal défilerait) ; les en-têtes HTTP/2 arrivent en minuscules (lecture insensible à la casse dans le script).
