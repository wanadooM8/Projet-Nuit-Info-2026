---
id: OPS-02
title: Déployer en ligne + déploiement continu
status: todo
priority: P0
track: OPS
assignee: agent
deps: [HUM-02]
files: []
owner:
claimed_at:
done_at:
---

## Contexte
Défi curl (site en ligne jusqu'au 11/12) et bonus démo du défi CGI. Hébergement et accès : journal de HUM-02. Déployer tôt pour découvrir les surprises de l'hébergeur.

## À faire
- Déployer master sur l'hébergement choisi (skill deploying-to-cloud si Laravel Cloud) : HTTPS, migrations, `APP_URL`.
- Redéploiement automatique depuis master, ou une commande unique documentée dans DESIGN.md §10.
- Vérifier que curl n'est pas bloqué et qu'aucun cache ne sert du HTML à curl (ou l'inverse).
- Dès que TRM-02 est fini : `curl -sL --max-time 10 https://…` ⇒ accueil texte.
- Noter l'URL publique dans DESIGN.md §10.

## Fini quand
- [ ] Le site répond en ligne au navigateur et à curl.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
