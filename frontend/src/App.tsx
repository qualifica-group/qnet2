import { Suspense } from 'react'
import { QueryClientProvider } from '@tanstack/react-query'
import { RouterProvider } from 'react-router-dom'
import { TooltipProvider } from '@/components/ui/tooltip'
import { Toaster } from '@/components/ui/sonner'
import { ConfirmDialogProvider } from '@/components/confirm-dialog'
import { ContractedEditConfirmBridge } from '@/components/contracted-edit-confirm-bridge'
import { ThemeProvider } from '@/components/theme-provider'
import { AuthProvider } from '@/features/auth/auth-provider'
import { UiScaleProvider } from '@/features/appearance/ui-scale-provider'
import { DateDisplayProvider } from '@/features/appearance/date-display-provider'
import { ColorPresetProvider } from '@/features/appearance/color-preset-provider'
import { FieldChangeRequestDialogProvider } from '@/features/field-change-requests/field-change-request-dialog'
import { ExportFeedbackProvider } from '@/features/exports/export-feedback-provider'
import { ConfigGate } from '@/features/config/config-gate'
import { MaintenanceGate } from '@/features/maintenance/maintenance-gate'
import { FullScreenLoader } from '@/components/full-screen-loader'
import { queryClient } from '@/app/query-client'
import { router } from '@/routes/router'

function App() {
  return (
    <QueryClientProvider client={queryClient}>
      <ThemeProvider>
        <MaintenanceGate>
          <ConfigGate>
            <AuthProvider>
              <UiScaleProvider>
                <ColorPresetProvider>
                  <TooltipProvider>
                    <ConfirmDialogProvider>
                      <ContractedEditConfirmBridge />
                      <FieldChangeRequestDialogProvider>
                        <ExportFeedbackProvider>
                          <Suspense fallback={<FullScreenLoader />}>
                            <DateDisplayProvider>
                              <RouterProvider router={router} />
                            </DateDisplayProvider>
                          </Suspense>
                        </ExportFeedbackProvider>
                      </FieldChangeRequestDialogProvider>
                    </ConfirmDialogProvider>
                    <Toaster position="top-center" />
                  </TooltipProvider>
                </ColorPresetProvider>
              </UiScaleProvider>
            </AuthProvider>
          </ConfigGate>
        </MaintenanceGate>
      </ThemeProvider>
    </QueryClientProvider>
  )
}

export default App
