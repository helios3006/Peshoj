import {
  dehydrate,
  HydrationBoundary,
  QueryClient,
} from '@tanstack/react-query'
import { categoriesQueryOptions } from '@/lib/hooks/use-categories'
import { AllCategoriesView } from '@/components/categories/all-categories-view'
import { SafeSection } from '../safe-section'

export const metadata = {
  title: 'All Categories | Price Comparison',
  description: 'Browse all product categories and find the best deals',
}

export const revalidate = 3600
export const dynamic =
  process.env.SKIP_STATIC_GENERATION === 'true' ? 'force-dynamic' : 'auto'

export default async function CategoriesPage() {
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

  // Prefetch categories on the server
  await queryClient.prefetchQuery(categoriesQueryOptions())

  return (
    <HydrationBoundary state={dehydrate(queryClient)}>
      <SafeSection fallback={<div className="p-4">Loading categories...</div>}>
        <AllCategoriesView />
      </SafeSection>
    </HydrationBoundary>
  )
}
