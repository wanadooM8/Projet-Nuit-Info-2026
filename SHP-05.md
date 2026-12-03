---
id: SHP-05
title: Acheter en jetons + « Mes souvenirs »
status: blocked
priority: P2
track: SHP
assignee: agent
deps: [SHP-01, CAS-01]
files: [app/Http/Controllers/Shop/PurchaseController.php, resources/js/components/shop/purchase, tests/Feature/Shop/PurchaseTest.php]
owner: equipe
claimed_at:
done_at:
---

## Contexte
Ferme la boucle visite → jetons → boutique (jamais d'argent réel).

## À faire
- Route `shop.buy` : débit du portefeuille (CAS-01), inventaire en session, émet `app:success {kind: 'purchase'}`.
- Affichage « Mes souvenirs ».
- Solde insuffisant ⇒ `app:error {kind: 'tokens'}`.

## Fini quand
- [ ] Achat possible avec des jetons gagnés en visitant.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
- 2026-12-03 21:46 — BLOQUÉE par equipe — casino mis de côté pour l'instant (unblock pour le relancer)
