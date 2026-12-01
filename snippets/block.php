<?php
/**
 * The block "Posts": its intro (tagline, heading, text), then the posts –
 * the latest (of a category), the featured ones or chosen by hand – and
 * a link to all of them.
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
$selection = $block->selection()->or('latest')->value();

if ($selection === 'manual') {
	$posts = $block->posts()->toPages()->filter(fn ($post) => nrPosts::isPost($post) && $post->isListed() && nrPosts::isPublished($post));
} else {
	$posts = nrPosts::posts([
		'types'    => $types,
		'category' => $selection === 'latest' ? $block->category()->value() : null,
		'featured' => $selection === 'featured',
		'exclude'  => nrPosts::isPost($block->parent()) ? [$block->parent()->id()] : [],
		'limit'    => $limit,
	]);
}

$show = $block->show()->isNotEmpty() ? $block->show()->split(',') : ['image', 'date', 'category', 'teaser'];
if ($posts->isNotEmpty()) {
	snippet('newsroom/items', ['posts' => $posts, 'display' => $block->display()->or('cards')->value(), 'show' => $show]);
}

// all posts: the overview (of the one type)
$overview = count($types) === 1 ? nrPosts::overviews($types)->first() : null;
if ($block->allLink()->isEmpty() || $block->allLink()->toBool()) {
	if ($overview) echo '<p data-newsroom-all><a href="' . $overview->url() . '">' . esc(tt('newsroom.all', null, ['name' => $overview->title()->value()])) . '</a></p>' . "\n";
}

echo pwSnippet::gridClose();
echo pwSnippet::sectionClose();
