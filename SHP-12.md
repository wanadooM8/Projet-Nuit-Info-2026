---
id: SHP-12
title: Fiche objet : prop replica depuis catalog.json
status: in_progress
priority: P2
track: SHP
assignee: agent
deps: [SHP-01]
files: [app/Http/Controllers/MuseumController.php, tests/Feature/Shop/ReplicaTest.php]
owner: gabriel-claude-shp-1
claimed_at: 2026-12-04 06:40
done_at:
---

## Contexte
La fiche détail d'un objet (exhibit-detail) affiche « La réplique est en boutique » si exhibitDetail.replica = {slug, title} est fourni. Côté serveur : chercher dans App\Shop\Catalog le premier produit dont related contient /annee/AAAA de l'objet ouvert et l'ajouter à exhibitDetail.

## Fini quand
- [ ] Un objet cité par un produit (related) montre le lien vers sa fiche produit ; test feature.

## Journal
- 2026-12-04 06:30 — créée par gabriel-claude-shp-3
- 2026-12-04 06:40 — prise par gabriel-claude-shp-1
