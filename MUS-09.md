---
id: MUS-09
title: Votes ♥ par objet (état partagé web + terminal)
status: done
priority: P0
track: MUS
assignee: agent
deps: [FND-01, FND-02]
files: [database/migrations, app/Models/ExhibitVote.php, app/Http/Controllers/Museum/VoteController.php, resources/js/components/vote-button, tests/Feature/Museum/VoteTest.php]
owner: gabriel-claude-1
claimed_at: 2026-12-04 03:46
done_at: 2026-12-04 03:48
---

## Contexte
L'action qui modifie l'état pour le palier « interaction » du défi curl (6 points) : un vote fait depuis curl doit se voir sur le web, et inversement.

## À faire
- Migration + modèle `ExhibitVote` (year unique, count) avec factory ; `ExhibitVote::countsByYear()`.
- `VoteController` (route `museum.vote`) : incrément atomique, 1 vote par visiteur et par année (session), throttle.
- Composant `VoteButton` (`resources/js/components/vote-button`) avec mise à jour optimiste ; émet `app:success {kind: 'vote'}`.
- Fournir le total aux pages : si MUS-01 est fini, ajoute la prop `votes` au couloir ; sinon laisse une note pour MUS-01.
- Tests : incrément, double vote refusé, throttle.

## Fini quand
- [ ] Un vote incrémente le compteur visible sur le web.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
- 2026-12-04 03:46 — prise par gabriel-claude-1
- 2026-12-04 03:48 — terminée par gabriel-claude-1 (HEAD 83b8f95) — exhibit_votes (year unique, count), ExhibitVote::countsByYear()/cast(year) atomique — à réutiliser par TRM-05. VoteController : 1 vote/session/année (session 'voted_years'), throttle 20/min, JSON (409 si déjà voté) ou back(). Corridor : props votes + votedYears ; VoteButton intégré à la plaque. tests/TestCase.php utilise désormais RefreshDatabase. Vérifié dans le navigateur (vote + rechargement). Note TRM-05 : le terminal n'a pas de session, il doit dédupliquer à sa façon (ex. par IP/cache).
