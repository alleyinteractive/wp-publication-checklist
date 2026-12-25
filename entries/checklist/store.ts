import { createReduxStore, createSelector, register } from '@wordpress/data';

import { mergeItems } from './checklist';
import type { ChecklistItem, ServerChecklist } from './types';

interface State {
  client: Record<string, ChecklistItem>;
  server: ServerChecklist;
}

type Action =
  | { type: 'SET_ITEM'; item: ChecklistItem }
  | { type: 'REMOVE_ITEM'; id: string }
  | { type: 'SET_SERVER_CHECKLIST'; checklist: ServerChecklist };

const DEFAULT_STATE: State = { client: {}, server: { enforced: true, items: [] } };

function reducer(state: State, action: Action): State {
  switch (action.type) {
    case 'SET_ITEM':
      return { ...state, client: { ...state.client, [action.item.id]: action.item } };
    case 'REMOVE_ITEM': {
      const { [action.id]: removed, ...client } = state.client;
      return { ...state, client };
    }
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
    setServerChecklist: (checklist: ServerChecklist) => ({
      type: 'SET_SERVER_CHECKLIST' as const,
      checklist,
    }),
  },
  selectors: {
    getItems: createSelector(
      (state: State) => mergeItems(state.server.items, Object.values(state.client)),
      (state: State) => [state.server, state.client],
    ),
    isEnforced: (state: State) => state.server.enforced,
  },
});

register(store);
