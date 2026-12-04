---
id: SHP-03
title: Boutique niveau 3 : accessibilité augmentée
status: done
priority: P2
track: SHP
assignee: agent
deps: [SHP-01]
files: [resources/js/components/shop/a11y]
owner: gabriel-claude-shp-2
claimed_at: 2026-12-04 06:37
done_at: 2026-12-04 06:39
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
- 2026-12-04 06:39 — terminée par gabriel-claude-shp-2 (HEAD 3a51d5e) — components/shop/a11y : barre « Confort de lecture » sous le hero. Lecture épurée = setCalm (article[data-calm] : une colonne max 42rem, svg/img décoratifs des sections et mobilier de la salle masqués ; tout élément [data-decorative] aussi). Voix = Web Speech (fr-FR) : titre, accroche, prix, texte du niveau, puis plan des sections ; message si aucune voix/API. Taille du texte = font-size racine (rem) 100/118,75/137,5 %, interligne aéré via article[data-spacing]. Préférences localStorage 'musee.boutique.a11y' (try/catch), restaurées à l'arrivée.
