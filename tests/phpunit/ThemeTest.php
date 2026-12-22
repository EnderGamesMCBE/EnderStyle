<?php

/*
 *  ______           _           _____ _         _
 * |  ____|         | |         / ____| |       | |
 * | |__   _ __   __| | ___ _ _| (___ | |_ _   _| | ___
 * |  __| | '_ \ / _` |/ _ \ '__\___ \| __| | | | |/ _ \
 * | |____| | | | (_| |  __/ |  ____) | |_| |_| | |  __/
 * |______|_| |_|\__,_|\___|_| |_____/ \__|\__, |_|\___|
 *                                          __/ |
 *                                         |___/
 *
 * A PocketMine-MP virion for runtime-themeable, surface-aware text styling.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author IvanCraft623
 */

declare(strict_types=1);

namespace EnderGames\EnderStyle;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use function count;
use function preg_match_all;
use const INF;
use const NAN;

final class ThemeTest extends TestCase{

	public function testDefaultThemeCoversAllCoreAndPaletteTagsOnBothSurfaces() : void{
		self::assertSame(Theme::DEFAULT(), Theme::DEFAULT());
		self::assertSame(SurfacePalette::DEFAULT_DARK(), SurfacePalette::DEFAULT_DARK());
		self::assertSame(SurfacePalette::DEFAULT_LIGHT(), SurfacePalette::DEFAULT_LIGHT());
		self::assertSame(TonePalette::DEFAULT_DARK(), TonePalette::DEFAULT_DARK());
		self::assertSame(TonePalette::DEFAULT_LIGHT(), TonePalette::DEFAULT_LIGHT());
		self::assertSame(ColorPalette::EMPTY(), ColorPalette::EMPTY());
		self::assertSame(ColorPalette::DEFAULT_DARK(), ColorPalette::DEFAULT_DARK());
		self::assertSame(ColorPalette::DEFAULT_LIGHT(), ColorPalette::DEFAULT_LIGHT());

		$theme = Theme::DEFAULT();
		self::assertSame(Surface::DEFAULT_MIN_CONTRAST, $theme->minContrastRatio);
		self::assertSame(10, count(Tag::cases()));

		foreach(Tag::cases() as $tag){
			self::assertSame($tag !== Tag::BRAND, $tag->isFormattingOnly());
		}

		foreach(Surface::cases() as $surface){
			$table = $theme->getTagTable($surface);
			foreach(Tag::cases() as $tag){
				self::assertArrayHasKey($tag->value, $table);
			}
			foreach($table as $tag => $code){
				preg_match_all('/§./u', $code, $matches);
				foreach($matches[0] as $part){
					self::assertTrue($surface->isReadableCode($part, $theme->minContrastRatio), "$tag emits $part on {$surface->name}");
				}
			}
		}
	}

