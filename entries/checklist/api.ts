import type ChecklistComponent from './checklist-items';
import type { store as checklistStore } from './store';
import type useChecklistItemHook from './use-checklist-item';

export interface ChecklistApi {
  Checklist: typeof ChecklistComponent;
  store: typeof checklistStore;
  useChecklistItem: typeof useChecklistItemHook;
}

declare global {
  interface Window {
    wpPublicationChecklist: ChecklistApi;
  }
}

/**
 * The shared entry, read from the global so that every entry uses the same store.
 */
export const { Checklist, store } = window.wpPublicationChecklist;
