/**
 * Stringhe della pagina "I miei export" (spec 0465). Le chiavi `columns.*` e
 * `actions.*` sono quelle che il backend pubblica in `ExportRunsTableDefinition`.
 * Specchio di `en-export-runs.ts`.
 */
export const exportRuns = {
  columns: {
    label: 'Export',
    status: 'Stato',
    format: 'Formato',
    rowCount: 'Righe',
    createdAt: 'Avviato il',
    downloadedAt: 'Scaricato il',
    expiresAt: 'Scade il',
  },
  actions: {
    download: 'Scarica',
  },
  newBadge: 'Nuovo',
  deleteDownloaded: 'Elimina già scaricati',
  deleteDownloadedConfirm: 'Verranno eliminati tutti gli export già scaricati, file compresi. L’operazione non è reversibile.',
  deleted: 'Export eliminato.',
  deletedDownloaded_one: '{{count}} export eliminato.',
  deletedDownloaded_other: '{{count}} export eliminati.',
  sidebarReadyAriaLabel_one: '{{count}} export pronto da scaricare',
  sidebarReadyAriaLabel_other: '{{count}} export pronti da scaricare',
  errors: {
    download: 'Impossibile scaricare il file. Riprova.',
    delete: 'Impossibile eliminare l’export. Riprova.',
  },
}
