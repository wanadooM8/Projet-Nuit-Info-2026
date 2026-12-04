# Le Musée des Réussites 2006 → 2046

Nuit de l'Info 2026. Sujet : « en saisissant n'importe quoi dans le prompt d'une obscure IA, vous vous êtes
retrouvé projeté vingt ans dans le futur ».

Notre site **est** ce voyage. On arrive en 2026 au milieu d'un couloir de musée : à gauche le passé réel
(2006 → 2025), à droite le futur imaginé (2027 → 2046). Une salle par année, un objet par salle, 41 salles.
Le guide, Kairo, est l'IA obscure du sujet : serviable en 2006, de plus en plus malicieux, il prend le contrôle
du musée en 2046. Le visiteur répond à trois questions sur les objets vus pour rendre la main à l'Humanité.

- **Site** : https://projet-nuit-info.alwaysdata.net
- **En terminal** : `curl -sL https://projet-nuit-info.alwaysdata.net`
- **Maquette de référence** : [`docs/maquettes/les-4-salles.png`](docs/maquettes/les-4-salles.png)

![Les quatre salles du musée (maquette)](docs/maquettes/les-4-salles.png)

## Visiter en 30 secondes

| Pour tester…               | Faire                                                              |
| -------------------------- | ------------------------------------------------------------------ |
| Le couloir                 | Glisser, molette, flèches ← → ou boutons ronds en bas à gauche     |
| Sauter à une année         | Cliquer l'étiquette d'époque en haut à gauche, ou touche `M`       |
| Sauter à une époque        | Cliquer un quart du cadran en haut à droite (06 · 16 · 26 · 36)    |
| Lien direct vers une salle | `/annee/2012` (même adresse dans le navigateur et dans `curl`)     |
| La finale                  | Aller en 2046 : https://projet-nuit-info.alwaysdata.net/annee/2046 |
| Le plan textuel            | `/plan`                                                            |

## Défis

### Mascotte d'antan (CESI) — Kairo

Kairo est un petit sablier dont le sable est fait de pixels et dont l'écran sert de visage. Personnage 100 %
original, dessiné en SVG dans le style du musée.

- **Il réagit** à l'arrivée dans une salle, au changement d'époque, au vote et aux erreurs.
- **Il change avec le temps** : en 2006 il est content et un peu ringard ; à partir de 2026 il devient sournois ;
  en 2040 son sable rougit, son écran se fissure, et il commence à mentir sur les objets… avant d'avouer
  (« …je plaisante. Quoique. »). Comparer `/annee/2006`, `/annee/2026` et `/annee/2044`.
- **Il prend le contrôle en 2046** : fausse alerte, salle virée au rouge, puis trois questions avec indices.
  Bonne réponse ou pas, on peut toujours continuer ; on rentre en 2026 avec le Pacte de 2046.
- **On le contrôle** (bas droite) : « Faire taire », « Réduire », « Réglages » avec un curseur
  **muette ↔ discrète ↔ normale ↔ bavarde** et un **mode Clippy** (insistant, pour comparer). Réglages mémorisés
  dans le navigateur.
- **Accessible** : bulle lue par les lecteurs d'écran (`role="status"`), tout au clavier, `Échap` ferme la bulle
  ou saute la finale, aucune animation si « réduire les animations » est activé, aucun son.

### curl-moi ça (Othila) — le musée en terminal

Le même musée, servi en texte 80 colonnes à `curl`, `wget`, HTTPie… (détection par User-Agent ou
`Accept: text/plain`).

```bash
curl -sL https://projet-nuit-info.alwaysdata.net
```

```bash
curl -sL https://projet-nuit-info.alwaysdata.net/annee/2019
```

```bash
curl -sL https://projet-nuit-info.alwaysdata.net/plan
```

```bash
curl -sL -d "" https://projet-nuit-info.alwaysdata.net/annee/2019/vote
```

- Le vote ♥ depuis le terminal est compté avec ceux du site web (même base).
- `?nocolor` (ou la variable `NO_COLOR`) coupe les couleurs ; `?format=txt` affiche la version texte dans un
  navigateur.
- Chaque réponse porte `Vary: User-Agent, Accept`, pour qu'aucun cache ne serve du texte à un navigateur.

### Description Produit Caméléon (Decathlon) — la boutique du musée

La boutique (`/boutique`) présente des objets dont la fiche change de mise en page, de discours et de fonctions
selon le produit. Les textes « débutant ↔ expert » sont écrits à l'avance et choisis par des règles (aucune IA
générative). _État au moment du rendu : voir le tableau des tâches, piste SHP._

### GreenSkill (Salvia)

Skill `greenskill-analyser` pour agent de code, appliqué à notre propre code. _État au moment du rendu : piste
GRN._

Ce que le site fait déjà pour la sobriété : décor tout en CSS/SVG (aucune image bitmap ni vidéo), une seule
police, seules les salles proches (±3 années) sont rendues, les animations s'arrêtent quand l'onglet est caché.

### All in sur l'UX (CGI)

**En pause** (décision d'équipe) : le casino n'est pas livré.

## Accessibilité

Objectif WCAG 2.2 AA : tout au clavier (← →, `M`, `Tab`, `Entrée`, `Échap`), focus visible, raccourci `M`
désactivable dans le menu des années (critère 2.1.4), `prefers-reduced-motion` respecté partout, plan textuel
`/plan`, contrastes vérifiés pour chaque époque.

## Usage de l'IA

- **Dans le site : aucune IA générative.** Kairo et la boutique choisissent des phrases écrites à l'avance
  (fichiers JSON dans `resources/content`), selon l'année, l'objet et le niveau de malice. Aucun appel à un
  modèle, aucune clé d'API.
- **Pendant le développement** : l'équipe a travaillé avec des agents de code (Claude Code, Antigravity),
  coordonnés par un tableau de tâches partagé (`tasks/`, branche git `tasks`). Les décisions de récit, de design
  et de contenu ont été validées par les humains de l'équipe (`SPEC.md` § 10).

## Technique

- Laravel 13 (PHP 8.4), Inertia v3 + React 19, Tailwind CSS 4, Vite ; SQLite.
- Contenu : une fiche JSON par année dans `resources/content/exhibits/` (lue par le site **et** par la version
  terminal) ; `php artisan museum:check-content` vérifie les 41 fiches.
- Déploiement : chaque push sur `master` passe la CI (lint, types, PHPStan, tests) puis part sur alwaysdata.
- Documents : [`design.md`](design.md) (visuel, fait loi), [`SPEC.md`](SPEC.md) (récit et contrats),
  [`tasks/README.md`](tasks/README.md) (organisation).

```bash
composer install && npm install
cp .env.example .env && php artisan key:generate && php artisan migrate
composer run dev
```

## Équipe

Gabriel Dunogue, Ethan Bernier, Mateo Chambon--Rango, Jules Mangel, PimRevers.

## Crédits et licences

- Code : © l'équipe, Nuit de l'Info 2026.
- Illustrations, mascotte et décors : créations originales de l'équipe (SVG/CSS).
- Police : Instrument Sans (SIL Open Font License).
- Faits historiques : sources citées dans chaque fiche (`sources`), textes reformulés.
