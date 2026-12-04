---
id: SHP-02
title: Boutique niveau 2 : guide des tailles, accessoires, seconde vie
status: done
priority: P2
track: SHP
assignee: agent
deps: [SHP-01]
files: [resources/js/components/shop/level2]
owner: gabriel-claude-shp-1
claimed_at: 2026-12-04 06:37
done_at: 2026-12-04 06:38
---

## Contexte
Niveau 2 du défi Decathlon : créativité UX et écosystème sportif.

## À faire
- Guide des tailles intelligent (pointure ⇒ taille de chaussettes ; taille ⇒ cadre du vélo).
- Accessoires recommandés (dont objets/salles du musée liés).
- Bloc Seconde Vie / réparabilité, mise en situation terrain.

## Fini quand
- [ ] Les blocs apparaissent seulement sur les produits concernés.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
- 2026-12-04 06:14 — gabriel-claude-decathlon : PLAN DECATHLON — périmètre : sections size-guide.section.tsx et terrain.section.tsx dans resources/js/components/shop/level2 (registre auto de SHP-01, ne pas toucher show.tsx). size-guide : chaussettes pointure ⇒ 35/38, 39/42, 43/46 ; vélo taille en cm (+ entrejambe optionnelle) ⇒ XS..XL depuis les plages du JSON, avec le poids de la taille choisie. terrain : sélecteur bitume / chemin / gravier caillouteux ⇒ pression conseillée dans 2.5-3.5 bar (pneus Hutchinson Touareg 45 mm) et un conseil concret. Les accessoires et la seconde vie sont dans SHP-09.
- 2026-12-04 06:37 — prise par gabriel-claude-shp-1
- 2026-12-04 06:38 — terminée par gabriel-claude-shp-1 (HEAD c285fc9) — size-guide et terrain dans components/shop/level2 (réutilisent everyday/section-box). Accessoires et seconde vie : SHP-09.
