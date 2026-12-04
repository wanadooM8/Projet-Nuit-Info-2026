---
id: TRM-18
title: Curl joli : la salle (vitrine-podium et plaque côte à côte, frise, Kairo, navigation)
status: done
priority: P0
track: TRM
assignee: agent
deps: [TRM-10, TRM-11, TRM-12, TRM-13, TRM-14]
files: [app/Terminal/Screens/MuseumYearScreen.php, tests/Feature/Terminal/MuseumYearScreenTest.php, tests/Feature/Terminal/VitrineAsciiTest.php]
owner: gabriel-claude-curl-4
claimed_at: 2026-12-04 06:47
done_at: 2026-12-04 06:52
---

## Contexte
Refonte « curl joli » (vague 2). L'écran le plus vu (palier « parcours », et la fin de chaque `/voyage`). Aujourd'hui 52 lignes : titre avec emoji, dessin perdu dans un cadre vide, paragraphes collés au bord sur 80 colonnes, puis trois cadres identiques ; en haut de la salle, le terminal a déjà défilé. Compte ≈ 60 min.

## À faire
- Haut : `Band::era()` avec à droite `{année} · {nature}` (ex. `2012 · objet réel` ; **PanacheTest cherche « 2030 · »** dans la salle).
- Héros en deux colonnes (`Columns`) : à gauche `Podium::render()` (dessin de la fiche sur le podium de l'époque), à droite la **plaque** : année en `BigDigits`, titre en gras, accroche, lieu et acteurs en `dim`. Plus d'emoji.
- Texte : résumé puis corps (tout le contenu, c'est le palier « parcours »), 72 colonnes avec marge de 4.
- « Le saviez-vous ? » en `Sticker` ; Kairo via `Kairo::says()` (réplique `mascot.comment` de la fiche, libellé `Kairo::label()`).
- Bas de l'écran (vu en premier) : `Timeline` de l'année, puis la ligne **`♥ Votes pour {année} : {n}`** (texte épinglé par VoteFromTerminalTest), puis `CommandList` : ◄ année précédente, ► suivante, ≡ plan, ♥ voter (`curl -sL -d "" …/annee/{année}/vote`, épinglé par TerminalCommandsFitTest). Garde les liens `/annee/{année}`.
- Malice ≥ 4 : bandeau en `alert`, Kairo menaçant ; le texte de la fiche reste intact (le glitch du voyage est dans une autre tâche).
- Tests : MuseumYearScreenTest et VitrineAsciiTest mis à jour (libellés d'époque, de nature et de Kairo gardés).

Maquette indicative (sans couleurs) :
```text
 ÉPOQUE 1 · L'écran partout · 2006–2015            ● ○ ○ ○  2012 · objet réel
        \  /  ciseaux               ▀▀█ █▀█ ▄█  ▀▀█
         X    CRISPR                █▀▀ █ █  █  █▀▀
        /  \                        ▀▀▀ ▀▀▀ ▀▀▀ ▀▀▀
       ═══╬═══  ADN
       A─T  G─C                     CRISPR-Cas9, les ciseaux génétiques
   ▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄          Couper-coller l'ADN avec une
   ▀▀▀▀▀▀▀▀▀█████▀▀▀▀▀▀▀▀▀          précision inédite.
            █████
           ▄█████▄                  Umeå (Suède) et Berkeley (États-Unis)

    En 2012, Emmanuelle Charpentier et Jennifer Doudna montrent comment
    transformer un système de défense naturel des bactéries en ciseaux…
    ┌─ Le saviez-vous ? ─────────────────────────────────────────────┐
    │ L'acronyme CRISPR désigne des séquences d'ADN répétées…        │█
    └────────────────────────────────────────────────────────────────┘█
     ▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀
   [Kairo petit] ◄ bulle « Kairo · serviable »
  2006 ══════●═══════════════════════♦═══════════════════════════ 2046
  ♥ Votes pour 2012 : 8
  ◄ 2011  curl -sL https://projet-nuit-info.alwaysdata.net/annee/2011
  ► 2013  curl -sL https://projet-nuit-info.alwaysdata.net/annee/2013
  ≡ plan  curl -sL https://projet-nuit-info.alwaysdata.net/plan
  ♥ voter curl -sL -d "" https://projet-nuit-info.alwaysdata.net/annee/2012/vote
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
- [ ] 2006, 2012, 2026, 2038 et 2046 regardées en couleurs (fond clair et sombre) et sans ; sortie `?nocolor` de 2012 collée dans la note de `done`.
- [ ] Le bas de l'écran (≈ 20 dernières lignes) suffit seul : où je suis, quoi taper ensuite.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-04 05:50 — créée par gabriel-claude-design
- 2026-12-04 06:47 — prise par gabriel-claude-curl-4
- 2026-12-04 06:52 — terminée par gabriel-claude-curl-4 (HEAD d51df02) — d51df02. MuseumYearScreen refaite selon design.md § 12.4 : Band::era (année · nature à droite ; Band::plain en alert/cream dès la malice 4, 2042-2046), Columns::pair(Podium 34 col. | plaque 44 col. : BigDigits de l'année en 'bold fg:ink bg:eraN-plaque' avec marge 1, titre en gras, accroche, lieu et acteurs en dim), résumé + corps + sources (dim) sur 72 col. avec marge 4, Sticker « Le saviez-vous ? », Kairo::says (mascot.comment), Timeline, '♥ Votes pour {année} : {n}' en 'bold fg:love' (d'un seul tenant : VoteFromTerminalTest le cherche avec couleurs), CommandList ◄ ► ≡ ♥ avec $request->root(). Plus d'emoji (le titre est sur la plaque). Regardées en 256 couleurs sur fond sombre et clair (2012, 2026, 2046), ?couleurs=16 (2026) et ?nocolor (2006, 2012, 2020, 2026, 2038, 2046). Tests : MuseumYearScreenTest (+ podium/plaque, bas d'écran autonome sur 20 lignes, bandeau alert dès 2042), VitrineAsciiTest (dessin sur le podium, espaces de tête). TravelScreen réutilise l'écran sans changement (PanacheTest vert). Reste : CNT-09 (emoji des dessins 2008, 2011, 2015 effacés par le filet).
Sortie ?nocolor de 2012 :
 ÉPOQUE 1 · L'écran partout · 2006–2015              ● ○ ○ ○  2012 · objet réel
▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀

            \  /  ciseaux            ▀▀█ █▀█ ▄█  ▀▀█
             X    CRISPR             █▀▀ █ █  █  █▀▀
            /  \                     ▀▀▀ ▀▀▀ ▀▀▀ ▀▀▀
           ═══╬═══  ADN
           A─T  G─C                 CRISPR-Cas9, les ciseaux génétiques
    ▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄      Couper-coller l'ADN avec une précision
   ▐██████████████████████████▌     inédite.
    ▀▀▀▀▀▀▀▀▀▀██████▀▀▀▀▀▀▀▀▀▀
             ▐▓▓▓▓▓▓▌               Umeå (Suède) et Berkeley (États-Unis)
             ████████               Emmanuelle Charpentier, Jennifer Doudna
             ▐▓▓▓▓▓▓▌

    En 2012, Emmanuelle Charpentier et Jennifer Doudna montrent comment
    transformer un système de défense naturel des bactéries en ciseaux
    moléculaires. Leur outil, CRISPR-Cas9, permet de modifier l'ADN avec une
    précision et une simplicité jamais vues.

    L'ADN est le mode d'emploi de tout être vivant. Avant 2012, corriger une
    seule lettre défectueuse dans ce livre géant coûtait très cher et
    prenait des mois.

    Inspirées par la manière dont les bactéries découpent l'ADN des virus,
    les deux chercheuses conçoivent un guide programmable qui repère
    l'endroit exact à couper.

    Cette découverte ouvre la voie à de nouveaux traitements contre des
    maladies génétiques graves et vaut à ses autrices le prix Nobel de
    chimie en 2020.

    Sources
    · Prix Nobel de chimie 2020
      https://www.nobelprize.org/prizes/chemistry/2020/summary/

    ┌─ Le saviez-vous ? ──────────────────────────────────────────────────────┐
    │ L'acronyme CRISPR désigne des séquences d'ADN répétées découvertes dans │░
    │ les bactéries dès la fin des années 1980.                               │░
    └─────────────────────────────────────────────────────────────────────────┘░
     ░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░

    ███████
     ▀▓▓▓▀   ┌─ Kairo · serviable ──────────────────────────────────────────┐
     █^_^█  ◄│ Des ciseaux si petits qu'ils coupent les lettres du vivant ! │
     ▄▓▓▓▄   │ Quelle belle idée d'avoir observé les bactéries.             │
    ███████  └──────────────────────────────────────────────────────────────┘

    2006 ══════●═════════════♦════════════════════ 2046  ● vous êtes en 2012
         ╚══ 1 ═══╝└── 2 ───┘└── 3 ───┘└─── 4 ───┘       ♦ arrivée en 2026

  ♥ Votes pour 2012 : 0
  ◄ 2011   curl -sL https://projet-nuit-info.alwaysdata.net/annee/2011
  ► 2013   curl -sL https://projet-nuit-info.alwaysdata.net/annee/2013
  ≡ plan   curl -sL https://projet-nuit-info.alwaysdata.net/plan
  ♥ voter
    curl -sL -d "" https://projet-nuit-info.alwaysdata.net/annee/2012/vote
- 2026-12-04 06:54 — gabriel-claude-curl-4 : 06d77c0 (passe qualité) : une URL de source plus longue que la ligne (2021, NASA, 82 col.) est coupée en morceaux complets au lieu d'être rognée par « … ». Les 41 salles vérifiées en 256, 16 et sans couleurs : ≤ 80 col., aucun <, SGR seulement, aucun glyphe inconnu, < 10 ms chacune.
- 2026-12-04 06:55 — gabriel-claude-curl-4 : Correction : le commit de la passe qualité est 99c6094 (rebasé), pas 06d77c0.
