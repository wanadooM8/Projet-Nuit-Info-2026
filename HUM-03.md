---
id: HUM-03
title: IA : vérifier les règles de l'édition, choisir le fournisseur LLM, fournir la clé
status: done
priority: P1
track: HUM
assignee: human
deps: []
files: []
owner: gabriel
claimed_at: 2026-12-04 04:13
done_at: 2026-12-04 04:13
---

## Contexte
Le défi CGI exige une composante IA utile ; le défi Decathlon (niveau 4) aussi. Le défi CESI rappelle que tout usage d'IA doit respecter les règles officielles de l'édition 2026.

## À faire
- Lire les règles officielles sur l'usage de l'IA (site de la Nuit de l'Info).
- Choisir le fournisseur/modèle et créer une clé dédiée avec un plafond de dépense.
- Mettre la clé dans `.env` local et sur l'hébergement (jamais dans le dépôt).
- Dire si l'ajout d'un paquet PHP est autorisé (AGENTS.md exige l'accord) ou s'il faut passer par le client HTTP de Laravel.

## Fini quand
- [ ] Décision + nom des variables d'environnement notés dans le journal ; CAS-04 peut démarrer.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
- 2026-12-04 04:13 — prise par gabriel
- 2026-12-04 04:13 — terminée par gabriel — Décision (SPEC § 9.8) : Anthropic, modèle claude-haiku-5-5, client HTTP de Laravel, AUCUN paquet ajouté. Variables : AI_API_KEY (vide par défaut), AI_MODEL, AI_TIMEOUT=4, dans config/services.php sous services.ai. CAS-04 peut démarrer : repli déterministe obligatoire, le site marche sans clé. Règlement IA 2026 non trouvé en ligne : usage d'IA déclaré dans le README (OPS-06). Reste à un humain : créer la clé avec plafond de dépense et la poser dans le .env du serveur (facultatif).
