import { useEffect, useRef } from 'react'

/** Name of a model; when the model cannot be chosen, the grid row it sits in is announced as disabled (the grid has no row attribute of its own). */
export function ModelNameCell({ name, disabled }: { name: string; disabled: boolean }) {
  const ref = useRef<HTMLSpanElement>(null)

  useEffect(() => {
    if (!disabled) return
    const row = ref.current?.closest('[role="row"], tr')
    row?.setAttribute('aria-disabled', 'true')

    return () => row?.removeAttribute('aria-disabled')
  }, [disabled])

  return <span ref={ref}>{name}</span>
}
