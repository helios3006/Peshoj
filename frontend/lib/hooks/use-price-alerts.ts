import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { priceAlertsApi } from '@/src/api/client'
import type { PriceAlertResource } from '@/src/api/generated'
import { useUser } from './use-auth'

const priceAlertKeys = {
  all: ['price-alerts'] as const,
}

export function usePriceAlerts() {
  const { data: user } = useUser()

  return useQuery({
    queryKey: priceAlertKeys.all,
    queryFn: async () => {
      const response = await priceAlertsApi.priceAlertIndex()
      return response.data.data as PriceAlertResource[]
    },
    enabled: !!user,
    staleTime: 2 * 60 * 1000,
  })
}

export function useCreatePriceAlert() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (params: { productId: number; targetPrice: number }) =>
      priceAlertsApi.priceAlertStore({
        price_alert_store_request: {
          product_id: params.productId,
          target_price: params.targetPrice,
        },
      }),
    onSettled: () => queryClient.invalidateQueries({ queryKey: priceAlertKeys.all }),
  })
}

/**
 * Convenience wrapper for a single product's price-alert state — mirrors
 * useToggleWatchlist's lookup pattern, used by the bell icon on ProductCard.
 */
export function useProductPriceAlert(productId: number) {
  const { data: alerts } = usePriceAlerts()
  const createMutation = useCreatePriceAlert()
  const deleteMutation = useDeletePriceAlert()

  const existingAlert = alerts?.find((item) => item.product?.id === productId)

  return {
    hasAlert: !!existingAlert,
    targetPrice: existingAlert ? Number(existingAlert.target_price) : null,
    createAlert: (targetPrice: number, options?: { onSuccess?: () => void }) =>
      createMutation.mutate({ productId, targetPrice }, options),
    removeAlert: () => existingAlert && deleteMutation.mutate(existingAlert.id),
    isPending: createMutation.isPending || deleteMutation.isPending,
    createError: createMutation.error,
  }
}

export function useDeletePriceAlert() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (id: number) => priceAlertsApi.priceAlertDestroy({ id }),
    onMutate: async (id: number) => {
      await queryClient.cancelQueries({ queryKey: priceAlertKeys.all })
      const prev = queryClient.getQueryData<PriceAlertResource[]>(priceAlertKeys.all)
      queryClient.setQueryData<PriceAlertResource[]>(priceAlertKeys.all, (old) =>
        old?.filter((item) => item.id !== id) ?? []
      )
      return { prev }
    },
    onError: (_err, _id, ctx) => {
      queryClient.setQueryData(priceAlertKeys.all, ctx?.prev)
    },
    onSettled: () => queryClient.invalidateQueries({ queryKey: priceAlertKeys.all }),
  })
}
