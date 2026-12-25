import { registerPlugin } from '@wordpress/plugins';

import ChecklistPanels from './checklist-panels';
import './publish-gate';
import useChecklistItem from './use-checklist-item';
import './index.scss';

declare global {
  interface Window {
    wpPublicationChecklist: { useChecklistItem: typeof useChecklistItem };
  }
}

window.wpPublicationChecklist = { useChecklistItem };

registerPlugin('wp-publication-checklist', { render: ChecklistPanels });
