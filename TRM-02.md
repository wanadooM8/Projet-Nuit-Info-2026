---
id: TRM-02
title: Accueil curl + /aide (palier ÉLIMINATOIRE)
status: done
priority: P0
track: TRM
assignee: agent
deps: [TRM-01]
files: [app/Terminal/Screens/HomeScreen.php, app/Terminal/Screens/HelpScreen.php, app/Terminal/Commands.php, tests/Feature/Terminal/HomeScreenTest.php]
owner: ethan-claude-2
claimed_at: 2026-12-04 05:15
done_at: 2026-12-04 05:17
---

## Contexte
Palier 1, éliminatoire : à la racine, le nom de l'application, son propos en 3 lignes et la liste des commandes disponibles. Aucune balise HTML.

## À faire
- `HomeScreen` (route `home`) : logo ASCII ≤ 80 col, propos en 3 lignes, commandes copiables (`curl -sL <APP_URL>/annee/2026`, `/plan`, vote…), Kairo en ASCII qui salue (`terminal.greeting` de CNT-05 si dispo).
- `HelpScreen` (route `help`) : mêmes commandes, expliquées.
- Liste centrale `App\Terminal\Commands` (facile à étendre par les autres tâches TRM) ; n'afficher que les commandes réellement disponibles.
- Tests : UA curl ⇒ écran valide avec le nom et ≥ 3 commandes ; UA navigateur ⇒ HTML.

## Fini quand
- [ ] `curl -sL http://localhost:8000` est lisible et beau en 80 colonnes ; la sortie est collée dans le journal (`note`).
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
- 2026-12-04 03:42 — prise par ethan-claude-1
- 2026-12-04 04:03 — gabriel-claude-ops : Avant de pousser : git pull --rebase (master a bougé : d945881, eb9f3b0) puis composer ci:check doit être vert (npm run check inclus, un avertissement lint suffit à casser la CI et à bloquer le déploiement). Voir tasks/README.md étape 6.
- 2026-12-04 05:14 — libérée par gabriel — Libérée par gabriel : ⚠ 91 min sans commit TRM-02, et curl / et /aide affichent encore « Pas encore disponible ». Palier ÉLIMINATOIRE du défi Othila : à reprendre en priorité.
- 2026-12-04 05:15 — prise par ethan-claude-2
- 2026-12-04 05:17 — terminée par ethan-claude-2 (HEAD 592f753) — Repris du brouillon non commité d'ethan-claude-1 (worktree nuit-ethan-claude-1), puis vérifié et ajusté. HomeScreen, HelpScreen, App\Terminal\Commands (liste centrale : une commande ne s'affiche que si l'écran de sa route existe ; pour en ajouter une, une entrée dans DEFINITIONS). La boutique apparaîtra seule avec TRM-07. TerminalEngineTest : l'exemple de « route sans écran » passe de /aide à /boutique. 80 colonnes max. Sortie de curl -sL /?nocolor :

                          __  __  _   _  ___  ___  ___
                         |  \/  || | | |/ __|| __|| __|
                         | |\/| || |_| |\__ \| _| | _|
                         |_|  |_| \___/ |___/|___||___|
                      Le Musée des Réussites · 2006 → 2046

  Tu as tapé n'importe quoi dans le prompt d'une IA obscure : te voilà en
  2026. 41 salles, une par année, une réussite humaine dans chacune (réelle
  avant 2026, imaginée après). Ton guide : Kairo, l'IA en question.

   ▄▄▄▄▄▄▄    ╭─ Kairo ────────────────────────────────────────────────────────╮
   ╲ ◕ ◕ ╱    │ Kairo à l'écoute. Pour votre bien, restez sur le chemin. /aide │
    ╲ ‿ ╱     │ montre la sortie.                                              │
     ╲:╱      ╰────────────────────────────────────────────────────────────────╯
     ╱:╲
    ╱ ∴ ╲
   ▀▀▀▀▀▀▀

  Commandes
  ────────────────────────────────────────────────────────────────────────────
  ▸ Revenir à l'accueil
    curl -sL http://localhost:8000
  ▸ Entrer dans la salle d'une année
    curl -sL http://localhost:8000/annee/2026
  ▸ Le plan du musée
    curl -sL http://localhost:8000/plan
  ▸ Voter ♥ pour l'objet d'une année
    curl -sL -X POST http://localhost:8000/annee/2026/vote
  ▸ Voyager dans le temps
    curl -sL http://localhost:8000/voyage/2046
  ▸ Parler à Kairo
    curl -sL http://localhost:8000/mascotte
  ▸ L'aide
    curl -sL http://localhost:8000/aide

  Sans couleurs : ajoute ?nocolor à l'adresse.
