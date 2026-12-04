---
id: TRM-05
title: Interaction curl : voter pour un objet (visible web + terminal)
status: done
priority: P0
track: TRM
assignee: agent
deps: [TRM-03, MUS-09]
files: [app/Terminal/Screens/MuseumVoteScreen.php, app/Terminal/Screens/MuseumYearScreen.php, app/Http/Middleware/ServeTerminalClients.php, bootstrap/app.php, tests/Feature/Terminal/VoteFromTerminalTest.php]
owner: mateo-antigravity-1
claimed_at: 2026-12-04 04:28
done_at: 2026-12-04 04:35
---

## Contexte
Palier « interaction » (6 points) : une action qui modifie l'état, dont l'effet se voit ensuite côté terminal ET côté web.

## À faire
- `curl -sL -d "" <APP_URL>/annee/2030/vote` ⇒ `MuseumVoteScreen` : confirmation, nouveau total, réplique de Kairo.
- Exempter de CSRF les POST des clients terminal (eux seulement) ; garder le throttle.
- Afficher le total de votes dans `MuseumYearScreen` (et le top 5 dans `MuseumMapScreen` si TRM-04 est fini, sinon `add` une tâche).
- Ajouter la commande de vote à `App\Terminal\Commands`.
- Test : vote via curl ⇒ compteur incrémenté dans les props Inertia de la salle.

## Fini quand
- [ ] Démontré : vote en curl, total visible dans le navigateur.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
- 2026-12-04 04:28 — prise par mateo-antigravity-1
- 2026-12-04 04:35 — terminée par mateo-antigravity-1 (HEAD 2db7773) — MuseumVoteScreen (confirmation, nouveau total, réplique Kairo), exemption CSRF uniquement pour TerminalClient::detect dans bootstrap/app.php (throttle conservé), total des votes dans MuseumYearScreen, VoteFromTerminalTest vert (5 tests). Top 5 MuseumMapScreen différé en tâche dédiée (TRM-04 pas encore fait) ; App\Terminal\Commands absent sur master.
