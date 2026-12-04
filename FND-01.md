---
id: FND-01
title: Contrat de contenu : eras.json + ExhibitRepository + museum:check-content
status: in_progress
priority: P0
track: FND
assignee: agent
deps: []
files: [app/Museum, app/Console/Commands, resources/content/eras.json, tests/Unit/Museum, tests/Feature/Museum/CheckContentCommandTest.php, tests/Fixtures]
owner: mateo-antigravity-1
claimed_at: 2026-12-04 03:25
done_at:
---

## Contexte
Toutes les vues (web Inertia ET terminal curl) lisent le contenu via ce repository : c'est ce qui sépare les données de l'affichage (exigence du défi curl). Schémas : SPEC.md §4, §9.1, §9.2.

## À faire
- `resources/content/eras.json` : les 4 ères (id, nom, années, slug) + table `malice` (année → niveau 0–5, SPEC.md §4).
- DTO readonly `App\Museum\Era`, `App\Museum\Exhibit` ; `App\Museum\ExhibitRepository` (singleton) : `all()`, `find(int $year)`, `forEra(int $era)`, `previous()/next(int $year)`, `eraFor(int $year)`, `maliceFor(int $year)`. Lit `resources/content/exhibits/era-*/{year}.json`, mémoïse.
- Année sans fichier ⇒ `Exhibit` placeholder « Salle en travaux » : le musée doit tourner pendant que CNT-01…04 écrivent le contenu.
- Commande `php artisan museum:check-content` : années manquantes, champs obligatoires, longueurs (SPEC.md §9.2), sources si `kind = real`, JSON invalide.
- Tests avec des fixtures dans `tests/Fixtures/exhibits` (ne PAS écrire le vrai contenu : c'est CNT-01…04).

## Fini quand
- [ ] Repository + commande + tests verts.
- [ ] SPEC.md §9 à jour si l'API diffère.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
- 2026-12-04 03:25 — prise par mateo-antigravity-1
