<?php

/**
 * The page types per kind (blog, news): the overview and the post, and the
 * block "Posts". The overview lists its posts newest first and keeps the
 * categories; the post has its own fields (date, author, teaser …) next to
 * the Pagewizard blocks and properties.
 */

$label = function (string $type, bool $post) {
	$own = nrSettings::type($type)['label'];
	if ($own !== '' && !$post) return $own;
	return 'newsroom.' . $type . ($post ? '.post' : '');
};

$overview = fn (string $type) => function () use ($type, $label) {
	return [
		'title'      => $label($type, false),
		'icon'       => $type === 'news' ? 'megaphone' : 'edit',
		'navigation' => true,
		'options'    => [
			'changeTemplate' => false,
			'duplicate'      => false,
		],
		'tabs' => [
			'posts' => [
				'label'   => 'newsroom.tab.posts',
				'icon'    => 'list-bullet',
				'columns' => [
					[
						'width'    => '2/3',
						'sections' => [
							'published' => [
								'label'     => 'newsroom.section.published',
								'type'      => 'pages',
								'status'    => 'listed',
								'templates' => [$type . '-post'],
								'sortBy'    => 'date desc',
								'layout'    => 'list',
								'image'     => ['query' => 'page.teaserImage.toFile', 'cover' => true],
								'text'      => '{{ page.title }}',
								'info'      => '{{ page.date.toDate("d.m.Y") }}{{ page.featured.isTrue ? " · ★" : "" }}',
								'limit'     => 30,
							],
						],
					],
					[
						'width'    => '1/3',
						'sections' => [
							'drafts' => [
								'label'     => 'newsroom.section.drafts',
								'type'      => 'pages',
								'status'    => 'draft',
								'templates' => [$type . '-post'],
								'text'      => '{{ page.title }}',
							],
							'unlisted' => [
								'label'     => 'newsroom.section.unlisted',
								'type'      => 'pages',
								'status'    => 'unlisted',
								'templates' => [$type . '-post'],
								'text'      => '{{ page.title }}',
							],
						],
					],
				],
			],
			'content' => 'tabs/content',
			'categories' => [
				'label'  => 'newsroom.tab.categories',
				'icon'   => 'tag',
				'fields' => [
					'categories' => [
						'label'  => 'newsroom.field.categories',
						'help'   => 'newsroom.field.categories.help',
						'type'   => 'structure',
						'fields' => [
							'name' => ['label' => 'newsroom.field.category.name', 'type' => 'text', 'required' => true, 'width' => '1/2'],
							'slug' => ['label' => 'newsroom.field.category.slug', 'help' => 'newsroom.field.category.slug.help', 'type' => 'slug', 'sync' => 'name', 'required' => true, 'width' => '1/2'],
						],
					],
				],
			],
			'properties' => 'tabs/properties',
		],
	];
};

