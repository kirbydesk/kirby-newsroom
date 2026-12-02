<?php

use Kirby\Cms\Page;
use Kirby\Cms\Pages;

/**
 * The posts of the newsroom: which pages are overviews and posts, the
 * posts to show (published, newest first), their dates, categories and
 * addresses.
 *
 * Templates: an overview is "blog" / "news", a post "blog-post" /
 * "news-post". A post shows from its date on – before, only to people
 * logged in to the Panel.
 */
class nrPosts
{
	/** "blog" for blog, blog-post; null for any other page */
	public static function type(?Page $page): ?string
	{
		if ($page === null) return null;
		$template = $page->intendedTemplate()->name();
		$type = str_ends_with($template, '-post') ? substr($template, 0, -5) : $template;
		return in_array($type, nrSettings::TYPES, true) ? $type : null;
	}

	public static function isOverview(?Page $page): bool
	{
		return $page !== null && in_array($page->intendedTemplate()->name(), nrSettings::TYPES, true);
	}

	public static function isPost(?Page $page): bool
	{
		return $page !== null && self::type($page) !== null && !self::isOverview($page);
	}

	/** The overview pages of the given types (all languages share them) */
	public static function overviews(array $types): Pages
	{
		static $all = null;
		$all ??= site()->index()->filter(fn ($page) => self::isOverview($page));
		return $all->filter(fn ($page) => in_array($page->intendedTemplate()->name(), $types, true));
	}

	/** The overview of a type (drafts too; null: none) */
	public static function overview(string $type): ?Page
	{
		return site()->index(true)->filter(fn ($page) => $page->intendedTemplate()->name() === $type)->first();
	}

	/** Whether there is an overview of a type already (drafts too) */
	public static function hasOverview(string $type): bool
	{
		return site()->index(true)->filter(fn ($page) => $page->intendedTemplate()->name() === $type)->isNotEmpty();
	}

	/** Whether a post is out (its date reached; a minute early, as the Panel
	 *  rounds "now" of a new post to the nearest minute) */
	public static function isPublished(Page $post): bool
	{
		$time = self::time($post);
		return $time === null || $time <= time() + 60;
	}

	public static function time(Page $post): ?int
	{
		$date = $post->content()->get('date');
		return $date->isNotEmpty() ? $date->toDate() : null;
	}

	/**
	 * The posts to show, newest first. Options: types (["blog", "news"]),
	 * category ("blog:id" or its id), exclude (ids), limit.
	 */
	public static function posts(array $options = []): Pages
	{
		$types = array_values(array_intersect($options['types'] ?? nrSettings::TYPES, nrSettings::TYPES));
		$posts = new Pages([]);
		foreach (self::overviews($types) as $overview) {
			$posts = $posts->add($overview->children()->listed()->filter(fn ($page) => self::isPost($page)));
		}
		$posts = $posts->filter(fn ($post) => self::isPublished($post));
		// (the block's "blog:slug", the overview's own "slug")
		if (!empty($options['category'])) {
			[$catType, $catSlug] = str_contains($options['category'], ':') ? explode(':', $options['category'], 2) : [null, $options['category']];
			$posts = $posts->filter(fn ($post) => in_array($catSlug, self::categoryIdsOf($post), true) && ($catType === null || self::type($post) === $catType));
		}
		if (!empty($options['exclude'])) {
			$posts = $posts->not(...(array) $options['exclude']);
		}
		$posts = $posts->sortBy(fn ($post) => self::time($post) ?? 0, 'desc');
		return !empty($options['limit']) ? $posts->limit((int) $options['limit']) : $posts;
	}

