# Design

Deep emerald + tangerine. One stylesheet: `public/css/app.css`. Every colour is a variable in `:root`, so a colour changes in one place.

## Rules

- Emerald carries the app. **Tangerine is only for the main action of a page** and small accents.
- Text on tangerine is always dark ink, never white (white on tangerine is only 2.45:1).
- Tangerine text on a light background uses `--orange-700`, never `--orange-500`.
- Sections alternate white and `--green-50`.
- The driver card (`/driver/…`) keeps maximum contrast: near-black on white. Do not soften it.
- Phone first, and only logical CSS properties (`margin-inline-start`…), so Arabic (RTL) works with the same file.

## Tokens

| Token | Value | Used for |
|---|---|---|
| `--green-950` | `#052a20` | driver page background, dark layer on photos |
| `--green-900` | `#0a4333` | header, footer, big dark cards |
| `--green-700` | `#0f5c45` | primary emerald: buttons, links, selected state, theme colour |
| `--green-600` | `#14735a` | hover on emerald |
| `--green-300` | `#8fbfa9` | the line of the trip timeline (decoration, never text) |
| `--green-200` | `#cfe3da` | quiet text on emerald |
| `--green-100` / `--green-50` | `#dcebe3` / `#eef5f1` | soft backgrounds |
| `--orange-500` | `#f28c28` | main buttons, active dot and line |
| `--orange-600` | `#e07c17` | hover on tangerine |
| `--orange-700` | `#9f5206` | tangerine for text |
| `--orange-100` / `--orange-50` | `#fdebd8` / `#fef6ee` | walking icon, local tip |
| `--ink` | `#1b2a24` | text |
| `--text-muted` | `#52655c` | quiet text |
| `--border` / `--border-strong` | `#dce6e0` / `#7c958a` | cards / edges of inputs |

Shape: pill buttons (999px), cards 20px, soft emerald shadows. Focus ring: white + emerald + white.
Fonts: Inter (300–700) and IBM Plex Sans Arabic (400–700). Big headings are light in Latin (300–400) and 400–500 in Arabic, with more line height.

## Contrast (computed with the WCAG formula)

AA needs 4.5:1 for normal text and 3:1 for large text and for edges of controls.

| Text | Background | Where | Ratio | AA |
|---|---|---|---|---|
| `--ink` | `--white` | Normal text, cards | 14.97 | pass |
| `--ink` | `--green-50` | Text on soft sections | 13.52 | pass |
| `--ink` | `--orange-500` | Main buttons, travel icons, "For you" badge | 6.10 | pass |
| `--ink` | `--orange-600` | Main button, hover | 5.03 | pass |
| `--ink` | `--orange-50` | Local tip text | 13.99 | pass |
| `--text-muted` | `--white` | Quiet text, hints, tab bar | 6.22 | pass |
| `--text-muted` | `--green-50` | Quiet text on soft sections | 5.62 | pass |
| `--green-700` | `--white` | Links, outline buttons, active tab | 7.96 | pass |
| `--green-700` | `--green-50` | Links on soft sections, selected cards | 7.19 | pass |
| `--green-700` | `--green-100` | Badges, round icons, success message | 6.46 | pass |
| `--white` | `--green-700` | Emerald buttons, user chat bubble, stop numbers | 7.96 | pass |
| `--white` | `--green-600` | Emerald button, hover | 5.79 | pass |
| `--white` | `--green-900` | Header, footer, dark cards | 11.27 | pass |
| `--green-200` | `--green-900` | Menu items, footer, quiet text on dark | 8.40 | pass |
| `--green-900` | `--white` | White buttons on dark | 11.27 | pass |
| `--orange-700` | `--white` | Times, travel minutes, pronunciation | 5.70 | pass |
| `--orange-700` | `--green-50` | Travel minutes on soft rows | 5.15 | pass |
| `--orange-700` | `--orange-50` | Local tip title | 5.33 | pass |
| `--orange-700` | `--orange-100` | Walking icon | 4.90 | pass |
| `--danger` | `--white` | Errors, delete button outline, 112 | 6.57 | pass |
| `--danger` | `--danger-bg` | Error boxes | 6.05 | pass |
| `--white` | `--danger` | Delete button | 6.57 | pass |
| `--warning` | `--warning-bg` | Warnings ("check the timetable") | 7.21 | pass |
| `--warning` | `--white` | Small timetable warnings | 7.52 | pass |

Driver card and text on photos (half-transparent layers are mixed with the worst possible photo colour):

