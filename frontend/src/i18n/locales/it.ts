import { common } from './it-common'
import { appVersion, config, theme } from './it-app-shell'
import type { TranslationResources } from '@/i18n/locales/en'
import { navigation } from './it-navigation'
import { settings } from './it-settings'
import { personalData, personalDataFieldLabels } from './it-personal-data'
import { enums } from './it-enums'
import { companies } from './it-companies'
import { companySites } from './it-company-sites'
import { operationalSites } from './it-operational-sites'
import { imports } from './it-imports'
import { activityLog } from './it-activity-log'
import { attachments } from './it-attachments'
import { filePreview } from './it-file-preview'
import { exports } from './it-exports'
import { exportRuns } from './it-export-runs'
import { table } from './it-table'
import { identityDuplicates } from './it-identity-duplicates'
import { referents, referentTypes } from './it-referents'
import { registries } from './it-registries'
import { attributes, productCategories, products } from './it-products'
import { customFields } from './it-custom-fields'
import { sectors } from './it-sectors'
import { accounting } from './it-accounting'
import { purchaseRequestLines, purchaseRequests } from './it-purchase-requests'
import { purchaseRequestPriorities } from './it-purchase-request-priorities'
import { purchaseOrderStatuses } from './it-purchase-order-statuses'
import { purchaseRequestLineStatuses } from './it-purchase-request-line-statuses'
import { purchaseOrders } from './it-purchase-orders'
import { purchaseOrderForm } from './it-purchase-order-form'
import { purchaseOrderActions } from './it-purchase-order-actions'
import { sources } from './it-sources'
import { recordMerge } from './it-record-merge'
import { vatRates } from './it-vat-rates'
import { unitsOfMeasure } from './it-units-of-measure'
import { chartOfAccounts } from './it-chart-of-accounts'
import { revenueTypes } from './it-revenue-types'
import { costTypes } from './it-cost-types'
import { hr } from './it-hr'
import { productTypologies } from './it-product-typologies'
import { tags } from './it-tags'
import { pipelineStatuses } from './it-pipeline-statuses'
import { projects } from './it-projects'
import { campaigns } from './it-campaigns'
import { leads } from './it-leads'
import { opportunities } from './it-opportunities'
import { productLines } from './it-product-lines'
import { quoteWorkflows } from './it-quote-workflows'
import { workOrderWorkflows } from './it-work-order-workflows'
import { workflowStatuses } from './it-workflow-statuses'
import { quotes } from './it-quotes'
import { quotesWithOpportunity } from './it-quotes-with-opportunity'
import { contractStatuses } from './it-contract-statuses'
import { quoteSystemStatuses } from './it-quote-system-statuses'
import { contracts } from './it-contracts'
import { workOrders } from './it-work-orders'
import { tree } from './it-tree'
import { outboundEmails } from './it-outbound-emails'
import { emailTemplates } from './it-email-templates'
import { documentBundles } from './it-document-bundles'
import { documentChecklists } from './it-document-checklists'
import { documentRequests } from './it-document-requests'
import { documentChecklistCategories } from './it-document-checklist-categories'
import { taskTemplates } from './it-task-templates'
import { supportTopics } from './it-support-topics'
import { supportRequests } from './it-support-requests'
import { tasks } from './it-tasks'
import { timeEntries } from './it-time-entries'
import {
  taskCategories,
  taskImportances,
  taskPriorities,
  taskStatuses,
  taskTypes,
} from './it-task-lookups'
import { commissionConfigurations } from './it-commission-configurations'
import { rewardTypes } from './it-reward-types'
import { rewardStatuses } from './it-reward-statuses'
import { workOrderPaymentStatuses } from './it-work-order-payment-statuses'
import { rewardedReferents } from './it-rewarded-referents'
import { documentLayouts } from './it-document-layouts'
import { dashboard } from './it-dashboard'
import { workOrderPage } from './it-work-order-page'
import { workOrderPhaseChanges } from './it-work-order-phase-changes'
import { agentSalesReport } from './it-agent-sales-report'
import { requestManagement } from './it-request-management'
import { categoryTabs } from './it-category-tabs'
import { requestStatisticsColumns } from './it-request-statistics-columns'
import { requestStatisticsFormatRules } from './it-request-statistics-format-rules'
import { enrolleeManagement } from './it-enrollee-management'
import { fieldChangeRequests } from './it-field-change-requests'
import { notes } from './it-notes'
import { richText } from './it-rich-text'
import { notifications } from './it-notifications'
import { leadImports } from './it-lead-imports'
import { businessFunctions } from './it-business-functions'
import { moduleStats, statsPanel } from './it-stats'
import { impersonation } from './it-impersonation'
import { usersDetailActions } from './it-users-detail-actions'
import { usersTaxCodeImport } from './it-users-tax-code-import'
import { permissions, permissionExplorer } from './it-permissions'
import {
  usersAssignment,
  usersColumnsEmployment,
  usersDetailEmployment,
  usersFormEmployment,
  usersFormEmploymentSections,
} from './it-users-employment'
import { help } from './it-help'
import { apiIntegrations } from './it-api-integrations'
import { apiClients } from './it-api-clients'
import { aiAssistant } from './it-ai-assistant'

