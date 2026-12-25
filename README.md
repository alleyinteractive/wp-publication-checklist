# WP Publication Checklist

Contributors: alleyinteractive

Tags: alleyinteractive, publication checklist, editorial, workflow

Stable tag: 0.1.0

Requires at least: 7.1

Tested up to: 7.2

Requires PHP: 8.4

License: GPL v2 or later

A publication checklist with required and optional items. A post cannot be published while a required item fails. Optional items are shown to the author but never prevent publication.

## Installation

```bash
composer require alleyinteractive/wp-publication-checklist
```

The plugin has no items of its own. Register them in PHP, in React, or both.

## Registering items in PHP

Items registered in PHP run live in the editor and are enforced on the server.

```php
use Alley\WP\WP_Publication_Checklist\Post_Snapshot;

use function Alley\WP\WP_Publication_Checklist\register_checklist_item;

add_action( 'init', function (): void {
	register_checklist_item(
		id: 'my-plugin/featured-image',
		label: __( 'Has a featured image', 'my-plugin' ),
		callback: fn ( Post_Snapshot $snapshot ) => 0 !== $snapshot->featured_media(),
	);

	register_checklist_item(
		id: 'my-plugin/source',
		label: __( 'Credits a source', 'my-plugin' ),
		callback: fn ( Post_Snapshot $snapshot ) => $snapshot->meta( 'source' )
			? true
			: new WP_Error( 'missing_source', __( 'Add a source in the sidebar.', 'my-plugin' ) ),
		description: __( 'Where the story came from.', 'my-plugin' ),
		required: false,
		post_types: [ 'post', 'article' ],
	);
} );
```

An item passes when its callback returns `true`. Return a `WP_Error` to tell the author why it failed. Items are required, and apply to the `post` post type, unless you say otherwise.

Checks run before the post is saved, so read from the snapshot rather than the database:

| Read | With |
| --- | --- |
| Title, content, status, and other post fields | `$snapshot->post` |
| Meta | `$snapshot->meta( 'key' )` |
| Term IDs, or names for terms that don't exist yet | `$snapshot->terms( 'category' )` |
| Featured image ID | `$snapshot->featured_media()` |

Checks run repeatedly while the author types, so avoid slow work such as remote requests.

## Registering items in React

Call `useChecklistItem()` from a component. The item exists for as long as the component is mounted. Add `wp-publication-checklist` to your script's dependencies.

```tsx
import { useSelect } from '@wordpress/data';
import { store as editorStore } from '@wordpress/editor';
import { registerPlugin } from '@wordpress/plugins';

const { useChecklistItem } = window.wpPublicationChecklist;

function HeadlineLength() {
  const title = useSelect((select) => select(editorStore).getEditedPostAttribute('title') ?? '', []);

  useChecklistItem({
    id: 'my-plugin/headline-length',
    label: 'Headline is under 70 characters',
    passed: title.length < 70,
    message: `The headline is ${title.length} characters long.`,
    required: true,
    postTypes: ['post'],
  });

  return null;
}

registerPlugin('my-plugin-headline-length', { render: HeadlineLength });
```

`useChecklistItem()` also works in the classic editor. Load your script on that screen, read the values from the form instead of `core/editor`, and render the component with `createRoot()`.

**Items registered only in React are enforced only while editing a post.** The server cannot run them, so Quick Edit, bulk edit, and direct REST requests skip them. Register the rule in PHP when it has to hold everywhere. An ID registered in both places has to pass both checks.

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

### Classic editor

Post types that have at least one PHP item get a Publication checklist box. It updates while the author edits the title, content, excerpt, terms, and featured image.

Values in custom meta boxes are checked when the post is saved. Publishing takes two steps so that checks see what the author just entered: the post is saved with its meta boxes, then published if it passes. This means `save_post` runs twice when a post is published from the classic editor.

In the block editor, custom meta boxes save after the post is published, so checks see their previously saved values. Register the meta with `show_in_rest` and edit it from a sidebar panel to have it checked live.

Use the `wp_publication_checklist_enforce` filter to change when the checklist applies. It covers the block editor too:

```php
// Let administrators publish anyway.
add_filter( 'wp_publication_checklist_enforce', fn ( bool $enforce, WP_Post $post ) => $enforce && ! current_user_can( 'manage_options' ), 10, 2 );
```

## Development

```sh
composer install && npm install
composer dev   # wp-env and the asset watcher
composer test  # phpcs, phpstan, rector, and phpunit
npm run test   # types, eslint, stylelint, and jest
```

The plugin is built on [create-wordpress-plugin](https://github.com/alleyinteractive/create-wordpress-plugin) and [alley-scripts](https://github.com/alleyinteractive/alley-scripts). Use `npm run create-entry`, `npm run create-slotfill`, and `npm run scaffold` to add entry points and features.

## Releasing the Plugin

The plugin uses
[action-release](https://github.com/alleyinteractive/action-release) via a
[built release workflow](./.github/workflows/built-release.yml) to compile and
tag releases. Whenever a new version is detected in the root plugin's headers in
the `plugin.php` file or in the `composer.json` file, the workflow will
automatically build the plugin and tag it with a new version. The built tag will
contain all the required front-end assets the plugin may require. This works
well for publishing to WordPress.org or for submodule-ing.

When you are ready to release a new version of the plugin, you can run
`npm run release`/`composer release` to start the process of setting up a new
release. If you want to do this manually you can follow these steps:

1. Change the `Version` in the `plugin.php` file to a new higher-level version.

	```diff
	- * Version: 0.1.0
	+ * Version: 0.2.0
	```

	**✨ `npm run release` will do this for you automatically.**

2. Commit your changes and push to the repository.
3. Check the actions tab in the repository to see the progress of the release.
   The action will automatically create a new tag and release for the plugin.
   You are done!

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Credits

This project is actively maintained by [Alley
Interactive](https://github.com/alleyinteractive). Like what you see? [Come work
with us](https://alley.com/careers/).

- [All Contributors](../../contributors)

## License

The GNU General Public License (GPL) license. Please see [License File](LICENSE) for more information.
