import { isAxiosError } from 'axios'

/** First text of each field of a 422 answer, by the key the server used. Empty for any other failure: the one reader of the 422 of the assistant settings. */
export function validationErrors(error: unknown): Record<string, string> {
  const errors = isAxiosError(error) && error.response?.status === 422 ? error.response.data?.errors : null
  if (typeof errors !== 'object' || errors === null) return {}

  return Object.fromEntries(
    Object.entries(errors as Record<string, unknown>).flatMap(([name, texts]) =>
      Array.isArray(texts) && typeof texts[0] === 'string' ? [[name, texts[0]]] : [],
    ),
  )
}
