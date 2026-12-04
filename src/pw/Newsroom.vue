<template>
	<!-- Project Wizard › Newsroom › Blog / News: per type three tabs – the
	     settings (on, posts per page, paging, date, address, the post's head,
	     the overview's list), the look of the post list and of a post's head
	     (with colours per variant) – and the preview in the wizard's right
	     column. Saved with the wizard's save button above: it calls save()
	     and discard(), asks askLeave() before another page and shows the
	     count sent with "pending". -->
	<div class="nr-pw">
		<p v-if="!values || !defaults" class="pw-block-view-intro">…</p>
		<template v-else>
			<!-- the tabs: in the page's title row, as on the block pages -->
			<div class="nr-pw-portal">
				<pw-portal to=".pw-wizard .pw-page-title-row">
					<k-tabs class="pw-block-view-tabs" :tab="tab" :tabs="tabButtons" />
				</pw-portal>
			</div>
			<p class="pw-block-view-intro">{{ $t('newsroom.pw.' + tab + '.intro') }}</p>

			<!-- the groups: cards of rows, as on the wizard's other pages -->
			<section v-for="section in sections" :key="type + '-' + tab + '-' + section.key" class="pw-card-section">
				<div class="pw-card-heading-row">
					<h3 class="pw-card-heading">{{ section.label }}</h3>
					<!-- (colours: per variant) -->
					<span v-if="section.colors" class="pw-pill pw-theme-switch" role="group">
						<button v-for="t in themes" :key="'th-' + t" type="button" class="pw-tool" :aria-pressed="theme === t ? 'true' : 'false'" @click="theme = t">
							<span class="pw-variant-dot is-small" :style="{ backgroundColor: variantBackground(t) }"></span>{{ $t('pw.option.' + t) }}
						</button>
					</span>
				</div>
				<div class="pw-card pw-field-table">
					<pw-block-values
						v-if="section.colors"
						:theme="theme"
						:labels="labels"
						:defaults="colorDefaults(section.colors)"
						:overrides="v.colors || {}"
						:show-only="section.colors"
						:hide-section-headers="true"
						@update:overrides="input({ colors: $event })"
					/>
					<template v-for="row in section.rows">
						<!-- a number (rem, or without a unit): the wizard's own row -->
						<pw-block-values
							v-if="row.unit !== undefined"

							:labels="labels"
							:defaults="numberDefaults(row)"
							:overrides="numberOverrides(row)"
							:show-only="[row.key]"
							:hide-section-headers="true"
							:guides="guides && guides[row.key] ? { [row.key]: guides[row.key] } : null"
							:bp="row.responsive ? rowDevice() : null"
							@update:bp="device = $event"
							@hover-var="hot = $event"
							@update:overrides="inputNumber(row, $event)"
						/>
						<!-- one of several, switched on or off (what a list shows) -->
						<div v-else-if="row.flag" class="pw-field-row pw-active-row" :class="{ 'is-inactive': !(v[row.key] || []).includes(row.value) }">
							<div class="k-input" data-type="text">
								<span class="k-input-element pw-field-row-inner">
									<div class="pw-field-row-label-col">
										<label class="pw-field-row-label pw-active-label">{{ row.label }}</label>
									</div>
									<div class="pw-field-row-options">
										<k-toggle-input :value="(v[row.key] || []).includes(row.value)" @input="toggleMulti({ key: row.key, options: flagOptions(row.key) }, row.value)" />
									</div>
								</span>
							</div>
						</div>
						<!-- a choice -->
						<div v-else class="pw-field-row">
							<div class="k-input" data-type="text">
								<span class="k-input-element pw-field-row-inner">
									<div class="pw-field-row-label-col">
										<label class="pw-field-row-label">{{ row.label }}</label>
									</div>
									<div class="pw-field-row-options">
										<k-toggles-input :value="choiceValue(row)" :options="row.options" :grow="false" :required="true" @input="inputChoice(row, $event)" />
									</div>
								</span>
								<k-button v-if="isChanged(row)" class="pw-field-reset" :text="$t('prw.label.reset')" icon="undo" size="xs" variant="filled" @click="reset(row)" />
							</div>
						</div>
					</template>
				</div>
				<k-text v-if="section.help" size="tiny" class="k-help pw-card-help" :html="section.help" />
			</section>

			<!-- the preview: in the wizard's right column -->
			<!-- (a place that stays: Vue keeps its nodes in order, the portal's content lives elsewhere) -->
			<div class="nr-pw-portal">
				<pw-portal to=".pw-wizard .pw-preview-column">
					<div class="nr-pw-preview">
						<!-- (the wizard's switches above it: grid, device, variant – the
						     variant the same as the colours' card) -->
						<pw-block-panel-preview type="pwposts" :content="{ theme }" switches grid :picked-theme="theme" @theme="theme = $event || 'default'" @grid="grid = $event" @device="device = $event" :picked-device="device">
							<div class="nr-pw-site" :data-style="theme" :data-newsroom-type="type" :data-guides="guides ? '' : null" :data-hot="guides && hot ? hot : null" :style="vars">
								<!-- a post's head -->
								<template v-if="tab === 'head'">
									<div data-block="newsroom-head" :data-head-width="v.headWidth">
										<figure v-if="v.headImage === 'above'" data-newsroom-image><span class="pw-media-preview-photo nr-pw-photo"></span></figure>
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
										<figure v-if="v.headImage === 'below'" data-newsroom-image><span class="pw-media-preview-photo nr-pw-photo"></span></figure>
									</div>
								</template>

								<!-- the overview's list -->
								<template v-else>
									<template v-if="dummy.length">
										<nav v-if="v.listFilter" data-newsroom-filter :data-variant="v.filterStyle">
											<a href="#" aria-current="page" @click.prevent>{{ $t('newsroom.filter.all') }}</a>
											<a v-for="name in categories" :key="name" href="#" @click.prevent>{{ name }}</a>
										</nav>
										<div v-if="v.listLead" data-newsroom-items data-display="lead" :data-card="v.cardTile ? 'tile' : null">
											<article data-newsroom-item data-large>
												<a href="#" @click.prevent>
													<div data-newsroom-thumb><span class="pw-media-preview-photo nr-pw-photo"></span></div>
													<div data-newsroom-text>
														<p v-if="shows('category') && dummy[0].category" data-newsroom-category>{{ dummy[0].category }}</p>
														<h3 data-newsroom-title>{{ dummy[0].title }}</h3>
														<p v-if="meta(dummy[0])" data-newsroom-meta>{{ meta(dummy[0]) }}</p>
														<p v-if="shows('teaser') && dummy[0].teaser" data-newsroom-teaser>{{ dummy[0].teaser }}</p>
													</div>
												</a>
											</article>
										</div>
										<div v-if="listPosts.length" data-newsroom-items :data-display="v.listDisplay" :data-card="v.cardTile ? 'tile' : null">
											<article v-for="(post, i) in listPosts" :key="i" data-newsroom-item :data-gap-above="i >= columnsShown() ? '' : null" :data-gap-left="i % columnsShown() ? '' : null">
												<a href="#" @click.prevent>
													<div v-if="shows('image')" data-newsroom-thumb><span class="pw-media-preview-photo nr-pw-photo"></span></div>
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
export default {
	props: {
		view: { type: String, default: null },
	},
	data() {
		return {
			types: ['blog', 'news'],
			tabs: [
				{ key: 'list', icon: 'grid' },
				{ key: 'head', icon: 'title' },
			],
			tab: 'list',
			theme: 'default',
			values: null,
			saved: 'null',
			sample: { posts: [], categories: [], author: {}, themes: [] },
			// the wizard's preview data (the variants and their colours)
			preview: null,
			// the preview's guides on, its device (the values per device)
			grid: false,
			device: 'xl',
			// the spacing whose row has the cursor (its band tinted)
			hot: null,
		};
	},
	computed: {
		// the type chosen in the menu (blog, news)
		type() {
			return this.types.includes(this.view) ? this.view : this.types[0];
		},
		v() {
			// (before the values are loaded: none)
			return this.values ? this.values[this.type] : null;
		},
		// the type's start values (the reset)
		defaults() {
			return this.sample.defaults || null;
		},
		pending() {
			return this.values && JSON.stringify(this.values) !== this.saved ? 1 : 0;
		},
		// the rows per tab, in groups (cards)
		sections() {
			const t = (key) => this.$t('newsroom.pw.' + key);
			const options = (key, list) => list.map((value) => ({ value, text: t(key + '.' + value) }));
			const plain = (list) => list.map((value) => ({ value, text: value }));
			const onOff = [{ value: 'false', text: this.$t('off') }, { value: 'true', text: this.$t('on') }];
			const choice = (key, opts, label = t(key)) => ({ key, label, options: opts });
			const toggle = (key, label = t(key), texts = null) => ({ key, label, bool: true, options: texts ? [{ value: 'false', text: texts[0] }, { value: 'true', text: texts[1] }] : onOff });
			const rem = (key, max, label = t(key)) => ({ key, label, unit: 'rem', step: 0.05, min: 0, max });
			// (per device: phone, tablet, desktop)
			const perDevice = (row) => ({ ...row, responsive: true });

			if (this.tab === 'list') {
				return [
					{ key: 'content', label: t('content'), rows: [choice('dateFormat', options('dateFormat', ['long', 'short', 'relative'])), choice('listDisplay', ['cards', 'list', 'compact'].map((value) => ({ value, text: this.$t('newsroom.display.' + value) }))), ...(this.v.listDisplay === 'cards' ? [perDevice({ key: 'columns', label: t('columns'), unit: '', step: 1, min: 1, max: 6 })] : []), toggle('listLead', t('listLead'), [t('listLead.off'), t('listLead.text')]), toggle('listFilter', t('listFilter'), [t('cardTile.off'), t('listFilter.text')]), { key: 'perPage', label: t('perPage'), unit: '', step: 1, min: 1, max: 60 }, choice('paging', options('paging', ['pages', 'more', 'auto']))] },
					// (what each post shows: a row each, switched on or off – as the
					// wizard's variants)
					{ key: 'show', label: t('listShow'), rows: ['image', 'date', 'category', 'author', 'teaser'].map((value) => ({ key: 'listShow', value, label: this.$t('newsroom.show.' + value), flag: true })) },
					{ key: 'images', label: t('images'), help: t('imageZoom.help'), rows: [choice('imageRatio', plain(['3/2', '4/3', '16/9', '1/1'])), rem('imageRadius', 3), toggle('imageZoom')] },
					{ key: 'cards', label: t('cards'), rows: [toggle('cardTile', t('cardTile'), [t('cardTile.off'), t('cardTile.on')]), ...(this.v.cardTile ? [perDevice(rem('cardPadding', 3)), rem('cardRadius', 3)] : []), choice('titleSize', plain(['xs', 'sm', 'md', 'lg', 'xl', '2xl', '3xl'])), ...(this.v.listLead ? [choice('leadTitleSize', plain(['xs', 'sm', 'md', 'lg', 'xl', '2xl', '3xl']))] : [])] },
					{ key: 'colors', label: t('colors'), help: t('colors.help'), colors: ['tile', 'title', 'text', 'category', 'date', 'filter', 'filterText'], rows: [] },
					{ key: 'spacing', label: t('spacing'), rows: [perDevice(rem('gap', 6)), ...(this.v.listLead ? [perDevice(rem('leadGap', 6))] : [])] },
					{ key: 'filterPaging', label: t('filterPaging'), rows: [choice('filterStyle', options('filterStyle', ['pills', 'underline', 'text'])), choice('pagingStyle', options('pagingStyle', ['boxes', 'text']))] },
				];
			}
			if (this.tab === 'head') {
				return [
					{ key: 'address', label: t('address'), help: t('slugDate.help'), rows: [choice('slugDate', options('slugDate', ['none', 'year', 'month']))] },
					{ key: 'arrangement', label: t('arrangement'), rows: [choice('headAlign', options('headAlign', ['left', 'center'])), choice('headWidth', options('headWidth', ['narrow', 'content', 'full'])), choice('headTitleSize', plain(['md', 'lg', 'xl', '2xl', '3xl'])), choice('headTheme', this.themes.map((value) => ({ value, text: this.$t('pw.option.' + value) })))] },
					{ key: 'image', label: t('image'), rows: [choice('headImage', options('headImage', ['below', 'above', 'none'])), ...(this.v.headImage !== 'none' ? [choice('headImageRatio', plain(['21/9', '16/9', '3/2'])), rem('headImageRadius', 3)] : [])] },
					// (shown or not and how, in one row each)
					{ key: 'details', label: t('details'), rows: [
						{ ...choice('headCategory', [{ value: 'none', text: t('cardTile.off') }, ...options('headCategory', ['above', 'date'])]), show: 'showCategory' },
						{ ...choice('headAuthor', [{ value: 'none', text: t('cardTile.off') }, ...options('headAuthor', ['image', 'name'])]), show: 'showAuthor' },
						...(this.v.showAuthor ? [choice('authorSource', options('authorSource', ['user', 'list']))] : []),
						choice('headDateFormat', options('dateFormat', ['long', 'short', 'relative']), t('dateFormat')),
					] },
					{ key: 'colors', label: t('colors'), help: t('colors.help'), colors: ['headCategory', 'headMeta'], rows: [] },
				];
			}
			return [];
		},
		// the rows' labels for the wizard's value rows
		labels() {
			const out = {};
			for (const section of this.sections) {
				for (const row of section.rows) out[row.key] = row.label;
				for (const key of section.colors || []) out[key] = this.$t('newsroom.pw.color.' + key);
			}
			return out;
		},
		tabButtons() {
			return this.tabs.map((t) => ({ name: t.key, icon: t.icon, label: this.$t('newsroom.pw.tab.' + t.key), click: () => { this.tab = t.key; } }));
		},
		// the guides (preview's grid on): each spacing a colour, in the order
		// of the rows – as the wizard's block pages
		guides() {
			if (!this.grid) return null;
			const palette = ['255, 0, 170', '0, 170, 255', '130, 80, 255', '0, 180, 90', '255, 140, 0', '0, 150, 136', '215, 160, 0'];
			const keys = this.sections.flatMap((section) => section.rows).map((row) => row.key).filter((key) => ['cardPadding', 'gap', 'leadGap'].includes(key));
			return Object.fromEntries(keys.map((key, i) => [key, palette[i % palette.length]]));
		},
		// the variants switched on (the wizard's preview data)
		themes() {
			return ['default', ...((this.preview && this.preview.variants) || [])];
		},
		// the preview's posts: samples with the wizard's texts and picture,
		// so every part of the look shows
		categories() {
			return this.sample.categories.length ? this.sample.categories.slice(0, 3) : [this.$t('newsroom.field.category')];
		},
		dummy() {
			const titles = ['prw.preview.heading', 'prw.sample.item.title', 'prw.preview.faq.question.1', 'prw.preview.faq.question.2', 'prw.preview.faq.question.3', 'prw.preview.feature.title', 'prw.preview.step.title'];
			// (as many as a page has, the newest one of them; 24 at most)
			const count = Math.min(this.v.perPage || 9, 24);
			return Array.from({ length: count }, (_, i) => titles[i % titles.length]).map((key, i) => ({
				title: this.$t(key),
				category: this.categories[i % this.categories.length],
				date: this.$t('newsroom.pw.dateFormat.' + (this.v.dateFormat || 'long')),
				author: this.sample.author.name,
				teaser: this.$t(i ? 'prw.preview.card.text' : 'prw.preview.card.textLong'),
			}));
		},
		// the posts below the newest (that one: above the list)
		listPosts() {
			return this.v.listLead ? this.dummy.slice(1) : this.dummy;
		},
		headPost() {
			return { ...this.dummy[0], date: this.$t('newsroom.pw.dateFormat.' + (this.v.headDateFormat || 'long')) };
		},
		// the look as variables – as nrPosts::style(), the colours of the
		// variant shown
		vars() {
			const v = this.v;
			const rem = (n) => n + 'rem';
			const colors = { ...((this.sample.colors || {})[this.theme] || {}), ...((v.colors || {})[this.theme] || {}) };
			const names = { tile: 'tile', title: 'title', text: 'text', category: 'category', date: 'date', filter: 'filter', filterText: 'filter-text', headCategory: 'head-category', headMeta: 'head-meta' };
			return {
				'--nr-image-ratio': v.imageRatio,
				'--nr-image-radius': rem(v.imageRadius),
				'--nr-zoom': v.imageZoom ? 1.03 : 1,
				'--nr-card-padding': rem(v.cardTile ? this.at(v.cardPadding) : 0),
				'--nr-columns': this.at(v.columns),
				'--nr-card-radius': rem(v.cardRadius),
				'--nr-title-size': 'var(--heading-size-' + v.titleSize + ')',
				'--nr-lead-title-size': 'var(--heading-size-' + v.leadTitleSize + ')',
				'--nr-gap': rem(this.at(v.gap)),
				'--nr-lead-gap': rem(this.at(v.leadGap)),
				...Object.fromEntries(Object.entries(this.guides || {}).flatMap(([key, rgb]) => [['--nrg-' + key, 'rgba(' + rgb + ', 0.9)'], ['--nrgf-' + key, 'rgba(' + rgb + ', 0.16)']])),
				'--nr-head-image-ratio': v.headImageRatio,
				'--nr-head-image-radius': rem(v.headImageRadius),
				...Object.fromEntries(Object.entries(colors).filter(([, color]) => color).map(([key, color]) => ['--nr-' + names[key], color])),
			};
		},
	},
	watch: {
		// the head's variant: the preview shows it
		'v.headTheme'(theme) {
			if (this.tab === 'head' && theme) this.theme = theme;
		},
		tab(tab) {
			if (tab === 'head' && this.v && this.v.headTheme) this.theme = this.v.headTheme;
		},
		pending: {
			immediate: true,
			handler(count) {
				this.$emit('pending', count);
			},
		},
		type: {
			immediate: true,
			handler(type) {
				this.loadSample();
				// (the page's title: the type, as in the menu)
				this.$emit('title', { text: this.$t('newsroom.' + type), icon: type === 'news' ? 'megaphone' : 'edit' });
			},
		},
	},
	async created() {
		this.take(await this.$api.get('newsroom/pw/settings'));
		try {
			this.preview = await this.$api.get('projectwizard/preview');
		} catch (e) {
			this.preview = null;
		}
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
			// (no colours yet: PHP sends an empty list – an object, so the
			// variants' colours can be set)
			for (const type of Object.keys(values || {})) {
				const colors = values[type].colors;
				if (!colors || Array.isArray(colors)) values[type].colors = {};
			}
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
		// a number row: its value with the unit for the wizard's row, a value
		// of its own only where it differs from the start
		numberDefaults(row) {
			const d = this.defaults[row.key];
			const def = row.responsive ? { default: d.default + row.unit, lg: d.lg + row.unit, xl: d.xl + row.unit } : { value: d + row.unit };
			return { values: { vars: { [row.key]: { ...def, unit: row.unit, step: row.step, min: row.min, max: row.max } } } };
		},
		numberOverrides(row) {
			const v = this.v[row.key];
			const d = this.defaults[row.key];
			if (!row.responsive) return v === d ? {} : { [row.key]: v + row.unit };
			const own = Object.fromEntries(['default', 'lg', 'xl'].filter((bp) => v[bp] !== d[bp]).map((bp) => [bp, v[bp] + row.unit]));
			return Object.keys(own).length ? { [row.key]: own } : {};
		},
		inputNumber(row, overrides) {
			const d = this.defaults[row.key];
			const num = (value, fallback) => {
				const n = parseFloat(value);
				return isNaN(n) ? fallback : n;
			};
			if (!row.responsive) return this.input({ [row.key]: overrides[row.key] !== undefined ? num(overrides[row.key], d) : d });
			const own = overrides[row.key] || {};
			this.input({ [row.key]: Object.fromEntries(['default', 'lg', 'xl'].map((bp) => [bp, own[bp] !== undefined ? num(own[bp], d[bp]) : d[bp]])) });
		},
		// the colours: one value per variant, the start as the blocks' own
		colorDefaults(keys) {
			const start = this.sample.colors || {};
			return { colors: { colors: Object.fromEntries(keys.map((key) => [key, Object.fromEntries(this.themes.map((t) => [t, (start[t] || start.default || {})[key] || '']))])) } };
		},
		// the cards side by side at the preview's device (list, compact: one)
		columnsShown() {
			return this.v.listDisplay === 'cards' ? Math.max(1, this.at(this.v.columns)) : 1;
		},
		// the rows' device (phone, tablet, desktop) by the preview's
		rowDevice() {
			return ['lg', 'xl'].includes(this.device) ? this.device : 'default';
		},
		// a value per device at the preview's device (phone: the first)
		at(value) {
			if (!value || typeof value !== 'object') return value;
			return value[['lg', 'xl'].includes(this.device) ? this.device : 'default'];
		},
		choiceValue(row) {
			if (row.show && !this.v[row.show]) return 'none';
			return row.bool ? String(!!this.v[row.key]) : this.v[row.key];
		},
		inputChoice(row, value) {
			// (a row that also switches a part on and off: "none" switches it off)
			if (row.show) return this.input(value === 'none' ? { [row.show]: false } : { [row.show]: true, [row.key]: value });
			this.input({ [row.key]: row.bool ? value === 'true' : value });
		},
		// the values of a list's flags in their order (for toggleMulti)
		flagOptions(key) {
			return this.sections.flatMap((section) => section.rows).filter((row) => row.flag && row.key === key).map((row) => ({ value: row.value }));
		},
		toggleMulti(row, value) {
			const list = this.v[row.key] || [];
			this.input({ [row.key]: row.options.map((o) => o.value).filter((v) => (v === value ? !list.includes(v) : list.includes(v))) });
		},
		isChanged(row) {
			return [row.key, row.show].filter(Boolean).some((key) => JSON.stringify(this.v[key]) !== JSON.stringify(this.defaults[key]));
		},
		reset(row) {
			this.input(Object.fromEntries([row.key, row.show].filter(Boolean).map((key) => [key, JSON.parse(JSON.stringify(this.defaults[key]))])));
		},
		// a variant's background (its dot), as on the block pages
		variantBackground(theme) {
			const g = (this.preview && this.preview.global) || { defaults: {}, overrides: {} };
			return ((g.overrides.global || {})[theme] || {})['block-background'] || g.defaults.colors?.colors?.['block-background']?.[theme] || '#ffffff';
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
.nr-pw-portal {
	display: contents;
}
/* (the tabs in the title row: on the right, as on the block pages) */
.pw-page-title-row > .pw-portal:has(> .pw-block-view-tabs) {
	display: flex;
	flex-grow: 1;
	justify-content: flex-end;
	min-width: 0;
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
/* (the post's title: as the element Heading, its size by the step) */
.nr-pw-site h1 {
	margin: 0;
	font-family: var(--heading-font-family, inherit);
	font-weight: var(--heading-font-weight, 700);
	font-style: var(--heading-font-style, normal);
	letter-spacing: var(--heading-letter-spacing, normal);
	text-transform: var(--heading-text-transform, none);
	line-height: var(--heading-line-height, 1.1);
}
.nr-pw-site h1[data-heading-size="md"] { font-size: var(--heading-size-md, 1.5rem); }
.nr-pw-site h1[data-heading-size="lg"] { font-size: var(--heading-size-lg, 2rem); }
.nr-pw-site h1[data-heading-size="xl"] { font-size: var(--heading-size-xl, 2.5rem); }
.nr-pw-site h1[data-heading-size="2xl"] { font-size: var(--heading-size-2xl, 3rem); }
.nr-pw-site h1[data-heading-size="3xl"] { font-size: var(--heading-size-3xl, 3.75rem); }
.nr-pw-site [data-newsroom-thumb] img,
.nr-pw-site [data-newsroom-image] img {
	display: block;
}
/* (the preview is narrow: the newest post's picture above its text, as on
   a phone) */
.nr-pw-site [data-display="lead"] [data-newsroom-item] > a {
	grid-template-columns: 1fr;
	gap: 1rem;
}
.nr-pw-site [data-display="lead"] [data-newsroom-thumb] {
	aspect-ratio: 16 / 10;
}
/* the guides (the preview's grid on), as the wizard's cardlets: each
   spacing a band with a line on either side, through the whole list – the
   gaps between the posts (across a row, down a column), below the newest;
   inside a tile the padding's lines through the whole card. The row with
   the cursor: its band tinted, the other guides hidden */
.nr-pw-site[data-guides] [data-newsroom-items] {
	position: relative;
}
/* (the gaps' bands reach half a gap past the outer posts: cut at the list) */
.nr-pw-site[data-guides] [data-newsroom-items]:not([data-display="lead"]) {
	clip-path: inset(0);
}
.nr-pw-site[data-guides] [data-newsroom-item] {
	position: relative;
}
.nr-pw-site[data-guides] [data-gap-above]::before,
.nr-pw-site[data-guides] [data-gap-left]::after {
	content: "";
	position: absolute;
	box-sizing: border-box;
	pointer-events: none;
	z-index: 1;
}
.nr-pw-site[data-guides] [data-gap-above]::before {
	inset-inline: calc(var(--nr-gap) / -2);
	top: calc(-1 * var(--nr-gap));
	height: var(--nr-gap);
	border-block: 1px solid var(--nrg-gap, transparent);
}
.nr-pw-site[data-guides] [data-gap-left]::after {
	inset-block: calc(var(--nr-gap) / -2);
	left: calc(-1 * var(--nr-gap));
	width: var(--nr-gap);
	border-inline: 1px solid var(--nrg-gap, transparent);
}
.nr-pw-site[data-guides] [data-display="lead"]::after {
	content: "";
	position: absolute;
	inset-inline: 0;
	top: 100%;
	height: var(--nr-lead-gap);
	box-sizing: border-box;
	border-block: 1px solid var(--nrg-leadGap, transparent);
	pointer-events: none;
}
.nr-pw-site[data-guides] [data-card="tile"] [data-newsroom-item] > a {
	position: relative;
}
.nr-pw-site[data-guides] [data-card="tile"] [data-newsroom-item] > a::before,
.nr-pw-site[data-guides] [data-card="tile"] [data-newsroom-item] > a::after {
	content: "";
	position: absolute;
	box-sizing: border-box;
	pointer-events: none;
	z-index: 1;
}
.nr-pw-site[data-guides] [data-card="tile"] [data-newsroom-item] > a::before {
	inset: 0 var(--nr-card-padding);
	border-inline: 1px solid var(--nrg-cardPadding, transparent);
}
.nr-pw-site[data-guides] [data-card="tile"] [data-newsroom-item] > a::after {
	inset: var(--nr-card-padding) 0;
	border-block: 1px solid var(--nrg-cardPadding, transparent);
}
/* (a row with the cursor: its band tinted, the others' lines hidden) */
.nr-pw-site[data-hot="gap"] [data-gap-above]::before,
.nr-pw-site[data-hot="gap"] [data-gap-left]::after {
	background: var(--nrgf-gap);
}
.nr-pw-site[data-hot="leadGap"] [data-display="lead"]::after {
	background: var(--nrgf-leadGap);
}
.nr-pw-site[data-hot]:not([data-hot="gap"]) [data-gap-above]::before,
.nr-pw-site[data-hot]:not([data-hot="gap"]) [data-gap-left]::after,
.nr-pw-site[data-hot]:not([data-hot="leadGap"]) [data-display="lead"]::after,
.nr-pw-site[data-hot]:not([data-hot="cardPadding"]) [data-card="tile"] [data-newsroom-item] > a::before,
.nr-pw-site[data-hot]:not([data-hot="cardPadding"]) [data-card="tile"] [data-newsroom-item] > a::after {
	border-color: transparent;
}
/* the sample picture: filling its box (the list's and the head's format) */
.nr-pw-photo {
	display: block;
	width: 100%;
	height: 100%;
	aspect-ratio: auto;
}
[data-newsroom-image] .nr-pw-photo {
	aspect-ratio: var(--nr-head-image-ratio, 21 / 9);
	border-radius: var(--nr-head-image-radius, 0.5rem);
}
/* (no picture: a box in its format) */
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
