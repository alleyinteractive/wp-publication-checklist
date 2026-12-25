import { useDispatch, useSelect } from '@wordpress/data';
import { useEffect } from '@wordpress/element';

import { store } from './store';
import type { ChecklistItem } from './types';

interface ChecklistItemOptions extends Omit<ChecklistItem, 'required'> {
  required?: boolean;
  /** Post types the item applies to. Defaults to posts. */
  postTypes?: string[];
}

/**
 * Add a checklist item for as long as the calling component is mounted.
 */
export default function useChecklistItem({
  id,
  label,
  description = '',
  required = true,
  passed,
  message = '',
  postTypes = ['post'],
}: ChecklistItemOptions): void {
  const { setItem, removeItem } = useDispatch(store);
  const applies = useSelect(
    (select) => postTypes.includes(select(store).getPostType()),
    [postTypes],
  );

  useEffect(() => {
    if (applies) {
      setItem({
        id, label, description, required, passed, message,
      });
    }
  }, [applies, description, id, label, message, passed, required, setItem]);

  useEffect(() => {
    if (!applies) {
      return undefined;
    }
    return () => {
      removeItem(id);
    };
  }, [applies, id, removeItem]);
}
