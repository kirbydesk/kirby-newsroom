<?php
/**
 * All posts of some types, page by page: the categories as a filter (one
 * type only), the newest post large on top, then the posts, page numbers
 * or "Load more". For an overview (below its blocks). $owner: the page
 * whose address the filter and the pages use; $category: one set for the
 * list ("blog:id"), else the visitors' choice.
 */
$types   = array_values(array_intersect($types ?? [], nrSettings::TYPES)) ?: nrSettings::used();
$first   = nrSettings::type($types[0]);
$perPage = !empty($perPage) ? (int) $perPage : $first['perPage'];
// (what the list shows: Newsroom › Blog / News › Settings)
$display = $display ?? $first['listDisplay'];
$show    = $show ?? $first['listShow'];
$lead    = $lead ?? $first['listLead'];
$filter  = $filter ?? $first['listFilter'];

// a category set for the list ("blog:id"): no filter for the visitors
$fixed = !empty($category) ? (string) $category : null;

// the filter: the categories of the one overview (several types: none)
$overview   = count($types) === 1 ? (nrPosts::isOverview($owner) && nrPosts::type($owner) === $types[0] ? $owner : nrPosts::overviews($types)->first()) : null;
// (only those with a published post)
$categories = ($filter ?? true) && $fixed === null ? nrPosts::usedCategories(nrPosts::categories($overview), $types) : [];
// (in the address: from the name; the chosen one by its id)
$slugs      = nrPosts::categorySlugs($categories);
$category   = (string) (array_search((string) param('category', ''), $slugs, true) ?: '');

$posts = nrPosts::posts(['types' => $types, 'category' => $fixed ?? ($category ? $types[0] . ':' . $category : null)]);
$posts = $posts->paginate($perPage);
$pagination = $posts->pagination();
// (the newest post leads the first page, one of its posts – not while
// filtering)
$leadPost = ($lead ?? true) && $category === '' && $pagination->page() === 1 ? $posts->first() : null;
if ($leadPost) $posts = $posts->not($leadPost);
?>
<?= nrPosts::style() ?>
<?php if ($categories) : ?>
	<nav data-newsroom-filter data-variant="<?= $first['filterStyle'] ?>" aria-label="<?= esc(t('newsroom.filter'), 'attr') ?>">
		<a href="<?= $owner->url() ?>"<?= $category === '' ? ' aria-current="page"' : '' ?>><?= t('newsroom.filter.all') ?></a>
		<?php foreach ($categories as $id => $name) : ?>
			<a href="<?= $owner->url(['params' => ['category' => $slugs[$id]]]) ?>"<?= $category === (string) $id ? ' aria-current="page"' : '' ?>><?= esc($name) ?></a>
		<?php endforeach ?>
	</nav>
<?php endif ?>

<?php if ($leadPost) : ?>
	<?php snippet('newsroom/items', ['type' => $types[0], 'posts' => [$leadPost], 'display' => 'lead', 'show' => array_unique([...$show, 'image'])]) ?>
<?php endif ?>

<?php if ($posts->isNotEmpty() || $leadPost) : ?>
	<?php // (also empty below the newest: "Load more" adds the next ones there) ?>
	<?php snippet('newsroom/items', ['type' => $types[0], 'posts' => $posts, 'display' => $display, 'show' => $show, 'paging' => true]) ?>
	<?php snippet('newsroom/paging', ['pagination' => $pagination, 'mode' => $first['paging'], 'variant' => $first['pagingStyle']]) ?>
<?php else : ?>
	<p data-newsroom-empty><?= t('newsroom.empty') ?></p>
<?php endif ?>
