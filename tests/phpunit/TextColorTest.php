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
use pocketmine\color\Color;
use pocketmine\utils\TextFormat;
use function count;
use function strtoupper;

final class TextColorTest extends TestCase{

	public function testCoversEveryPocketMineColor() : void{
		self::assertSame(count(TextFormat::COLORS), count(TextColor::cases()));
		foreach(TextFormat::COLORS as $code){
			self::assertNotNull(TextColor::tryFrom($code), "Missing TextFormat::COLORS entry '$code'");
		}
	}

	public function testParsesNamesAmpersandsAndSectionCodes() : void{
		foreach(TextColor::cases() as $color){
			self::assertSame($color, TextColor::tryParse($color->getCanonicalName()));
			self::assertSame($color, TextColor::tryParse("  " . strtoupper($color->getCanonicalName()) . " "));
			self::assertSame($color, TextColor::tryParse($color->getAmpersand()));
			self::assertSame($color, TextColor::tryParse(strtoupper($color->getAmpersand())));
			self::assertSame($color, TextColor::tryParse($color->value));
			self::assertSame($color, TextColor::parse($color->getCanonicalName()));
		}

		foreach(["", "   ", "&l", "&r", "&x", TextFormat::BOLD, "magenta"] as $invalid){
			self::assertNull(TextColor::tryParse($invalid));
		}

		$this->expectException(\InvalidArgumentException::class);
		TextColor::parse("not_a_color");
	}

	public function testRgbValuesMatchPocketMinePaletteAndAreCached() : void{
		self::assertSame(0xff000000, TextColor::BLACK->getRgbValue()->toARGB());
		self::assertSame(0xffffffff, TextColor::WHITE->getRgbValue()->toARGB());
		self::assertSame(0xffaa00aa, TextColor::DARK_PURPLE->getRgbValue()->toARGB());
		self::assertSame(0xffe2d3d1, TextColor::MATERIAL_QUARTZ->getRgbValue()->toARGB());
		self::assertSame(0xfffc7812, TextColor::MATERIAL_RESIN->getRgbValue()->toARGB());
		self::assertSame(TextColor::AQUA->getRgbValue(), TextColor::AQUA->getRgbValue());
	}

	public function testInlineTagRoundTripIsCaseSensitive() : void{
		foreach(TextColor::cases() as $color){
			$tag = $color->getInlineTag();
			self::assertSame("<color:{$color->getCanonicalName()}>", $tag);
			self::assertSame($color, TextColor::tryFromInlineTag($tag));
		}

		foreach(["<color:AQUA>", "<color:nope>", "<color:>", "<aqua>", "aqua", "<color:aqua"] as $invalid){
			self::assertNull(TextColor::tryFromInlineTag($invalid));
		}
	}

	public function testSurfaceContrastAndRgbaReadability() : void{
		self::assertTrue(Surface::DARK->getBackgroundColor()->equals(new Color(0x00, 0x00, 0x00)));
		self::assertTrue(Surface::LIGHT->getBackgroundColor()->equals(new Color(0xff, 0xff, 0xff)));

		self::assertEqualsWithDelta(21.0, Surface::DARK->getContrastRatio(TextColor::WHITE), 0.01);
		self::assertEqualsWithDelta(1.0, Surface::LIGHT->getContrastRatio(TextColor::WHITE), 0.01);

		self::assertTrue(TextColor::WHITE->isReadableOn(Surface::DARK));
		self::assertFalse(TextColor::WHITE->isReadableOn(Surface::LIGHT));
		self::assertTrue(TextColor::BLACK->isReadableOn(Surface::LIGHT));
		self::assertFalse(TextColor::BLACK->isReadableOn(Surface::DARK));
		self::assertTrue(TextColor::DARK_PURPLE->isReadableOn(Surface::DARK));
		self::assertTrue(TextColor::DARK_PURPLE->isReadableOn(Surface::LIGHT));

		// DARK_GRAY (#555555) sits at 2.82 on black: fails strict 3.0 default, passes at 2.8
		self::assertFalse(TextColor::DARK_GRAY->isReadableOn(Surface::DARK));
		self::assertTrue(TextColor::DARK_GRAY->isReadableOn(Surface::DARK, 2.8));

		// Translucent Color alpha-compositing over surface background
		self::assertEqualsWithDelta(1.0, Surface::DARK->getContrastRatio(new Color(0xff, 0xff, 0xff, 0x00)), 0.01);
		$translucent = Surface::DARK->getContrastRatio(new Color(0xff, 0xff, 0xff, 0x80));
		self::assertGreaterThan(3.0, $translucent);
		self::assertLessThan(21.0, $translucent);
		self::assertTrue(Surface::DARK->isReadableColor(new Color(0xff, 0xff, 0xff, 0x80)));

		self::assertContains(TextFormat::BLACK, Surface::LIGHT->getReadableCodes());
		self::assertContains(TextFormat::OBFUSCATED, Surface::LIGHT->getReadableCodes());
		self::assertContains(TextColor::BLACK, Surface::LIGHT->getReadableColors());
		self::assertContains(TextColor::DARK_GRAY, Surface::DARK->getReadableColors(2.8));
		self::assertTrue(Surface::DARK->isReadableCode(TextFormat::ITALIC));
		self::assertFalse(Surface::DARK->isReadableCode("§z"));
	}
}