	/**
	 * The look set in the Project Wizard (Newsroom › Blog / News): CSS
	 * variables per type, the colours per variant – once per page, before
	 * the first list or head (none: "")
	 */
	public static function style(): string
	{
		static $done = false;
		if ($done) return '';
		$done = true;
		$css = '';
		foreach (nrSettings::TYPES as $type) {
			$s = nrSettings::type($type);
			$vars = self::vars($type);
			$css .= '[data-newsroom-type="' . $type . '"]{' . implode('', array_map(fn ($k, $v) => '--nr-' . $k . ':' . $v . ';', array_keys($vars), $vars)) . '}';
			// (per device: tablet from 1024 px, desktop from 1280 px)
			foreach (['lg' => 1024, 'xl' => 1280] as $device => $width) {
				$css .= '@media (min-width:' . $width . 'px){[data-newsroom-type="' . $type . '"]{' . implode('', array_map(fn ($k, $v) => '--nr-' . $k . ':' . $v . ';', array_keys(self::deviceVars($type, $device)), self::deviceVars($type, $device))) . '}}';
			}
			foreach (array_keys(nrSettings::COLOR_DEFAULTS) as $theme) {
				$lines = '';
				foreach (self::colorVars(nrSettings::colors($type, $theme)) as $name => $color) $lines .= $name . ':' . $color . ';';
				if ($lines) $css .= '[data-style="' . $theme . '"] [data-newsroom-type="' . $type . '"],[data-style="' . $theme . '"][data-newsroom-type="' . $type . '"]{' . $lines . '}';
			}
		}
		return $css ? '<style>' . $css . '</style>' . "\n" : '';
	}

	/** A type's look as variables (without "--nr-") */
	public static function vars(string $type): array
	{
		$s = nrSettings::type($type);
		$rem = fn ($v) => $v . 'rem';
		return [
			'image-ratio'       => $s['imageRatio'],
			'image-radius'      => $rem($s['imageRadius']),
			'zoom'              => $s['imageZoom'] ? '1.03' : '1',
			...self::deviceVars($type, 'default'),
			'card-radius'       => $rem($s['cardRadius']),
			'title-size'        => 'var(--heading-size-' . $s['titleSize'] . ')',
			'lead-title-size'   => 'var(--heading-size-' . $s['leadTitleSize'] . ')',
			'head-image-ratio'  => $s['headImageRatio'],
			'head-image-radius' => $rem($s['headImageRadius']),
		];
	}

	/** A type's values of a device as variables (without "--nr-") */
	public static function deviceVars(string $type, string $device): array
	{
		$s = nrSettings::type($type);
		return [
			'card-padding' => ($s['cardTile'] ? $s['cardPadding'][$device] : 0) . 'rem',
			'gap'          => $s['gap'][$device] . 'rem',
			'lead-gap'     => $s['leadGap'][$device] . 'rem',
			'columns'      => $s['columns'][$device],
		];
	}

	/** Colours of a variant as variables ("--nr-category" => "#…") */
	public static function colorVars(array $colors): array
	{
		$names = ['tile' => 'tile', 'title' => 'title', 'text' => 'text', 'category' => 'category', 'date' => 'date', 'filter' => 'filter', 'filterText' => 'filter-text', 'headCategory' => 'head-category', 'headMeta' => 'head-meta'];
		$out = [];
		foreach ($colors as $key => $color) if (isset($names[$key]) && $color) $out['--nr-' . $names[$key]] = $color;
		return $out;
	}

	/** The categories of an overview: id => name (the id fixed, older ones: their slug) */
	public static function categories(?Page $overview): array
	{
		if ($overview === null) return [];
		$out = [];
		foreach ($overview->content()->get('categories')->toStructure() as $item) {
			$id = trim((string) $item->content()->get('id')->or($item->content()->get('slug'))->value());
			if ($id !== '') $out[$id] = (string) $item->content()->get('name')->value() ?: $id;
		}
		return $out;
	}

	/** A category's part of the filter's address: from its name (id => slug) */
	public static function categorySlugs(array $categories): array
	{
		$out = [];
		foreach ($categories as $id => $name) {
			$slug = \Kirby\Toolkit\Str::slug($name) ?: $id;
			while (in_array($slug, $out, true)) $slug .= '-' . count($out);
			$out[$id] = $slug;
		}
		return $out;
	}

