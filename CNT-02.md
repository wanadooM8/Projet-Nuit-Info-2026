---
id: CNT-02
title: Fiches objets époque 2 (2016–2025, galerie bois)
status: done
priority: P1
track: CNT
assignee: agent
deps: []
files: [resources/content/exhibits/era-2]
owner: gabriel-claude-2
claimed_at: 2026-12-04 04:36
done_at: 2026-12-04 04:39
---

## Contexte
Le contenu est l'âme du musée. Une fiche JSON par année, lue par le web ET par curl.

## À faire
- `resources/content/exhibits/era-2/2016.json` … `2025.json` : 10 fiches au schéma SPEC.md §9.2, objets de SPEC.md §5 (tu peux remplacer un objet par un meilleur en mettant §5 à jour).
- Ton : accessible à tous (du collège aux grands-parents), phrases courtes, aucun jargon non expliqué, texte reformulé (jamais copié).
- `mascot.comment` écrit au niveau de malice de l'année (SPEC.md §4 et §6) ; `mascot.bluff` = fausse affirmation plausible (réserve pour un futur jeu, casino en pause).
- `ascii` : petite illustration ≤ 40 colonnes × 10 lignes pour la version curl.
- `emoji` : visuel provisoire du podium (design.md §3.3) ; `image_alt` décrit l'illustration attendue (ART-02 s'en sert).
- Objets réels : faits vérifiés (dates, noms, chiffres), au moins une source fiable dans `sources`.
- Choisir l'objet de 2025 (réel, vérifié) et mettre SPEC.md §5 à jour.

## Fini quand
- [ ] `php artisan museum:check-content` (si FND-01 est fini) ne signale rien pour ces années ; sinon chaque fichier est un JSON valide.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
- 2026-12-04 04:36 — prise par gabriel-claude-2
- 2026-12-04 04:39 — terminée par gabriel-claude-2 (HEAD 25027ab) — 10 fiches era-2 (2016 AlphaGo … 2025 traité sur la haute mer BBNJ, 60 ratifications sept. 2025, en vigueur 17/01/2026), museum:check-content OK pour 2016–2025, SPEC § 5 et § 10 mis à jour. Ton malice 1 (taquin) dans mascot.comment, bluff plausible. Sources : certaines URL sont des pages d'accueil d'organismes (ses.com, inserm.fr, cea.fr, culture.gouv.fr) → à préciser par CNT-07. Bug vu : ascii écrasé dans curl (tâche TRM ajoutée).
