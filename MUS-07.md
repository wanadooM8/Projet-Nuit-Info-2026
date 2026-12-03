---
id: MUS-07
title: Menu des années (menu classique, style anime)
status: todo
priority: P1
track: MUS
assignee: agent
deps: [FND-02]
files: [resources/js/components/year-menu]
owner: 
claimed_at:
done_at:
---

## Contexte
Décision d'équipe : un menu classique plutôt qu'une machine à remonter le temps (SPEC.md §7). Style : design.md §6.2.

## À faire
- Remplacer le placeholder `@/components/year-menu` : menu à gauche, fond crème, bordures épaisses, ombres dures, boutons légèrement inclinés.
- Un bouton par époque (couleur différente) qui déplie la grille de ses années ; année courante en rose.
- Choix ⇒ défilement rapide animé vers l'année (navigation `/annee/{year}` si hors couloir), émet `museum:travel`.
- Mobile : menu caché derrière ☰.
- Accessible : vrais `<button>`, `aria-expanded`, navigation au clavier, `M` pour ouvrir (SPEC.md §9.7), Échap pour fermer, focus visible.

## Fini quand
- [ ] On saute vers n'importe quelle année au clavier seul et au doigt.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
