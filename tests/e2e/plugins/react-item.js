const { useChecklistItem } = window.wpPublicationChecklist;
const {
  createElement, createRoot, useEffect, useState,
} = window.wp.element;

function useHeadlineItem(title) {
  useChecklistItem({
    id: 'test/headline',
    label: 'Headline is 20 characters or fewer',
    passed: title.length <= 20,
    message: `Cut ${title.length - 20} characters from the headline.`,
  });
}

function BlockEditorItem() {
  useHeadlineItem(window.wp.data.useSelect(
    (select) => select('core/editor').getEditedPostAttribute('title') ?? '',
    [],
  ));

  return null;
}

function ClassicEditorItem({ input }) {
  const [title, setTitle] = useState(input.value);

  useEffect(() => {
    const onInput = () => setTitle(input.value);
    input.addEventListener('input', onInput);
    return () => input.removeEventListener('input', onInput);
  }, [input]);
  useHeadlineItem(title);

  return null;
}

if (window.wp.plugins) {
  window.wp.plugins.registerPlugin('test-react-item', { render: BlockEditorItem });
} else {
  window.wp.domReady(() => {
    createRoot(document.createElement('div')).render(
      createElement(ClassicEditorItem, { input: document.getElementById('title') }),
    );
  });
}
