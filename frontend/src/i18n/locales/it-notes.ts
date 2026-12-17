/**
 * Dominio Note (spec 0052): feature agnostica di note collaborative con
 * menzioni, montata da qualunque modulo host tramite `NotesSection`. File
 * satellite per mantenere `it.ts` entro i limiti dimensionali (vedi
 * `.claude/rules/engineering.md` §6).
 */

export const notes = {
  scope: {
    all: 'Tutte le note',
    general: 'Note generali',
    filterLabel: 'Filtra le note per offerta',
    targetLabel: 'Destinazione della nota',
    generalBadge: 'Generale',
  },
  section: {
    title: 'Note',
    description: 'Discuti il record con i colleghi: usa @ per menzionarli.',
    loadError: 'Impossibile caricare le note.',
    empty: 'Nessuna nota. Scrivi la prima per iniziare la discussione.',
  },
  subject: {
    label: 'Record su cui stai scrivendo',
    types: {
      'request-management': 'Opportunità',
      'enrollee-management': 'Opportunità',
      tasks: 'Task',
      'work-orders': 'Commessa',
      'proforma-requests': 'Richiesta proforma',
      registries: 'Anagrafica',
      referents: 'Referente',
      'purchase-requests': 'RDA',
    },
    fields: {
      status: 'Stato',
      due_date: 'Scadenza',
      quote: 'Offerta',
      quote_status: 'Stato offerta',
      opportunity: 'Opportunità',
      work_order: 'Commessa',
      registry: 'Anagrafica',
      vat_number: 'P.IVA',
      phone: 'Telefono',
      email: 'Email',
      referent: 'Referente',
      referent_phone: 'Tel. referente',
      referent_email: 'Email referente',
      supplier: 'Fornitore',
      customer: 'Cliente',
      registries: 'Anagrafiche',
    },
  },
  list: {
    loadMore: 'Carica altre',
    replyCount_one: '{{count}} risposta',
    replyCount_other: '{{count}} risposte',
  },
  item: {
    edited: '(modificato)',
    replyAction: 'Rispondi',
    editAction: 'Modifica nota',
    deleteAction: 'Elimina nota',
    deleteConfirm: "La nota sparirà dall'elenco. Le eventuali risposte restano nascoste insieme ad essa.",
  },
  composer: {
    placeholder: 'Scrivi una nota, usa @ per menzionare un collega…',
    bodyRequired: 'Scrivi qualcosa prima di inviare.',
    bodyTooLong: 'La nota può contenere al massimo {{count}} caratteri.',
    genericError: 'Invio non riuscito. Riprova.',
    send: 'Invia',
    save: 'Salva',
    hint: 'Digita @ per menzionare un collega',
    charactersLeft_one: '{{count}} carattere rimasto',
    charactersLeft_other: '{{count}} caratteri rimasti',
  },
  mentionPicker: {
    label: 'Utenti selezionabili',
    title: 'Menziona un collega',
    hint: 'Tab o Invio per inserire',
    empty: 'Nessun utente corrispondente',
  },
  mentionOutside: {
    toggle: 'Menziona chiunque',
    noModuleAccess: 'Riceverà la notifica ma non potrà aprire il record',
    willJoin: {
      participant: 'Verrà aggiunto come Partecipante',
      watcher: 'Verrà aggiunto come Osservatore',
      account_manager: 'Verrà aggiunto come Gestore Account',
    },
    summary: {
      participant_one: 'Verrà aggiunto come Partecipante',
      participant_other: 'Verranno aggiunti come Partecipanti',
      watcher_one: 'Verrà aggiunto come Osservatore',
      watcher_other: 'Verranno aggiunti come Osservatori',
      account_manager_one: 'Verrà aggiunto come Gestore Account',
      account_manager_other: 'Verranno aggiunti come Gestori Account',
    },
    enlisted: {
      participant: 'Aggiunti come Partecipanti: {{names}}',
      watcher: 'Aggiunti come Osservatori: {{names}}',
      account_manager: 'Aggiunti come Gestori Account: {{names}}',
    },
    confirm: {
      title: {
        participant_one: '{{names}} non vede ancora questa commessa',
        participant_other: '{{names}} non vedono ancora questa commessa',
        watcher_one: '{{names}} non vede ancora questo task',
        watcher_other: '{{names}} non vedono ancora questo task',
        account_manager_one: '{{names}} non vede ancora questa richiesta',
        account_manager_other: '{{names}} non vedono ancora questa richiesta',
      },
      intro: 'Inviando la nota:',
      join: {
        participant: 'Inserimento tra i Partecipanti della commessa, al primo posto libero.',
        watcher: 'Inserimento tra gli Osservatori del task.',
        account_manager:
          "Inserimento tra i Gestori Account dell'offerta {{quote}} (mai come Operatore) e, se manca, anche tra quelli dell'opportunità.",
      },
      access: {
        participant: 'Accesso alla commessa, con lettura e scrittura delle note.',
        watcher: 'Accesso al task, anche se privato, con lettura e scrittura delle note.',
        account_manager: 'Accesso alla richiesta in Gestione Richieste, con lettura e scrittura delle note.',
      },
      notified: 'Notifica della menzione, come per ogni collega menzionato.',
      permanent: "Togliere la menzione in seguito non annulla l'inserimento: va tolto a mano dal record.",
      submit: 'Invia e aggiungi',
    },
  },
}
