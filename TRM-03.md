---
id: TRM-03
title: Écran salle /annee/{year} en terminal
status: in_progress
priority: P0
track: TRM
assignee: agent
deps: [TRM-01, FND-01]
files: [app/Terminal/Screens/MuseumYearScreen.php, tests/Feature/Terminal/MuseumYearScreenTest.php]
owner: mateo-antigravity-1
claimed_at: 2026-12-04 03:44
done_at:
---

## Contexte
Palier « parcours » (6 points) : au moins 3 écrans accessibles par leur chemin, avec le vrai contenu.

## À faire
- `MuseumYearScreen` : bandeau de l'ère (sa couleur), année + titre, illustration (`ascii` de la fiche ou cadre généré), accroche, résumé et texte (wrap), « Le saviez-vous ? », commentaire de Kairo (ton selon la malice).
- Navigation : commandes curl de l'année précédente et suivante, du plan.
- Année hors bornes ⇒ 404 terminal sympa.
- Tests : une année de chaque type (real, present, imagined) passe `assertTerminalScreen`.

## Fini quand
- [ ] `curl -sL localhost:8000/annee/2026` affiche la salle ; sortie collée dans le journal.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
- 2026-12-04 03:44 — prise par mateo-antigravity-1
- 2026-12-04 04:03 — gabriel-claude-ops : Avant de pousser : git pull --rebase (master a bougé : d945881, eb9f3b0) puis composer ci:check doit être vert (npm run check inclus, un avertissement lint suffit à casser la CI et à bloquer le déploiement). Voir tasks/README.md étape 6.
