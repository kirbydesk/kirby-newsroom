<?php
/**
 * An overview (blog, news): its own blocks, then its posts – unless one of
 * its blocks shows all posts: then they stand there.
 */
$type    = nrPosts::type($page);
$blocks  = $page->blocks()->toBlocks();
$ownList = $blocks->filter(fn ($block) => $block->type() === 'pwposts' && !$block->isHidden()
	&& $block->selection()->or('latest')->value() === 'latest' && $block->all()->toBool())->isNotEmpty();

snippet('header'); ?>
	<main>
		<?= $blocks ?>

		<?php if (!$ownList) : ?>
			<?= nrPosts::sectionOpen('newsroom-list', $blocks->isEmpty() ? 'large' : 'small', 'large', ' data-newsroom-type="' . $type . '"') ?>
				<?php // (without blocks of its own: the breadcrumb above the posts) ?>
				<?= pwBreadcrumb::forPage($page) ?>
				<?php snippet('newsroom/list', ['types' => [$type], 'owner' => $page]) ?>
			<?= nrPosts::sectionClose() ?>
		<?php endif ?>
	</main>
<?php snippet('footer');
