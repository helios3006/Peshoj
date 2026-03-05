import {
  HeroSection,
  HowItWorksSection,
  PopularSearchesSection,
  CategoriesSection,
  StatisticsSection,
  TrendingProductsSection,
  PriceDropsSection,
} from '@/components/home'
import {
  dehydrate,
  HydrationBoundary,
  QueryClient,
} from '@tanstack/react-query'
import { categoriesQueryOptions } from '@/lib/hooks/use-categories'
import { statisticsQueryOptions } from '@/lib/hooks/use-statistics'
import {
  trendingProductsQueryOptions,
  priceDropsQueryOptions,
} from '@/lib/hooks/use-products'
import CategoriesSkeleton from '@/components/suspense/CategoriesSkeleton'
import { SafeSection } from './safe-section'
import StatisticsSkeleton from '@/components/suspense/StatisticsSkeleton'
import TrendingProductsSkeleton from '@/components/suspense/TrendingProductsSkeleton'
import PriceDropsSkeleton from '@/components/suspense/PriceDropsSkeleton'

// Force dynamic rendering to prevent build-time API calls
export const dynamic = 'force-dynamic'

export default async function HomePage() {
  const queryClient = new QueryClient({
    defaultOptions: {
      queries: {
        staleTime: 60 * 1000, // 1 minute
        refetchOnMount: false,
        refetchOnWindowFocus: false,
        refetchOnReconnect: false,
      },
    },
  })

  // Prefetch all queries in parallel on the server using exported query options
  await Promise.all([
    queryClient.prefetchQuery(categoriesQueryOptions()),
    queryClient.prefetchQuery(statisticsQueryOptions()),
    queryClient.prefetchQuery(trendingProductsQueryOptions()),
    queryClient.prefetchQuery(priceDropsQueryOptions()),
  ])

  return (
    <HydrationBoundary state={dehydrate(queryClient)}>
      <HeroSection />
      <SafeSection fallback={<CategoriesSkeleton />}>
        <CategoriesSection />
      </SafeSection>
      <SafeSection fallback={<StatisticsSkeleton />}>
        <StatisticsSection />
      </SafeSection>
      <SafeSection fallback={<TrendingProductsSkeleton />}>
        <TrendingProductsSection />
      </SafeSection>
      <SafeSection fallback={<PriceDropsSkeleton />}>
        <PriceDropsSection />
      </SafeSection>
      <HowItWorksSection />
      <PopularSearchesSection />
    </HydrationBoundary>
  )
}
