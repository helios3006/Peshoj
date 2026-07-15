import { dehydrate, HydrationBoundary, QueryClient } from '@tanstack/react-query'
import { trendingProductsQueryOptions } from '@/lib/hooks/use-products'
import { TrendingGrid } from '@/components/products/trending-grid'
import { SafeSection } from '@/app/safe-section'
import { Skeleton } from '@/components/ui/skeleton'
import { TrendingUp } from 'lucide-react'

export const revalidate = 300
export const dynamic =
  process.env.SKIP_STATIC_GENERATION === 'true' ? 'force-dynamic' : 'auto'

const skeleton = (
  <div className="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4">
    {[...Array(20)].map((_, i) => (
      <Skeleton key={i} className="h-80 rounded-xl" />
    ))}
  </div>
)

export default async function TrendingPage() {
  const queryClient = new QueryClient({
    defaultOptions: {
      queries: {
        staleTime: 60 * 1000,
        refetchOnMount: false,
        refetchOnWindowFocus: false,
        refetchOnReconnect: false,
      },
    },
  })

  await queryClient.prefetchQuery(trendingProductsQueryOptions())

  return (
    <HydrationBoundary state={dehydrate(queryClient)}>
      <main className="container mx-auto px-4 py-10 md:py-14">
        <div className="mb-8">
          <div className="flex items-center gap-2 text-primary mb-2">
            <TrendingUp className="h-5 w-5" />
            <span className="text-sm font-medium">Trending Now</span>
          </div>
          <h1 className="text-3xl md:text-4xl font-bold">Most Searched Products</h1>
        </div>
        <SafeSection fallback={skeleton}>
          <TrendingGrid />
        </SafeSection>
      </main>
    </HydrationBoundary>
  )
}
