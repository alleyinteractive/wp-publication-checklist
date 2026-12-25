import type { ChecklistApi } from './api';
import Checklist from './checklist-items';
import { store } from './store';
import useChecklistItem from './use-checklist-item';
import './index.scss';

const api: ChecklistApi = { Checklist, store, useChecklistItem };

window.wpPublicationChecklist = api;
