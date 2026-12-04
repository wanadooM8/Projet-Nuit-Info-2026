---
id: HUM-07
title: Regarder le curl refait dans 2 vrais terminaux (dont un fond clair)
status: todo
priority: P1
track: HUM
assignee: human
deps: [TRM-17, TRM-18]
files: []
owner:
claimed_at:
done_at:
---

## Contexte
Les agents ne voient pas les vrais terminaux du jury. 5 minutes, dès que l'accueil (TRM-17) et la salle (TRM-18) sont en ligne.

## À faire
- Dans 2 terminaux différents, dont un **fond clair** (macOS Terminal ou iTerm, Windows Terminal ou PowerShell avec `curl.exe`, GNOME Terminal, Konsole…) : `curl -sL https://projet-nuit-info.alwaysdata.net`, puis `/annee/2012`, `/annee/2046`, `/voyage/2046`.
- Noter ce qui casse (carrés vides, décalages de colonnes, couleurs illisibles sur fond clair) avec `php tasks/cli.php note <ID-de-la-tâche-écran> "…"`, puis `done --no-code`.

## Fini quand
- [ ] 2 terminaux testés, retours notés sur les tâches concernées.

## Journal
- 2026-12-04 05:50 — créée par gabriel-claude-design
