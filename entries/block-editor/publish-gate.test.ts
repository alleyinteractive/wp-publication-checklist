/**
 * @jest-environment jsdom
 */
import gatePublish from './publish-gate';

const mockEditPost = jest.fn();
const mockCreateErrorNotice = jest.fn();
const mockFetchServerChecklist = jest.fn();
let mockStatus = 'draft';
let mockChecklist: { enforced: boolean; items: object[] };

jest.mock('@wordpress/data', () => ({
  subscribe: () => () => {},
  dispatch: () => ({
    editPost: mockEditPost,
    createErrorNotice: mockCreateErrorNotice,
    removeNotice: jest.fn(),
    setServerChecklist: (checklist: typeof mockChecklist) => { mockChecklist = checklist; },
  }),
  select: () => ({
    getCurrentPostAttribute: () => mockStatus,
    getItems: () => mockChecklist.items,
    isSavingPost: () => false,
    isEnforced: () => mockChecklist.enforced,
  }),
}));
jest.mock('@wordpress/editor', () => ({ store: {} }));
jest.mock('@wordpress/notices', () => ({ store: {} }));
jest.mock('@wordpress/hooks', () => ({ addFilter: jest.fn() }));
jest.mock('@wordpress/i18n', () => ({
  __: (text: string) => text,
  sprintf: (text: string, value: string) => text.replace('%s', value),
}));
jest.mock('../checklist/api', () => ({ store: {} }));
jest.mock('./server-checklist', () => ({ fetchServerChecklist: () => mockFetchServerChecklist() }));

const failing = {
  id: 'a', label: 'Featured image', required: true, passed: false,
};

beforeEach(() => {
  jest.clearAllMocks();
  mockStatus = 'draft';
  mockFetchServerChecklist.mockResolvedValue({ enforced: true, items: [failing] });
});

describe('gatePublish', () => {
  it('blocks publishing and restores the status', async () => {
    await expect(gatePublish({ status: 'publish' })).rejects.toThrow('Featured image');
    expect(mockEditPost).toHaveBeenCalledWith({ status: 'draft' }, { undoIgnore: true });
    expect(mockCreateErrorNotice).toHaveBeenCalled();
  });

  it('blocks publishing when the checks cannot run', async () => {
    mockFetchServerChecklist.mockRejectedValue(new Error('offline'));
    await expect(gatePublish({ status: 'publish' })).rejects.toThrow('could not be checked');
    expect(mockEditPost).toHaveBeenCalledWith({ status: 'draft' }, { undoIgnore: true });
  });

  it('allows publishing when only optional items fail', async () => {
    mockFetchServerChecklist.mockResolvedValue({
      enforced: true, items: [{ ...failing, required: false }],
    });
    await expect(gatePublish({ status: 'publish' })).resolves.toEqual({ status: 'publish' });
  });

  it('allows publishing when the checklist is not enforced', async () => {
    mockFetchServerChecklist.mockResolvedValue({ enforced: false, items: [failing] });
    await expect(gatePublish({ status: 'publish' })).resolves.toEqual({ status: 'publish' });
  });

  it('checks scheduled posts that are saved without a status change', async () => {
    mockStatus = 'future';
    await expect(gatePublish({})).rejects.toThrow('Featured image');
  });

  it('leaves draft saves and autosaves alone', async () => {
    await gatePublish({});
    await gatePublish({ status: 'publish' }, { isAutosave: true });
    expect(mockFetchServerChecklist).not.toHaveBeenCalled();
  });
});
