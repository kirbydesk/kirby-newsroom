<template>
	<!-- the block in the panel: its info bar, then the block as the Project
	     Wizard shows it – the intro, below it the posts it would show, as on
	     the website (its markup and CSS, the type's look from Newsroom ›
	     Blog / News) in the project's colours and fonts -->
	<div class="pwPreview" data-kirbyblock="posts" @dblclick="open">
		<pwBlockinfo :value="$t('newsroom.block.name')" :design="'pwposts'" icon="newsroom" />
		<pw-block-panel-preview type="pwposts" :content="content">
			<div class="nr-pw-site" :data-newsroom-type="type" :style="vars">
				<div v-if="posts.length" data-newsroom-items :data-display="display" :data-card="tile ? 'tile' : null">
					<article v-for="(post, i) in posts" :key="i" data-newsroom-item :data-large="display === 'featured' && i === 0 ? '' : null">
						<a href="#" @click.prevent>
							<div v-if="show.includes('image') && display !== 'compact'" data-newsroom-thumb><img v-if="post.image" :src="post.image" alt="" /><span v-else class="nr-pw-noimage"></span></div>
							<div data-newsroom-text>
								<p v-if="post.category && show.includes('category')" data-newsroom-category>{{ post.category }}</p>
								<h3 data-newsroom-title>{{ post.title }}</h3>
								<p v-if="meta(post)" data-newsroom-meta>{{ meta(post) }}</p>
								<p v-if="post.teaser && show.includes('teaser')" data-newsroom-teaser>{{ post.teaser }}</p>
							</div>
						</a>
					</article>
				</div>
				<p v-else-if="loaded" data-newsroom-empty>{{ $t('newsroom.empty') }}</p>
			</div>
		</pw-block-panel-preview>
	</div>
</template>

<script>
import pwBlockinfo from '@/../../kirby-pagewizard/src/components/blockinfo.vue';

export default {
	components: { pwBlockinfo },
	data() {
		return { posts: [], type: 'blog', tile: false, vars: {}, loaded: false };
	},
	computed: {
		query() {
			const c = this.content;
			return {
				source: c.source || 'blog',
				limit: c.limit || 3,
				theme: c.theme || 'default',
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
				const result = await this.$api.get('newsroom/preview', this.query);
				this.posts = result.posts || [];
				this.type = result.type;
				this.tile = result.tile;
				// (the values of the device the Panel's width is: tablet from
				// 1024 px, desktop from 1280 px)
				const device = window.innerWidth >= 1280 ? 'xl' : window.innerWidth >= 1024 ? 'lg' : null;
				this.vars = { ...(result.vars || {}), ...((device && (result.devices || {})[device]) || {}) };
			} catch (e) {
				this.posts = [];
			}
			this.loaded = true;
		},
	},
};
</script>
