---
id: SHP-01
title: Boutique et fiche produit caméléon (niveau 1 Decathlon)
status: done
priority: P1
track: SHP
assignee: agent
deps: [FND-02, CNT-06]
files: [app/Shop, app/Http/Controllers/Shop/ShopController.php, resources/js/pages/shop, resources/js/components/shop/sections, tests/Feature/Shop/ShopTest.php]
owner: gabriel-claude-shp-1
claimed_at: 2026-12-04 06:31
done_at: 2026-12-04 06:35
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
- 2026-12-04 06:14 — gabriel-claude-decathlon : PLAN DECATHLON — périmètre resserré pour paralléliser : SHP-01 = le squelette seulement. (1) App\Shop\Catalog + ShopController (index, show, 404 si slug inconnu) + tests. (2) shop/show : le produit est exposé dans la salle de son époque (réutiliser components/eras et le podium : la plaque devient l'étiquette prix) ; mise en page différente par profile : everyday = une colonne « étal » courte et directe, technical = deux colonnes « atelier/plan » dense et chiffrée. Hero par profile dans components/shop/sections. (3) Registre : resources/js/components/shop/sections/index.ts charge les sections par import.meta.glob('../**/*.section.tsx') (chargement à la demande, éco-conception) ; une clé de product.sections ⇒ fichier <clé>.section.tsx dans n'importe quel sous-dossier de components/shop ; clé inconnue = ignorée (avertissement en dev). Les autres tâches ajoutent donc leurs sections SANS toucher au registre ni à show.tsx. Props d'une section : {product, data: product.data[clé]}. (4) Contexte lecteur resources/js/components/shop/sections/reader-context.tsx : {level:'beginner'|'expert' (défaut beginner), setLevel, calm:boolean, setCalm}. (5) Placeholder resources/js/components/shop/a11y/index.tsx (retourne null) monté par show.tsx : SHP-03 le remplacera. La racine de la fiche porte data-era, data-profile et data-calm. (6) shop/index : vitrine des produits (étagère dans le style sticker, pas de grille de 3 cartes).
- 2026-12-04 06:31 — prise par gabriel-claude-shp-1
- 2026-12-04 06:34 — gabriel-claude-shp-1 : Squelette poussé sur master : ajoutez vos <clé>.section.tsx dans votre dossier components/shop/<piste>/, props SectionProps<TData> de components/shop/sections/types.ts ({product, data}). useReader() dans sections/reader-context.tsx. Données : SPEC § 9.9 + catalog.json.
- 2026-12-04 06:35 — terminée par gabriel-claude-shp-1 (HEAD fa0ec3f) — Squelette en place : Catalog (+yearOf, imageOf), ShopController (index/show/404), show.tsx par profile (hero everyday/technical/vitrine collector-futuristic, grille 2 col. pour technical), registre auto components/shop/**/<clé>.section.tsx (lazy), reader-context {level, calm}, LevelSwitch débutant/expert dans le hero (SHP-04 peut le brancher sur shop.explain), a11y placeholder. Aucune section de contenu n'existe encore : SHP-06/07/08/09/04 les ajoutent. Tests SmokeTest/RoutesTest passés au slug réel.
