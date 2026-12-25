import { getBlockingItems, mergeItems, shouldCheck } from './checklist';
import type { ChecklistItem } from './types';

const item = (overrides: Partial<ChecklistItem> = {}): ChecklistItem => ({
  id: 'test/item', label: 'Item', required: true, passed: true, message: '', ...overrides,
});

describe('mergeItems', () => {
  it('keeps items from both sources', () => {
    const items = mergeItems([item({ id: 'php' })], [item({ id: 'js' })]);
    expect(items.map(({ id }) => id)).toEqual(['php', 'js']);
  });

  it('needs an item registered in both to pass both', () => {
    expect(mergeItems([item()], [item({ passed: false, message: 'JS' })])[0])
      .toMatchObject({ passed: false, message: 'JS' });
    expect(mergeItems([item({ passed: false, message: 'PHP' })], [item()])[0])
      .toMatchObject({ passed: false, message: 'PHP' });
  });

  it('does not let JavaScript make a required PHP item optional', () => {
    expect(mergeItems([item()], [item({ required: false })])[0].required).toBe(true);
  });
});

describe('getBlockingItems', () => {
  it('only returns required items that fail', () => {
    const failing = item({ id: 'failing', passed: false });
    expect(getBlockingItems([
      item(), failing, item({ id: 'optional', required: false, passed: false }),
    ])).toEqual([failing]);
  });
});

describe('shouldCheck', () => {
  it.each([
    ['draft', 'publish', true],
    ['auto-draft', 'future', true],
    ['draft', 'private', true],
    ['future', 'future', true],
    ['private', 'publish', true],
    ['draft', 'draft', false],
    ['draft', 'pending', false],
    ['publish', 'publish', false],
    ['private', 'private', false],
  ])('%s to %s is %s', (from, to, expected) => {
    expect(shouldCheck(from, to)).toBe(expected);
  });
});
