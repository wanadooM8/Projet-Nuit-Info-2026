# Coordination multi-agents

Plusieurs agents (Claude Code, Antigravity…) et humains travaillent en parallèle sur ce dépôt.
Ce fichier est le protocole. Le visuel fait loi dans [`design.md`](../design.md) ; le récit et les contrats techniques sont dans [`SPEC.md`](../SPEC.md).

## En bref

- **Les tâches vivent sur la branche git `tasks`** : un fichier Markdown par tâche (`FND-01.md`…).
  On ne les édite jamais à la main : on passe par `php tasks/cli.php`.
- **Chaque écriture est un commit poussé en fast-forward sur `origin/tasks`.** Si deux agents prennent la
  même tâche au même instant, un seul push passe ; l'autre est rejoué et reçoit une autre tâche.
  Ça marche entre machines, clones et worktrees, sans serveur à installer.
- **Le code va sur `master`**, en petits commits (trunk-based, pas de PR).
- `next` ne propose que des tâches **prêtes** (dépendances terminées) **qui ne touchent pas les fichiers d'une
  tâche en cours**, triées par priorité puis par nombre de tâches qu'elles débloquent.

## Pour les humains

```bash
php tasks/cli.php board            # avancement global
php tasks/cli.php board --watch    # écran de suivi rafraîchi toutes les 20 s
php tasks/cli.php list --assignee=human
php tasks/cli.php show MUS-01
```

- Les tâches `assignee: human` (choix d'hébergement, clé d'API, validation du design, rendus) apparaissent
  en tête du tableau : elles débloquent les agents, traitez-les vite.
  `php tasks/cli.php claim HUM-02 --as=gabriel` puis `done HUM-02 --as=gabriel --no-code --note="…"`.
- Agent planté (tâche « ⚠ 90 min » sur le tableau) : `release <ID> --as=<vous>`.
- Agent bloqué (⛔) : lisez sa question (`show <ID>`), répondez avec `note <ID> "réponse"` puis `unblock <ID>`.
- Nouvelle idée : `add --track=MUS --title="…" --priority=P2 --deps=MUS-01 --files=chemin/a,chemin/b --body="…"`.

### Lancer un agent

Un agent = **un nom unique** + **sa propre copie de travail** (un clone, ou un worktree :
`git worktree add ../nuit-agent-2 -b agent-2 origin/master`, puis `composer install && npm install`,
`cp .env.example .env && php artisan key:generate && php artisan migrate`).
Les sessions Claude Desktop « worktree » conviennent telles quelles.

Prompt à coller :

```text
Tu es un agent de l'équipe Nuit de l'Info 2026. Ton nom d'agent est <prenom>-<outil>-<n> (ex. gabriel-claude-1).
Lis AGENTS.md, design.md, SPEC.md et tasks/README.md, puis applique la « Boucle de l'agent » de tasks/README.md :
enchaîne les tâches sans t'arrêter après la première, jusqu'à ce que `next --claim` n'ait plus rien à te donner.
Tu es autorisé à committer et pousser sur master, et à utiliser php tasks/cli.php (qui pousse sur la branche tasks).
Optionnel : ne prends que la piste X (ajoute --track=X à next).
```

## Boucle de l'agent

0. **Une fois** : `export TASKS_AGENT=<ton-nom>` (sinon ajoute `--as=<ton-nom>` à chaque commande).
   Vérifie que `composer install`, `npm install` et `.env` sont faits.
1. **Reprise** : `php tasks/cli.php mine`. Si une tâche t'appartient déjà, continue-la (étape 3).
2. **Prendre** : `php tasks/cli.php next --claim`. La tâche affichée est à toi.
   Code de sortie 4 = rien de prêt → section « Rien de prêt ».
3. **Synchroniser** : `git pull --rebase origin master`.
4. **Comprendre** : lis la tâche, les sections de `design.md` et `SPEC.md` qu'elle cite, et active les skills du domaine
   (AGENTS.md : `inertia-react-development`, `tailwindcss-development`, `laravel-best-practices`…).
5. **Faire** : ne modifie **que** les chemins listés dans `files` (plus `SPEC.md` si tu changes un contrat).
   Petit ajout indispensable dans un fichier partagé (`routes/*.php`, `bootstrap/app.php`, layout,
   `HandleInertiaRequests`, `app.css`) : OK, minimal et en ajout. Plus gros que ça : `add` une tâche.
