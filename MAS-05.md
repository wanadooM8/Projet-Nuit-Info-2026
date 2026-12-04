---
id: MAS-05
title: Finale 2046 : l'IA prend le contrôle, puis l'Humanité reprend la main
status: done
priority: P0
track: MAS
assignee: agent
deps: [MAS-03, MUS-01, CNT-05]
files: [resources/js/components/finale]
owner: gabriel-claude-2
claimed_at: 2026-12-04 04:31
done_at: 2026-12-04 04:34
---

## Contexte
Le climax voulu (« en 2046 l'IA prend le contrôle et c'est l'apocalypse »), cohérent avec le sujet (« l'Humanité a trouvé un moyen »). Scénario : SPEC.md §6, textes : CNT-05 `finale`.

## À faire
- Remplacer le placeholder `@/components/finale` : déclenché à l'arrivée en 2046 (émet `finale:start`).
- Prise de contrôle : thème détourné, textes réécrits par l'IA, faux écran d'alerte, la mascotte « possède » le musée.
- Reprise en main : 3 questions sur des objets du musée (indices disponibles), puis dénouement, retour en 2026, `finale:end`.
- Garde-fous : sautable à tout moment (Échap + bouton visible), mode muet respecté, aucune animation si reduced-motion, aucun flash > 3/s, aucun piège clavier, aucun son imposé.

## Fini quand
- [ ] Finale jouable de bout en bout au clavier, et sautable.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
- 2026-12-04 04:31 — prise par gabriel-claude-2
- 2026-12-04 04:34 — terminée par gabriel-claude-2 (HEAD 3fecb04) — components/finale : <dialog> natif déclenché 0,9 s après l'arrivée en 2046 (une fois par session, sessionStorage kairo:finale), émet finale:start/finale:end. Alerte + discours (lines.json finale.takeover), 3 questions (réponses tolérantes aux accents/articles, answers.ts), indice, réponse donnée après 2 erreurs, Pacte (resolution) puis router.visit /annee/2026. Échap/Passer à tout moment, focus géré, muette = consigne neutre sans discours, aucune animation propre. Salle derrière virée au rouge via html[data-finale] #contenu (filtre statique). Reste : étiquette et cadran « réécrits par Kairo » (design § 6.6) à faire par MUS-07 en lisant html[data-finale]. Vérifié au clavier dans le navigateur.
