<?php

/**
 * The page types per kind (blog, news): the overview and the post, and the
 * block "Posts". The overview lists its posts newest first and keeps the
 * categories; the post has its own fields (date, author, teaser …) next to
 * the Pagewizard blocks and properties.
 */

$overview = fn (string $type) => function () use ($type) {
	return [
		'title'      => 'newsroom.' . $type . '.overview',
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
								'info'      => '{{ page.newsroomInfo }}',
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
								'info'      => '{{ page.newsroomInfo }}',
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
						// (the id: given on saving, fixed – the posts keep their
						// category when it is renamed)
						'columns' => ['name' => true],
						'fields' => [
							'name' => ['label' => 'newsroom.field.category.name', 'type' => 'text', 'required' => true],
							'id'   => ['type' => 'hidden'],
						],
					],
				],
			],
			// the authors (Project Wizard › Newsroom: "from the list"): name,
			// photo, position; an id each, as the categories
			...(nrSettings::type($type)['authorSource'] === 'list' ? ['authors' => [
				'label'  => 'newsroom.tab.authors',
				'icon'   => 'users',
				'fields' => [
					'authors' => [
						'label'   => 'newsroom.field.authors',
						'type'    => 'structure',
						'columns' => ['name' => true, 'position' => true],
						'fields'  => [
							'name'     => ['label' => 'newsroom.field.author.name', 'type' => 'text', 'required' => true, 'width' => '1/2'],
							'position' => ['label' => 'newsroom.field.author.position', 'type' => 'text', 'width' => '1/2'],
							'image'    => ['label' => 'newsroom.field.author.image', 'type' => 'files', 'multiple' => false, 'layout' => 'cards', 'uploads' => 'pwImage', 'query' => 'page.images'],
							'id'       => ['type' => 'hidden'],
						],
					],
				],
			]] : []),
			'properties' => 'tabs/properties',
		],
	];
};

$post = fn (string $type) => function () use ($type) {
	return [
		'title'      => 'newsroom.' . $type . '.post',
		'icon'       => 'file',
		'num'        => 'date',
		// a post is a draft or out (in the lists, from its date on): sorted by
		// its date, so "unlisted" has no use
		'status'     => ['draft' => true, 'listed' => true],
		'navigation' => ['status' => 'all', 'template' => [$type . '-post']],
		// (only ever below its overview)
		'options'    => ['changeTemplate' => false, 'move' => false],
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
								'time'     => ['step' => 1],
								'default'  => 'now',
								'required' => true,
								'help'     => 'newsroom.field.date.help',
								'translate' => false,
							],
							'teaser' => [
								'label'     => 'newsroom.field.teaser',
								'type'      => 'textarea',
								'buttons'   => false,
								'size'      => 'small',
								'maxlength' => 300,
							],
							// (several: e.g. "Neurology" and "Age"; older posts: one)
							'category' => [
								'label'     => 'newsroom.field.categories',
								'type'      => 'checkboxes',
								'columns'   => 2,
								'translate' => false,
								'options'   => [
									'type'  => 'query',
									'query' => 'page.newsroomCategories',
									'text'  => '{{ item.text }}',
									'value' => '{{ item.value }}',
								],
								'help'      => 'newsroom.field.category.help',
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
								'translate' => false,
							],
							// the panel user who writes it – or the authors from the
							// overview's list (Project Wizard › Newsroom)
							...(nrSettings::type($type)['authorSource'] === 'list' ? ['authors' => [
								'label'     => 'newsroom.field.authors',
								'type'      => 'checkboxes',
								'translate' => false,
								'options'   => [
									'type'  => 'query',
									'query' => 'page.newsroomAuthors',
									'text'  => '{{ item.text }}',
									'value' => '{{ item.value }}',
								],
								'help'      => 'newsroom.field.authors.help',
							]] : ['author' => [
								'label'    => 'newsroom.field.author',
								'type'     => 'users',
								'multiple' => false,
								'default'  => true,
								'translate' => false,
							]]),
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
	// (the types in use: with an overview)
	$types = nrSettings::used();
	$typeOption = fn ($type) => ['value' => $type, 'text' => ['*' => 'newsroom.' . $type]];
	// (one type each: its look comes from that type's settings)
	$sources = array_map($typeOption, $types);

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
					'width'   => '1/4',
				] : ['type' => 'hidden', 'default' => $types[0]],
				// (the categories of the source only: a field per type)
				...array_combine(
					array_map(fn ($type) => 'category' . ucfirst($type), $types),
					array_map(fn ($type) => [
						'label'       => 'newsroom.field.category',
						'type'        => 'select',
						'placeholder' => 'newsroom.field.category.all',
						'options'     => [
							'type'  => 'query',
							'query' => 'site.newsroomCategories("' . $type . '")',
							'text'  => '{{ item.text }}',
							'value' => '{{ item.value }}',
						],
						'width'       => '1/4',
						'when'        => count($types) > 1 ? ['source' => $type] : null,
					], $types)
				),
				'limit' => [
					'label'   => 'newsroom.field.limit',
					'type'    => 'number',
					'default' => 3,
					'min'     => 1,
					'max'     => 60,
					'width'   => '1/4',
				],
				'allLink' => [
					'label'   => 'newsroom.field.allLink',
					'type'    => 'toggle',
					'default' => true,
					'text'    => ['newsroom.field.allLink.off', 'newsroom.field.allLink.on'],
					'width'   => '1/4',
				],
			]
		),
		// the layout: how the posts are arranged
		'layoutExtras' => [
			'headlinePostsLayout' => [
				'label' => 'newsroom.headline.posts',
				'type'  => 'headline',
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
		],
		// the style: what each post shows (its look: Newsroom › Blog / News)
		'styleExtras' => [
			'headlinePostsStyle' => [
				'label' => 'newsroom.headline.posts',
				'type'  => 'headline',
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
		],
	];
})();

return $out;
