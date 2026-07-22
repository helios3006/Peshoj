import { dehydrate, HydrationBoundary, QueryClient } from '@tanstack/react-query'
import { trendingProductsQueryOptions } from '@/lib/hooks/use-products'
import { bannerQueryOptions } from '@/lib/hooks/use-banners'
import { TrendingGrid } from '@/components/products/trending-grid'
import { PageBanner } from '@/components/banner/page-banner'
import { SafeSection } from '@/app/safe-section'
import { Skeleton } from '@/components/ui/skeleton'
import { TrendingUp } from 'lucide-react'

export const dynamic = 'force-dynamic'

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

  await Promise.all([
    queryClient.prefetchQuery(trendingProductsQueryOptions()),
    queryClient.prefetchQuery(bannerQueryOptions('trending')),
  ])

  return (
    <HydrationBoundary state={dehydrate(queryClient)}>
      <main className="container mx-auto px-4 py-10 md:py-14">
        <PageBanner page="trending" />
        <div className="mb-8">
          <div className="flex items-center gap-2 text-primary mb-2">
            <TrendingUp className="h-5 w-5" />
            <span className="text-sm font-medium">Në Modë</span>
          </div>
          <h1 className="text-3xl md:text-4xl font-bold">Produktet më të kërkuara</h1>
        </div>
        <SafeSection fallback={skeleton}>
          <TrendingGrid />
        </SafeSection>
      </main>
    </HydrationBoundary>
  )
}
