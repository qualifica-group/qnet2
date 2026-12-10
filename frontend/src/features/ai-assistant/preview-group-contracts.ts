/** Connector codes that have their own fixed text in `aiAssistantWrites:reasons`; any other gets `other`. */
export const AI_PREVIEW_REASON_CODES = [
  'limite_orario',
  'limite_giornaliero',
  'limite_non_ammette',
  'record_cambiato',
  'anteprima_scaduta',
  'anteprima_sostituita',
  'gruppo_interrotto',
  'operativita_limitata',
] as const
