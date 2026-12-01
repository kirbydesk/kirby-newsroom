<?php
/**
 * An overview (blog, news): its own blocks first, then its posts – the
 * categories as a filter, the posts newest first, page by page (or with
 * "Load more").
 */
$type     = nrPosts::type($page);
$settings = nrSettings::type($type);
$category = (string) param('category', '');
$categories = nrPosts::categories($page);
if (!isset($categories[$category])) $category = '';

$posts = nrPosts::posts(['types' => [$type], 'category' => $category ? $type . ':' . $category : null]);
// (a featured post leads the first page)
$lead  = $category === '' ? $posts->filter(fn ($p) => $p->content()->get('featured')->toBool())->first() : null;
if ($lead) $posts = $posts->not($lead);
$posts = $posts->paginate($settings['perPage']);
$pagination = $posts->pagination();

snippet('header'); ?>
	<main>
		<?= $page->blocks()->toBlocks() ?>

		<?= nrPosts::sectionOpen('newsroom-list', $page->blocks()->isEmpty() ? 'large' : 'small', 'large', ' data-newsroom-type="' . $type . '"') ?>
			<?php // (without blocks of its own: the breadcrumb above the posts) ?>
			<?= pwBreadcrumb::forPage($page) ?>
			<?php if ($categories) : ?>
				<nav data-newsroom-filter aria-label="<?= esc(t('newsroom.filter'), 'attr') ?>">
					<a href="<?= $page->url() ?>"<?= $category === '' ? ' aria-current="page"' : '' ?>><?= t('newsroom.filter.all') ?></a>
					<?php foreach ($categories as $slug => $name) : ?>
						<a href="<?= $page->url(['params' => ['category' => $slug]]) ?>"<?= $category === $slug ? ' aria-current="page"' : '' ?>><?= esc($name) ?></a>
					<?php endforeach ?>
				</nav>
			<?php endif ?>

			<?php if ($lead && $pagination->page() === 1) : ?>
				<?php snippet('newsroom/items', ['posts' => [$lead], 'display' => 'lead', 'show' => ['image', 'date', 'category', 'author', 'teaser']]) ?>
			<?php endif ?>

			<?php if ($posts->isNotEmpty()) : ?>
				<?php snippet('newsroom/items', ['posts' => $posts, 'display' => 'cards', 'show' => ['image', 'date', 'category', 'teaser'], 'paging' => true]) ?>
				<?php snippet('newsroom/paging', ['pagination' => $pagination, 'mode' => $settings['paging']]) ?>
			<?php elseif (!$lead) : ?>
				<p data-newsroom-empty><?= t('newsroom.empty') ?></p>
			<?php endif ?>
		<?= nrPosts::sectionClose() ?>
	</main>
<?php snippet('footer');
