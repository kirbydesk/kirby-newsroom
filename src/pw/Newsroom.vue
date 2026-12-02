<template>
	<!-- Project Wizard › Newsroom › Blog / News: per type three tabs – the
	     settings (on, posts per page, paging, date, address, the post's head,
	     the overview's list), the look of the post list and of a post's head
	     (with colours per variant) – and the preview in the wizard's right
	     column. Saved with the wizard's save button above: it calls save()
	     and discard(), asks askLeave() before another page and shows the
	     count sent with "pending". -->
	<div class="nr-pw">
		<p v-if="!values" class="nr-pw-note">…</p>
		<template v-else>
			<div class="nr-pw-head">
				<nav class="nr-pw-tabs">
					<button v-for="t in tabs" :key="t.key" type="button" :aria-current="tab === t.key ? 'true' : undefined" @click="tab = t.key">
						<k-icon :type="t.icon" />{{ $t('newsroom.pw.tab.' + t.key) }}
					</button>
				</nav>
			</div>

			<p v-if="tab !== 'settings'" class="nr-pw-intro">{{ $t('newsroom.pw.' + tab + '.intro') }}</p>
			<k-form :key="type + '-' + tab" :fields="fields" :value="values[type]" @input="input" />

			<!-- the colours: per variant, the variant chosen above them -->
			<section v-if="colorKeys.length" class="nr-pw-colors">
				<header class="nr-pw-colors-head">
					<div class="k-headline-field"><h2 class="k-headline">{{ $t('newsroom.pw.colors') }}</h2></div>
					<nav class="nr-pw-themes">
						<button v-for="option in themes" :key="option.value" type="button" :aria-current="theme === option.value ? 'true' : undefined" @click="theme = option.value">{{ option.text }}</button>
					</nav>
				</header>
				<k-form :key="type + '-' + tab + '-' + theme" :fields="colorFields" :value="colorValue" @input="inputColors" />
				<p class="nr-pw-help">{{ $t('newsroom.pw.colors.help') }}</p>
			</section>

			<!-- the preview: in the wizard's right column -->
			<!-- (a place that stays: Vue keeps its nodes in order, the portal's content lives elsewhere) -->
			<div class="nr-pw-portal">
				<pw-portal to=".pw-wizard .pw-preview-column">
					<div class="nr-pw-preview">
						<pw-block-panel-preview type="pwposts" :content="{ theme }">
							<div class="nr-pw-site" :data-style="theme" :data-newsroom-type="type" :style="vars">
								<!-- a post's head -->
								<template v-if="tab === 'head'">
									<div data-block="newsroom-head" :data-head-width="v.headWidth">
										<figure v-if="v.headImage === 'above'" data-newsroom-image><img v-if="headPost.image" :src="headPost.image" alt="" /><span v-else class="nr-pw-noimage"></span></figure>
										<header data-newsroom-head :data-align="v.headAlign">
											<p v-if="v.showCategory && headPost.category && v.headCategory === 'above'" data-newsroom-category>{{ headPost.category }}</p>
											<h1 :data-heading-size="v.headTitleSize">{{ headPost.title }}</h1>
											<div data-newsroom-byline>
												<img v-if="v.showAuthor && v.headAuthor === 'image' && sample.author.avatar" data-newsroom-avatar :src="sample.author.avatar" alt="" />
												<span v-else-if="v.showAuthor && v.headAuthor === 'image'" data-newsroom-avatar class="nr-pw-noimage"></span>
												<p data-newsroom-meta>
													<template v-if="v.showCategory && headPost.category && v.headCategory === 'date'"><span data-newsroom-category>{{ headPost.category }}</span> · </template>{{ headPost.date }}<template v-if="v.showAuthor"> · <span data-newsroom-author>{{ headPost.author || sample.author.name }}</span></template>
												</p>
											</div>
										</header>
										<figure v-if="v.headImage === 'below'" data-newsroom-image><img v-if="headPost.image" :src="headPost.image" alt="" /><span v-else class="nr-pw-noimage"></span></figure>
									</div>
								</template>

								<!-- the overview's list -->
								<template v-else>
									<p v-if="!sample.posts.length" data-newsroom-empty>{{ $t('newsroom.empty') }}</p>
									<template v-else>
										<nav v-if="v.listFilter && sample.categories.length" data-newsroom-filter :data-variant="v.filterStyle">
											<a href="#" aria-current="page" @click.prevent>{{ $t('newsroom.filter.all') }}</a>
											<a v-for="name in sample.categories" :key="name" href="#" @click.prevent>{{ name }}</a>
										</nav>
										<div v-if="v.listLead" data-newsroom-items data-display="lead" :data-card="v.cardTile ? 'tile' : null">
											<article data-newsroom-item data-large>
												<a href="#" @click.prevent>
													<div data-newsroom-thumb><img v-if="sample.posts[0].image" :src="sample.posts[0].image" alt="" /><span v-else class="nr-pw-noimage"></span></div>
													<div data-newsroom-text>
														<p v-if="shows('category') && sample.posts[0].category" data-newsroom-category>{{ sample.posts[0].category }}</p>
														<h3 data-newsroom-title>{{ sample.posts[0].title }}</h3>
														<p v-if="meta(sample.posts[0])" data-newsroom-meta>{{ meta(sample.posts[0]) }}</p>
														<p v-if="shows('teaser') && sample.posts[0].teaser" data-newsroom-teaser>{{ sample.posts[0].teaser }}</p>
													</div>
												</a>
											</article>
										</div>
										<div v-if="listPosts.length" data-newsroom-items :data-display="v.listDisplay" :data-card="v.cardTile ? 'tile' : null">
											<article v-for="(post, i) in listPosts" :key="i" data-newsroom-item>
												<a href="#" @click.prevent>
													<div v-if="shows('image')" data-newsroom-thumb><img v-if="post.image" :src="post.image" alt="" /><span v-else class="nr-pw-noimage"></span></div>
													<div data-newsroom-text>
														<p v-if="shows('category') && post.category" data-newsroom-category>{{ post.category }}</p>
														<h3 data-newsroom-title>{{ post.title }}</h3>
														<p v-if="meta(post)" data-newsroom-meta>{{ meta(post) }}</p>
														<p v-if="shows('teaser') && post.teaser" data-newsroom-teaser>{{ post.teaser }}</p>
													</div>
												</a>
											</article>
										</div>
										<nav v-if="v.paging === 'pages'" data-newsroom-paging :data-variant="v.pagingStyle">
											<a href="#" aria-current="page" @click.prevent>1</a><a href="#" @click.prevent>2</a><a href="#" @click.prevent>3</a><a href="#" @click.prevent>›</a>
										</nav>
										<p v-else data-newsroom-more><a href="#" @click.prevent>{{ $t('newsroom.more') }}</a></p>
									</template>
								</template>
							</div>
						</pw-block-panel-preview>
					</div>
				</pw-portal>
			</div>
		</template>
	</div>
</template>

<script>
// the colour fields per tab (stored per variant)
const COLORS = {
	list: ['tile', 'category', 'date', 'filter'],
	head: ['headCategory', 'headMeta'],
};

export default {
	props: {
		view: { type: String, default: null },
	},
	data() {
		return {
			types: ['blog', 'news'],
			tabs: [
				{ key: 'settings', icon: 'cog' },
				{ key: 'list', icon: 'grid' },
				{ key: 'head', icon: 'title' },
			],
			tab: 'settings',
			theme: 'default',
			values: null,
			saved: 'null',
			sample: { posts: [], categories: [], author: {}, themes: [] },
		};
	},
	computed: {
		// the type chosen in the menu (blog, news)
		type() {
			return this.types.includes(this.view) ? this.view : this.types[0];
		},
		v() {
			return this.values[this.type];
		},
		pending() {
			return this.values && JSON.stringify(this.values) !== this.saved ? 1 : 0;
		},
		themes() {
			return this.sample.themes.length ? this.sample.themes : [{ value: 'default', text: this.$t('pw.option.default') }];
		},
		fields() {
			const t = (key) => this.$t('newsroom.pw.' + key);
			const options = (key, list) => list.map((value) => ({ value, text: t(key + '.' + value) }));
			const plain = (list) => list.map((value) => ({ value, text: value }));
			const rem = (label, max, width = '1/2') => ({ type: 'number', label: t(label), min: 0, max, step: 0.05, after: 'rem', width });
			const off = !this.v.enabled;

			if (this.tab === 'list') {
				return {
					images: { type: 'headline', label: t('images') },
					imageRatio: { type: 'toggles', label: t('imageRatio'), options: plain(['3/2', '4/3', '16/9', '1/1']), width: '1/2' },
					imageRadius: rem('imageRadius', 3, '1/4'),
					imageZoom: { type: 'toggle', label: t('imageZoom'), width: '1/4' },
					cards: { type: 'headline', label: t('cards') },
					cardTile: { type: 'toggle', label: t('cardTile'), text: [t('cardTile.off'), t('cardTile.on')], width: '1/4' },
					cardPadding: { ...rem('cardPadding', 3, '1/4'), disabled: !this.v.cardTile },
					cardRadius: { ...rem('cardRadius', 3, '1/4'), disabled: !this.v.cardTile },
					titleSize: rem('titleSize', 4, '1/4'),
					spacing: { type: 'headline', label: t('spacing') },
					gap: rem('gap', 6),
					leadGap: rem('leadGap', 6),
					filterPaging: { type: 'headline', label: t('filterPaging') },
					filterStyle: { type: 'toggles', label: t('filterStyle'), options: options('filterStyle', ['pills', 'underline', 'text']), width: '1/2' },
					pagingStyle: { type: 'toggles', label: t('pagingStyle'), options: options('pagingStyle', ['boxes', 'text']), width: '1/2' },
				};
			}
			if (this.tab === 'head') {
				return {
					arrangement: { type: 'headline', label: t('arrangement') },
					headAlign: { type: 'toggles', label: t('headAlign'), options: options('headAlign', ['left', 'center']), width: '1/3' },
					headWidth: { type: 'toggles', label: t('headWidth'), options: options('headWidth', ['narrow', 'content', 'full']), width: '2/3' },
					headTitleSize: { type: 'toggles', label: t('headTitleSize'), options: plain(['md', 'lg', 'xl', '2xl', '3xl']) },
					image: { type: 'headline', label: t('image') },
					headImage: { type: 'toggles', label: t('headImage'), options: options('headImage', ['below', 'above', 'none']) },
					headImageRatio: { type: 'toggles', label: t('headImageRatio'), options: plain(['21/9', '16/9', '3/2']), width: '1/2' },
					headImageRadius: rem('headImageRadius', 3),
					details: { type: 'headline', label: t('details') },
					headAuthor: { type: 'toggles', label: t('headAuthor'), options: options('headAuthor', ['image', 'name']), width: '1/2' },
					headCategory: { type: 'toggles', label: t('headCategory'), options: options('headCategory', ['above', 'date']), width: '1/2' },
				};
			}
			return {
				enabled: { type: 'toggle', label: t('enabled'), help: t('enabled.help'), width: '1/2' },
				perPage: { type: 'number', label: t('perPage'), min: 1, max: 60, width: '1/2', disabled: off },
				paging: { type: 'toggles', label: t('paging'), options: options('paging', ['pages', 'more']), width: '1/2', disabled: off },
				dateFormat: { type: 'toggles', label: t('dateFormat'), options: options('dateFormat', ['long', 'short', 'relative']), width: '1/2', disabled: off },
				slugDate: { type: 'toggles', label: t('slugDate'), help: t('slugDate.help'), options: options('slugDate', ['none', 'year', 'month']), disabled: off },
				showCategory: { type: 'toggle', label: t('head'), text: t('showCategory'), width: '1/2', disabled: off },
				showAuthor: { type: 'toggle', label: ' ', text: t('showAuthor'), width: '1/2', disabled: off },
				list: { type: 'headline', label: t('list') },
				listDisplay: { type: 'toggles', label: t('listDisplay'), options: ['cards', 'list', 'compact'].map((value) => ({ value, text: this.$t('newsroom.display.' + value) })), width: '1/2', disabled: off },
				listShow: { type: 'checkboxes', label: t('listShow'), columns: 3, options: ['image', 'date', 'category', 'author', 'teaser'].map((value) => ({ value, text: this.$t('newsroom.show.' + value) })), width: '1/2', disabled: off },
				listLead: { type: 'toggle', label: t('listLead'), text: t('listLead.text'), width: '1/2', disabled: off },
				listFilter: { type: 'toggle', label: t('listFilter'), text: t('listFilter.text'), width: '1/2', disabled: off },
			};
		},
		colorKeys() {
			return COLORS[this.tab] || [];
		},
		colorFields() {
			return Object.fromEntries(this.colorKeys.map((key) => [key, { type: 'color', label: this.$t('newsroom.pw.color.' + key), format: 'hex', alpha: false, width: '1/2' }]));
		},
		colorValue() {
			return { ...((this.v.colors || {})[this.theme] || {}) };
		},
		// the posts below the newest (that one: above the list)
		listPosts() {
			return (this.v.listLead ? this.sample.posts.slice(1) : this.sample.posts).slice(0, 6);
		},
		headPost() {
			return this.sample.posts[0] || { title: this.$t('newsroom.' + this.type + '.post'), date: '', category: '' };
		},
		// the look as variables – as nrPosts::style(), the colours of the
		// variant shown
		vars() {
			const v = this.v;
			const rem = (n) => n + 'rem';
			const colors = (v.colors || {})[this.theme] || {};
			const names = { tile: 'tile', category: 'category', date: 'date', filter: 'filter', headCategory: 'head-category', headMeta: 'head-meta' };
			return {
				'--nr-image-ratio': v.imageRatio,
				'--nr-image-radius': rem(v.imageRadius),
				'--nr-zoom': v.imageZoom ? 1.03 : 1,
				'--nr-card-padding': rem(v.cardTile ? v.cardPadding : 0),
				'--nr-card-radius': rem(v.cardRadius),
				'--nr-title-size': rem(v.titleSize),
				'--nr-gap': rem(v.gap),
				'--nr-lead-gap': rem(v.leadGap),
				'--nr-head-image-ratio': v.headImageRatio,
				'--nr-head-image-radius': rem(v.headImageRadius),
				...Object.fromEntries(Object.entries(colors).filter(([, color]) => color).map(([key, color]) => ['--nr-' + names[key], color])),
			};
		},
	},
	watch: {
		pending: {
			immediate: true,
			handler(count) {
				this.$emit('pending', count);
			},
		},
		type: {
			immediate: true,
			handler() {
				this.loadSample();
			},
		},
	},
	async created() {
		this.take(await this.$api.get('newsroom/pw/settings'));
	},
	mounted() {
		// (the wizard's right column: the preview)
		this.$emit('preview', true);
		this._unload = (e) => {
			if (this.pending) e.preventDefault();
		};
		window.addEventListener('beforeunload', this._unload);
	},
	beforeDestroy() {
		window.removeEventListener('beforeunload', this._unload);
		this.$emit('pending', 0);
		this.$emit('preview', false);
	},
	methods: {
		take(values) {
			this.values = values;
			this.saved = JSON.stringify(values);
		},
		async loadSample() {
			try {
				this.sample = await this.$api.get('newsroom/pw/sample', { type: this.type });
			} catch (e) {
				this.sample = { posts: [], categories: [], author: {}, themes: [] };
			}
		},
		input(changes) {
			this.values = { ...this.values, [this.type]: { ...this.v, ...changes } };
		},
		inputColors(changes) {
			const colors = { ...(this.v.colors || {}), [this.theme]: { ...this.colorValue, ...changes } };
			this.input({ colors });
		},
		shows(what) {
			return (this.v.listShow || []).includes(what);
		},
		meta(post) {
			return [this.shows('date') ? post.date : null, this.shows('author') ? post.author : null].filter(Boolean).join(' · ');
		},
		discard() {
			this.values = JSON.parse(this.saved);
		},
		async save() {
			try {
				this.take(await this.$api.post('newsroom/pw/settings', this.values));
				return true;
			} catch (e) {
				this.$panel.notification.error(e);
				return false;
			}
		},
		// unsaved changes and another page: asked first – true when they are
		// discarded (then gone), false for keep editing
		askLeave() {
			if (!this.pending) return Promise.resolve(true);
			return new Promise((resolve) => {
				let decided = false;
				const decide = (leave) => {
					if (decided) return;
					decided = true;
					if (leave) {
						this.$panel.dialog.close();
						this.discard();
					}
					resolve(leave);
				};
				this.$panel.dialog.open(
					{
						component: 'k-text-dialog',
						props: {
							text: this.$t('newsroom.unsaved'),
							submitButton: { text: this.$t('discard'), icon: 'undo', theme: 'notice' },
							cancelButton: this.$t('newsroom.unsaved.stay'),
						},
					},
					{ on: { submit: () => decide(true), cancel: () => decide(false), close: () => decide(false) } }
				);
			});
		},
	},
};
</script>

<style>
.nr-pw {
	max-width: 50rem;
}
.nr-pw-head {
	margin-bottom: var(--spacing-6);
	border-bottom: 1px solid var(--color-border, var(--color-gray-300));
}
.nr-pw-tabs,
.nr-pw-themes {
	display: flex;
	gap: var(--spacing-1);
}
.nr-pw-tabs button {
	display: flex;
	align-items: center;
	gap: var(--spacing-2);
	padding: var(--spacing-2) var(--spacing-3);
	font-size: var(--text-sm);
	color: var(--color-gray-700);
	border-bottom: 2px solid transparent;
	margin-bottom: -1px;
}
.nr-pw-tabs button[aria-current="true"] {
	color: var(--color-text);
	border-bottom-color: currentColor;
	font-weight: var(--font-semi, 500);
}
.nr-pw-intro,
.nr-pw-note,
.nr-pw-help {
	color: var(--color-text-dimmed);
	font-size: var(--text-sm);
}
.nr-pw-intro {
	margin-bottom: var(--spacing-6);
}
.nr-pw-colors {
	margin-top: var(--spacing-12, 3rem);
}
.nr-pw-colors-head h2 {
	font-size: 1.53rem;
	font-weight: var(--font-normal, 400);
	line-height: 1.25;
}
.nr-pw-colors-head {
	display: flex;
	align-items: center;
	justify-content: space-between;
	gap: var(--spacing-3);
	margin-bottom: var(--spacing-3);
}
.nr-pw-themes button {
	padding: var(--spacing-1) var(--spacing-3);
	font-size: var(--text-xs);
	border-radius: var(--rounded-sm);
	background: var(--color-white);
}
.nr-pw-themes button[aria-current="true"] {
	background: var(--color-black);
	color: var(--color-white);
}
.nr-pw-help {
	margin-top: var(--spacing-2);
}
.nr-pw-portal {
	display: contents;
}

/* the preview: the website's CSS (styles.css) with the Project Wizard's
   colours and fonts for the variables the website takes from pagewizard */
.nr-pw-site {
	--element-heading-text: var(--pw-heading);
	--element-editor-text: var(--pw-text);
	--element-tagline-text: var(--pw-tagline);
	--block-link: var(--pw-link);
	--block-background: var(--pw-background);
	--editor-spacing: 0;
}
.nr-pw-site h1,
.nr-pw-site [data-newsroom-title] {
	font-family: var(--pw-heading-font);
	font-weight: var(--pw-heading-weight, 700);
}
.nr-pw-site h1 { line-height: 1.1; }
.nr-pw-site h1[data-heading-size="md"] { font-size: 1.5rem; }
.nr-pw-site h1[data-heading-size="lg"] { font-size: 2rem; }
.nr-pw-site h1[data-heading-size="xl"] { font-size: 2.5rem; }
.nr-pw-site h1[data-heading-size="2xl"] { font-size: 3rem; }
.nr-pw-site h1[data-heading-size="3xl"] { font-size: 3.75rem; }
.nr-pw-site [data-newsroom-thumb] img,
.nr-pw-site [data-newsroom-image] img {
	display: block;
}
/* (a post without an image: a box in the image's format) */
.nr-pw-noimage {
	display: block;
	width: 100%;
	height: 100%;
	background: color-mix(in srgb, currentColor 12%, transparent);
}
[data-newsroom-image] .nr-pw-noimage {
	aspect-ratio: var(--nr-head-image-ratio, 21 / 9);
	border-radius: var(--nr-head-image-radius, 0.5rem);
}
[data-newsroom-avatar].nr-pw-noimage {
	width: 2.25rem;
	height: 2.25rem;
	border-radius: 50%;
}
</style>
