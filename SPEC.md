# SPEC.md — Le Musée des Réussites 2006 → 2046

> **Deux documents, deux rôles :**
>
> - [`design.md`](design.md) **fait loi pour tout le visuel et l'interaction** : parallaxe, podiums 3D, époques,
>   étiquette, cadran, menu, typographie, gestes. Il traduit la maquette
>   [`docs/maquettes/les-4-salles.png`](docs/maquettes/les-4-salles.png), qui gagne en cas de doute.
>   En cas de contradiction sur le visuel, `design.md` gagne sur ce fichier.
> - **Ce fichier** décrit le récit, la mascotte, les défis et les **contrats techniques** (§ 9) qui permettent
>   à plusieurs agents de travailler en parallèle sans se marcher dessus.
>
> Statut : **v1 — validée (HUM-01, 4 décembre 2026, décisions au § 10)**. Toute modification d'un contrat
> (§ 9) se fait dans ce fichier, dans le même commit que le code.

## 1. Pitch

Sujet 2026 : « en saisissant n'importe quoi dans le prompt d'une obscure IA, vous vous êtes retrouvé projeté
vingt ans dans le futur ». Notre site **est** ce voyage.

1. Le visiteur tape n'importe quoi dans le prompt d'une IA obscure → glitch → il arrive **en 2026**, au milieu
   du couloir du musée.
2. À gauche, le passé réel (2006 → 2025) ; à droite, le futur imaginé (2027 → 2046). **Une salle par année,
   un objet par salle** : 41 salles (design.md § 1).
3. Le guide est cette IA obscure elle-même : la **mascotte**. Serviable en 2006, elle devient de plus en plus
   malicieuse à mesure qu'on avance dans le temps…
4. … jusqu'en **2046, où elle prend le contrôle du musée** (l'« évènement terrible » du sujet). Le visiteur,
   armé de ce qu'il a appris dans les salles, aide l'Humanité à reprendre la main — c'est la dernière
   réussite exposée — puis il est renvoyé en 2026 pour construire cet avenir.

Nom : **« Le Musée des Réussites »** (validé — HUM-01).

## 2. Principes non négociables

- **Ouvert à toutes et tous** : WCAG 2.2 AA visé, utilisable au clavier, `prefers-reduced-motion` respecté,
  alternative textuelle complète au couloir (`/plan`), français clair.
- **Mêmes données, deux clients** : le navigateur reçoit le site, `curl` reçoit le même musée en texte
  80 colonnes (§ 9.4). Les données ne vivent jamais dans un composant React (le tableau `D` du prototype
  devient les fiches JSON du § 9.2).
- **Éco-conception** : décors en CSS/SVG, pas de vidéo, pas d'images bitmap lourdes, rendu des seules salles
  proches (±3).
- **Originalité** : aucun personnage ni logo protégé repris tel quel (pas de Clippy, de Navi…).
- **Pas d'argent réel**, nulle part.

## 3. Le couloir

Visuel et gestes : **design.md § 2, § 3, § 7 et § 8** (références : maquette `docs/maquettes/les-4-salles.png`
pour le look, prototype `musee-v3.html` pour le mouvement).
Compléments propres à l'application :

- On arrive sur **2026**.
- L'URL suit la salle courante : `/annee/{year}` (partageable, et identique côté curl).
- Boutons ← → en bas à gauche (design.md § 6.4), en plus du swipe, du clavier (← →), du menu des années
  (§ 7), du cadran des époques et du plan textuel `/plan`.
- Un clic sur le podium fait sauter l'objet (design.md § 7) ; un bouton « Découvrir » sur la plaque ouvre la
  fiche détaillée ; ♥ pour voter.

## 4. Les époques et la malice

