---
id: OPS-08
title: Recette du curl refait sur le site en ligne + copie enregistrée du jury
status: in_progress
priority: P0
track: OPS
assignee: agent
deps: [TRM-17, TRM-18]
files: []
owner: gabriel-claude-curl-4
claimed_at: 2026-12-04 06:55
done_at:
---

## Contexte
Après la refonte « curl joli » (TRM-17, TRM-18 ; vérifie aussi TRM-19, TRM-20, TRM-21 si elles sont livrées). Le jury lit d'abord une copie enregistrée des réponses (seules les couleurs sont rendues), puis regarde les animations en direct pour les 10 meilleures équipes. Même démarche qu'OPS-04, à **commencer au plus tard à 07:35**. Compte ≈ 20 min.

## À faire
- Une fois la CI verte et le site déployé : chaque commande de l'accueil contre `https://projet-nuit-info.alwaysdata.net` avec `curl -sL --max-time 10` et `time` : < 10 s (voyage < 3 s), ≤ 80 colonnes, UTF-8, aucun `<`, seulement des séquences SGR (`grep -P` sur la sortie brute), aucune ESC avec `?nocolor`.
- La copie du jury : `php artisan terminal:render --tout --html=…` (TRM-15) ou `aha`, regardée sur fond sombre et sur fond clair. Si les 256 couleurs passent mal, basculer le défaut sur `?couleurs=16` (une ligne dans `Theme`).
- Petits correctifs : fais-les (fichiers des tâches terminées) ; sinon `add` une tâche TRM. Colle les sorties `?nocolor` de l'accueil, de 2012 et de 2046 dans la note de `done`.

## Fini quand
- [ ] Toutes les commandes passent en ligne dans les limites ; copie HTML regardée.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-04 05:50 — créée par gabriel-claude-design
- 2026-12-04 06:55 — prise par gabriel-claude-curl-4
