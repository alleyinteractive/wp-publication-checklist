export interface ChecklistItem {
  /** Unique ID, such as `my-plugin/headline-length`. */
  id: string;
  label: string;
  description?: string;
  /** Whether a failure prevents publication. */
  required: boolean;
  passed: boolean;
  /** Reason for a failure. */
  message?: string;
}

export interface ServerChecklist {
  /** Whether failing required items prevent publication. */
  enforced: boolean;
  items: ChecklistItem[];
}
