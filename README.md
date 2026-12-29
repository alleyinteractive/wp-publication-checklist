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

### Block editor

An icon in the toolbar shows whether the story is ready: a green check, or a red exclamation point while something required is missing. Click it to open the checklist at any time. The same list appears when the author goes to publish.

| Not yet | Ready to go |
| :---: | :---: |
| <img src="docs/images/toolbar-not-ready.png" width="350" alt="The editor toolbar with a red exclamation point icon beside the Publish button"> | <img src="docs/images/toolbar-ready.png" width="350" alt="The editor toolbar with a green check icon beside the Publish button"> |

![The checklist open in its own sidebar, titled "Publication checklist: 2 to fix", with one required item passing and two that need attention.](docs/images/sidebar.png)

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
use Alley\WP\PublicationChecklist\PostSnapshot;

use function Alley\WP\PublicationChecklist\register_checklist_item;

add_action( 'wp_publication_checklist_init', function (): void {
	register_checklist_item(
		id: 'my-plugin/excerpt',
		label: __( 'Has a summary', 'my-plugin' ),
		callback: fn ( PostSnapshot $snapshot ) => '' !== $snapshot->post->post_excerpt,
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
	callback: fn ( PostSnapshot $snapshot ) => 0 !== $snapshot->featuredMedia(),
	required: false,
	postTypes: [ 'post', 'page' ],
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
| Users who can [bypass the checklist](#letting-people-bypass-it) | Not enforced. |
| WP-CLI, cron, and imports | Not enforced. |

### Custom meta boxes

The classic editor shows the checklist on post types that have at least one PHP item. It updates while the author edits the title, content, excerpt, terms, and featured image. Values in custom meta boxes are checked when the post is saved. Publishing takes two steps so that checks see what the author just entered: the post is saved with its meta boxes, then published if it passes. This means `save_post` runs twice when a post is published from the classic editor.

In the block editor, custom meta boxes save after the post is published, so checks see their previously saved values. Register the meta with `show_in_rest` and edit it from a sidebar panel to have it checked live.

### Letting people bypass it

Users with the `bypass_publication_checklist` capability can publish while required items fail. They still see the checklist, with a note that they can publish anyway.

On multisite, super admins have it automatically. On a single site nobody does, including administrators, until you grant it:

```php
// Run once, such as when your plugin is activated. Roles are stored in the database.
get_role( 'administrator' )?->add_cap( 'bypass_publication_checklist' );
```

### Changing when it applies

Use the `wp_publication_checklist_enforce` filter to change when the checklist applies. It covers the block editor too:

```php
// Skip the checklist for posts by the wire service account.
add_filter( 'wp_publication_checklist_enforce', fn ( bool $enforce, WP_Post $post ) => $enforce && 12 !== (int) $post->post_author, 10, 2 );
```

### Changing the wording

Use the `wp_publication_checklist_messages` filter to replace the text that authors see. Return only the messages you want to change. The rest keep their default text and translations.

```php
add_filter( 'wp_publication_checklist_messages', fn ( array $messages ) => [
	...$messages,
	'ready'           => __( 'Good to go!', 'my-plugin' ),
	/* translators: %d: number of required items left */
	'needs_attention' => __( 'Still to do: %d', 'my-plugin' ),
] );
```

| Message | Default |
| --- | --- |
| `title` | Publication checklist |
| `ready` | All set! Nothing is holding this up. |
| `needs_attention` | `%d` required items need attention. |
| `needs_attention_one` | Used instead of `needs_attention` when one item is left. If you replace only `needs_attention`, it's used for every count. |
| `required` | Required |
| `optional` | Optional |
| `blocked` | This post cannot be published until these checklist items pass: `%s` |
| `not_enforced` | You can publish anyway. |
| `not_published` | “`%1$s`” was not published. These checklist items need to pass first: `%2$s` |

Keep the placeholders, and write a literal percent sign as `%%`. To change the text of a check, set its `label` and `description` when you register it.

## Contributing

```sh
composer install && npm install
composer dev   # wp-env and the asset watcher
composer test  # pint, phpcs (security rules only), phpstan, rector, and phpunit
npm run test   # types, eslint, stylelint, and jest
npm run build && npm run test:e2e  # browser tests, which need Docker
```

The browser tests use [Playwright](https://playwright.dev/) and the latest version of WordPress. They run on their own site at `http://localhost:8889`, so your `composer dev` site is left alone. Run `npx playwright install chromium` once first. Arguments go after `--`, such as `npm run test:e2e -- --ui` or `npm run test:e2e -- classic-editor`. The tests for super admins need a network, so they have their own site and command: `npm run test:e2e:multisite`. To move the local site to the newest WordPress release, run `npm run env:test -- start --update`.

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