	public function testExtensibleColorPaletteAndCustomThemeOverrides() : void{
		$empty = ColorPalette::EMPTY()->with("vip", TextColor::MINECOIN_GOLD)->with("temp", TextColor::RED);
		self::assertTrue($empty->has("vip"));
		self::assertSame(TextColor::MINECOIN_GOLD, $empty->get("vip"));
		self::assertNull($empty->get("missing"));
		$without = $empty->without("temp");
		self::assertSame(["vip"], $without->getTagNames());
		self::assertSame($without, $without->without("nonexistent"));

		$custom = Theme::DEFAULT()->with(
			brandName: "AcmeNet",
			chatPrefix: "[<brand><vip>] ",
			dark: SurfacePalette::DEFAULT_DARK()->with(
				brand: "&l&5Acme&aNet",
				tones: TonePalette::DEFAULT_DARK()->with(value: TextColor::LIGHT_PURPLE),
				colors: ColorPalette::DEFAULT_DARK()
					->with("dgray", TextColor::DARK_GRAY)
					->with("aqua", TextColor::MATERIAL_DIAMOND)
					->with("vip", TextColor::MINECOIN_GOLD)
			),
			light: SurfacePalette::DEFAULT_LIGHT()->with(
				brand: "&l&5Acme&2Net",
				tones: TonePalette::DEFAULT_LIGHT()->with(value: TextColor::DARK_PURPLE),
				colors: ColorPalette::DEFAULT_LIGHT()->with("vip", TextColor::DARK_RED)
			),
			minContrastRatio: 2.8
		);

		self::assertSame("AcmeNet", $custom->brandName);
		self::assertSame("[<brand><vip>] ", $custom->chatPrefix);
		self::assertSame(2.8, $custom->minContrastRatio);
		self::assertSame("§l§5Acme§aNet§r§f", $custom->dark->getCodeFor(Tag::BRAND));
		self::assertSame("§r§f", $custom->dark->getResetCode());
		self::assertSame("§d", $custom->dark->getCodeFor(Tag::VALUE));
		self::assertSame("§8", $custom->dark->colors->get("dgray")?->value);
		self::assertSame("§s", $custom->dark->colors->get("aqua")?->value);
		self::assertSame("§g", $custom->dark->colors->get("vip")?->value);
		self::assertSame("§4", $custom->light->colors->get("vip")?->value);
		self::assertSame("§l§5Acme§2Net§r§0", $custom->light->getCodeFor(Tag::BRAND));
		self::assertSame("§5", $custom->light->getCodeFor(Tag::VALUE));

		$stripTable = $custom->getStripTable();
		self::assertSame("AcmeNet", $stripTable[Tag::BRAND->value]);
		self::assertSame("", $stripTable["<vip>"]);
		self::assertSame("", $stripTable[TextColor::MATERIAL_AMETHYST->getInlineTag()]);
	}

	public function testHigherMinContrastThresholdRejectsBorderlineColor() : void{
		try{
			Theme::DEFAULT()->with(minContrastRatio: 4.5);
			self::fail("Expected InvalidThemeException when raising minContrastRatio to 4.5");
		}catch(InvalidThemeException $e){
			self::assertSame("dark.colors.blue", $e->path);
			self::assertStringContainsString("contrast ratio", $e->getMessage());
		}
	}

