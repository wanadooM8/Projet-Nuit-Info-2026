# Visite interactive en curl : `curl -sL …/go | sh`

Date : 2026-12-04 · Piste : TRM · Défi : « curl-moi ça » (Othila)

## 1. Intention

Le jury tape `curl -sL https://projet-nuit-info.alwaysdata.net` et reçoit un écran texte. Le curl classique
devient beau et lisible grâce à la série « Curl joli » (TRM-10 → TRM-22), déjà planifiée. Il manque l'effet
« waouh » : **visiter le musée comme dans une vraie application**, en passant d'une page à l'autre avec des
touches (← →, lettres) sans recopier une seule commande.

Le jury passe d'abord (2 premières minutes : effet immédiat), puis le visiteur, qui doit pouvoir faire la
visite complète des 41 salles confortablement.

## 2. Objectifs, non-objectifs, anti-objectifs

**Objectifs**

- Un mode « live » lancé par `curl -sL https://projet-nuit-info.alwaysdata.net/go | sh` : écran plein
  terminal redessiné à chaque page, navigation au clavier, taille adaptée au terminal.
- Moments forts : accueil animé, transitions entre les années, vote ♥ et présence des autres visiteurs en
  direct, prise de contrôle de 2046 avec un faux plantage, finale (les 3 questions du web), easter eggs.
- Le curl classique annonce le mode live en tête de l'accueil, et la salle 2046 classique joue un plantage
  animé qui invite au mode live.

**Non-objectifs**

- Refaire le curl classique : c'est la série Curl joli (TRM-10 → 22), dont on réutilise les composants.
- Un client natif, Windows PowerShell en mode live, une IA générative pour Kairo.

**Anti-objectifs** (raté même si « ça marche »)

- Un script long ou obscur que le jury n'ose pas exécuter. Le script doit tenir en ~120 lignes lisibles,
  commentées en français.
- Un terminal laissé cassé après la sortie (écho coupé, curseur caché) : il faut toujours tout restaurer, y
  compris sur Ctrl+C.
- Des touches qui ne répondent pas, ou un écran qui « saute » : une touche donne un écran en < 1 s.
- Des liens OSC 8 ou des effacements d'écran dans le curl **classique** : ils sont interdits par la règle
  « SGR uniquement » de la série Curl joli, parce que le jury lit une copie enregistrée.

## 3. Contraintes constatées

