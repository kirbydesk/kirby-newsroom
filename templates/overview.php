<?php
/**
 * An overview (blog, news): its own blocks, then its posts – unless one of
 * its blocks is "All posts": then the posts stand there.
 */
$type    = nrPosts::type($page);
$blocks  = $page->blocks()->toBlocks();
$ownList = $blocks->filter(fn ($block) => $block->type() === 'pwpostlist' && !$block->isHidden())->isNotEmpty();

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