	/**
	 * @return iterable<string, array{\Closure() : mixed, string}>
	 */
	public static function invalidThemeProvider() : iterable{
		yield "empty brand-name" => [
			static fn() => Theme::DEFAULT()->with(brandName: ""),
			"brand-name",
		];
		yield "raw section code in brand-name" => [
			static fn() => Theme::DEFAULT()->with(brandName: "§aServer"),
			"brand-name",
		];
		yield "raw section code in chat-prefix" => [
			static fn() => Theme::DEFAULT()->with(chatPrefix: "§aPrefix"),
			"chat-prefix",
		];
		yield "unknown tag in chat-prefix" => [
			static fn() => Theme::DEFAULT()->with(chatPrefix: "<brand> <oops>"),
			"chat-prefix",
		];
		yield "unreadable inline color in chat-prefix" => [
			static fn() => Theme::DEFAULT()->with(chatPrefix: "<brand> <color:black>»</> "),
			"chat-prefix",
		];
		yield "min-contrast-ratio below 1.0" => [
			static fn() => Theme::DEFAULT()->with(minContrastRatio: 0.9),
			"min-contrast-ratio",
		];
		yield "min-contrast-ratio above 21.0" => [
			static fn() => Theme::DEFAULT()->with(minContrastRatio: 21.1),
			"min-contrast-ratio",
		];
		yield "min-contrast-ratio infinite" => [
			static fn() => Theme::DEFAULT()->with(minContrastRatio: INF),
			"min-contrast-ratio",
		];
		yield "min-contrast-ratio nan" => [
			static fn() => Theme::DEFAULT()->with(minContrastRatio: NAN),
			"min-contrast-ratio",
		];
		yield "invalid palette tag name uppercase" => [
			static fn() => new ColorPalette(["Vip" => TextColor::GOLD]),
			"colors.Vip",
		];
		yield "invalid palette tag name digit prefix" => [
			static fn() => new ColorPalette(["1a" => TextColor::GOLD]),
			"colors.1a",
		];
		yield "invalid palette tag name colon" => [
			static fn() => new ColorPalette(["color:red" => TextColor::RED]),
			"colors.color:red",
		];
		yield "palette tag collides with ok" => [
			static fn() => new ColorPalette(["ok" => TextColor::GREEN]),
			"colors.ok",
		];
		yield "palette tag collides with brand" => [
			static fn() => new ColorPalette(["brand" => TextColor::GOLD]),
			"colors.brand",
		];
		yield "palette tag collides with b" => [
			static fn() => new ColorPalette(["b" => TextColor::GOLD]),
			"colors.b",
		];
		yield "asymmetric tag missing on light" => [
			static fn() => Theme::DEFAULT()->with(
				dark: SurfacePalette::DEFAULT_DARK()->with(
					colors: ColorPalette::DEFAULT_DARK()->with("vip", TextColor::GOLD)
				)
			),
			"light.colors.vip",
		];
		yield "asymmetric tag missing on dark" => [
			static fn() => Theme::DEFAULT()->with(
				light: SurfacePalette::DEFAULT_LIGHT()->with(
					colors: ColorPalette::DEFAULT_LIGHT()->with("vip", TextColor::DARK_RED)
				)
			),
			"dark.colors.vip",
		];
		yield "empty palette brand" => [
			static fn() => new SurfacePalette("", TonePalette::DEFAULT_DARK(), ColorPalette::DEFAULT_DARK()),
			"brand",
		];
		yield "whitespace-only palette brand" => [
			static fn() => new SurfacePalette("   ", TonePalette::DEFAULT_DARK(), ColorPalette::DEFAULT_DARK()),
			"brand",
		];
		yield "code-only palette brand" => [
			static fn() => new SurfacePalette("&l&5", TonePalette::DEFAULT_DARK(), ColorPalette::DEFAULT_DARK()),
			"brand",
		];
		yield "dangling escape in palette brand" => [
			static fn() => new SurfacePalette("Server§", TonePalette::DEFAULT_DARK(), ColorPalette::DEFAULT_DARK()),
			"brand",
		];
		yield "unknown formatting code in dark.brand" => [
			static fn() => Theme::DEFAULT()->with(dark: SurfacePalette::DEFAULT_DARK()->with(brand: "§zBad")),
			"dark.brand",
		];
		yield "unreadable dark.brand" => [
			static fn() => Theme::DEFAULT()->with(dark: SurfacePalette::DEFAULT_DARK()->with(brand: "§0Dark")),
			"dark.brand",
		];
		yield "unreadable light.brand" => [
			static fn() => Theme::DEFAULT()->with(light: SurfacePalette::DEFAULT_LIGHT()->with(brand: "&aLight")),
			"light.brand",
		];
		yield "unreadable dark.tones.ok" => [
			static fn() => Theme::DEFAULT()->with(
				dark: SurfacePalette::DEFAULT_DARK()->with(tones: TonePalette::DEFAULT_DARK()->with(ok: TextColor::BLACK))
			),
			"dark.tones.ok",
		];
		yield "unreadable light.tones.ok" => [
			static fn() => Theme::DEFAULT()->with(
				light: SurfacePalette::DEFAULT_LIGHT()->with(tones: TonePalette::DEFAULT_LIGHT()->with(ok: TextColor::YELLOW))
			),
			"light.tones.ok",
		];
		yield "unreadable light.colors.yellow" => [
			static fn() => Theme::DEFAULT()->with(
				light: SurfacePalette::DEFAULT_LIGHT()->with(colors: ColorPalette::DEFAULT_LIGHT()->with("yellow", TextColor::YELLOW))
			),
			"light.colors.yellow",
		];
	}