6. **Vérifier** (définition de « fini » commune à toutes les tâches de code) :
    - tests ciblés verts : `php artisan test --compact --filter=…` (écris-en pour le PHP que tu ajoutes) ;
    - PHP modifié ⇒ `vendor/bin/pint --dirty --format agent` ;
    - front modifié ⇒ `npm run check` (lint + formatage : un simple avertissement fait échouer la CI,
      `npx vp check --fix` corrige le formatage), `npm run types:check` et `npm run build` ;
    - tâche visuelle ⇒ **test anti « AI slop »** de `design.md` § 10.1 (question + recherche `grep`) ;
    - avant de pousser, `composer ci:check` doit être vert : c'est exactement ce que lance la CI, et un
      échec bloque le déploiement pour toute l'équipe ;
    - aucun secret commité, aucune nouvelle dépendance sans accord humain (`block` pour demander) ;
    - les cases « Fini quand » de la tâche sont vraies.
7. **Intégrer** : commits clairs préfixés par l'ID (`MUS-01: couloir horizontal`), puis
   `git pull --rebase origin master` → relance les tests si d'autres ont poussé →
   `git push origin HEAD:master`. Push refusé ? Recommence le `pull --rebase`. Jamais de `--force`.
8. **Clore** : `php tasks/cli.php done <ID> --note="ce qui est fait / ce qui reste / pièges"`.
   (`done` refuse si ton HEAD n'est pas dans `origin/master`.)
9. **Retour à l'étape 2.**

### Cas particuliers

- **Question pour un humain** : `block <ID> --reason="question précise"`, puis reprends l'étape 2
  (une seule tâche _en cours_ à la fois, mais tu peux en avoir une bloquée).
- **Tâche plus grosse que prévu** : livre une première version utile, `done` avec une note, et
  `add` une tâche de suite (`--deps=<ID>`).
- **Bug ou manque découvert ailleurs** : ne le corrige pas dans les fichiers d'un autre ; `add` une tâche
  sur la bonne piste.
- **Contrat modifié** (route, schéma JSON, événement, nom de classe) : mets à jour `SPEC.md § 9` dans le
  même commit et signale-le dans la note du `done`.

### Rien de prêt

1. Regarde `php tasks/cli.php board` : si des tâches humaines bloquent, dis-le dans ton rapport.
2. Fais une passe qualité sur une tâche **terminée** de ton domaine : tests manquants, accessibilité clavier,
   textes, bugs. Corrige si c'est petit, sinon `add` une tâche.
3. Relance `next --claim` ; si toujours rien, arrête-toi avec un rapport.

## Format d'une tâche

```markdown
---
id: MUS-01
title: Couloir horizontal et salles
status: todo # todo | in_progress | blocked | done
priority: P0 # P0 chemin critique · P1 important · P2 bonus
track: MUS # piste (voir le tableau)
assignee: agent # agent | human
deps: [FND-01, FND-02] # doivent être « done » avant de commencer
files: [resources/js/pages/museum/corridor.tsx, resources/js/components/museum]
owner: # rempli par claim
claimed_at:
done_at:
---

## Contexte

## À faire

## Fini quand

## Journal # rempli par le CLI (prise, notes, blocages, clôture)
```

`files` sert de verrou : deux tâches dont les chemins se recouvrent (l'un est préfixe de l'autre) ne sont
jamais en cours en même temps.

## Pistes

| Code | Piste                                          | Défi                                     |
| ---- | ---------------------------------------------- | ---------------------------------------- |
| HUM  | décisions et actions humaines                  | —                                        |
| FND  | fondations (contrats, coquille, thèmes)        | —                                        |
| CNT  | contenus (fiches, répliques, catalogue)        | —                                        |
| ART  | illustrations SVG                              | —                                        |
| MUS  | couloir, salles, parallaxe, ascenseur temporel | sujet national                           |
| MAS  | mascotte                                       | Mascotte d'antan (CESI)                  |
| TRM  | version terminal                               | curl-moi ça (Othila)                     |
| CAS  | IA de la mascotte (CAS-04) ; casino en pause   | All in sur l'UX (CGI)                    |
| SHP  | boutique caméléon                              | Description Produit Caméléon (Decathlon) |
| GRN  | skill d'éco-conception                         | GreenSkill (Salvia)                      |
| OPS  | CI, déploiement, accessibilité, rendu          | —                                        |

## Dépannage

- `La branche « tasks » n'existe pas sur « origin »` : elle n'a pas encore été publiée
  (`git push origin tasks`, une seule fois).
- `push refusé : … Permission denied` : ta copie n'a pas les droits d'écriture sur GitHub.
- Variables : `TASKS_REMOTE` (origin), `TASKS_BRANCH` (tasks), `TASKS_MAIN` (master), `NO_COLOR`.
