import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { watchlistApi } from '@/src/api/client'
import type { ProductResource, WatchlistResource } from '@/src/api/generated'
import { useUser } from './use-auth'

const watchlistKeys = {
  all: ['watchlist'] as const,
}

export function useWatchlist() {
  const { data: user } = useUser()

  return useQuery({
    queryKey: watchlistKeys.all,
    queryFn: async () => {
      const response = await watchlistApi.watchlistIndex()
      return response.data.data as WatchlistResource[]
    },
    enabled: !!user,
    staleTime: 2 * 60 * 1000,
  })
}

export function useToggleWatchlist(productId: number) {
  const queryClient = useQueryClient()
  const { data: watchlist } = useWatchlist()

  const existingEntry = watchlist?.find((item) => item.product?.id === productId)
  const isInWatchlist = !!existingEntry

  const addMutation = useMutation({
    mutationFn: () =>
      watchlistApi.watchlistStore({
        watchlist_store_request: { product_id: productId },
      }),
    onMutate: async () => {
      await queryClient.cancelQueries({ queryKey: watchlistKeys.all })
      const prev = queryClient.getQueryData<WatchlistResource[]>(watchlistKeys.all)
      queryClient.setQueryData<WatchlistResource[]>(watchlistKeys.all, (old) => [
        ...(old ?? []),
        {
          id: -1,
          product: { id: productId } as ProductResource,
          created_at: null,
          updated_at: null,
        },
      ])
      return { prev }
    },
    onError: (_err, _vars, ctx) => {
      queryClient.setQueryData(watchlistKeys.all, ctx?.prev)
    },
    onSettled: () => queryClient.invalidateQueries({ queryKey: watchlistKeys.all }),
  })

  const removeMutation = useMutation({
    mutationFn: () => watchlistApi.watchlistDestroy({ id: existingEntry!.id }),
    onMutate: async () => {
      await queryClient.cancelQueries({ queryKey: watchlistKeys.all })
      const prev = queryClient.getQueryData<WatchlistResource[]>(watchlistKeys.all)
      queryClient.setQueryData<WatchlistResource[]>(watchlistKeys.all, (old) =>
        old?.filter((item) => item.product?.id !== productId) ?? []
      )
      return { prev }
    },
    onError: (_err, _vars, ctx) => {
      queryClient.setQueryData(watchlistKeys.all, ctx?.prev)
    },
    onSettled: () => queryClient.invalidateQueries({ queryKey: watchlistKeys.all }),
  })

  const toggle = () => {
    if (isInWatchlist) {
      removeMutation.mutate()
    } else {
      addMutation.mutate()
    }
  }

  return {
    isInWatchlist,
    toggle,
    isPending: addMutation.isPending || removeMutation.isPending,
  }
}
