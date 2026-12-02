<?php

// Ensure pwConfig is available when plugins are loaded in alphabetical order
// (manual installation has no composer autoloader – load order depends on filesystem)
if (!class_exists('pwConfig')) {
	$pagewizardConfig = __DIR__ . '/../kirby-pagewizard/src/helpers/blocks/config.php';
	if (file_exists($pagewizardConfig)) {
		require_once $pagewizardConfig;
	}
}

require_once __DIR__ . '/src/classes/Settings.php';
require_once __DIR__ . '/src/classes/Posts.php';

use Kirby\Cms\Page;

if (class_exists('pwConfig')) {
	// the block: some posts on any page, or all of them with filter and
	// paging (on an overview where they should stand among its blocks)
	pwConfig::register('pwposts', __DIR__ . '/blocks/posts/src/config');
	// (in the group "Dynamic" when adding a block – Pagewizard 1.12 on)
	if (method_exists('pwConfig', 'dynamicBlock')) pwConfig::dynamicBlock('pwposts');
	// (in the group "Dynamic" when adding a block – Pagewizard 1.12 on)
	if (method_exists('pwConfig', 'dynamicBlock')) pwConfig::dynamicBlock('pwposts');
	// the overviews: made on the Website and in categories, one per type,
	// their posts never in the menu
	foreach (nrSettings::TYPES as $type) {
		pwConfig::pageType($type, ['parents' => ['site', 'category'], 'menuChildren' => false, 'available' => fn () => !nrPosts::hasOverview($type)]);
	}
}

Kirby::plugin('kirbydesk/kirby-newsroom', [
	'options' => [
		// the area "Newsroom" in the Project Wizard's header
		'projectwizard' => fn () => [
			'key'       => 'newsroom',
			'label'     => t('newsroom.name', 'Newsroom'),
			'icon'      => 'newsroom',
			'component' => 'k-newsroom-pw',
			'menu'      => 'newsroom/pw/menu',
		],
	],

	/* -------------- Extensions --------------*/
	'blueprints'   => require __DIR__ . '/src/extensions/blueprints.php',
	'templates'    => [
		'blog'      => __DIR__ . '/templates/overview.php',
		'news'      => __DIR__ . '/templates/overview.php',
		'blog-post' => __DIR__ . '/templates/post.php',
		'news-post' => __DIR__ . '/templates/post.php',
	],
	'snippets'     => [
		'blocks/pwposts'     => __DIR__ . '/snippets/block.php',
		'newsroom/list'      => __DIR__ . '/snippets/newsroom/list.php',
		'newsroom/head'      => __DIR__ . '/snippets/newsroom/head.php',
		'newsroom/items'     => __DIR__ . '/snippets/newsroom/items.php',
		'newsroom/item'      => __DIR__ . '/snippets/newsroom/item.php',
		'newsroom/meta'      => __DIR__ . '/snippets/newsroom/meta.php',
		'newsroom/paging'    => __DIR__ . '/snippets/newsroom/paging.php',
		'newsroom/schema'    => __DIR__ . '/snippets/newsroom/schema.php',
	],
	'translations' => [
		'en' => require __DIR__ . '/src/i18n/en.php',
		'de' => require __DIR__ . '/src/i18n/de.php',
	],
	'api'          => require __DIR__ . '/src/extensions/api.php',
	'areas'        => require __DIR__ . '/src/extensions/areas.php',
	'hooks'        => [
		// one overview per type (also when not made through the choice)
		// the categories: an id for each new one (and the older ones)
		'page.update:after' => function (Page $newPage) {
			if (!nrPosts::isOverview($newPage)) return;
			// (the authors of the list too)
			$changes = [];
			foreach (['categories', 'authors'] as $field) {
				$rows = nrPosts::categoryIds($newPage->content()->get($field)->yaml());
				if ($rows !== null) $changes[$field] = $rows;
			}
			if ($changes) {
				kirby()->impersonate('kirby', fn () => $newPage->update($changes));
			}
		},
		'page.create:before' => function (Page $page) {
			$type = $page->intendedTemplate()->name();
			if (nrPosts::isOverview($page) && nrPosts::hasOverview($type)) {
				throw new \Kirby\Exception\DuplicateException(t('newsroom.overview.exists.' . $type));
			}
		},
	],

	'pageMethods' => [
		// a post in its overview's lists: category and date
		'newsroomInfo' => function () {
			$time = nrPosts::time($this);
			return implode(' · ', array_filter([nrPosts::category($this), $time ? date('d.m.Y', $time) : null]));
		},
		// a post's choice: the categories of its overview, by their id
		'newsroomCategories' => function () {
			$items = [];
			foreach (nrPosts::categories($this->parent()) as $id => $name) {
				$items[] = ['value' => (string) $id, 'text' => $name];
			}
			return \Kirby\Cms\Structure::factory($items, ['parent' => $this]);
		},
		// a post's choice: the authors of its overview's list, by their id
		'newsroomAuthors' => function () {
			$items = [];
			foreach (nrPosts::authorList($this->parent()) as $id => $author) {
				$items[] = ['value' => (string) $id, 'text' => $author['name']];
			}
			return \Kirby\Cms\Structure::factory($items, ['parent' => $this]);
		},
	],

	'siteMethods' => [
		// the categories of a type's overview: id => name (without a type:
		// of all, "blog:id" => "Blog · Name")
		'newsroomCategories' => function (?string $only = null) {
			$items = [];
			$types = $only ? [$only] : nrSettings::used();
			foreach (nrPosts::overviews($types) as $overview) {
				$type = $overview->intendedTemplate()->name();
				foreach (nrPosts::categories($overview) as $id => $name) {
					$items[] = $only ? ['value' => (string) $id, 'text' => $name] : [
						'value' => $type . ':' . $id,
						'text'  => count($types) > 1 ? t('newsroom.' . $type) . ' · ' . $name : $name,
					];
				}
			}
			return \Kirby\Cms\Structure::factory($items, ['parent' => $this]);
		},
	],
]);
