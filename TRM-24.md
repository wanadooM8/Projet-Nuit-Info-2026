---
id: TRM-24
title: Live 2/8 : la salle à onglets et les transitions entre années
status: done
priority: P1
track: TRM
assignee: agent
deps: [TRM-23, TRM-13, TRM-14]
files: [app/Http/Controllers/Live/YearController.php, app/Terminal/Live/Screens/YearFrame.php, app/Terminal/Live/Transition.php, tests/Feature/Live/LiveYearTest.php]
owner: gabriel-claude-curl-3
claimed_at: 2026-12-04 07:02
done_at: 2026-12-04 07:08
---

## Contexte
Spec : docs/superpowers/specs/2026-12-04-curl-live-design.md (à lire en entier ; règles terminal de TRM-11 valables hors /live).
§ 6 (live.year) : onglets objet/histoire/kairo/savoir (1-4 et ↑↓), ← → années, défilement j/k, transition ≤ 3 s avec glitch selon la malice, aucune animation en calme. Réutilise Podium, Kairo, Band (Curl joli). 2046 : affichage simple (la finale, c'est TRM-28).

## Fini quand
- [ ] Les 41 salles se parcourent au clavier en 80×24 et 120×40 sans débordement.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-04 06:05 — créée par ethan-claude-1
- 2026-12-04 07:02 — prise par gabriel-claude-curl-3
- 2026-12-04 07:08 — terminée par gabriel-claude-curl-3 (HEAD 3052c1f) — 3052c1f. GET /live/annee/{year}/{onglet?} (live.year, SPEC § 9.3 à jour, conflit routes/SPEC avec TRM-25 résolu : les deux routes gardées). YearFrame : onglets objet (Podium d'époque + plaque BigDigits/titre/phrase/♥ votes via Columns), histoire (titre, résumé, corps), kairo (Kairo::says grand, réplique de la fiche), savoir (le saviez-vous, qui, où, sources) ; ligne d'onglets avec l'onglet courant en bandeau d'époque. Touches : ← → années (l'onglet suit), j/k défilement (?ligne=, « … suite : j » ; 2018/2020/2022/2023 histoire défilent en 80×24), ? aide, q, ↑↓ et 1–4 onglets ; v n'apparaît qu'une fois live.vote créée (TRM-26), m pointe vers /live/plan/{year} (live.map existe). Ordre de la barre : années, défilement, plan, aide, quitter, puis onglets (en 80 colonnes la barre est rognée à droite sur les chiffres, déjà visibles sur la ligne des onglets). Transition (X-Musee-Touche left/right) : 4 images ≈ 0,7 s, rideau ▓ aux couleurs de l'époque (alert + TextGlitch dès malice 4), compteur d'années BigDigits, parasites ░▒▓· dès malice 2 ; rien en X-Musee-Calme. X-Musee-Input seulement si live.command existe (TRM-27). 2046 : salle simple. LiveYearTest : 41 salles × 4 onglets en 80×24 et 120×40 (images exactes), touches, défilement, transition/calme, 204, 404 live. Non testé : la boucle réelle curl /go | sh dans un vrai TTY (pas de TTY ici).
