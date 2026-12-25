import apiFetch from '@wordpress/api-fetch';
import { select, useDispatch, useSelect } from '@wordpress/data';
import { useEffect, useRef, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

import { Checklist, store } from '../checklist/api';
import { getBlockingItems, getFailureMessage, shouldCheck } from '../checklist/checklist';
import type { ServerChecklist } from '../checklist/types';
import { readForm, watchForm } from './form';

const DEBOUNCE_MS = 750;

export interface Settings {
  canPublish: boolean;
  checklist: ServerChecklist;
  postId: number;
  postType: string;
  status: string;
}

interface ChecklistBoxProps {
  form: HTMLFormElement;
  settings: Settings;
}

/**
 * Whether clicking the main button would publish or reschedule the post.
 */
function isPublishing(button: HTMLInputElement, form: HTMLFormElement, status: string): boolean {
  // Core names the button "publish" for unpublished posts and "save" for updates.
  const newStatus = button.name === 'publish'
    ? 'publish'
    : new FormData(form).get('post_status')?.toString() ?? status;

  return shouldCheck(status, newStatus);
}

export default function ChecklistBox({ form, settings }: ChecklistBoxProps) {
  const { canPublish, postId, status } = settings;
  const { setServerChecklist } = useDispatch(store);
  const [wasBlocked, setWasBlocked] = useState(false);
  const clientItems = useSelect((selectStore) => selectStore(store).getClientItems(), []);
  const blockingItems = getBlockingItems(clientItems);
  const hasError = wasBlocked && blockingItems.length > 0;
  const errorRef = useRef<HTMLDivElement>(null);

  useEffect(() => {
    let timer: ReturnType<typeof setTimeout>;
    let latest = 0;
    let previous = JSON.stringify(readForm(form));

    const update = async () => {
      const data = readForm(form);
      const serialized = JSON.stringify(data);

      if (serialized === previous) {
        return;
      }

      previous = serialized;
      latest += 1;
      const request = latest;

      try {
        const checklist = await apiFetch<ServerChecklist>({
          path: `/wp-publication-checklist/v1/posts/${postId}/check`,
          method: 'POST',
          data,
        });

        if (request === latest) {
          setServerChecklist(checklist);
        }
      } catch {
        // Try again on the next change. The server checks the post when it is saved.
        previous = '';
      }
    };

    const stop = watchForm(form, () => {
      clearTimeout(timer);
      timer = setTimeout(update, DEBOUNCE_MS);
    });

    return () => {
      clearTimeout(timer);
      stop();
    };
  }, [form, postId, setServerChecklist]);

  useEffect(() => {
    const button = form.querySelector<HTMLInputElement>('#publish');

    if (!button || !canPublish) {
      return undefined;
    }

    // The server cannot run JavaScript items, so they have to be enforced here. PHP items are left
    // to the server, which also sees the values in other meta boxes.
    const onClick = (event: MouseEvent) => {
      const { getClientItems, isEnforced } = select(store);
      const blocking = isEnforced() ? getBlockingItems(getClientItems()) : [];

      if (blocking.length > 0 && isPublishing(button, form, status)) {
        event.preventDefault();
        event.stopImmediatePropagation();
        setWasBlocked(true);
        errorRef.current?.focus();
      }
    };

    button.addEventListener('click', onClick, true);

    return () => button.removeEventListener('click', onClick, true);
  }, [canPublish, form, status]);

  useEffect(() => {
    if (hasError) {
      errorRef.current?.focus();
    }
  }, [hasError]);

  useEffect(() => {
    if (blockingItems.length === 0) {
      setWasBlocked(false);
    }
  }, [blockingItems.length]);

  return (
    <>
      {hasError ? (
        <div ref={errorRef} className="notice notice-error inline" role="alert" tabIndex={-1}>
          <p>{getFailureMessage(blockingItems)}</p>
        </div>
      ) : null}
      <Checklist />
      <p className="description">
        {__('Fields in other boxes are checked when you save.', 'wp-publication-checklist')}
      </p>
    </>
  );
}
