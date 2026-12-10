import type { TFunction } from 'i18next'
import { dateLocale, ITALIAN_TIME_ZONE } from '@/features/ai-assistant-spend-limits/format'
import type { AiTurnErrorCode, AiTurnLimit } from '@/features/ai-assistant/types'

function resetParts(resetsAt: string, language: string): { date: string; time: string } {
  const locale = dateLocale(language)
  const instant = new Date(resetsAt)
  return {
    date: new Intl.DateTimeFormat(locale, { weekday: 'long', day: 'numeric', month: 'long', timeZone: ITALIAN_TIME_ZONE }).format(instant),
    time: new Intl.DateTimeFormat(locale, { hour: '2-digit', minute: '2-digit', hourCycle: 'h23', timeZone: ITALIAN_TIME_ZONE }).format(instant),
  }
}

/**
 * The fixed text of a closed turn by its error code. A limit that told when it resets adds the day and
 * hour; a limit at zero and a turn saved without a date read without it. No text carries an amount.
 */
export function turnErrorText(t: TFunction, code: AiTurnErrorCode, limit: AiTurnLimit | null | undefined, language: string): string {
  const key = code === 'limit_function' && limit?.function_name == null ? 'limit_function_unnamed' : code
  const text = t(`aiAssistant.turn.errors.${key}`, { function: limit?.function_name })

  return limit == null ? text : `${text} ${t('aiAssistant.turn.errors.resetsAt', resetParts(limit.resets_at, language))}`
}
