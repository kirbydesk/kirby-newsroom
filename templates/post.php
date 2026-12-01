<?php
/**
 * A post: its head (category, title, date, author, image – automatic),
 * then its blocks. Before its date only people logged in see it.
 */
if (!nrPosts::isPublished($page) && !kirby()->user()) {
	kirby()->response()->code(404);
	echo site()->errorPage()->render();
	return;
}

snippet('header'); ?>
	<main>
		<?php snippet('newsroom/head', ['post' => $page]) ?>
		<?= $page->blocks()->toBlocks() ?>
	</main>
	<?php snippet('newsroom/schema', ['post' => $page]) ?>
<?php snippet('footer');
