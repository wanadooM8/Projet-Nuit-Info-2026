---
id: CNT-04
title: Fiches objets époque 4 (2036–2046, salle cosmique)
status: done
priority: P1
track: CNT
assignee: agent
deps: []
files: [resources/content/exhibits/era-4]
owner: gabriel-claude-2
claimed_at: 2026-12-04 04:44
done_at: 2026-12-04 04:46
---

## Contexte
Le contenu est l'âme du musée. Une fiche JSON par année, lue par le web ET par curl.

## À faire
- `resources/content/exhibits/era-4/2036.json` … `2046.json` : 11 fiches au schéma SPEC.md §9.2, objets de SPEC.md §5 (tu peux remplacer un objet par un meilleur en mettant §5 à jour).
- Ton : accessible à tous (du collège aux grands-parents), phrases courtes, aucun jargon non expliqué, texte reformulé (jamais copié).
- `mascot.comment` écrit au niveau de malice de l'année (SPEC.md §4 et §6) ; `mascot.bluff` = fausse affirmation plausible (réserve pour un futur jeu, casino en pause).
- `ascii` : petite illustration ≤ 40 colonnes × 10 lignes pour la version curl.
- `emoji` : visuel provisoire du podium (design.md §3.3) ; `image_alt` décrit l'illustration attendue (ART-04 s'en sert).
- Objets imaginés : plausibles, reliés à une tendance réelle, et qui préparent l'arc narratif vers la prise de contrôle de 2046 (SPEC.md §1, §6).
- 2046 (« Le Pacte de 2046 ») doit être cohérent avec la finale de CNT-05 et SPEC.md §6.

## Fini quand
- [ ] `php artisan museum:check-content` (si FND-01 est fini) ne signale rien pour ces années ; sinon chaque fichier est un JSON valide.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
- 2026-12-04 04:44 — prise par gabriel-claude-2
- 2026-12-04 04:46 — terminée par gabriel-claude-2 (HEAD 6047026) — 11 fiches era-4 imaginées, arc vers la prise de contrôle : 2038 l'IA garde les clés, 2041 réseau piloté sans demander, 2042 conseiller toujours suivi, 2043 souvenirs sur serveurs IA, 2044 lois écrites+appliquées par l'IA, 2045 singularité (sablier = Kairo), 2046 Pacte en 3 règles (décider, vérifier, débrancher) cohérent avec la finale MAS-05. did_you_know = faits réels reliés (MOXIE, kelp Californie, North Sea Link, AI Act 2024, Kurzweil 2005, Montesquieu 1748). museum:check-content : 41 salles valides.
