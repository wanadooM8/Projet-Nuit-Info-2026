---
id: TRM-19
title: Curl joli : le plan (bandeaux d'époque, podium du top 3, « vous arrivez ici »)
status: done
priority: P1
track: TRM
assignee: agent
deps: [TRM-10, TRM-11, TRM-12]
files: [app/Terminal/Screens/MuseumMapScreen.php, tests/Feature/Terminal/MuseumMapScreenTest.php]
owner: gabriel-claude-curl-3
claimed_at: 2026-12-04 06:45
done_at: 2026-12-04 06:49
---

## Contexte
Refonte « curl joli » (vague 2). Le plan actuel est une liste de 67 lignes en couleurs ANSI de base, avec un « Top 5 » dans un grand cadre presque vide. Compte ≈ 45 min.

## À faire
- Bandeau du plan, puis le **top 3 sur un podium** (le motif du musée) à gauche et le top 5 à droite (`Columns`), titres rognés proprement, points de conduite en `dim`, ♥ en `love`. Sans vote : un podium vide qui invite à voter (commande du vote).
- `Timeline` (marqueur sur 2026).
- Les 41 salles groupées par époque sous `Band::era()` : `année ● titre` (● réel, ♦ présent, ○ imaginé), une petite barre de votes (`▪▪▪ 3`), la ligne 2026 marquée `► … vous arrivez ici`.
- Bas : légende sur une ligne et `CommandList` (une salle, l'accueil, l'aide).
- Tests : MuseumMapScreenTest mis à jour (garde l'en-tête d'époque, la mention top 5 et un lien `/annee/2012`).

Maquette indicative (sans couleurs) :
```text
 LE PLAN · 41 SALLES · 2006 → 2046                          ● ● ● ●  arrivée 2026
              ┌────────┐                 Les 5 salles les plus aimées
              │  2026  │                 1  2026  Le Prompt ........... ♥ 12
     ┌────────┤   1    ├────────┐        2  2012  CRISPR-Cas9 ......... ♥ 7
     │  2012  │        │  2020  │        3  2020  Vaccins à ARN ....... ♥ 5
     │   2    │        │   3    │        4  2046  Le Pacte de 2046 .... ♥ 4
     └────────┴────────┴────────┘        5  2007  Le smartphone ....... ♥ 2
  2006 ═══════════════════════════════♦════════════════════════════ 2046
 ÉPOQUE 1 · L'écran partout · 2006–2015                               ● ○ ○ ○
   2006 ● La manette à détection de mouvement                          ▪▪ 2
   …
 ► 2026 ♦ Le Prompt · vous arrivez ici                              ▪▪▪▪ 12
   …
 ● réel  ♦ présent  ○ imaginé  ► arrivée  ▪ votes
 Une salle   curl -sL https://projet-nuit-info.alwaysdata.net/annee/2012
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
- [ ] Plan regardé avec 0 vote et avec des votes, en couleurs et sans ; sortie `?nocolor` collée dans la note de `done`.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-04 05:50 — créée par gabriel-claude-design
- 2026-12-04 06:45 — prise par gabriel-claude-curl-3
- 2026-12-04 06:49 — terminée par gabriel-claude-curl-3 (HEAD 2d6c30d) — 2d6c30d. Bandeau Band::plain (ink/cream), top 3 sur un podium (années en bandeau aux couleurs de leur époque, marches ···· sans vote) à côté du top 5 (Columns::pair, points de conduite dim, ♥ fg:love), Timeline centrée sur 2026 (sans légende : « vous êtes en » serait faux sur le plan), 41 salles sous Band::era (année gras, ● réel ♦ présent ○ imaginé, barre ▪ proportionnelle au max en fg:love + nombre), ► 2026 · vous arrivez ici ; bas : légende sur une ligne + CommandList (une salle, accueil, aide). Sans vote : invitation + commande Voter ♥. Regardé en 256, 16 et sans couleurs, fond clair et sombre, avec 0 vote et avec votes. Sortie ?nocolor (avec votes) :
 LE PLAN · 41 SALLES · 2006 → 2046                        ● ● ● ●  arrivée 2026
▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀

            ┌────────┐              Top 5 · les salles les plus aimées
            │  2026  │
   ┌────────┤   1    ├────────┐     1  2026  Le Prompt .................... ♥ 12
   │  2012  │        │  2020  │     2  2012  CRISPR-Cas9, les ciseaux gén… . ♥ 7
   │   2    │        │   3    │     3  2020  Les vaccins à ARN messager .... ♥ 5
   └────────┴────────┴────────┘     4  2046  Le Pacte de 2046 .............. ♥ 4
                                    5  2007  Le smartphone à écran tactile . ♥ 2

              2006 ════════════════════●════════════════════ 2046
                   └── 1 ───┘└── 2 ───┘╚══ 3 ═══╝└─── 4 ───┘
   …

 ÉPOQUE 3 · La ville qui cultive · 2026–2035                            ○ ○ ● ○
▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀
 ► 2026 ♦ Le Prompt · vous arrivez ici                                 ▪▪▪▪▪▪ 12
   …
 Plan du musée · ● réel  ♦ présent  ○ imaginé  ► arrivée  ▪ votes
  Une salle  curl -sL http://localhost:8000/annee/2012
  L'accueil  curl -sL http://localhost:8000/
  L'aide     curl -sL http://localhost:8000/aide
