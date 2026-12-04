---
name: greenskill-analyser
description: "Détecte puis corrige les structures de code qui sur-consomment (mémoire, CPU, E/S, réseau) dans ce projet Laravel + Inertia/React. À utiliser quand l'utilisateur demande « réduis la consommation de … », « rends … plus sobre », « éco-conception », « GreenSkill », ou tape /greenskill-analyser, avec ou sans chemin (ex. « réduis la consommation de resources/js »). Produit un rapport classé par sévérité (fichier:ligne, pourquoi ça consomme, gain estimé), puis applique les correctifs acceptés."
license: MIT
metadata:
  author: equipe-nuit-info-2026
---

# GreenSkill : analyser et réduire la consommation du code

Défi GreenSkill (Salvia), Nuit de l'Info 2026. Le skill cherche les structures de code qui font travailler
la machine pour rien (calcul, mémoire, disque, réseau), explique pourquoi, chiffre le gain, puis corrige.

## Déroulé

1. **Périmètre** : le chemin donné par l'utilisateur (`resources/js`, `app/`…), sinon tout le projet hors
   `vendor/`, `node_modules/`, `public/build/`.
2. **Détection** : pour chaque domaine concerné, lire le fichier de règles et lancer ses recherches `grep`
   (ou `rg`). Une occurrence n'est pas une preuve : **ouvrir le code autour** et vérifier que le cas
   s'applique (une boucle sur 4 éléments n'est pas un problème ; un rAF arrêté quand rien ne bouge non plus).

    | Domaine                                     | Fichier de règles          | Quand le lire                    |
    | ------------------------------------------- | -------------------------- | -------------------------------- |
    | PHP / Laravel (BDD, fichiers, sessions)     | `rules/php-laravel.md`     | `app/`, `routes/`, `config/`     |
    | React / TypeScript (rendus, boucles, timers)| `rules/react-ts.md`        | `resources/js/**/*.ts(x)`        |
    | CSS, animations, images, polices            | `rules/css-assets.md`      | `resources/css`, `*.css`, `public/` |
    | Réseau et cache HTTP                        | `rules/network.md`         | requêtes front, réponses serveur |

3. **Rapport** (avant toute modification), du plus grave au moins grave :

    ```text
    GreenSkill · <périmètre> · <date>
    [ÉLEVÉ]  resources/js/components/x.tsx:42  rAF jamais arrêté
             Pourquoi : 60 rendus/s même quand rien ne bouge, CPU/GPU actifs en permanence.
             Gain estimé : ~100 % du CPU de la page au repos.
             Correctif : arrêter la boucle quand la cible est atteinte (voir rules/react-ts.md § R3).
    [MOYEN]  …
    [FAIBLE] …
    Total : n problèmes (é élevés, m moyens, f faibles). Rien trouvé pour : <règles sans résultat>.
    ```

    Sévérité : **élevé** = coût continu ou proportionnel au trafic (boucle infinie, N+1, polling, rien en
    cache) ; **moyen** = coût à chaque interaction ou chargement ; **faible** = gain marginal ou ponctuel.
    Le gain est une estimation honnête (ordre de grandeur, « × requêtes », « Ko par visite ») : ne jamais
    inventer de chiffre précis non mesuré.

4. **Correctifs** : proposer l'avant/après de chaque point et **demander l'accord** avant d'éditer
   (« tout », « seulement les élevés », une liste). Appliquer, puis vérifier : tests ciblés
   (`php artisan test --compact --filter=…`), `npm run check`, `npm run types:check`, `npm run build`.
   Un correctif qui change le comportement visible (animation retirée, contenu différé) se signale.

5. **Bilan** : liste des correctifs appliqués, ce qui reste, et une mesure quand elle est simple
   (poids du build `public/build/assets`, nombre de requêtes SQL d'une page avec `DB::listen`, poids d'un SVG).

## Principes

- Le code le plus sobre est celui qui ne tourne pas : arrêter, différer, mettre en cache, ne pas charger.
- Ne jamais dégrader l'accessibilité pour gagner quelques octets (`prefers-reduced-motion` reste respecté,
  les textes alternatifs restent).
- Ne pas ajouter de dépendance pour optimiser : ce projet n'en ajoute pas sans accord humain.
