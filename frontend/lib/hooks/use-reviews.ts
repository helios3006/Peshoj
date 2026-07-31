import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { productReviewsApi } from '@/src/api/client'
import type { ProductReviewStoreRequest } from '@/src/api/generated'

const reviewKeys = {
  forProduct: (slug: string) => ['reviews', slug] as const,
}

export function useProductReviews(slug: string) {
  return useQuery({
    queryKey: reviewKeys.forProduct(slug),
    queryFn: async () => {
      const response = await productReviewsApi.productReviewIndex({ slug })
      return response.data
    },
    enabled: !!slug,
    staleTime: 60 * 1000,
  })
}

export function useCreateReview(slug: string) {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (data: ProductReviewStoreRequest) =>
      productReviewsApi.productReviewStore({ slug, product_review_store_request: data }),
    onSettled: () => queryClient.invalidateQueries({ queryKey: reviewKeys.forProduct(slug) }),
  })
}

export function useDeleteReview(slug: string) {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (id: number) => productReviewsApi.productReviewDestroy({ id }),
    onSettled: () => queryClient.invalidateQueries({ queryKey: reviewKeys.forProduct(slug) }),
  })
}
