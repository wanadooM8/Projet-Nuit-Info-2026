---
id: MAS-04
title: Mascotte réellement utile (≥ 3 aides concrètes)
status: done
priority: P1
track: MAS
assignee: agent
deps: [MAS-02, MUS-01]
files: [resources/js/features/mascot/help.ts]
owner: gabriel-claude-2
claimed_at: 2026-12-04 04:54
done_at: 2026-12-04 04:57
---

## Contexte
Critère CESI « aide réellement utile » : au moins une intervention apporte un gain concret.

## À faire
- 1ʳᵉ visite : explique le swipe, ← → et le menu des années ; après 3 salles : propose le menu ; inactivité : propose une salle jamais visitée (suivi localStorage) ; erreur (404, réseau) : explique et propose l'action qui corrige.
- Chaque aide porte une action cliquable dans la bulle (bouton).
- Lister dans la note du `done` toutes les situations gérées (pour le rendu du défi).

## Fini quand
- [ ] Les aides se déclenchent et leurs boutons fonctionnent au clavier.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
- 2026-12-04 04:54 — prise par gabriel-claude-2
- 2026-12-04 04:57 — terminée par gabriel-claude-2 (HEAD c5c4722) — features/mascot/help.ts, monté par components/mascot (1 ligne). Situations gérées, chacune avec un bouton dans la bulle (testé au clavier) : (1) 1re visite (localStorage kairo:aide-gestes) : help.gestures → « Avancer d'une année » ; (2) 3e salle distincte de la visite (sessionStorage kairo:aide-menu) : help.menu → « Ouvrir le menu » (ouvre l'étiquette, focus sur l'année courante) ; (3) 45 s sans clavier/pointeur/molette : help.unvisited avec la salle non visitée la plus proche (localStorage kairo:visites) → « Aller en {year} » ; (4) app:error not-found → « Retour en 2026 », network → « Réessayer ». Textes de lines.json au niveau de malice de l'année ; muette respectée (store). Les 404 serveur (page Laravel) n'ont pas de Kairo.