$post = fn (string $type) => function () use ($type, $label) {
	return [
		'title'      => $label($type, true),
		'icon'       => 'file',
		'num'        => 'date',
		'navigation' => ['status' => 'all', 'template' => [$type . '-post']],
		'options'    => ['changeTemplate' => false],
		// a new post: its date asked for, the year (and month) in front of
		// its address – so "Christmas party" stays unique year by year
		'create'     => array_filter([
			'fields' => ['date'],
			'slug'   => match (nrSettings::type($type)['slugDate']) {
				'year'  => '{{ page.date.toDate("Y") }}-{{ page.title.slug }}',
				'month' => '{{ page.date.toDate("Y-m") }}-{{ page.title.slug }}',
				default => null,
			},
		]),
		'tabs' => [
			'post' => [
				'label'   => 'newsroom.tab.post',
				'icon'    => 'edit',
				'columns' => [
					[
						'width'  => '2/3',
						'fields' => [
							'date' => [
								'label'    => 'newsroom.field.date',
								'type'     => 'date',
								'time'     => ['step' => 5],
								'default'  => 'now',
								'required' => true,
								'width'    => '1/2',
								'help'     => 'newsroom.field.date.help',
								'translate' => false,
							],
							'author' => [
								'label'    => 'newsroom.field.author',
								'type'     => 'users',
								'multiple' => false,
								'default'  => true,
								'width'    => '1/2',
								'translate' => false,
							],
							'teaser' => [
								'label'     => 'newsroom.field.teaser',
								'type'      => 'textarea',
								'buttons'   => false,
								'size'      => 'small',
								'maxlength' => 300,
								'help'      => 'newsroom.field.teaser.help',
							],
							'category' => [
								'label'     => 'newsroom.field.category',
								'type'      => 'select',
								'width'     => '1/2',
								'translate' => false,
								'options'   => [
									'type'  => 'query',
									'query' => 'page.parent.categories.toStructure',
									'text'  => '{{ item.name }}',
									'value' => '{{ item.slug }}',
								],
								'help'      => 'newsroom.field.category.help',
							],
							'featured' => [
								'label'     => 'newsroom.field.featured',
								'type'      => 'toggle',
								'text'      => 'newsroom.field.featured.text',
								'width'     => '1/2',
								'translate' => false,
							],
						],
					],
					[
						'width'  => '1/3',
						'fields' => [
							'teaserImage' => [
								'label'     => 'newsroom.field.image',
								'type'      => 'files',
								'multiple'  => false,
								'layout'    => 'cards',
								'image'     => ['cover' => true, 'ratio' => '3/2'],
								'uploads'   => 'pwImage',
								'query'     => 'page.images',
								'help'      => 'newsroom.field.image.help',
								'translate' => false,
							],
						],
					],
				],
			],
			'content'    => 'tabs/content',
			'properties' => 'tabs/properties',
		],
	];
};

$out = [];
foreach (nrSettings::TYPES as $type) {
	$out['pages/' . $type]           = $overview($type);
	$out['pages/' . $type . '-post'] = $post($type);
}

/* -------------- The block "Posts" --------------*/
// (lazy: kirby-pagewizard, which brings pwBlueprint, loads after this plugin)
$out['blocks/pwposts'] = fn () => pwBlueprint::main('pwposts', function ($cfg) {
	$types = nrSettings::enabled() ?: nrSettings::TYPES;
	$typeOption = fn ($type) => ['value' => $type, 'text' => ['*' => 'newsroom.' . $type]];
	$sources = array_map($typeOption, $types);
	if (count($types) > 1) $sources[] = ['value' => 'all', 'text' => ['*' => 'newsroom.source.all']];

	return [
		'name'          => 'newsroom.block.name',
		'icon'          => 'newsroom',
		'contentFields' => array_merge(
			pwBlueprint::stdContent($cfg, ['tagline', 'heading', 'editor']),
			[
				'headlinePosts' => [
					'label' => 'newsroom.headline.posts',
					'type'  => 'headline',
				],
				'source' => count($types) > 1 ? [
					'label'   => 'newsroom.field.source',
					'type'    => 'toggles',
					'default' => $types[0],
					'options' => $sources,
					'width'   => '1/2',
				] : ['type' => 'hidden', 'default' => $types[0]],
				'selection' => [
					'label'   => 'newsroom.field.selection',
					'type'    => 'toggles',
					'default' => 'latest',
					'options' => [
						['value' => 'latest',   'text' => ['*' => 'newsroom.selection.latest']],
						['value' => 'featured', 'text' => ['*' => 'newsroom.selection.featured']],
						['value' => 'manual',   'text' => ['*' => 'newsroom.selection.manual']],
					],
					'width'   => '1/2',
				],
				'posts' => [
					'label'    => 'newsroom.field.posts',
					'type'     => 'pages',
					'query'    => 'site.newsroomPosts',
					'multiple' => true,
					'when'     => ['selection' => 'manual'],
				],
				'limit' => [
					'label'   => 'newsroom.field.limit',
					'type'    => 'number',
					'default' => 3,
					'min'     => 1,
					'max'     => 24,
					'width'   => '1/4',
				],
				'category' => [
					'label'   => 'newsroom.field.category',
					'type'    => 'select',
					'placeholder' => 'newsroom.field.category.all',
					'options' => [
						'type'  => 'query',
						'query' => 'site.newsroomCategories',
						'text'  => '{{ item.text }}',
						'value' => '{{ item.value }}',
					],
					'width'   => '3/4',
					'when'    => ['selection' => 'latest'],
				],
				'display' => [
					'label'   => 'newsroom.field.display',
					'type'    => 'toggles',
					'default' => 'cards',
					'options' => [
						['value' => 'list',     'text' => ['*' => 'newsroom.display.list']],
						['value' => 'cards',    'text' => ['*' => 'newsroom.display.cards']],
						['value' => 'featured', 'text' => ['*' => 'newsroom.display.featured']],
						['value' => 'compact',  'text' => ['*' => 'newsroom.display.compact']],
					],
				],
				'show' => [
					'label'   => 'newsroom.field.show',
					'type'    => 'checkboxes',
					'columns' => 5,
					'default' => ['image', 'date', 'category', 'teaser'],
					'options' => [
						['value' => 'image',    'text' => ['*' => 'newsroom.show.image']],
						['value' => 'date',     'text' => ['*' => 'newsroom.show.date']],
						['value' => 'category', 'text' => ['*' => 'newsroom.show.category']],
						['value' => 'author',   'text' => ['*' => 'newsroom.show.author']],
						['value' => 'teaser',   'text' => ['*' => 'newsroom.show.teaser']],
					],
				],
				'allLink' => [
					'label'   => 'newsroom.field.allLink',
					'type'    => 'toggle',
					'default' => true,
					'text'    => 'newsroom.field.allLink.text',
				],
			]
		),
	];
})();

