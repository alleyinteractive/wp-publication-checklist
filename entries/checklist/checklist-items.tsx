import { VisuallyHidden } from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { __, _n, sprintf } from '@wordpress/i18n';
import { caution, check, Icon } from '@wordpress/icons';

import { getBlockingItems } from './checklist';
import { store } from './store';
import type { ChecklistItem } from './types';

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

/**
 * The current checklist, with a summary of what is left to do.
 */
export default function Checklist() {
  const items = useSelect((select) => select(store).getItems(), []);
  const blocking = getBlockingItems(items).length;

  return (
    <div className="publication-checklist">
      <p role="status" className="publication-checklist__summary">
        {blocking > 0
          ? sprintf(
            /* translators: %d: number of checklist items */
            _n(
              '%d required item needs attention.',
              '%d required items need attention.',
              blocking,
              'wp-publication-checklist',
            ),
            blocking,
          )
          : __('All required items pass.', 'wp-publication-checklist')}
      </p>
      <ItemList
        heading={__('Required', 'wp-publication-checklist')}
        items={items.filter(({ required }) => required)}
      />
      <ItemList
        heading={__('Optional', 'wp-publication-checklist')}
        items={items.filter(({ required }) => !required)}
      />
    </div>
  );
}
