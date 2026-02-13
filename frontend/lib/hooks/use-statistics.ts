import { useQuery, queryOptions, useSuspenseQuery } from '@tanstack/react-query'
import { statisticsApi } from '@/src/api/client'

// Query keys
const statisticsKeys = {
  all: ['statistics'] as const,
}

// Query options for reuse in SSR
export const statisticsQueryOptions = () =>
  queryOptions({
    queryKey: statisticsKeys.all,
    queryFn: async () => {
      const response = await statisticsApi.statisticsIndex()
      return response.data.data
    },
    staleTime: 15 * 60 * 1000, // 15 minutes
  })

// Hook to get statistics
export function useStatistics() {
  return useSuspenseQuery(statisticsQueryOptions())
}
