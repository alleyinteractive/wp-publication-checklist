# WP Publication Checklist

[![Tests](https://github.com/alleyinteractive/wp-publication-checklist/actions/workflows/all-pr-tests.yml/badge.svg)](https://github.com/alleyinteractive/wp-publication-checklist/actions/workflows/all-pr-tests.yml)

**Catch the missing summary before your readers do.**

Every newsroom has a list of things a story needs before it goes live. WP Publication Checklist puts that list inside WordPress, checks it while the author writes, and holds the story until the required items are done.

![The block editor with the publish panel open. The checklist shows one item passing and two that need attention, and the Publish button is disabled.](docs/images/block-editor.png)

## Why teams use it

- **Your standards hold on deadline.** A required item stops the story from being published. An optional one is a nudge, and never gets in the way.
- **Authors always know what's left.** The list updates as they type and says how to fix each item, so nobody has to guess why Publish is gray.
- **The rules are the same everywhere editors work.** The block editor, classic editor, Quick Edit, bulk edit, and REST API all enforce the checks you register in PHP.
- **It stays out of the way.** Drafts always save, and stories that are already live can always be corrected.
- **Developers add a rule in minutes.** A check is a label and a function, in PHP or React.

| Not yet | Ready to go |
| :---: | :---: |
| <img src="docs/images/needs-attention.png" width="280" alt="The checklist with two required items that need attention"> | <img src="docs/images/all-set.png" width="280" alt="The checklist with every required item passing, reading: All set! Nothing is holding this up."> |

## Works wherever you publish

### Classic editor

The same live checklist, in a box beside the story. If something is missing, the work is saved as a draft and a notice says what to fix.

![The classic editor with the Publication checklist box above the Publish box.](docs/images/classic-editor.png)

### Quick Edit

Publishing from the posts list follows the rules too, and the reason appears right in the row.

![Quick Edit showing an error that lists the checklist items that have to pass.](docs/images/quick-edit.png)

## Get started

**1. Install the plugin**

```bash
composer config repositories.wp-publication-checklist vcs https://github.com/alleyinteractive/wp-publication-checklist
composer require alleyinteractive/wp-publication-checklist
```

Or download it from the [releases page](https://github.com/alleyinteractive/wp-publication-checklist/releases). It needs WordPress 7.1 and PHP 8.4 or later.

**2. Add your first check**

The plugin comes without any checks, because every team's list is different. Add this to a plugin or your theme's `functions.php`:

```php
use Alley\WP\WP_Publication_Checklist\Post_Snapshot;

use function Alley\WP\WP_Publication_Checklist\register_checklist_item;

add_action( 'wp_publication_checklist_init', function (): void {
	register_checklist_item(
		id: 'my-plugin/excerpt',
		label: __( 'Has a summary', 'my-plugin' ),
		callback: fn ( Post_Snapshot $snapshot ) => '' !== $snapshot->post->post_excerpt,
		description: __( 'Write one sentence for the homepage.', 'my-plugin' ),
	);
} );
```

**3. Open a post.** The checklist is there, and the post can't be published without a summary.

## For developers

**[Read the guide to registering checks](docs/registering-checks.md)** for every option, testing, and troubleshooting. It has recipes you can paste in:

- [Featured image with alt text](docs/registering-checks.md#featured-image-with-alt-text)
- [A category other than the default](docs/registering-checks.md#a-category-other-than-the-default)
- [Minimum word count](docs/registering-checks.md#minimum-word-count)
- [Every image block has alt text](docs/registering-checks.md#every-image-block-has-alt-text)
- [A meta field](docs/registering-checks.md#a-meta-field)

### Optional items and other post types

Checks are required and apply to posts, unless you say otherwise:

```php
register_checklist_item(
	id: 'my-plugin/featured-image',
	label: __( 'Has a featured image', 'my-plugin' ),
	callback: fn ( Post_Snapshot $snapshot ) => 0 !== $snapshot->featured_media(),
	required: false,
	post_types: [ 'post', 'page' ],
);
```

### Checks in React

Call a hook from any component in the editor, and the item updates as the component renders:

```tsx
const { useChecklistItem } = window.wpPublicationChecklist;

useChecklistItem({
  id: 'my-plugin/headline-length',
  label: 'Headline is 70 characters or fewer',
  passed: title.length <= 70,
});
```

React checks are enforced only while editing a post, because the server can't run them. Use PHP for a rule that has to hold everywhere.

## What is enforced

Moving a post to published, scheduled, or private requires the checklist to pass. Scheduled posts are checked on every save, because cron publishes them later without another check. Drafts, pending posts, and posts that are already published can always be saved.

| Save | When a required item fails |
| --- | --- |
| Block editor | The save is stopped and a notice lists the failing items. |
| REST API | A `400` response with the code `publication_checklist_failed`. |
| Classic editor | The changes are saved but the post stays unpublished, and a notice lists the failing items. Failing React items stop the form from being submitted. |
| Quick Edit | Nothing is saved, and the failing items are listed in the Quick Edit row. |
| Bulk edit, XML-RPC, and other `wp_insert_post()` calls | The changes are saved but the post stays unpublished. In the admin, a notice lists the failing items. |
| `wp_publish_post()` called directly | Not enforced. WordPress has no hook that can stop it. |
| WP-CLI, cron, and imports | Not enforced. |

### Custom meta boxes

The classic editor shows the checklist on post types that have at least one PHP item. It updates while the author edits the title, content, excerpt, terms, and featured image. Values in custom meta boxes are checked when the post is saved. Publishing takes two steps so that checks see what the author just entered: the post is saved with its meta boxes, then published if it passes. This means `save_post` runs twice when a post is published from the classic editor.

In the block editor, custom meta boxes save after the post is published, so checks see their previously saved values. Register the meta with `show_in_rest` and edit it from a sidebar panel to have it checked live.

### Changing when it applies

Use the `wp_publication_checklist_enforce` filter to change when the checklist applies. It covers the block editor too:

```php
// Let administrators publish anyway.
add_filter( 'wp_publication_checklist_enforce', fn ( bool $enforce, WP_Post $post ) => $enforce && ! current_user_can( 'manage_options' ), 10, 2 );
```

## Contributing

```sh
composer install && npm install
composer dev   # wp-env and the asset watcher
composer test  # phpcs, phpstan, rector, and phpunit
npm run test   # types, eslint, stylelint, and jest
```

The plugin is built on [create-wordpress-plugin](https://github.com/alleyinteractive/create-wordpress-plugin) and [alley-scripts](https://github.com/alleyinteractive/alley-scripts). Use `npm run create-entry`, `npm run create-slotfill`, and `npm run scaffold` to add entry points and features.

To release a version, run `npm run release` and merge the result to `develop`. The [release workflow](.github/workflows/built-release.yml) builds the plugin, tags it, and creates the GitHub release. See the [changelog](CHANGELOG.md) for what has changed.

## Credits

Built and maintained by [Alley](https://alley.com). Like what you see? [Come work with us](https://alley.com/careers/). Thanks to [all contributors](https://github.com/alleyinteractive/wp-publication-checklist/graphs/contributors).

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).

---

Contributors: alleyinteractive

Tags: publication checklist, editorial, workflow

Stable tag: 0.1.0

Requires at least: 7.1

Tested up to: 7.2

Requires PHP: 8.4

License: GPL v2 or later
