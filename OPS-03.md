---
id: OPS-03
title: Audit accessibilité global + correctifs
status: done
priority: P1
track: OPS
assignee: agent
deps: [MUS-01, MAS-01, MUS-07]
files: []
owner: gabriel-claude-2
claimed_at: 2026-12-04 04:57
done_at: 2026-12-04 04:59
---

## Contexte
Le sujet exige un musée « accessible au plus grand nombre » ; les défis CESI et Decathlon notent l'accessibilité.

## À faire
- Clavier seul de bout en bout, focus visible, contrastes AA par ère, `prefers-reduced-motion`, lecteur d'écran (titres, landmarks, alt), zoom 200 %, mobile.
- Corriger les petits défauts ; `add` une tâche sur la bonne piste pour les gros.

## Fini quand
- [ ] Rapport d'audit dans la note du `done`.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
- 2026-12-04 04:57 — prise par gabriel-claude-2
- 2026-12-04 04:59 — terminée par gabriel-claude-2 (HEAD 09b8a2a) — AUDIT (04/12, navigateur intégré, couloir 2020, /plan, /aide, finale 2046, mobile 375 px, zoom 200 % simulé en 640×384).
OK : lang=fr, lien d'évitement, 1 h1 par page, landmarks nav (étiquette, cadran) / main / aside (Kairo), salle courante annoncée en aria-live, images décoratives alt='' + décor aria-hidden, tout au clavier (← →, M désactivable, Tab, Échap), focus visibles, finale en <dialog> natif sautable, contrastes AA par époque (FND-03), reduced-motion respecté (couloir --k, Kairo motion-safe, era-glitch, aiguille du cadran), aucun son.
CORRIGÉ : (1) salles non courantes en aria-hidden mais leurs boutons ♡/Découvrir restaient focalisables → inert ; (2) texte de la plaque en vh, ne grossissait pas au zoom (1.4.4) → max(calc(--u…), rem) ; (3) ♡ et Découvrir < 24 px (2.5.8) → min 24 px ; (4) bulle de Kairo : la zone live annonçait aussi les libellés des boutons → seul le texte est dans role=status ; (5) titre « — Laravel » en local → APP_NAME dans .env.example (en prod le repli VITE est déjà le bon nom ; vérifier APP_NAME du .env serveur pour le <title> SSR).
RESTE : à 640×384 la bulle de Kairo recouvre la plaque (fermable par Échap) ; sur /plan et /aide le décor reste en époque 1 alors que l'étiquette dit 2026 ; pas testé avec un vrai lecteur d'écran (NVDA/VoiceOver) : à faire par un humain.
