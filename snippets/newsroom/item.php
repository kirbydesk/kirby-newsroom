<?php
/** One post in a list: the whole of it a link */
$image = in_array('image', $show, true) ? $post->content()->get('teaserImage')->toFile() : null;
$category = in_array('category', $show, true) ? nrPosts::category($post) : null;
?>
<article data-newsroom-item<?= !empty($large) ? ' data-large' : '' ?>>
	<a href="<?= $post->url() ?>">
		<?php if ($image) : ?>
			<div data-newsroom-thumb><img src="<?= $image->thumb(['width' => !empty($large) ? 1200 : 720, 'format' => 'webp'])->url() ?>" alt="" loading="lazy" style="object-position:<?= esc($image->focus()->or('50% 50%')->value(), 'attr') ?>"></div>
		<?php endif ?>
		<div data-newsroom-text>
			<?php if ($category) : ?><p data-newsroom-category><?= esc($category) ?></p><?php endif ?>
			<h3 data-newsroom-title><?= esc((string) $post->title()->value()) ?></h3>
			<?php snippet('newsroom/meta', ['post' => $post, 'show' => $show]) ?>
			<?php if (in_array('teaser', $show, true) && ($teaser = nrPosts::teaser($post))) : ?>
				<p data-newsroom-teaser><?= esc($teaser) ?></p>
			<?php endif ?>
		</div>
	</a>
</article>
