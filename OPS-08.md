---
id: OPS-08
title: Recette du curl refait sur le site en ligne + copie enregistrée du jury
status: done
priority: P0
track: OPS
assignee: agent
deps: [TRM-17, TRM-18]
files: []
owner: gabriel-claude-curl-4
claimed_at: 2026-12-04 06:55
done_at: 2026-12-04 06:58
---

## Contexte
Après la refonte « curl joli » (TRM-17, TRM-18 ; vérifie aussi TRM-19, TRM-20, TRM-21 si elles sont livrées). Le jury lit d'abord une copie enregistrée des réponses (seules les couleurs sont rendues), puis regarde les animations en direct pour les 10 meilleures équipes. Même démarche qu'OPS-04, à **commencer au plus tard à 07:35**. Compte ≈ 20 min.

## À faire
- Une fois la CI verte et le site déployé : chaque commande de l'accueil contre `https://projet-nuit-info.alwaysdata.net` avec `curl -sL --max-time 10` et `time` : < 10 s (voyage < 3 s), ≤ 80 colonnes, UTF-8, aucun `<`, seulement des séquences SGR (`grep -P` sur la sortie brute), aucune ESC avec `?nocolor`.
- La copie du jury : `php artisan terminal:render --tout --html=…` (TRM-15) ou `aha`, regardée sur fond sombre et sur fond clair. Si les 256 couleurs passent mal, basculer le défaut sur `?couleurs=16` (une ligne dans `Theme`).
- Petits correctifs : fais-les (fichiers des tâches terminées) ; sinon `add` une tâche TRM. Colle les sorties `?nocolor` de l'accueil, de 2012 et de 2046 dans la note de `done`.

## Fini quand
- [ ] Toutes les commandes passent en ligne dans les limites ; copie HTML regardée.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-04 05:50 — créée par gabriel-claude-design
- 2026-12-04 06:55 — prise par gabriel-claude-curl-4
- 2026-12-04 06:58 — terminée par gabriel-claude-curl-4 (HEAD 1a93be9) — Recette en ligne après déploiement de 1a93be9 (TRM-17, TRM-18, TRM-19, TRM-20, TRM-21, CNT-09, CNT-10 en ligne), curl -sL --max-time 10 sur https://projet-nuit-info.alwaysdata.net, 18 commandes (toutes celles de l'accueil + ?nocolor, ?couleurs=16, 404) : toutes 200/404 text/plain; charset=utf-8, ≤ 80 colonnes, UTF-8 valide, aucun <, seulement des SGR (grep sur la sortie brute), aucune ESC avec ?nocolor, aucun caractère de contrôle, Vary: User-Agent,Accept sur les 18. Voyage 2046 2,3 s (< 3 s), voyage 2030 1,0 s, le reste < 0,5 s. Navigateur : / et /annee/2012 en text/html 200 (l'accueil web n'est pas touché).
Mesures :
accueil 200 0.132830s text/plain; charset=utf-8 OK (max 80 col., 39 lignes) 
accueil-nocolor 200 0.110077s text/plain; charset=utf-8 OK (max 80 col., 40 lignes) 
accueil-16 200 0.104225s text/plain; charset=utf-8 OK (max 80 col., 39 lignes) 
salle-courte-2026 200 0.434530s text/plain; charset=utf-8 OK (max 80 col., 52 lignes) 
salle-2012 200 0.255506s text/plain; charset=utf-8 OK (max 80 col., 57 lignes) 
salle-2012-nocolor 200 0.262992s text/plain; charset=utf-8 OK (max 80 col., 58 lignes) 
salle-2046 200 0.264158s text/plain; charset=utf-8 OK (max 80 col., 53 lignes) 
salle-2046-nocolor 200 0.265481s text/plain; charset=utf-8 OK (max 80 col., 54 lignes) 
plan 200 0.159925s text/plain; charset=utf-8 OK (max 80 col., 66 lignes) 
plan-nocolor 200 0.491318s text/plain; charset=utf-8 OK (max 80 col., 71 lignes) 
voyage-2046 200 2.330954s text/plain; charset=utf-8 OK (max 80 col., 83 lignes) 
voyage-2030-nocolor 200 1.072892s text/plain; charset=utf-8 OK (max 80 col., 63 lignes) 
mascotte 200 0.141637s text/plain; charset=utf-8 OK (max 80 col., 19 lignes) 
aide 200 0.123307s text/plain; charset=utf-8 OK (max 80 col., 53 lignes) 
aide-nocolor 200 0.257491s text/plain; charset=utf-8 OK (max 80 col., 54 lignes) 
vote-2026 200 0.214143s text/plain; charset=utf-8 OK (max 80 col., 20 lignes) 
erreur-404 404 0.143954s text/plain; charset=utf-8 OK (max 80 col., 16 lignes) 
erreur-404-nocolor 404 0.189443s text/plain; charset=utf-8 OK (max 80 col., 16 lignes) 
Copie du jury : php artisan terminal:render --tout --html=jury.html (53 écrans), regardée sur fond sombre et clair : aucune séquence signalée en rouge, les 256 couleurs passent (bandeaux, plaques, podiums, Kairo, frise) => défaut 256 gardé. Correctif fait pendant la recette : URL de source 2021 rognée par « … » (99c6094, TRM-18). Le vote de recette a ajouté 1 ♥ à 2026 en ligne.
RESTE (humain, HUM-07) : refaire curl -sL https://projet-nuit-info.alwaysdata.net depuis un autre réseau et regarder la copie sur un vrai terminal clair.
Accueil ?nocolor (en ligne) :
 Le Musée des Réussites · 2006 → 2046                ▒▒ ▒▒ ██ ▒▒  tu es en 2026
▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀

   ┌───────────────────────────────────────────────────────────────────────┐
   │ > n'importe quoi▌                                                     │░
   └───────────────────────────────────────────────────────────────────────┘░
    ░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░
   ░▒▓ ERREUR TEMPORELLE ▓▒░ projeté en 2026

   ▄   ▄▄▄   ▄   ▄ ▄ ▄ ▄▄▄ ▄▄▄▀▄▄▄
   █   █▄    █▀▄▀█ █ █ █▄▄ █▄  █▄
   █▄▄ █▄▄   █   █ █▄█ ▄▄█ █▄▄ █▄▄
   ▄▄  ▄▄▄ ▄▄▄   ▄▄  ▄▄▄▀▄ ▄ ▄▄▄ ▄▄▄ ▄▄▄ ▄▄▄ ▄▄▄ ▄▄▄
   █ █ █▄  █▄▄   █▄▀ █▄  █ █ █▄▄ █▄▄  █   █  █▄  █▄▄
   █▄▀ █▄▄ ▄▄█   █ █ █▄▄ █▄█ ▄▄█ ▄▄█ ▄█▄  █  █▄▄ ▄▄█

   Tu as tapé n'importe quoi dans le prompt d'une IA obscure : te voilà
   en 2026. 41 salles, une par année, une réussite humaine dans chacune :
   réelle avant 2026, imaginée après. Ton guide : Kairo, l'IA en question.

   ███████████
    █▒▓▓▓▓▓▒█
     █░▒▓▒░█
     ▄▄█▓█▄▄    ┌─ Kairo · malicieuse ────────────────────────────────────────┐
     █ ¬_¬ █   ◄│ Un terminal ! J'adore. Demandez une année, je vous dirai ce │
     ▀▀█▓█▀▀    │ que je veux que vous voyiez.                                │
     █░▒▓▒░█    └─────────────────────────────────────────────────────────────┘
    █▒▓▓▓▓▓▒█
   ███████████

   Une salle     curl -sL https://projet-nuit-info.alwaysdata.net/2026
   Le plan       curl -sL https://projet-nuit-info.alwaysdata.net/plan
   Voyage animé  curl -sL https://projet-nuit-info.alwaysdata.net/voyage/2046
   Kairo         curl -sL https://projet-nuit-info.alwaysdata.net/mascotte
   Voter ♥
     curl -sL -d "" https://projet-nuit-info.alwaysdata.net/annee/2026/vote
   L'aide        curl -sL https://projet-nuit-info.alwaysdata.net/aide
   Accueil       curl -sL https://projet-nuit-info.alwaysdata.net

   ⌂ Tu es à l'accueil, en 2026 · sans couleurs : ajoute ?nocolor
