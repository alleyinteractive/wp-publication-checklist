# Registering your own checks

A check is a label and a function that says whether the post passes. This guide takes you from a first check to ones that use meta, blocks, and React.

- [Your first check](#your-first-check)
- [PHP or React?](#php-or-react)
- [Options](#options)
- [Reading the post](#reading-the-post)
- [Helping the author fix it](#helping-the-author-fix-it)
- [Recipes](#recipes)
- [React checks](#react-checks)
- [Changing and removing checks](#changing-and-removing-checks)
- [Testing a check](#testing-a-check)
- [Troubleshooting](#troubleshooting)

## Your first check

Save this as `wp-content/mu-plugins/my-checks.php`, then open a post:

```php
<?php
use Alley\WP\Publication_Checklist\Post_Snapshot;

use function Alley\WP\Publication_Checklist\register_checklist_item;

add_action( 'wp_publication_checklist_init', function (): void {
	register_checklist_item(
		id: 'my-plugin/excerpt',
		label: __( 'Has an excerpt', 'my-plugin' ),
		callback: fn ( Post_Snapshot $snapshot ) => '' !== $snapshot->post->post_excerpt,
	);
} );
```

The checklist now appears in the editor. Publishing is blocked until the post has an excerpt, in the block editor, the classic editor, Quick Edit, and the REST API.

Always register on `wp_publication_checklist_init`. It only fires while the plugin is active, so your code is safe to leave in place if the plugin is turned off.

## PHP or React?

| | PHP | React |
| --- | --- | --- |
| Enforced everywhere | Yes | Only while editing a post |
| Updates as the author types | Yes, after a short pause | Yes, instantly |
| Can read editor state, such as the selected block | No | Yes |

**Start with PHP.** Use React for instant feedback, or for something only the browser knows. You can also use both: register the same ID in PHP and React, and the post has to pass both.

## Options

| Argument | Default | |
| --- | --- | --- |
| `id` | | Unique ID. Prefix it with your plugin's name. |
| `label` | | What a passing post has, such as "Has a featured image". |
| `callback` | | Receives a `Post_Snapshot`. Returns `true` to pass, and `false` or a `WP_Error` to fail. |
| `description` | `''` | Help text, shown while the item is not passing. |
| `required` | `true` | Whether a failure prevents publication. Optional items only warn. |
| `post_types` | `[ 'post' ]` | Post types the item applies to. |

Only `true` passes. A callback that returns something else, such as `1` or a string, fails.

## Reading the post

Checks run **before** the post is saved. `get_post_meta()`, `has_post_thumbnail()`, and `get_the_terms()` would return the old values, so read from the snapshot:

| To read | Use |
| --- | --- |
| Title, content, excerpt, and other post fields | `$snapshot->post->post_title` |
| Meta | `$snapshot->meta( 'my_key' )` |
| Terms | `$snapshot->terms( 'category' )` |
| Featured image ID, or `0` | `$snapshot->featured_media()` |

`terms()` returns term IDs. A term the author typed that doesn't exist yet is returned as its name.

In the block editor, unsaved meta is only visible if the key is registered with `show_in_rest`.

Checks run often while the author types. Keep them fast, and don't make remote requests in them.

## Helping the author fix it

Return a `WP_Error` to say what is wrong. Its message replaces the description until the item passes:

```php
callback: function ( Post_Snapshot $snapshot ) {
	$length = mb_strlen( $snapshot->post->post_title );

	return $length <= 70 ? true : new WP_Error(
		'title_too_long',
		sprintf( __( 'Cut %d characters from the headline.', 'my-plugin' ), $length - 70 ),
	);
},
```

A few things that make a checklist pleasant to use:

- Word labels as the finished state: "Has a featured image", not "Add a featured image".
- Say how to fix a failure, not only that it failed: "Cut 12 characters from the headline."
- Keep required items to what you would hold a story for. Make the rest optional.

## Recipes

Put these inside your `wp_publication_checklist_init` callback, with the `use` lines from [your first check](#your-first-check).

### Featured image with alt text

```php
register_checklist_item(
	id: 'my-plugin/featured-image',
	label: __( 'Has a featured image with alt text', 'my-plugin' ),
	callback: function ( Post_Snapshot $snapshot ) {
		$image = $snapshot->featured_media();

		if ( 0 === $image ) {
			return new WP_Error( 'no_image', __( 'Choose a featured image.', 'my-plugin' ) );
		}

		return '' !== (string) get_post_meta( $image, '_wp_attachment_image_alt', true )
			? true
			: new WP_Error( 'no_alt', __( 'Add alt text to the image in the media library.', 'my-plugin' ) );
	},
);
```

### A category other than the default

```php
register_checklist_item(
	id: 'my-plugin/category',
	label: __( 'Has a category', 'my-plugin' ),
	callback: fn ( Post_Snapshot $snapshot ) => [] !== array_diff(
		$snapshot->terms( 'category' ),
		[ (int) get_option( 'default_category' ) ],
	),
	description: __( 'Choose something other than the default category.', 'my-plugin' ),
);
```

### Minimum word count

```php
register_checklist_item(
	id: 'my-plugin/word-count',
	label: __( 'Is at least 150 words', 'my-plugin' ),
	callback: function ( Post_Snapshot $snapshot ) {
		$words = str_word_count( wp_strip_all_tags( $snapshot->post->post_content ) );

		return $words >= 150 ? true : new WP_Error(
			'too_short',
			sprintf( __( '%d words so far.', 'my-plugin' ), $words ),
		);
	},
	required: false,
);
```

### Every image block has alt text

```php
register_checklist_item(
	id: 'my-plugin/image-alt',
	label: __( 'Images have alt text', 'my-plugin' ),
	callback: function ( Post_Snapshot $snapshot ) {
		$tags    = new WP_HTML_Tag_Processor( $snapshot->post->post_content );
		$missing = 0;

		while ( $tags->next_tag( 'img' ) ) {
			$alt      = $tags->get_attribute( 'alt' );
			$missing += is_string( $alt ) && '' !== trim( $alt ) ? 0 : 1;
		}

		return 0 === $missing ? true : new WP_Error(
			'missing_alt',
			sprintf( _n( '%d image needs alt text.', '%d images need alt text.', $missing, 'my-plugin' ), $missing ),
		);
	},
);
```

### A meta field

```php
register_post_meta( 'post', 'source', [
	'type'         => 'string',
	'single'       => true,
	'show_in_rest' => true,
] );

register_checklist_item(
	id: 'my-plugin/source',
	label: __( 'Credits a source', 'my-plugin' ),
	callback: fn ( Post_Snapshot $snapshot ) => '' !== $snapshot->meta( 'source' ),
	description: __( 'Say where the story came from.', 'my-plugin' ),
);
```

## React checks

Call `useChecklistItem()` from a component. It takes the result rather than a callback, so any hook can feed it, and the item updates when the component renders.

```tsx
import { useSelect } from '@wordpress/data';
import { store as editorStore } from '@wordpress/editor';
import { registerPlugin } from '@wordpress/plugins';
import { __, sprintf } from '@wordpress/i18n';

const { useChecklistItem } = window.wpPublicationChecklist;
const LIMIT = 70;

function HeadlineLength() {
  const title = useSelect((select) => select(editorStore).getEditedPostAttribute('title') ?? '', []);

  useChecklistItem({
    id: 'my-plugin/headline-length',
    label: __('Headline is 70 characters or fewer', 'my-plugin'),
    passed: title.length <= LIMIT,
    message: sprintf(__('Cut %d characters from the headline.', 'my-plugin'), title.length - LIMIT),
  });

  return null;
}

registerPlugin('my-plugin-headline-length', { render: HeadlineLength });
```

| Option | Default | |
| --- | --- | --- |
| `id` | | Unique ID. |
| `label` | | What a passing post has. |
| `passed` | | Whether the post passes now. |
| `message` | `''` | Reason for a failure. |
| `description` | `''` | Help text, shown while the item is not passing and there is no `message`. |
| `required` | `true` | Whether a failure prevents publication. |
| `postTypes` | `['post']` | Post types the item applies to. |

The item is removed when the component unmounts.

### Loading your script

Make `wp-publication-checklist` a dependency, so that `window.wpPublicationChecklist` exists when your script runs:

```php
add_action( 'enqueue_block_editor_assets', function (): void {
	$asset = require __DIR__ . '/build/index.asset.php';

	wp_enqueue_script(
		'my-plugin-checks',
		plugins_url( 'build/index.js', __FILE__ ),
		[ ...$asset['dependencies'], 'wp-publication-checklist' ],
		$asset['version'],
		true
	);
} );
```

### TypeScript

Declare the global once in your project:

```ts
declare global {
  interface Window {
    wpPublicationChecklist: {
      useChecklistItem: (item: {
        id: string;
        label: string;
        passed: boolean;
        message?: string;
        description?: string;
        required?: boolean;
        postTypes?: string[];
      }) => void;
    };
  }
}

export {};
```

### In the classic editor

The hook works there too, on post types that have at least one PHP check. Enqueue the script on `admin_enqueue_scripts`, read the value from the form, and render the component yourself:

```tsx
import domReady from '@wordpress/dom-ready';
import { createRoot, useEffect, useState } from '@wordpress/element';

const { useChecklistItem } = window.wpPublicationChecklist;

function HeadlineLength({ input }: { input: HTMLInputElement }) {
  const [title, setTitle] = useState(input.value);

  useEffect(() => {
    const update = () => setTitle(input.value);
    input.addEventListener('input', update);
    return () => input.removeEventListener('input', update);
  }, [input]);

  useChecklistItem({
    id: 'my-plugin/headline-length',
    label: 'Headline is 70 characters or fewer',
    passed: title.length <= 70,
  });

  return null;
}

domReady(() => {
  const input = document.querySelector<HTMLInputElement>('#title');

  if (input) {
    createRoot(document.createElement('div')).render(<HeadlineLength input={input} />);
  }
});
```

## Changing and removing checks

Registering an ID again replaces the earlier check. To remove one that another plugin added, run after it:

```php
use function Alley\WP\Publication_Checklist\unregister_checklist_item;

add_action( 'wp_publication_checklist_init', fn () => unregister_checklist_item( 'my-plugin/excerpt' ), 20 );
```

To let some people publish anyway, give them the [`bypass_publication_checklist` capability](../README.md#letting-people-bypass-it). The checklist still shows, but doesn't block. To change the text that authors see, see [Changing the wording](../README.md#changing-the-wording).

## Testing a check

Build a snapshot from the values you want to test and pass it to your callback. Nothing has to be saved:

```php
$snapshot = new Post_Snapshot(
	post: new WP_Post( (object) [ 'ID' => 0, 'post_type' => 'post', 'post_title' => 'Hello' ] ),
	meta: [ 'source' => 'AP' ],
	terms: [ 'category' => [ 5 ] ],
	featured_media: 12,
);
```

To test that publishing is blocked, publish through the REST API and expect a `400` response with the code `publication_checklist_failed`.

## Troubleshooting

| Problem | Likely cause |
| --- | --- |
| "Call to undefined function" error | The check is registered outside `wp_publication_checklist_init`, and the plugin is inactive. |
| The checklist doesn't appear | No item applies to this post type. Items default to `post` only. |
| A PHP check always fails in the block editor | The meta isn't registered with `show_in_rest`, or the callback returns something other than `true`. |
| A check only updates after saving | It reads the database instead of the snapshot. In the classic editor, values in custom meta boxes are always checked on save. |
| `wpPublicationChecklist` is undefined | Your script is missing the `wp-publication-checklist` dependency. |
| A failing post was still published | The check is only in React, the user can bypass the checklist, or the post was published by WP-CLI, cron, or an import. See [What is enforced](../README.md#what-is-enforced). |
