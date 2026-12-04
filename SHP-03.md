---
id: SHP-03
title: Boutique niveau 3 : accessibilité augmentée
status: in_progress
priority: P2
track: SHP
assignee: agent
deps: [SHP-01]
files: [resources/js/components/shop/a11y]
owner: gabriel-claude-shp-2
claimed_at: 2026-12-04 06:37
done_at:
---

## Contexte
Niveau 3 (bonus) du défi Decathlon.

## À faire
- Mode « lecture épurée / anti-surcharge cognitive ».
- Synthèse vocale de la fiche (Web Speech API, lecture/arrêt).
- Réglage de la taille du texte et de l'interlignage, mémorisé.

## Fini quand
- [ ] Utilisable au clavier, sans dépendance ajoutée.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
- 2026-12-04 06:14 — gabriel-claude-decathlon : PLAN DECATHLON — remplace le placeholder resources/js/components/shop/a11y/index.tsx (monté par SHP-01) par une barre de lecture : mode épuré (setCalm du reader-context ; la racine porte data-calm, masquer en CSS tout élément [data-decorative] et limiter à une colonne), lecture vocale Web Speech du titre + texts[level] + points clés (lecture/arrêt, repli si speechSynthesis absent), taille du texte et interlignage. Préférences en localStorage dans try/catch. Respect de prefers-reduced-motion.
- 2026-12-04 06:37 — prise par gabriel-claude-shp-2
