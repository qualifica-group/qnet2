import type { AiService, ServiceCredentialStatus } from '@/features/ai-assistant-settings/contracts'

/** Data of the service section: the active service, what is known about each key (never the key itself) and the error of the active key. */
export interface ServiceSectionData {
  service: AiService
  credentials: Record<AiService, ServiceCredentialStatus>
  /** `rejected`: the service answered 401 or 403 to the saved key; `missing`: no key for the active service. */
  key_error: 'rejected' | 'missing' | null
}
