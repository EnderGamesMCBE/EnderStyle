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

final class FormattingTest extends TestCase{

	public function testContainsExtractStripNormalizeAndLineEndings() : void{
		self::assertFalse(Formatting::containsRawCodes("plain"));
		self::assertTrue(Formatting::containsRawCodes("trailing§"));

		self::assertSame([], Formatting::extractCodes("plain"));
		self::assertSame([], Formatting::extractCodes("trailing§"));
		self::assertSame(["§l", "§5", "§a", "§z"], Formatting::extractCodes("§l§5Hello§aWorld§z§"));
		self::assertSame(["§a"], Formatting::extractCodes("\xff§aBad§"));

		self::assertSame("Server", Formatting::stripCodes("§l§fServer§"));
		self::assertSame("?bad?", Formatting::stripCodes("\xff§abad\xfe§"));
		self::assertSame("?", Formatting::stripCodes("\xc2"));
		self::assertSame("?c", Formatting::stripCodes("\xa7c"));

		self::assertSame("§l§5Hello§aWorld §g§v§k§o§r &w &z &x", Formatting::normalizeAmpersands("&L&5Hello&aWorld &g&V&k&o&r &w &z &x"));

		self::assertSame("a\nb\nc", Formatting::normalizeLineEndings("a\r\nb\rc"));
		self::assertSame("plain", Formatting::normalizeLineEndings("plain"));
	}
}
