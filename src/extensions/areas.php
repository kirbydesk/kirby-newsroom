<?php

/**
 * The Panel menu: the overview of each type (one each), by its title – to
 * its page with the posts. Shown while it exists (drafts too). In an
 * overview (or one of its posts) only its entry is marked, not "Website".
 */

// (whether the Panel shows an overview, one of its posts or files)
$inOverview = function (?\Kirby\Cms\Page $overview): bool {
	if ($overview === null) return false;
	$path = kirby()->request()->path()->toString() . '/';
	$base = 'panel/' . $overview->panel()->path();
	return str_starts_with($path, $base . '/') || str_starts_with($path, $base . '+');
};

$areas = [];
foreach (nrSettings::TYPES as $type) {
	$areas['newsroom-' . $type] = function () use ($type, $inOverview) {
		$overview = nrPosts::overview($type);
		return [
			'label'   => $overview?->title()->value() ?? t('newsroom.' . $type . '.overview'),
			'icon'    => $type === 'news' ? 'megaphone' : 'edit',
			'link'    => $overview ? $overview->panel()->path() : 'site',
			'menu'    => fn () => $overview !== null && in_array($type, nrSettings::enabled(), true) && $overview->isAccessible(),
			'current' => fn () => $inOverview($overview),
		];
	};
}

// "Website": not marked while an overview's entry is
$areas['site'] = fn () => [
	'current' => function ($current = null) use ($inOverview) {
		if ($current !== 'site') return false;
		foreach (nrSettings::enabled() as $type) {
			if ($inOverview(nrPosts::overview($type))) return false;
		}
		return true;
	},
];

return $areas;
