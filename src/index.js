// (the preview of a type's look in the Project Wizard: the website's CSS)
import './css/styles.css';
import pwposts from './blocks/Posts.vue';
import Newsroom from './pw/Newsroom.vue';
import compat from './compat.js';

panel.plugin('kirbydesk/kirby-newsroom', {
  // Vue 2's $set/$delete and hooks on Vue 3 (Kirby 6)
  use: [compat],
	blocks: {
		// the block: some posts on any page, or all of them with filter and paging
		pwposts,
	},
	components: {
		// the area "Newsroom" in the Project Wizard
		'k-newsroom-pw': Newsroom,
	},
	icons: {
		newsroom: '<path d="M16 20V4H4V19C4 19.5523 4.44772 20 5 20H16ZM19 22H5C3.34315 22 2 20.6569 2 19V3C2 2.44772 2.44772 2 3 2H17C17.5523 2 18 2.44772 18 3V10H22V19C22 20.6569 20.6569 22 19 22ZM18 12V19C18 19.5523 18.4477 20 19 20C19.5523 20 20 19.5523 20 19V12H18ZM6 6H12V12H6V6ZM8 8V10H10V8H8ZM6 13H14V15H6V13ZM6 16H14V18H6V16Z"/>',
	},
});
