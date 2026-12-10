/** Traduzioni italiane (namespace `aiAssistantRestrictions`, spec 0457): pagina "Permessi AI" (super-admin). */
export const aiAssistantRestrictions = {
  loadError: 'Non è stato possibile caricare i permessi AI.',
  saved: 'Permessi AI salvati.',
  saveError: 'Non è stato possibile salvare i permessi AI. Non è stato salvato nulla.',
  empty: 'Nessun risultato.',
  neverChanged: 'Mai modificato',
  lastChange: '{{name}}, {{date}}',
  tabs: {
    roles: 'Gruppi',
    users: 'Persone',
  },
  search: {
    label: 'Cerca per nome',
    placeholder: 'Cerca per nome',
  },
  columns: {
    name: 'Nome',
    roles: 'Ruoli',
    reset: 'Impostazioni proprie',
    read: 'Vieta lettura',
    create: 'Vieta inserimento',
    update: 'Vieta modifica',
    delete: 'Vieta cancellazione',
    lastChange: 'Ultima modifica',
  },
  actions: {
    save: 'Salva',
    saving: 'Salvataggio…',
  },
  roles: {
    hint: 'Con «Vieta lettura» spuntata le altre tre caselle risultano spuntate e bloccate; se la togli tornano com’erano.',
  },
  users: {
    hint: 'La casella mostra lo stato effettivo: un clic crea un’impostazione propria opposta a ciò che vedi, segnata dall’icona «Impostato per la persona». «Torna al gruppo» toglie le impostazioni proprie della riga.',
  },
  own: {
    mark: 'Impostato per la persona',
    backToGroup: 'Torna al gruppo',
    onlyOwn: 'Solo impostazioni proprie',
  },
  leaveConfirm: {
    title: 'Modifiche non salvate',
    description: 'Hai modifiche non salvate in «Permessi AI». Se esci le perdi.',
    confirm: 'Esci senza salvare',
    cancel: 'Resta qui',
  },
}
