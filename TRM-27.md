---
id: TRM-27
title: Live 5/8 : commandes tapées, Kairo qui répond, ls, cat kairo.txt, Konami
status: done
priority: P1
track: TRM
assignee: agent
deps: [TRM-23, TRM-13]
files: [app/Http/Controllers/Live/CommandController.php, app/Terminal/Live/CommandInterpreter.php, app/Terminal/Live/Konami.php, resources/content/mascot/lines.json, tests/Feature/Live/LiveCommandTest.php]
owner: gabriel-claude-curl-1
claimed_at: 2026-12-04 07:06
done_at: 2026-12-04 07:13
---

## Contexte
Spec : docs/superpowers/specs/2026-12-04-curl-live-design.md (à lire en entier ; règles terminal de TRM-11 valables hors /live).
§ 7 : POST /live/commande (q, depuis) ; navigation (aller 2031, plan…) par redirection 303 ; nouvelle section terminal.chat de lines.json (mots-clés, malice 0–5, repli) ; ls façon ls -l ; cat kairo.txt = indice pour la finale (années des 3 questions, à demi-mot) ; Konami tapé ou repéré dans X-Musee-Touche (10 dernières en session).

## Fini quand
- [ ] Toute phrase reçoit une réponse de Kairo ; aucune ne renvoie d'erreur.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-04 06:05 — créée par ethan-claude-1
- 2026-12-04 07:06 — prise par gabriel-claude-curl-1
- 2026-12-04 07:13 — terminée par gabriel-claude-curl-1 (HEAD 86cbbab) — Fait (86cbbab). POST /live/commande?depuis=… (live.command, throttle 60/min, ajouté à routes/live.php + SPEC § 9.3) → App\Terminal\Live\CommandInterpreter : navigation en 303 sans corps (2031, aller en 2031 → /live/annee/… car live.year existe, plan, aide, quitter, m ? q) ; ls façon ls -l (salles de l'époque de depuis) ; cat kairo.txt = journal avec, pour chaque finale.questions[].year, l'époque et la somme des chiffres (jamais l'année) ; konami ; cat autre → « Aucun fichier » ; voter → « appuie sur v dans une salle » ; sinon terminal.chat.<sujet> par mots-clés (bonjour, merci, qui, perdu, futur, ia, musee, vexe) ou terminal.chat.repli avec {prompt} (< > neutralisés). Nouvelle section terminal.chat dans lines.json (10 sujets × malice 0–5, ≤ 140 car., SPEC § 9.6). Konami par touches : App\Terminal\Live\Konami garde les 10 dernières X-Musee-Touche en session, LiveResponse::page affiche la réaction de Kairo. Hors liste, minimal : LiveResponse::page met X-Musee-Input par défaut (/live/commande?depuis=<page>) et l'indice « : parler » dans la barre (KeyMap::hint, affiché mais absent de X-Musee-Keys) ; Kairo::line lit terminal.chat.bonjour (data_get). Testé : LiveCommandTest (10, dont 26 phrases tordues → toujours 200 ou 303) ; à la main dans un pseudo-terminal : m, ↓, « :ls », « :aller 2040 » → plan 2040, q → stty intact. Limite : le Konami par touches exige que b et a soient liées sur la page (le script ignore les touches non liées) ; taper « konami » marche partout.
