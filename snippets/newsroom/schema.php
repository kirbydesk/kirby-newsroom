<?php
/** The post for search engines: BlogPosting or NewsArticle */
$image  = $post->content()->get('teaserImage')->toFile();
$author = nrPosts::author($post);
$data = array_filter([
	'@context'      => 'https://schema.org',
	'@type'         => nrPosts::type($post) === 'news' ? 'NewsArticle' : 'BlogPosting',
	'headline'      => $post->title()->value(),
	'datePublished' => nrPosts::isoDate($post),
	'dateModified'  => date('c', $post->modified()),
	'description'   => nrPosts::teaser($post),
	'image'         => $image ? [$image->url()] : null,
	'author'        => $author ? ['@type' => 'Person', 'name' => $author] : null,
	'mainEntityOfPage' => $post->url(),
]);
echo '<script type="application/ld+json">' . json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>' . "\n";
