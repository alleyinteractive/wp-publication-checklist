# CLAUDE.md

A WordPress plugin that prevents publication while required checklist items fail. See `README.md` for the public API and what is enforced.

## Architecture

- `src/functions.php`: public PHP API. Items live in `Checklist_Registry`.
- `src/class-post-snapshot.php`: the post with unsaved changes applied. Checks must read from it, never from the database.
- `src/features/class-enforce-checklist.php`: server enforcement. `should_check()` is mirrored by `shouldCheck()` in `entries/checklist/checklist.ts`; change them together.
- `src/features/class-rest-endpoint.php`: runs the PHP checks against unsaved edits for the editor.
- `entries/checklist/`: the editor UI, the `wp-publication-checklist` data store, `useChecklistItem()`, and the `editor.preSavePost` gate.

## Rules

- Add behavior through `Feature` classes in `src/features/`, registered in `src/main.php`.
- PHP has to pass `composer test` (phpcs, PHPStan at level max, rector, phpunit). JavaScript has to pass `npm run test`.
- Tests extend `tests/TestCase.php` and use Mantle Testkit.
