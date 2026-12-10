/**
 * Texts of the fallback list (namespace `aiAssistantFallbacks`, registered in `i18n/index.ts`).
 */
export const fallbackListTexts = {
  it: {
    title: 'Modelli di riserva',
    hint: 'Se il modello principale non è disponibile (errore temporaneo del servizio), l\'assistente continua con la prima riserva, poi con la seconda, nell\'ordine qui sotto. Le riserve sono dello stesso servizio.',
    empty: 'Nessuna riserva: se il modello principale non è disponibile, il turno si ferma.',
    position: 'Riserva {{position}}',
    count: '{{count}} di {{max}}',
    add: 'Aggiungi una riserva',
    full: 'Hai raggiunto il massimo di {{max}} riserve.',
    moveUp: 'Sposta {{name}} più in alto',
    moveDown: 'Sposta {{name}} più in basso',
    remove: 'Togli {{name}} dalle riserve',
    unknown: 'non nel catalogo: capacità non note',
  },
  en: {
    title: 'Fallback models',
    hint: 'If the main model is unavailable (temporary service error), the assistant continues with the first fallback, then the second, in the order below. Fallbacks belong to the same service.',
    empty: 'No fallback: if the main model is unavailable, the turn stops.',
    position: 'Fallback {{position}}',
    count: '{{count}} of {{max}}',
    add: 'Add a fallback',
    full: 'You have reached the maximum of {{max}} fallbacks.',
    moveUp: 'Move {{name}} up',
    moveDown: 'Move {{name}} down',
    remove: 'Remove {{name}} from the fallbacks',
    unknown: 'not in the catalog: capabilities unknown',
  },
} as const
