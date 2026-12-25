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

The plugin has no checks of its own. You register the ones your newsroom needs.

## Registering a check

```php
use Alley\WP\WP_Publication_Checklist\Post_Snapshot;

use function Alley\WP\WP_Publication_Checklist\register_checklist_item;

add_action( 'wp_publication_checklist_init', function (): void {
	register_checklist_item(
		id: 'my-plugin/featured-image',
		label: __( 'Has a featured image', 'my-plugin' ),
		callback: fn ( Post_Snapshot $snapshot ) => 0 !== $snapshot->featured_media(),
	);
} );
```

That's all it takes. The check runs live in the editor, and posts without a featured image can't be published. Pass `required: false` to warn without blocking, and `post_types` to cover more than posts.

You can also register checks in React, from any component in the editor:

```tsx
const { useChecklistItem } = window.wpPublicationChecklist;

useChecklistItem({
  id: 'my-plugin/headline-length',
  label: 'Headline is 70 characters or fewer',
  passed: title.length <= 70,
});
```

React checks are enforced only while editing a post, because the server can't run them. Use PHP for a rule that has to hold everywhere.

**[Read the full guide](docs/registering-checks.md)** for every option, copy-and-paste recipes, loading your script, testing, and troubleshooting.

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

### Changing when it applies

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
