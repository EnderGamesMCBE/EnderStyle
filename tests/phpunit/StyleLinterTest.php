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

use PHPUnit\Framework\TestCase;

final class StyleLinterTest extends TestCase{

	protected function tearDown() : void{
		Style::setInstance(Style::DEFAULT());
	}

	public function testContainsRawCodesAndFindsUnknownTags() : void{
		self::assertFalse(StyleLinter::containsRawCodes("<ok>Clean</>"));
		self::assertTrue(StyleLinter::containsRawCodes("§aRaw"));
		self::assertTrue(StyleLinter::containsRawCodes("trailing§"));

		self::assertSame([], StyleLinter::findUnknownTags("<brand> <ok>Hi</> <i><obf><dgray><color:material_amethyst>x"));
		self::assertSame(
			["<oops>", "</bad>", "<OK>", "<Brand>", "<color:AQUA>", "<color:nope>", "<color:>", "<d-gray>", "<val_2>"],
			StyleLinter::findUnknownTags("<ok>A <oops>B</bad> <oops> <OK> <Brand> <color:AQUA> <color:nope> <color:> <d-gray> <val_2>")
		);

		$custom = new Style(Theme::DEFAULT()->with(
			dark: SurfacePalette::DEFAULT_DARK()->with(colors: ColorPalette::EMPTY()->with("vip", TextColor::GOLD)),
			light: SurfacePalette::DEFAULT_LIGHT()->with(colors: ColorPalette::EMPTY()->with("vip", TextColor::DARK_RED))
		));
		self::assertSame(["<aqua>"], StyleLinter::findUnknownTags("<vip>VIP <aqua>Blue <color:aqua>", $custom));
	}

	public function testFindUnreadableCodesChecksThemeInlineAndContrastThreshold() : void{
		$custom = new Style(Theme::DEFAULT()->with(
			dark: SurfacePalette::DEFAULT_DARK()->with(tones: TonePalette::DEFAULT_DARK()->with(ok: TextColor::GREEN)),
			light: SurfacePalette::DEFAULT_LIGHT()->with(tones: TonePalette::DEFAULT_LIGHT()->with(ok: TextColor::DARK_GREEN))
		));
		self::assertSame([], StyleLinter::findUnreadableCodes("<ok>Done <yellow>Warn</>", Surface::LIGHT));
		self::assertSame([], StyleLinter::findUnreadableCodes("<ok>Done</>", Surface::LIGHT, $custom));
		self::assertSame(["§e", "§a"], StyleLinter::findUnreadableCodes("§eLiteral §a", Surface::LIGHT));
		self::assertSame(["§0", "§8"], StyleLinter::findUnreadableCodes("§0Black §8Gray", Surface::DARK));
		self::assertSame(["§0"], StyleLinter::findUnreadableCodes("§0Black §8Gray", Surface::DARK, minContrast: 2.8));

		self::assertSame(["§e"], StyleLinter::findUnreadableCodes("<color:yellow>Warn", Surface::LIGHT));
		self::assertSame(["§8"], StyleLinter::findUnreadableCodes("<color:dark_gray>Muted", Surface::DARK));
		self::assertSame([], StyleLinter::findUnreadableCodes("<color:dark_gray>Muted", Surface::DARK, minContrast: 2.8));

		$relaxed = new Style(Theme::DEFAULT()->with(minContrastRatio: 2.8));
		self::assertSame([], StyleLinter::findUnreadableCodes("§8Gray <color:dark_gray>Muted", Surface::DARK, $relaxed));
	}

	public function testIsTagOnlyIsPureAcrossActiveStyles() : void{
		self::assertTrue(StyleLinter::isTagOnly("<green>"));
		self::assertTrue(StyleLinter::isTagOnly("<aqua><b><i><obf><color:material_amethyst>"));
		self::assertFalse(StyleLinter::isTagOnly(""));
		self::assertFalse(StyleLinter::isTagOnly("§a"));
		self::assertFalse(StyleLinter::isTagOnly("<brand>"));
		self::assertFalse(StyleLinter::isTagOnly("<ok>text"));

		Style::setInstance(new Style(Theme::DEFAULT()->with(
			brandName: "X",
			dark: SurfacePalette::DEFAULT_DARK()->with(colors: ColorPalette::EMPTY()->with("vip", TextColor::GOLD)),
			light: SurfacePalette::DEFAULT_LIGHT()->with(colors: ColorPalette::EMPTY()->with("vip", TextColor::DARK_RED))
		)));
		self::assertFalse(StyleLinter::isTagOnly("<brand>"));
		self::assertFalse(StyleLinter::isTagOnly("<green>"));
		self::assertTrue(StyleLinter::isTagOnly("<vip></>"));
	}
}
