import i18n from '@/i18n'

/** The periods of the limits are calendar periods of Italy, whatever the zone of the browser. */
const ITALIAN_TIME_ZONE = 'Europe/Rome'
const DATE_LOCALES: Record<string, string> = { en: 'en-GB', it: 'it-IT' }
const DEFAULT_DATE_LOCALE = 'it-IT'

/** An instant (ISO 8601) as day, month, year and hour in Italian time, in the language of the interface. */
export function formatItalianDateTime(instant: string): string {
  return new Intl.DateTimeFormat(DATE_LOCALES[i18n.language] ?? DEFAULT_DATE_LOCALE, {
    timeZone: ITALIAN_TIME_ZONE,
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
    hourCycle: 'h23',
  }).format(new Date(instant))
}
