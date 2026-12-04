---
id: MAS-01
title: Mascotte : composant d'interface accessible + réglages
status: done
priority: P0
track: MAS
assignee: agent
deps: [FND-02]
files: [resources/js/components/mascot]
owner: gabriel-claude-1
claimed_at: 2026-12-04 03:40
done_at: 2026-12-04 03:41
---

## Contexte
Défi CESI (prioritaire) — exigences : SPEC.md §6. Visuel : ART-05 (utiliser un placeholder simple tant qu'ART-05 n'est pas fini).

## À faire
- Remplacer le placeholder `@/components/mascot` : personnage fixe en bas à droite, bulle `role="status"` / `aria-live="polite"`, bouton réduire, bouton faire taire, panneau de réglages.
- Réglages : curseur « muette ↔ discrète ↔ normale ↔ bavarde » + interrupteur « mode Clippy » (insistant, pour comparer), mémorisés en localStorage.
- Store `resources/js/components/mascot/store.ts` : `say({text, mood, priority, action?})`, file d'attente, réglages — c'est l'API qu'utilise le moteur MAS-02.
- Écoute `mascot:say` du bus d'événements.
- Clavier complet (ordre de tabulation, Échap ferme la bulle), compréhensible sans le son, `prefers-reduced-motion`.

## Fini quand
- [ ] Les 5 critères du défi (SPEC.md §6) sont démontrables, sauf la logique de contexte (MAS-02).
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
- 2026-12-04 03:40 — prise par gabriel-claude-1
- 2026-12-04 03:41 — terminée par gabriel-claude-1 (HEAD e44e1bf) — Store store.ts (say, dismissCurrent, updateSettings, useMascot), index.tsx : bulle role=status, Réduire/Faire taire/Réglages (curseur muette↔bavarde, mode Clippy) en localStorage 'kairo:settings', écoute mascot:say, Échap ferme. Visuel placeholder CSS en attendant ART-05. Keyframe kairo-pop ajoutée à app.css. Pas de logique de contexte (MAS-02). Pas vérifié visuellement dans un navigateur.
