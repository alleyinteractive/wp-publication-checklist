/**
 * @jest-environment jsdom
 */
import {
  getBlockingItems, getFailureMessage, getSummary, mergeItems, shouldCheck,
} from './checklist';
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

describe('messages', () => {
  afterEach(() => {
    delete window.wpPublicationChecklistMessages;
  });

  it('has defaults', () => {
    expect(getSummary(0)).toBe('All set! Nothing is holding this up.');
    expect(getSummary(1)).toBe('1 required item needs attention.');
    expect(getSummary(2)).toBe('2 required items need attention.');
  });

  it('uses replacements', () => {
    window.wpPublicationChecklistMessages = {
      ready: 'Good to go.', needs_attention: '%d left', blocked: 'Fix: %s',
    };
    expect(getSummary(0)).toBe('Good to go.');
    expect(getSummary(1)).toBe('1 left');
    expect(getFailureMessage([item()])).toBe('Fix: Item');

    window.wpPublicationChecklistMessages.needs_attention_one = 'One left';
    expect(getSummary(1)).toBe('One left');
    expect(getSummary(2)).toBe('2 left');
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
