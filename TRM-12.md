---
id: TRM-12
title: Curl joli 3/5 : grands chiffres et frise 2006 → 2046
status: done
priority: P0
track: TRM
assignee: agent
deps: []
files: [app/Terminal/Ui/BigDigits.php, app/Terminal/Ui/Timeline.php, tests/Feature/Terminal/UiTimeTest.php]
owner: gabriel-claude-curl-2
claimed_at: 2026-12-04 06:32
done_at: 2026-12-04 06:40
---

## Contexte
Refonte « curl joli » (vague 1). Dans une salle curl, rien ne dit où l'on est entre 2006 et 2046, et l'année se perd dans le titre. Sur le site, l'année est l'ancre (compteur « DeLorean » de MUS-13, cadran des époques). Deux composants pour la vague 2 : l'année en grands chiffres et la frise du temps. Compte ≈ 40 min, livraison visée 06:40.

## À faire
Classes `final` dans `App\Terminal\Ui`, méthodes statiques recevant le `Canvas` en premier, renvoyant `list<string>` ; PHPDoc avec exemple de sortie.
- **`BigDigits::render(Canvas, string $text, string $style = ''): list<string>`** : police maison sur 3 lignes en demi-blocs, 3 colonnes par chiffre + 1 espace (« 2012 » = 15 colonnes). Chiffres 0-9, espace, `·` et `→`. Proposition de départ (à améliorer) :
```text
0 █▀█  1 ▄█   2 ▀▀█  3 ▀▀█  4 █ █  5 █▀▀  6 █▀▀  7 ▀▀█  8 █▀█  9 █▀█
  █ █     █     █▀▀     ▀█    ▀▀█    ▀▀█    █▀█      █    █▀█    ▀▀█
  ▀▀▀    ▀▀▀    ▀▀▀    ▀▀▀      ▀    ▀▀▀    ▀▀▀      ▀    ▀▀▀    ▀▀▀
```
  Usages prévus : l'année d'une salle, l'année d'arrivée du voyage, le 404.
- **`Timeline::render(Canvas, int $year, int $width = 80): list<string>`** : la frise 2006 → 2046 (le cadran en texte) : une case par année (41), chaque époque à sa couleur (`eraN` en premier plan), `●` sur l'année courante, `♦` sur 2026 (« vous êtes arrivé ici »), `2006` et `2046` aux bouts ; une deuxième ligne repère les 4 époques (ex. `└─ 1 ─┘└─ 2 ─┘…`). Sans couleurs, l'année courante et les époques restent repérables.
```text
 2006 ════════●══════════════════♦═══════════════════════ 2046
      └──── 1 ────┘└──── 2 ────┘└──── 3 ────┘└───── 4 ─────┘
```
- `tests/Feature/Terminal/UiTimeTest.php` : les 10 chiffres font 3 × 3, largeurs exactes, frise ≤ 80 colonnes pour 2006, 2026 et 2046, marqueur au bon endroit, aucune ESC sans couleurs.
- Ne modifie ni les écrans ni `Canvas.php`.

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
- [ ] BigDigits et Timeline couverts par UiTimeTest ; sortie `?nocolor` de « 2012 » et de la frise en 2012 collée dans la note de `done`.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-04 05:49 — créée par gabriel-claude-design
- 2026-12-04 06:32 — prise par gabriel-claude-curl-2
- 2026-12-04 06:40 — terminée par gabriel-claude-curl-2 (HEAD f5050f9) — Fait : App\Terminal\Ui\BigDigits::render(Canvas, texte, style = '', padding = 0) + BigDigits::width() (police 3 lignes en demi-blocs, 3 col/chiffre + 1 espace ; 0-9, espace, ·, →) et Timeline::render(Canvas, année, largeur = 80, legend = true) + Timeline::eraOf(). UiTimeTest (12 tests).
Frise : bandeau fond+texte (fg:eraN-on bg:eraN) car era2 = #1c1a4a est invisible en premier plan sur fond sombre ; ● = bold fg:eraN-accent2, ♦ 2026 ; époque courante en double trait ╚═╝ (repérable sans couleur) ; légende « ● vous êtes en {année} / ♦ arrivée en 2026 » à droite si largeur ≥ 72 (tient dans 72 = marge 4), années des bouts dès 51, rognée sous 41. Deux lignes de même largeur (pratique pour Columns).
Pour les écrans : BigDigits avec une couleur d'époque => passer fond ET texte ('bold fg:era2-on bg:era2', padding 1 = effet afficheur). Plan (TRM-19) : Timeline::render($c, 2026, legend: false) si la légende « vous êtes en 2026 » ne convient pas.
Sortie ?nocolor de « 2012 » :
▀▀█ █▀█ ▄█  ▀▀█
█▀▀ █ █  █  █▀▀
▀▀▀ ▀▀▀ ▀▀▀ ▀▀▀
Frise en 2012 :
2006 ══════●═════════════♦════════════════════ 2046  ● vous êtes en 2012
     ╚══ 1 ═══╝└── 2 ───┘└── 3 ───┘└─── 4 ───┘       ♦ arrivée en 2026
Piège : worktree neuf => npm run build avant composer ci:check (routes Wayfinder absentes sinon).
