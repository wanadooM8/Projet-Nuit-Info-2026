---
id: CAS-01
title: Jetons : l'économie du musée (sans argent réel)
status: blocked
priority: P1
track: CAS
assignee: agent
deps: [FND-02]
files: [app/Casino/Wallet.php, app/Http/Controllers/Casino/TokensController.php, app/Http/Middleware/HandleInertiaRequests.php, resources/js/components/tokens, tests/Feature/Casino/WalletTest.php]
owner: equipe
claimed_at:
done_at:
---

## Contexte
Le lien entre visite, casino (CGI) et boutique (Decathlon) : on gagne des jetons en explorant le musée.

## À faire
- `App\Casino\Wallet` : solde en session (départ 20), +2 par salle visitée (une fois par année), dépenses casino/boosters/boutique, erreurs typées.
- Route `tokens.visit` (POST) appelée quand `museum:room-entered` est émis.
- Prop partagée `visitor.tokens` (HandleInertiaRequests).
- Remplacer le placeholder `@/components/tokens` : compteur dans le layout, gains annoncés discrètement (aria-live polite).
- Solde insuffisant ⇒ `app:error {kind: 'tokens'}` (la mascotte aidera).
- Tests feature du portefeuille.

## Fini quand
- [ ] Visiter une nouvelle salle fait gagner des jetons, visible dans le compteur.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
- 2026-12-03 21:46 — BLOQUÉE par equipe — casino mis de côté pour l'instant (unblock pour le relancer)
