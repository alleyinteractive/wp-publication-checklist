import domReady from '@wordpress/dom-ready';
import { dispatch } from '@wordpress/data';
import { createRoot } from '@wordpress/element';

import { store } from '../checklist/api';
import ChecklistBox from './checklist-box';
import type { Settings } from './checklist-box';

domReady(() => {
  const container = document.getElementById('wp-publication-checklist-root');
  const form = document.querySelector<HTMLFormElement>('form#post');

  if (!container?.dataset.settings || !form) {
    return;
  }

  const settings = JSON.parse(container.dataset.settings) as Settings;

  dispatch(store).setPostType(settings.postType);
  dispatch(store).setServerChecklist(settings.checklist);
  createRoot(container).render(<ChecklistBox form={form} settings={settings} />);
});
