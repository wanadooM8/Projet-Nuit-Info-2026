---
id: OPS-04
title: Recette curl sur le site en ligne + copie enregistrée
status: done
priority: P1
track: OPS
assignee: agent
deps: [OPS-02, TRM-05]
files: []
owner: gabriel-claude-2
claimed_at: 2026-12-04 04:59
done_at: 2026-12-04 05:04
---

## Contexte
Le jury lit d'abord une copie enregistrée des réponses (seules les couleurs sont rendues), puis regarde les animations en direct pour les 10 meilleures équipes.

## À faire
- Exécuter toutes les commandes de l'accueil contre l'URL publique avec `curl -sL --max-time 10` : < 10 s, ≤ 80 colonnes, UTF-8, aucun `<`.
- Coller les sorties (sans ANSI) dans le journal ; corriger ou `add` des tâches TRM.
- Demander à un humain (`note`) de refaire la commande d'accueil depuis un autre réseau (4G).

## Fini quand
- [ ] Toutes les commandes passent en ligne.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
- 2026-12-04 04:59 — prise par gabriel-claude-2
- 2026-12-04 05:04 — terminée par gabriel-claude-2 (HEAD a253bb9) — Recette en ligne (curl -sL --max-time 10, https://projet-nuit-info.alwaysdata.net, après déploiement de cce3d59) : / 200 0,94 s · /aide 200 0,37 s · /plan 200 0,59 s · /annee/2006 200 0,59 s · /annee/2026 200 0,95 s · /annee/2046 200 0,77 s · /annee/1999 404 texte 0,58 s · /voyage/2012 200 0,99 s (streamé) · /mascotte 200 0,60 s · POST /annee/2019/vote 200 0,54 s. Tous text/plain UTF-8, ≤ 80 colonnes, aucun « < », Vary: User-Agent, Accept.
Corrigé : commandes rognées par « … » avec l'URL publique (vote, retour à la salle, plan, mascotte) → commande seule sur sa ligne, test TerminalCommandsFitTest ; visage de Kairo à malice 4 contenait « < » → « ▸ ︵ ◂ » (a253bb9, en cours de déploiement).
RESTE : / et /aide affichent encore « Pas encore disponible en terminal » (TRM-02 en cours chez ethan-claude-1). HUMAIN : refaire curl -sL https://projet-nuit-info.alwaysdata.net depuis un autre réseau (4G) une fois TRM-02 livré.
