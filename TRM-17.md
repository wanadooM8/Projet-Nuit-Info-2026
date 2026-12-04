---
id: TRM-17
title: Curl joli : l'accueil devient l'entrée du musée (+ /aide)
status: done
priority: P0
track: TRM
assignee: agent
deps: [TRM-10, TRM-11, TRM-12, TRM-13]
files: [app/Terminal/Screens/HomeScreen.php, app/Terminal/Screens/HelpScreen.php, app/Terminal/Commands.php, tests/Feature/Terminal/HomeScreenTest.php, tests/Feature/Terminal/HelpScreenTest.php]
owner: gabriel-claude-curl-5
claimed_at: 2026-12-04 06:47
done_at: 2026-12-04 06:55
---

## Contexte
Refonte « curl joli » (vague 2). **Palier éliminatoire du défi Othila** : le nom, le propos en 3 lignes, la liste des commandes. Aujourd'hui : un logo « MUSEE » en police figlet par défaut (sans accent), un Kairo différent de celui de /mascotte, et 7 fois `curl -sL http://…` qui écrasent tout. Compte ≈ 50 min.

## À faire
- **Accueil** (`HomeScreen`, ≤ 40 lignes pour tenir dans un terminal) : bandeau du musée avec les 4 époques en 4 pastilles de couleur, rappel de l'intro du site (MUS-12) sous forme de prompt (`> n'importe quoi▌`, puis une ligne `░▒▓ ERREUR TEMPORELLE ▓▒░ projeté en 2026`), **logo maison** « LE MUSÉE / DES RÉUSSITES » en lettres-blocs (pas une police figlet, une seule couleur : pas de texte en dégradé, design.md § 10.1), le propos en **exactement 3 lignes**, `Kairo::says()` avec `Kairo::line('terminal.greeting', …)`, puis `CommandList`.
- Bonus si simple : `?prompt=…` affiche le texte du visiteur dans le prompt et dans `{prompt}` (filtré : sans caractères de contrôle ni `<`, ≤ 60 colonnes).
- **Commandes** (`Commands`) : POST ⇒ `curl -sL -d "" …` partout (aujourd'hui `-X POST` à l'accueil et `-d ""` dans la salle ; TerminalCommandsFitTest épingle `-d ""`). Si TRM-16 est livrée, la salle peut s'écrire `/2026`.
- **Aide** (`HelpScreen`) : mêmes composants ; options `?nocolor`, `?couleurs=16` (TRM-10), `?format=html|txt` ; astuce raccourci `musee() { curl -sL "https://projet-nuit-info.alwaysdata.net/$1"; }` puis `musee annee/2012` ; Windows : dans PowerShell, taper `curl.exe` (et pas `curl`).
- Tests : garde ceux de HomeScreenTest (nom, « Kairo », « 41 salles », une commande curl par entrée de `Commands`) ; ajoute HelpScreenTest.

Maquette indicative (sans couleurs) :
```text
 LE MUSÉE DES RÉUSSITES · 2006 → 2046            ██ ██ ██ ██  vous êtes en 2026
   ┌────────────────────────────────────────────────────────────────────┐
   │ > n'importe quoi▌                                                  │█
   └────────────────────────────────────────────────────────────────────┘█
    ▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀
   ░▒▓ ERREUR TEMPORELLE ▓▒░ projeté en 2026
   [logo maison « LE MUSÉE » / « DES RÉUSSITES » en lettres-blocs ▀▄█]
   Tu as tapé n'importe quoi dans le prompt d'une IA obscure : te voilà
   en 2026. 41 salles, une par année, une réussite humaine dans chacune.
   Ton guide : Kairo, l'IA qui t'a envoyé ici.
   [Kairo grand]  ┌─ Kairo · malicieuse ─────────────────────────────┐
                 ◄│ Bienvenue. Tout est normal ici.                   │
                  └──────────────────────────────────────────────────┘
   Une salle     curl -sL https://projet-nuit-info.alwaysdata.net/annee/2026
   Le plan       curl -sL https://projet-nuit-info.alwaysdata.net/plan
   Voyage animé  curl -sL https://projet-nuit-info.alwaysdata.net/voyage/2046
   Voter ♥
     curl -sL -d "" https://projet-nuit-info.alwaysdata.net/annee/2026/vote
                 └─── en gris (se répète) ───────────────┘└ en gras ┘
