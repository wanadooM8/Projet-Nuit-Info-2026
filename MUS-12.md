---
id: MUS-12
title: Intro « le prompt de l'IA obscure »
status: todo
priority: P1
track: MUS
assignee: agent
deps: [FND-02]
files: [resources/js/components/intro]
owner:
claimed_at:
done_at:
---

## Contexte
La scène d'ouverture du sujet (DESIGN.md §1) : on tape n'importe quoi dans le prompt d'une IA obscure et on est projeté dans le futur.

## À faire
- Remplacer le placeholder `@/components/intro` : à la première visite de `/`, écran façon prompt (« Tapez n'importe quoi… ») ⇒ glitch ⇒ arrivée dans le couloir en 2026.
- Sautable (bouton + Échap), une seule fois (localStorage), lien « revoir l'intro » dans /aide.
- Le texte tapé est mémorisé (`{prompt}` pour la mascotte, DESIGN.md §9.6).
- Reduced-motion : transition sobre.

## Fini quand
- [ ] Intro jouable et sautable au clavier.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
