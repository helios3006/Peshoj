import {
  HeroSection,
  HowItWorksSection,
  PopularSearchesSection,
  TrendingProductsSection,
  PriceDropsSection,
} from '@/components/home'
import { CategoriesNav } from '@/components/layout/header/categories-nav'
import {
  dehydrate,
  HydrationBoundary,
  QueryClient,
} from '@tanstack/react-query'
import {
  trendingProductsQueryOptions,
  priceDropsQueryOptions,
} from '@/lib/hooks/use-products'
import { SafeSection } from './safe-section'
import TrendingProductsSkeleton from '@/components/suspense/TrendingProductsSkeleton'
import PriceDropsSkeleton from '@/components/suspense/PriceDropsSkeleton'

export const revalidate = 300
export const dynamic =
  process.env.SKIP_STATIC_GENERATION === 'true' ? 'force-dynamic' : 'auto'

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
    queryClient.prefetchQuery(trendingProductsQueryOptions()),
    queryClient.prefetchQuery(priceDropsQueryOptions()),
  ])

  return (
    <HydrationBoundary state={dehydrate(queryClient)}>
      <HeroSection />
      <CategoriesNav />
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
