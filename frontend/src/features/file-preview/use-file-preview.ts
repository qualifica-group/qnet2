import { useEffect, useMemo } from 'react'
import { useQuery } from '@tanstack/react-query'
import type { AxiosError } from 'axios'
import type { FilePreview, FilePreviewSource } from '@/features/file-preview/types'

/**
 * How to show one file (spec 0437). Asked again at every opening (the file may have changed), dropped once the
 * dialog no longer shows it.
 */
export function useFilePreview(source: FilePreviewSource) {
  return useQuery<FilePreview, AxiosError>({
    queryKey: [...source.queryKey, 'preview'],
    queryFn: source.fetchPreview,
    staleTime: Infinity,
    gcTime: 0,
    retry: false,
    refetchOnWindowFocus: false,
  })
}

/** Bytes of a PDF or image shown in the preview. */
export function useFileBlob(source: FilePreviewSource, enabled: boolean) {
  return useQuery<Blob, AxiosError>({
    queryKey: [...source.queryKey, 'blob'],
    queryFn: source.fetchBlob,
    enabled,
    staleTime: Infinity,
    gcTime: 0,
    retry: false,
    refetchOnWindowFocus: false,
  })
}

/** Object URL of a blob for an `<img>`, revoked when the blob changes or the component unmounts. */
export function useObjectUrl(blob: Blob | undefined): string | null {
  const url = useMemo(() => (blob ? URL.createObjectURL(blob) : null), [blob])

  useEffect(() => {
    if (!url) {
      return
    }

    return () => URL.revokeObjectURL(url)
  }, [url])

  return url
}
