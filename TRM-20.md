---
id: TRM-20
title: Curl joli : voyage en tunnel de lignes (sans effacement d'écran), glitch du décor, /mascotte
status: done
priority: P1
track: TRM
assignee: agent
deps: [TRM-10, TRM-11, TRM-12, TRM-13]
files: [app/Terminal/Screens/TravelScreen.php, app/Terminal/Screens/MascotScreen.php, app/Terminal/Effects/TextGlitch.php, tests/Feature/Terminal/PanacheTest.php]
owner: gabriel-claude-curl-3
claimed_at: 2026-12-04 06:49
done_at: 2026-12-04 06:54
---

## Contexte
Refonte « curl joli » (vague 2, palier « panache »). Aujourd'hui `/voyage` efface l'écran (`ESC[2J ESC[H`) entre 4 images de barre de progression : dans la copie enregistrée du jury, ces séquences sortent en clair et les 4 images s'empilent. Le glitch remplace des lettres (« Termin@l ») : moins lisible, mal lu par les lecteurs d'écran, alors que design.md § 5 veut un glitch qui ne gêne jamais la lecture (sur le site, ce sont les teintes qui tournent). Compte ≈ 60 min.

## À faire
- **Voyage** : plus aucune séquence de curseur ou d'effacement. L'animation, ce sont **des lignes qui apparaissent une à une** (≈ 70 ms, `flush`) et dessinent un tunnel qui s'ouvre, une année par ligne (échantillonnées si l'écart dépasse 15), aux couleurs de l'époque traversée ; puis l'année d'arrivée en `BigDigits` ; puis la salle (écran `MuseumYearScreen` inchangé). En direct c'est animé, dans la copie c'est une affiche du trajet. < 3 s au total (`time curl`). `/annee/{année}` reste la version sans animation.
- **Glitch du décor, pas du texte** (malice ≥ 4) : les bords du tunnel et des cadres se cassent (`▓▒░`), les couleurs basculent vers `alert` ; à 2046, bandeau inversé « KAIRO A PRIS LE TERMINAL » et Kairo `×_×`. Le texte de la salle reste intact. `TextGlitch` évolue en conséquence (garde `takeoverBanner`).
- **/mascotte** : `Kairo::sprite(…, 'grand')` + bulle (`terminal.greeting`), humeur selon `?annee=`, et une bande qui montre l'évolution de Kairo sur la frise (2006 `^_^` → 2016 `^_~` → 2026 `¬_¬` → 2036 `ò_ó` → 2042 `Ò_Ó` → 2046 `×_×`), puis `CommandList`.
- Tests : PanacheTest mis à jour (VOYAGE TEMPOREL, `2026 → 2030`, prise de contrôle en 2046, aucune séquence non SGR, humeurs de /mascotte).

Maquette indicative du tunnel (sans couleurs) :
```text
 VOYAGE TEMPOREL · 2026 → 2046
                          ░▒▓█ 2027 █▓▒░
                        ░▒▓█   2028   █▓▒░
                      ░▒▓█     2030     █▓▒░
                    ░▒▓█       2034       █▓▒░
                  ░▒▓█         2038         █▓▒░
                ░▓█ ▒          2042        ░ █▓ ░
              ▓█  ░            2045       ▒    █▓
                   ▀▀█ █▀█ █ █ █▀▀
                   █▀▀ █ █ ▀▀█ █▀█
                   ▀▀▀ ▀▀▀   ▀ ▀▀▀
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
- [ ] `time curl -sL localhost:8000/voyage/2046` < 3 s ; la sortie brute ne contient que des séquences SGR (`grep` à l'appui dans la note de `done`).
- [ ] /mascotte regardée aux 6 malices ; sortie `?nocolor` de /voyage/2046 collée dans la note de `done`.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-04 05:50 — créée par gabriel-claude-design
- 2026-12-04 06:49 — prise par gabriel-claude-curl-3
- 2026-12-04 06:54 — gabriel-claude-curl-2 : Info de TRM-15 : TravelScreen efface l'écran même avec ?nocolor, car ConvertEmptyStringsToNull change ?nocolor en null ($request->query('nocolor') === null). Utiliser $request->query->has('nocolor') ou Canvas::forRequest. AllScreensInvariantsTest retire ESC[2J/ESC[H pour /voyage en attendant ; voir la sortie réelle : php artisan terminal:render /voyage/2046 --html=storage/app/v.html
- 2026-12-04 06:54 — terminée par gabriel-claude-curl-3 (HEAD 7a84188) — 7a84188. /voyage : aucune séquence de curseur/effacement ; Band::plain 'VOYAGE TEMPOREL · 2026 → N' + cadran, tunnel de lignes (une année traversée par ligne, 15 au plus, échantillonnées ; murs ░▒▓█ en fg:eraN-accent(2) sur bg:eraN, ouverture qui s'élargit), BigDigits de l'année (fond d'époque, alert en 2046), puis MuseumYearScreen intact. 70 ms par ligne : time curl /voyage/2046 = 2,1 s, /voyage/2006 = 1,6 s. Malice ≥ 4 : murs cassés (TextGlitch) et en fg:cream bg:alert ; 2046 : TextGlitch::takeoverBanner = Band::plain 'KAIRO A PRIS LE TERMINAL' alert/cream + Kairo::says ×_× (terminal.greeting malice 5). TextGlitch::corrupt ne casse plus que le décor (─│┌…▀▄█░▒▓), jamais les lettres ; largeur et SGR gardés, déterministe. /mascotte : bandeau aux couleurs de l'époque (takeover en 2046), Kairo::says grand + bulle, frise des humeurs 2006 ^_^ … 2046 ×_× (humeur courante en bandeau, [crochets] sans couleurs), CommandList (salle, voyage, plan). PanacheTest réécrit (tunnel, 15 lignes max, aucune séquence non SGR, glyphes sûrs, prise de contrôle, humeurs). Regardé en 256 / 16 / sans couleurs, fond clair et sombre.
