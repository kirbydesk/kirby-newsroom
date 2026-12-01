<template>
	<!-- the block in the panel: its info bar, the intro as the Project
	     Wizard shows it, then the posts it would show (title, date) -->
	<div class="pwPreview" data-kirbyblock="posts" @dblclick="open">
		<pwBlockinfo :value="$t('newsroom.block.name')" :design="'pwposts'" icon="newsroom" />
		<pw-block-panel-preview type="pwposts" :content="content" />
		<ul v-if="posts.length" class="nr-preview" :data-display="content.display || 'cards'">
			<li v-for="(post, i) in posts" :key="i">
				<img v-if="post.image && showImage" :src="post.image" alt="" />
				<span class="nr-preview-text">
					<small v-if="post.category || post.date">{{ [post.category, post.date].filter(Boolean).join(' · ') }}</small>
					<strong>{{ post.title }}</strong>
				</span>
			</li>
		</ul>
		<p v-else-if="loaded" class="nr-preview-empty">{{ $t('newsroom.empty') }}</p>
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
				selection: c.selection || 'latest',
				limit: c.limit || 3,
				category: c.category || '',
				posts: (c.posts || []).map((p) => p.uuid || p.id || p),
			};
		},
		showImage() {
			const show = this.content.show;
			return !Array.isArray(show) || show.includes('image');
		},
	},
	watch: {
		query: { handler: 'load', deep: true },
	},
	created() {
		this.load();
	},
	methods: {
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
.nr-preview {
	display: grid;
	grid-template-columns: repeat(auto-fill, minmax(10rem, 1fr));
	gap: var(--spacing-3);
	padding: var(--spacing-3);
	margin: 0;
	list-style: none;
}
.nr-preview[data-display="list"],
.nr-preview[data-display="compact"] {
	grid-template-columns: 1fr;
}
.nr-preview li {
	display: grid;
	gap: var(--spacing-2);
	font-size: var(--text-sm);
}
.nr-preview[data-display="list"] li,
.nr-preview[data-display="compact"] li {
	grid-template-columns: 4rem 1fr;
	align-items: center;
}
.nr-preview img {
	width: 100%;
	aspect-ratio: 3 / 2;
	object-fit: cover;
	border-radius: var(--rounded-sm);
}
.nr-preview-text {
	display: grid;
	gap: 2px;
}
.nr-preview small {
	color: var(--color-text-dimmed);
}
.nr-preview-empty {
	padding: var(--spacing-3);
	color: var(--color-text-dimmed);
	font-size: var(--text-sm);
}
</style>