	/**
	 * The categories' rows with an id each: new ones get one from their name
	 * (unique), older ones their slug. Null when all have one already.
	 */
	public static function categoryIds(array $rows): ?array
	{
		$taken = array_filter(array_map(fn ($row) => $row['id'] ?? $row['slug'] ?? null, $rows));
		$changed = false;
		foreach ($rows as &$row) {
			if (!empty($row['id'])) continue;
			$id = $row['slug'] ?? null;
			if (empty($id)) {
				$base = \Kirby\Toolkit\Str::slug((string) ($row['name'] ?? '')) ?: 'category';
				$id = $base;
				for ($n = 2; in_array($id, $taken, true); $n++) $id = $base . '-' . $n;
			}
			$taken[] = $row['id'] = $id;
			unset($row['slug']);
			$changed = true;
		}
		return $changed ? $rows : null;
	}

	/**
	 * A block's category ("blog:id", null: all): its field for the source,
	 * else the one field of older blocks (when of that type)
	 */
	public static function blockCategory(\Kirby\Cms\Block $block, string $source): ?string
	{
		$id = $block->content()->get('category' . $source)->value();
		if ($id) return $source . ':' . $id;
		$old = (string) $block->content()->get('category')->value();
		return str_starts_with($old, $source . ':') ? $old : null;
	}

	/** A post's categories: their ids (several; older posts: one) */
	public static function categoryIdsOf(Page $post): array
	{
		return $post->content()->get('category')->split(',');
	}

	/** A post's categories: their names, with a comma (null: none) */
	public static function category(Page $post): ?string
	{
		$all   = self::categories($post->parent());
		$names = array_values(array_filter(array_map(fn ($id) => $all[$id] ?? null, self::categoryIdsOf($post))));
		return $names ? implode(', ', $names) : null;
	}

	/** The categories with at least one published post (id => name) */
	public static function usedCategories(array $categories, array $types): array
	{
		$used = [];
		foreach (self::posts(['types' => $types]) as $post) {
			foreach (self::categoryIdsOf($post) as $id) $used[$id] = true;
		}
		return array_filter($categories, fn ($id) => isset($used[$id]), ARRAY_FILTER_USE_KEY);
	}

	/** The authors of an overview's list: id => name, position, photo */
	public static function authorList(?Page $overview): array
	{
		if ($overview === null) return [];
		$out = [];
		foreach ($overview->content()->get('authors')->toStructure() as $item) {
			$id = trim((string) $item->content()->get('id')->value());
			if ($id === '') continue;
			$out[$id] = [
				'name'     => (string) $item->content()->get('name')->value() ?: $id,
				'position' => trim((string) $item->content()->get('position')->value()),
				'image'    => $item->content()->get('image')->toFile(),
			];
		}
		return $out;
	}

	/**
	 * A post's authors (Project Wizard › Newsroom: its panel user, or those
	 * chosen from the overview's list): name, position, photo each
	 */
	public static function authors(Page $post): array
	{
		if (nrSettings::type(self::type($post))['authorSource'] === 'list') {
			$list = self::authorList($post->parent());
			return array_values(array_filter(array_map(fn ($id) => $list[$id] ?? null, $post->content()->get('authors')->split(','))));
		}
		$user = $post->content()->get('author')->toUser();
		return $user ? [['name' => (string) $user->name()->value() ?: $user->email(), 'position' => '', 'image' => $user->avatar()]] : [];
	}

	/** Names as a sentence: "A", "A and B", "A, B and C" */
	public static function names(array $names): string
	{
		$last = array_pop($names);
		return $names ? implode(', ', $names) . ' ' . t('newsroom.and') . ' ' . $last : (string) $last;
	}

