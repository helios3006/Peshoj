import { useQuery } from '@tanstack/react-query'
import { statisticsApi } from '@/src/api/client'

// Query keys
const statisticsKeys = {
  all: ['statistics'] as const,
}

// Hook to get statistics
export function useStatistics() {
  return useQuery({
    queryKey: statisticsKeys.all,
    queryFn: async () => {
      const response = await statisticsApi.statisticsIndex()
      return response.data
    },
    staleTime: 15 * 60 * 1000, // 15 minutes - statistics don't change often
  })
}
