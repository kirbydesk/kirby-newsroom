<?php
/**
 * A post's head: breadcrumb, category, title, date and author, the teaser
 * image. As a section of its own, in the default variant.
 */
$type     = nrPosts::type($post);
$settings = nrSettings::type($type);
$image    = $post->content()->get('teaserImage')->toFile();
?>
<?= nrPosts::sectionOpen('newsroom-head', 'large', $post->blocks()->isEmpty() ? 'large' : 'small') ?>
		<?= pwBreadcrumb::shown($post) ? pwBreadcrumb::render($post, 'before') : '' ?>
		<header data-newsroom-head>
			<?php if ($settings['showCategory'] && ($category = nrPosts::category($post))) : ?>
				<p data-newsroom-category><?= esc($category) ?></p>
			<?php endif ?>
			<h1 data-field="heading" data-heading-size="3xl"><?= esc($post->title()->value()) ?></h1>
			<?php snippet('newsroom/meta', ['post' => $post, 'show' => array_filter(['date', $settings['showAuthor'] ? 'author' : null])]) ?>
		</header>
		<?php if ($image) : ?>
			<figure data-newsroom-image>
				<?php snippet('image', ['file' => $post->content()->get('teaserImage'), 'size' => null, 'alignment' => null, 'cover' => true, 'noZoom' => true]) ?>
			</figure>
		<?php endif ?>
<?= nrPosts::sectionClose() ?>
