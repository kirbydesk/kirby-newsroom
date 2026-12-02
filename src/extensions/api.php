<?php

/**
 * The Project Wizard's area (the settings) and the block's preview (the
 * posts it would show).
 */
$guard = function () {
	// (as the Project Wizard: the Panel and its area)
	$permissions = kirby()->user()?->role()->permissions();
	if (!$permissions || $permissions->for('access', 'panel') === false || $permissions->for('access', 'projectwizard', true) === false) {
		throw new \Kirby\Exception\PermissionException(message: 'Not allowed.');
	}
};

return [
	'routes' => [
		// the area's menu in the Project Wizard: the settings per type (the
		// overviews are in the Panel's menu)
		[
			'pattern' => 'newsroom/pw/menu',
			'method'  => 'GET',
			'action'  => function () use ($guard) {
				$guard();
				// the settings of each type
				$items = [];
				foreach (nrSettings::TYPES as $type) {
					$items[] = ['view' => $type, 'text' => t('newsroom.' . $type), 'icon' => $type === 'news' ? 'megaphone' : 'edit'];
				}
				return $items;
			},
		],
		// the preview of a type's look: its newest posts, its categories, a
		// post's author, the variants switched on
		[
			'pattern' => 'newsroom/pw/sample',
			'method'  => 'GET',
			'action'  => function () use ($guard) {
				$guard();
				$type  = nrSettings::source((string) get('type'));
				$posts = [];
				foreach (nrPosts::posts(['types' => [$type], 'limit' => 7]) as $post) {
					$image = $post->content()->get('teaserImage')->toFile();
					$posts[] = [
						'title'    => $post->title()->value(),
						'date'     => nrPosts::date($post),
						'category' => nrPosts::category($post),
						'image'    => $image ? $image->thumb(['width' => 800, 'format' => 'webp'])->url() : null,
						'teaser'   => nrPosts::teaser($post, 140),
						'author'   => nrPosts::author($post),
					];
				}
				// (the author: the first of the list, else the user signed in)
				$user  = kirby()->user();
				$first = nrSettings::type($type)['authorSource'] === 'list' ? (array_values(nrPosts::authorList(nrPosts::overview($type)))[0] ?? null) : null;
				$author = $first
					? ['name' => $first['name'], 'avatar' => $first['image']?->thumb(['width' => 96, 'height' => 96, 'crop' => true])->url()]
					: ['name' => $user ? ((string) $user->name()->value() ?: $user->email()) : '', 'avatar' => $user?->avatar()?->thumb(['width' => 96, 'height' => 96, 'crop' => true])->url()];
				return [
					'posts'      => $posts,
					'categories' => array_values(nrPosts::categories(nrPosts::overview($type))),
					'author'     => $author,
					'defaults'   => nrSettings::TYPE_DEFAULTS[$type],
					'colors'     => nrSettings::COLOR_DEFAULTS,
					'themes'     => array_map(fn ($theme) => ['value' => $theme, 'text' => t('pw.option.' . $theme)], class_exists('pwConfig') ? pwConfig::activeVariants() : ['default']),
				];
			},
		],
		[
			'pattern' => 'newsroom/pw/settings',
			'method'  => 'GET',
			'action'  => function () use ($guard) {
				$guard();
				return nrSettings::get();
			},
		],
		[
			'pattern' => 'newsroom/pw/settings',
			'method'  => 'POST',
			'action'  => function () use ($guard) {
				$guard();
				nrSettings::save(kirby()->request()->body()->toArray());
				return nrSettings::get(true);
			},
		],
		[
			'pattern' => 'newsroom/preview',
			'method'  => 'GET',
			'action'  => function () {
				$source = (string) get('source', 'blog');
				// ("this overview": the type of the page the block is on)
				if ($source === 'page') {
					$path = preg_replace('!^pages/!', '', (string) get('page', ''));
					$source = nrPosts::type(kirby()->page(str_replace('+', '/', $path))) ?? nrSettings::used()[0];
				}
				$types  = [nrSettings::source($source)];
				$limit  = max(1, min(24, (int) get('limit', 3)));
				$posts  = nrPosts::posts(['types' => $types, 'category' => ($c = (string) get('category')) ? (str_contains($c, ':') ? $c : $types[0] . ':' . $c) : null, 'limit' => $limit]);
				$out = [];
				foreach ($posts as $post) {
					$image = $post->content()->get('teaserImage')->toFile();
					$out[] = [
						'title'    => $post->title()->value(),
						'date'     => nrPosts::date($post),
						'category' => nrPosts::category($post),
						'image'    => $image ? $image->thumb(['width' => 600, 'format' => 'webp'])->url() : null,
						'teaser'   => nrPosts::teaser($post, 140),
						'author'   => nrPosts::author($post),
					];
				}
				// (the type's look: its variables, the colours of the block's variant)
				$type     = $types[0];
				$colors   = nrSettings::colors($type, (string) get('theme', 'default'));
				$vars     = [];
				foreach (nrPosts::vars($type) as $key => $value) $vars['--nr-' . $key] = $value;
				// (the values per device: the Panel's width picks them)
				$devices = [];
				foreach (['lg', 'xl'] as $device) {
					foreach (nrPosts::deviceVars($type, $device) as $key => $value) $devices[$device]['--nr-' . $key] = $value;
				}
				return [
					'posts' => $out,
					'type'  => $type,
					'tile'  => nrSettings::type($type)['cardTile'],
					'vars'  => $vars + nrPosts::colorVars($colors),
					'devices' => $devices,
				];
			},
		],
	],
];
