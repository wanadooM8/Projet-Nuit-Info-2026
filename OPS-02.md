---
id: OPS-02
title: Vérifier le déploiement alwaysdata (curl, Vary, migrations)
status: done
priority: P0
track: OPS
assignee: agent
deps: []
files: [.github/workflows/ci-cd.yml]
owner: ethan-claude-1
claimed_at: 2026-12-04 03:19
done_at: 2026-12-04 03:25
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
- 2026-12-04 03:25 — terminée par ethan-claude-1 (HEAD 552d4ab) — Migrations lancées à chaque déploiement (ci-cd.yml). Base SQLite persistante sur alwaysdata : /home/projet-nuit-info/data/musee.sqlite (DB_DATABASE dans le .env serveur), hors du dossier rsync, donc jamais effacée. curl/Wget/HTTPie passent (200, <1,5 s) ; Laravel renvoie cache-control no-cache, private, donc le proxy alproxy ne cache rien. À faire par TRM-01 : ajouter Vary: User-Agent, Accept. Reste pour OPS-04 : vérifier l'accueil texte via curl quand TRM-02 sera fini. URL dans SPEC.md §10. Piège : SPEC.md/tasks/README.md n'étaient pas formatés et cassaient la CI (vp check) ; lancer npx vp fmt avant de pousser du Markdown.
