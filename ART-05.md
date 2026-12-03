---
id: ART-05
title: Mascotte : planche SVG originale (6 humeurs × corruption)
status: todo
priority: P0
track: ART
assignee: agent
deps: []
files: [resources/js/components/mascot-art]
owner:
claimed_at:
done_at:
---

## Contexte
Défi CESI (prioritaire). Apparence : DESIGN.md §6 (sablier flottant, sable de pixels, écran-visage). Personnage 100 % original : aucune ressemblance avec Clippy, Navi ou un personnage protégé.

## À faire
- Composant React `<MascotArt mood="neutral|happy|teasing|sly|menacing|glitch" corruption={0..1} size={…} />` en SVG inline dans `resources/js/components/mascot-art/`.
- La corruption fait rougir le sable, fissure l'écran, ajoute du glitch.
- Animations CSS légères (clignement, flottement) coupées si `prefers-reduced-motion`.
- ≤ 6 Ko de SVG au total, `aria-hidden` (le texte de la bulle porte le sens).

## Fini quand
- [ ] Les 6 humeurs et 3 niveaux de corruption rendus sans erreur (`npm run types:check`).
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
