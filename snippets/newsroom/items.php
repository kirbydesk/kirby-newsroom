<?php
/**
 * Posts as list, cards, one large and the others small, compact (date and
 * title) – or the lead of an overview. $show: image, date, category,
 * author, teaser.
 */
$display = $display ?? 'cards';
$show    = $show ?? ['image', 'date', 'category', 'teaser'];
?>
<div data-newsroom-items data-display="<?= $display ?>"<?= !empty($paging) ? ' data-newsroom-page' : '' ?>>
<?php $n = 0; foreach ($posts as $post) : ?>
	<?php snippet('newsroom/item', ['post' => $post, 'show' => $show, 'large' => $display === 'lead' || ($display === 'featured' && $n === 0)]) ?>
<?php $n++; endforeach ?>
</div>
