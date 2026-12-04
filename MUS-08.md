---
id: MUS-08
title: Fiche détaillée d'un objet (vitrine ouverte)
status: in_progress
priority: P1
track: MUS
assignee: agent
deps: [MUS-01]
files: [resources/js/components/exhibit-detail, app/Http/Controllers/Museum/CorridorController.php]
owner: mateo-antigravity-1
claimed_at: 2026-12-04 04:53
done_at:
---

## Contexte
Le bouton « Découvrir » d'une salle.

## À faire
- Dialog/panneau accessible : texte complet, « Le saviez-vous ? », personnes, lieu, sources cliquables, commentaire de la mascotte, bouton ♥ (MUS-09 si fait).
- Détails chargés à la demande (prop optionnelle / rechargement partiel Inertia) : pas 41 textes complets au chargement (éco).
- Émet `museum:exhibit-opened`.

## Fini quand
- [ ] Ouverture/fermeture au clavier, focus rendu au bouton.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
- 2026-12-04 04:53 — prise par mateo-antigravity-1
