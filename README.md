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
| Term IDs (names for terms that don't exist yet) | `$snapshot->terms( 'category' )` |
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

**Items registered only in React are enforced only in the block editor.** The server cannot run them, so Quick Edit and direct REST requests skip them. Register the rule in PHP when it has to hold everywhere. An ID registered in both places has to pass both checks.

## What is enforced

Moving a post to published, scheduled, or private requires the checklist to pass. Scheduled posts are checked on every save, because cron publishes them later without another check. Drafts, pending posts, and posts that are already published can always be saved.

| Save | When a required item fails |
| --- | --- |
| Block editor | The save is stopped and a notice lists the failing items. |
| REST API | A `400` response with the code `publication_checklist_failed`. |
| Quick Edit, bulk edit, classic editor, and other `wp_insert_post()` calls | The changes are saved but the post stays unpublished, and the user sees a notice on the next admin page. |
| WP-CLI, cron, and imports | Not enforced. |

In the classic editor, meta boxes save their values after the post. A check on such a value sees the previously saved one, so authors need to save a draft before publishing.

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
