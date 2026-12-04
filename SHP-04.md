---
id: SHP-04
title: Boutique niveau 4 : IA contextuelle (débutant ↔ expert, tri des avis)
status: done
priority: P2
track: SHP
assignee: agent
deps: [SHP-01, CAS-04]
files: [resources/js/components/shop/ai, app/Http/Controllers/Shop/ShopAiController.php, tests/Feature/Shop/ShopAiTest.php]
owner: gabriel-claude-shp-1
claimed_at: 2026-12-04 06:38
done_at: 2026-12-04 06:40
---

## Contexte
Niveau 4 (bonus) du défi Decathlon : « allez au-delà du simple chatbot ».

## À faire
- Sélecteur de niveau ⇒ route `shop.explain` ⇒ `MascotBrain::explainFor()` réécrit la description (vulgarisée ou fiche technique).
- Tri intelligent des avis selon le niveau (`rankReviews`).
- Repli sans IA.

## Fini quand
- [ ] Fonctionne avec et sans clé.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
- 2026-12-04 04:15 — gabriel : Sans IA générative (SPEC § 9.8) : les versions débutant/expert sont des textes pré-écrits par produit, et le tri des avis se fait par règles simples. Ne pas présenter ça comme de l'IA au jury.
- 2026-12-04 06:14 — gabriel-claude-decathlon : PLAN DECATHLON — CAS-04 est fini : App\Ai\MascotBrain::explainFor() et rankReviews() existent (SPEC 9.8, aucune IA générative). Sections dans resources/js/components/shop/ai : level-switch (débutant/expert ⇒ setLevel du reader-context ; texte via POST shop.explain qui applique explainFor à product.texts[level]) et reviews.section.tsx (avis triés par rankReviews selon le niveau, libellé « avis d'exemple » si demo). Ajouter au glossaire de resources/content/mascot/brain.json les termes vélo (cassette, centerlock, reach, drop, potence, tubeless…) : petit ajout dans un fichier partagé, autorisé. Présenter au jury comme « moteur de règles », jamais comme une IA.
- 2026-12-04 06:38 — prise par gabriel-claude-shp-1
- 2026-12-04 06:40 — terminée par gabriel-claude-shp-1 (HEAD f964296) — Moteur de règles (pas d'IA) : POST shop.explain {level} → JSON {level,text,reviews}. Hook components/shop/ai/use-explain.ts (cache, repli hors ligne = texts[level]) utilisé par l'Intro du hero et reviews.section.tsx. Le LevelSwitch reste dans sections/hero.tsx. RoutesTest : slug réel pour le POST explain. À présenter au jury comme « moteur de règles ».
