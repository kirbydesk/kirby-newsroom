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
	// the blocks: the latest posts on any page; all posts with filter and
	// paging (on an overview where it should stand among the other blocks)
	pwConfig::register('pwposts', __DIR__ . '/blocks/posts/src/config');
	pwConfig::register('pwpostlist', __DIR__ . '/blocks/postlist/src/config');
	// the overviews: made on the Website and in categories, their posts
	// never in the menu (only the types switched on)
	foreach (nrSettings::enabled() as $type) {
		pwConfig::pageType($type, ['parents' => ['site', 'category'], 'menuChildren' => false]);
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
		'blocks/pwpostlist'  => __DIR__ . '/snippets/postlist.php',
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

	'siteMethods' => [
		// all posts (also drafts and planned ones), for choosing them by hand
		'newsroomPosts' => function () {
			return $this->index(true)->filter(fn ($page) => nrPosts::isPost($page))->sortBy(fn ($post) => nrPosts::time($post) ?? 0, 'desc');
		},
		// the categories of all overviews: "blog:slug" => "Blog · Name"
		'newsroomCategories' => function () {
			$items = [];
			$types = nrSettings::enabled();
			foreach (nrPosts::overviews($types) as $overview) {
				$type = $overview->intendedTemplate()->name();
				foreach (nrPosts::categories($overview) as $slug => $name) {
					$items[] = [
						'value' => $type . ':' . $slug,
						'text'  => count($types) > 1 ? t('newsroom.' . $type) . ' · ' . $name : $name,
					];
				}
			}
			return \Kirby\Cms\Structure::factory($items, ['parent' => $this]);
		},
	],
]);
