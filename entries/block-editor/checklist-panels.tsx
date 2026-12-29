import { PanelBody } from '@wordpress/components';
import { useDispatch, useSelect } from '@wordpress/data';
import {
  PluginPrePublishPanel,
  PluginSidebar,
  store as editorStore,
} from '@wordpress/editor';
import { useEffect } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { caution, Icon, published } from '@wordpress/icons';

import { Checklist, store } from '../checklist/api';
import { getBlockingItems, getTitle } from '../checklist/checklist';
import { useServerChecklist } from './server-checklist';

const LOCK_NAME = 'wp-publication-checklist';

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

  const remaining = getBlockingItems(items).length;

  usePublishButtonLock(isEnforced && remaining > 0);

  if (items.length === 0) {
    return null;
  }

  const title = sprintf(
    /* translators: 1: checklist title, 2: number of passing items, 3: total number of items */
    __('%1$s (%2$d/%3$d)', 'wp-publication-checklist'),
    getTitle(),
    items.filter(({ passed }) => passed).length,
    items.length,
  );

  return (
    <>
      <PluginSidebar
        name="checklist"
        title={remaining > 0
          ? sprintf(
            /* translators: 1: checklist title, 2: number of required items that do not pass */
            __('%1$s: %2$d to fix', 'wp-publication-checklist'),
            getTitle(),
            remaining,
          )
          : sprintf(
            /* translators: %s: checklist title */
            __('%s: ready', 'wp-publication-checklist'),
            getTitle(),
          )}
        icon={(
          <Icon
            icon={remaining > 0 ? caution : published}
            className={`publication-checklist-status ${remaining > 0 ? 'is-failing' : 'is-passing'}`}
          />
        )}
      >
        <PanelBody>
          <Checklist />
        </PanelBody>
      </PluginSidebar>
      <PluginPrePublishPanel className="publication-checklist-panel" title={title} initialOpen>
        <Checklist />
      </PluginPrePublishPanel>
    </>
  );
}
