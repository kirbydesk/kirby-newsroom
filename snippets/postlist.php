<?php
/**
 * The block "All posts": its intro, then all posts of the chosen type with
 * filter and paging – on an overview where they should stand among its
 * blocks, or on any other page.
 */
$config   = pwConfig::load('pwpostlist');
$settings = $config['content'];

pwSnippet::customCss($block);
echo pwSnippet::sectionOpen('postlist', $block, $settings);
echo pwSnippet::gridOpen($block);

if (!empty($settings['tagline'])) snippet('tagline', ['content' => $block]);
if (!empty($settings['heading'])) snippet('heading', ['content' => $block]);
if (!empty($settings['editor']))  snippet('editor', ['content' => $block]);

$owner  = $block->parent();
$source = $block->source()->value();
if (!in_array($source, [...nrSettings::TYPES, 'all'], true)) $source = nrPosts::type($owner) ?? (nrSettings::enabled()[0] ?? 'blog');
snippet('newsroom/list', [
	'types'   => $source === 'all' ? nrSettings::enabled() : [$source],
	'owner'   => $owner,
	'display' => $block->display()->or('cards')->value(),
	'show'    => $block->show()->isNotEmpty() ? $block->show()->split(',') : ['image', 'date', 'category', 'teaser'],
	'filter'  => $block->filter()->isEmpty() || $block->filter()->toBool(),
	'lead'    => $block->lead()->isEmpty() || $block->lead()->toBool(),
	'perPage' => $block->perPage()->isNotEmpty() ? $block->perPage()->toInt() : null,
]);

echo pwSnippet::gridClose();
echo pwSnippet::sectionClose();
