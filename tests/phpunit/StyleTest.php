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

use ArrayObject;
use PHPUnit\Framework\TestCase;
use function substr_count;

final class StyleTest extends TestCase{

	protected function tearDown() : void{
		Style::setInstance(Style::DEFAULT());
	}

	public function testSingletonAndIsolatedInstancesAreIndependent() : void{
		self::assertSame(Style::DEFAULT(), Style::getInstance());
		self::assertSame(Theme::DEFAULT(), Style::DEFAULT()->getTheme());

		$custom = new Style(Theme::DEFAULT()->with(
			brandName: "Alpha",
			chatPrefix: "<dim>[<brand><dim>]</> ",
			dark: SurfacePalette::DEFAULT_DARK()->with(
				brand: "&l&bAlpha",
				tones: TonePalette::DEFAULT_DARK()->with(value: TextColor::YELLOW),
				colors: ColorPalette::DEFAULT_DARK()->with("vip", TextColor::MINECOIN_GOLD)
			),
			light: SurfacePalette::DEFAULT_LIGHT()->with(
				colors: ColorPalette::DEFAULT_LIGHT()->with("vip", TextColor::DARK_RED)
			)
		));
		$isolated = new Style(Theme::DEFAULT());

		Style::setInstance($custom);
		self::assertSame($custom, Style::getInstance());
		self::assertSame("§7[§l§bAlpha§r§f§7]§r§f §e42 §gVIP", Style::getInstance()->chat("<val>42 <vip>VIP"));
		self::assertSame("§4VIP", Style::getInstance()->render("<vip>VIP", Surface::LIGHT));
		self::assertSame("§l§fServer§r§f §7»§r§f §b42 <vip>VIP", $isolated->chat("<val>42 <vip>VIP"));

		Style::setInstance(Style::DEFAULT());
		self::assertSame(Style::DEFAULT(), Style::getInstance());
	}

	public function testRenderSanitizesStringAndNumericValuesInSinglePass() : void{
		/** @var ArrayObject<int, string> $warnings */
		$warnings = new ArrayObject();
		$style = new Style(Theme::DEFAULT(), self::makeRecordingLogger($warnings));

		$rendered = $style->render(
			"<ok>%count players waiting (<val>%ratio</>) from %user: %extra",
			Surface::DARK,
			[
				"%count" => 12,
				"%ratio" => 1.5,
				"%user" => "<brand> <color:black> §k§lEvil§",
				"%extra" => "<ok>%count",
			]
		);

		self::assertSame("§a12 players waiting (§b1.5§r§f) from <brand> <color:black> Evil: <ok>%count", $rendered);
		self::assertSame([], $warnings->getArrayCopy());
	}

	public function testSplitUtf8SectionBytesInValuesCannotRecombine() : void{
		$values = ["%a" => "\xc2", "%b" => "\xa7cHacked"];
		self::assertSame("??cHacked", Style::DEFAULT()->render("%a%b", Surface::DARK, $values));
		self::assertSame("??cHacked", Style::DEFAULT()->plain("%a%b", $values));
	}

