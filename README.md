<div align="center">
  <h1>🎨 EnderStyle ✨</h1>
  <p>Runtime-themeable, surface-aware text styling virion for PocketMine-MP</p>
</div>

## 💡 Motivation

While developing my own server network, keeping a uniform style across every plugin without hardcoding colours or formatting quickly became hard to maintain. EnderStyle solves that by storing semantic tags (`<ok>`, `<err>`, `<val>`, `<brand>`) in configs and translation files, then resolving them at runtime against a contrast-checked `Theme` for both dark and light UI surfaces.

## 📥 Installation

This is a **virion** (library), shaded into your plugin at build time under `EnderGames\EnderStyle`.

```json
{
    "require-dev": {
        "endergamesmcbe/enderstyle": "dev-main"
    },
    "repositories": [
        {
            "type": "vcs",
            "url": "https://github.com/EnderGamesMCBE/EnderStyle"
        }
    ]
}
```

Package with [`pharynx.phar`](https://github.com/SOF3/pharynx/releases):

```bash
php pharynx.phar -i path/to/plugin -c -p my-plugin.phar
```

## 🧠 Usage

### Theme & Setup

Construct a [`Theme`](src/EnderGames/EnderStyle/Theme.php) once on plugin enable and register the active [`Style`](src/EnderGames/EnderStyle/Style.php) singleton (passing your plugin logger so contrast fallbacks are reported cleanly). `Theme` throws [`InvalidThemeException`](src/EnderGames/EnderStyle/InvalidThemeException.php) with the failing `$path` if any palette colour fails readability or palettes mismatch across surfaces.

```php
use EnderGames\EnderStyle\Style;
use EnderGames\EnderStyle\SurfacePalette;
use EnderGames\EnderStyle\TextColor;
use EnderGames\EnderStyle\Theme;
use EnderGames\EnderStyle\TonePalette;

$theme = Theme::DEFAULT()->with(
	brandName: "MyServer",
	chatPrefix: "<brand> <dim>»</> ",
	dark: SurfacePalette::DEFAULT_DARK()->with(
		brand: "&l&bMyServer",
		tones: TonePalette::DEFAULT_DARK()->with(value: TextColor::AQUA)
	),
	light: SurfacePalette::DEFAULT_LIGHT()->with(brand: "&l&1MyServer")
);

Style::setInstance(new Style($theme, $this->getLogger()));
```

### Rendering

Use [`Surface::LIGHT`](src/EnderGames/EnderStyle/Surface.php) for form buttons and [`Surface::DARK`](src/EnderGames/EnderStyle/Surface.php) for everything else (chat, boss bars, menus, scoreboards, item names, name tags). Always pass untrusted input in `$values` so tags and `§` codes inside player data cannot be injected.

```php
use EnderGames\EnderStyle\Style;
use EnderGames\EnderStyle\Surface;

$style = Style::getInstance();

$player->sendMessage($style->chat("<err>Muted by <val>%staff</>", ["%staff" => $staff]));
$button = $style->render("<ok>Join Match</>", Surface::LIGHT);
$item->setCustomName($style->itemName("<val>%countx</> Gems", ["%count" => $count]));
$mob->setNameTag($style->nameTag("<brand>\n<dim>Online: <val>%n", ["%n" => $online]));
$plain = $style->plain("<brand> <ok>%player joined</>", ["%player" => $player->getName()]);
```

### Custom & Inline Colours

Extend [`ColorPalette`](src/EnderGames/EnderStyle/ColorPalette.php) with custom role or game tags (`<vip>`, `<team_red>`) defined on both dark and light surfaces:

```php
$dark = ColorPalette::DEFAULT_DARK()->with("vip", TextColor::MINECOIN_GOLD);
$light = ColorPalette::DEFAULT_LIGHT()->with("vip", TextColor::DARK_RED);
```

> **Discouraged (`<color:...>`):** Direct inline tags like `<color:material_amethyst>` skip theme switching and cannot adapt between dark chat and light form buttons. If an inline colour falls below `minContrastRatio`, `Style::render()` falls back to the surface plain colour and logs a warning when a logger is attached. Prefer core [`Tag`](src/EnderGames/EnderStyle/Tag.php)s or [`ColorPalette`](src/EnderGames/EnderStyle/ColorPalette.php) entries instead.

See [STYLE.md](STYLE.md) for the full tag table and writing rules.

### RGBA & Contrast

[`TextColor`](src/EnderGames/EnderStyle/TextColor.php) exposes PocketMine [`Color`](https://github.com/pmmp/Color) RGBA instances (`getRgbValue()`), and [`Surface`](src/EnderGames/EnderStyle/Surface.php) computes WCAG 2.1 contrast ratios dynamically:

```php
use EnderGames\EnderStyle\Surface;
use EnderGames\EnderStyle\TextColor;

$color = TextColor::parse("dark_purple");        // accepts "dark_purple", "&5", or "§5"
$rgba = $color->getRgbValue();                   // pocketmine\color\Color(0xaa, 0x00, 0xaa)
$ratio = Surface::DARK->getContrastRatio($color); // 3.29
```

### Fitting & Linting

```php
use EnderGames\EnderStyle\StyleLinter;
use EnderGames\EnderStyle\Surface;
use EnderGames\EnderStyle\TextFitter;

$label = TextFitter::fit($style->render($raw, Surface::LIGHT), 24);
$unknown = StyleLinter::findUnknownTags($line);
$unreadable = StyleLinter::findUnreadableCodes($line, Surface::LIGHT);
```

## 🧪 Development

```bash
composer install
composer test
composer analyse
php-cs-fixer fix
```

## 📄 License

Licensed under the [GNU Lesser General Public License v3.0](LICENSE) (LGPLv3).