| Where | Colours | Ratio | AA |
|---|---|---|---|
| Driver card: name and main sentence | `#0a0f0d` on `#ffffff` | 19.32 | AAA |
| Driver card: district | `#2d3a34` on `#ffffff` | 11.89 | AAA |
| Driver page: text around the card | `#ffffff` on `#052a20` | 15.46 | AAA |
| Driver page: ready sentences | `#ffffff` on `#1e3f36` | 11.54 | AAA |
| Driver page: translation of a sentence | `#dcebe3` on `#1e3f36` | 9.36 | AAA |
| Driver page: small tip | `#cfe3da` on `#052a20` | 11.52 | AAA |
| Glass badge on a black photo (worst case) | `#0a4333` on `#d1d1d1` | 7.38 | AAA |
| "All places" button on a black photo (worst case) | `#0a4333` on `#e0e0e0` | 8.54 | AAA |

Edges and accents (3:1 needed, except for pure decoration):

| Where | Colours | Ratio |
|---|---|---|
| Edge of inputs, switch off | `--border-strong` on `--white` | 3.22 |
| Edge of a selected card | `--green-700` on `--white` | 7.96 |
| Line under the active menu item | `--orange-500` on `--green-900` | 4.59 |
| Dot on the active tab (decoration) | `--orange-500` on `--white` | 2.45 |

The dot on the active tab is decoration: the active tab is also shown by emerald, bolder text and `aria-current`.

### Text on the Home photo

Measured pixel by pixel on `hero.jpg` / `hero-sm.jpg` with the dark layer, at the start and at the end of the slow zoom, in ar / tr / en, at 375×812, 375×667, 1280×800 and 1920×1080. The number is the **brightest single pixel** behind the text, so the real average is much better.

| Text | Lowest ratio |
|---|---|
| Heading | 5.22 |
| Sentence | 5.31 |
| Small pills | 4.79 |
| Number chips | 6.75 |
| "Explore places" button | 4.80 at 375×812. On a short phone (375×667, Arabic) it was 2.34, so the button now has its own dark layer (50 %). |

If you change the hero photo or `.hero::before`, measure again.

### Title on the place page

The photo is bright and the dark layer sits only behind the name. Measured pixel by pixel on all 24 photos, in ar / tr / en, at 390, 1280 and 1920 px (brightest pixel behind the text):

| Text | Lowest ratio | Needed |
|---|---|---|
| Name (large text) | 4.40 (Emirgan) | 3 |
| Turkish name | 6.30 (Kapalıçarşı) | 4.5 |
| "In Turkish:" | 4.85 (Kapalıçarşı) | 4.5 |

A new, very bright photo should be checked by eye.

## Motion

Only `opacity` and `transform` move (the numbers on Home count up by changing their text).

| What | How |
|---|---|
| Scroll reveal | `data-reveal` on an element: fade + 16px rise, at most 6 steps of 70 ms. The hidden state exists only after JavaScript adds `.has-reveal` to `<html>`. |
| Home photo | zoom 1 → 1.06 in 24 s, once |
| Home text | fade-up 600 ms, 100 ms steps (`.tm-rise`, `--i`) |
| Home numbers | count up in about 900 ms; the HTML already has the real number |
| Page load | `<main>` fades in, 260 ms (not on the driver card) |
| Buttons, cards | 180 ms; buttons press to 0.97; cards lift only with a mouse |

## Motion and 3D

Small depth effects for a **computer with a mouse**, in `public/js/fx.js` (no library). It is loaded by `partials/fx.blade.php` on Home, `/places` and the place page only. Never on the driver card, the admin, forms or the chat (tested in `FxScriptTest`).

| Effect | Where | How much |
|---|---|---|
| Tilt | place cards, "Start here" cards | up to 6.5° on each axis, perspective 900px; the side under the mouse comes closer; text stands 14px in front; back to flat in about 300 ms |
| Tilt | "What can TripMate do?" rows | up to 3.5° (they are very wide); the row becomes a white card while the mouse is on it |
| Photo in a card | place cards | zoom 1.06, moves up to 6px the other way |
| Soft light | same cards | white on photos, pale green on white cards |
| Hero photo | Home | moves up to 14px the other way, scaled 1.08 so no edge shows |
| Number chips | Home | 10px and 6px, plus a 4px float in 6 s |
| Magnetic buttons | two hero buttons, driver card button on the place page | up to 6px, starts 60px away; only the nearest button moves |

Rules:

- It runs only with `(hover: hover) and (pointer: fine)` and without "reduce motion". On phones the page is the same as before.
- One `requestAnimationFrame` loop moves everything, so a card never jumps when the mouse comes back early. Positions are measured when the mouse enters, not while it moves.
- Slow computer: if 45 frames take more than 26 ms each on average, the movement is halved and the light and the float are switched off (`.fx-lite`).
- If the script fails, the normal hover from `app.css` works as before.

Measured with a test clock (16.7 ms per frame): return 301 ms, script + layout below 0.1 ms per frame. The contrast of the Home text was measured again with the photo moved to all four corners: lowest 5.25.

## Reduce motion

With "reduce motion" on the phone or computer, all of this is off and everything is visible at once.

## Photos

Sources and licences: `docs/photo-sources.md`. Places without a photo show the SVG pattern in a colour of this palette (`Category::colors()`).
