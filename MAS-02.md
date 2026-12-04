---
id: MAS-02
title: Mascotte : moteur de contexte (quand parler, quoi dire)
status: done
priority: P0
track: MAS
assignee: agent
deps: [FND-02]
files: [resources/js/features/mascot/engine.ts, resources/js/features/mascot/use-mascot-engine.ts]
owner: ethan-claude-1
claimed_at: 2026-12-04 03:40
done_at: 2026-12-04 03:49
---

## Contexte
Défi CESI : réagir à au moins 3 situations réelles. Répliques : `resources/content/mascot/lines.json` (CNT-05, format SPEC.md §9.6 — utiliser quelques répliques de test si le fichier n'existe pas encore).

## À faire
- `engine.ts` (logique pure) + hook `useMascotEngine` (monté par le composant de MAS-01, ou par le layout via le placeholder).
- S'abonne au bus (SPEC.md §9.5) : arrivée dans une salle, changement d'époque, saut via le menu, objet ouvert, erreurs, succès ; détecte l'inactivité (30 s / 90 s) et émet `user:idle`.
- Erreurs globales : écouter les événements Inertia `httpException` / `networkError` ⇒ `app:error`.
- Choisit une réplique selon contexte + niveau de malice (eras.json) ; remplace les variables ; évite de répéter la dernière.
- Respecte les réglages : cooldown selon fréquence (bavarde ~10 s … discrète ~60 s), muette = rien, mode Clippy = à chaque événement.

## Fini quand
- [ ] Au moins 3 situations déclenchent une réplique adaptée.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
- 2026-12-04 03:40 — prise par ethan-claude-1
- 2026-12-04 03:49 — terminée par ethan-claude-1 (HEAD 5cd5c17) — engine.ts + use-mascot-engine.ts crees, alignes sur le store MAS-01 (verbosity 0-3, clippy, stockage kairo:settings). TypeScript OK, build Vite OK. Commite sur master: 5cd5c17
