import { reasoningLevelLocales } from '@/features/ai-assistant-settings/reasoning-level-locales'

/** Translations of the "chain" section of the settings page (Italian, namespace `aiAssistantSettings`). */
export const chainSection = {
  chain: {
    title: 'Modelli',
    description: 'La catena dei modelli: il principale e le riserve, ognuno con il suo livello di ragionamento e il suo fornitore. Si aggiunge un modello scegliendo prima una famiglia, poi un modello: sono elencati solo i modelli con chiamata di strumenti e uscita testo; i prezzi sono in dollari per milione di token.',
    pickTitle: 'Scegli un modello da aggiungere',
    pickClose: 'Chiudi',
    panel: {
      title: 'Modelli',
      hint: 'L\'assistente prova i modelli nell\'ordine qui sotto: il primo è il modello principale, gli altri sono le riserve. Una riserva subentra solo se il modello prima non è disponibile (errore temporaneo del servizio). Trascina la maniglia per cambiare l\'ordine: portare una riserva in prima posizione la rende il modello principale.',
      count: '{{count}} di {{max}}',
      main: 'Principale',
      reserve: 'Riserva {{position}}',
      dragHandle: 'Trascina per cambiare l\'ordine',
      level: 'Livello di ragionamento di {{name}}',
      levelDefault: 'predefinito',
      levelPlaceholder: 'Predefinito',
      provider: 'Fornitore di {{name}}',
      providerFastest: 'Il più veloce al momento',
      providerMore: '{{name}} +{{count}}',
      providerLoading: 'Caricamento dei fornitori...',
      providerLoadError: 'Impossibile caricare i fornitori.',
      remove: 'Togli {{name}} dalla catena',
      add: 'Aggiungi un modello',
      full: 'Hai raggiunto il massimo di {{max}} modelli.',
      unknown: 'non nel catalogo',
      pickRefused: {
        present: 'Questo modello è già nella catena.',
        full: 'Hai raggiunto il massimo di {{max}} modelli.',
      },
    },
  },
  reasoningLevel: reasoningLevelLocales.it,
}
