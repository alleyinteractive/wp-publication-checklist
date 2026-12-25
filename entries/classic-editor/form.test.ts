/**
 * @jest-environment jsdom
 */
import { readForm } from './form';

function createForm(html: string): HTMLFormElement {
  document.body.innerHTML = `<form>${html}</form>`;
  return document.querySelector('form') as HTMLFormElement;
}

describe('readForm', () => {
  it('reads post fields, terms, and the featured image', () => {
    expect(readForm(createForm(`
      <input name="post_title" value="Title">
      <textarea name="content">Body</textarea>
      <textarea name="excerpt">Summary</textarea>
      <input name="_thumbnail_id" value="12">
      <input type="hidden" name="post_category[]" value="0">
      <input type="checkbox" name="post_category[]" value="3" checked>
      <input type="checkbox" name="post_category[]" value="4">
      <textarea name="tax_input[post_tag]">one, two</textarea>
      <input type="checkbox" name="tax_input[section][]" value="7" checked>
      <input type="checkbox" name="tax_input[section][]" value="8" checked>
    `))).toEqual({
      title: 'Title',
      content: 'Body',
      excerpt: 'Summary',
      featured_media: 12,
      tax_input: { category: ['0', '3'], post_tag: 'one, two', section: ['7', '8'] },
    });
  });

  it('leaves out an excerpt the form does not have, and treats -1 as no image', () => {
    const fields = readForm(createForm('<input name="_thumbnail_id" value="-1">'));
    expect(fields).not.toHaveProperty('excerpt');
    expect(fields.featured_media).toBe(0);
  });

  it('reads content from the visual editor when it is showing', () => {
    window.tinymce = {
      get: () => ({ getContent: () => '<p>Visual</p>', isHidden: () => false, on: () => {} }),
      on: () => {},
    };
    expect(readForm(createForm('<textarea name="content">Old</textarea>')).content).toBe('<p>Visual</p>');
    delete window.tinymce;
  });
});
