<template>
	<!-- the block in the panel: its info bar, then the block as the Project
	     Wizard shows it – the intro, below it the posts it would show, in
	     the project's colours and fonts -->
	<div class="pwPreview" data-kirbyblock="posts" @dblclick="open">
		<pwBlockinfo :value="$t('newsroom.block.name')" :design="'pwposts'" icon="newsroom" />
		<pw-block-panel-preview type="pwposts" :content="content">
			<ul v-if="posts.length" class="nr-preview" :data-display="display">
				<li v-for="(post, i) in posts" :key="i" :data-large="display === 'featured' && i === 0 ? '' : null">
					<img v-if="post.image && show.includes('image') && display !== 'compact'" :src="post.image" alt="" />
					<span class="nr-preview-text">
						<small v-if="post.category && show.includes('category') && display !== 'compact'" class="nr-preview-category">{{ post.category }}</small>
						<strong>{{ post.title }}</strong>
						<small v-if="meta(post)" class="nr-preview-meta">{{ meta(post) }}</small>
						<span v-if="post.teaser && show.includes('teaser') && display !== 'compact'" class="nr-preview-teaser">{{ post.teaser }}</span>
					</span>
				</li>
			</ul>
			<p v-else-if="loaded" class="nr-preview-empty">{{ $t('newsroom.empty') }}</p>
		</pw-block-panel-preview>
	</div>
</template>

<script>
import pwBlockinfo from '@/../../kirby-pagewizard/src/components/blockinfo.vue';

export default {
	components: { pwBlockinfo },
	data() {
		return { posts: [], loaded: false };
	},
	computed: {
		query() {
			const c = this.content;
			return {
				source: c.source || 'blog',
				limit: c.limit || 3,
				// (the field of the source; older blocks: the one field, "type:id")
				category: c['category' + (c.source || 'blog')] || ((c.category || '').startsWith((c.source || 'blog') + ':') ? c.category : ''),
			};
		},
		// what each post shows (Stil › Zeigen; none chosen: the start – as
		// block.php)
		show() {
			const show = this.content.show;
			return Array.isArray(show) && show.length ? show : ['image', 'date', 'category', 'teaser'];
		},
		display() {
			return this.content.display || 'cards';
		},
	},
	watch: {
		query: { handler: 'load', deep: true },
	},
	created() {
		this.load();
	},
	methods: {
		meta(post) {
			return [this.show.includes('date') ? post.date : null, this.show.includes('author') ? post.author : null].filter(Boolean).join(' · ');
		},
		async load() {
			try {
				this.posts = await this.$api.get('newsroom/preview', this.query);
			} catch (e) {
				this.posts = [];
			}
			this.loaded = true;
		},
	},
};
</script>

<style>
/* the posts in the block's preview – as on the website (styles.css), in
   the project's colours and fonts (variables of the Project Wizard's
   preview) */
.nr-preview {
	display: grid;
	grid-template-columns: repeat(auto-fill, minmax(min(100%, 14rem), 1fr));
	gap: 1.5rem;
	margin: 0;
	padding: 0;
	list-style: none;
	color: var(--pw-text, inherit);
}
.nr-preview li {
	display: grid;
	align-content: start;
	gap: 0.75rem;
	min-width: 0;
}
.nr-preview img {
	width: 100%;
	aspect-ratio: 3 / 2;
	object-fit: cover;
	border-radius: 0.5rem;
}
.nr-preview-text {
	display: grid;
	gap: 0.3rem;
	min-width: 0;
}
.nr-preview strong {
	font-family: var(--pw-heading-font, inherit);
	font-weight: var(--pw-heading-weight, 600);
	font-size: 1.15em;
	line-height: 1.25;
	color: var(--pw-heading, inherit);
}
.nr-preview-category {
	font-size: 0.7em;
	font-weight: 600;
	letter-spacing: 0.08em;
	text-transform: uppercase;
	color: var(--pw-tagline, inherit);
}
.nr-preview-meta {
	font-size: 0.8em;
	opacity: 0.75;
}
.nr-preview-teaser {
	font-size: 0.9em;
}
/* list: image beside the text */
.nr-preview[data-display="list"] {
	grid-template-columns: 1fr;
}
.nr-preview[data-display="list"] li {
	grid-template-columns: clamp(6rem, 30%, 12rem) minmax(0, 1fr);
}
.nr-preview[data-display="list"] li > .nr-preview-text:only-child {
	grid-column: 1 / -1;
}
/* one large (the first), the others small beside it */
.nr-preview[data-display="featured"] {
	grid-template-columns: 1.4fr 1fr;
}
.nr-preview[data-display="featured"] li[data-large] {
	grid-row: span 3;
}
.nr-preview[data-display="featured"] li:not([data-large]) {
	grid-template-columns: minmax(4rem, 7rem) minmax(0, 1fr);
}
.nr-preview[data-display="featured"] li:not([data-large]) img {
	aspect-ratio: 1;
}
.nr-preview[data-display="featured"] li[data-large] strong {
	font-size: 1.5em;
}
/* compact: title and date in a row */
.nr-preview[data-display="compact"] {
	grid-template-columns: 1fr;
	gap: 0;
}
.nr-preview[data-display="compact"] li {
	padding-block: 0.6rem;
	border-top: 1px solid color-mix(in srgb, currentColor 15%, transparent);
}
.nr-preview[data-display="compact"] .nr-preview-text {
	grid-template-columns: minmax(0, 1fr) auto;
	align-items: baseline;
	gap: 1rem;
}
.nr-preview[data-display="compact"] strong {
	font-size: 1em;
}
.nr-preview-empty {
	margin: 0;
	opacity: 0.7;
}
</style>
