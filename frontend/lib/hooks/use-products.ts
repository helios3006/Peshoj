import { useQuery } from '@tanstack/react-query'
import { productsApi } from '@/src/api/client'

// Query keys
const productKeys = {
  all: ['products'] as const,
  lists: () => [...productKeys.all, 'list'] as const,
  list: (filters?: Record<string, any>) =>
    [...productKeys.lists(), { filters }] as const,
  trending: () => [...productKeys.all, 'trending'] as const,
  priceDrops: () => [...productKeys.all, 'price-drops'] as const,
  detail: (slug: string) => [...productKeys.all, slug] as const,
}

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
  return useQuery({
    queryKey: productKeys.trending(),
    queryFn: async () => {
      const response = await productsApi.productTrending()
      return response.data
    },
    staleTime: 5 * 60 * 1000, // 5 minutes
  })
}

// Hook to get price drops
export function usePriceDrops() {
  return useQuery({
    queryKey: productKeys.priceDrops(),
    queryFn: async () => {
      const response = await productsApi.productPriceDrops()
      return response.data
    },
    staleTime: 5 * 60 * 1000, // 5 minutes
  })
}

// Hook to get single product
export function useProduct(slug: string) {
  return useQuery({
    queryKey: productKeys.detail(slug),
    queryFn: async () => {
      const response = await productsApi.productShow({ slug })
      return response.data
    },
    staleTime: 2 * 60 * 1000,
    enabled: !!slug,
  })
}
