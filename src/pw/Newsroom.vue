<template>
	<!-- Project Wizard › Newsroom: per type (blog, news) whether it is on,
	     its name, posts per page, paging, the date's format, the date in the
	     address, the post's head. Saved with the wizard's save button above:
	     it calls save() and discard(), asks askLeave() before another page
	     and shows the count sent with "pending". -->
	<div class="nr-pw">
		<p v-if="!values" class="nr-pw-note">…</p>
		<div v-else class="nr-pw-types">
			<section v-for="type in shown" :key="type" class="nr-pw-type">
				<h2>{{ $t('newsroom.' + type) }}</h2>
				<k-form :fields="fields(type)" :value="values[type]" @input="values = { ...values, [type]: { ...values[type], ...$event } }" />
			</section>
		</div>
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
			values: null,
			saved: 'null',
		};
	},
	computed: {
		// the type chosen in the menu (blog, news); without one both
		shown() {
			return this.types.includes(this.view) ? [this.view] : this.types;
		},
		pending() {
			return this.values && JSON.stringify(this.values) !== this.saved ? 1 : 0;
		},
	},
	watch: {
		pending: {
			immediate: true,
			handler(count) {
				this.$emit('pending', count);
			},
		},
	},
	async created() {
		this.take(await this.$api.get('newsroom/pw/settings'));
	},
	mounted() {
		this._unload = (e) => {
			if (this.pending) e.preventDefault();
		};
		window.addEventListener('beforeunload', this._unload);
	},
	beforeDestroy() {
		window.removeEventListener('beforeunload', this._unload);
		this.$emit('pending', 0);
	},
	methods: {
		take(values) {
			this.values = values;
			this.saved = JSON.stringify(values);
		},
		fields(type) {
			const t = (key) => this.$t('newsroom.pw.' + key);
			const options = (key, list) => list.map((value) => ({ value, text: t(key + '.' + value) }));
			return {
				enabled: { type: 'toggle', label: t('enabled'), help: t('enabled.help'), width: '1/2' },
				label: { type: 'text', label: t('label'), help: t('label.help'), placeholder: this.$t('newsroom.' + type), width: '1/2', disabled: !this.values[type].enabled },
				perPage: { type: 'number', label: t('perPage'), min: 1, max: 60, width: '1/2', disabled: !this.values[type].enabled },
				paging: { type: 'toggles', label: t('paging'), options: options('paging', ['pages', 'more']), width: '1/2', disabled: !this.values[type].enabled },
				dateFormat: { type: 'toggles', label: t('dateFormat'), options: options('dateFormat', ['long', 'short', 'relative']), disabled: !this.values[type].enabled },
				slugDate: { type: 'toggles', label: t('slugDate'), help: t('slugDate.help'), options: options('slugDate', ['none', 'year', 'month']), disabled: !this.values[type].enabled },
				showCategory: { type: 'toggle', label: t('head'), text: t('showCategory'), width: '1/2', disabled: !this.values[type].enabled },
				showAuthor: { type: 'toggle', label: ' ', text: t('showAuthor'), width: '1/2', disabled: !this.values[type].enabled },
			};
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
	container-type: inline-size;
}
.nr-pw-types {
	display: grid;
	grid-template-columns: repeat(auto-fit, minmax(min(100%, 24rem), 1fr));
	max-width: 50rem;
	gap: var(--spacing-6);
}
.nr-pw-type {
	background: var(--color-white);
	border-radius: var(--rounded-lg);
	box-shadow: var(--shadow);
	padding: var(--spacing-6);
}
.nr-pw-type h2 {
	font-size: var(--text-lg);
	font-weight: var(--font-semi);
	margin-bottom: var(--spacing-4);
}
.nr-pw-note {
	color: var(--color-text-dimmed);
}
</style>
