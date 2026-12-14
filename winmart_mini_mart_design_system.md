---
name: "WinMart Mini Mart"
description: "A vibrant, high-clarity retail grocery design system inspired by WinMart's crimson-and-white storefront, fresh-market green accents, and fast basket-first shopping."
---

## Overview

WinMart Mini Mart is an everyday online grocery and neighborhood mini-mart web experience designed for fast, confident household shopping. It pairs WinMart's unmistakable crimson-red brand authority with crisp white product cards, fresh-produce green indicators, and warm promotional highlights. The interface prioritizes scannability, immediate add-to-basket feedback, and transparent live pricing so shoppers can fill and review their baskets without friction.

## Colors

The palette anchors on Fresh Mart's vibrant market green (`primary` and `primary-container`) for brand identity, primary calls to action, and active basket indicators. Warm harvest citrus (`secondary`) highlights fresh deals and promo badges, while deep herb teal (`tertiary`) accents member perks and savings. Neutral surfaces stay bright and clean (`surface` and `surface-container-lowest`) with soft sage-tinted borders (`outline-variant`) so colorful grocery photography stands out.

```yaml
colors:
  primary: "#005F22"
  on-primary: "#FFFFFF"
  primary-container: "#147A32"
  on-primary-container: "#A7FFAC"
  secondary: "#9F4200"
  on-secondary: "#FFFFFF"
  secondary-container: "#FD7724"
  on-secondary-container: "#5D2400"
  tertiary: "#005B5B"
  on-tertiary: "#FFFFFF"
  tertiary-container: "#1B7575"
  on-tertiary-container: "#A8F8F8"
  error: "#BA1A1A"
  on-error: "#FFFFFF"
  error-container: "#FFDAD6"
  on-error-container: "#93000A"
  background: "#F8F9FF"
  on-background: "#0B1C30"
  surface: "#F8F9FF"
  surface-dim: "#CBDBF5"
  surface-bright: "#F8F9FF"
  surface-container-lowest: "#FFFFFF"
  surface-container-low: "#EFF4FF"
  surface-container: "#E5EEFF"
  surface-container-high: "#DCE9FF"
  surface-container-highest: "#D3E4FE"
  on-surface: "#0B1C30"
  surface-variant: "#DAE6D6"
  on-surface-variant: "#3F493E"
  outline: "#6F7A6D"
  outline-variant: "#BECABB"
  inverse-surface: "#213145"
  inverse-on-surface: "#EAF1FF"
  inverse-primary: "#7CDB86"
  shadow: "#000000"
  scrim: "#000000"
```

## Typography

**Alata** brings geometric warmth and confident shelf-signage presence to store headings, promotional banners, and section titles. **Instrument Sans** handles all product titles, prices, basket line items, and navigation with crisp neo-grotesque legibility at small sizes. **Spline Sans Mono** is reserved for SKU codes, promo voucher codes, and tabular order reference numbers. All prices and quantities use tabular numerals so live basket totals never jitter as items are added or incremented.

```yaml
typography:
  display-lg:
    fontFamily: "Alata"
    fontSize: 40px
    fontWeight: 400
    lineHeight: 48px
    letterSpacing: -0.5px
  display-lg-mobile:
    fontFamily: "Alata"
    fontSize: 28px
    fontWeight: 400
    lineHeight: 34px
    letterSpacing: -0.25px
  headline-lg:
    fontFamily: "Alata"
    fontSize: 32px
    fontWeight: 400
    lineHeight: 38px
    letterSpacing: -0.25px
  headline-md:
    fontFamily: "Alata"
    fontSize: 24px
    fontWeight: 400
    lineHeight: 30px
    letterSpacing: 0px
  headline-sm:
    fontFamily: "Alata"
    fontSize: 20px
    fontWeight: 400
    lineHeight: 26px
    letterSpacing: 0px
  title-lg:
    fontFamily: "Instrument Sans"
    fontSize: 18px
    fontWeight: 600
    lineHeight: 24px
    letterSpacing: 0px
  title-md:
    fontFamily: "Instrument Sans"
    fontSize: 16px
    fontWeight: 600
    lineHeight: 22px
    letterSpacing: 0px
  body-lg:
    fontFamily: "Instrument Sans"
    fontSize: 16px
    fontWeight: 400
    lineHeight: 24px
    letterSpacing: 0px
  body-md:
    fontFamily: "Instrument Sans"
    fontSize: 14px
    fontWeight: 400
    lineHeight: 20px
    letterSpacing: 0px
  label-lg:
    fontFamily: "Instrument Sans"
    fontSize: 14px
    fontWeight: 600
    lineHeight: 20px
    letterSpacing: 0.1px
  label-md:
    fontFamily: "Instrument Sans"
    fontSize: 12px
    fontWeight: 600
    lineHeight: 16px
    letterSpacing: 0.2px
  label-sm:
    fontFamily: "Instrument Sans"
    fontSize: 11px
    fontWeight: 600
    lineHeight: 14px
    letterSpacing: 0.3px
  mono-sm:
    fontFamily: "Spline Sans Mono"
    fontSize: 12px
    fontWeight: 500
    lineHeight: 16px
    letterSpacing: 0.2px
```

