import apiFetch from '@wordpress/api-fetch';
import { store as coreStore } from '@wordpress/core-data';
import { select, useDispatch, useSelect } from '@wordpress/data';
import { store as editorStore } from '@wordpress/editor';
import { useEffect, useRef } from '@wordpress/element';

import { store } from '../checklist/api';
import type { ServerChecklist } from '../checklist/types';

const DEBOUNCE_MS = 750;

/**
 * Run the PHP checks against the post's unsaved changes.
 */
export function fetchServerChecklist(): Promise<ServerChecklist> {
  const { getCurrentPostId, getCurrentPostType, getEditedPostContent } = select(editorStore);
  const postId = getCurrentPostId();
  const edits = select(coreStore).getEntityRecordNonTransientEdits(
    'postType',
    getCurrentPostType() as string,
    postId as number,
  );

  return apiFetch<ServerChecklist>({
    path: `/wp-publication-checklist/v1/posts/${postId}/check`,
    method: 'POST',
    data: { ...edits, content: getEditedPostContent() },
  });
}

/**
 * Keep the PHP items current while the author edits.
 */
export function useServerChecklist(): void {
  const { setServerChecklist } = useDispatch(store);
  const hasLoaded = useRef(false);
  const { blocks, edits, postId } = useSelect((selectStore) => {
    const { getCurrentPostId, getCurrentPostType, getEditorBlocks } = selectStore(editorStore);
    const id = getCurrentPostId();
    const type = getCurrentPostType();

    return {
      blocks: getEditorBlocks(),
      edits: id && type
        ? selectStore(coreStore).getEntityRecordNonTransientEdits('postType', type, id as number)
        : null,
      postId: id,
    };
  }, []);

  useEffect(() => {
    if (!postId) {
      return undefined;
    }

    let stale = false;
    const timer = setTimeout(async () => {
      try {
        const checklist = await fetchServerChecklist();
        if (!stale) {
          hasLoaded.current = true;
          setServerChecklist(checklist);
        }
      } catch {
        // The last known results stay up, and publishing runs the checks again.
      }
    }, hasLoaded.current ? DEBOUNCE_MS : 0);

    return () => {
      stale = true;
      clearTimeout(timer);
    };
  }, [blocks, edits, postId, setServerChecklist]);
}
