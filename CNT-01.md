---
id: CNT-01
title: Fiches objets époque 1 (2006–2015, salon pop)
status: done
priority: P1
track: CNT
assignee: agent
deps: []
files: [resources/content/exhibits/era-1]
owner: mateo-antigravity-1
claimed_at: 2026-12-04 04:36
done_at: 2026-12-04 04:39
---

## Contexte
Le contenu est l'âme du musée. Une fiche JSON par année, lue par le web ET par curl.

## À faire
- `resources/content/exhibits/era-1/2006.json` … `2015.json` : 10 fiches au schéma SPEC.md §9.2, objets de SPEC.md §5 (tu peux remplacer un objet par un meilleur en mettant §5 à jour).
- Ton : accessible à tous (du collège aux grands-parents), phrases courtes, aucun jargon non expliqué, texte reformulé (jamais copié).
- `mascot.comment` écrit au niveau de malice de l'année (SPEC.md §4 et §6) ; `mascot.bluff` = fausse affirmation plausible (réserve pour un futur jeu, casino en pause).
- `ascii` : petite illustration ≤ 40 colonnes × 10 lignes pour la version curl.
- `emoji` : visuel provisoire du podium (design.md §3.3) ; `image_alt` décrit l'illustration attendue (ART-01 s'en sert).
- Objets réels : faits vérifiés (dates, noms, chiffres), au moins une source fiable dans `sources`.

## Fini quand
- [ ] `php artisan museum:check-content` (si FND-01 est fini) ne signale rien pour ces années ; sinon chaque fichier est un JSON valide.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
- 2026-12-04 04:36 — prise par mateo-antigravity-1
- 2026-12-04 04:39 — terminée par mateo-antigravity-1 (HEAD a30e30c) — 10 fiches JSON réelles créées pour 2006-2015 dans resources/content/exhibits/era-1/ conformes à SPEC.md §9.2 (malice 0, sources fiables, ASCII <=40x10). museum:check-content 0 erreur pour era-1, composer ci:check vert.