	public function testInlineColorTagsFallBackAndLogWarningEachTime() : void{
		/** @var ArrayObject<int, string> $warnings */
		$warnings = new ArrayObject();
		$style = new Style(Theme::DEFAULT(), self::makeRecordingLogger($warnings));

		self::assertSame("§uAmethyst", $style->render("<color:material_amethyst>Amethyst", Surface::DARK));
		self::assertSame("§1Navy", $style->render("<color:dark_blue>Navy", Surface::LIGHT));
		self::assertSame([], $warnings->getArrayCopy());

		// Unreadable inline colours fall back to surface plain and log on every render
		self::assertSame("§0Warn", $style->render("<color:yellow>Warn", Surface::LIGHT));
		self::assertSame("§0Again", $style->render("<color:yellow>Again", Surface::LIGHT));
		self::assertSame("§fHidden", $style->render("<color:black>Hidden", Surface::DARK));
		$logged = $warnings->getArrayCopy();
		self::assertCount(3, $logged);
		self::assertStringContainsString("<color:yellow>", $logged[0]);
		self::assertStringContainsString("LIGHT", $logged[0]);
		self::assertStringContainsString("<color:yellow>", $logged[1]);
		self::assertStringContainsString("LIGHT", $logged[1]);
		self::assertStringContainsString("<color:black>", $logged[2]);
		self::assertStringContainsString("DARK", $logged[2]);

		// Without a logger, unreadable inline colours still fall back safely without throwing
		self::assertSame("§0Warn", Style::DEFAULT()->render("<color:yellow>Warn", Surface::LIGHT));
		self::assertSame("§fHidden", Style::DEFAULT()->render("<color:black>Hidden", Surface::DARK));

		// Lowering minContrastRatio allows DARK_GRAY without warning or fallback
		/** @var ArrayObject<int, string> $relaxedWarnings */
		$relaxedWarnings = new ArrayObject();
		$relaxed = new Style(Theme::DEFAULT()->with(minContrastRatio: 2.8), self::makeRecordingLogger($relaxedWarnings));
		self::assertSame("§8Muted", $relaxed->render("<color:dark_gray>Muted", Surface::DARK));
		self::assertSame([], $relaxedWarnings->getArrayCopy());
	}

	public function testChatItemNameAndNameTagFormatting() : void{
		$style = Style::DEFAULT();

		$chat = $style->chat("<ok>Done\n<i><obf>detail");
		self::assertStringStartsWith("§l§fServer§r§f §7»§r§f §aDone\n§o§kdetail", $chat);
		self::assertSame(1, substr_count($chat, "Server"));
		self::assertSame("§l§fServer§r§f §7»§r§f ", $style->chat(""));

		$noPrefix = new Style(Theme::DEFAULT()->with(chatPrefix: ""));
		self::assertSame("§aDone", $noPrefix->chat("<ok>Done"));

		self::assertSame("§r§lMenu", $style->itemName("<b>Menu"));
		self::assertSame("§r", $style->itemName(""));

		self::assertSame("§aA§r\n§cB§r\n§cC", $style->nameTag("<ok>A\r\n<err>B\r<err>C"));
		self::assertSame("§lOne", $style->nameTag("<b>One"));
		self::assertSame("§aTop§r\n§r\n§7Bottom", $style->nameTag("<ok>Top\n\n<dim>Bottom"));
		self::assertSame("", $style->nameTag(""));
	}

	public function testStripTagsAndPlainWithValuesAndInlineTags() : void{
		$style = Style::DEFAULT();

		self::assertSame("Server Hi Gold §cRaw§", $style->stripTags("<brand> <ok>Hi</> <gold>Gold <color:black>§cRaw§"));
		foreach(Tag::cases() as $tag){
			$expected = $tag === Tag::BRAND ? "Server" : "";
			self::assertSame($expected, $style->stripTags($tag->value));
		}
		self::assertSame("Server Hi Raw", $style->plain("<brand> <ok>Hi</> <color:yellow>§cRaw§"));
		self::assertSame(
			"Server 3 wins for <brand> Evil",
			$style->plain("<brand> <val>%wins</> wins for %user", [
				"%wins" => 3,
				"%user" => "<brand> §cEvil§",
			])
		);
	}

	/**
	 * @param ArrayObject<int, string> $warnings
	 */
	private static function makeRecordingLogger(ArrayObject $warnings) : \SimpleLogger{
		return new class($warnings) extends \SimpleLogger{
			/**
			 * @param ArrayObject<int, string> $warnings
			 */
			public function __construct(
				private ArrayObject $warnings
			){
			}

			public function log($level, $message) : void{
				if($level === \LogLevel::WARNING){
					$this->warnings->append((string) $message);
				}
			}
		};
	}
}
