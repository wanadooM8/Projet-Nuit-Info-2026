---
id: CAS-03
title: Boosters de cartes-objets et collection « Mon musée »
status: blocked
priority: P1
track: CAS
assignee: agent
deps: [CAS-01, FND-01]
files: [app/Casino/Boosters.php, app/Http/Controllers/Casino/CollectionController.php, resources/js/pages/casino/collection.tsx, resources/js/components/cards, tests/Feature/Casino/BoostersTest.php]
owner: equipe
claimed_at:
done_at:
---

## Contexte
« Des objets à gagner » : les 41 objets du musée deviennent des cartes à collectionner (mécanique TCG suggérée par le défi CGI).

## À faire
- Routes `casino.booster` (POST, coûte des jetons) et `casino.collection` (GET) ; `App\Casino\Boosters` : 3 cartes tirées parmi les 41 objets, rareté selon l'ère, collection en session.
- Page `casino/collection` : grille des 41 cartes (silhouettes si non obtenues), carte = mini-fiche + lien vers la salle ; retournement animé (fondu si reduced-motion).
- Collection complète ⇒ `app:success {kind: 'collection'}` + récompense (ex. tenue spéciale de Kairo).
- Tests feature.

## Fini quand
- [ ] Ouvrir un booster ajoute 3 cartes à la collection.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
- 2026-12-03 21:46 — BLOQUÉE par equipe — casino mis de côté pour l'instant (unblock pour le relancer)
