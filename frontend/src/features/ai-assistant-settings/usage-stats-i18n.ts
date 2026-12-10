/**
 * Texts of the OpenRouter usage columns and source note (namespace `aiAssistantUsage`, registered in `i18n/index.ts`).
 * `{{date}}` is already formatted for the language.
 */
export const usageStatsEn = {
  columns: {
    trend: 'Trend',
    toolUsage: 'Tool use (7 days)',
  },
  source: 'Source: OpenRouter (openrouter.ai/rankings), updated {{date}}',
  minimum: 'Tool use is a minimum: the days when a model is outside the daily top list of OpenRouter are not counted.',
  unavailable: {
    noKey: 'Usage figures are not available: no OpenRouter key is saved.',
    notResponding: 'Usage figures are not available: the OpenRouter ranking is not responding.',
  },
}

export const usageStatsIt: typeof usageStatsEn = {
  columns: {
    trend: 'Tendenza',
    toolUsage: 'Uso con strumenti (7 giorni)',
  },
  source: 'Fonte: OpenRouter (openrouter.ai/rankings), aggiornato al {{date}}',
  minimum: "L'uso con strumenti è un minimo: i giorni in cui un modello è fuori dalla classifica giornaliera di OpenRouter non sono contati.",
  unavailable: {
    noKey: 'I dati di utilizzo non sono disponibili: non è salvata alcuna chiave OpenRouter.',
    notResponding: 'I dati di utilizzo non sono disponibili: la classifica di OpenRouter non risponde.',
  },
}
