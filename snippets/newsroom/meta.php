<?php
/** The line below a title: (category ·) date · author (what $show asks for) */
$parts = [];
if (!empty($category)) $parts[] = '<span data-newsroom-category>' . esc($category) . '</span>';
if (in_array('date', $show, true) && ($date = nrPosts::date($post, $format ?? null))) {
	$parts[] = '<time datetime="' . nrPosts::isoDate($post) . '">' . esc($date) . '</time>';
}
if (in_array('author', $show, true) && ($author = nrPosts::author($post))) {
	$parts[] = '<span data-newsroom-author>' . esc($author) . '</span>';
}
if ($parts) echo '<p data-newsroom-meta>' . implode('<span aria-hidden="true"> · </span>', $parts) . '</p>' . "\n";
