# EnderStyle Guide

Translation files and configs hold **tags**, never raw `§` colour codes. [`Style`](src/EnderGames/EnderStyle/Style.php) resolves them against a contrast-checked [`Theme`](src/EnderGames/EnderStyle/Theme.php) (`Surface::LIGHT` for form buttons, `Surface::DARK` for all other surfaces, minimum WCAG 2.1 contrast `3.0` by default).

## Core Tags (`Tag`)

| Tag | Purpose | Default Dark | Default Light |
|---|---|---|---|
| plain text | body text | `§f` (`white`) | `§0` (`black`) |
| `<dim>` | secondary text, labels | `§7` (`gray`) | `§8` (`dark_gray`) |
| `<val>` | highlighted values | `§b` (`aqua`) | `§1` (`dark_blue`) |
| `<ok>` | success sentence | `§a` (`green`) | `§2` (`dark_green`) |
| `<err>` | error sentence | `§c` (`red`) | `§4` (`dark_red`) |
| `<warn>` | warning sentence | `§6` (`gold`) | `§4` (`dark_red`) |
| `<brand>` | server wordmark | `§l§fServer` | `§l§0Server` |
| `<b>`, `<i>`, `<obf>`, `</>` | bold, italic, obfuscated, reset | `§l`, `§o`, `§k`, `§r§f` | `§l`, `§o`, `§k`, `§r§0` |

## Named Palette Tags (`ColorPalette`)

`ColorPalette` maps named tags (`[a-z][a-z0-9_-]*`) symmetrically on both surfaces for games, scoreboards, NPCs, or ranks (defaults: `<white>`, `<gray>`, `<dgray>`, `<blue>`, `<green>`, `<aqua>`, `<red>`, `<yellow>`, `<gold>`, `<purple>`, `<pink>`).

## Inline `<color:...>` Tags (Discouraged)

Inline `<color:canonical_name>` tags bypass server themes and cannot switch shades between `DARK` and `LIGHT`. Unreadable inline tags fall back to the surface's plain colour and log a warning through the attached `\Logger`. Prefer core `Tag`s or `ColorPalette` entries.

## Rules

- Tone tags (`<ok>`, `<err>`, `<warn>`) style the whole sentence; reopen after `<val>` if needed.
- Always pass untrusted input via `$values` on `render()`, `chat()`, `itemName()`, `nameTag()`, and `plain()`.
- Use `plain()` for logs, Discord webhooks, and form titles.
- Validate translations and line widths in tests with [`StyleLinter`](src/EnderGames/EnderStyle/StyleLinter.php) and [`TextFitter`](src/EnderGames/EnderStyle/TextFitter.php).
