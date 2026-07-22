import { useQuery, queryOptions } from '@tanstack/react-query'
import axios from 'axios'
import { bannersApi } from '@/src/api/client'

export const bannerQueryOptions = (page: string) =>
  queryOptions({
    queryKey: ['banners', page] as const,
    queryFn: async () => {
      try {
        const response = await bannersApi.bannerShow({ page })
        return response.data.data
      } catch (error) {
        // No active banner configured for this page is a normal state, not an error
        if (axios.isAxiosError(error) && error.response?.status === 404) {
          return null
        }
        throw error
      }
    },
    staleTime: 5 * 60 * 1000, // 5 minutes
  })

// Hook to get the active banner for a page (returns null if none is configured)
export function useBanner(page: string) {
  return useQuery(bannerQueryOptions(page))
}
