---
id: GRN-01
title: GreenSkill : skill « greenskill-analyser » (défi Salvia)
status: done
priority: P2
track: GRN
assignee: agent
deps: []
files: [.claude/skills/greenskill-analyser, .agents/skills/greenskill-analyser]
owner: gabriel-claude-2
claimed_at: 2026-12-04 05:04
done_at: 2026-12-04 05:06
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
- 2026-12-04 05:06 — terminée par gabriel-claude-2 (HEAD b99231d) — Skill .claude/skills/greenskill-analyser (copie identique .agents/skills/) : SKILL.md (déclencheurs « réduis la consommation de … », /greenskill-analyser ; déroulé périmètre → détection grep + vérification du code → rapport [ÉLEVÉ/MOYEN/FAIBLE] fichier:ligne, pourquoi, gain estimé → correctifs avec accord → vérifs → bilan) + rules/ php-laravel (P1–P5), react-ts (R1–R6), css-assets (C1–C6), network (N1–N4), chacune détection / pourquoi / correctif avant-après.
Test sur resources/js (rapport, rien corrigé) : [MOYEN] mascot/index.tsx:16, finale/index.tsx:8, help.ts:18 importent lines.json (30 Ko) dans le bundle chargé sur toutes les pages (app.js 421 Ko non compressé) → import() dynamique ; [MOYEN] animations infinies corridor.css:136 (rotation de l'objet), mascot-art.css:6/11 (flottement, clignement) → OK sous reduced-motion mais repaint continu, à arrêter onglet caché ; [FAIBLE] will-change corridor.css:35 et backdrop.css:26 justifiés (calques animés). OK : rAF du couloir arrêté au repos et onglet caché, aucun setInterval, aucun polling, listeners passifs. Suite : GRN-02.
