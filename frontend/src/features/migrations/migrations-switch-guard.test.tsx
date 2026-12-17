import { describe, expect, it, vi } from 'vitest'
import { render, screen } from '@testing-library/react'
import { MemoryRouter, Route, Routes } from 'react-router-dom'
import { MigrationsSwitchGuard } from '@/features/migrations/migrations-switch-guard'

const configMock = vi.fn()

vi.mock('@/features/config/use-config', () => ({
  useConfig: () => configMock(),
}))

function renderAt(path: string) {
  render(
    <MemoryRouter initialEntries={[path]}>
      <Routes>
        <Route element={<MigrationsSwitchGuard />}>
          <Route path="/dev/migrations" element={<div>Migrations page</div>} />
        </Route>
        <Route path="/dashboard" element={<div>Dashboard page</div>} />
      </Routes>
    </MemoryRouter>,
  )
}

describe('MigrationsSwitchGuard', () => {
  it('renders the migrations route while the switch is on', () => {
    configMock.mockReturnValue({ data: { features: { chat: true, migrations: true } }, isLoading: false })

    renderAt('/dev/migrations')

    expect(screen.getByText('Migrations page')).toBeInTheDocument()
  })

  it('redirects to the dashboard while the switch is off', () => {
    configMock.mockReturnValue({ data: { features: { chat: true, migrations: false } }, isLoading: false })

    renderAt('/dev/migrations')

    expect(screen.getByText('Dashboard page')).toBeInTheDocument()
    expect(screen.queryByText('Migrations page')).not.toBeInTheDocument()
  })

  it('redirects to the dashboard when the backend sends no switch', () => {
    configMock.mockReturnValue({ data: { features: undefined }, isLoading: false })

    renderAt('/dev/migrations')

    expect(screen.getByText('Dashboard page')).toBeInTheDocument()
  })
})
