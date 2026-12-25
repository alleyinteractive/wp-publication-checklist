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
          const help = passed ? '' : (message || description);
          const failure = required ? 'is-failing' : 'is-warning';

          return (
            <li key={id} className={`publication-checklist__item ${passed ? 'is-passing' : failure}`}>
              <Icon key={passed ? 'passed' : 'failed'} icon={passed ? check : caution} />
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
 * The current checklist, with the progress through the required items.
 */
export default function Checklist() {
  const items = useSelect((select) => select(store).getItems(), []);
  const required = items.filter((item) => item.required);
  const optional = items.filter((item) => !item.required);
  const remaining = getBlockingItems(items).length;
  const progress = required.length > 0 ? 1 - remaining / required.length : 1;

  return (
    <div className={`publication-checklist ${remaining === 0 ? 'is-complete' : ''}`}>
      <p role="status" className="publication-checklist__summary">
        {remaining > 0
          ? sprintf(
            /* translators: %d: number of checklist items */
            _n(
              '%d required item needs attention.',
              '%d required items need attention.',
              remaining,
              'wp-publication-checklist',
            ),
            remaining,
          )
          : __('All set! Nothing is holding this up.', 'wp-publication-checklist')}
      </p>
      <div className="publication-checklist__progress" aria-hidden="true">
        <div style={{ transform: `scaleX(${progress})` }} />
      </div>
      <ItemList heading={__('Required', 'wp-publication-checklist')} items={required} />
      <ItemList heading={__('Optional', 'wp-publication-checklist')} items={optional} />
    </div>
  );
}
