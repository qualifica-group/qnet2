/** Centralized TanStack Query keys of the work order segnatempo tab (spec 0467). */
export const workOrderTimeEntryKeys = {
  list: (workOrderId: number) => ['work-orders', 'time-entries', workOrderId] as const,
}
