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

final class TextFitterTest extends TestCase{

	/**
	 * @return iterable<string, array{string, int, string}>
	 */
	public static function fitProvider() : iterable{
		yield "empty" => ["", 5, ""];
		yield "zero max preserves line count" => ["§aabc\ncd", 0, "\n"];
		yield "max below ellipsis with codes" => ["§aabcdef", 2, "§aab"];
		yield "max equals ellipsis" => ["abcd", 3, "abc"];
		yield "max above ellipsis" => ["abcde", 4, "a..."];
		yield "exact boundary with codes" => ["§aabc§r", 3, "§aabc§r"];
		yield "multi-line crlf normalization" => ["abcde\r\n1234567890", 5, "abcde\n12..."];
		yield "consecutive codes before cut" => ["§l§5§aabcdef", 5, "§l§5§aab..."];
		yield "dangling section sign ignored in count" => ["§aabcdef§", 6, "§aabcdef§"];
		yield "dangling section sign dropped when cutting" => ["§aab§cdef§", 4, "§aa..."];
		yield "4-byte emoji utf8" => ["§a🎮🎲🏆🎯🎪", 4, "§a🎮..."];
	}

	#[DataProvider("fitProvider")]
	public function testFitRespectsMaxVisibleLength(string $input, int $maxVisible, string $expected) : void{
		self::assertSame($expected, TextFitter::fit($input, $maxVisible));
	}

	public function testFitSupportsCustomAndEmptyEllipsis() : void{
		self::assertSame("ab…", TextFitter::fit("abcdef", 3, "…"));
		self::assertSame("§aab…", TextFitter::fit("§aabcdef", 3, "…"));
		self::assertSame("a", TextFitter::fit("abcdef", 1, "…"));
		self::assertSame("§aabcd", TextFitter::fit("§aabcdef", 4, ""));
	}

	public function testVisibleLengthIgnoresFormattingAndLoneSectionSign() : void{
		self::assertSame(0, TextFitter::visibleLength(""));
		self::assertSame(10, TextFitter::visibleLength("§l§5Hello§aWorld"));
		self::assertSame(3, TextFitter::visibleLength("§aabc§"));
		self::assertSame(4, TextFitter::visibleLength("🎮🎲🏆🎯"));
		self::assertSame(4, TextFitter::visibleLength("\xffabc"));
	}

	public function testFitScrubsInvalidUtf8AcrossBothPaths() : void{
		self::assertSame("§a?...", TextFitter::fit("§a\xffabcdef", 4));
		self::assertSame("?...", TextFitter::fit("\xffabcdef", 4));
		self::assertSame("?ok", TextFitter::fit("\xffok", 10));
		self::assertSame("§a?ok", TextFitter::fit("§a\xffok", 10));
	}

	public function testFitRejectsNegativeMaxVisible() : void{
		$this->expectException(\InvalidArgumentException::class);
		TextFitter::fit("abcd", -1);
	}
}
