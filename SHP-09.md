---
id: SHP-09
title: Écosystème : accessoires contextuels et Seconde Vie (niveau 2)
status: done
priority: P2
track: SHP
assignee: agent
deps: [SHP-01]
files: [resources/js/components/shop/ecosystem]
owner: gabriel-claude-shp-2
claimed_at: 2026-12-04 06:39
done_at: 2026-12-04 06:42
---

## Contexte
Défi Decathlon, niveau 2 « créativité UX et écosystème sportif ». Sections chargées par le registre de SHP-01.

## À faire
- accessories.section.tsx : recommandations selon le produit et le contexte choisi (taille, terrain du reader-context ou de la section terrain si exposé) : vélo ⇒ chaussettes, chambre à air 700x45, pompe à manomètre ; chaussettes ⇒ le vélo. Lien aussi vers 1-2 salles du musée liées (related).
- second-life.section.tsx : vélo = garantie à vie du cadre, 5 ans fourche, pièces détachées, 3 gestes d'entretien pour durer ; chaussettes = repriser, recycler, fin de vie 0,014 kg CO2e. Données réelles du JSON uniquement, pas de chiffre inventé.
- Les blocs n'apparaissent que sur les produits qui listent ces clés dans sections.

## Fini quand
- [ ] Les recommandations changent avec le produit et le contexte.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-04 06:15 — créée par gabriel-claude-decathlon
- 2026-12-04 06:39 — prise par gabriel-claude-shp-2
- 2026-12-04 06:42 — terminée par gabriel-claude-shp-2 (HEAD ee73bcf) — components/shop/ecosystem : accessories.section (technical : choix de sortie boucle/bikepacking/boue ⇒ recommandations ; chambre à air et pompe à manomètre générées depuis data.terrain réel, sans réf ni prix inventés ; autres profils : items du catalogue ; salles du musée à part « Dans le musée ») ; second-life.section (tips + garanties et 3 gestes de workshop si présents + composition et fin de vie climate si présents). links.ts : itemHref (slug ⇒ shop.show, /annee/AAAA ⇒ museum.year). Note : sur le vélo, les garanties apparaissent aussi dans workshop (SHP-07) : doublon assumé, à retirer d'un côté si besoin.
