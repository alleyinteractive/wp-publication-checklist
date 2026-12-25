import { useDispatch, useSelect } from '@wordpress/data';
import {
  PluginDocumentSettingPanel,
  PluginPrePublishPanel,
  store as editorStore,
} from '@wordpress/editor';
import { useEffect } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { caution, check, Icon } from '@wordpress/icons';
import { VisuallyHidden } from '@wordpress/components';

import { getBlockingItems } from './checklist';
import { useServerChecklist } from './server-checklist';
import { store } from './store';
import type { ChecklistItem } from './types';

const LOCK_NAME = 'wp-publication-checklist';

function ItemList({ heading, items }: { heading: string; items: ChecklistItem[] }) {
  if (items.length === 0) {
    return null;
  }

  return (
    <>
      <h3 className="publication-checklist__heading">{heading}</h3>
      <ul className="publication-checklist__list">
        {items.map(({
          id, label, description, message, passed, required,
        }) => {
          const help = (!passed && message) || description;
          const failure = required ? 'is-failing' : 'is-warning';

          return (
            <li key={id} className={`publication-checklist__item ${passed ? 'is-passing' : failure}`}>
              <Icon icon={passed ? check : caution} />
              <div>
                <VisuallyHidden>
                  {passed
                    ? __('Passed:', 'wp-publication-checklist')
                    : __('Not passed:', 'wp-publication-checklist')}
                  {' '}
                </VisuallyHidden>
                {label}
                {help ? <p className="publication-checklist__help">{help}</p> : null}
              </div>
            </li>
          );
        })}
      </ul>
    </>
  );
}

function Checklist({ items }: { items: ChecklistItem[] }) {
  return (
    <>
      <ItemList
        heading={__('Required', 'wp-publication-checklist')}
        items={items.filter(({ required }) => required)}
      />
      <ItemList
        heading={__('Optional', 'wp-publication-checklist')}
        items={items.filter(({ required }) => !required)}
      />
    </>
  );
}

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

  const { isEnforced, items } = useSelect((select) => ({
    isEnforced: select(store).isEnforced(),
    items: select(store).getItems(),
  }), []);

  usePublishButtonLock(isEnforced && getBlockingItems(items).length > 0);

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
      <PluginDocumentSettingPanel name="checklist" title={title}>
        <Checklist items={items} />
      </PluginDocumentSettingPanel>
      <PluginPrePublishPanel title={title} initialOpen>
        <Checklist items={items} />
      </PluginPrePublishPanel>
    </>
  );
}
