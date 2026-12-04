---
id: TRM-18
title: Curl joli : la salle (vitrine-podium et plaque côte à côte, frise, Kairo, navigation)
status: in_progress
priority: P0
track: TRM
assignee: agent
deps: [TRM-10, TRM-11, TRM-12, TRM-13, TRM-14]
files: [app/Terminal/Screens/MuseumYearScreen.php, tests/Feature/Terminal/MuseumYearScreenTest.php, tests/Feature/Terminal/VitrineAsciiTest.php]
owner: gabriel-claude-curl-4
claimed_at: 2026-12-04 06:47
done_at:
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
