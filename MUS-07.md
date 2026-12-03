---
id: MUS-07
title: Ascenseur temporel : menu de choix de l'année
status: todo
priority: P1
track: MUS
assignee: agent
deps: [FND-02]
files: [resources/js/components/time-elevator]
owner:
claimed_at:
done_at:
---

## Contexte
Concept ORIGINAL (DESIGN.md §7) : ni DeLorean ni cabine de Doctor Who (droits d'auteur).

## À faire
- Remplacer le placeholder `@/components/time-elevator` : bouton fixe « Ascenseur temporel » ⇒ dialog accessible (focus piégé, Échap, retour du focus).
- Panneau de boutons groupés par ère, compteur mécanique façon odomètre, voyant de l'ère.
- Choix ⇒ navigation vers `/annee/{year}`, émet `museum:travel`, animation de portes (réduite si reduced-motion).
- Bouton « destination au hasard » (clin d'œil casino).
- Raccourci `T` hors champ de saisie, désactivable (DESIGN.md §9.7).

## Fini quand
- [ ] On voyage vers n'importe quelle année au clavier seul.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
