---
id: TRM-04
title: Écran plan /plan : frise 2006 → 2046
status: done
priority: P1
track: TRM
assignee: agent
deps: [TRM-01, FND-01]
files: [app/Terminal/Screens/MuseumMapScreen.php, tests/Feature/Terminal/MuseumMapScreenTest.php]
owner: gabriel-claude-2
claimed_at: 2026-12-04 04:34
done_at: 2026-12-04 04:36
---

## Contexte
Troisième écran du parcours, et le plus « panache » en statique.

## À faire
- `MuseumMapScreen` : les 41 années groupées par ère (couleur d'ère), `année  titre` tronqué proprement, marqueur réel/présent/imaginé, légende, commande pour aller à une salle.

## Fini quand
- [ ] Écran valide (≤ 80 col) ; sortie collée dans le journal.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
- 2026-12-04 04:34 — prise par gabriel-claude-2
- 2026-12-04 04:36 — terminée par gabriel-claude-2 (HEAD 15e1370) — MuseumMapScreen : 41 salles par époque (bandeau couleur d'ère), ● réel / ◆ présent / ○ imaginé, ▸ arrivée 2026, titre rogné par Canvas::pad, ♥ votes alignés à droite, légende + commandes curl. 3 tests (41 lignes, votes, ≤ 80 col en couleur). Extrait (nocolor) :
 ÉPOQUE 3 · La ville qui cultive · 2026–2035
▸ 2026 ◆ Le Prompt
  2027 ○ Le traducteur universel d'oreille
  2028 ○ Les enzymes mangeuses de plastique
  2029 ○ Le béton qui respire

────────────────────────────────────────────────────────────────────────────────
Légende
