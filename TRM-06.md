---
id: TRM-06
title: Panache terminal : voyage animé, glitch 2046, Kairo en ASCII
status: done
priority: P1
track: TRM
assignee: agent
deps: [TRM-03, CNT-05]
files: [app/Terminal/Screens/TravelScreen.php, app/Terminal/Screens/MascotScreen.php, app/Terminal/Effects, tests/Feature/Terminal/PanacheTest.php]
owner: mateo-antigravity-1
claimed_at: 2026-12-04 04:56
done_at: 2026-12-04 05:02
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
- 2026-12-04 05:02 — terminée par mateo-antigravity-1 (HEAD cce3d59) — TravelScreen (/voyage/{year}, animation streamée 4 frames ~0.5s + salle finale), TextGlitch (corruption progressive 2042+, bandeau prise de contrôle 2046), MascotScreen (/mascotte?annee=, Kairo en ASCII selon malice). PanacheTest + composer ci:check verts (89 tests). Note : App\Terminal\Commands absent sur master (TRM-02 en cours).
