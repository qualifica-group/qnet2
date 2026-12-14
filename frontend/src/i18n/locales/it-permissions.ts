/**
 * Catalogo permessi (italiano): verbi delle azioni, nomi dei moduli assegnabili
 * e stringhe dell'esploratore permessi del form Ruolo (spec 0076). Estratto da
 * `it.ts` per rientrare nei limiti dimensionali (vedi
 * `.claude/rules/engineering.md` §6), mirror di `en-permissions.ts`.
 *
 * Le chiavi di `resources` combaciano coi prefissi di permesso reali
 * (`backend/config/authorization.php`, `AssignablePermissionCatalogue`), letti
 * a lookup diretto da `resourceLabel()`/`abilityLabel()`
 * (`features/roles/permission-labels.ts`): nessuna mappa aggiuntiva lato client.
 * I nomi riusano testualmente le label già scelte in `it-navigation.ts` per lo
 * stesso modulo, per evitare due nomi diversi per la stessa cosa nella UI.
 */

export const permissions = {
  abilities: {
    viewAny: 'Visualizza elenco',
    view: 'Visualizza',
    create: 'Crea',
    update: 'Modifica',
    delete: 'Elimina',
    export: 'Esporta',
    import: 'Importa',
    viewActivity: 'Visualizza attività',
    // Azioni oltre il CRUD/export/import/viewActivity di BasePolicy, esposte
    // solo da alcune policy (es. ContractPolicy, RequestManagementPolicy).
    validate: 'Valida',
    terminate: 'Termina',
    program: 'Programma',
    changeStatus: 'Cambia stato',
    use: 'Usare',
    reactivate: 'Riapri',
    viewAll: 'Visualizza tutti',
    // Spec 0105: terzo livello di visibilità di Gestione Richieste — le
    // richieste delle sedi di appartenenza, anche senza esserne il gestore.
    viewSite: 'Visualizza per sede',
    // Spec 0165: solo Gestione Iscritti — gli iscritti della propria sede
    // fisica (non delle sedi remote), oltre a quelli di cui si è operatore.
    viewPrimarySite: 'Visualizza sede fisica',
    // Spec 0340: i record che rientrano nell'ambito di assegnazione, in qualunque sede.
    viewCompetence: 'Visualizza per competenza',
    // Spec 0446: i record in cui e' nel team un sottoposto dell'organigramma.
    viewTeam: 'Visualizza team',
    viewDocuments: 'Visualizza documenti',
    // Oltre il CRUD di BasePolicy: l'atto da supervisore di assegnare
    // l'Operatore (GA2) in creazione (direttiva utente 2026-07-29).
    assignOperator: 'Assegna operatore',
    // Direttiva utente 2026-09-08: terzo stato del blocco Team del pannello
    // "Lavora" — squadra visibile, membri già assegnati congelati, sola aggiunta.
    appendTeamMember: 'Aggiungi al team',
    // Spec 0404 B-D1: spostare l'offerta su un'altra anagrafica.
    transferRegistry: 'Trasferisci ad altra anagrafica',
    // Spec 0404 E-D2: scrivere su un'offerta a contratto (congelata).
    updateContracted: 'Modifica offerte a contratto',
    impersonate: 'Impersona',
    // Ability non canoniche introdotte dalla spec 0078: `manage` governa
    // l'approvazione/rifiuto di una richiesta di modifica campo
    // (FieldChangeRequestPolicy); `updateSource` governa la scrittura
    // diretta del campo protetto "Fonte" di Gestione Richieste su
    // ciascuno dei suoi tre canali di scrittura (RequestManagementPolicy,
    // generato come `request-management.updateSource`).
    // Spec 0429: manual approval/rejection of document request items.
    review: 'Revisionare',
    manage: 'Gestire',
    updateSource: 'Modificare la Fonte',
    // Spec 0116: matrice per ruolo sul record del modulo Task. `manageAll` e'
    // il permesso "gestore" (D-2, distinto da `viewAll`); `complete`/`block`
    // governano le azioni di dominio omonime; `validate` riusa l'ability
    // gia' dichiarata sopra per i contratti.
    manageAll: 'Gestisci tutto',
    complete: 'Completa',
    block: 'Blocca',
    // Spec 0126 D-2: consente di eliminare le note altrui (NotePolicy::abilities()).
    deleteAny: 'Elimina note altrui',
    // Spec 0158 D-3: pubblicare una vista di filtri come condivisa (`table-filter-views.publish`).
    publish: 'Pubblica filtri condivisi',
    // Spec 0175 D-14: tab Email della commessa (storico) e composer di invio,
    // oltre al CRUD di BasePolicy (`work-orders.viewEmails`/`sendEmail`).
    viewEmails: 'Vedere le email',
    sendEmail: 'Inviare email',
    // Spec 0352: "Richiedi aggiornamento" sulla commessa (`work-orders.requestUpdate`).
    requestUpdate: 'Richiedere aggiornamenti',
    revealCardNumber: 'Rivelare numero carta',
    collect: 'Registra incassi',
    // Spec 0243: fatture attive registrate.
    downgrade: 'Correggi/annulla registrazione',
    // Spec 0211: fatture passive.
    pay: 'Registra pagamenti',
    // Spec 0213: estratti provvigioni.
    issue: 'Emettere',
    cancel: 'Annullare',
    adjust: 'Gestire le rettifiche',
    // Spec 0208: richieste di acquisto (RDA).
    fulfill: 'Evadere le righe (ordinare, ricevere)',
    manageStatuses: 'Gestire qualsiasi stato riga',
    deleteLine: 'Eliminare le righe',
    close: 'Chiudere',
    // Spec 0210: ordini di acquisto (ODA).
    approve: 'Approvare',
    merge: 'Unificare',
    send: 'Inviare al fornitore',
    // Spec 0254: ricezioni e residui delle righe ODA.
    receive: 'Registrare ricezioni',
    // Spec 0201 D-10: tab Dati contrattuali della commessa e gestione dei pagamenti per riga.
    viewContractData: 'Vedere i dati contrattuali',
    viewInvoices: 'Vedere proforma e fatture',
    managePayments: 'Gestire i pagamenti',
    manageCompensation: 'Gestire i dati retributivi',
    manageOpeningBalance: 'Gestire il saldo di apertura',
    // Spec 0279: calendario delle assenze, tre livelli di visibilita'.
    calendarOwn: 'Calendario: solo le proprie',
    calendarAll: 'Calendario: di tutti',
    // Spec 0360 D-8: modificare (non rimuovere) le righe offerta assegnate a una commessa.
    updateLockedLines: 'Modificare righe assegnate a commessa',
    // Spec 0412: costi e margini dell'offerta (righe costo, riepilogo, colonne, statistiche).
    viewCosts: 'Vedere costi e margini',
    // Spec 0122 D-8: report mensile del segnatempo (`time-entries.exportMonthly`).
    exportMonthly: 'Esporta report mensile',
    // Spec 0444: report filtrato di tutti gli utenti attivi.
    exportActiveUsers: 'Esporta report filtrato di tutti gli utenti',
    // Spec 0460: costo delle attivita' del segnatempo.
    viewCost: 'Vedere il costo delle attività',
    // Spec 0413: notifiche delle attivita' del team su offerte, contratti e commesse.
    notifyTeam: 'Ricevere le notifiche del team',
    // Spec 0420: avviso quando si viene inseriti come Gestore Account o Supervisore.
    notifyAssignment: 'Ricevere la notifica di assegnazione',
    notifyAssignmentEmail: "Ricevere l'email di assegnazione",
  },
  resources: {
    users: 'Utenti',
    roles: 'Ruoli',
    // Sub-entità non assegnabili dal form Ruolo (governate dalla matrice
    // campi del modulo padre), ma i cui permessi restano nel catalogo DB.
    addresses: 'Indirizzi',
    contacts: 'Contatti',
    personal_data: 'Dati anagrafici',
    // Moduli permission-only senza voce di menu (area `shared`).
    attachments: 'Allegati',
    notes: 'Note',
    attributes: 'Attributi',
    'business-functions': 'Funzioni aziendali',
    campaigns: 'Campagne',
    'commission-configurations': 'Configuratore Commissioni',
    companies: 'Società aziendali',
    'company-sites': 'Società sedi',
    'contract-statuses': 'Stati Contratto',
    'quote-system-statuses': 'Stati di sistema offerta',
    contracts: 'Contratti',
    'custom-fields': 'Campi personalizzati',
    'document-layouts': 'Layout',
    // Spec 0175: tabelle di appoggio del composer email della commessa.
    'email-templates': 'Modelli email',
    'document-bundles': 'Modelli documenti',
    // Spec 0130: sottoinsieme validato/chiuso-vinto di Gestione Richieste, permessi propri.
    'agent-sales-report': 'Report Vendite Agenti',
    'enrollee-management': 'Gestione Iscritti',
    'field-change-requests': 'Richieste di modifica',
    leads: 'Lead',
    'operational-sites': 'Sedi operative',
    opportunities: 'Opportunità',
    'payment-methods': 'Modalità di Pagamento',
    'pipeline-statuses': 'Stati progetto/campagna',
    'product-categories': 'Categorie Prodotto',
    products: 'Prodotti',
    projects: 'Progetti',
    'quote-workflows': 'Configuratore Stati Offerta',
    quotes: 'Offerte',
    'referent-types': 'Tipi referente',
    referents: 'Referenti',
    registries: 'Anagrafiche',
    'request-management': 'Gestione Richieste',
    'reward-statuses': 'Stati Buoni Collegati',
    'work-order-payment-statuses': 'Stati pagamento commessa',
    'work-order-workflows': 'Configuratore Stati Commessa',
    'reward-types': 'Buoni, Premi e Incentivi',
    'rewarded-referents': 'Referenti con Buoni',
    sectors: 'Settori',
    sources: 'Fonti',
    tags: 'Tag',
    'units-of-measure': 'Unita di Misura',
    'financial-accounts': 'Gestione Conti',
    'treasury-movements': 'Movimenti di tesoreria',
    'treasury-types': 'Sottoconti finanziari',
    'document-requests': 'Richieste documenti',
    'proforma-requests': 'Richieste Proforma',
    'purchase-requests': 'Richieste di acquisto (RDA)',
    'purchase-orders': 'Ordini di acquisto (ODA)',
    'cost-types': 'Tipi di costo',
    'chart-accounts': 'Piano dei conti',
    'revenue-types': 'Tipi di ricavo',
    'contract-types': 'Tipologie contrattuali',
    'job-roles': 'Mansioni',
    'job-activities': 'Attività',
    'org-chart': 'Organigramma',
    'staff-trainings': 'Formazione',
    'staff-courses': 'Corsi',
    'user-skills': 'Competenze',
    skills: 'Catalogo competenze',
    stock: 'Dotazioni',
    'purchase-request-priorities': 'Priorità RDA',
    'purchase-order-statuses': 'Stati ODA',
    'purchase-request-line-statuses': 'Stati righe RDA',
    'invoice-tags': 'Tag fattura',
    invoices: 'Fatture Attive',
    'invoice-installments': 'Scadenze',
    ledger: 'Partitario',
    'purchase-invoices': 'Fatture Passive',
    'purchase-invoice-installments': 'Scadenze Passive',
    // Spec 0212: provvigioni agenti.
    'agent-fiscal-profiles': 'Profili fiscali agenti',
    'commission-accruals': 'Maturato provvigioni',
    'commission-settlements': 'Estratti provvigioni',
    'enasarco-parameters': 'Parametri ENASARCO',
    'payroll-costs': 'Costi del personale',
    'product-typologies': 'Tipologie Prodotto',
    // Modulo Task e i suoi cinque configuratori (spec 0101).
    tasks: 'Task',
    'task-statuses': 'Stati Task',
    'task-types': 'Tipologie Task',
    'task-categories': 'Categorie Task',
    'support-topics': 'Assistenza tecnica',
    'task-priorities': 'Priorità Task',
    'task-importances': 'Importanza Task',
    'task-templates': 'Modelli di Task',
    'vat-rates': 'IVA',
    // Spec 0158: modulo permission-only, trasversale a tutte le tabelle (filtri personalizzati/viste salvate).
    'table-filter-views': 'Filtri salvati',
    // Permission-only: vedere l'old id (ID legacy) in griglie e schede (`legacy-ids.view`).
    'legacy-ids': 'ID legacy',
    // Spec 0122: modulo Segnatempo.
    'time-entries': 'Segnatempo',
    // Spec 0347: assistente AI (permesso unico `ai-assistant.use`).
    'ai-assistant': 'Assistente AI',
  },
  areas: {
    // Area finale dell'albero: moduli permission-only assegnabili ma senza
    // voce di menu propria (`notes`, `attachments` — spec 0076).
    shared: 'Trasversali',
  },
}

/** Stringhe UI dell'esploratore permessi a due pannelli del form Ruolo (spec 0076). */
export const permissionExplorer = {
  searchPlaceholder: 'Cerca moduli o permessi…',
  searchLabel: 'Cerca nel catalogo permessi',
  searchEmpty: 'Nessun modulo o permesso trovato.',
  actionsHeading: 'Azioni',
  fieldsHeading: 'Campi',
  nativeFieldsLabel: 'Nativi',
  customFieldsLabel: 'Personalizzati',
  // Contatore selezionati/totali, sia per area/modulo sia globale.
  selectionCount: '{{selected}}/{{total}}',
  selectAllArea: 'Seleziona area',
}
