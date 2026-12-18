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
  feedback: {
    subtitle: 'Avanzamento del file richiesto.',
    close: 'Chiudi',
    preparing: {
      title: 'Preparazione del file in corso…',
      description: 'Il download parte appena il file è pronto.',
    },
    downloaded: {
      title: 'Export pronto',
      description: 'Il download di «{{file}}» è partito. Lo ritrovi anche in I miei export.',
      toast: 'Export pronto: il download di «{{file}}» è partito.',
    },
    background: {
      description:
        'Il file è grande e ci vorrà un po’: puoi chiudere questa finestra e continuare a lavorare. Ti avviseremo con la campanella (e con un’email, se le hai attivate) quando sarà pronto da scaricare in I miei export.',
    },
    failed: {
      title: 'Export non riuscito',
    },
  },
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
