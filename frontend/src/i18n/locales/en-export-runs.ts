/**
 * Strings of the "My exports" page (spec 0465). The `columns.*` and `actions.*`
 * keys are the ones the backend publishes in `ExportRunsTableDefinition`.
 * Mirrors `it-export-runs.ts` 1:1.
 */
export const exportRuns = {
  columns: {
    label: 'Export',
    status: 'Status',
    format: 'Format',
    rowCount: 'Rows',
    createdAt: 'Started on',
    downloadedAt: 'Downloaded on',
    expiresAt: 'Expires on',
  },
  actions: {
    download: 'Download',
  },
  newBadge: 'New',
  deleteDownloaded: 'Delete already downloaded',
  deleteDownloadedConfirm: 'Every export you have already downloaded will be deleted, files included. This cannot be undone.',
  deleted: 'Export deleted.',
  deletedDownloaded_one: '{{count}} export deleted.',
  deletedDownloaded_other: '{{count}} exports deleted.',
  sidebarReadyAriaLabel_one: '{{count}} export ready to download',
  sidebarReadyAriaLabel_other: '{{count}} exports ready to download',
  errors: {
    download: 'Could not download the file. Try again.',
    delete: 'Could not delete the export. Try again.',
  },
}
