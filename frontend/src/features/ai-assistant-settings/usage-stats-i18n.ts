/**
 * Texts of the OpenRouter usage columns and source note (namespace `aiAssistantUsage`, tickets 06/17).
 * Registered in the translation system in phase B; `{{date}}` is already formatted for the language.
 */
export const usageStatsEn = {
  columns: {
    trend: 'Trend',
    toolUsage: 'Tool use (7 days)',
  },
  source: 'Source: OpenRouter (openrouter.ai/rankings), updated {{date}}',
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
  unavailable: {
    noKey: 'I dati di utilizzo non sono disponibili: non è salvata alcuna chiave OpenRouter.',
    notResponding: 'I dati di utilizzo non sono disponibili: la classifica di OpenRouter non risponde.',
  },
}
