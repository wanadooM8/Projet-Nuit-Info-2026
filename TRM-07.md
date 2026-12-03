---
id: TRM-07
title: Casino et boutique en terminal
status: todo
priority: P2
track: TRM
assignee: agent
deps: [TRM-01, CAS-02, SHP-01]
files: [app/Terminal/Screens/CasinoIndexScreen.php, app/Terminal/Screens/CasinoPlayScreen.php, app/Terminal/Screens/ShopIndexScreen.php, app/Terminal/Screens/ShopShowScreen.php, tests/Feature/Terminal/CasinoShopScreensTest.php]
owner:
claimed_at:
done_at:
---

## Contexte
Plus d'écrans = plus de parcours et de panache ; la boutique caméléon change aussi de mise en page en texte.

## À faire
- `CasinoIndexScreen`, `CasinoPlayScreen` (`curl -d "mise=5&choix=bluff" …/casino/jouer`), `ShopIndexScreen`, `ShopShowScreen`.
- curl n'a pas de session : jetons par pseudo (`-d joueur=…`) ou partie « invité » sans état, au choix, documenté dans l'écran.
- Ajouter ces commandes à `App\Terminal\Commands`.

## Fini quand
- [ ] Écrans valides ; sorties collées dans le journal.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
