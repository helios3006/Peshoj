import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { priceAlertsApi } from '@/src/api/client'
import type {
  PriceAlertResource,
  PriceAlertStoreRequestAlertTypeEnum,
  PriceAlertStoreRequestConditionEnum,
} from '@/src/api/generated'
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

interface CreatePriceAlertParams {
  productId: number
  alertType: PriceAlertStoreRequestAlertTypeEnum
  targetPrice?: number
  minPriceReduction?: number
  condition?: PriceAlertStoreRequestConditionEnum
}

export function useCreatePriceAlert() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (params: CreatePriceAlertParams) =>
      priceAlertsApi.priceAlertStore({
        price_alert_store_request: {
          product_id: params.productId,
          alert_type: params.alertType,
          target_price: params.targetPrice,
          min_price_reduction: params.minPriceReduction,
          condition: params.condition,
        },
      }),
    onSettled: () => queryClient.invalidateQueries({ queryKey: priceAlertKeys.all }),
  })
}

interface UpdatePriceAlertParams {
  id: number
  alertType: PriceAlertStoreRequestAlertTypeEnum
  targetPrice?: number
  minPriceReduction?: number
  condition?: PriceAlertStoreRequestConditionEnum
}

export function useUpdatePriceAlert() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (params: UpdatePriceAlertParams) =>
      priceAlertsApi.priceAlertUpdate({
        id: params.id,
        price_alert_update_request: {
          alert_type: params.alertType,
          target_price: params.targetPrice,
          min_price_reduction: params.minPriceReduction,
          condition: params.condition,
        },
      }),
    onSettled: () => queryClient.invalidateQueries({ queryKey: priceAlertKeys.all }),
  })
}

/**
 * Convenience wrapper for a single product's price-alert state — used by the
 * bell icon fill state on ProductCard/ProductHeader. For the full edit modal
 * (PriceAlertEditModal), use usePriceAlerts()/useCreatePriceAlert()/
 * useUpdatePriceAlert()/useDeletePriceAlert() directly instead, since it
 * needs the whole alert record, not just a target price.
 */
export function useProductPriceAlert(productId: number) {
  const { data: alerts } = usePriceAlerts()
  const createMutation = useCreatePriceAlert()
  const deleteMutation = useDeletePriceAlert()

  const existingAlert = alerts?.find((item) => item.product?.id === productId)

  return {
    hasAlert: !!existingAlert,
    alert: existingAlert ?? null,
    targetPrice: existingAlert ? Number(existingAlert.target_price) : null,
    createAlert: (targetPrice: number, options?: { onSuccess?: () => void }) =>
      createMutation.mutate(
        { productId, alertType: 'target_price', targetPrice },
        options
      ),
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
