---
name: "NuvemVault — Design System"
description: "Crisp Nordic Cobalt cloud drive design system built for fast file scanning, multi-format previews, and team permission clarity."
---

## Overview

NuvemVault is a cloud storage and team collaboration platform built for independent professionals and distributed teams who need fast document previews, granular link/team permissions, and predictable storage scaling. The interface is **Soft Tactile** and **Modern Technical**: cool Nordic paper surfaces (`#F7F9FC`) paired with crisp white cards (`#FFFFFF`), a saturated cobalt primary (`#0037B0` / `#1D4ED8`) for primary actions, and mint-emerald (`#006C4A`) for active collaboration, verified scans, and storage headroom.

## Colors

The palette uses a Nordic Cobalt primary for primary actions and active navigation states, paired with a Mint-Emerald secondary for verified security scans, shared status, and positive storage indicators. Neutral cool-tinted surfaces separate the navigation rail, file browser canvas, and preview inspector without heavy borders.

```yaml
colors:
  light:
    primary: "#0037B0"
    on-primary: "#FFFFFF"
    primary-container: "#1D4ED8"
    on-primary-container: "#CAD3FF"
    secondary: "#006C4A"
    on-secondary: "#FFFFFF"
    secondary-container: "#82F5C1"
    on-secondary-container: "#00714E"
    tertiary: "#7F2500"
    on-tertiary: "#FFFFFF"
    tertiary-container: "#A73400"
    on-tertiary-container: "#FFC9B7"
    error: "#BA1A1A"
    on-error: "#FFFFFF"
    error-container: "#FFDAD6"
    on-error-container: "#93000A"
    background: "#F7F9FC"
    on-background: "#191C1E"
    surface: "#F7F9FC"
    surface-dim: "#D8DADD"
    surface-bright: "#F7F9FC"
    surface-container-lowest: "#FFFFFF"
    surface-container-low: "#F2F4F7"
    surface-container: "#ECEEF1"
    surface-container-high: "#E6E8EB"
    surface-container-highest: "#E0E3E6"
    on-surface: "#191C1E"
    surface-variant: "#E0E1F4"
    on-surface-variant: "#434655"
    outline: "#747686"
    outline-variant: "#C4C5D7"
    inverse-surface: "#2D3133"
    inverse-on-surface: "#EFF1F4"
    inverse-primary: "#B7C4FF"
  dark:
    primary: "#B7C4FF"
    on-primary: "#002682"
    primary-container: "#1D4ED8"
    on-primary-container: "#CAD3FF"
    secondary: "#68DBA9"
    on-secondary: "#003825"
    secondary-container: "#25A475"
    on-secondary-container: "#002114"
    tertiary: "#FFB59C"
    on-tertiary: "#5C1900"
    tertiary-container: "#A73400"
    on-tertiary-container: "#FFC9B7"
    error: "#FFB4AB"
    on-error: "#690005"
    error-container: "#93000A"
    on-error-container: "#FFDAD6"
    background: "#101416"
    on-background: "#E0E3E6"
    surface: "#101416"
    surface-dim: "#101416"
    surface-bright: "#363A3C"
    surface-container-lowest: "#0B0F11"
    surface-container-low: "#191C1E"
    surface-container: "#1D2022"
    surface-container-high: "#272A2D"
    surface-container-highest: "#323538"
    on-surface: "#E0E3E6"
    surface-variant: "#434655"
    on-surface-variant: "#C4C5D7"
    outline: "#8E90A0"
    outline-variant: "#434655"
    inverse-surface: "#E0E3E6"
    inverse-on-surface: "#2D3133"
    inverse-primary: "#2151DA"
```

## Typography

**Outfit** anchors display headings and workspace titles with clean geometric proportions. **Geist** handles all UI labels, file rows, permission controls, and modal copy with high legibility at compact sizes. **Geist Mono** renders file sizes, storage quotas, timestamps, and share URLs with `tabular-nums`.

