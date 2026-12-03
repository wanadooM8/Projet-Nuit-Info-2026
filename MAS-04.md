---
id: MAS-04
title: Mascotte réellement utile (≥ 3 aides concrètes)
status: todo
priority: P1
track: MAS
assignee: agent
deps: [MAS-02, MUS-01]
files: [resources/js/features/mascot/help.ts]
owner:
claimed_at:
done_at:
---

## Contexte
Critère CESI « aide réellement utile » : au moins une intervention apporte un gain concret.

## À faire
- 1ʳᵉ visite : explique ← → et l'ascenseur ; après 3 salles : propose l'ascenseur ; inactivité : propose une salle jamais visitée (suivi localStorage) ; erreur (404, jetons insuffisants, réseau) : explique et propose l'action qui corrige.
- Chaque aide porte une action cliquable dans la bulle (bouton).
- Lister dans la note du `done` toutes les situations gérées (pour le rendu du défi).

## Fini quand
- [ ] Les aides se déclenchent et leurs boutons fonctionnent au clavier.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
