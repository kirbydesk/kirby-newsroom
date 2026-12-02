<?php
/**
 * Posts as list, cards, one large and the others small, compact (date and
 * title) – or the lead of an overview. $show: image, date, category,
 * author, teaser. $type: whose look (Newsroom › Blog / News) they take.
 */
$display = $display ?? 'cards';
$show    = $show ?? ['image', 'date', 'category', 'teaser'];
$type    = $type ?? nrPosts::type($posts instanceof \Kirby\Cms\Pages ? $posts->first() : ($posts[0] ?? null)) ?? 'blog';
?>
<?= nrPosts::style() ?>
<div data-newsroom-items data-newsroom-type="<?= $type ?>" data-display="<?= $display ?>"<?= nrSettings::type($type)['cardTile'] ? ' data-card="tile"' : '' ?><?= !empty($paging) ? ' data-newsroom-page' : '' ?>>
<?php $n = 0; foreach ($posts as $post) : ?>
	<?php snippet('newsroom/item', ['post' => $post, 'show' => $show, 'large' => $display === 'lead' || ($display === 'featured' && $n === 0)]) ?>
<?php $n++; endforeach ?>
</div>
