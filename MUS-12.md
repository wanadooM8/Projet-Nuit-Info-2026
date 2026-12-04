---
id: MUS-12
title: Intro « le prompt de l'IA obscure »
status: done
priority: P1
track: MUS
assignee: agent
deps: [FND-02]
files: [resources/js/components/intro]
owner: ethan-claude-2
claimed_at: 2026-12-04 04:54
done_at: 2026-12-04 05:06
---

## Contexte
La scène d'ouverture du sujet (SPEC.md §1) : on tape n'importe quoi dans le prompt d'une IA obscure et on est projeté dans le futur.

## À faire
- Remplacer le placeholder `@/components/intro` : à la première visite de `/`, écran façon prompt (« Tapez n'importe quoi… ») ⇒ glitch ⇒ arrivée dans le couloir en 2026.
- Sautable (bouton + Échap), une seule fois (localStorage), lien « revoir l'intro » dans /aide.
- Le texte tapé est mémorisé (`{prompt}` pour la mascotte, SPEC.md §9.6).
- Reduced-motion : transition sobre.

## Fini quand
- [ ] Intro jouable et sautable au clavier.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
- 2026-12-04 04:54 — prise par ethan-claude-2
- 2026-12-04 05:06 — terminée par ethan-claude-2 (HEAD 3e354de) — Intro dans resources/js/components/intro (index.tsx, intro.css, storage.ts). Jouée sur / à la première visite, ou avec /?intro=1 (lien « Revoir l'intro » ajouté à resources/js/pages/help.tsx, en <a> : le layout est persistant, l'intro ne se décide qu'au chargement). Clés localStorage : musee:intro-vue, musee:intro-prompt (≤ 40 car.). Export getIntroPrompt() pour la mascotte. À la fin, emit('mascot:say') avec la réplique first-visit qui contient {prompt} (sinon malice 2). Testé dans Chrome headless via CDP, en mouvement normal et réduit : focus, couloir figé, glitch, arrivée, mémorisation, rejeu, Échap ; aucune erreur console. À noter pour CNT-05 : « Salut {prompt} ! » donne « Salut Quel temps fera-t-il demain ? ! » ; une réplique du type « « {prompt} » ? … » se lirait mieux.