/* -------------- The block "All posts" --------------*/
// (lazy as above)
$out['blocks/pwpostlist'] = fn () => pwBlueprint::main('pwpostlist', function ($cfg) {
	$types = nrSettings::enabled() ?: nrSettings::TYPES;
	$sources = [['value' => 'page', 'text' => ['*' => 'newsroom.source.page']]];
	foreach ($types as $type) $sources[] = ['value' => $type, 'text' => ['*' => 'newsroom.' . $type]];
	if (count($types) > 1) $sources[] = ['value' => 'all', 'text' => ['*' => 'newsroom.source.all']];

	return [
		'name'          => 'newsroom.postlist.name',
		'icon'          => 'list-bullet',
		'contentFields' => array_merge(
			pwBlueprint::stdContent($cfg, ['tagline', 'heading', 'editor']),
			[
				'headlinePosts' => ['label' => 'newsroom.headline.posts', 'type' => 'headline'],
				'source' => [
					'label'   => 'newsroom.field.source',
					'type'    => 'toggles',
					'default' => 'page',
					'options' => $sources,
					'help'    => 'newsroom.field.source.page.help',
				],
				'display' => [
					'label'   => 'newsroom.field.display',
					'type'    => 'toggles',
					'default' => 'cards',
					'options' => [
						['value' => 'cards',   'text' => ['*' => 'newsroom.display.cards']],
						['value' => 'list',    'text' => ['*' => 'newsroom.display.list']],
						['value' => 'compact', 'text' => ['*' => 'newsroom.display.compact']],
					],
				],
				'show' => [
					'label'   => 'newsroom.field.show',
					'type'    => 'checkboxes',
					'columns' => 5,
					'default' => ['image', 'date', 'category', 'teaser'],
					'options' => [
						['value' => 'image',    'text' => ['*' => 'newsroom.show.image']],
						['value' => 'date',     'text' => ['*' => 'newsroom.show.date']],
						['value' => 'category', 'text' => ['*' => 'newsroom.show.category']],
						['value' => 'author',   'text' => ['*' => 'newsroom.show.author']],
						['value' => 'teaser',   'text' => ['*' => 'newsroom.show.teaser']],
					],
				],
				'filter' => [
					'label'   => 'newsroom.field.filter',
					'type'    => 'toggle',
					'default' => true,
					'text'    => 'newsroom.field.filter.text',
					'width'   => '1/3',
				],
				'lead' => [
					'label'   => 'newsroom.field.lead',
					'type'    => 'toggle',
					'default' => true,
					'text'    => 'newsroom.field.lead.text',
					'width'   => '1/3',
				],
				'perPage' => [
					'label'       => 'newsroom.pw.perPage',
					'type'        => 'number',
					'min'         => 1,
					'max'         => 60,
					'placeholder' => 'newsroom.field.perPage.placeholder',
					'width'       => '1/3',
				],
			]
		),
	];
})();

return $out;
