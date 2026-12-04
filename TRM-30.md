---
id: TRM-30
title: Live 8/8 : curl classique, encadré /go, plantage 2046, PowerShell, URL cachées
status: todo
priority: P1
track: TRM
assignee: agent
deps: [TRM-17, TRM-18, TRM-23]
files: [app/Terminal/Screens/HomeScreen.php, app/Terminal/Screens/MuseumYearScreen.php, app/Terminal/TerminalClient.php, app/Terminal/Screens/PowerShellScreen.php, app/Terminal/Screens/HiddenScreen.php, routes/web.php, tests/Feature/Terminal/LiveTeaserTest.php, tests/Feature/Terminal/HiddenUrlsTest.php]
owner:
claimed_at:
done_at:
---

## Contexte
Spec : docs/superpowers/specs/2026-12-04-curl-live-design.md (à lire en entier ; règles terminal de TRM-11 valables hors /live).
§ 8 (classique : plantage par ajout de lignes, sans effacement ni BEL, ~3 s, puis invitation /go) et § 9 (encadré Sticker sous le bandeau de l'accueil ; User-Agent WindowsPowerShell/ ⇒ écran « tape curl.exe »). § 7 : /2047, /kairo/source, /robots.txt (clients terminal). Respecte les règles Curl joli (SGR uniquement).

## Fini quand
- [ ] La copie enregistrée de / et de /annee/2046 ne contient que des séquences SGR.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-04 06:05 — créée par ethan-claude-1
