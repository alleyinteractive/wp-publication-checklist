/**
 * Message names, with the placeholders that `sprintf()` fills in.
 */
interface Messages {
  title: string;
  ready: string;
  needs_attention: '%d';
  needs_attention_one: '%d';
  required: string;
  optional: string;
  blocked: '%s';
  not_enforced: string;
}

declare global {
  interface Window {
    wpPublicationChecklistMessages?: Partial<Record<keyof Messages, string>>;
  }
}

/**
 * Text set with the `wp_publication_checklist_messages` PHP filter.
 */
export default function getMessage<K extends keyof Messages>(key: K): Messages[K] | undefined {
  return window.wpPublicationChecklistMessages?.[key] as Messages[K] | undefined;
}
