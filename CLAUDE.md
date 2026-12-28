# CLAUDE.md

A WordPress plugin that prevents publication while required checklist items fail. See `README.md` for the public API and what is enforced.

## Architecture

- `src/functions.php`: public PHP API. Items live in `Checklist_Registry`.
- `src/class-post-snapshot.php`: the post with unsaved changes applied. Checks must read from it, never from the database.
- `src/class-messages.php`: text replaced with the `wp_publication_checklist_messages` filter. `entries/checklist/messages.ts` reads the same replacements.
- `src/features/class-enforce-checklist.php`: server enforcement. `should_check()` is mirrored by `shouldCheck()` in `entries/checklist/checklist.ts`; change them together.
- `src/features/class-rest-endpoint.php`: runs the PHP checks against unsaved edits for the editor.
- `src/features/class-classic-editor.php`: the classic editor meta box.
- `entries/checklist/`: shared UI, the `wp-publication-checklist` data store, and `useChecklistItem()`. Exposed as `window.wpPublicationChecklist`; the other entries import it through `api.ts` so there is one store per page.
- `entries/block-editor/`: plugin sidebar with a status icon, pre-publish panel, and the `editor.preSavePost` gate.
- `entries/classic-editor/`: reads the form, updates the meta box, and blocks the Publish button for React items.

Built from `create-wordpress-plugin`. Entries are compiled by `alley-build` and loaded from their `index.php` by `Load_Entries`. Scaffold with `npm run create-entry` and `npm run scaffold`.

## Rules

- Add behavior through `Feature` classes in `src/features/`, registered in `src/main.php`.
- PHP has to pass `composer test` (phpcs, PHPStan at level max, rector, phpunit). JavaScript has to pass `npm run test`.
- Tests extend `tests/TestCase.php` and use Mantle Testkit.
