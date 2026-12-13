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

use function array_keys;
use function implode;
use function is_finite;
use function preg_match_all;
use function sprintf;
use function str_ends_with;
use function str_starts_with;
use function substr;

/**
 * Immutable theme configuring the brand name, chat prefix, dark/light {@see SurfacePalette}s, and contrast threshold.
 */
final class Theme{

	private static ?self $default = null;

	/** @var non-empty-string */
	public readonly string $brandName;

	public function __construct(
		string $brandName,
		public readonly string $chatPrefix,
		public readonly SurfacePalette $dark,
		public readonly SurfacePalette $light,
		public readonly float $minContrastRatio = Surface::DEFAULT_MIN_CONTRAST
	){
		if($brandName === ""){
			throw InvalidThemeException::at("brand-name", "must not be empty");
		}
		if(Formatting::containsRawCodes($brandName)){
			throw InvalidThemeException::at("brand-name", "must not contain raw formatting codes");
		}
		if(Formatting::containsRawCodes($chatPrefix)){
			throw InvalidThemeException::at("chat-prefix", "must not contain raw formatting codes");
		}
		if(!is_finite($minContrastRatio) || $minContrastRatio < 1.0 || $minContrastRatio > 21.0){
			throw InvalidThemeException::at("min-contrast-ratio", "must be between 1.0 and 21.0");
		}

		$this->brandName = $brandName;
		foreach($this->dark->colors->getTagNames() as $name){
			if(!$this->light->colors->has($name)){
				throw InvalidThemeException::at(
					"light.colors.$name",
					"missing colour tag '$name' defined on DARK surface"
				);
			}
		}
		foreach($this->light->colors->getTagNames() as $name){
			if(!$this->dark->colors->has($name)){
				throw InvalidThemeException::at(
					"dark.colors.$name",
					"missing colour tag '$name' defined on LIGHT surface"
				);
			}
		}

		if(preg_match_all(StyleLinter::TAG_PATTERN, $chatPrefix, $matches) > 0){
			$unknownTags = [];
			foreach($matches[0] as $tag){
				if(!$this->isKnownTag($tag)){
					$unknownTags[$tag] = true;
					continue;
				}
				$inline = TextColor::tryFromInlineTag($tag);
				if($inline !== null){
					$ratio = Surface::DARK->getContrastRatio($inline);
					if($ratio < $this->minContrastRatio){
						throw InvalidThemeException::at(
							"chat-prefix",
							sprintf(
								"inline colour tag '%s' (%s) has contrast ratio %.2f on DARK surface (minimum %.2f)",
								$inline->getInlineTag(),
								$inline->value,
								$ratio,
								$this->minContrastRatio
							)
						);
					}
				}
			}
			if($unknownTags !== []){
				throw InvalidThemeException::at("chat-prefix", "contains unknown tags: " . implode(", ", array_keys($unknownTags)));
			}
		}

		$this->dark->validateFor(Surface::DARK, "dark", $this->minContrastRatio);
		$this->light->validateFor(Surface::LIGHT, "light", $this->minContrastRatio);
	}

	public static function DEFAULT() : self{
		return self::$default ??= new self(
			brandName: "Server",
			chatPrefix: Tag::BRAND->value . " " . Tag::DIM->value . "»" . Tag::RESET->value . " ",
			dark: SurfacePalette::DEFAULT_DARK(),
			light: SurfacePalette::DEFAULT_LIGHT()
		);
	}

	public function with(
		?string $brandName = null,
		?string $chatPrefix = null,
		?SurfacePalette $dark = null,
		?SurfacePalette $light = null,
		?float $minContrastRatio = null
	) : self{
		return new self(
			brandName: $brandName ?? $this->brandName,
			chatPrefix: $chatPrefix ?? $this->chatPrefix,
			dark: $dark ?? $this->dark,
			light: $light ?? $this->light,
			minContrastRatio: $minContrastRatio ?? $this->minContrastRatio
		);
	}

	public function isKnownTag(string $tag) : bool{
		if(Tag::tryFrom($tag) !== null || TextColor::tryFromInlineTag($tag) !== null){
			return true;
		}
		return str_starts_with($tag, "<") && str_ends_with($tag, ">") && $this->dark->colors->has(substr($tag, 1, -1));
	}

	public function getPalette(Surface $surface) : SurfacePalette{
		return match($surface){
			Surface::DARK => $this->dark,
			Surface::LIGHT => $this->light,
		};
	}

	/**
	 * @return array<string, string> tag value => rendered Minecraft codes
	 */
	public function getTagTable(Surface $surface) : array{
		return $this->getPalette($surface)->getTagTable();
	}

	/**
	 * @return array<string, string> tag value => plain text
	 */
	public function getStripTable() : array{
		$table = [];
		foreach(Tag::cases() as $tag){
			$table[$tag->value] = $tag === Tag::BRAND ? $this->brandName : "";
		}
		foreach($this->dark->colors->getTagNames() as $name){
			$table["<$name>"] = "";
		}
		foreach(TextColor::cases() as $color){
			$table[$color->getInlineTag()] = "";
		}
		return $table;
	}
}