	/** A post's authors: their names (null: none) */
	public static function author(Page $post): ?string
	{
		$names = array_column(self::authors($post), 'name');
		return $names ? self::names($names) : null;
	}

	/** A post's teaser: its own, else the beginning of its first text */
	public static function teaser(Page $post, int $length = 180): string
	{
		$own = trim((string) $post->content()->get('teaser')->value());
		if ($own !== '') return $own;
		$text = '';
		foreach ($post->content()->get('blocks')->toBlocks() as $block) {
			$editor = json_decode((string) $block->content()->get('editor')->value(), true);
			$raw = is_array($editor) ? ($editor[$editor['mode'] ?? 'textarea'] ?? '') : '';
			if (trim(strip_tags((string) $raw)) !== '') {
				$text = trim(preg_replace('/\s+/', ' ', strip_tags((string) $raw)));
				break;
			}
		}
		return \Kirby\Toolkit\Str::short($text, $length, ' …');
	}

	/** A post's date as the type's format wants it (long, short, relative) */
	public static function date(Page $post, ?string $format = null): string
	{
		$time = self::time($post);
		if ($time === null) return '';
		// (the lists' format, unless one is given – the post's own)
		$format ??= nrSettings::type(self::type($post) ?? 'blog')['dateFormat'];
		$locale = kirby()->language()?->locale(LC_ALL) ?? (option('locale') ?: 'de_DE');
		$locale = is_array($locale) ? reset($locale) : $locale;

		if ($format === 'relative') {
			$days = (int) floor((strtotime('today') - strtotime('today', $time)) / 86400);
			if ($days <= 0) return t('newsroom.date.today', 'Today');
			if ($days === 1) return t('newsroom.date.yesterday', 'Yesterday');
			if ($days < 7) return tt('newsroom.date.days', null, ['count' => $days]);
			// (older than a week: as the long date)
			$format = 'long';
		}
		if (class_exists('IntlDateFormatter')) {
			$style = $format === 'short' ? \IntlDateFormatter::MEDIUM : \IntlDateFormatter::LONG;
			$formatter = new \IntlDateFormatter((string) $locale, $style, \IntlDateFormatter::NONE);
			if ($format === 'short') $formatter->setPattern(str_starts_with((string) $locale, 'en') ? 'MM/dd/yyyy' : 'dd.MM.yyyy');
			$out = $formatter->format($time);
			if ($out !== false) return $out;
		}
		return date($format === 'short' ? 'd.m.Y' : 'j. F Y', $time);
	}

	/** The machine-readable date (for <time datetime>) */
	public static function isoDate(Page $post): string
	{
		$time = self::time($post);
		return $time ? date('c', $time) : '';
	}

	/**
	 * The opening of a section of its own (a post's head, an overview's
	 * posts), with the paddings and grid of a Pagewizard block – the whole
	 * width of the grid
	 */
	public static function sectionOpen(string $name, string $top = 'large', string $bottom = 'large', string $extra = '', string $theme = 'default'): string
	{
		// (a variant switched off: the default one)
		$theme = class_exists('pwConfig') && in_array($theme, pwConfig::activeVariants(), true) ? $theme : 'default';
		return '<section data-block="' . $name . '" data-padding-top="' . $top . '" data-padding-right="true" data-padding-bottom="' . $bottom . '" data-padding-left="true" data-style="' . $theme . '" data-block-size="fullscreen"' . $extra . '>' . "\n"
			. '<div data-layout="grid"><div data-layout="grid-item" data-grid-size-sm="12" data-grid-size-md="12" data-grid-size-lg="12" data-grid-size-xl="12" data-grid-offset-sm="0" data-grid-offset-md="0" data-grid-offset-lg="0" data-grid-offset-xl="0">' . "\n";
	}

	public static function sectionClose(): string
	{
		return '</div></div>' . "\n" . '</section>' . "\n";
	}
}
