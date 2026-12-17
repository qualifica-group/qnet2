/**
 * Localized strings for the generic per-table export feature (spec 0014):
 * the format choice, the grid-state summary, the processing/download
 * progress view and the error messages surfaced by the frozen export
 * contract.
 *
 * Extracted into its own module to keep `en.ts` within the engineering size
 * limits (see `.claude/rules/engineering.md` §6). Public API of `en.ts` is
 * unchanged.
 */
export const exports = {
  /** Toolbar action label (opens the export dialog, gated by `{resource}.export`). */
  action: 'Export',
  title: 'Export data',
  subtitle: 'Export the current view exactly as filtered, sorted and displayed.',
  fields: {
    format: 'File format',
  },
  formats: {
    csv: 'CSV',
    xlsx: 'Excel (XLSX)',
  },
  stateSummary: {
    columns: 'Columns',
    filters: 'Active filters',
    sort: 'Sort',
    sortActive: 'Applied',
    sortNone: 'None',
    search: 'Search',
    searchNone: 'None',
  },
  buttons: {
    export: 'Export',
    exporting: 'Exporting…',
  },
  startedInBackground: 'Export started in the background: you will get a notification when it is ready, and you will find it in My exports.',
  openMyExports: 'Open My exports',
  feedback: {
    subtitle: 'Progress of the requested file.',
    close: 'Close',
    preparing: {
      title: 'Preparing the file…',
      description: 'The download starts as soon as the file is ready.',
    },
    downloaded: {
      title: 'Export ready',
      description: 'The download of “{{file}}” has started. You also find it in My exports.',
      toast: 'Export ready: the download of “{{file}}” has started.',
    },
    background: {
      description:
        'The file is large and it will take a while: you can close this window and keep working. The bell (and an email, if you turned them on) tells you when it is ready to download from My exports.',
    },
    failed: {
      title: 'Export failed',
    },
  },
  status: {
    processing: 'Processing',
    completed: 'Completed',
    failed: 'Failed',
    expired: 'Expired',
  },
  errors: {
    generic: 'Something went wrong. Please try again.',
    jobFailed: 'The export failed. Please try again.',
  },
}
