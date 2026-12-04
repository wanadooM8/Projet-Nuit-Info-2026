---
id: MUS-08
title: Fiche détaillée d'un objet (vitrine ouverte)
status: done
priority: P1
track: MUS
assignee: agent
deps: [MUS-01]
files: [resources/js/components/exhibit-detail, app/Http/Controllers/Museum/CorridorController.php]
owner: mateo-antigravity-1
claimed_at: 2026-12-04 04:53
done_at: 2026-12-04 04:56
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
- 2026-12-04 04:56 — terminée par mateo-antigravity-1 (HEAD bf9f31e) — ExhibitDetail accessible (role=dialog, Échap, retour du focus au bouton déclencheur) monté dans corridor.tsx, chargé à la demande via Inertia::optional('exhibitDetail') dans CorridorController (?detail=year), avec texte complet, Le saviez-vous, acteurs/lieu, sources cliquables, commentaire Kairo et VoteButton. CorridorTest + composer ci:check verts (83 tests).
