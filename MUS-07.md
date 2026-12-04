---
id: MUS-07
title: Menu des années (menu classique, style anime)
status: done
priority: P1
track: MUS
assignee: agent
deps: [FND-02]
files: [resources/js/components/year-menu]
owner: gabriel-claude-2
claimed_at: 2026-12-04 04:39
done_at: 2026-12-04 04:42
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
- 2026-12-04 03:31 — ethan-claude-1 : ⚠ Visuel changé (FND-04, 04/12) : suivre la maquette docs/maquettes/les-4-salles.png et design.md réécrit §6.1/§6.2 : le menu s'ouvre depuis l'étiquette d'époque en haut à gauche ; ajouter le cadran 06/16/26/36 en haut à droite et les boutons ← → en bas à gauche (SPEC.md §7 mis à jour).
- 2026-12-04 04:39 — prise par gabriel-claude-2
- 2026-12-04 04:42 — terminée par gabriel-claude-2 (HEAD 4d66173) — year-menu : étiquette (bandeau couleur d'époque + cartouche crème) = bouton du menu ; grille 41 années par époque, année courante remplie à la couleur d'époque, aria-current, focus sur l'année courante à l'ouverture, Échap rend le focus ; M ouvre/ferme (hors champ et hors dialog), désactivable par case à cocher (localStorage musee:raccourci-m). Cadran dial.tsx : 4 quarts boutons 06/16/26/36, quart courant à sa couleur, aiguille (transition motion-safe). Couloir : use-corridor écoute museum:travel {to} (ajout minimal) ; hors couloir router.visit /annee/{y}. Testé clavier, souris, mobile 375 px, /aide → 2027. Pas de ☰ séparé : l'étiquette compacte suffit sur mobile. Compteur DeLorean (MUS-13) pas fait.
