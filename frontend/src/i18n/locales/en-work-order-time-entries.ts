/** Work order "Time tracking" tab, Administration group (spec 0467), nested in `workOrders.timeEntries`. */

export const workOrderTimeEntries = {
  tab: 'Time tracking',
  loading: 'Loading time entries',
  loadError: 'Could not load the time entries of the work order.',
  empty: 'No time entries on the work order.',
  summary: {
    hours: 'Hours logged',
    entries: 'Entries',
    people: 'People',
    cost: 'Cost',
    unpriced: '{{hours}} without cost',
  },
  people: {
    caption: 'Hours and cost per person on the work order',
    title: 'By person',
  },
  entries: {
    caption: 'Time entries of the work order',
    title: 'Entries',
  },
  columns: {
    date: 'Date',
    person: 'Person',
    type: 'Type',
    category: 'Category',
    title: 'Title',
    task: 'Task',
    stage: 'Stage',
    time: 'Time',
    hours: 'Hours',
    entries: 'Entries',
    cost: 'Cost',
    unpricedHours: 'Hours without cost',
    notes: 'Note',
  },
  costUnavailable: 'Cost not available',
}
