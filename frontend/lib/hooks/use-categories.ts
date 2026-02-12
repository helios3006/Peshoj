import { useQuery, queryOptions, useSuspenseQuery } from '@tanstack/react-query'
import { categoriesApi } from '@/src/api/client'

// Query keys
const categoryKeys = {
  all: ['categories'] as const,
  detail: (slug: string) => ['categories', slug] as const,
}

// Query options for reuse in SSR
export const categoriesQueryOptions = () =>
  queryOptions({
    queryKey: categoryKeys.all,
    queryFn: async () => {
      const response = await categoriesApi.categoryIndex()
      return response.data.data
    },
    staleTime: 10 * 60 * 1000, // 10 minutes
  })

export const categoryQueryOptions = (slug: string) =>
  queryOptions({
    queryKey: categoryKeys.detail(slug),
    queryFn: async () => {
      const response = await categoriesApi.categoryShow({ slug })
      return response.data.data
    },
    staleTime: 10 * 60 * 1000,
  })

// Hook to get all categories
export function useCategories() {
  return useSuspenseQuery(categoriesQueryOptions())
}

// Hook to get single category
export function useCategory(slug: string) {
  return useQuery(categoryQueryOptions(slug))
}
