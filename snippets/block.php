<?php
/**
 * The block "Posts": its intro (tagline, heading, text), then the posts –
 * the latest (of a category) or chosen by hand – and
 * a link to all of them. Or all posts, page by page ("Show all posts").
 */
$config   = pwConfig::load('pwposts');
$settings = $config['content'];

pwSnippet::customCss($block);
echo pwSnippet::sectionOpen('posts', $block, $settings);
echo pwSnippet::gridOpen($block);

if (!empty($settings['tagline'])) snippet('tagline', ['content' => $block]);
if (!empty($settings['heading'])) snippet('heading', ['content' => $block]);
if (!empty($settings['editor']))  snippet('editor', ['content' => $block]);

$source    = $block->source()->or('blog')->value();
$types     = $source === 'all' ? nrSettings::enabled() : [$source];
$limit     = max(1, (int) $block->limit()->or(3)->value());
// ("featured" of older blocks: the latest)
$selection = $block->selection()->value() === 'manual' ? 'manual' : 'latest';

$show = $block->show()->isNotEmpty() ? $block->show()->split(',') : ['image', 'date', 'category', 'teaser'];
$display = $block->display()->or('cards')->value();

// all posts: page by page, with the visitors' filter and the newest large on top
if ($selection === 'latest' && $block->all()->toBool()) {
	snippet('newsroom/list', [
		'types'    => $types,
		'owner'    => $block->parent(),
		'display'  => $display,
		'show'     => $show,
		'filter'   => $block->filter()->isEmpty() || $block->filter()->toBool(),
		'lead'     => $block->lead()->isEmpty() || $block->lead()->toBool(),
		'perPage'  => $limit,
		'category' => $block->category()->value(),
	]);
	echo pwSnippet::gridClose();
	echo pwSnippet::sectionClose();
	return;
}

if ($selection === 'manual') {
	$posts = $block->posts()->toPages()->filter(fn ($post) => nrPosts::isPost($post) && $post->isListed() && nrPosts::isPublished($post));
} else {
	$posts = nrPosts::posts([
		'types'    => $types,
		'category' => $selection === 'latest' ? $block->category()->value() : null,
		'exclude'  => nrPosts::isPost($block->parent()) ? [$block->parent()->id()] : [],
		'limit'    => $limit,
	]);
}

if ($posts->isNotEmpty()) {
	snippet('newsroom/items', ['posts' => $posts, 'display' => $display, 'show' => $show]);
}

// all posts: the overview (of the one type)
$overview = count($types) === 1 ? nrPosts::overviews($types)->first() : null;
if ($block->allLink()->isEmpty() || $block->allLink()->toBool()) {
	if ($overview) echo '<p data-newsroom-all><a href="' . $overview->url() . '">' . esc(tt('newsroom.all', null, ['name' => $overview->title()->value()])) . '</a></p>' . "\n";
}

echo pwSnippet::gridClose();
echo pwSnippet::sectionClose();