```yaml
typography:
  display-lg:
    fontFamily: "Outfit"
    fontSize: 40px
    fontWeight: 700
    lineHeight: 46px
    letterSpacing: -0.5px
  display-lg-mobile:
    fontFamily: "Outfit"
    fontSize: 28px
    fontWeight: 700
    lineHeight: 34px
    letterSpacing: -0.25px
  headline-lg:
    fontFamily: "Outfit"
    fontSize: 26px
    fontWeight: 600
    lineHeight: 32px
    letterSpacing: -0.25px
  headline-md:
    fontFamily: "Outfit"
    fontSize: 20px
    fontWeight: 600
    lineHeight: 26px
    letterSpacing: -0.15px
  title-md:
    fontFamily: "Outfit"
    fontSize: 16px
    fontWeight: 600
    lineHeight: 22px
    letterSpacing: 0px
  body-md:
    fontFamily: "Geist"
    fontSize: 14px
    fontWeight: 400
    lineHeight: 20px
    letterSpacing: 0px
  body-sm:
    fontFamily: "Geist"
    fontSize: 12px
    fontWeight: 400
    lineHeight: 16px
    letterSpacing: 0px
  label-lg:
    fontFamily: "Geist"
    fontSize: 14px
    fontWeight: 600
    lineHeight: 20px
    letterSpacing: 0px
  label-md:
    fontFamily: "Geist"
    fontSize: 12px
    fontWeight: 600
    lineHeight: 16px
    letterSpacing: 0.1px
  label-sm:
    fontFamily: "Geist"
    fontSize: 12px
    fontWeight: 600
    lineHeight: 14px
    letterSpacing: 0.2px
  mono-sm:
    fontFamily: "Geist Mono"
    fontSize: 12px
    fontWeight: 500
    lineHeight: 16px
    letterSpacing: 0px
```

## Layout & Spacing

Desktop-first fluid workspace built on a 4px/8px grid. The Drive shell pairs a persistent `256px` left navigation rail (`surface-container-low`) with a fluid main browser (`surface`) and an optional `360px` right inspector/preview drawer (`surface-container-lowest`). Generous padding inside cards (`16px`–`24px`) contrasts with tight `8px`–`12px` gaps inside toolbars and table rows.

```yaml
spacing:
  gutter-xs: 4px
  gutter-sm: 8px
  gutter-md: 16px
  gutter-lg: 24px
  gutter-xl: 32px
  section: 48px
  page-margin: 24px
```

## Elevation & Depth

Tonal layering is the primary depth mechanism: `surface` (`#F7F9FC`) sits behind `surface-container-low` (`#F2F4F7`) rails and `surface-container-lowest` (`#FFFFFF`) elevated cards and modals. Cards and inputs use crisp `1px` ghost borders (`outline-variant` at subtle contrast) rather than heavy drop shadows. Only floating modals, dropdowns, and preview lightboxes use a soft ambient shadow.

## Shapes

Soft Tactile geometry: cards and preview containers use `10px` (`md`), buttons, inputs, and table row hover highlights use `8px` (`DEFAULT`), small badges and file-type tags use `6px` (`sm`), and filter chips or avatars use `9999px` (`full`).

```yaml
rounded:
  sm: 6px
  DEFAULT: 8px
  md: 10px
  lg: 14px
  xl: 20px
  full: 9999px
```

## Motion & Micro-interaction

Transitions are crisp and functional. Interactive state changes (hover, tab switch, chip toggle) settle in `120ms`. Inspector drawers and preview modals enter in `220ms` with a decelerating curve and exit in `150ms`. Nothing loops or bounces.

```yaml
motion:
  state-change:
    duration: 120ms
    delay: 0ms
    timingFunction: ease-out
  surface-enter:
    duration: 220ms
    delay: 0ms
    timingFunction: cubic-bezier(0.2, 0, 0, 1)
  surface-exit:
    duration: 150ms
    delay: 0ms
    timingFunction: cubic-bezier(0.3, 0, 1, 1)
```

## Voice & Content Strategy

Direct, trustworthy, and bilingual (`pt-BR` default, `en-US` toggleable). Button labels use clear action verbs ("Enviar arquivo", "Compartilhar", "Criar pasta", "Ampliar espaço"). Permission roles use explicit labels ("Leitura", "Comentar", "Editar", "Owner"). Storage units use binary/decimal clarity (`12,4 GB de 50 GB`) with `tabular-nums`.

## Components

Component implementations live as individual HTML sticker sheet files in
`components/`. Each file contains the canonical, styled HTML components with
`<!-- COMPONENT: name -->` comment markers. Read each file before use.

- **Button** → `@components/button.html` — `button-primary`, `button-icon`, `button-with-icon`
- **Card** → `@components/card.html` — `card-elevated`, `card-action`, `card-interactive`, `card-interactive-2`
- **Modal** → `@components/modal.html` — `modal-standard`, `modal-alert`, `modal-drawer`
- **Table** → `@components/table.html` — `table-standard`, `table-interactive`, `table-selectable`
- **Typography** → `@components/typography.html` — `typography-display`, `typography-body`, `typography-label`
