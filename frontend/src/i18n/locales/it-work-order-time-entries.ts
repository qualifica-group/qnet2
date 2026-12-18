/** Scheda "Segnatempo" della commessa, gruppo Amministrazione (spec 0467), annidata in `workOrders.timeEntries`. */

export const workOrderTimeEntries = {
  tab: 'Segnatempo',
  loading: 'Caricamento segnatempo',
  loadError: 'Impossibile caricare il segnatempo della commessa.',
  empty: 'Nessun segnatempo sulla commessa.',
  summary: {
    hours: 'Ore impegnate',
    entries: 'Voci',
    people: 'Persone',
    cost: 'Costo',
    unpriced: '{{hours}} senza costo',
  },
  people: {
    caption: 'Ore e costo per persona sulla commessa',
    title: 'Per persona',
  },
  entries: {
    caption: 'Voci di segnatempo della commessa',
    title: 'Voci',
  },
  columns: {
    date: 'Data',
    person: 'Persona',
    type: 'Tipologia',
    category: 'Categoria',
    title: 'Titolo',
    task: 'Task',
    stage: 'Fase',
    time: 'Orario',
    hours: 'Ore',
    entries: 'Voci',
    cost: 'Costo',
    unpricedHours: 'Ore senza costo',
    notes: 'Nota',
  },
  costUnavailable: 'Costo non disponibile',
}
