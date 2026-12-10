/** Testi italiani condivisi dalle tre schede di "Limiti di spesa AI" (namespace `aiAssistantSpendLimits`). */
export const commonSection = {
  loadError: 'Non è stato possibile caricare i limiti di spesa.',
  saved: 'Limiti di spesa salvati.',
  saveError: 'Non è stato possibile salvare i limiti di spesa. Non è stato salvato nulla.',
  tabs: {
    company: 'Azienda',
    functions: 'Funzioni',
    users: 'Persone',
  },
  periodField: {
    label: 'Periodo',
    daily: 'Giornaliero',
    weekly: 'Settimanale',
    monthly: 'Mensile',
  },
  amountField: {
    invalidFor: 'Importo non valido: {{name}}.',
    placeholder: 'Nessun limite',
    invalid: 'Inserisci un importo in dollari, per esempio 25 o 25,50.',
  },
  nextReset: 'Prossimo azzeramento: {{date}} (ora italiana)',
  lastReset: {
    by: 'Ultimo azzeramento: {{name}}, {{date}} (ora italiana)',
    dateOnly: 'Ultimo azzeramento: {{date}} (ora italiana)',
    never: 'Mai azzerato a mano',
  },
  reset: {
    button: 'Azzera ora',
    buttonFor: 'Azzera ora: {{name}}',
    title: 'Azzerare la spesa di {{name}}?',
    description:
      'La spesa di {{name}} riparte da zero e l\'assistente torna a funzionare dal messaggio successivo. Il limite, lo storico dei costi e l\'azzeramento automatico non cambiano.',
    confirm: 'Azzera ora',
    cancel: 'Annulla',
    done: 'Spesa azzerata.',
    error: 'Non è stato possibile azzerare la spesa.',
  },
  actions: {
    save: 'Salva',
    saving: 'Salvataggio…',
  },
  leaveConfirm: {
    title: 'Modifiche non salvate',
    description: 'Hai modifiche non salvate in "Limiti di spesa AI". Se esci le perdi.',
    confirm: 'Esci senza salvare',
    cancel: 'Resta qui',
  },
}
