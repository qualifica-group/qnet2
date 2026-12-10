import { reasoningLevelLocales } from '@/features/ai-assistant-settings/reasoning-level-locales'

/** Translations of the "chain" section of the settings page (Italian, namespace `aiAssistantSettings`); the texts of the panel are in `aiAssistantChain`. */
export const chainSection = {
  chain: {
    title: 'Modelli',
    description: 'La catena dei modelli: il principale e le riserve, ognuno con il suo livello di ragionamento e il suo fornitore. Si aggiunge un modello scegliendo prima una famiglia, poi un modello: sono elencati solo i modelli con chiamata di strumenti e uscita testo; i prezzi sono in dollari per milione di token.',
    pickTitle: 'Scegli un modello da aggiungere',
    pickClose: 'Chiudi',
  },
  reasoningLevel: reasoningLevelLocales.it,
}
