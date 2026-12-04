---
id: TRM-26
title: Live 4/8 : vote ♥ et présence des visiteurs en direct
status: done
priority: P1
track: TRM
assignee: agent
deps: [TRM-24]
files: [app/Http/Controllers/Live/VoteController.php, app/Terminal/Live/Presence.php, app/Museum/VoteRecorder.php, app/Http/Controllers/Museum/VoteController.php, tests/Feature/Live/LiveVoteTest.php, tests/Feature/Live/LivePresenceTest.php]
owner: gabriel-claude-curl-3
claimed_at: 2026-12-04 07:08
done_at: 2026-12-04 07:12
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
- 2026-12-04 07:12 — terminée par gabriel-claude-curl-3 (HEAD 048191f) — 048191f. App\Museum\VoteRecorder (votedYears, hasVoted, record => {count, alreadyVoted}, count) : museum.vote délègue (VoteController::SESSION_KEY et ::votedYears gardés pour CorridorController). POST /live/annee/{year}/vote (live.vote, throttle:20,1, SPEC § 9.3) => 303 vers /live/annee/{year}/objet (?deja=1 si déjà voté) : go.sh suit avec curl -L (POST → GET). Salle live : ♥ N + « ton ♥ est compté » / « v pour voter », bandeau « Déjà voté » avec ?deja=1. App\Terminal\Live\Presence::touch($request, $année) (cache live.presence sous Cache::lock, purge 120 s, now() donc travel() marche) + ::label() « N visiteurs · M ici » (masqué si seul), affiché dans le cadre de la salle. ETag de la salle = md5(chemin, ligne, taille, votes, mon vote, présence) : le refresh de 10 s redessine un vote fait sur le web (< 15 s), 204 sinon ; le re-POST du refresh après un vote tombe sur ?deja=1 mais garde le même ETag => 204, l'écran ne bascule pas. Testé à la main comme go.sh (jarre de cookies, --data-urlencode sans -X POST). Piège tests : chaque requête de test = nouvelle session (donc nouveau visiteur) ; pour un 204, renvoyer le cookie de session (withCookie(config('session.cookie'), getCookie()->getValue())). Présence affichée seulement dans la salle (les autres écrans live peuvent appeler Presence::touch($request, null)).
