<?php
/**
 * The block "Posts": its intro (tagline, heading, text), then the posts –
 * the newest (of a category) – and a link to the
 * overview. (All posts: the overview's own list; "all" of older blocks is
 * left out.)
 */
$config   = pwConfig::load('pwposts');
$settings = $config['content'];

pwSnippet::customCss($block);
echo pwSnippet::sectionOpen('posts', $block, $settings);
echo pwSnippet::gridOpen($block);

if (!empty($settings['tagline'])) snippet('tagline', ['content' => $block]);
if (!empty($settings['heading'])) snippet('heading', ['content' => $block]);
if (!empty($settings['editor']))  snippet('editor', ['content' => $block]);

// (one type; "all" of older blocks: the first one switched on)
$source    = nrSettings::source($block->source()->value());
$types     = [$source];
$limit     = max(1, (int) $block->limit()->or(3)->value());

$show = $block->show()->isNotEmpty() ? $block->show()->split(',') : ['image', 'date', 'category', 'teaser'];
$display = $block->display()->or('cards')->value();

// (the newest; "featured" and "manual" of older blocks too)
$posts = nrPosts::posts([
	'types'    => $types,
	'category' => nrPosts::blockCategory($block, $source),
	'exclude'  => nrPosts::isPost($block->parent()) ? [$block->parent()->id()] : [],
	'limit'    => $limit,
]);

if ($posts->isNotEmpty()) {
	snippet('newsroom/items', ['type' => $source, 'posts' => $posts, 'display' => $display, 'show' => $show]);
}

// all posts: the overview (of the one type)
$overview = count($types) === 1 ? nrPosts::overviews($types)->first() : null;
if ($block->allLink()->isEmpty() || $block->allLink()->toBool()) {
	if ($overview) echo '<p data-newsroom-all><a href="' . $overview->url() . '">' . esc(tt('newsroom.all', null, ['name' => $overview->title()->value()])) . '</a></p>' . "\n";
}

echo pwSnippet::gridClose();
echo pwSnippet::sectionClose();
