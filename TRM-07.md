---
id: TRM-07
title: Boutique en terminal
status: done
priority: P2
track: TRM
assignee: agent
deps: [TRM-01, SHP-01]
files: [app/Terminal/Screens/ShopIndexScreen.php, app/Terminal/Screens/ShopShowScreen.php, tests/Feature/Terminal/ShopScreensTest.php]
owner: gabriel-claude-curl-3
claimed_at: 2026-12-04 06:55
done_at: 2026-12-04 07:00
---

## Contexte
Plus d'écrans = plus de parcours et de panache ; la fiche caméléon change aussi de mise en page en texte. (Écrans casino retirés : casino en pause.)

## À faire
- `ShopIndexScreen`, `ShopShowScreen` (mise en page texte différente selon le `profile` du produit).
- Ajouter ces commandes à `App\Terminal\Commands`.

## Fini quand
- [ ] Écrans valides ; sorties collées dans le journal.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
- 2026-12-04 06:55 — prise par gabriel-claude-curl-3
- 2026-12-04 07:00 — terminée par gabriel-claude-curl-3 (HEAD b707488) — b707488. ShopIndexScreen (/boutique) : Band::plain ink/cream, avertissement dim, un bloc par objet (année en bandeau d'époque, titre, marque · genre de fiche, prix, commande). ShopShowScreen (/boutique/{slug}) : la mise en page change avec profile — everyday : grande étiquette BigDigits + prix unitaire ; technical : prix barré/remise + Fiche technique encadrée ; collector : certificat numéroté en Sticker ; futuristic : specs + Kairo::says (malice 4) — puis les sections du catalogue dans l'ordre (lots en tableau dispo ●/○, carbone en barres ▬, géométrie, stock, atelier, avis d'exemple signalés…), avertissement et CommandList (boutique, salles liées, voir aussi). Slug inconnu => 404 terminal. Commands avait déjà l'entrée shop.index (TRM-17) : la boutique apparaît sur l'accueil et /aide ; HomeScreenTest (assertion inversée) et TerminalEngineTest (route sans écran = route de test) mis à jour. ShopScreensTest : 5 fiches × 3 palettes. Extraits ?nocolor :
 LA BOUTIQUE DU MUSÉE                                   5 objets · rien à payer
▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀

    Prix affichés à titre indicatif : la boutique du musée ne vend rien et
    n'encaisse aucun paiement. Les avis signalés « avis d’exemple » sont
    rédigés par l’équipe.

  2026  Chaussettes de sport hautes RS 100, lot de 3                      3,79 €
    DECATHLON · au quotidien
    Trois paires de coton renforcées au talon et à la pointe.
    curl -sL http://localhost:8000/boutique/chaussettes-rs-100-lot-de-3

  2026  Vélo gravel GRVL AF, SRAM Apex 1x12                           1 149,99 €
   …
 BOUTIQUE · SOUVENIR NUMÉROTÉ                                   2007 · époque 1
▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀

 Réplique du smartphone tactile de 2007
 Boutique du musée
 Le téléphone sans clavier, en résine, à l'échelle 1.

    24 €  (prix indicatif)

    ┌─ Certificat d'authenticité ─────────────────────────────┐
    │ Série ERE1-2007 · exemplaire n° 7 sur 2007              │░
    │ Signé : Kairo                                           │░
    │ Numérotée, comme si le futur pouvait manquer de stock.  │░
    └─────────────────────────────────────────────────────────┘░
     ░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░
