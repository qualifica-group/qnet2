/** Loading the users' tax codes from a file (spec 0468). */
export const usersTaxCodeImport = {
  action: 'Upload tax codes',
  title: 'Upload tax codes',
  description:
    'The file must have the columns ID utente, Nome and Codice fiscale. You will see a preview first, then confirm.',
  file: 'File (csv, txt or xlsx)',
  previewing: 'Reading the file…',
  error: 'Unable to read the file.',
  cancel: 'Cancel',
  confirm: 'Confirm',
  applying: 'Saving…',
  done_one: '{{count}} tax code saved.',
  done_other: '{{count}} tax codes saved.',
  summary: {
    rows: 'Rows in the file',
    added: 'New',
    replaced: 'Replaced',
    unchanged: 'Already present',
    skipped: 'Rows left out',
  },
  issuesTitle_one: '{{count}} row will not be loaded',
  issuesTitle_other: '{{count}} rows will not be loaded',
  changesTitle_one: '{{count}} tax code to save',
  changesTitle_other: '{{count}} tax codes to save',
  nothingToWrite: 'No tax code to save.',
  columns: {
    row: 'Row',
    user: 'User (ID)',
    reason: 'Reason',
    old: 'Current',
    new: 'New',
  },
}