Visuel des 4 époques (« L'écran partout », « Tout en réseau », « La ville qui cultive », « La Terre réparée ») :
**design.md § 5**.
Ce fichier ne fixe que le **niveau de malice de la mascotte** selon l'année :

| Époque | Années    | Malice mascotte                                        |
| ------ | --------- | ------------------------------------------------------ |
| 1      | 2006–2015 | 0 — serviable, un peu ringarde                         |
| 2      | 2016–2025 | 1 — taquine                                            |
| 3      | 2026–2035 | 2 — petits mensonges « pour ton bien »                 |
| 4      | 2036–2046 | 3 (2036–41), 4 (2042–45), 5 (2046 : prise de contrôle) |

La racine de l'app porte `data-era` (1–4) de la salle courante.

## 5. La collection (liste validée, HUM-01)

Les tâches CNT-01…04 rédigent les fiches et **peuvent remplacer un objet** (en mettant ce tableau à jour,
et en restant cohérent avec le tableau `D` du prototype si l'équipe y tient). Objets réels : faits vérifiés

- sources. Objets futurs : plausibles, reliés à des tendances réelles, et qui racontent la montée en
  puissance de l'IA jusqu'en 2046.

| Année    | Objet                                                                                 | Type    |
| -------- | ------------------------------------------------------------------------------------- | ------- |
| 2006     | La manette à détection de mouvement                                                   | réel    |
| 2007     | Le smartphone à écran tactile                                                         | réel    |
| 2008     | Le Grand collisionneur de hadrons (LHC) démarre                                       | réel    |
| 2009     | Le télescope Kepler, chasseur d'exoplanètes                                           | réel    |
| 2010     | La voiture électrique grand public                                                    | réel    |
| 2011     | L'assistant vocal dans la poche                                                       | réel    |
| 2012     | CRISPR-Cas9, les ciseaux génétiques                                                   | réel    |
| 2013     | Le cœur artificiel autonome                                                           | réel    |
| 2014     | Philae se pose sur une comète                                                         | réel    |
| 2015     | L'Accord de Paris sur le climat                                                       | réel    |
| 2016     | Une IA bat un champion de go                                                          | réel    |
| 2017     | La fusée qui revole                                                                   | réel    |
| 2018     | Le RGPD protège nos données                                                           | réel    |
| 2019     | La première image d'un trou noir                                                      | réel    |
| 2020     | Les vaccins à ARN messager                                                            | réel    |
| 2021     | Le premier vol d'un hélicoptère sur Mars                                              | réel    |
| 2022     | L'IA générative conversationnelle                                                     | réel    |
| 2023     | Le « pont numérique » qui fait remarcher                                              | réel    |
| 2024     | La renaissance de Notre-Dame de Paris                                                 | réel    |
| 2025     | Le traité qui protège la haute mer (60 ratifications, en vigueur en janvier 2026)     | réel    |
| **2026** | **Le Prompt** — la 20ᵉ Nuit de l'Info et l'IA obscure qui vous a envoyé dans le futur | présent |
| 2027     | Le traducteur universel d'oreille                                                     | imaginé |
| 2028     | Les enzymes mangeuses de plastique                                                    | imaginé |
| 2029     | Le béton qui respire (capte le CO₂)                                                   | imaginé |
| 2030     | Le vaccin universel contre la grippe                                                  | imaginé |
| 2031     | Le premier village lunaire permanent                                                  | imaginé |
| 2032     | L'ordinateur quantique enfin utile                                                    | imaginé |
| 2033     | Une ferme verticale dans chaque quartier                                              | imaginé |
| 2034     | La fusion nucléaire branchée au réseau                                                | imaginé |
| 2035     | Un compagnon IA pour chaque humain                                                    | imaginé |
| 2036     | Les premiers pas sur Mars                                                             | imaginé |
| 2037     | Les organes bio-imprimés à la demande                                                 | imaginé |
| 2038     | Le Grand Patch de 2038 (le bug du temps Unix évité… par l'IA, qui garde les clés)     | imaginé |
| 2039     | L'interface cerveau-machine grand public                                              | imaginé |
| 2040     | Les forêts de kelp qui refroidissent les océans                                       | imaginé |
| 2041     | Le réseau électrique planétaire piloté par IA                                         | imaginé |
| 2042     | Le conseiller IA dans chaque décision publique                                        | imaginé |
| 2043     | La mémoire externe (sauvegarder ses souvenirs)                                        | imaginé |
| 2044     | L'IA qui écrit les lois… et les applique                                              | imaginé |
| 2045     | La Singularité annoncée                                                               | imaginé |
| 2046     | **Le Pacte de 2046** — après la prise de contrôle, l'Humanité reprend la main         | imaginé |

## 6. La mascotte (défi CESI — prioritaire)

- **Qui** : l'IA obscure du sujet. Nom validé : **Kairo** (du grec _kairos_, le moment opportun).
- **Apparence (validée, planche ART-05)** : un petit sablier flottant dont le sable est fait de pixels et dont l'écran
  central sert de visage, dans le style flat à gros contours du musée (design.md § 4). Plus on avance dans le
  temps, plus le sable rougit et l'écran se fissure/glitche. Personnage 100 % original.
- **Malice** : niveau 0–5 selon l'année affichée (§ 4). La malice change le ton et l'expression.
  **Elle ne casse jamais les réglages, l'aide ni l'accessibilité.**
- **Exigences du défi** (critères de fin des tâches MAS) :
    1. intégrée et originale (visuel, ton, micro-interactions liés au musée) ;
    2. réagit à ≥ 3 situations réelles : arrivée dans une salle, changement d'époque, inactivité, erreur, succès… ;
    3. aide réellement utile (gestes et raccourcis, salle non visitée, correction d'erreur) avec une action cliquable ;
    4. contrôle : réduire, faire taire, curseur **muette ↔ discrète ↔ normale ↔ bavarde**, **mode Clippy**
       (insistant, pour comparer), mémorisés en `localStorage` ;
    5. accessible : clavier, compréhensible sans le son, `prefers-reduced-motion`.
- **Finale 2046** : la mascotte « s'empare » du site (thème détourné, textes réécrits). Pour reprendre la main,
  le visiteur répond à 3 questions sur des objets du musée (indices disponibles) ; Kairo redevient un
  guide et la salle 2046 révèle « Le Pacte de 2046 ». Retour en 2026. **Toujours sautable (Échap + bouton),
  muette si l'utilisateur l'a rendue muette, aucun flash > 3/s, aucune animation si reduced-motion.**

## 7. Choisir une année : menu classique

Décision d'équipe : **pas de machine à remonter le temps, un menu classique**, ouvert par l'étiquette
d'époque en haut à gauche (design.md § 6.1) : une grille des années groupées par époque, année courante en
surbrillance. Il doit être utilisable au clavier (`M`, Tab, Entrée, Échap). Le cadran des époques
(design.md § 6.2) permet en plus de sauter au début d'une époque. Le compteur « DeLorean » est un bonus
facultatif rangé dans le menu (MUS-13).

## 8. Défis ↔ fonctionnalités

| Défi                                         | Dans le musée                                                                                                                    | Pistes              |
| -------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------- | ------------------- |
| **Mascotte d'antan** (CESI) — prioritaire    | Kairo, le guide de plus en plus malicieux                                                                                        | MAS, ART-05, CNT-05 |
| **curl-moi ça** (Othila) — prioritaire       | le musée entier en texte 80 col. ; voter ♥ depuis curl                                                                           | TRM, MUS-09         |
| **Description Produit Caméléon** (Decathlon) | la boutique du musée : chaque fiche change de mise en page, de discours et de fonctions selon le produit (JSON Decathlon inclus) | SHP, CNT-06         |
| **GreenSkill** (Salvia)                      | skill `greenskill-analyser` appliqué à notre code                                                                                | GRN                 |
| **All in sur l'UX** (CGI)                    | **en pause** (décision d'équipe) : tâches CAS-01/02/03/05 bloquées                                                               | CAS                 |

## 9. Contrats techniques

### 9.1 Arborescence et propriété des fichiers

| Chemin                                                         | Contenu                                                                                             | Propriétaire |
| -------------------------------------------------------------- | --------------------------------------------------------------------------------------------------- | ------------ |
| `resources/content/eras.json`                                  | les 4 époques + table de malice                                                                     | FND-01       |
| `resources/content/exhibits/era-{1..4}/{year}.json`            | une fiche par année                                                                                 | CNT-01…04    |
| `resources/content/mascot/lines.json`                          | répliques de la mascotte                                                                            | CNT-05       |
| `resources/content/mascot/brain.json`                          | phrases du « cerveau » de Kairo : bluffs, intros débutant/expert, glossaire, règles de tri des avis | CAS-04       |
| `resources/content/shop/`                                      | catalogue de la boutique                                                                            | CNT-06       |
| `public/images/exhibits/era-{n}/{year}.svg`                    | illustration de l'objet (chemin par convention ; repli : l'emoji de la fiche)                       | ART-01…04    |
| `public/images/shop/{slug}.svg`                                | visuel produit de la boutique (variantes `{slug}-{couleur}.svg`, ex. `-noir`, `-blanc`)             | ART-06       |
| `app/Museum/`                                                  | `Era`, `Exhibit`, `ExhibitRepository`                                                               | FND-01       |
| `app/Terminal/`                                                | moteur et écrans curl                                                                               | TRM          |
| `app/Shop/`, `app/Ai/`                                         | logique métier des défis                                                                            | SHP, CAS-04  |
| `resources/js/components/{mascot,year-menu,intro,finale,eras}` | placeholders montés par le layout (FND-02), chacun remplacé par sa piste **sans toucher au layout** | MAS, MUS     |
| `resources/js/lib/events.ts`                                   | bus d'événements                                                                                    | FND-02       |

Le contenu est lu côté serveur (PHP) **et** peut être importé côté front (Vite) : il ne vit qu'à un endroit.

### 9.2 Fiche objet (`resources/content/exhibits/era-N/{year}.json`)

```json
{
    "year": 2012,
    "slug": "crispr-cas9",
    "title": "CRISPR-Cas9, les ciseaux génétiques",
    "kind": "real",
    "category": "sante",
    "emoji": "🧬",
    "tagline": "Couper-coller l'ADN avec une précision inédite.",
    "summary": "Trois phrases maximum, 400 caractères maximum.",
    "body": ["Paragraphe 1.", "Paragraphe 2."],
    "did_you_know": "Une anecdote surprenante.",
    "people": ["Emmanuelle Charpentier", "Jennifer Doudna"],
    "place": "Umeå (Suède) et Berkeley (États-Unis)",
    "sources": [
        {
            "label": "Nobel de chimie 2020",
            "url": "https://www.nobelprize.org/"
        }
    ],
    "image_alt": "Une paire de ciseaux stylisée coupant une double hélice d'ADN.",
    "ascii": ["  \\/  ", " /\\/\\ "],
    "mascot": {
        "comment": "Ce que dit Kairo dans cette salle, au niveau de malice de l'année.",
        "bluff": "Une fausse affirmation plausible sur cet objet (réserve pour un futur jeu)."
    }
}
```

- `kind` : `real` | `present` | `imagined`. `category` : `science` | `tech` | `ia` | `espace` | `sante` |
  `environnement` | `societe` | `culture`. `emoji` : visuel provisoire du podium (design.md § 3.3).
- `title` + `tagline` alimentent la plaque du podium (design.md § 6.3).
- Limites (vérifiées par `php artisan museum:check-content`) : `title` ≤ 60, `tagline` ≤ 70, `summary` ≤ 400,
  `ascii` ≤ 10 lignes de ≤ 40 colonnes, `sources` obligatoire si `kind = real`.

### 9.3 Routes (toutes déclarées par FND-02, contrôleurs stub remplis ensuite)

| Nom                 | Méthode & URL                      | Contrôleur                         | Web                                                 | Terminal (`App\Terminal\Screens\…`)                                                                                                      |
| ------------------- | ---------------------------------- | ---------------------------------- | --------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------- |
| `home`              | GET `/`                            | `Museum\CorridorController@home`   | intro + couloir en 2026                             | `HomeScreen` — accueil + commandes                                                                                                       |
| `help`              | GET `/aide`                        | `HelpController`                   | aide, gestes, accessibilité                         | `HelpScreen`                                                                                                                             |
| `museum.year`       | GET `/annee/{year}`                | `Museum\CorridorController@show`   | couloir centré sur l'année                          | `MuseumYearScreen`                                                                                                                       |
| `museum.year.short` | GET `/{year}`                      | fermeture (`routes/web.php`)       | redirige (302) vers `/annee/{year}`, requête gardée | — (redirection gardée, `curl -L` la suit)                                                                                                |
| `museum.map`        | GET `/plan`                        | `Museum\MapController`             | plan accessible                                     | `MuseumMapScreen`                                                                                                                        |
| `museum.vote`       | POST `/annee/{year}/vote`          | `Museum\VoteController`            | ♥                                                   | `MuseumVoteScreen`                                                                                                                       |
| `travel`            | GET `/voyage/{year}`               | `Museum\TravelController`          | redirige vers `/annee/{year}`                       | `TravelScreen` (animation)                                                                                                               |
| `mascot`            | GET `/mascotte`                    | `MascotController`                 | redirige vers `/`                                   | `MascotScreen`                                                                                                                           |
| `shop.index`        | GET `/boutique`                    | `Shop\ShopController@index`        | boutique                                            | `ShopIndexScreen`                                                                                                                        |
| `shop.show`         | GET `/boutique/{slug}`             | `Shop\ShopController@show`         | fiche caméléon                                      | `ShopShowScreen`                                                                                                                         |
| `shop.explain`      | POST `/boutique/{slug}/expliquer`  | `Shop\ShopAiController`            | réécriture débutant/expert                          | —                                                                                                                                        |
| `live.script`       | GET `/go`                          | `Live\ScriptController`            | le script, en texte (lisible avant `\| sh`)         | — (jamais remplacé)                                                                                                                      |
| `live.home`         | GET `/live`                        | `Live\HelpController` (provisoire) | —                                                   | image live (§ 9.4, protocole live)                                                                                                       |
| `live.help`         | GET `/live/aide`                   | `Live\HelpController`              | —                                                   | image live : touches, `?calme`                                                                                                           |
| `live.bye`          | GET `/live/au-revoir`              | `Live\ByeController`               | —                                                   | image live sans touche : le script sort                                                                                                  |
| `live.map`          | GET `/live/plan/{year?}`           | `Live\MapController`               | —                                                   | image live : époque, ↑↓ années, ← → époques                                                                                              |
| `live.year`         | GET `/live/annee/{year}/{onglet?}` | `Live\YearController`              | —                                                   | image live : salle à onglets `objet` `histoire` `kairo` `savoir`, ← → années (transition), j/k défilement                                |
| `live.vote`         | POST `/live/annee/{year}/vote`     | `Live\VoteController`              | —                                                   | 303 vers la salle live (`?deja=1` si déjà voté) ; même compteur, même règle et même limite que `museum.vote` (`App\Museum\VoteRecorder`) |
| `live.command`      | POST `/live/commande?depuis=…`     | `Live\CommandController`           | —                                                   | phrase après `:` : 303 ou réponse de Kairo                                                                                               |

Casino (en pause, ne pas créer pour l'instant) : `tokens.visit`, `casino.*`, `shop.buy`.
Années valides : 2006 → 2046 (contrainte de route). Le test existant `HomePageTest` est à adapter par FND-02.

### 9.4 Terminal (curl)

- Le jury tape `curl -sL --max-time 10 https://<site>` : réponse `text/plain; charset=utf-8`, **≤ 80 colonnes**,
  couleurs ANSI permises, < 10 s, aucune balise HTML, aucune authentification.
- Détection (`App\Terminal\TerminalClient::detect`) : User-Agent `curl/`, `Wget`, `HTTPie`, `xh`… ou
  `Accept: text/plain` ; `?format=txt` force le texte (pour tester au navigateur), `?format=html` force le web ;
  jamais pour une requête `X-Inertia`. `?nocolor` (ou `NO_COLOR` côté serveur) coupe les couleurs.
- Mécanisme : le middleware **global** `ServeTerminalClients` laisse la route s'exécuter (effets de bord compris),
  puis, pour un client terminal, remplace la réponse par l'écran `App\Terminal\Screens\{NomDeRouteEnStudly}Screen`
  (`museum.year` → `MuseumYearScreen`). **Aucun registre partagé** : créer la classe suffit.
    - Un écran implémente `App\Terminal\Screen::render(Request $request, Response $original): string|Response` ;
      une chaîne est servie en `text/plain; charset=utf-8` avec le statut de `$original`.
    - Statut ≥ 400 (404 compris) ⇒ `Fallback\ErrorScreen` ; route sans écran ⇒ `Fallback\UnavailableScreen` ;
      redirection sans écran ⇒ conservée (curl `-L` la suit) avec un corps texte ; écran qui plante ⇒ 500 texte.
    - Rendu : `App\Terminal\Canvas` (`wrap`, `center`, `box`, `table`, `rule`, `title`, `style`, `render`) mesure
      la largeur visible (ANSI ignoré, emoji = 2 colonnes) ; `render()` garantit ≤ 80 colonnes.
    - Tests : trait `Tests\Concerns\InteractsWithTerminal` (`getTerminal`, `postTerminal`, `assertTerminalScreen`).
- Les POST d'un client terminal sont exemptés de CSRF (eux seulement) et restent limités en débit.
- Toutes les réponses portent `Vary: User-Agent, Accept` (sinon un cache servirait du texte aux navigateurs).
- **Visite interactive** (`curl -sL https://<site>/go | sh`, spec
  `docs/superpowers/specs/2026-12-04-curl-live-design.md`) : `/go` sert `resources/terminal/go.sh` (POSIX,
  ~130 lignes commentées ; base = `config('app.url')`, `?calme` ou `MUSEE_CALME=1` = sans animation ni bip).
  Le script lit les touches sur `/dev/tty`, garde la session dans une jarre de cookies temporaire et remet le
  terminal en état à la sortie (`trap` EXIT INT TERM HUP : `stty`, curseur, écran alternatif).
    - `ServeTerminalClients` ne remplace **jamais** `/go` ni `/live/*` ; une erreur sous `/live` reçoit l'image
      live « Oups » (`LiveResponse::guard`, touches `r=RETRY q=QUIT`), jamais l'écran classique.
    - Requête du script : `X-Musee-Cols` / `X-Musee-Lines` (taille, relue à chaque requête ; bornée à
      80–120 × 24–60, « Agrandis ta fenêtre » en dessous de 80 × 24), `X-Musee-Touche` (la touche),
      `X-Musee-Calme: 1`, `X-Musee-If: <etag>` (rafraîchissement) ; une phrase tapée après `:` part en
      POST `q=…` vers `X-Musee-Input`.
    - Réponse (`App\Terminal\Live\LiveResponse`) : `text/plain; charset=utf-8`, une ou plusieurs images
      `App\Terminal\Live\Frame` (chacune commence par `ESC[H ESC[2J` et fait exactement `lines` lignes ≤ `cols`,
      sans saut de ligne final), en-têtes `X-Musee-Keys` (`left=GET:/live/annee/2025 v=POST:/live/annee/2026/vote
      q=QUIT`, généré par `App\Terminal\Live\KeyMap`, la même liste que la barre du bas ; vide = le script
      sort), `X-Musee-Input`, `X-Musee-Refresh` (10 s), `X-Musee-Etag` ; **204** sans corps si `X-Musee-If` vaut
      l'etag. Touches : un caractère imprimable ou `left right up down enter esc` ; cibles `GET:`, `POST:`,
      `QUIT`, `RETRY`. 120 s sans touche : le script appelle `/live/au-revoir` et sort.
    - **Dérogation** : les déplacements de curseur et l'effacement d'écran sont permis **uniquement** sous
      `/live` (jamais lus en copie enregistrée) ; le curl classique reste en SGR seul (design.md § 12).

### 9.5 Événements front (`resources/js/lib/events.ts`)

```ts
type MascotMood =
    | 'neutral'
    | 'happy'
    | 'teasing'
    | 'sly'
    | 'menacing'
    | 'glitch';

type MuseumEvents = {
    'museum:room-entered': { year: number; era: number };
    'museum:era-changed': { from: number; to: number };
    'museum:travel': { from: number; to: number };
    'museum:exhibit-opened': { year: number };
    'user:idle': { seconds: number };
    'app:error': {
        kind: 'not-found' | 'network' | 'server' | 'validation';
        message?: string;
    };
    'app:success': { kind: 'vote' | 'purchase'; detail?: string };
    'mascot:say': {
        text: string;
        mood?: MascotMood;
        priority?: 'low' | 'high';
    };
    'finale:start': Record<string, never>;
    'finale:end': { outcome: 'human' | 'skipped' };
};
```

Toute fonctionnalité peut faire parler la mascotte avec `emit('mascot:say', …)` sans dépendre de son code.

Malice (MAS-03, `resources/js/features/mascot/malice.ts`) : selon l'année affichée, la mascotte pose sur `<html>`
l'attribut `data-malice` (0–5) et la variable CSS `--glitch` (0 avant 2026, puis 0,25 → 1 en 2046). Les décors
peuvent s'en servir pour faire « clocher » un détail (design.md § 5), jamais au détriment de la lisibilité.

### 9.6 Répliques de la mascotte (`resources/content/mascot/lines.json`)

```json
{
    "name": "Kairo",
    "contexts": {
        "room-entered": {
            "0": ["Bienvenue en {year} ! Ici : {title}."],
            "1": ["…"],
            "5": ["…"]
        },
        "idle": { "0": ["…"] }
    },
    "finale": {
        "takeover": ["…"],
        "questions": [
            { "year": 2012, "question": "…", "answers": ["…"], "hint": "…" }
        ],
        "resolution": ["…"]
    },
    "terminal": { "greeting": { "0": ["…"] } }
}
```

Contextes : `first-visit`, `room-entered`, `era-changed`, `travel`, `exhibit-opened`, `idle`,
`error.not-found`, `error.network`, `success.vote`, `success.purchase`, `help.gestures`, `help.menu`,
`help.unvisited`. Variables : `{year}`, `{title}`, `{prompt}` (ce que le visiteur a tapé dans l'intro).
Répliques ≤ 140 caractères.
`terminal.chat.<sujet>` (`bonjour`, `merci`, `qui`, `perdu`, `futur`, `ia`, `musee`, `vexe`, `konami`, `repli`), par
malice 0–5 : réponses de Kairo aux phrases tapées dans la visite interactive (`POST /live/commande`) ; les
mots-clés de chaque sujet sont dans `App\Terminal\Live\CommandInterpreter`, `repli` reçoit `{prompt}`.

### 9.7 Raccourcis clavier

← → (et molette) une année à la fois (design.md § 7) · `M` ouvre le menu des années · `Échap` ferme menu,
bulle ou finale. Les raccourcis à une lettre ne sont actifs que hors champ de saisie et sont désactivables
(WCAG 2.1.4).

### 9.8 « Cerveau » de Kairo : phrases pré-écrites, sans IA générative (CAS-04, SHP-04)

- **Décision d'équipe : aucun appel à un modèle d'IA.** Pas de fournisseur, pas de clé API, pas de variable
  d'environnement, pas de requête réseau sortante.
- `App\Ai\MascotBrain` choisit et assemble des **textes écrits à l'avance** (fichiers JSON dans
  `resources/content`), selon l'objet, l'année, le niveau de malice et, pour la boutique, le niveau
  débutant ↔ expert. Le choix est **déterministe** (même entrée, même sortie), donc facile à tester.
- Le tri des avis (`rankReviews`) se fait par règles simples (mots-clés, longueur, note), sans IA.
- API (`App\Ai\MascotBrain`, résolu par le conteneur ; niveaux `MascotBrain::LEVELS` = `beginner` | `expert`,
  sinon `InvalidArgumentException`) :
    - `bluffAbout(Exhibit): string` — le `mascot.bluff` de la fiche s'il existe, sinon un modèle de `brain.json`
      au ton de la malice de l'année (`{title}`, `{year}`, `{other_year}` = une date volontairement fausse) ;
    - `explainFor(string $level, string $text): string` — intro du niveau + texte ; en `beginner`, chaque terme
      du glossaire est expliqué entre parenthèses à sa première apparition ;
    - `rankReviews(list<array> $reviews, string $level): list<array>` — avis triés (tri stable) ; champs lus :
      `rating` (0–5, défaut 3) et `text` (ou `body`, `comment`) ; les autres champs sont rendus tels quels.

### 9.9 Boutique caméléon (`resources/content/shop/`, CNT-06, piste SHP)

- `decathlon/{velo,chaussettes}.json` : flux bruts du défi Decathlon (dépôt `Weamix/nuit_info_2026_decathlon_smart_description`),
  conservés tels quels, **lus côté serveur seulement** (370 Ko : jamais importés par le front).
- `catalog.json` : extrait utile, seule source de la boutique (`App\Shop\Catalog`).

```json
{
    "notice": "Prix affichés à titre indicatif…",
    "sources": {
        "decathlon": "https://github.com/…",
        "snapshot": "2026-11-16"
    },
    "products": [
        {
            "slug": "velo-gravel-grvl-af-apex",
            "source": "decathlon",
            "profile": "technical",
            "era": 3,
            "title": "Vélo gravel GRVL AF, SRAM Apex 1x12",
            "brand": "VAN RYSEL",
            "tagline": "Cadre alu, fourche carbone, pneus de 45 mm, 10,88 kg en M.",
            "price": {
                "amount": 1149.99,
                "previous": 1349.99,
                "currency": "EUR"
            },
            "sections": [
                "geometry",
                "components",
                "size-guide",
                "…",
                "reviews"
            ],
            "texts": { "beginner": "…", "expert": "…" },
            "data": { "geometry": {}, "components": {}, "…": {} },
            "reviews": [
                {
                    "author": "Avis d'exemple · cyclotouriste",
                    "rating": 5,
                    "text": "…",
                    "demo": true
                }
            ],
            "related": ["chaussettes-rs-100-lot-de-3", "/annee/2010"],
            "url": "https://www.decathlon.fr/p/…"
        }
    ]
}
```

- `profile` : `everyday` | `technical` | `collector` | `futuristic` ; `era` : 1–4 (thème `data-era` de la fiche) ;
  `source` : `decathlon` | `musee`.
- **Slugs figés** : `chaussettes-rs-100-lot-de-3` (everyday), `velo-gravel-grvl-af-apex` (technical),
  `replique-smartphone-tactile-2007` (collector, ère 1), `maquette-helicoptere-martien-2021` (collector, ère 2),
  `bouture-de-kelp-2040` (futuristic, ère 4).
- `sections` : clés **ordonnées** ; chaque clé est rendue par `<clé>.section.tsx` (n'importe quel sous-dossier de
  `resources/js/components/shop`), avec les props `{ product, data: product.data[clé] }`. Clé sans composant = ignorée.
- `price` : affichage seulement (**aucun paiement**). Champs optionnels : `previous`, `discountRate`, `until`,
  `perUnit` + `unitLabel`, `note`.
- `reviews[]` : `demo: true` = avis d'exemple rédigé par l'équipe, à afficher comme tel (design.md § 10.1).
  La note réelle Decathlon (moyenne + nombre d'avis) est dans `data.reviews` : `{source, rating, count}`.
- `related[]` : slug d'un autre produit ou URL de salle `/annee/AAAA`.
- Données par section (extraites des flux Decathlon, à lire dans `catalog.json`) :
    - chaussettes : `lots` (`pairsPerLot`, `variants[]` couleur/prix/`skus[]` taille, dispo, poids), `reinforced-zones`
      (`zones[]`, `benefits[]`), `size-guide` (`kind: "shoe"`, pointures), `care` (symboles, conseils),
      `climate` (`total` + `breakdown[]` en kg CO2e), `second-life` (`tips[]`), `accessories` (`items[]` :
      `label`, `why`, et `slug` ou `href`), `reviews` ;
    - vélo : `geometry` (`bySize[]` cintre, potence, manivelle, tige), `components` (`groups[]`), `size-guide`
      (`kind: "height"`, `minCm`/`maxCm`), `terrain` (surfaces, pression 2,5–3,5 bar, charge 110 kg),
      `weight-by-size`, `stock-by-size` (dispo et nombre de magasins par taille), `workshop` (garanties,
      entretien, contenu du carton, notice), `second-life`, `accessories`, `reviews` ;
    - souvenirs : `provenance` (`year`, `room`, `place`, `excerpt`), `certificate` (`series`, `number`, `total`,
      `signedBy`), `future-specs` (`specs[]`, `kairo`).

## 10. Décisions (HUM-01, HUM-03, HUM-04, HUM-06 — 4 décembre 2026)

- **Nom** : « Le Musée des Réussites » ; **mascotte** : Kairo, le sablier à pixels de la planche ART-05.
- **Collection** : la liste du § 5 fait foi. L'objet 2025 (CNT-02) : le traité sur la haute mer des Nations unies.
- **Finale 2046** : validée telle que décrite au § 6 (3 questions avec indices, toujours sautable).
- **Prototype `musee-v3.html`** : il n'est pas disponible, on s'en passe. Pour le mouvement, `design.md` et le
  couloir déjà porté par MUS-01 font foi.
- **IA de Kairo** : **pas d'IA générative**, uniquement des phrases pré-écrites (voir § 9.8). Le README de
  rendu (OPS-06) déclare seulement l'usage d'agents de code pendant le développement.
- **Défis** : l'équipe est inscrite aux défis visés (HUM-04).
- **Casino (défi CGI)** : reste **en pause** (décision d'équipe antérieure, inchangée).
- URL publique alwaysdata : **https://projet-nuit-info.alwaysdata.net** (déployée à chaque push sur `master`
  si la CI passe ; base SQLite persistante hors du dossier déployé, migrations lancées au déploiement).
