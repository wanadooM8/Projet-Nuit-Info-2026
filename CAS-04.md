---
id: CAS-04
title: Cerveau IA de Kairo (LLM côté serveur, avec repli)
status: in_progress
priority: P1
track: CAS
assignee: agent
deps: [HUM-03, FND-01]
files: [app/Ai, config/services.php, tests/Feature/Ai]
owner: ethan-claude-2
claimed_at: 2026-12-04 04:39
done_at:
---

## Contexte
Niveau 4 du défi Decathlon (et, plus tard, le casino s'il est relancé). Fournisseur, clé et dépendances : décidés en HUM-03 (lire son journal).

## À faire
- Service `App\Ai\MascotBrain` : prompt système = persona de Kairo + niveau de malice + contexte (objet, année) ; méthodes `bluffAbout(Exhibit)`, `explainFor(string $level, string $text)`, `rankReviews(array $reviews, string $level)`.
- Timeout ≤ 4 s, cache par entrée, rate limit, repli déterministe (textes pré-écrits) sans clé ou en cas d'erreur : le site marche toujours.
- Aucune dépendance ajoutée sans l'accord noté dans HUM-03 (sinon client HTTP de Laravel).
- Tests avec `Http::fake()`.

## Fini quand
- [ ] Fonctionne avec et sans clé ; tests verts.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
- 2026-12-04 04:13 — gabriel : Feu vert (HUM-03 close) : suivre SPEC § 9.8 — Anthropic claude-haiku-5-5 via Http::, aucun paquet, AI_API_KEY/AI_MODEL/AI_TIMEOUT dans services.ai, repli sans clé obligatoire, tests avec Http::fake().
- 2026-12-04 04:15 — gabriel : CHANGEMENT (remplace la note précédente) : l'équipe refuse l'IA générative. MascotBrain = phrases PRÉ-ÉCRITES uniquement (SPEC § 9.8) : aucun appel HTTP, aucune clé, aucune variable AI_*, rien dans config/services.php. bluffAbout/explainFor choisissent des textes dans des JSON de resources/content, de façon déterministe ; rankReviews par règles simples. Tests sans Http::fake().
- 2026-12-04 04:39 — prise par ethan-claude-2