## Layout & Spacing

The web storefront uses a **Fixed-Max-Width Grid** (1280px max width, 24px horizontal page margin) on desktop with a 12-column structure for hero banners and a responsive 2-to-5 column product grid. A strict 4px/8px spacing scale governs internal card padding (`12px`–`16px`) and grid gutters (`16px`–`24px`), keeping product shelves dense enough to browse comfortably without crowding.

```yaml
spacing:
  gutter-xs: 4px
  gutter-sm: 8px
  gutter-md: 16px
  gutter-lg: 24px
  gutter-xl: 32px
  section: 40px
  page-margin: 24px
```

## Elevation & Depth

Hierarchy relies on **Tonal layers** and **Low-contrast outlines** rather than heavy drop shadows. White product cards (`surface-container-lowest`) sit cleanly on the pale neutral page canvas (`surface`) with subtle `1px` `outline-variant` borders. Only the slide-out shopping basket drawer and sticky top navigation bar use soft ambient elevation to separate floating overlays from the scrolling catalog beneath.

## Shapes

Corners are approachable and practical—neither sharp-edged nor overly bubbly. Product cards, basket panels, and hero banners use `md` (`12px`) or `lg` (`16px`) radii, while buttons, quantity steppers, and search inputs use `DEFAULT` (`8px`). Category pills, discount badges, and basket item count chips use `full` (`9999px`) pill geometry.

```yaml
rounded:
  sm: 4px
  DEFAULT: 8px
  md: 12px
  lg: 16px
  xl: 24px
  full: 9999px
```

## Motion & Micro-interaction

Interactions feel snappy and retail-ready. Button hovers and quantity stepper increments complete within `100ms` so rapid basket-building never lags. Slide-out basket drawers enter smoothly over `240ms` with a decelerating curve and exit in `160ms`. Respect `prefers-reduced-motion` and animate only `transform`, `opacity`, and color.

```yaml
motion:
  state-change:
    duration: 100ms
    delay: 0ms
    timingFunction: ease-out
  surface-enter:
    duration: 240ms
    delay: 0ms
    timingFunction: cubic-bezier(0.2, 0, 0, 1)
  surface-exit:
    duration: 160ms
    delay: 0ms
    timingFunction: cubic-bezier(0.3, 0, 1, 1)
```

## Voice & Content Strategy

- **Tone of voice:** Helpful, fresh, and straightforward—like a friendly neighborhood store associate. Avoid hype or buzzwords; focus on freshness, unit weight, and clear savings.
- **Capitalisation:** Sentence case for product descriptions, basket notices, and helper text; Title Case for category names and store section headings.
- **Terminology:** Always use **Shopping Basket** (not "Cart" or "Bag") across headers, drawers, and buttons for consistency. Use **Add to Basket** or **+ Add** on product cards.
- **Button and action labels:** Action-oriented verb phrases (`Proceed to Checkout`, `View Full Basket`, `Apply Filter`).
- **Empty and error states:** An empty basket shows a clear prompt (`Your shopping basket is empty`) with a direct `Browse Fresh Groceries` action.
- **Numbers and units:** Show clear unit weights (`500g`, `1L`, `12-pack`) and USD/VND-style clean pricing (`$3.49`, `$12.90`) with `tabular-nums` alignment across all product cards and basket summaries.

## Components

Component implementations live as individual HTML sticker sheet files in
`components/`. Each file contains the canonical, styled HTML components with
`<!-- COMPONENT: name -->` comment markers. Read each file before use.

- **Badge** → `@components/badge.html` — `badge-numeric`, `badge-dot`
- **Button** → `@components/button.html` — `button-primary`, `button-icon`, `button-with-icon`
- **Card** → `@components/card.html` — `card-elevated`, `card-action`, `card-interactive`, `card-interactive-2`
- **Searchbar** → `@components/searchbar.html` — `searchbar-standard`, `searchbar-with-suggestions`
- **Stepper** → `@components/stepper.html` — `stepper-standard`, `stepper-invalid`
