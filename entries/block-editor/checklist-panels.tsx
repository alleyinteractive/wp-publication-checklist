import { useDispatch, useSelect } from '@wordpress/data';
import {
  PluginDocumentSettingPanel,
  PluginPrePublishPanel,
  store as editorStore,
} from '@wordpress/editor';
import { useEffect } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { store as preferencesStore } from '@wordpress/preferences';

import { Checklist, store } from '../checklist/api';
import { getBlockingItems } from '../checklist/checklist';
import { useServerChecklist } from './server-checklist';

const LOCK_NAME = 'wp-publication-checklist';
const PANEL_NAME = 'checklist';
// The editor prefixes the panel name with the plugin name.
const PANEL_ID = `wp-publication-checklist/${PANEL_NAME}`;

/**
 * Disable the publish button in the pre-publish panel. The lock also stops
 * draft saves, so it only applies while that panel is open.
 */
function usePublishButtonLock(isBlocked: boolean) {
  const { lockPostSaving, unlockPostSaving } = useDispatch(editorStore);
  const isPublishing = useSelect((select) => {
    const {
      getCurrentPostAttribute, isCurrentPostPublished, isPublishSidebarOpened,
    } = select(editorStore);
    const links = getCurrentPostAttribute('_links') as Record<string, unknown> | undefined;

    return !!links?.['wp:action-publish'] && isPublishSidebarOpened() && !isCurrentPostPublished();
  }, []);
  const isLocked = isBlocked && isPublishing;

  useEffect(() => {
    if (!isLocked) {
      return undefined;
    }

    lockPostSaving(LOCK_NAME);

    return () => {
      unlockPostSaving(LOCK_NAME);
    };
  }, [isLocked, lockPostSaving, unlockPostSaving]);
}

/**
 * Open the sidebar panel the first time someone sees it. The editor remembers it from then on.
 */
function useOpenOnce(hasItems: boolean) {
  const { set } = useDispatch(preferencesStore);
  const { toggleEditorPanelOpened } = useDispatch(editorStore);
  const { hasOpened, isOpen } = useSelect((select) => ({
    hasOpened: !!select(preferencesStore).get('wp-publication-checklist', 'hasOpenedPanel'),
    isOpen: select(editorStore).isEditorPanelOpened(PANEL_ID),
  }), []);

  useEffect(() => {
    if (!hasItems || hasOpened) {
      return;
    }

    set('wp-publication-checklist', 'hasOpenedPanel', true);

    if (!isOpen) {
      toggleEditorPanelOpened(PANEL_ID);
    }
  }, [hasItems, hasOpened, isOpen, set, toggleEditorPanelOpened]);
}

export default function ChecklistPanels() {
  useServerChecklist();

  const { isEnforced, items, postType } = useSelect((select) => ({
    isEnforced: select(store).isEnforced(),
    items: select(store).getItems(),
    postType: select(editorStore).getCurrentPostType(),
  }), []);
  const { setPostType } = useDispatch(store);

  useEffect(() => {
    setPostType(postType ?? '');
  }, [postType, setPostType]);

  usePublishButtonLock(isEnforced && getBlockingItems(items).length > 0);

  useOpenOnce(items.length > 0);

  if (items.length === 0) {
    return null;
  }

  const title = sprintf(
    /* translators: 1: number of passing items, 2: total number of items */
    __('Publication checklist (%1$d/%2$d)', 'wp-publication-checklist'),
    items.filter(({ passed }) => passed).length,
    items.length,
  );

  return (
    <>
      <PluginDocumentSettingPanel name={PANEL_NAME} className="publication-checklist-panel" title={title}>
        <Checklist />
      </PluginDocumentSettingPanel>
      <PluginPrePublishPanel className="publication-checklist-panel" title={title} initialOpen>
        <Checklist />
      </PluginPrePublishPanel>
    </>
  );
}
