import {
  useQuery,
  queryOptions,
  useSuspenseQuery,
  useSuspenseInfiniteQuery,
} from '@tanstack/react-query'
import { productsApi } from '@/src/api/client'
import { ProductApiProductSearchRequest } from '@/src/api/generated'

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
  priceHistory: (slug: string) =>
    [...productKeys.all, slug, 'price-history'] as const,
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

export const topDiscountsInfiniteQueryOptions = () => ({
  queryKey: [...productKeys.all, 'top-discounts-infinite'] as const,
  queryFn: async ({ pageParam = 1 }: { pageParam?: number }) => {
    const response = await productsApi.productTopDiscounts({
      page: pageParam,
      per_page: 24,
    })
    return response.data
  },
  initialPageParam: 1,
  getNextPageParam: (lastPage: { meta?: { current_page?: number; last_page?: number } }) => {
    const currentPage = lastPage.meta?.current_page
    const lastPageNum = lastPage.meta?.last_page
    if (currentPage && lastPageNum && currentPage < lastPageNum) {
      return currentPage + 1
    }
    return undefined
  },
  staleTime: 5 * 60 * 1000, // 5 minutes
})

export const trendingInfiniteQueryOptions = () => ({
  queryKey: [...productKeys.all, 'trending-infinite'] as const,
  queryFn: async ({ pageParam = 1 }: { pageParam?: number }) => {
    const response = await productsApi.productTrending({
      page: pageParam,
      per_page: 24,
    })
    return response.data
  },
  initialPageParam: 1,
  getNextPageParam: (lastPage: { meta?: { current_page?: number; last_page?: number } }) => {
    const currentPage = lastPage.meta?.current_page
    const lastPageNum = lastPage.meta?.last_page
    if (currentPage && lastPageNum && currentPage < lastPageNum) {
      return currentPage + 1
    }
    return undefined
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

// Hook to get trending products (small teaser row, e.g. homepage)
export function useTrendingProducts() {
  return useSuspenseQuery(trendingProductsQueryOptions())
}

// Hook to get trending products (paginated, infinite scroll / load more)
export function useTrendingInfinite() {
  return useSuspenseInfiniteQuery(trendingInfiniteQueryOptions())
}

// Hook to get price drops
export function usePriceDrops() {
  return useSuspenseQuery(priceDropsQueryOptions())
}

// Hook to get top discounts (paginated, infinite scroll / load more)
export function useTopDiscountsInfinite() {
  return useSuspenseInfiniteQuery(topDiscountsInfiniteQueryOptions())
}

// Hook to get popular products by category
export function useCategoryProducts(categorySlug: string) {
  return useQuery(categoryProductsQueryOptions(categorySlug))
}

// Brand facet counts scoped to a category (and all its subcategories).
// Only fetches filter metadata, not products (per_page kept at the API minimum).
export const categoryBrandsQueryOptions = (categoryId: number) =>
  queryOptions({
    queryKey: [...productKeys.all, 'category-brands', categoryId] as const,
    queryFn: async () => {
      const response = await productsApi.productSearch({
        category_id: [String(categoryId)],
        per_page: 12,
      })
      return response.data.filters?.brand || {}
    },
    enabled: categoryId > 0,
    staleTime: 5 * 60 * 1000,
  })

export function useCategoryBrands(categoryId: number) {
  return useQuery(categoryBrandsQueryOptions(categoryId))
}

// Hook to get single product
export function useProduct(slug: string) {
  return useQuery({
    ...productQueryOptions(slug),
    enabled: !!slug,
  })
}

export const priceHistoryQueryOptions = (slug: string) =>
  queryOptions({
    queryKey: productKeys.priceHistory(slug),
    queryFn: async () => {
      const response = await productsApi.productPriceHistory({ slug })
      return response.data.data ?? []
    },
    staleTime: 5 * 60 * 1000,
  })

// Hook to get a product's daily lowest-price history, for the price history chart
export function usePriceHistory(slug: string) {
  return useQuery({
    ...priceHistoryQueryOptions(slug),
    enabled: !!slug,
  })
}

export const productSearchQueryOptions = (
  params: ProductApiProductSearchRequest,
) =>
  queryOptions({
    queryKey: [...productKeys.all, 'search', params] as const,
    queryFn: async () => {
      // Build Meilisearch filter string from params
      const filters: string[] = []

      // Price range filter
      if (params.price_min !== undefined) {
        filters.push(`lowest_price >= ${params.price_min}`)
      }
      if (params.price_max !== undefined) {
        filters.push(`lowest_price <= ${params.price_max}`)
      }

      // Build query params
      const queryParams = new URLSearchParams()
      if (params.q) queryParams.append('query', params.q)
      const response = await productsApi.productSearch({
        ...params,
        // sort: params.sort,
        // per_page: params.per_page,
      })
      return response.data
    },
    staleTime: 1 * 60 * 1000, // 1 minute
  })

export function useProductSearch(params: ProductApiProductSearchRequest) {
  return useSuspenseQuery(productSearchQueryOptions(params))
}

// Infinite scroll version for product search
export function useProductSearchInfinite(
  params: Omit<ProductApiProductSearchRequest, 'page'>,
) {
  return useSuspenseInfiniteQuery({
    queryKey: [...productKeys.all, 'search-infinite', params] as const,
    queryFn: async ({ pageParam = 1 }) => {
      const response = await productsApi.productSearch({
        ...params,
        page: pageParam,
        per_page: params.per_page || 24,
      })
      return response.data
    },
    initialPageParam: 1,
    getNextPageParam: (lastPage) => {
      // Return next page number if there are more pages
      if (lastPage.has_more && lastPage.current_page) {
        return lastPage.current_page + 1
      }
      return undefined
    },
    staleTime: 1 * 60 * 1000, // 1 minute
  })
}
