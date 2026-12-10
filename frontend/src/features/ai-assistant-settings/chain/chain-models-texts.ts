/** Texts of the «Modelli» panel (namespace `aiAssistantChain`). Registered in `i18n/index.ts`. */
export const chainModelsNamespace = 'aiAssistantChain'

export const chainModelsTexts = {
  it: {
    title: 'Modelli',
    hint: 'L\'assistente prova i modelli nell\'ordine qui sotto: il primo è il modello principale, gli altri sono le riserve. Una riserva subentra solo se il modello prima non è disponibile (errore temporaneo del servizio). Trascina la maniglia per cambiare l\'ordine: portare una riserva in prima posizione la rende il modello principale.',
    count: '{{count}} di {{max}}',
    main: 'Principale',
    reserve: 'Riserva {{position}}',
    dragHandle: 'Trascina per cambiare l\'ordine',
    level: 'Livello di ragionamento di {{name}}',
    levelDefault: 'predefinito',
    provider: 'Fornitore di {{name}}',
    providerFastest: 'Il più veloce al momento',
    remove: 'Togli {{name}} dalla catena',
    add: 'Aggiungi un modello',
    full: 'Hai raggiunto il massimo di {{max}} modelli.',
    unknown: 'non nel catalogo',
    pickRefused: {
      present: 'Questo modello è già nella catena.',
      full: 'Hai raggiunto il massimo di {{max}} modelli.',
    },
  },
  en: {
    title: 'Models',
    hint: 'The assistant tries the models in the order below: the first is the main model, the others are fallbacks. A fallback takes over only if the model before it is unavailable (temporary service error). Drag the handle to change the order: moving a fallback to the first position makes it the main model.',
    count: '{{count}} of {{max}}',
    main: 'Main',
    reserve: 'Fallback {{position}}',
    dragHandle: 'Drag to change the order',
    level: 'Reasoning level of {{name}}',
    levelDefault: 'default',
    provider: 'Provider of {{name}}',
    providerFastest: 'Fastest at the moment',
    providerLoading: 'Loading the providers...',
    providerLoadError: 'The providers could not be loaded.',
    remove: 'Remove {{name}} from the chain',
    add: 'Add a model',
    full: 'You have reached the maximum of {{max}} models.',
    unknown: 'not in the catalog',
    pickRefused: {
      present: 'This model is already in the chain.',
      full: 'You have reached the maximum of {{max}} models.',
    },
  },
}
