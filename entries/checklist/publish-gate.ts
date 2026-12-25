import { dispatch, select } from '@wordpress/data';
import { store as editorStore } from '@wordpress/editor';
import { addFilter } from '@wordpress/hooks';
import { __, sprintf } from '@wordpress/i18n';
import { store as noticesStore } from '@wordpress/notices';

import { getBlockingItems, shouldCheck } from './checklist';
import { fetchServerChecklist } from './server-checklist';
import { store } from './store';

const NOTICE_ID = 'wp-publication-checklist';

interface PostEdits {
  status?: string;
}

interface SaveOptions {
  isAutosave?: boolean;
  isPreview?: boolean;
}

/**
 * Stop the save and explain why.
 */
function block(currentStatus: string, message: string): never {
  // The editor sets the new status before saving. If it stays, the next draft save publishes.
  dispatch(editorStore).editPost({ status: currentStatus }, { undoIgnore: true });
  dispatch(noticesStore).createErrorNotice(message, { id: NOTICE_ID });
  throw new Error(message);
}

export default async function gatePublish<T extends PostEdits>(
  edits: T,
  options: SaveOptions = {},
): Promise<T> {
  const currentStatus = select(editorStore).getCurrentPostAttribute('status') as string;

  if (
    options.isAutosave
    || options.isPreview
    || !shouldCheck(currentStatus, edits.status ?? currentStatus)
  ) {
    return edits;
  }

  try {
    dispatch(store).setServerChecklist(await fetchServerChecklist());
  } catch {
    block(currentStatus, __('The publication checklist could not be checked. Please try again.', 'wp-publication-checklist'));
  }

  const { getItems, isEnforced } = select(store);
  const blocking = isEnforced() ? getBlockingItems(getItems()) : [];

  if (blocking.length > 0) {
    block(currentStatus, sprintf(
      /* translators: %s: list of checklist items */
      __('This post cannot be published until these checklist items pass: %s', 'wp-publication-checklist'),
      blocking.map(({ label }) => label).join(', '),
    ));
  }

  dispatch(noticesStore).removeNotice(NOTICE_ID);

  return edits;
}

addFilter('editor.preSavePost', 'wp-publication-checklist/gate-publish', gatePublish);
