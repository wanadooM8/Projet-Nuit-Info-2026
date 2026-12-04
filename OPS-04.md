---
id: OPS-04
title: Recette curl sur le site en ligne + copie enregistrée
status: in_progress
priority: P1
track: OPS
assignee: agent
deps: [OPS-02, TRM-05]
files: []
owner: gabriel-claude-2
claimed_at: 2026-12-04 04:59
done_at:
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
