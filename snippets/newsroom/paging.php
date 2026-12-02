<?php
/**
 * Page numbers, or "Load more": a link to the next page that the script
 * below turns into loading its posts here (without script: the next page).
 */
if (!$pagination->hasPages()) return;
if ($mode === 'more') : ?>
	<?php if ($pagination->hasNextPage()) : ?>
		<p data-newsroom-more><a href="<?= $pagination->nextPageUrl() ?>" data-newsroom-more-link><?= t('newsroom.more') ?></a></p>
		<script>
		document.addEventListener('click', async function (e) {
			const link = e.target.closest('[data-newsroom-more-link]');
			if (!link) return;
			e.preventDefault();
			link.setAttribute('aria-busy', 'true');
			try {
				const html = new DOMParser().parseFromString(await (await fetch(link.href)).text(), 'text/html');
				const list = link.closest('[data-block="newsroom-list"]').querySelector('[data-newsroom-page]');
				html.querySelectorAll('[data-newsroom-page] > *').forEach((item) => list.appendChild(item));
				const next = html.querySelector('[data-newsroom-more-link]');
				if (next) link.href = next.href; else link.closest('[data-newsroom-more]').remove();
			} catch (err) {
				location.href = link.href;
			}
			link.removeAttribute('aria-busy');
		});
		</script>
	<?php endif ?>
<?php else : ?>
	<nav data-newsroom-paging data-variant="<?= $variant ?? 'boxes' ?>" aria-label="<?= esc(t('newsroom.paging'), 'attr') ?>">
		<?php if ($pagination->hasPrevPage()) : ?><a href="<?= $pagination->prevPageUrl() ?>" aria-label="<?= esc(t('newsroom.paging.prev'), 'attr') ?>">‹</a><?php endif ?>
		<?php foreach ($pagination->range(7) as $n) : ?>
			<a href="<?= $pagination->pageUrl($n) ?>"<?= $pagination->page() === $n ? ' aria-current="page"' : '' ?>><?= $n ?></a>
		<?php endforeach ?>
		<?php if ($pagination->hasNextPage()) : ?><a href="<?= $pagination->nextPageUrl() ?>" aria-label="<?= esc(t('newsroom.paging.next'), 'attr') ?>">›</a><?php endif ?>
	</nav>
<?php endif;
