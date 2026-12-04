---
id: OPS-02
title: Vérifier le déploiement alwaysdata (curl, Vary, migrations)
status: in_progress
priority: P0
track: OPS
assignee: agent
deps: []
files: [.github/workflows/ci-cd.yml]
owner: ethan-claude-1
claimed_at: 2026-12-04 03:19
done_at:
---

## Contexte
Défi curl : site en ligne jusqu'au 11/12, qui répond différemment selon le client. Le déploiement existe (ci-cd.yml → alwaysdata) mais n'exécute pas les migrations.

## À faire
- Ajouter `php artisan migrate --force` à l'étape « Finalize release on server » (nécessaire pour les votes, MUS-09).
- Vérifier qu'alwaysdata ne bloque pas les User-Agent curl et qu'aucun cache ne sert du HTML à curl (ou l'inverse).
- Dès que TRM-02 est fini : `curl -sL --max-time 10 https://<url>` ⇒ accueil texte.
- Noter l'URL publique dans SPEC.md §10.

## Fini quand
- [ ] Le site répond en ligne au navigateur et à curl ; les migrations passent au déploiement.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
- 2026-12-04 03:19 — prise par ethan-claude-1
