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
					$source = nrPosts::type(kirby()->page(str_replace('+', '/', $path))) ?? (nrSettings::enabled()[0] ?? 'blog');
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
				return $out;
			},
		],
	],
];
