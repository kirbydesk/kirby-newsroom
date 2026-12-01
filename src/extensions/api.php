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
		// the area's menu in the Project Wizard: the settings per type, the
		// overviews
		[
			'pattern' => 'newsroom/pw/menu',
			'method'  => 'GET',
			'action'  => function () use ($guard) {
				$guard();
				// the settings of each type, then its overviews (to the page in the Panel)
				$items = [];
				foreach (nrSettings::TYPES as $type) {
					$items[] = ['view' => $type, 'text' => t('newsroom.' . $type), 'icon' => $type === 'news' ? 'megaphone' : 'edit'];
				}
				$overviews = nrPosts::overviews(nrSettings::TYPES);
				if ($overviews->isNotEmpty()) {
					$items[] = '-';
					$items[] = ['heading' => t('newsroom.overviews')];
				}
				foreach ($overviews as $overview) {
					$items[] = [
						'text' => $overview->title()->value(),
						'icon' => 'page',
						'link' => $overview->panel()->url(),
						'info' => (string) $overview->children()->listed()->count(),
					];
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
				$types  = $source === 'all' ? nrSettings::enabled() : [$source];
				$limit  = max(1, min(24, (int) get('limit', 3)));
				$selection = (string) get('selection', 'latest');
				$posts = $selection === 'manual'
					? kirby()->site()->newsroomPosts()->filter(fn ($p) => in_array($p->uuid()->toString(), (array) get('posts', []), true) || in_array($p->id(), (array) get('posts', []), true))
					: nrPosts::posts(['types' => $types, 'category' => $selection === 'latest' ? get('category') : null, 'featured' => $selection === 'featured', 'limit' => $limit]);
				$out = [];
				foreach ($posts as $post) {
					$image = $post->content()->get('teaserImage')->toFile();
					$out[] = [
						'title'    => $post->title()->value(),
						'date'     => nrPosts::date($post),
						'category' => nrPosts::category($post),
						'image'    => $image ? $image->thumb(['width' => 400, 'format' => 'webp'])->url() : null,
					];
				}
				return $out;
			},
		],
	],
];
