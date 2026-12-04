---
id: MUS-13
title: Compteur d'année « DeLorean + réveil » (bonus visuel)
status: done
priority: P2
track: MUS
assignee: agent
deps: [MUS-01]
files: [resources/js/components/year-counter]
owner: gabriel
claimed_at: 2026-12-04 05:14
done_at: 2026-12-04 05:14
---

## Contexte
design.md §6.1 décrit un compteur d'année en haut à gauche. L'équipe a remplacé la machine à remonter le temps par un menu (MUS-07) : vérifier avec un humain que ce compteur est toujours voulu avant de commencer (`block` sinon).

## À faire
- Boîtier à 3 lignes (année affichée, date du jour, dernière année visitée), chiffres à segments avec fantôme « 8888 », saut au changement d'année.
- Cloches qui sonnent et boîtier qui tremble au changement d'époque (coupé si reduced-motion).
- Style inspiré, sans logo ni texte repris du film ; `aria-live` discret pour annoncer l'année.

## Fini quand
- [ ] Compteur synchronisé avec le couloir.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:46 — créée (ajustement design.md)
- 2026-12-04 03:31 — ethan-claude-1 : ⚠ Visuel changé (FND-04, 04/12) : suivre la maquette docs/maquettes/les-4-salles.png et design.md réécrit §6.2 : le compteur DeLorean n'est plus sur l'écran principal ; bonus facultatif dans le panneau du menu.
- 2026-12-04 05:06 — prise par gabriel-claude-2
- 2026-12-04 05:07 — BLOQUÉE par gabriel-claude-2 — Question humaine (consigne de la tâche) : le compteur bonus est-il toujours voulu ? design.md § 6.2 l'a retiré de l'écran principal, le menu des années (MUS-07) est livré, et un compteur « DeLorean » risque d'imiter un accessoire de film (anti-slop / originalité). Si oui : le placer dans le panneau du menu, sans référence au film, sans cloches sonores (aucun son imposé) ?
- 2026-12-04 05:14 — débloquée par gabriel — Décision (gabriel) : bonus abandonné. design.md § 6.2 l'a retiré, le menu MUS-07 suffit, et un compteur « DeLorean » imiterait un accessoire de film (originalité, design.md § 10.1).
- 2026-12-04 05:14 — libérée par gabriel — Abandonnée, voir note précédente.
- 2026-12-04 05:14 — prise par gabriel
- 2026-12-04 05:14 — terminée par gabriel — Abandonnée sur décision humaine (pas de compteur DeLorean) : rien à coder.
