/**
 * Localized strings for the generic per-table export feature (spec 0014).
 * Mirrors `en-exports.ts` 1:1.
 */
export const exports = {
  action: 'Esporta',
  title: 'Esporta dati',
  subtitle: 'Esporta la vista corrente esattamente come filtrata, ordinata e visualizzata.',
  fields: {
    format: 'Formato file',
  },
  formats: {
    csv: 'CSV',
    xlsx: 'Excel (XLSX)',
  },
  stateSummary: {
    columns: 'Colonne',
    filters: 'Filtri attivi',
    sort: 'Ordinamento',
    sortActive: 'Applicato',
    sortNone: 'Nessuno',
    search: 'Ricerca',
    searchNone: 'Nessuna',
  },
  buttons: {
    export: 'Esporta',
    exporting: 'Esportazione in corso…',
  },
  startedInBackground: 'Export avviato in background: riceverai una notifica quando è pronto e lo trovi in I miei export.',
  openMyExports: 'Apri I miei export',
  status: {
    processing: 'Elaborazione in corso',
    completed: 'Completato',
    failed: 'Fallito',
    expired: 'Scaduto',
  },
  errors: {
    generic: 'Si è verificato un errore. Riprova.',
    jobFailed: "L'esportazione non è riuscita. Riprova.",
  },
}
