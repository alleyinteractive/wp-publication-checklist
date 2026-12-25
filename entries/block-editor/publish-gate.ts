import { dispatch, select, subscribe } from '@wordpress/data';
import { store as editorStore } from '@wordpress/editor';
import { addFilter } from '@wordpress/hooks';
import { __ } from '@wordpress/i18n';
import { store as noticesStore } from '@wordpress/notices';

import { store } from '../checklist/api';
import { getBlockingItems, getFailureMessage, shouldCheck } from '../checklist/checklist';
import { fetchServerChecklist } from './server-checklist';

const NOTICE_ID = 'wp-publication-checklist';

interface PostEdits {
  status?: string;
}

interface SaveOptions {
  isAutosave?: boolean;
  isPreview?: boolean;
}

/**
 * Remove the editor's own "Publishing failed" notice, which it adds after the save ends.
 */
function removeGenericNotice() {
  const unsubscribe = subscribe(() => {
    if (!select(editorStore).isSavingPost()) {
      unsubscribe();
      setTimeout(() => dispatch(noticesStore).removeNotice('editor-save'));
    }
  });
}

/**
 * Stop the save and explain why.
 */
function block(currentStatus: string, message: string): never {
  // The editor sets the new status before saving. If it stays, the next draft save publishes.
  dispatch(editorStore).editPost({ status: currentStatus }, { undoIgnore: true });
  dispatch(noticesStore).createErrorNotice(message, { id: NOTICE_ID });
  removeGenericNotice();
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
    block(currentStatus, getFailureMessage(blocking));
  }

  dispatch(noticesStore).removeNotice(NOTICE_ID);

  return edits;
}

addFilter('editor.preSavePost', 'wp-publication-checklist/gate-publish', gatePublish);
