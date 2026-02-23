import { useQuery, queryOptions, useSuspenseQuery } from '@tanstack/react-query'
import { productsApi } from '@/src/api/client'

// Query keys
const productKeys = {
  all: ['products'] as const,
  lists: () => [...productKeys.all, 'list'] as const,
  list: (filters?: Record<string, unknown>) =>
    [...productKeys.lists(), { filters }] as const,
  trending: () => [...productKeys.all, 'trending'] as const,
  priceDrops: () => [...productKeys.all, 'price-drops'] as const,
  byCategory: (categorySlug: string) =>
    [...productKeys.all, 'category', categorySlug] as const,
  detail: (slug: string) => [...productKeys.all, slug] as const,
}

// Query options for reuse in SSR
export const trendingProductsQueryOptions = () =>
  queryOptions({
    queryKey: productKeys.trending(),
    queryFn: async () => {
      const response = await productsApi.productTrending()
      return response.data.data
    },
    staleTime: 5 * 60 * 1000, // 5 minutes
  })

export const priceDropsQueryOptions = () =>
  queryOptions({
    queryKey: productKeys.priceDrops(),
    queryFn: async () => {
      const response = await productsApi.productPriceDrops()
      return response.data.data
    },
    staleTime: 5 * 60 * 1000, // 5 minutes
  })

export const categoryProductsQueryOptions = (categorySlug: string) =>
  queryOptions({
    queryKey: productKeys.byCategory(categorySlug),
    queryFn: async () => {
      const response = await productsApi.productPopularByCategory({
        slug: categorySlug,
      })
      return response.data.data
    },
    staleTime: 5 * 60 * 1000, // 5 minutes
  })

export const productQueryOptions = (slug: string) =>
  queryOptions({
    queryKey: productKeys.detail(slug),
    queryFn: async () => {
      const response = await productsApi.productShow({ slug })
      return response.data.data
    },
    staleTime: 2 * 60 * 1000,
  })

// Hook to get products with filters
export function useProducts(filters?: {
  category?: string
  brand?: string
  search?: string
  page?: number
  per_page?: number
}) {
  return useQuery({
    queryKey: productKeys.list(filters),
    queryFn: async () => {
      const response = await productsApi.productIndex()
      return response.data
    },
    staleTime: 2 * 60 * 1000, // 2 minutes
  })
}

// Hook to get trending products
export function useTrendingProducts() {
  return useSuspenseQuery(trendingProductsQueryOptions())
}

// Hook to get price drops
export function usePriceDrops() {
  return useSuspenseQuery(priceDropsQueryOptions())
}

// Hook to get popular products by category
export function useCategoryProducts(categorySlug: string) {
  return useQuery(categoryProductsQueryOptions(categorySlug))
}

// Hook to get single product
export function useProduct(slug: string) {
  return useQuery({
    ...productQueryOptions(slug),
    enabled: !!slug,
  })
}
