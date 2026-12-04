---
id: GRN-02
title: Passer GreenSkill sur le projet + rapport avant/après
status: done
priority: P2
track: GRN
assignee: agent
deps: [GRN-01, MUS-01, MUS-03]
files: []
owner: gabriel-claude-2
claimed_at: 2026-12-04 05:08
done_at: 2026-12-04 05:11
---

## Contexte
Démontrer le skill sur le code réel (exigence du défi).

## À faire
- Lancer `/greenskill-analyser` sur le projet.
- Appliquer les correctifs sûrs ; pour les fichiers d'une tâche en cours, `add` une tâche au lieu de toucher.
- Mesurer avant/après : poids JS/CSS du build, requêtes par page, requêtes SQL par page.

## Fini quand
- [ ] Rapport avant/après dans la note du `done`.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
- 2026-12-04 05:08 — prise par gabriel-claude-2
- 2026-12-04 05:11 — terminée par gabriel-claude-2 (HEAD c5d981e) — GreenSkill appliqué au projet (rapport du skill : voir GRN-01). Correctifs sûrs appliqués : (1) lines.json (répliques de Kairo, 30 Ko) chargé à la demande via features/mascot/lines.ts (chunk séparé, en cache) au lieu d'être importé par la mascotte, l'intro, les aides et la finale ; le moteur retient la 1re salle en attendant ; (2) finale 2046 découpée : déclencheur léger dans le layout, boîte de dialogue + CSS chargées seulement à l'arrivée en 2046.
AVANT → APRÈS (npm run build) : JS commun app.js 424,89 Ko (gzip 135,51) → 396,94 Ko (gzip 125,19), soit −28 Ko / −10,3 Ko gzip à chaque première visite ; nouveaux chunks à la demande : lines 22,0 Ko (gzip 8,1), finale 6,7 Ko (gzip 2,9). SQL : 1 requête sur /annee/{y}, 0 sur /plan (rien à gagner). Requêtes réseau par page : +1 petite requête différée (lines) après l'affichage.
Non fait (signalé par le skill) : animations infinies de l'objet et de Kairo (coupées en reduced-motion, repaint continu sinon) ; app.js reste dominé par React/Inertia. Vérifié au navigateur : Kairo parle en 1re salle, intro reprend le prompt, finale s'ouvre et se saute.
