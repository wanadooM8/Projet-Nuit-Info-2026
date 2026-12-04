---
id: TRM-21
title: Curl joli : écran de vote et écrans d'erreur (404, indisponible)
status: done
priority: P1
track: TRM
assignee: agent
deps: [TRM-10, TRM-11, TRM-12, TRM-13]
files: [app/Terminal/Screens/MuseumVoteScreen.php, app/Terminal/Fallback/ErrorScreen.php, app/Terminal/Fallback/UnavailableScreen.php, tests/Feature/Terminal/VoteFromTerminalTest.php, tests/Feature/Terminal/TerminalEngineTest.php]
owner: gabriel-claude-curl-1
claimed_at: 2026-12-04 06:47
done_at: 2026-12-04 06:53
---

## Contexte
Refonte « curl joli » (vague 2). Le vote est le palier « interaction » ; le 404 est ce que voit tout jury qui tape une année au hasard. Aujourd'hui : un cadre et une ligne. Compte ≈ 45 min.

## À faire
- **Vote** (`MuseumVoteScreen`) : bandeau, grand ♥ en demi-blocs (`love`) à côté de : `Vote enregistré · {année}`, titre de l'objet, **`Nouveau total pour {année} : {n} ♥`** et le rang (`3e salle la plus aimée sur 41`, via `ExhibitVote::countsByYear()`) ; `Kairo::says()` avec `Kairo::line('success.vote', …)` ; `CommandList` (retour à la salle, plan). Textes épinglés par VoteFromTerminalTest à garder.
- **Erreurs** (`ErrorScreen`) : le statut en `BigDigits` (404, 419, 429, 500), Kairo `petit` (réplique `error.not-found` pour le 404), garde les titres épinglés (« Salle introuvable », « Le musée a trébuché »). Pour `/annee/{année}` hors bornes, propose la salle la plus proche (`/annee/2006` ou `/annee/2046`) ; toujours la commande de l'accueil. Attention : le middleware fait `new ErrorScreen` sans conteneur (composants statiques uniquement).
- **Indisponible** (`UnavailableScreen`, ex. /boutique tant que TRM-07 attend) : même style, garde « Pas encore disponible en terminal ».
- Tests : VoteFromTerminalTest et TerminalEngineTest mis à jour.

Maquette indicative (sans couleurs) :
```text
 ♥ VOTE ENREGISTRÉ                                               2030 · ♥ 5
   ▄██▄ ▄██▄       Vote enregistré · 2030
  ██████████       Le vaccin universel contre la grippe
   ▀██████▀        Nouveau total pour 2030 : 5 ♥
     ▀██▀          3e salle la plus aimée sur 41
 SALLE INTROUVABLE · 404
   █ █ █▀█ █ █     Il n'y a pas de salle 1999 : le musée commence en 2006.
   ▀▀█ █ █ ▀▀█     La plus proche :
     ▀ ▀▀▀   ▀     curl -sL https://projet-nuit-info.alwaysdata.net/annee/2006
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
- [ ] Vote, 404 (1999 et 2050), 429 et /boutique regardés en couleurs et sans ; sorties `?nocolor` du vote et du 404 collées dans la note de `done`.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-04 05:50 — créée par gabriel-claude-design
- 2026-12-04 06:47 — prise par gabriel-claude-curl-1
- 2026-12-04 06:53 — terminée par gabriel-claude-curl-1 (HEAD 91ecd29) — Fait (91ecd29). Vote : Band::plain love/ink « ♥ Vote enregistré · {année} · ♥ n », grand ♥ (11×5, fg:love) à côté de « Vote enregistré · {année} », titre, « Nouveau total pour {année} : n ♥ » et rang (« 3e salle la plus aimée sur 41 », « La salle la plus aimée des 41 », « (ex æquo) »), Kairo::says(success.vote), Timeline, CommandList (salle, plan). Erreurs : statut en BigDigits (cream sur ink), /annee/1999 et /1999 → salle 2006, /2050 et /annee/2050/vote → 2046, année valide mal adressée → sa salle, GET sur /vote (405) → la commande avec -d "" ; titres épinglés gardés ; écran de secours si le rendu plante (le middleware fait new ErrorScreen). Indisponible (/boutique) : même style + l'adresse navigateur. Regardés en 256, 16 et sans couleurs, fond clair et sombre (vote, 404 1999/2050, 405, 429, /boutique). Choix : Kairo dit sur les erreurs des répliques écrites pour le terminal, car toutes celles de error.not-found parlent de la touche M du site (incohérent en curl) ; à ajouter un jour dans lines.json (ex. terminal.not-found). Piège : assertSee échappe ' et " (passer false).
Vote ?nocolor :
```text
 ♥ Vote enregistré                                                   2030 · ♥ 2
▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀

   ▄██▄ ▄██▄      Vote enregistré · 2030
  ███████████     Le vaccin universel contre la grippe
  ▀█████████▀     Nouveau total pour 2030 : 2 ♥
    ▀█████▀       2e salle la plus aimée sur 41
      ▀█▀

███████
 ▀▓▓▓▀   ┌─ Kairo · malicieuse ─────────────────────────────────────────────┐
 █¬_¬█  ◄│ Vote enregistré. J'ai juste ajusté légèrement le total, pour ton │
 ▄▓▓▓▄   │ bien. Je plaisante.                                              │
███████  └──────────────────────────────────────────────────────────────────┘

2006 ════════════════════♦═══●════════════════ 2046  ● vous êtes en 2030
     └── 1 ───┘└── 2 ───┘╚══ 3 ═══╝└─── 4 ───┘       ♦ arrivée en 2026

  Salle 2030  curl -sL http://localhost:8000/annee/2030
  Le plan     curl -sL http://localhost:8000/plan
```
404 ?nocolor (/annee/1999) :
```text
 Salle introuvable · 404                   Le Musée des Réussites · 2006 → 2046
▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀

   █ █ █▀█ █ █   Il n'y a pas de salle 1999 : le musée commence en 2006. La
   ▀▀█ █ █ ▀▀█   salle la plus proche est juste en dessous.
     ▀ ▀▀▀   ▀

███████
 ▀▓▓▓▀   ┌─ Kairo · serviable ─────────────────────────────────────────────────┐
 █^_^█  ◄│ 1999 ? Pas dans ma collection. Essaie 2006 : c'est la salle la plus │
 ▄▓▓▓▄   │ proche.                                                             │
███████  └─────────────────────────────────────────────────────────────────────┘

  Salle 2006  curl -sL http://localhost:8000/annee/2006
  Accueil     curl -sL http://localhost:8000
  Aide        curl -sL http://localhost:8000/aide
```
