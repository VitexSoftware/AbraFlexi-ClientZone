# ClientZone design system

## System
Hallmark, genre modern-minimal, brand theme (deep plum paper, one solid pink accent). Dark is default, `data-theme="light"` switches.
One composition idea: things for sale and things owed are ruled ledger rows, not card grids.

## Tokens
`src/css/tokens.css` is the only place colours and faces are named.
- paper / paper-2 / paper-3, ink / ink-2 / muted, rule, accent / accent-ink, focus, warn / error / success, sheet
- Sora 400 and 600, both display and body
- spacing `--space-3xs..4xl`, radius 8px, container 1200px, header 72px, control 44px

## Controls
Primary: solid accent, one per decision. Secondary: hairline outline. Fields: 1px `--color-muted` edge, 2px focus ring.
No gradients on controls or text, no eyebrows, no tracked capitals, no arrows after labels.

## Motion
Colour and border transitions only, 1px press. Reduced motion respected.

## Exports
`vitex.css` imports `tokens.css` and `base.css`; `default.css` holds `.cz-*` components. Bump `WebPage::ASSET_VERSION` and the two `@import` queries together.
