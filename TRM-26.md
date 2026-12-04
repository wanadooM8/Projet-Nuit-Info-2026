---
id: TRM-26
title: Live 4/8 : vote ♥ et présence des visiteurs en direct
status: in_progress
priority: P1
track: TRM
assignee: agent
deps: [TRM-24]
files: [app/Http/Controllers/Live/VoteController.php, app/Terminal/Live/Presence.php, app/Museum/VoteRecorder.php, app/Http/Controllers/Museum/VoteController.php, tests/Feature/Live/LiveVoteTest.php, tests/Feature/Live/LivePresenceTest.php]
owner: gabriel-claude-curl-3
claimed_at: 2026-12-04 07:08
done_at:
---

## Contexte
Spec : docs/superpowers/specs/2026-12-04-curl-live-design.md (à lire en entier ; règles terminal de TRM-11 valables hors /live).
§ 6 : POST /live/annee/{year}/vote, même compteur, même règle (une fois par session et par année) et même limite que museum.vote (logique mise en commun dans VoteRecorder). Présence en cache sous verrou, purge à 120 s, affichée dans le Frame. ETag = votes + présence, 204 si inchangé.

## Fini quand
- [ ] Un vote sur le web apparaît dans un terminal live ouvert sur la même salle en moins de 15 s.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-04 06:05 — créée par ethan-claude-1
- 2026-12-04 07:08 — prise par gabriel-claude-curl-3