export const it: TranslationResources = {
  common,
  config,
  appVersion,
  navigation,
  theme,
  actions: {
    view: 'Visualizza',
    edit: 'Modifica',
    delete: 'Elimina',
    duplicate: 'Duplica',
    clone: 'Clona',
    activity: 'Attività',
    convertToOpportunity: 'Converti in Opportunità',
    documents: 'Documenti',
    notes: 'Note',
    impersonate: 'Impersona',
    layout: 'Layout attributi',
    generatePdf: 'Scarica preventivo',
    openContract: 'Apri contratto',
    transferContact: 'Trasferisci contatto',
    forceClose: 'Chiusura forzata',
    reopen: 'Riapri',
  },
  table,
  statsPanel,
  users: {
    stats: moduleStats.users,
    taxCodeImport: usersTaxCodeImport,
    title: 'Utenti',
    subtitle: 'Sfoglia, filtra e gestisci gli utenti della tua applicazione.',
    forbidden: 'Non hai i permessi per visualizzare gli utenti.',
    columns: {
      id: 'ID',
      avatar: 'Avatar',
      name: 'Nome',
      email: 'Email',
      roles: 'Ruoli',
      locale: 'Lingua',
      is_active: 'Attivo',
      created_at: 'Creato il',
      user_type: 'Tipo',
      primary_address: 'Indirizzo principale',
      country: 'Paese',
      region: 'Regione',
      province: 'Provincia',
      city: 'Città',
      primary_contact: 'Contatti principali',
      ...usersColumnsEmployment,
    },
    // Configurazione di assegnazione (ambito di assegnazione + sedi), condivisa fra form e scheda.
    assignment: usersAssignment,
    detail: {
      title: 'Dettaglio utente',
      subtitle: "Dettaglio dell'utente selezionato, modificabile sul posto.",
      loadError: "Impossibile caricare l'utente. Riprova.",
      // Riga Password del dettaglio e della creazione (spec 0222).
      password: {
        label: 'Password',
        set: 'Impostata',
        pending: 'Primo accesso in sospeso',
        generated: 'Generata dal sistema e inviata per email',
      },
      // Primo accesso (spec 0177).
      pendingFirstAccess: 'In attesa di primo accesso',
      resendWelcome: 'Invia email di benvenuto',
      resendWelcomeConfirm: {
        title: "Inviare l'email di benvenuto?",
        description:
          "Verrà generata una nuova password e inviata a {{email}}. La password attuale non funzionerà più e le sessioni aperte verranno chiuse.",
      },
      resendWelcomeSuccess: 'Email di benvenuto inviata.',
      resendWelcomeError: "Impossibile inviare l'email di benvenuto. Riprova.",
      // Sezione Rapporto di lavoro in sola lettura (spec 0015).
      employment: usersDetailEmployment,
      actions: usersDetailActions,
    },
    form: {
      newUser: 'Nuovo utente',
      // Barra di identità del form (pill di stato accanto al titolo).
      header: { inactive: 'Non attivo' },
      avatarLabel: 'Avatar',
      createTitle: 'Crea utente',
      createSubtitle: 'Aggiungi un nuovo utente alla tua applicazione.',
      name: 'Nome',
      email: 'Email',
      locale: 'Lingua',
      roles: 'Ruoli',
      rolesPlaceholder: 'Seleziona i ruoli…',
      rolesSearch: 'Cerca ruoli…',
      rolesEmpty: 'Nessun ruolo trovato.',
      rolesError: 'Impossibile caricare i ruoli.',
      rolesRemove: 'Rimuovi ruolo',
      is_active: 'Attivo',
      isActiveHint: "Un account non attivo non può accedere.",
      newPassword: 'Nuova password',
      confirmPassword: 'Ripeti la password',
      passwordEditHint:
        "Lascia vuoto per mantenere la password attuale. La nuova password sarà provvisoria: al prossimo accesso l'utente dovrà sceglierne una nuova.",
      save: 'Salva',
      saving: 'Salvataggio…',
      cancel: 'Annulla',
      created: 'Utente creato con successo.',
      updated: 'Utente aggiornato con successo.',
      deleted: 'Utente eliminato con successo.',
      nameRequired: 'Il nome è obbligatorio.',
      nameMax: 'Il nome può contenere al massimo 255 caratteri.',
      emailRequired: "L'email è obbligatoria.",
      emailInvalid: 'Inserisci un indirizzo email valido.',
      passwordMinLength: 'La password deve avere almeno 8 caratteri.',
      confirmPasswordRequired: 'Conferma la password.',
      passwordsDontMatch: 'Le password non coincidono.',
      genericError: 'Si è verificato un errore. Riprova.',
      deleteError: "Impossibile eliminare l'utente. Riprova.",
      deleteForbidden: 'Non puoi eliminare questo utente.',
      leaveConfirm: {
        title: 'Uscire senza salvare?',
        description: "L'utente non è ancora stato creato: i dati inseriti andranno persi.",
        confirm: 'Esci senza salvare',
        cancel: 'Continua a compilare',
      },
      sections: {
        identity: { title: 'Anagrafica' },
        credentials: { title: 'Credenziali e accesso' },
        contacts: { title: 'Contatti' },
        addresses: { title: 'Indirizzi' },
        ...usersFormEmploymentSections,
      },
      // The personal-data card fields/sections (spec 0008), read by the role
      // field-permissions matrix (`fieldPermissionLabel('users', 'personal_data.*')`).
      personal_data: personalDataFieldLabels,
      // Campi del rapporto di lavoro (spec 0015): tab Profilo/Rapporto/Dati contrattuali.
      employment: usersFormEmployment,
    },
  },
  personalData,
  geo: {
    country: 'Paese',
    state: 'Regione',
    province: 'Provincia',
    city: 'Città',
    countryPlaceholder: 'Seleziona un paese',
    statePlaceholder: 'Seleziona una regione',
    provincePlaceholder: 'Seleziona una provincia',
    cityPlaceholder: 'Seleziona una città',
    empty: 'Nessuna opzione disponibile',
    error: 'Caricamento delle opzioni non riuscito.',
    search: 'Cerca',
    noMatch: 'Nessun risultato',
    retry: 'Riprova',
    // Scope geografico derivato (spec 0027 D-2): il livello più fine valorizzato.
    scope: {
      country: 'Nazionale',
      state: 'Regionale',
      province: 'Provinciale',
      city: 'Cittadino',
    },
  },
  roles: {
    title: 'Ruoli',
    subtitle: 'Sfoglia, filtra e gestisci i ruoli e i relativi permessi.',
    forbidden: 'Non hai i permessi per visualizzare i ruoli.',
    columns: {
      id: 'ID',
      name: 'Nome',
      permissions: 'Permessi',
      users_count: 'Utenti',
      created_at: 'Creato il',
    },
    detail: {
      title: 'Dettaglio ruolo',
      subtitle: 'Dettagli del ruolo selezionato.',
      loadError: 'Impossibile caricare il ruolo. Riprova.',
    },
    form: {
      newRole: 'Nuovo ruolo',
      createTitle: 'Crea ruolo',
      createSubtitle: 'Aggiungi un nuovo ruolo e scegli i suoi permessi.',
      name: 'Nome',
      permissions: 'Permessi',
      selectAll: 'Seleziona tutti',
      selectAllGlobal: 'Seleziona tutti i permessi',
      noPermissions: 'Nessun permesso disponibile da assegnare.',
      users: 'Membri',
      usersPlaceholder: 'Seleziona utenti…',
      usersSearch: 'Cerca utenti…',
      usersEmpty: 'Nessun utente trovato.',
      usersError: 'Impossibile caricare gli utenti.',
      usersRemove: 'Rimuovi membro',
      save: 'Salva',
      saving: 'Salvataggio…',
      cancel: 'Annulla',
      created: 'Ruolo creato con successo.',
      updated: 'Ruolo aggiornato con successo.',
      deleted: 'Ruolo eliminato con successo.',
      nameRequired: 'Il nome è obbligatorio.',
      nameMax: 'Il nome può contenere al massimo 255 caratteri.',
      genericError: 'Si è verificato un errore. Riprova.',
      deleteError: 'Impossibile eliminare il ruolo. Riprova.',
      sections: {
        details: {
          title: 'Dettagli ruolo',
        },
        permissions: {
          title: 'Permessi',
        },
      },
      leaveConfirm: {
        title: 'Uscire senza salvare?',
        description: 'Il ruolo non è ancora stato creato: i dati inseriti andranno persi.',
        confirm: 'Esci senza salvare',
        cancel: 'Continua a compilare',
      },
      advanced: 'Configurazione avanzata',
      advancedActions: 'Azioni aggiuntive',
    },
    fieldPermissions: {
      title: 'Permessi campi',
      visible: 'Visibile',
      editable: 'Modificabile',
      required: 'Obbligatorio',
      empty: 'Nessun campo disponibile da configurare.',
      loadError: 'Impossibile caricare il catalogo dei campi. Riprova.',
      mandatory: 'Obbligatorio per creare il record — non restringibile da un ruolo.',
    },
    // Esploratore permessi a due pannelli (spec 0076): albero area/modulo + dettaglio modulo.
    permissionExplorer,
  },
  companies: { ...companies, stats: moduleStats.companies },
  companySites: { ...companySites, stats: moduleStats.companySites },
  settings,
  notifications,
  avatar: {
    chooseImage: 'Scegli immagine',
    removeAvatar: 'Rimuovi',
    uploading: 'Caricamento…',
    invalidImage: "Scegli un'immagine JPEG, PNG, GIF o WebP.",
    imageTooLarge: "L'immagine può essere al massimo di 10 MB.",
    avatarUploadError: "Impossibile aggiornare l'avatar. Riprova.",
  },
  auth: {
    signInTitle: 'Accedi',
    brandClaim: 'Il tuo lavoro, in un posto solo.',
    brandSupport:
      'Preventivi, commesse e provvigioni in un unico flusso, dalla trattativa alla consegna.',
    showPassword: 'Mostra la password',
    hidePassword: 'Nascondi la password',
    signInSubtitle: 'Inserisci le tue credenziali per accedere.',
    email: 'Email',
    password: 'Password',
    signIn: 'Accedi',
    signingIn: 'Accesso in corso…',
    signOut: 'Esci',
    account: 'Account',
    invalidCredentials: 'Email o password non validi.',
    genericError: 'Si è verificato un errore. Riprova.',
    emailRequired: "L'email è obbligatoria.",
    emailInvalid: 'Inserisci un indirizzo email valido.',
    passwordRequired: 'La password è obbligatoria.',
    forgotPasswordLink: 'Password dimenticata?',
    forgotPasswordTitle: 'Reimposta la password',
    forgotPasswordSubtitle: 'Inserisci la tua email e ti invieremo un link di reset.',
    sendResetLink: 'Invia link di reset',
    sending: 'Invio in corso…',
    resetLinkSent: 'Se esiste un account con questa email, è stato inviato un link di reset.',
    backToSignIn: "Torna all'accesso",
    resetPasswordTitle: 'Imposta una nuova password',
    resetPasswordSubtitle: 'Scegli una nuova password per il tuo account.',
    newPassword: 'Nuova password',
    confirmPassword: 'Ripeti la password',
    resetPasswordSubmit: 'Reimposta password',
    resetting: 'Reimpostazione…',
    passwordResetSuccess: 'La tua password è stata reimpostata. Ora puoi accedere.',
    passwordsDontMatch: 'Le password non coincidono.',
    passwordMinLength: 'La password deve avere almeno 8 caratteri.',
    resetLinkInvalid: 'Questo link di reset non è valido o è scaduto. Richiedine uno nuovo.',
    tooManyRequests: 'Troppe richieste. Attendi un momento e riprova.',
    // Primo accesso (spec 0177).
    welcomeTitle: 'Benvenuto in QNet, {{name}}!',
    welcomeText: 'Per continuare devi scegliere una nuova password personale.',
    firstAccessSave: 'Salva password',
    firstAccessSaving: 'Salvataggio…',
    firstAccessSaved: 'Password aggiornata.',
  },
  authorization: {
    loadError: 'Impossibile caricare i permessi. Riprova.',
    fieldNotEditable: 'Questo campo non può essere modificato.',
    moreInfo: 'Maggiori informazioni',
  },
  permissions,
  enums,
  businessFunctions,
  operationalSites: { ...operationalSites, stats: moduleStats.operationalSites },
  imports,
  activityLog,
  exports,
  exportRuns,
  identityDuplicates,
  referents: { ...referents, stats: moduleStats.referents },
  referentTypes,
  recordMerge,
  registries: { ...registries, stats: moduleStats.registries },
  attributes,
  customFields,
  productCategories: { ...productCategories, stats: moduleStats.productCategories },
  sectors,
  products: { ...products, stats: moduleStats.products },
  sources,
  vatRates,
  unitsOfMeasure,
  costTypes,
  chartOfAccounts,
  revenueTypes,
  ...hr,
  ...accounting,
  purchaseRequests,
  purchaseRequestLines,
  purchaseRequestPriorities,
  purchaseOrderStatuses,
  purchaseRequestLineStatuses,
  purchaseOrders,
  purchaseOrderForm,
  purchaseOrderActions,
  productTypologies,
  tags,
  projects: { ...projects, stats: moduleStats.projects },
  pipelineStatuses,
  campaigns: { ...campaigns, stats: moduleStats.campaigns },
  leadImports,
  leads: { ...leads, stats: moduleStats.leads },
  opportunities: { ...opportunities, stats: moduleStats.opportunities },
  productLines,
  quoteWorkflows,
  workOrderWorkflows,
  workflowStatuses,
  quotes: { ...quotes, withOpportunity: quotesWithOpportunity, stats: moduleStats.quotes },
  contractStatuses,
  quoteSystemStatuses,
  contracts,
  workOrders,
  tree,
  // Spec 0431: the generic create page of "Commesse di Progetto" (module namespace).
  projectWorkOrders: { forbidden: 'Non hai i permessi per creare una commessa di progetto.' },
  outboundEmails,
  emailTemplates,
  documentBundles,
  documentChecklists,
  documentRequests,
  documentChecklistCategories,
  taskTemplates,
  tasks: { ...tasks, stats: moduleStats.tasks },
  taskStatuses,
  taskTypes,
  taskCategories,
  supportTopics,
  supportRequests,
  taskPriorities,
  taskImportances,
  timeEntries,
  commissionConfigurations,
  agentSalesReport,
  requestManagement,
  categoryTabs,
  requestStatisticsColumns,
  requestStatisticsFormatRules,
  enrolleeManagement,
  // Messaggi di validazione condivisi della mappa dinamica `attribute_values`
  // (spec 0084): namespace neutro riusato da ogni contesto che la raccoglie
  // (prodotto/opportunità/offerta) invece di uno per dominio.
  attributeValues: {
    validation: {
      required: 'Questo campo è obbligatorio.',
      enumInvalid: 'Seleziona un valore valido.',
    },
  },
  fieldChangeRequests,
  rewardTypes,
  rewardStatuses,
  workOrderPaymentStatuses,
  rewardedReferents,
  notes,
  richText,
  importRuns: { stats: moduleStats.importRuns },
  attachments,
  filePreview,
  impersonation,
  documentLayouts,
  dashboard,
  workOrderPage,
  workOrderPhaseChanges,
  help,
  apiIntegrations,
  apiClients,
  aiAssistant,
}