```

### Comment travailler
- Lis design.md § 12 (TRM-10) et la PHPDoc des composants `App\Terminal\Ui\*` (TRM-11, TRM-12, TRM-13, TRM-14) ; n'écris pas de nouveau composant partagé (besoin manquant ⇒ `add` une tâche).
- Pour voir ton écran : `php artisan terminal:render <chemin>` (TRM-15, `--html=fichier.html` simule la copie du jury) ou `php artisan serve` puis `curl -sL localhost:8000<chemin>`. Regarde-le aussi avec `?nocolor` et `?couleurs=16`.
- Petits commits : à chaque push, l'écran reste complet et les tests verts. **À 07:30**, pousse ce qui marche et `done` avec une note : mieux vaut l'ancien écran qu'un écran cassé (palier éliminatoire).

### Règles du terminal (toute la refonte ; détaillées dans design.md § 12 dès que TRM-10 est livrée)
- SPEC § 9.4 inchangée : ≤ 80 colonnes, `text/plain; charset=utf-8`, **aucun `<`**, réponse < 10 s, `?nocolor` = aucune séquence ESC.
- Le jury lit d'abord une **copie enregistrée où seules les couleurs sont rendues** : uniquement des séquences SGR (`ESC[…m`). Jamais d'effacement d'écran, de déplacement du curseur ni d'OSC.
- **Couleurs = jetons de `App\Terminal\Theme`** (tirés de `resources/css/eras.css`, aucune couleur inventée) : `$canvas->style($texte, 'bold fg:era1-on bg:era1')`. Jetons : `ink`, `cream`, `love` (♥), `alert` (prise de contrôle) et, pour chaque époque n = 1…4, `eraN`, `eraN-on`, `eraN-accent`, `eraN-accent2`, `eraN-plaque`, `eraN-pod-top`, `eraN-pod-body`. Tant que TRM-10 n'est pas livrée, un jeton inconnu est ignoré sans erreur (comportement actuel de `Canvas::style`) : code avec les jetons dès maintenant.
- **Ne jamais supposer la couleur du fond** (terminal clair ou sombre) : le texte courant garde la couleur par défaut ; la couleur va sur des bandeaux (fond ET texte explicites) et sur des accents courts.
- **Glyphes : ASCII, lettres françaises et WGL4 uniquement** (─│┌┐└┘├┤┬┴┼ ═║╔╗╚╝╠╣╦╩╬ ▀▄█▌▐░▒▓ ■□▪▫▬ ▲►▼◄ ●○◦◘◙◊ ♥♣♦♠ ☺☻☼♪ ←↑→↓ ≡ ⌂ · • … « »). Ni coins arrondis ╭╮, ni ╱╲╳, ni ▸◆★✦☰, **ni emoji** : ils manquent dans les polices courantes (vérifié : ☰ s'affiche en carré vide avec Noto Sans Mono, et Courier New n'a même pas ╭ ▸ ◆).
- Ce qui se répète s'efface (`dim`), ce qui change ressort (le chemin, l'année).
- Le terminal défile jusqu'à la fin : **le bas de l'écran est vu en premier** et doit suffire seul (où je suis, quoi taper ensuite).
- Test anti-slop (design.md § 10.1, version terminal) : « cet écran pourrait-il être la sortie de n'importe quel outil en ligne de commande ? » Si oui, ce n'est pas fini.

## Fini quand
- [ ] `curl -sL https://projet-nuit-info.alwaysdata.net` (après déploiement) montre nom, propos en 3 lignes, commandes, Kairo ; sortie `?nocolor` collée dans la note de `done`.
- [ ] Test anti-slop terminal fait ; /aide refaite avec les mêmes composants.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-04 05:50 — créée par gabriel-claude-design
- 2026-12-04 06:47 — prise par gabriel-claude-curl-5
- 2026-12-04 06:55 — terminée par gabriel-claude-curl-5 (HEAD a3c4405) — Livré (ee3d73f + 686bfe7). Accueil : bandeau « Le Musée des Réussites · 2006 → 2046 » + 4 pastilles d'époque (cream/ink, ▒▒ ▒▒ ██ ▒▒ sans couleurs), prompt de l'intro en Sticker (?prompt=… filtré : sans contrôle ni < >, glyphes sûrs, ≤ 60 col.), ERREUR TEMPORELLE (era2), logo maison en lettres-blocs 5 px (fg:era1, une seule couleur), propos en 3 lignes, Kairo::says grand + terminal.greeting, CommandList. 38 lignes en couleurs, 40 max sans couleurs avec l'URL publique. Commands : label ≤ 14 col., ordre de visite, POST => -d "" (MuseumMapScreenTest de TRM-19, terminée, ajusté en conséquence), salle => /2026 (route courte TRM-16). /aide : Band + commandes détaillées + Stickers (options ?nocolor ?couleurs=16 ?format=html|txt -L ; raccourci musee() ; PowerShell curl.exe) + CommandList. HelpScreenTest ajouté. Anti-slop terminal : pastilles d'époque, prompt de l'intro, logo maison et Kairo en pixel art => pas la sortie d'un outil quelconque. Sortie ?nocolor (URL publique) :
 Le Musée des Réussites · 2006 → 2046                ▒▒ ▒▒ ██ ▒▒  tu es en 2026
▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀

   ┌───────────────────────────────────────────────────────────────────────┐
   │ > n'importe quoi▌                                                     │░
   └───────────────────────────────────────────────────────────────────────┘░
    ░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░
   ░▒▓ ERREUR TEMPORELLE ▓▒░ projeté en 2026

   ▄   ▄▄▄   ▄   ▄ ▄ ▄ ▄▄▄ ▄▄▄▀▄▄▄
   █   █▄    █▀▄▀█ █ █ █▄▄ █▄  █▄
   █▄▄ █▄▄   █   █ █▄█ ▄▄█ █▄▄ █▄▄
   ▄▄  ▄▄▄ ▄▄▄   ▄▄  ▄▄▄▀▄ ▄ ▄▄▄ ▄▄▄ ▄▄▄ ▄▄▄ ▄▄▄ ▄▄▄
   █ █ █▄  █▄▄   █▄▀ █▄  █ █ █▄▄ █▄▄  █   █  █▄  █▄▄
   █▄▀ █▄▄ ▄▄█   █ █ █▄▄ █▄█ ▄▄█ ▄▄█ ▄█▄  █  █▄▄ ▄▄█

   Tu as tapé n'importe quoi dans le prompt d'une IA obscure : te voilà
   en 2026. 41 salles, une par année, une réussite humaine dans chacune :
   réelle avant 2026, imaginée après. Ton guide : Kairo, l'IA en question.

   ███████████
    █▒▓▓▓▓▓▒█
     █░▒▓▒░█
     ▄▄█▓█▄▄    ┌─ Kairo · malicieuse ─────────────────────────────────────────┐
     █ ¬_¬ █   ◄│ Bienvenue. Tout est normal ici. Tapez une année ou /aide, je │
     ▀▀█▓█▀▀    │ m'occupe du reste.                                           │
     █░▒▓▒░█    └──────────────────────────────────────────────────────────────┘
    █▒▓▓▓▓▓▒█
   ███████████

   Une salle     curl -sL https://projet-nuit-info.alwaysdata.net/2026
   Le plan       curl -sL https://projet-nuit-info.alwaysdata.net/plan
   Voyage animé  curl -sL https://projet-nuit-info.alwaysdata.net/voyage/2046
   Kairo         curl -sL https://projet-nuit-info.alwaysdata.net/mascotte
   Voter ♥
     curl -sL -d "" https://projet-nuit-info.alwaysdata.net/annee/2026/vote
   L'aide        curl -sL https://projet-nuit-info.alwaysdata.net/aide
   Accueil       curl -sL https://projet-nuit-info.alwaysdata.net

   ⌂ Tu es à l'accueil, en 2026 · sans couleurs : ajoute ?nocolor
