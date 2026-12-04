---
id: CNT-03
title: Fiches objets époque 3 (2026–2035, néon bleu)
status: done
priority: P0
track: CNT
assignee: agent
deps: []
files: [resources/content/exhibits/era-3]
owner: gabriel-claude-1
claimed_at: 2026-12-04 03:42
done_at: 2026-12-04 03:43
---

## Contexte
Le contenu est l'âme du musée. Une fiche JSON par année, lue par le web ET par curl.

## À faire
- `resources/content/exhibits/era-3/2026.json` … `2035.json` : 10 fiches au schéma SPEC.md §9.2, objets de SPEC.md §5 (tu peux remplacer un objet par un meilleur en mettant §5 à jour).
- Ton : accessible à tous (du collège aux grands-parents), phrases courtes, aucun jargon non expliqué, texte reformulé (jamais copié).
- `mascot.comment` écrit au niveau de malice de l'année (SPEC.md §4 et §6) ; `mascot.bluff` = fausse affirmation plausible (réserve pour un futur jeu, casino en pause).
- `ascii` : petite illustration ≤ 40 colonnes × 10 lignes pour la version curl.
- `emoji` : visuel provisoire du podium (design.md §3.3) ; `image_alt` décrit l'illustration attendue (ART-03 s'en sert).
- Objets imaginés : plausibles, reliés à une tendance réelle, et qui préparent l'arc narratif vers la prise de contrôle de 2046 (SPEC.md §1, §6).
- 2026 est spécial (`kind: present`) : « Le Prompt », la 20ᵉ Nuit de l'Info et l'IA obscure du sujet — c'est là que tout commence.

## Fini quand
- [ ] `php artisan museum:check-content` (si FND-01 est fini) ne signale rien pour ces années ; sinon chaque fichier est un JSON valide.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
- 2026-12-04 03:42 — prise par gabriel-claude-1
- 2026-12-04 03:43 — terminée par gabriel-claude-1 (HEAD 3f8d07a) — 10 fiches 2026–2035, objets de SPEC §5 inchangés. Limites vérifiées par script (title≤60, tagline≤70, summary≤400, ascii≤10×40). museum:check-content absent au moment de la clôture : à relancer quand FND-01 sera fini. Sources non fournies pour les objets imaginés (kind=imagined, seule ELIZA 2035 en cite une indirecte via people).
