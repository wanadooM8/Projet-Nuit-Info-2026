---
id: SHP-08
title: Souvenirs du musée : fiches collector et futuristic au style de leur époque
status: done
priority: P2
track: SHP
assignee: agent
deps: [SHP-01]
files: [resources/js/components/shop/collector]
owner: gabriel-claude-shp-3
claimed_at: 2026-12-04 06:39
done_at: 2026-12-04 06:41
---

## Contexte
Intégration au sujet national : la boutique vend aussi des répliques des objets du musée, et leur fiche adopte une 3e et une 4e mise en page. Sections chargées par le registre de SHP-01.

## À faire
- provenance.section.tsx : lien vers la salle de l'objet (/annee/AAAA via la route museum.year), date, lieu, extrait de la fiche du musée.
- certificate.section.tsx : certificat de réplique numéroté (SVG sticker), signé par Kairo.
- future-specs.section.tsx (profile futuristic, objet 2036-2046) : fiche technique « du futur » dans le style de l'époque 4, avec une pointe de malice de Kairo (SPEC.md § 6).
- Chaque souvenir garde le thème data-era de son époque.

## Fini quand
- [ ] Les 4 profils (everyday, technical, collector, futuristic) ont chacun une fiche reconnaissable.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-04 06:15 — créée par gabriel-claude-decathlon
- 2026-12-04 06:39 — prise par gabriel-claude-shp-3
- 2026-12-04 06:41 — terminée par gabriel-claude-shp-3 (HEAD 546d6a5) — collector/{provenance,certificate,future-specs}.section.tsx, chargés par le registre. Thème data-era du produit (bg-era, era-strong, era-plaque). Lecture épurée (calm) masque la remarque de Kairo des spécifications du futur. La section reviews n'existe pas encore (ni ici ni ailleurs) : les souvenirs n'affichent pas leurs avis d'exemple tant qu'elle manque.
