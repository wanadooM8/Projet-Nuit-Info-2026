---
id: TRM-28
title: Live 6/8 : 2046, prise de contrôle (faux kernel panic) et finale en 3 questions
status: in_progress
priority: P1
track: TRM
assignee: agent
deps: [TRM-24]
files: [app/Http/Controllers/Live/FinaleController.php, app/Http/Controllers/Live/YearController.php, app/Terminal/Live/Screens/FinaleFrame.php, app/Museum/FinaleAnswers.php, tests/Feature/Live/LiveFinaleTest.php]
owner: gabriel-claude-curl-1
claimed_at: 2026-12-04 07:13
done_at:
---

## Contexte
Spec : docs/superpowers/specs/2026-12-04-curl-live-design.md (à lire en entier ; règles terminal de TRM-11 valables hors /live).
§ 8 (live) : glitch, déformation, kernel panic, un seul bip BEL, écran noir, Kairo en grand, puis questions (: répondre, i indice, s passer), Pacte, enter = retour en 2026. Réponses = finale.questions de lines.json, tolérance de answers.ts portée en PHP (FinaleAnswers). État en session ; plantage une fois par session ; calme = ni animation ni bip ; ≤ 3 flashs/s.

## Fini quand
- [ ] Finale jouable de bout en bout, sautable à tout moment ; tests juste / faux / indice / passer / reprise.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-04 06:05 — créée par ethan-claude-1
- 2026-12-04 07:13 — prise par gabriel-claude-curl-1
