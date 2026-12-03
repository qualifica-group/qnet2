import { useCallback, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { toast } from 'sonner'
import { forbiddenMessage } from '@/lib/forbidden-message'
import { downloadPurchaseRequestPdf } from '@/features/purchase-requests/api'

/**
 * "Download PDF" of an RDA (spec 0441): a 403 shows the translated forbidden
 * message, any other failure a generic one. A second click is a no-op while a
 * download runs.
 */
export function usePurchaseRequestPdf() {
  const { t, i18n } = useTranslation()
  const [downloadingId, setDownloadingId] = useState<number | null>(null)

  const download = useCallback(
    async (requestId: number) => {
      if (downloadingId !== null) {
        return
      }
      setDownloadingId(requestId)
      try {
        await downloadPurchaseRequestPdf(requestId)
        toast.success(t('purchaseRequests.messages.pdfReady'))
      } catch (error) {
        toast.error(forbiddenMessage(error, i18n) ?? t('purchaseRequests.messages.pdfError'))
      } finally {
        setDownloadingId(null)
      }
    },
    [downloadingId, t, i18n],
  )

  return { download, isDownloading: downloadingId !== null }
}
