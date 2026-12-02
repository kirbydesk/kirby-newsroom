<?php

/**
 * The settings of the newsroom (Project Wizard › Newsroom), stored in
 * content/.projectwizard/newsroom.json: per type (blog, news) the posts per
 * page, paging, the date's format, the date in the
 * address, what a post's head and the overview's list show, and the look
 * of the posts in lists and of a post's head (with colours per variant).
 */
class nrSettings
{
	public const TYPES = ['blog', 'news'];

	public const TYPE_DEFAULTS = [
		'blog' => [
			'perPage'      => 9,
			'paging'       => 'pages',
			'dateFormat'   => 'long',
			'slugDate'     => 'year',
			'showAuthor'   => true,
			// the authors: the post's panel user or chosen from the overview's list
			'authorSource' => 'user',
			'showCategory' => true,
			// the overview's list
			'listDisplay'  => 'cards',
			'listShow'     => ['image', 'date', 'category', 'teaser'],
			'listLead'     => true,
			'listFilter'   => true,
			// the look of the posts in lists (overview and block)
			'imageRatio'   => '3/2',
			'imageRadius'  => 0.5,
			'imageZoom'    => true,
			'cardTile'     => true,
			'cardPadding'  => ['default' => 0.75, 'lg' => 1, 'xl' => 1],
			'cardRadius'   => 0.5,
			'titleSize'    => 'sm',
			'leadTitleSize' => 'lg',
			'gap'          => ['default' => 1.5, 'lg' => 2, 'xl' => 2],
			'leadGap'      => ['default' => 2, 'lg' => 2.5, 'xl' => 2.5],
			'columns'      => ['default' => 1, 'lg' => 2, 'xl' => 3],
			'filterStyle'  => 'pills',
			'pagingStyle'  => 'boxes',
			// the look of a post's head
			'headAlign'       => 'left',
			'headWidth'       => 'content',
			'headTitleSize'   => '3xl',
			'headImage'       => 'below',
			'headImageRatio'  => '21/9',
			'headImageRadius' => 0.5,
			'headAuthor'      => 'image',
			'headDateFormat'  => 'long',
			'headCategory'    => 'above',
			// the head's colour variant (a section of its own)
			'headTheme'       => 'default',
			// colours per variant (empty: the variant's own)
			'colors'       => [],
		],
		'news' => [
			'perPage'      => 12,
			'paging'       => 'pages',
			'dateFormat'   => 'short',
			'slugDate'     => 'year',
			'showAuthor'   => false,
			'authorSource' => 'user',
			'showCategory' => true,
			'listDisplay'  => 'cards',
			'listShow'     => ['image', 'date', 'category'],
			'listLead'     => true,
			'listFilter'   => true,
			'imageRatio'   => '16/9',
			'imageRadius'  => 0.25,
			'imageZoom'    => false,
			'cardTile'     => false,
			'cardPadding'  => ['default' => 0.75, 'lg' => 0.75, 'xl' => 0.75],
			'cardRadius'   => 0.25,
			'titleSize'    => 'xs',
			'leadTitleSize' => 'md',
			'gap'          => ['default' => 1.25, 'lg' => 1.5, 'xl' => 1.5],
			'leadGap'      => ['default' => 1.5, 'lg' => 2, 'xl' => 2],
			'columns'      => ['default' => 1, 'lg' => 3, 'xl' => 4],
			'filterStyle'  => 'underline',
			'pagingStyle'  => 'text',
			'headAlign'       => 'left',
			'headWidth'       => 'narrow',
			'headTitleSize'   => '2xl',
			'headImage'       => 'below',
			'headImageRatio'  => '16/9',
			'headImageRadius' => 0.25,
			'headAuthor'      => 'name',
			'headDateFormat'  => 'long',
			'headCategory'    => 'date',
			'headTheme'       => 'default',
			'colors'       => [],
		],
	];

	/** The choices (the first: the fallback) */
	public const CHOICES = [
		'listDisplay'    => ['cards', 'list', 'compact'],
		// (the heading's size steps, Elements › Heading)
		'titleSize'      => ['sm', 'xs', 'md', 'lg', 'xl', '2xl', '3xl'],
		'leadTitleSize'  => ['lg', 'xs', 'sm', 'md', 'xl', '2xl', '3xl'],
		'imageRatio'     => ['3/2', '4/3', '16/9', '1/1'],
		'filterStyle'    => ['pills', 'underline', 'text'],
		'pagingStyle'    => ['boxes', 'text'],
		'headAlign'      => ['left', 'center'],
		'headWidth'      => ['content', 'narrow', 'full'],
		'headTitleSize'  => ['3xl', 'md', 'lg', 'xl', '2xl'],
		'headImage'      => ['below', 'above', 'none'],
		'headImageRatio' => ['21/9', '16/9', '3/2'],
		'headAuthor'     => ['image', 'name'],
		'headDateFormat' => ['long', 'short', 'relative'],
		'headCategory'   => ['above', 'date'],
		'authorSource'   => ['user', 'list'],
		'headTheme'      => ['default', 'variant', 'variant2', 'variant3'],
	];
	public const SHOW    = ['image', 'date', 'category', 'author', 'teaser'];
	public const LENGTHS = ['imageRadius' => 3, 'cardRadius' => 3, 'headImageRadius' => 3];
	/** Values per device (phone, tablet from 1024 px, desktop from 1280 px): their largest */
	public const RESPONSIVE = ['cardPadding' => 3, 'gap' => 6, 'leadGap' => 6, 'columns' => 6];
	public const DEVICES    = ['default', 'lg', 'xl'];
	public const COLORS  = ['tile', 'title', 'text', 'category', 'date', 'filter', 'filterText', 'headCategory', 'headMeta'];

