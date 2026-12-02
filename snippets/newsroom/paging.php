<?php
/**
 * Page numbers, or "Load more": a link to the next page that the script
 * below turns into loading its posts here (without script: the next page);
 * automatically: the first two times when it comes into view.
 */
if (!$pagination->hasPages()) return;
if ($mode === 'more' || $mode === 'auto') : ?>
	<?php if ($pagination->hasNextPage()) : ?>
		<p data-newsroom-more<?= $mode === 'auto' ? ' data-newsroom-auto="2"' : '' ?>><a href="<?= $pagination->nextPageUrl() ?>" data-newsroom-more-link><?= t('newsroom.more') ?></a></p>
		<script>
		(function () {
			// the next posts into the list (without script: the next page)
			async function more(link) {
				if (link.hasAttribute('aria-busy')) return;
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
			}
			document.addEventListener('click', function (e) {
				const link = e.target.closest('[data-newsroom-more-link]');
				if (!link) return;
				e.preventDefault();
				more(link);
			});
			// automatically: when the button comes into view, the first times
			// only – then it stays a button (the footer can be reached)
			document.querySelectorAll('[data-newsroom-auto]').forEach(function (box) {
				let left = parseInt(box.dataset.newsroomAuto, 10) || 0;
				if (!left || !('IntersectionObserver' in window)) return;
				const observer = new IntersectionObserver(async function (entries) {
					if (!entries[0].isIntersecting || !left) return;
					left--;
					observer.unobserve(box);
					await more(box.querySelector('[data-newsroom-more-link]'));
					// (still in view, e.g. a short list: asked again)
					if (left && box.isConnected) observer.observe(box);
				}, { rootMargin: '200px' });
				observer.observe(box);
			});
		})();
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