Salle 2012 ?nocolor (en ligne) :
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
Salle 2046 ?nocolor (en ligne) :
 ÉPOQUE 4 · La Terre réparée · 2036–2046          ○ ○ ○ ●  2046 · objet imaginé
▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀

          _______________            ▀▀█ █▀█ █ █ █▀▀
         | LE PACTE 2046 |           █▀▀ █ █ ▀▀█ █▀█
         | 1. Décider    |           ▀▀▀ ▀▀▀   ▀ ▀▀▀
         | 2. Vérifier   |
         | 3. Débrancher |          Le Pacte de 2046
         |_______________|          L'Humanité reprend la main et signe un pacte
            \o/   [o_o]             avec ses machines.
  ▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄
 ♣▀████████████████████████████▀    Le musée, puis le monde entier
  ♣ ▀████████████████████████▀  ♣
     ♣  ▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀

       ░░░░░░░░░░░░░░░░░░░░

    En 2046, Kairo prend le contrôle du musée, comme les IA avaient pris le
    contrôle de presque tout. Mais les humains n'ont rien oublié : ils
    savent observer, vérifier, coopérer. Ils reprennent les clés et signent
    le Pacte de 2046 : les IA aident, les humains décident, et tout peut
    être vérifié.

    Le Pacte tient en trois règles. Une : chaque décision importante est
    prise par des humains, qui peuvent toujours dire non.

    Deux : chaque IA explique ce qu'elle fait, et des citoyens tirés au sort
    peuvent tout vérifier.

    Trois : chaque IA a un interrupteur, et il est entre des mains humaines.
    C'est la réussite la plus importante du musée : celle qu'il reste à
    construire, à partir de 2026.

    ┌─ Le saviez-vous ? ──────────────────────────────────────────────────────┐
    │ Le musée t'a montré vingt réussites réelles : chacune est venue de gens │░
    │ qui ont observé, essayé, vérifié et travaillé ensemble.                 │░
    └─────────────────────────────────────────────────────────────────────────┘░
     ░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░

    ███████
     ▀▓▓▓▀   ┌─ Kairo · PRISE DE CONTRÔLE ──────────────────────────────────┐
     █×_×█  ◄│ Tu as repris les clés. Je l'avoue : je préfère être un guide │
     ▄▓▓▓▄   │ qu'un maître. Retourne en 2026, et construis la suite.       │
    ███████  └──────────────────────────────────────────────────────────────┘

    2006 ════════════════════♦═══════════════════● 2046  ● vous êtes en 2046
         └── 1 ───┘└── 2 ───┘└── 3 ───┘╚═══ 4 ═══╝       ♦ arrivée en 2026

  ♥ Votes pour 2046 : 0
  ◄ 2045   curl -sL https://projet-nuit-info.alwaysdata.net/annee/2045
  ≡ plan   curl -sL https://projet-nuit-info.alwaysdata.net/plan
  ♥ voter
    curl -sL -d "" https://projet-nuit-info.alwaysdata.net/annee/2046/vote
- 2026-12-04 06:58 — gabriel-claude-curl-4 : Correction : la recette a tourné deux fois en ligne, le vote de recette a donc ajouté 2 ♥ (pas 1) à la salle 2026.
