import { customFields } from './it-custom-fields'
import { costTypes } from './it-cost-types'
import { absences } from './it-absences'

/**
 * Localized labels for backend domain enums. Keyed by the snake_case enum key
 * (config/config.php → form_enums) then by the enum value. The frontend owns
 * these labels; the backend only supplies which values/colors/icons exist.
 *
 * Extracted from `it.ts` to keep that file within the engineering size limits
 * (see `.claude/rules/engineering.md` §6). Public API of `it.ts` is unchanged.
 */
export const enums = {
  // Catalogo dei tipi di campo condiviso da attributi e campi personalizzati
  // (config/custom-fields.php, non un enum PHP). Alias della copy di
  // `customFields`: una sola sorgente per le 13 etichette.
  custom_field_type: customFields.types,
  // Spec 0249: one source with the cost type detail/form (`costTypes.nature`).
  cost_type_nature: costTypes.nature,
  locale: {
    en: 'Inglese',
    it: 'Italiano',
  },
  // Modalità di gestione delle righe Categoria Prodotto su una scheda (spec
  // 0077). Etichette CORTE: sono la pill della griglia e le voci del Set
  // Filter, non il select del form (che ne usa una versione esplicativa).
  category_management_mode: {
    single: 'Singola',
    multiple: 'Multipla',
  },
  // Moduli in cui si usa un ramo di categorie (spec 0389).
  category_usage_area: {
    all: 'Tutti i moduli',
    requests: 'Gestione Richieste / Iscritti',
    opportunities: 'Opportunità / Offerte',
  },
  personal_data_type: {
    individual: 'Persona fisica',
    company: 'Azienda',
  },
  lead_lifecycle_status: {
    not_associated: 'Non associato',
    associated: 'Associato',
    converted_to_opportunity: 'Convertito in opportunità',
  },
  gender: {
    male: 'Maschio',
    female: 'Femmina',
  },
  contact_type: {
    phone: 'Telefono',
    fax: 'Fax',
    email: 'Email',
    pec: 'PEC',
    website: 'Sito web',
  },
  notification_level: {
    info: 'Info',
    success: 'Successo',
    warning: 'Avviso',
    error: 'Errore',
  },
  // Stato letta/non letta (spec 0150), derivato da `read_at`.
  notification_status: {
    unread: 'Non letta',
    read: 'Letta',
  },
  // Stato rata e scadenza derivata (spec 0197 D-9): unica fonte per celle, filtri colonna e dettaglio fattura.
  installment_status: {
    unpaid: 'Da incassare',
    paid: 'Incassata',
  },
  // Stato rata passiva (spec 0211 D-4) e tipo documento passivo.
  write_off_reason: {
    rounding: 'Abbuono',
    bad_debt: 'Stralcio',
  },
  invoice_payment_status: {
    paid: 'Pagata',
    not_due: 'Non scaduta',
    overdue: 'Scaduta',
    seriously_overdue: 'Gravemente scaduta',
  },
  purchase_installment_status: {
    unpaid: 'Da pagare',
    paid: 'Pagata',
  },
  purchase_invoice_type: {
    proforma: 'Proforma',
    invoice: 'Fattura',
    payslip: 'Cedolino',
  },
  // Provvigioni agenti (spec 0212): mandato ENASARCO, tipo movimento, ruolo/tipo destinatario, stato.
  enasarco_mandate_type: {
    mono: 'Monomandatario',
    pluri: 'Plurimandatario',
  },
  commission_accrual_type: {
    ACCRUAL: 'Maturato',
    REVERSAL: 'Storno',
    ADJUSTMENT: 'Rettifica',
  },
  commission_recipient_role: {
    COMMERCIAL: 'Commerciale',
    COMMERCIAL_PARTNER: 'Partner commerciale',
    REPORTER: 'Segnalatore',
    SUPERVISOR: 'Supervisore',
  },
  commission_settlement_status: {
    DRAFT: 'Bozza',
    ISSUED: 'Emesso',
    DOCUMENT_RECEIVED: 'Documento ricevuto',
    APPROVED: 'Approvato',
    CANCELLED: 'Annullato',
  },
  commission_recipient_kind: {
    referent: 'Referente',
    user: 'Utente',
  },
  commission_accrual_status: {
    open: 'Aperto',
    draft: 'In bozza',
    issued: 'Liquidato',
    settled_externally: 'Liquidato esternamente',
  },
  installment_overdue: {
    yes: 'Sì',
    no: 'No',
  },
  // Profilo di impiego utente (spec 0015).
  relationship_type: {
    employee: 'Dipendente',
    self_employed: 'Partita IVA',
    intern: 'Tirocinante',
    other: 'Altro',
  },
  // Working time of a contract condition (spec 0291).
  working_time: {
    full_time: 'Full time',
    part_time: 'Part time',
  },
  employment_status: {
    employed: 'In forza',
    terminated: 'Cessato',
  },
  // Ambito di contatto del referente (spec 0016).
  referent_contact_scope: {
    internal: 'Interno',
    external: 'Esterno',
  },
  // Classificazione del prodotto (spec 0017).
  product_type: {
    SERVICE: 'Servizio',
    PHYSICAL: 'Bene fisico',
  },
  // Utilizzo del prodotto nell'offerta (spec 0142).
  product_usage: {
    SALE: 'Vendibile',
    COST: 'Utilizzabile come costo',
    INTERNAL: 'Uso interno',
  },
  // Tipo di movimento di magazzino e stato della giacenza (spec 0307).
  stock_movement_type: {
    LOAD: 'Carico',
    UNLOAD: 'Scarico',
    TRANSFER: 'Trasferimento',
    ASSIGN: 'Assegnazione',
    RETURN: 'Restituzione',
    ADJUSTMENT: 'Rettifica',
  },
  stock_holder: {
    FREE: 'Libera',
    ASSIGNED: 'Assegnata',
  },
  // Stato convenzione anagrafica (spec 0020).
  agreement_status: {
    negotiating: 'In trattativa',
    rejected: 'Respinta',
    agreed: 'Concordata',
  },
  // Classe dimensionale anagrafica (spec 0020).
  size_class: {
    micro: 'Micro',
    small: 'Piccola',
    medium: 'Media',
    large: 'Grande',
  },
  // Stato di una richiesta di assenza (spec 0278): badge delle griglie richieste, stesse etichette di `absences.status`.
  absence_request_status: absences.status,
  // Stato di una richiesta di modifica campo (spec 0078).
  field_change_request_status: {
    pending: 'In attesa',
    approved: 'Approvata',
    rejected: 'Rifiutata',
  },
  // Stato di una import run (badge dello storico import).
  import_status: {
    validating: 'In validazione',
    awaiting_confirmation: 'In attesa di conferma',
    analyzing: 'Analisi',
    configuring: 'Configurazione',
    staging: 'Preparazione',
    reviewing: 'Revisione',
    processing: 'Elaborazione',
    completed: 'Completato',
    failed: 'Fallito',
  },
  // Tipo commessa (spec 0093), colonna badge `type` della griglia Commesse.
  work_order_type: {
    processing: 'Lavorazione',
    project: 'Progetto',
  },
  // Stato commessa (spec 0395, fase del vecchio QNet): colonna `status` e badge del dettaglio, con le parole
  // della colonna e del dettaglio del vecchio QNet (i tab hanno le loro, in `workOrders.workPhaseTabs`).
  work_order_work_phase: {
    to_plan: 'In programmazione',
    in_progress: 'In lavorazione',
    completed: 'Chiusa',
    cancelled: 'Annullata',
    terminated: 'Disdetta',
  },
  // Provenienza di un cambio di stato della commessa (spec 0459 D-2), mostrata nello "Storico stati" e nel filtro del dominio.
  work_order_phase_change_origin: {
    app: 'Registrato da QNet',
    recovered: 'Recuperata dallo storico',
    legacy_log: 'Storico QNet precedente',
    legacy_date: 'Data QNet precedente',
  },
  // Stato proforma della commessa (spec 0407), valori del filtro della colonna "€".
  work_order_proforma_status: {
    none: 'Non richiesta',
    pending: 'Richiesta',
    issued: 'Emessa',
  },
  // Filtri avanzati della tabella Task (spec 0147), come nella board della commessa.
  task_list_status: {
    open: 'Aperti',
    completed: 'Completati',
    blocked: 'Bloccati',
    all: 'Tutti',
    in_validation: 'In validazione',
  },
  task_due_window: {
    today: 'Oggi',
    overdue: 'Scadute',
    this_week: 'Questa settimana',
    /** Spec 0156 D-1. */
    this_month: 'Questo mese',
  },
  task_assignment_scope: {
    assigned_to_me: 'Assegnati a me',
    requested_by_me: 'Richiesti da me',
    assigned_by_me: 'Assegnati da me',
    created_by_me: 'Creati da me',
    observed_by_me: 'Osservati da me',
    all: 'Tutti',
    visible: 'Tutti i visibili',
  },
  // Spec 0284: esito di una formazione del personale (griglia, filtro, dettaglio, form).
  staff_training_outcome: {
    passed: 'Superato',
    failed: 'Non superato',
  },
}
