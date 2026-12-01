// @vitest-environment jsdom
import { createElement, type ReactNode } from 'react'
import { describe, expect, it } from 'vitest'
import { act, renderHook, waitFor } from '@testing-library/react'
import { QueryClient, QueryClientProvider, useQuery } from '@tanstack/react-query'
import { buildRequestWorkPayload } from '@/features/request-management/request-work-payload'
import { workPanel } from '@/features/request-management/request-work-panel-fixtures'
import { requestManagementKeys } from '@/features/request-management/query-keys'
import { REQUEST_MODULE } from '@/features/request-management/request-module'
import { useRequestWorkForm } from '@/features/request-management/use-request-work-form'

/** Spec 0441 AC-009: a colleague added by a note mention survives the next panel save. */

const AUTHOR = { id: 1, name: 'Anna', position: 1 }
const ADDED = { id: 2, name: 'Roberto', position: 3 }

function setup(isTeamDirty = false) {
  const panel = workPanel({ managers: [AUTHOR] })
  const fresh = workPanel({ managers: [AUTHOR, ADDED] })
  const client = new QueryClient({ defaultOptions: { queries: { retry: false, staleTime: Infinity } } })
  const key = requestManagementKeys.panel(REQUEST_MODULE.key, panel.id)
  client.setQueryData(key, panel)
  const wrapper = ({ children }: { children: ReactNode }) => createElement(QueryClientProvider, { client }, children)

  // Like the work panel screen: the panel query observed, the form fed from its data.
  const { result } = renderHook(
    () => {
      const { data = panel } = useQuery({ queryKey: key, queryFn: () => fresh })
      return { ...useRequestWorkForm(data), data }
    },
    { wrapper },
  )

  if (isTeamDirty) {
    // The operator moved Anna to the second slot and has not saved yet.
    act(() => result.current.form.setValue('manager_slots', [null, AUTHOR.id], { shouldDirty: true }))
  }

  return result
}

describe('useRequestWorkForm — onMembersAdded (spec 0441 D-6)', () => {
  it('realigns the team field to the refetched panel, so the next save sends no manager_slots', async () => {
    const result = setup()

    await act(() => result.current.onMembersAdded())

    await waitFor(() => expect(result.current.form.getValues('manager_slots')).toContain(ADDED.id))
    expect(buildRequestWorkPayload(result.current.form.getValues(), result.current.data)).not.toHaveProperty('manager_slots')
  })

  it('leaves a team the operator is editing untouched', async () => {
    const result = setup(true)

    await act(() => result.current.onMembersAdded())

    expect(result.current.form.getValues('manager_slots')).toEqual([null, AUTHOR.id])
  })
})
