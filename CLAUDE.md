# CLAUDE.md

A WordPress plugin that prevents publication while required checklist items fail. See `README.md` for the public API and what is enforced.

## Architecture

- `src/functions.php`: public PHP API. Items live in `ChecklistRegistry`.
- `src/PostSnapshot.php`: the post with unsaved changes applied. Checks must read from it, never from the database.
- `src/Messages.php`: text replaced with the `wp_publication_checklist_messages` filter. `entries/checklist/messages.ts` reads the same replacements.
- `src/Features/EnforceChecklist.php`: server enforcement. `shouldCheck()` is mirrored by `shouldCheck()` in `entries/checklist/checklist.ts`; change them together.
- `src/Features/RestEndpoint.php`: runs the PHP checks against unsaved edits for the editor.
- `src/Features/ClassicEditor.php`: the classic editor meta box.
- `entries/checklist/`: shared UI, the `wp-publication-checklist` data store, and `useChecklistItem()`. Exposed as `window.wpPublicationChecklist`; the other entries import it through `api.ts` so there is one store per page.
- `entries/block-editor/`: plugin sidebar with a status icon, pre-publish panel, and the `editor.preSavePost` gate.
- `entries/classic-editor/`: reads the form, updates the meta box, and blocks the Publish button for React items.

Built from `create-wordpress-plugin`. Entries are compiled by `alley-build` and loaded from their `index.php` by `LoadEntries`. Scaffold with `npm run create-entry` and `npm run scaffold`.

## Rules

- Add behavior through `Feature` classes in `src/Features/`, registered in `src/main.php`.
- PHP is PSR-4 with CamelCase classes and camelCase methods and variables. Only global functions, hooks, and test methods use snake_case. Pint formats it, and PHPCS only runs security rules.
- PHP has to pass `composer test` (pint, phpcs, PHPStan at level max, rector, phpunit). JavaScript has to pass `npm run test`.
- PHP tests extend `tests/TestCase.php` and use Mantle Testkit.
- Browser tests are in `tests/e2e/specs/` and run with `npm run test:e2e` after `npm run build`. Use the fixtures from `@wordpress/e2e-test-utils-playwright`. Register checks for them in a plugin in `tests/e2e/plugins/`, and turn it on with `usePlugins()`.
