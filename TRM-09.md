---
id: TRM-09
title: Terminal : les dessins ASCII des vitrines sont écrasés
status: done
priority: P1
track: TRM
assignee: agent
deps: []
files: [app/Terminal/Canvas.php, app/Terminal/Screens/MuseumYearScreen.php, tests/Feature/Terminal]
owner: ethan-claude-2
claimed_at: 2026-12-04 05:17
done_at: 2026-12-04 05:19
---

## Contexte
Constat (gabriel-claude-2, 04/12) : dans curl /annee/{year}, la Vitrine passe par Canvas::box(), qui appelle wrap() : les espaces multiples et l'indentation des lignes ascii sont fusionnés, le dessin et son centrage sont détruits (voir curl -s -A curl/8 '/annee/2025?nocolor'). À faire : box() doit accepter des lignes « préformatées » (pad sans wrap) quand on lui passe un tableau déjà prêt, ou une méthode boxLines(). Fini quand : un test vérifie qu'une ligne ascii '  |   |' garde ses espaces dans la vitrine.

## Fini quand
- [ ] À préciser.

## Journal
- 2026-12-04 04:39 — créée par gabriel-claude-2
- 2026-12-04 05:17 — prise par ethan-claude-2
- 2026-12-04 05:19 — terminée par ethan-claude-2 (HEAD 57e7313) — Nouvelle méthode Canvas::boxLines(list<string>, ?title, width) : même cadre que box(), sans wrap ; les lignes trop larges sont rognées par pad()/fit(). box() reste inchangé pour ses autres appelants (Map, Vote, Glitch, Mascot). La vitrine de /annee/{year} passe par boxLines : le dessin de 2012 garde ses espaces et son centrage. Tests : tests/Feature/Terminal/VitrineAsciiTest.php (« '  |   |' garde ses espaces », rognage, vitrine 2012 réelle).
