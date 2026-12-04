---
id: CNT-08
title: Fiche 2027 : remplacer 你好 dans le dessin ascii (glyphe hors WGL4, curl rouge)
status: in_progress
priority: P0
track: CNT
assignee: agent
deps: []
files: [resources/content/exhibits/era-3/2027.json]
owner: gabriel-claude-curl-3
claimed_at: 2026-12-04 06:44
done_at:
---

## Contexte
## Contexte
Depuis TRM-10, le terminal n'accepte que ASCII, Latin-1, Latin étendu A et WGL4 (design.md § 12.3). Le dessin `ascii` de la fiche 2027 contient « 你好 » (ligne `  [oo] 你好`) : en curl, ces deux idéogrammes deviennent `????` et `assertTerminalScreen` échoue sur /annee/2027 (le test de TRM-15 rend les 41 salles).

## À faire
Remplacer « 你好 » par un salut de même largeur (4 colonnes) en caractères sûrs, par ex. `Hola`, sans toucher au reste de la fiche.

## Fini quand
- [ ] `curl -s localhost:8000/annee/2027` n'affiche plus de `?` dans la vitrine ; `php artisan museum:check-content` vert.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Fini quand
- [ ] À préciser.

## Journal
- 2026-12-04 06:44 — créée par gabriel-claude-curl-3
- 2026-12-04 06:44 — prise par gabriel-claude-curl-3
