import { dehydrate, HydrationBoundary, QueryClient } from '@tanstack/react-query'
import { topDiscountsQueryOptions } from '@/lib/hooks/use-products'
import { DealsGrid } from '@/components/products/deals-grid'
import { SafeSection } from '@/app/safe-section'
import { Skeleton } from '@/components/ui/skeleton'
import { Tag } from 'lucide-react'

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

export default async function DealsPage() {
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

  await queryClient.prefetchQuery(topDiscountsQueryOptions())

  return (
    <HydrationBoundary state={dehydrate(queryClient)}>
      <main className="container mx-auto px-4 py-10 md:py-14">
        <div className="mb-8">
          <div className="flex items-center gap-2 text-green-600 mb-2">
            <Tag className="h-5 w-5" />
            <span className="text-sm font-medium">Best Deals</span>
          </div>
          <h1 className="text-3xl md:text-4xl font-bold">Top Discounts</h1>
          <p className="text-muted-foreground mt-2">Products with the highest price reductions</p>
        </div>
        <SafeSection fallback={skeleton}>
          <DealsGrid />
        </SafeSection>
      </main>
    </HydrationBoundary>
  )
}
