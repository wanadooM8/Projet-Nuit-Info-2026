---
id: HUM-02
title: Choisir et créer l'hébergement (PHP, en ligne jusqu'au 11/12)
status: todo
priority: P0
track: HUM
assignee: human
deps: []
files: []
owner:
claimed_at:
done_at:
---

## Contexte
Le défi curl exige un site en ligne qui répond différemment selon le client (pas d'hébergement statique), jusqu'au vendredi 11 décembre. Le défi CGI donne +1 point si le site est accessible en ligne.

## À faire
- Choisir : Laravel Cloud (le skill deploying-to-cloud est installé), un VPS, ou autre hébergeur PHP 8.4 avec HTTPS.
- Vérifier que l'hébergeur ne bloque pas les User-Agent curl et ne met pas en cache les réponses sans tenir compte de `Vary`.
- Créer le compte/projet et donner l'accès à l'agent qui prendra OPS-02 (secrets hors du dépôt).

## Fini quand
- [ ] URL publique + accès de déploiement notés dans le journal (`note HUM-02 \"…\"`).

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
