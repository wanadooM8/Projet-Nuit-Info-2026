---
id: TRM-06
title: Panache terminal : voyage animé, glitch 2046, Kairo en ASCII
status: in_progress
priority: P1
track: TRM
assignee: agent
deps: [TRM-03, CNT-05]
files: [app/Terminal/Screens/TravelScreen.php, app/Terminal/Screens/MascotScreen.php, app/Terminal/Effects, tests/Feature/Terminal/PanacheTest.php]
owner: mateo-antigravity-1
claimed_at: 2026-12-04 04:56
done_at:
---

## Contexte
Palier « panache » (6 points). Le jury lit d'abord une copie enregistrée (seules les couleurs sont rendues) ⇒ l'écran final fixe doit être beau même sans l'animation.

## À faire
- Route `travel` (`/voyage/{year}`) : animation streamée (frames ANSI, < 8 s au total, `flush`) puis la salle ; côté web la route redirige déjà vers `/annee/{year}`.
- Corruption progressive du texte selon la malice (2042+ caractères glitchés, 2046 : l'IA « prend le terminal »), toujours lisible.
- `MascotScreen` (route `mascot`) : Kairo se présente en ASCII, humeur selon `?annee=`.
- Ajouter ces commandes à `App\Terminal\Commands`.

## Fini quand
- [ ] Animation < 10 s mesurée avec `time curl …` ; écran final valide.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
- 2026-12-04 04:56 — prise par mateo-antigravity-1
