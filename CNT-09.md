---
id: CNT-09
title: Fiches 2008, 2011, 2015 : emoji des dessins ascii (effacés en curl)
status: done
priority: P1
track: CNT
assignee: agent
deps: []
files: [resources/content/exhibits/era-1/2008.json, resources/content/exhibits/era-1/2011.json, resources/content/exhibits/era-1/2015.json]
owner: gabriel-claude-curl-2
claimed_at: 2026-12-04 06:54
done_at: 2026-12-04 06:55
---

## Contexte
## Contexte
Depuis TRM-10, le filet de glyphes du terminal (Canvas::sanitize, design.md § 12) retire chaque emoji avec l'espace qui le suit. Dans les vitrines curl (et sur les podiums de TRM-14), trois dessins ascii perdent leur sujet : 2015 `╱  🌍   ╲` devient `/    \\` (le globe disparaît, le cercle se casse), 2011 `( 🎙 )` devient `( )` (plus de micro), 2008 `⚛️` devient `*` (une colonne de moins, cercle décalé).

## À faire
Dans le seul champ `ascii` de ces 3 fiches, remplacer l'emoji par des glyphes sûrs (ASCII ou WGL4, liste dans design.md § 12) **de même largeur visible** (un emoji compte 2 colonnes dans un terminal), par ex. 🌍 → `()`, 🎙 → `▐▌`, ⚛️ → `* `. Ne rien changer d'autre (l'emoji du champ `emoji` reste pour le site).

## Fini quand
- [ ] `curl -s 'localhost:8000/annee/2015?nocolor'` (et 2011, 2008) montre un dessin complet, aligné, sans `?` ; `php artisan museum:check-content` vert.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Fini quand
- [ ] À préciser.

## Journal
- 2026-12-04 06:46 — créée par gabriel-claude-curl-4
- 2026-12-04 06:54 — prise par gabriel-claude-curl-2
- 2026-12-04 06:55 — terminée par gabriel-claude-curl-2 (HEAD 1a93be9) — Champ ascii seulement : 2008 ⚛️ → « * » + espace, 2011 🎙 → « ▐▌ » (micro), 2015 🌍 → « () » (globe) ; même largeur visible (2 colonnes), aucun ? ni dessin cassé en curl (vérifié avec terminal:render /annee/2008, 2011, 2015 --nocolor). Le champ emoji reste pour le site. museum:check-content vert, 382 tests verts.