	/**
	 * @param \Closure() : mixed $factory
	 */
	#[DataProvider("invalidThemeProvider")]
	public function testRejectsInvalidInvariantsWithPaths(\Closure $factory, string $expectedPath) : void{
		try{
			$factory();
			self::fail("Expected InvalidThemeException for path $expectedPath");
		}catch(InvalidThemeException $e){
			self::assertSame($expectedPath, $e->path);
		}
	}

	public function testFromArrayAndToArrayRoundTrip() : void{
		$custom = Theme::DEFAULT()->with(
			brandName: "EnderGames",
			chatPrefix: "<brand> <dim>»</> ",
			dark: SurfacePalette::DEFAULT_DARK()->with(
				brand: "&l&5Ender&fGames",
				tones: TonePalette::DEFAULT_DARK()->with(value: TextColor::LIGHT_PURPLE),
				colors: ColorPalette::DEFAULT_DARK()->with("vip", TextColor::MINECOIN_GOLD)
			),
			light: SurfacePalette::DEFAULT_LIGHT()->with(
				brand: "&l&5Ender&0Games",
				tones: TonePalette::DEFAULT_LIGHT()->with(value: TextColor::DARK_PURPLE),
				colors: ColorPalette::DEFAULT_LIGHT()->with("vip", TextColor::DARK_RED)
			),
			minContrastRatio: 2.8
		);

		$decoded = Theme::fromArray($custom->toArray());
		self::assertSame($custom->toArray(), $decoded->toArray());
		self::assertSame($custom->dark->getCodeFor(Tag::BRAND), $decoded->dark->getCodeFor(Tag::BRAND));
		self::assertSame($custom->light->getCodeFor(Tag::BRAND), $decoded->light->getCodeFor(Tag::BRAND));
	}

	public function testFromArrayUsesDefaultsForMissingFields() : void{
		$decoded = Theme::fromArray(["brand-name" => "MyServer"]);
		self::assertSame("MyServer", $decoded->brandName);
		self::assertSame("§l§fMyServer§r§f", $decoded->dark->getCodeFor(Tag::BRAND));
		self::assertSame("§l§0MyServer§r§0", $decoded->light->getCodeFor(Tag::BRAND));
	}

	/**
	 * @return iterable<string, array{array<mixed>, string}>
	 */
	public static function invalidArrayPayloadProvider() : iterable{
		yield "non-string brand-name" => [["brand-name" => 123], "brand-name"];
		yield "empty brand-name" => [["brand-name" => ""], "brand-name"];
		yield "non-string chat-prefix" => [["chat-prefix" => []], "chat-prefix"];
		yield "non-numeric contrast" => [["min-contrast-ratio" => "high"], "min-contrast-ratio"];
		yield "non-array dark" => [["dark" => "bad"], "dark"];
		yield "non-string dark.brand" => [["dark" => ["brand" => 42]], "dark.brand"];
		yield "unknown tone colour" => [["dark" => ["tones" => ["ok" => "neon_pink"]]], "dark.tones.ok"];
		yield "non-string tone colour" => [["dark" => ["tones" => ["ok" => 123]]], "dark.tones.ok"];
		yield "non-string colour key" => [["dark" => ["colors" => [0 => "red"]]], "dark.colors"];
		yield "non-string colour value" => [["dark" => ["colors" => ["vip" => true]]], "dark.colors.vip"];
		yield "unknown colour value" => [["dark" => ["colors" => ["vip" => "not_a_color"]]], "dark.colors.vip"];
	}

	/**
	 * @param array<mixed> $payload
	 */
	#[DataProvider("invalidArrayPayloadProvider")]
	public function testFromArrayRejectsInvalidPayload(array $payload, string $expectedPath) : void{
		try{
			Theme::fromArray($payload);
			self::fail("Expected InvalidThemeException for path $expectedPath");
		}catch(InvalidThemeException $e){
			self::assertSame($expectedPath, $e->path);
		}
	}
}
