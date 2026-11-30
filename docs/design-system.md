# OpenBoard design system

Aviato's local landing page at `resources/views/home.blade.php`, its marketing layout, and `resources/css/{base,marketing}.css` are the source for the public design system.

| Area | Aviato reference | OpenBoard homepage |
| --- | --- | --- |
| Typography | Dastkhat Bar variable face for public typography. The fallback stack starts with Ravi, Dana, Estedad, and Vazirmatn. | Dastkhat Bar for Persian and Latin text, with the source fallback order and a system fallback. Compact metadata and strong titles. |
| Brand | `#0069FF` for CTAs and active navigation. Hover `#0050D0`. Main ink `#000C1C`. | Same tokens. Use the darker blue for small interactive text and focus outlines. |
| Surfaces | White, `#FAFCFF` cards, `#F5F8FD` bands, pale blue and slate borders. | White page, `#F5F8FD` header, and a subtle footer rule. |
| Geometry | Header up to 1400 px, footer up to 1280 px, responsive 16–40 px gutters, rounded controls and cards, occasional small shadows and rings. | 960 px reading column, 12 px gutters, compressed rows, and a plain list. |
| Navigation and states | Desktop pills, blue active fill, responsive menu, hover and focus events, and animated header transitions. Landing-page forms include loading and disabled states. | Underlined active tab, native disclosure under 768 px, visible keyboard outlines, and native disabled controls. No forms in this phase. |
| Theme and motion | The marketing layout can use a dark header variant on selected pages. Header and control transitions take up to 300 ms. | Light UI with static geometry and no animated transitions. |

The source layout declares Persian RTL. OpenBoard sets document language and direction together and isolates mixed-script titles, domains, and handles. The reading surface and navigation work without scripts. The local vote and bookmark previews are enhancements.

The Dastkhat Bar binary, SIL OFL, and third-party notices come from Aviato's `resources/fonts`. Ravi stays in the fallback stack for local installations. The source tree did not establish redistribution terms for Ravi. The footer uses Aviato's original `figma-aviato-logo-160.webp`. Interface icons are adapted from Lucide, with the Aviato copy of its license included. The OpenBoard grid mark and wordmark are separate assets.
