import { registerPlugin } from '@wordpress/plugins';

import ChecklistPanels from './checklist-panels';
import './publish-gate';

registerPlugin('wp-publication-checklist', { render: ChecklistPanels });
