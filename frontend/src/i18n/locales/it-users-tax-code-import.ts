/** Caricamento dei codici fiscali degli utenti da file (spec 0468). */
export const usersTaxCodeImport = {
  action: 'Carica codici fiscali',
  title: 'Carica codici fiscali',
  description:
    'Il file deve avere le colonne ID utente, Nome e Codice fiscale. Vedrai prima un’anteprima, poi confermi.',
  file: 'File (csv, txt o xlsx)',
  previewing: 'Lettura del file in corso…',
  error: 'Impossibile leggere il file.',
  cancel: 'Annulla',
  confirm: 'Conferma',
  applying: 'Salvataggio…',
  done_one: '{{count}} codice fiscale salvato.',
  done_other: '{{count}} codici fiscali salvati.',
  summary: {
    rows: 'Righe nel file',
    added: 'Nuovi',
    replaced: 'Sostituiti',
    unchanged: 'Già presenti',
    skipped: 'Righe scartate',
  },
  issuesTitle_one: '{{count}} riga non verrà caricata',
  issuesTitle_other: '{{count}} righe non verranno caricate',
  changesTitle_one: '{{count}} codice fiscale da salvare',
  changesTitle_other: '{{count}} codici fiscali da salvare',
  nothingToWrite: 'Nessun codice fiscale da salvare.',
  columns: {
    row: 'Riga',
    user: 'Utente (ID)',
    reason: 'Motivo',
    old: 'Attuale',
    new: 'Nuovo',
  },
}
