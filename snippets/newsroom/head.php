<?php
/**
 * A post's head: breadcrumb, category, title, date and author, the teaser
 * image. As a section of its own, in the default variant; its look from
 * Newsroom › Blog / News › Post head (alignment, width, title size, the
 * image above or below, the author with picture, the category's place).
 */
$type     = nrPosts::type($post);
$settings = nrSettings::type($type);
$image    = $settings['headImage'] !== 'none' ? $post->content()->get('teaserImage')->toFile() : null;
$category = $settings['showCategory'] ? nrPosts::category($post) : null;
$authors  = $settings['showAuthor'] ? nrPosts::authors($post) : [];
// (their photos, those who have one)
$avatars  = $settings['headAuthor'] === 'image' ? array_values(array_filter(array_column($authors, 'image'))) : [];

$figure = function () use ($image, $post) {
	if (!$image) return;
	echo '<figure data-newsroom-image>';
	snippet('image', ['file' => $post->content()->get('teaserImage'), 'size' => null, 'alignment' => null, 'cover' => true, 'noZoom' => true]);
	echo '</figure>';
};
?>
<?= nrPosts::style() ?>
<?= nrPosts::sectionOpen('newsroom-head', 'large', $post->blocks()->isEmpty() ? 'large' : 'small', ' data-newsroom-type="' . $type . '" data-head-width="' . $settings['headWidth'] . '"', $settings['headTheme']) ?>
		<?= pwBreadcrumb::shown($post) ? pwBreadcrumb::render($post, 'before') : '' ?>
		<?php if ($settings['headImage'] === 'above') $figure() ?>
		<header data-newsroom-head data-align="<?= $settings['headAlign'] ?>">
			<?php if ($category && $settings['headCategory'] === 'above') : ?>
				<p data-newsroom-category><?= esc($category) ?></p>
			<?php endif ?>
			<h1 data-field="heading" data-heading-size="<?= $settings['headTitleSize'] ?>"><?= esc((string) $post->title()->value()) ?></h1>
			<div data-newsroom-byline>
				<?php if ($avatars) : ?><span data-newsroom-avatars><?php foreach ($avatars as $avatar) : ?><img data-newsroom-avatar src="<?= $avatar->thumb(['width' => 96, 'height' => 96, 'crop' => true, 'format' => 'webp'])->url() ?>" alt=""><?php endforeach ?></span><?php endif ?>
				<?php snippet('newsroom/meta', ['post' => $post, 'show' => array_filter(['date', $authors ? 'author' : null]), 'category' => $settings['headCategory'] === 'date' ? $category : null, 'format' => $settings['headDateFormat'], 'positions' => true]) ?>
			</div>
		</header>
		<?php if ($settings['headImage'] === 'below') $figure() ?>
<?= nrPosts::sectionClose() ?>
