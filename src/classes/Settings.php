<?php

/**
 * The settings of the newsroom (Project Wizard › Newsroom), stored in
 * content/.projectwizard/newsroom.json: per type (blog, news) whether it is
 * on, the posts per page, paging, the date's format,
 * the date in the address and what a post's head shows.
 */
class nrSettings
{
	public const TYPES = ['blog', 'news'];

	public const TYPE_DEFAULTS = [
		'blog' => [
			'enabled'    => true,
			'perPage'    => 9,
			'paging'     => 'pages',
			'dateFormat' => 'long',
			'slugDate'   => 'year',
			'showAuthor' => true,
			'showCategory' => true,
		],
		'news' => [
			'enabled'    => true,
			'perPage'    => 12,
			'paging'     => 'pages',
			'dateFormat' => 'short',
			'slugDate'   => 'year',
			'showAuthor' => false,
			'showCategory' => true,
		],
	];

	public const PAGING       = ['pages', 'more'];
	public const DATE_FORMATS = ['long', 'short', 'relative'];
	public const SLUG_DATES   = ['none', 'year', 'month'];

	public static function file(): string
	{
		return pwConfig::projectDir() . '/newsroom.json';
	}

	private static function stored(): array
	{
		$file = self::file();
		$data = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
		return is_array($data) ? $data : [];
	}

	/** All settings, by type */
	public static function get(bool $fresh = false): array
	{
		static $cache = null;
		if ($cache !== null && !$fresh) return $cache;
		$stored = self::stored();
		$out = [];
		foreach (self::TYPES as $type) {
			$out[$type] = self::clean($type, array_merge(self::TYPE_DEFAULTS[$type], array_intersect_key($stored[$type] ?? [], self::TYPE_DEFAULTS[$type])));
		}
		return $cache = $out;
	}

	/** The settings of one type */
	public static function type(string $type): array
	{
		return self::get()[$type] ?? self::TYPE_DEFAULTS['blog'];
	}

	/** The types switched on */
	public static function enabled(): array
	{
		return array_values(array_filter(self::TYPES, fn ($type) => self::get()[$type]['enabled']));
	}

	/** A block's type: its own if switched on, else the first one that is */
	public static function source(?string $type): string
	{
		$enabled = self::enabled() ?: self::TYPES;
		return in_array($type, $enabled, true) ? $type : $enabled[0];
	}

	public static function save(array $changes): array
	{
		$stored = self::stored();
		foreach (self::TYPES as $type) {
			if (!is_array($changes[$type] ?? null)) continue;
			$stored[$type] = self::clean($type, array_merge(self::TYPE_DEFAULTS[$type], array_intersect_key($stored[$type] ?? [], self::TYPE_DEFAULTS[$type]), array_intersect_key($changes[$type], self::TYPE_DEFAULTS[$type])));
		}
		$file = self::file();
		if (!is_dir(dirname($file))) mkdir(dirname($file), 0755, true);
		file_put_contents($file, json_encode($stored, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
		return self::stored();
	}

	private static function clean(string $type, array $values): array
	{
		$bool = fn ($v) => in_array($v, [true, 'true', 1, '1'], true);
		$pick = fn ($v, array $allowed) => in_array($v, $allowed, true) ? $v : $allowed[0];
		return [
			'enabled'      => $bool($values['enabled']),
			'perPage'      => max(1, min(60, (int) $values['perPage'])),
			'paging'       => $pick($values['paging'], self::PAGING),
			'dateFormat'   => $pick($values['dateFormat'], self::DATE_FORMATS),
			'slugDate'     => $pick($values['slugDate'], ['year', 'none', 'month']),
			'showAuthor'   => $bool($values['showAuthor']),
			'showCategory' => $bool($values['showCategory']),
		];
	}
}
