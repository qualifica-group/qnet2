import { Navigate, Outlet } from 'react-router-dom'
import { FullScreenLoader } from '@/components/full-screen-loader'
import { useConfig } from '@/features/config/use-config'

/**
 * Route guard for `/dev/migrations`: the page exists only while MIGRATIONS_ENABLED
 * is on (public config `features.migrations`); off, it sends to the dashboard,
 * since every migration endpoint answers 404 then.
 */
export function MigrationsSwitchGuard() {
  const { data, isLoading } = useConfig()

  if (isLoading) {
    return <FullScreenLoader />
  }

  if (data?.features?.migrations !== true) {
    return <Navigate to="/dashboard" replace />
  }

  return <Outlet />
}
