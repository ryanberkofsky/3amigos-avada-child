# Location pages — next-phase items (NOT built)

Deferred deliberately. Recorded here so they are not lost, and so nobody assumes they
were forgotten. Nothing below is implemented, stubbed, or partially wired.

Component: `inc/location.php` (`[amigos_location]`), fields in `inc/acf-restaurant-fields.php`,
schema in `inc/schema-restaurant.php`, styles in `assets/css/custom.css`.

## 1. Walkthrough videos

A per-location video walkthrough of the restaurant.

There is already a `video_url` ACF field (oEmbed) and a `.amigos-loc__video` slot in the
gallery grid — it renders whenever a YouTube/Vimeo URL is set, and stays invisible when
blank. So the *plumbing* exists; what is missing is the actual walkthrough content and a
decision on presentation (inline in the gallery as now, versus a dedicated full-width band
above the info row).

Open questions: hosted where, one per location or one brand-wide, autoplay/muted preview or
click-to-play, and whether a `VideoObject` schema node should be emitted.

## 2. Google reviews linking

Surface each location's Google rating and a "leave a review" link.

Needs: a Place ID per location (new ACF field), a decision between static linking versus
pulling live ratings through the Places API (API key, cost, caching, and Google's display
requirements), and care with schema — `aggregateRating` must not be hand-authored from
scraped values, so it is safer to link out than to claim ratings in JSON-LD.

## 3. Per-location special menus

Location-specific menus (brunch, happy hour, seasonal, group menus) distinct from the shared
main menu.

The menu system is already section/item based (`menu_sections` repeater, rendered by
`[amigos_menu]`), so the natural approach is either a per-location menu post that
`[amigos_menu id="..."]` targets, or a location-scoped subset. Needs a content model decision
before any code, plus a call on whether these should carry their own `Menu` JSON-LD or be
folded into the restaurant's `hasMenu`.

## 4. Comment / review sections

On-page user reviews or comments per location.

Needs: moderation policy, spam handling, WPML behaviour across the FR/EN post pair, and a
firm decision on structured data — user-submitted `Review` nodes are a common source of
Google manual actions when self-serving or unmoderated. Recommend treating this as a
content/ops decision first, not a build task.

---

## What IS done (for contrast)

- Visual design pass matching the menu's brand system: cream paper card, pink/teal accents,
  Anton + Poppins, greca dividers, carded details and map, chipped areas-served, styled
  hours with a "today" highlight, badge-style terrasse note, carded events feed, centered CTA row.
- Terrasse wording is editable per location and per language via the `terrasse_note` field,
  independent of the `terrasse_status` select that drives the schema.
- Hours render per location from that location's own seven ACF day fields.

Styling has been applied to the component itself, so all 8 locations pick it up — the design
was reviewed on Montréal Quartier-Latin and Montréal Centre-ville.
