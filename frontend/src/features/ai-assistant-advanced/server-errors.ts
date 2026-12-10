import { isAxiosError } from 'axios'

/** Name the server reports a combination the queue cannot carry under (parameters are reported under their own name). */
export const QUEUE_ERROR_KEY = 'queue'

/** First text of each field of a 422 answer: parameter name (or `queue`) => text. Empty for any other failure. */
export function serverErrors(error: unknown): Record<string, string> {
  const errors = isAxiosError(error) && error.response?.status === 422 ? error.response.data?.errors : null
  if (typeof errors !== 'object' || errors === null) return {}

  return Object.fromEntries(
    Object.entries(errors as Record<string, unknown>).flatMap(([name, texts]) =>
      Array.isArray(texts) && typeof texts[0] === 'string' ? [[name, texts[0]]] : [],
    ),
  )
}
