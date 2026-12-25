import { createReduxStore, createSelector, register } from '@wordpress/data';

import { mergeItems } from './checklist';
import type { ChecklistItem, ServerChecklist } from './types';

export interface State {
  /** Items registered in JavaScript. */
  client: Record<string, ChecklistItem>;
  postType: string;
  server: ServerChecklist;
}

type Action =
  | { type: 'SET_ITEM'; item: ChecklistItem }
  | { type: 'REMOVE_ITEM'; id: string }
  | { type: 'SET_POST_TYPE'; postType: string }
  | { type: 'SET_SERVER_CHECKLIST'; checklist: ServerChecklist };

const DEFAULT_STATE: State = {
  client: {},
  postType: '',
  server: { enforced: true, items: [] },
};

function reducer(state: State, action: Action): State {
  switch (action.type) {
    case 'SET_ITEM':
      return { ...state, client: { ...state.client, [action.item.id]: action.item } };
    case 'REMOVE_ITEM': {
      const { [action.id]: removed, ...client } = state.client;
      return { ...state, client };
    }
    case 'SET_POST_TYPE':
      return { ...state, postType: action.postType };
    case 'SET_SERVER_CHECKLIST':
      return { ...state, server: action.checklist };
    default:
      return state;
  }
}

// eslint-disable-next-line import/prefer-default-export
export const store = createReduxStore('wp-publication-checklist', {
  reducer,
  initialState: DEFAULT_STATE,
  actions: {
    setItem: (item: ChecklistItem) => ({ type: 'SET_ITEM' as const, item }),
    removeItem: (id: string) => ({ type: 'REMOVE_ITEM' as const, id }),
    setPostType: (postType: string) => ({ type: 'SET_POST_TYPE' as const, postType }),
    setServerChecklist: (checklist: ServerChecklist) => ({
      type: 'SET_SERVER_CHECKLIST' as const,
      checklist,
    }),
  },
  selectors: {
    getClientItems: createSelector(
      (state: State) => Object.values(state.client),
      (state: State) => [state.client],
    ),
    getItems: createSelector(
      (state: State) => mergeItems(state.server.items, Object.values(state.client)),
      (state: State) => [state.server, state.client],
    ),
    getPostType: (state: State) => state.postType,
    isEnforced: (state: State) => state.server.enforced,
  },
});

register(store);
