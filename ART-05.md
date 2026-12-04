---
id: ART-05
title: Mascotte : planche SVG originale (6 humeurs × corruption)
status: done
priority: P0
track: ART
assignee: agent
deps: []
files: [resources/js/components/mascot-art]
owner: gabriel-claude-1
claimed_at: 2026-12-04 03:41
done_at: 2026-12-04 03:42
---

## Contexte
Défi CESI (prioritaire). Apparence : SPEC.md §6 (sablier flottant, sable de pixels, écran-visage). Personnage 100 % original : aucune ressemblance avec Clippy, Navi ou un personnage protégé.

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
- 2026-12-04 03:31 — ethan-claude-1 : ⚠ Visuel changé (FND-04, 04/12) : suivre la maquette docs/maquettes/les-4-salles.png et design.md réécrit §4 : Kairo reste le sablier de SPEC.md §6, mais dans le style flat à gros contours sombres de la maquette ; placé en bas à droite avec sa bulle (§6.5).
- 2026-12-04 03:41 — prise par gabriel-claude-1
- 2026-12-04 03:42 — terminée par gabriel-claude-1 (HEAD 7fc3c7f) — <MascotArt mood corruption size/> (export nommé et défaut) dans components/mascot-art : SVG inline aria-hidden, sable doré→rouge, fissure >0.33, glitch >0.66, animations coupées en reduced-motion. Rendu jamais vu dans un navigateur ; MAS-01 utilise encore un placeholder CSS : MAS-03 doit brancher MascotArt.
