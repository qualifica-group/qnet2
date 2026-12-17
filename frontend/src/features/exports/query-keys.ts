/** Query keys of the unified export runs (spec 0465): the summary behind the sidebar counter and the runs page. */
export const exportKeys = {
  all: ['exports'] as const,
  runsSummary: ['exports', 'runs', 'summary'] as const,
  run: (exportRunId: number) => ['exports', 'runs', exportRunId] as const,
}
