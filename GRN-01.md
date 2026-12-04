---
id: GRN-01
title: GreenSkill : skill « greenskill-analyser » (défi Salvia)
status: in_progress
priority: P2
track: GRN
assignee: agent
deps: []
files: [.claude/skills/greenskill-analyser, .agents/skills/greenskill-analyser]
owner: gabriel-claude-2
claimed_at: 2026-12-04 05:04
done_at:
---

## Contexte
Livrable : un skill Claude qui détecte ET corrige les structures de code sur-consommatrices (mémoire, CPU, E/S, réseau) de NOTRE projet. Déclencheurs : « réduis la consommation de … » et `/greenskill-analyser`. Aucune dépendance : peut être pris à tout moment.

## À faire
- `.claude/skills/greenskill-analyser/SKILL.md` (frontmatter `name`, `description` avec les déclencheurs) + `rules/` par domaine.
- PHP/Laravel : N+1, requêtes ou appels HTTP en boucle, fichiers relus sans cache, collections chargées en entier, sessions écrites inutilement.
- React/TS : re-renders, listeners de scroll non passifs, rAF jamais arrêté, timers non nettoyés, gros JSON en props.
- CSS/animations : propriétés qui déclenchent layout/paint, `will-change` abusif, animations infinies ; assets : SVG non optimisés, polices, images ; réseau : polling, absence de cache HTTP.
- Pour chaque règle : détection (grep/heuristique), pourquoi ça consomme, correctif avant/après.
- Format de rapport : sévérité / fichier:ligne / gain estimé, puis correctifs appliqués avec accord.
- Copie identique dans `.agents/skills/greenskill-analyser/` (Antigravity).

## Fini quand
- [ ] Le skill se déclenche sur « réduis la consommation de resources/js » et produit un rapport.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
- 2026-12-04 05:04 — prise par gabriel-claude-2
