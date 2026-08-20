import { dehydrate, HydrationBoundary, QueryClient } from '@tanstack/react-query'
import { topDiscountsInfiniteQueryOptions } from '@/lib/hooks/use-products'
import { bannerQueryOptions } from '@/lib/hooks/use-banners'
import { DealsGrid } from '@/components/products/deals-grid'
import { PageBanner } from '@/components/banner/page-banner'
import { SafeSection } from '@/app/safe-section'
import { Skeleton } from '@/components/ui/skeleton'
import { getTranslations } from 'next-intl/server'
import { Tag } from 'lucide-react'

export const dynamic = 'force-dynamic'

const skeleton = (
  <div className="flex gap-8">
    <div className="hidden w-72 flex-shrink-0 lg:block">
      <Skeleton className="h-80 rounded-lg" />
    </div>
    <div className="grid flex-1 grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4">
      {[...Array(20)].map((_, i) => (
        <Skeleton key={i} className="h-80 rounded-xl" />
      ))}
    </div>
  </div>
)

export default async function DealsPage() {
  const t = await getTranslations('deals')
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
    queryClient.prefetchInfiniteQuery(topDiscountsInfiniteQueryOptions()),
    queryClient.prefetchQuery(bannerQueryOptions('deals')),
  ])

  return (
    <HydrationBoundary state={dehydrate(queryClient)}>
      <main className="container mx-auto px-4 py-10 md:py-14">
        <PageBanner page="deals" />
        <p className="text-sm font-medium text-muted-foreground mb-2">
          {t('productCount')}
        </p>
        <div className="mb-8">
          <div className="flex items-center gap-2 text-green-600 mb-2">
            <Tag className="h-5 w-5" />
            <span className="text-sm font-medium">{t('eyebrow')}</span>
          </div>
          <h1 className="text-3xl md:text-4xl font-bold">{t('title')}</h1>
          <p className="text-muted-foreground mt-2">{t('subtitle')}</p>
        </div>
        <SafeSection fallback={skeleton}>
          <DealsGrid />
        </SafeSection>
      </main>
    </HydrationBoundary>
  )
}