	/** The colours' start per variant (as the blocks' own: light variants, then dark ones) */
	public const COLOR_DEFAULTS = [
		'default'  => ['tile' => '#F5F5F5', 'title' => '#262626', 'text' => '#262626', 'category' => '#1D548B', 'date' => '#737373', 'filter' => '#1D548B', 'filterText' => '#FFFFFF', 'headCategory' => '#1D548B', 'headMeta' => '#737373'],
		'variant'  => ['tile' => '#FFFFFF', 'title' => '#262626', 'text' => '#262626', 'category' => '#1D548B', 'date' => '#737373', 'filter' => '#1D548B', 'filterText' => '#FFFFFF', 'headCategory' => '#1D548B', 'headMeta' => '#737373'],
		'variant2' => ['tile' => '#FFFFFF1A', 'title' => '#FFFFFF', 'text' => '#FFFFFF', 'category' => '#8CBAE7', 'date' => '#FFFFFFBF', 'filter' => '#FFFFFF', 'filterText' => '#1D548B', 'headCategory' => '#8CBAE7', 'headMeta' => '#FFFFFFBF'],
		'variant3' => ['tile' => '#FFFFFF1A', 'title' => '#FFFFFF', 'text' => '#FFFFFF', 'category' => '#8CBAE7', 'date' => '#FFFFFFBF', 'filter' => '#FFFFFF', 'filterText' => '#1D548B', 'headCategory' => '#8CBAE7', 'headMeta' => '#FFFFFFBF'],
	];

	/** A type's colours of a variant: the start, its own ones over it */
	public static function colors(string $type, string $theme): array
	{
		return array_merge(self::COLOR_DEFAULTS[$theme] ?? self::COLOR_DEFAULTS['default'], self::type($type)['colors'][$theme] ?? []);
	}

	public const PAGING       = ['pages', 'more', 'auto'];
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

	/** The types in use: those with an overview (none yet: both) */
	public static function used(): array
	{
		static $used = null;
		return $used ??= (array_values(array_filter(self::TYPES, fn ($type) => nrPosts::overview($type) !== null)) ?: self::TYPES);
	}

	/** A block's type: its own if in use, else the first one that is */
	public static function source(?string $type): string
	{
		$used = self::used();
		return in_array($type, $used, true) ? $type : $used[0];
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
		$out = [
			'perPage'      => max(1, min(60, (int) $values['perPage'])),
			'paging'       => $pick($values['paging'], self::PAGING),
			'dateFormat'   => $pick($values['dateFormat'], self::DATE_FORMATS),
			'slugDate'     => $pick($values['slugDate'], ['year', 'none', 'month']),
			'showAuthor'   => $bool($values['showAuthor']),
			'showCategory' => $bool($values['showCategory']),
			'listShow'     => array_values(array_intersect(self::SHOW, (array) $values['listShow'])),
			'listLead'     => $bool($values['listLead']),
			'listFilter'   => $bool($values['listFilter']),
			'imageZoom'    => $bool($values['imageZoom']),
			'cardTile'     => $bool($values['cardTile']),
		];
		foreach (self::CHOICES as $key => $allowed) {
			// (the type's own start first, then the others)
			$out[$key] = $pick($values[$key], array_values(array_unique([self::TYPE_DEFAULTS[$type][$key], ...$allowed])));
		}
		foreach (self::LENGTHS as $key => $max) {
			$out[$key] = round(max(0, min($max, (float) $values[$key])), 2);
		}
		// (per device; a single value of older settings: for all)
		foreach (self::RESPONSIVE as $key => $max) {
			$given = is_array($values[$key]) ? $values[$key] : array_fill_keys(self::DEVICES, $values[$key]);
			foreach (self::DEVICES as $device) {
				$value = (float) ($given[$device] ?? self::TYPE_DEFAULTS[$type][$key][$device]);
				$out[$key][$device] = $key === 'columns' ? (int) max(1, min($max, $value)) : round(max(0, min($max, $value)), 2);
			}
		}
		// colours: per variant, hex values only
		$out['colors'] = [];
		foreach ((array) $values['colors'] as $theme => $colors) {
			if (!is_array($colors) || !preg_match('/^[a-z0-9]+$/', (string) $theme)) continue;
			foreach (self::COLORS as $key) {
				$color = trim((string) ($colors[$key] ?? ''));
				if (preg_match('/^#[0-9a-fA-F]{3,8}$/', $color)) $out['colors'][$theme][$key] = $color;
			}
		}
		return $out;
	}
}