- **Hébergement alwaysdata, PHP en `cgi-fcgi`** : un essai en prod (commit `c3e417f`, retiré en `510d55e`)
  a montré que PHP ne reçoit le corps d'une requête qu'**une fois l'envoi terminé**. Le duplex `curl -T.` est
  donc impossible dans Laravel. Le streaming **descendant**, lui, fonctionne (`TravelScreen` l'utilise déjà).
- Avec `curl … | sh`, l'entrée standard du shell est le script lui-même : **les touches se lisent sur
  `/dev/tty`**.
- Le script doit tourner en shell **POSIX** (dash sous Ubuntu, bash/zsh sous macOS, Git Bash et WSL sous
  Windows).
- Règles de la série Curl joli (tâche TRM-11) : glyphes ASCII + WGL4 seulement (ni ★ ☰ ▸ ╭ ni emoji),
  couleurs uniquement via les jetons de `App\Terminal\Theme`, ne jamais supposer la couleur du fond.
- Cache `file`, sessions `file`, SQLite (`.env.example`). Le vote existant (`VoteController`) accepte une fois
  par session et par année, avec `throttle:20,1`.
- Le vote et la finale existent déjà côté web : les réponses de la finale sont dans
  `resources/content/mascot/lines.json` (`finale.takeover`, `finale.questions[].answers|hint`,
  `finale.resolution`), et la tolérance des réponses est dans `resources/js/components/finale/answers.ts`.

## 4. Approches envisagées

|         | Approche                                                                                                                           | Pour                                                                                                                                                                                                           | Contre                                                                                                                             |
| ------- | ---------------------------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------- |
| **A ✔** | **Script mince piloté par le serveur** : le script affiche ce que Laravel renvoie, et la réponse indique quelles touches mènent où | Toute la logique est en PHP (testable, réutilise `Canvas`, `Ui\*`, `Kairo`). Un nouvel écran ne change pas le script. Le script est court, donc lisible par le jury. On peut répartir le travail entre agents. | Un aller-retour réseau par touche (~100–300 ms)                                                                                    |
| B       | Gros script avec tout le musée embarqué                                                                                            | Instantané                                                                                                                                                                                                     | Affichage refait en shell (fragile, non testable). Le vote et la présence imposent quand même le réseau. Un gros script fait peur. |
| C       | Script qui connaît les écrans                                                                                                      | Un peu plus simple au départ                                                                                                                                                                                   | Chaque écran oblige à modifier le script, et les agents entrent en collision                                                       |
| —       | `curl -sNT.` (duplex, curl pur)                                                                                                    | Aucun script                                                                                                                                                                                                   | Impossible chez alwaysdata (§ 3). Écarté sur décision de l'utilisateur, sans tester un « programme utilisateur ».                  |

Choisie par l'utilisateur : **A**.

## 5. Le protocole live

### 5.1 Le script `GET /go`

- Route `live.script`, `text/plain; charset=utf-8`, servie à tous les clients (navigateur compris, pour
  qu'on puisse la lire). L'URL de base vient de `config('app.url')`. `?calme` produit un script avec
  `CALME=1` (sans animation, sans bip).
- Démarrage : il vérifie que `curl` et `/dev/tty` existent, sinon il affiche une phrase d'aide et sort. Il
  crée un dossier `mktemp -d` qui contient la jarre de cookies (`-b`/`-c` : la session Laravel = l'identité
  du visiteur) et le fichier d'en-têtes. Il installe un `trap` (EXIT INT TERM) qui restaure `stty`,
  réaffiche le curseur, quitte l'écran alternatif (`tput rmcup` si disponible) et supprime le dossier.
- Taille : `stty size </dev/tty`, sinon 80×24. Elle est relue avant chaque requête (fenêtre redimensionnée).
- Boucle :
    1. `curl -sS -N --max-time 15 -b jar -c jar -D headers -H 'X-Musee-Cols: …' -H 'X-Musee-Lines: …'
       [-H 'X-Musee-Calme: 1'] [-H 'X-Musee-Touche: …'] [-X POST --data-urlencode …] "$BASE$path"`.
       Le corps est envoyé **tel quel** sur le terminal, en flux (animations).
    2. Il lit dans `headers` `X-Musee-Keys`, `X-Musee-Input`, `X-Musee-Refresh`, `X-Musee-Etag`.
    3. Il attend une touche en mode brut : `stty -icanon -echo min 0 time N </dev/tty`, puis
       `dd bs=1 count=1`. Après ESC, il lit 2 octets de plus avec un délai très court : `ESC [ A/B/C/D` donne
       up/down/right/left, et ESC seul donne `esc`.
    4. Touche trouvée dans `X-Musee-Keys` : il appelle la cible. `QUIT` : il sort proprement.
    5. `:` ou `/` : il passe en mode ligne, affiche le prompt `musée> ` en bas, lit une ligne et l'envoie en
       POST `q=<ligne>` à `X-Musee-Input`.
    6. Aucune touche avant `X-Musee-Refresh` secondes (10 par défaut) : il redemande la page courante avec
       `-H 'X-Musee-If: <etag>'`. Le serveur répond **204** si rien n'a changé, et le script ne redessine rien.
    7. 120 s sans aucune touche : il appelle `GET /live/au-revoir` (Kairo dit au revoir) et sort.
    8. Erreur réseau ou statut ≥ 500 : il affiche une ligne d'erreur, et `r` réessaie ou `q` quitte.

### 5.2 Les réponses `/live/…`

- `text/plain; charset=utf-8`. Le corps contient une ou plusieurs **images** d'écran. Chacune commence par
  `ESC[H ESC[2J` et fait exactement `lines` lignes de `cols` colonnes au plus (bornées par le serveur :
  80 ≤ cols ≤ 120, 24 ≤ lines ≤ 60). C'est le seul endroit du projet où le serveur envoie des
  déplacements de curseur : ces URL ne sont jamais lues par le jury en copie enregistrée.
- Animation = plusieurs images envoyées en flux (`StreamedResponse`, `flush()`), **≤ 3 s au total**, au plus
  3 changements « flash » par seconde. Avec `X-Musee-Calme: 1`, seule la dernière image est envoyée.
- En-têtes :
    - `X-Musee-Keys: left=GET:/live/annee/2025 right=GET:/live/annee/2027 1=GET:/live/annee/2026/objet v=POST:/live/annee/2026/vote q=QUIT`
      (noms de touches : un caractère imprimable, ou `left right up down enter esc`).
    - `X-Musee-Input: /live/commande?depuis=/live/annee/2026` : là où partent les phrases tapées.
    - `X-Musee-Refresh: 10`, `X-Musee-Etag: <hash du contenu dynamique : votes, présence>`.
- `X-Musee-Touche` (envoyé par le script) : la touche qui a mené ici. Le serveur garde les 10 dernières en
  session pour repérer le Konami.
- Le middleware `ServeTerminalClients` **exclut par chemin** `go` et `live/*` (choix du rédacteur) : ces
  réponses ne sont jamais remplacées, qu'il s'agisse d'erreurs (404/500), de 204 ou de redirections 303. Les
  erreurs live ont leur propre image (« Oups », `r=RETRY q=QUIT`). La touche `RETRY` rejoue la dernière
  requête.
- Terminal plus petit que 80×24 (choix du rédacteur) : le serveur renvoie seulement une image à la taille
  réelle, « Agrandis ta fenêtre (actuellement C×L, il faut 80×24) », avec `r=RETRY q=QUIT`. Il ne renvoie
  jamais une image qui déborde.

### 5.3 Le cadre commun (`Frame`)

Chaque image a la même structure, ce qui donne l'impression d'une « vraie page » :

```text
 LE MUSÉE DES RÉUSSITES  ⌂ › Plan › 2026          ● ● ◘ ○   3 visiteurs · 1 ici
 ──────────────────────────────────────────────────────────────────────────────
 [1 Objet]  2 Histoire  3 Kairo  4 Le saviez-vous ?

   … contenu (hauteur = lines − 6) …

 ──────────────────────────────────────────────────────────────────────────────
 ← 2025   → 2027   ↑↓ onglets   m plan   v ♥ 12   : parler   ? aide   q quitter
```

- En haut : le nom du musée, le fil d'Ariane, le cadran des époques (couleurs des époques via `Band`) et la
  barre de présence. En bas : la barre des touches, générée **à partir de la même liste que
  `X-Musee-Keys`** (une seule source).
- Contenu trop long : il est coupé proprement, avec une dernière ligne `… suite : j` et un défilement j/k
  dans l'onglet (même mécanisme : `j=GET:…?ligne=20`).

## 6. Écrans live

| Route (nom)                                      | Écran                                                                                                                                                                         | Touches principales                                      |
| ------------------------------------------------ | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------- |
| `GET /live` (`live.home`)                        | Accueil animé : le logo s'allume, Kairo cligne des yeux et tape sa réplique lettre par lettre (≤ 2 s)                                                                         | `enter` entrer en 2026, `m` plan, `?` aide, `q`          |
| `GET /live/annee/{year}/{onglet?}` (`live.year`) | Salle à onglets : `objet` (podium + plaque), `histoire` (résumé + corps), `kairo`, `savoir`. Transition animée en changeant d'année, avec un glitch croissant selon la malice | `← →` années, `1-4` et `↑↓` onglets, `v` voter, `m`, `:` |
| `POST /live/annee/{year}/vote` (`live.vote`)     | Même salle, le ♥ se remplit. « Déjà voté » si déjà fait. Même compteur, même règle et même limite que `museum.vote`                                                           | —                                                        |
| `GET /live/plan/{year?}` (`live.map`)            | Frise par époque. `↑↓` déplace la sélection, `enter` entre dans la salle, `← →` change d'époque                                                                               |                                                          |
| `GET /live/aide` (`live.help`)                   | Toutes les touches, `?calme`, les commandes tapables                                                                                                                          |                                                          |
| `POST /live/commande` (`live.command`)           | Interprète la phrase (§ 7) et renvoie une image, ou une redirection 303 vers une page live                                                                                    |                                                          |
| `GET /live/finale/…` (`live.finale.*`)           | § 8                                                                                                                                                                           |                                                          |
| `GET /live/au-revoir` (`live.bye`)               | Kairo dit au revoir (selon sa malice). Aucune touche, le script sort                                                                                                          |                                                          |

- **Présence** : à chaque requête live, le cache retient `session → (année, horodatage)` sous un verrou
  `Cache::lock`, et on purge les entrées de plus de 120 s. Affichage : « N visiteurs dans le musée · M ici »
  (masqué si N = 1).
- **Vote en direct** : le compteur fait partie de l'ETag, donc le rafraîchissement de 10 s le met à jour si
  quelqu'un vote, sur le web ou en curl.

## 7. Commandes tapées et easter eggs

Après `:`, une lettre seule agit comme la touche correspondante. Sinon :

- Navigation : `aller 2031` / `2031`, `plan`, `aide`, `voter`, `quitter`.
- `ls` : liste des salles de l'époque courante, au format `ls -l` (droits `-rw-r--r--`, l'année, le titre).
- `cat kairo.txt` : le « journal » de Kairo, qui donne **un indice pour la finale** (les années des objets
  sur lesquels portent les 3 questions, dites à demi-mot). Il ne permet pas de court-circuiter la finale.
- Konami : `konami` tapé, ou la séquence ↑↑↓↓←→←→ b a repérée dans `X-Musee-Touche`. Kairo réagit (texte au
  choix du constructeur, ton selon la malice).
- Tout le reste : une réplique de Kairo choisie par **mots-clés** dans une nouvelle section
  `terminal.chat` de `lines.json` (par niveau de malice 0–5, avec des réponses de repli). Aucune IA.

**URL cachées du curl classique** (écrans texte, sans effacement d'écran) : `/2047` (« cette salle n'existe
pas… encore », en dérogation explicite au 404 de TRM-16), `/kairo/source` (faux code source de Kairo qui
nargue le visiteur), `/robots.txt` pour les clients terminal (Kairo s'adresse aux robots). Les textes sont
laissés au constructeur.

## 8. 2046 : prise de contrôle

- **Live** (`/live/annee/2046`) : le texte de la salle se corrompt (`App\Terminal\Effects\TextGlitch`),
  puis le cadre se déforme, puis un faux **kernel panic** (« Kernel panic – not syncing: KAIRO took
  control »), avec **un seul bip** (BEL), puis un écran noir, puis Kairo en grand avec une réplique de
  `finale.takeover`. Ensuite les **3 questions du web** : une par écran, `:` pour répondre (POST
  `/live/finale/{n}`, tolérance identique à `answers.ts`, portée en PHP), `i` pour l'indice, `s` pour
  passer (toujours possible, comme sur le web), puis le Pacte de 2046 en ASCII (`finale.resolution`) et
  `enter` pour revenir en 2026. Avec `calme` : pas d'animation, pas de bip.
  État de la finale **en session** (choix du rédacteur) : question courante, réponses données, finie ou
  passée. Le plantage et le bip ne se jouent qu'**une fois par session**. En revenant en 2046 ensuite, on
  reprend à la question en cours, ou on voit le Pacte si la finale est finie ou passée.
- **Classique** (`curl -sL …/annee/2046`) : le plantage est joué **en ajoutant des lignes**, sans effacer ni
  déplacer le curseur, ~3 s en flux, sans bip. Il se termine par Kairo : « Pour me vaincre, viens en vrai :
  `curl -sL …/go | sh` ». Le contenu de la salle (TRM-18) reste dessous.

## 9. Curl classique et Windows

- **Accueil classique** (après TRM-17) : un encadré `Sticker` juste sous le bandeau, « Visite interactive :
  `curl -sL https://projet-nuit-info.alwaysdata.net/go | sh` (Linux, macOS, Git Bash, WSL) ».
- **PowerShell 5.1** : `curl` y est un alias d'`Invoke-WebRequest`, dont l'User-Agent contient
  `WindowsPowerShell/`. Le client est détecté comme terminal et reçoit un écran court : « Tape `curl.exe
  -sL …` ; pour la visite interactive, ouvre Git Bash ou WSL. »

## 10. Accessibilité et éco-conception

- `?calme` sur `/go` ou `MUSEE_CALME=1` : aucune animation, aucun bip. Animations ≤ 3 s, au plus 3 flashs
  par seconde.
- Toutes les fonctions sont au clavier (par nature), et la barre de touches est toujours visible.
- Rafraîchissement en 204 quand rien n'a changé, déconnexion après 2 min, images à la taille du terminal
  seulement, aucun appel externe.

## 11. Contrats à mettre à jour

SPEC.md § 9.3 (routes `live.*`, `live.script`, URL cachées) et § 9.4 (protocole live du § 5 ; dérogation :
déplacements de curseur autorisés **uniquement** sous `/live`), dans le même commit que le code.

## 12. Tests

- PHPUnit : chaque route live (statut, `Content-Type`, `X-Musee-Keys` cohérent avec la barre affichée,
  images ≤ cols × lines, 204 avec un ETag inchangé, vote une fois par session, présence purgée, Konami,
  finale juste/fausse/passer, `calme` = une seule image et pas de BEL). `/go` : script servi, `sh -n` valide
  (sauté si `sh` est absent), URL de base correcte. PowerShell : UA `WindowsPowerShell/5.1` reçoit l'écran
  guide.
- Manuel : liste de vérification sur Linux (dash), macOS, Git Bash. Ctrl+C à chaque écran laisse un
  terminal sain (`stty -a` inchangé).

## 13. Découpage proposé (tâches TRM, en parallèle)

Ordre décidé par l'utilisateur : **le socle (TRM-23) démarre tout de suite** avec le `Canvas` existant, sans
attendre la série Curl joli. Les écrans (TRM-24 → 30) attendent ses composants. Priorité **P1** pour tout le
chantier live : le curl classique (palier éliminatoire, P0) reste devant.

| ID     | Contenu                                                                                                                                                                         | Dépend de              |
| ------ | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ---------------------- |
| TRM-23 | Protocole + script `/go` + `Frame` (avec le `Canvas` actuel) + exclusion dans le middleware + `/live/aide` + `/live/au-revoir` + écrans « erreur » et « trop petit » + SPEC § 9 | —                      |
| TRM-24 | Salle live à onglets + transitions                                                                                                                                              | TRM-23, TRM-13, TRM-14 |
| TRM-25 | Plan live navigable                                                                                                                                                             | TRM-23, TRM-12         |
| TRM-26 | Vote live + présence + rafraîchissement 204                                                                                                                                     | TRM-24                 |
| TRM-27 | Commandes tapées, `terminal.chat`, `ls`, `cat kairo.txt`, Konami                                                                                                                | TRM-23, TRM-13         |
| TRM-28 | Finale 2046 live (plantage, bip, 3 questions, Pacte)                                                                                                                            | TRM-24                 |
| TRM-29 | Accueil live animé                                                                                                                                                              | TRM-23, TRM-13         |
| TRM-30 | Classique : encadré `/go`, plantage 2046 classique, PowerShell, URL cachées                                                                                                     | TRM-17, TRM-18, TRM-23 |

## 14. Laissé au constructeur

Noms des classes sous `App\Terminal\Live\`, mise en commun de la logique de vote entre `VoteController` et
`live.vote`, textes des easter eggs et de `terminal.chat`, dessins ASCII du plantage et du Pacte, forme
exacte des transitions.
