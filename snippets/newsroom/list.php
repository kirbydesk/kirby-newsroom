<?php
/**
 * All posts of some types, page by page: the categories as a filter (one
 * type only), a featured post large on top, then the posts, page numbers
 * or "Load more". For an overview (below its blocks) and the block
 * "Posts" showing all. $owner: the page whose address the filter and the
 * pages use; $category: one set for the list ("blog:slug"), else the
 * visitors' choice.
 */
$types   = array_values(array_intersect($types ?? [], nrSettings::TYPES)) ?: nrSettings::enabled();
$first   = nrSettings::type($types[0]);
$perPage = !empty($perPage) ? (int) $perPage : $first['perPage'];
$display = $display ?? 'cards';
$show    = $show ?? ['image', 'date', 'category', 'teaser'];

// a category set for the list ("blog:slug"): no filter for the visitors
$fixed = !empty($category) ? (string) $category : null;

// the filter: the categories of the one overview (several types: none)
$overview   = count($types) === 1 ? (nrPosts::isOverview($owner) && nrPosts::type($owner) === $types[0] ? $owner : nrPosts::overviews($types)->first()) : null;
$categories = ($filter ?? true) && $fixed === null ? nrPosts::categories($overview) : [];
$category   = (string) param('category', '');
if (!isset($categories[$category])) $category = '';

$posts = nrPosts::posts(['types' => $types, 'category' => $fixed ?? ($category ? $types[0] . ':' . $category : null)]);
// (a featured post leads the first page – not while filtering)
$leadPost = ($lead ?? true) && $category === '' ? $posts->filter(fn ($p) => $p->content()->get('featured')->toBool())->first() : null;
if ($leadPost) $posts = $posts->not($leadPost);
$posts = $posts->paginate($perPage);
$pagination = $posts->pagination();
?>
<?php if ($categories) : ?>
	<nav data-newsroom-filter aria-label="<?= esc(t('newsroom.filter'), 'attr') ?>">
		<a href="<?= $owner->url() ?>"<?= $category === '' ? ' aria-current="page"' : '' ?>><?= t('newsroom.filter.all') ?></a>
		<?php foreach ($categories as $slug => $name) : ?>
			<a href="<?= $owner->url(['params' => ['category' => $slug]]) ?>"<?= $category === $slug ? ' aria-current="page"' : '' ?>><?= esc($name) ?></a>
		<?php endforeach ?>
	</nav>
<?php endif ?>

<?php if ($leadPost && $pagination->page() === 1) : ?>
	<?php snippet('newsroom/items', ['posts' => [$leadPost], 'display' => 'lead', 'show' => array_unique([...$show, 'image'])]) ?>
<?php endif ?>

<?php if ($posts->isNotEmpty()) : ?>
	<?php snippet('newsroom/items', ['posts' => $posts, 'display' => $display, 'show' => $show, 'paging' => true]) ?>
	<?php snippet('newsroom/paging', ['pagination' => $pagination, 'mode' => $first['paging']]) ?>
<?php elseif (!$leadPost) : ?>
	<p data-newsroom-empty><?= t('newsroom.empty') ?></p>
<?php endif ?>
