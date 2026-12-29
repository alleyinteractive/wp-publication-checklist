interface TinyMceEditor {
  getContent: () => string;
  isHidden: () => boolean;
  on: (events: string, callback: () => void) => void;
}

interface TinyMce {
  get: (id: string) => TinyMceEditor | null;
  on: (name: 'AddEditor', callback: (event: { editor: TinyMceEditor }) => void) => void;
}

declare global {
  interface Window {
    tinymce?: TinyMce;
  }
}

export interface FormFields {
  title: string;
  content: string;
  excerpt?: string;
  featured_media: number;
  tax_input: Record<string, string | string[]>;
}

/**
 * Read the unsaved post from the classic editor form.
 */
export function readForm(form: HTMLFormElement): FormFields {
  const data = new FormData(form);
  const text = (name: string) => data.get(name)?.toString();
  const editor = window.tinymce?.get('content');
  const taxInput: FormFields['tax_input'] = {};

  data.forEach((value, name) => {
    const [, taxonomy, isList] = name.match(/^tax_input\[([^\]]+)\](\[\])?$/) ?? [];

    if (taxonomy && isList) {
      taxInput[taxonomy] = [...(taxInput[taxonomy] ?? []), value.toString()];
    } else if (taxonomy) {
      taxInput[taxonomy] = value.toString();
    }
  });

  if (data.has('post_category[]')) {
    taxInput.category = data.getAll('post_category[]').map(String);
  }

  return {
    title: text('post_title') ?? '',
    content: (editor && !editor.isHidden() ? editor.getContent() : text('content')) ?? '',
    ...(data.has('excerpt') ? { excerpt: text('excerpt') } : {}),
    // Core uses -1 for "no image".
    featured_media: Math.max(0, Number(text('_thumbnail_id') ?? 0)),
    tax_input: taxInput,
  };
}

/**
 * Call back whenever the form may have changed.
 */
export function watchForm(form: HTMLFormElement, callback: () => void): () => void {
  // Tags and the featured image are changed by scripts that do not fire input events.
  const observer = new MutationObserver(callback);

  observer.observe(form, { childList: true, subtree: true });
  form.addEventListener('input', callback);
  form.addEventListener('change', callback);
  window.tinymce?.get('content')?.on('input change undo redo', callback);
  window.tinymce?.on('AddEditor', ({ editor }) => editor.on('input change undo redo', callback));

  return () => {
    observer.disconnect();
    form.removeEventListener('input', callback);
    form.removeEventListener('change', callback);
  };
}
