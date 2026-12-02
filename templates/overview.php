<?php
/**
 * An overview (blog, news): its own blocks, then all its posts.
 */
$type   = nrPosts::type($page);
$blocks = $page->blocks()->toBlocks();

snippet('header'); ?>
	<main>
		<?= $blocks ?>

		<?= nrPosts::sectionOpen('newsroom-list', $blocks->isEmpty() ? 'large' : 'small', 'large', ' data-newsroom-type="' . $type . '"') ?>
			<?php // (without blocks of its own: the breadcrumb above the posts) ?>
			<?= pwBreadcrumb::forPage($page) ?>
			<?php snippet('newsroom/list', ['types' => [$type], 'owner' => $page]) ?>
		<?= nrPosts::sectionClose() ?>
	</main>
<?php snippet('footer');
