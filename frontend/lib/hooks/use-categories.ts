import { useQuery } from '@tanstack/react-query'
import { categoriesApi } from '@/src/api/client'

// Query keys
const categoryKeys = {
  all: ['categories'] as const,
  detail: (slug: string) => ['categories', slug] as const,
}

// Hook to get all categories
export function useCategories() {
  return useQuery({
    queryKey: categoryKeys.all,
    queryFn: async () => {
      const response = await categoriesApi.categoryIndex()
      return response.data
    },
    staleTime: 10 * 60 * 1000, // 10 minutes - categories don't change often
  })
}

// Hook to get single category
export function useCategory(slug: string) {
  return useQuery({
    queryKey: categoryKeys.detail(slug),
    queryFn: async () => {
      const response = await categoriesApi.categoryShow({ slug })
      return response.data
    },
    staleTime: 10 * 60 * 1000,
  })
}
