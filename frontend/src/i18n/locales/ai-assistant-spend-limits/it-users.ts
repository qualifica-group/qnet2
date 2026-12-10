/** Testi italiani della scheda "Persone". */
export const usersSection = {
  users: {
    defaultAmount: 'Limite di spesa per ogni persona',
    defaultHint: 'Quanto può spendere ogni persona nel periodo se non ha un limite proprio e nessuna delle sue funzioni ne dà uno. Lascia vuoto per nessun limite; con 0 l\'assistente non è disponibile.',
    hint: 'Il limite proprio prevale su quello generale e su quelli delle funzioni; toglilo per tornare a questi. Il limite in vigore e la sua origine seguono ciò che scrivi.',
    search: { label: 'Cerca per nome', placeholder: 'Cerca per nome' },
    onlyOwn: 'Solo con limite proprio',
    empty: 'Nessuna persona da mostrare.',
    ownFor: 'Limite proprio di {{name}}',
    noFunctions: 'Nessuna funzione',
    noLimit: 'Nessun limite',
    lastReset: { by: '{{name}}, {{date}}', dateOnly: '{{date}}', never: 'Mai' },
    origin: {
      own: 'Limite proprio',
      function: 'Limite di {{name}}',
      default: 'Limite generale',
      none: 'Nessun limite',
    },
    columns: {
      name: 'Persona',
      functions: 'Funzioni',
      own: 'Limite proprio',
      effective: 'Limite in vigore',
      origin: 'Origine',
      spent: 'Speso',
      nextReset: 'Prossimo azzeramento',
      lastReset: 'Ultimo azzeramento',
      reset: 'Azzeramento',
    },
  },
}
