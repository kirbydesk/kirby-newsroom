<template>
	<!-- the block in the panel: its info bar, the intro as the Project
	     Wizard shows it, then the first posts and what follows them -->
	<div class="pwPreview" data-kirbyblock="postlist" @dblclick="open">
		<pwBlockinfo :value="$t('newsroom.postlist.name')" :design="'pwpostlist'" icon="list-bullet" />
		<pw-block-panel-preview type="pwpostlist" :content="content" />
		<ul v-if="posts.length" class="nr-preview" :data-display="content.display || 'cards'">
			<li v-for="(post, i) in posts" :key="i">
				<img v-if="post.image && showImage" :src="post.image" alt="" />
				<span class="nr-preview-text">
					<small v-if="post.category || post.date">{{ [post.category, post.date].filter(Boolean).join(' · ') }}</small>
					<strong>{{ post.title }}</strong>
				</span>
			</li>
		</ul>
		<p class="nr-preview-empty">{{ posts.length ? '…' : $t('newsroom.empty') }}</p>
	</div>
</template>

<script>
import pwBlockinfo from '@/../../kirby-pagewizard/src/components/blockinfo.vue';

export default {
	components: { pwBlockinfo },
	data() {
		return { posts: [] };
	},
	computed: {
		query() {
			return { source: this.content.source || 'page', page: this.$panel.view.path, selection: 'latest', limit: 6 };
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
		},
	},
};
</script>
