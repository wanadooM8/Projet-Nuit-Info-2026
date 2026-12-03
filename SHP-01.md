---
id: SHP-01
title: Boutique et fiche produit caméléon (niveau 1 Decathlon)
status: todo
priority: P1
track: SHP
assignee: agent
deps: [FND-02, CNT-06]
files: [app/Shop, app/Http/Controllers/Shop/ShopController.php, resources/js/pages/shop, resources/js/components/shop/sections, tests/Feature/Shop/ShopTest.php]
owner:
claimed_at:
done_at:
---

## Contexte
Défi Decathlon : la fiche change d'interface, de discours et de fonctionnalités selon l'article (chaussettes ≠ vélo gravel). Chez nous : la boutique du musée, où chaque produit adopte aussi le style de son époque (design.md §5).

## À faire
- `App\Shop\Catalog` (lit `resources/content/shop/catalog.json`) ; `ShopController` (routes `shop.index`, `shop.show`).
- Page `shop/show` composée de sections choisies selon le `profile` (pas un moule unique) : `everyday` = lots, résistance, entretien ; `technical` = géométrie, composants, disponibilité atelier ; `collector` = provenance, certificat ; `futuristic` = spécifications du futur. Thème = `data-era` du produit.
- Page `shop/index` : vitrine.
- Tests feature.

## Fini quand
- [ ] Chaussettes et vélo gravel ont des fiches visiblement différentes (mise en page, ton, fonctions).
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
