<?php
/** The line below a title: (category ·) date · author (what $show asks for) */
$parts = [];
if (!empty($category)) $parts[] = '<span data-newsroom-category>' . esc($category) . '</span>';
if (in_array('date', $show, true) && ($date = nrPosts::date($post, $format ?? null))) {
	$parts[] = '<time datetime="' . nrPosts::isoDate($post) . '">' . esc($date) . '</time>';
}
// (the post's head: each with its position)
if (in_array('author', $show, true) && ($authors = nrPosts::authors($post))) {
	$names = array_map(fn ($a) => esc($a['name']) . (!empty($positions) && $a['position'] !== '' ? '<span data-newsroom-position>, ' . esc($a['position']) . '</span>' : ''), $authors);
	$parts[] = '<span data-newsroom-author>' . nrPosts::names($names) . '</span>';
}
if ($parts) echo '<p data-newsroom-meta>' . implode('<span aria-hidden="true"> · </span>', $parts) . '</p>' . "\n";
