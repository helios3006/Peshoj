import {
  dehydrate,
  HydrationBoundary,
  QueryClient,
} from '@tanstack/react-query'
import {
  categoryQueryOptions,
  categoriesQueryOptions,
} from '@/lib/hooks/use-categories'
import { categoryProductsQueryOptions } from '@/lib/hooks/use-products'
import { CategoryDetailView } from '@/components/categories/category-detail-view'
import { notFound } from 'next/navigation'

export const metadata = {
  title: 'Category | Price Comparison',
  description: 'Browse products in this category',
}

export const revalidate = 300

interface CategoryPageProps {
  params: Promise<{
    slug: string
  }>
}

export default async function CategoryPage({ params }: CategoryPageProps) {
  const { slug } = await params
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

  // Prefetch both category and categories list on the server
  try {
    await Promise.all([
      queryClient.prefetchQuery(categoryQueryOptions(slug)),
      queryClient.prefetchQuery(categoriesQueryOptions()),
      queryClient.prefetchQuery(categoryProductsQueryOptions(slug)),
    ])
  } catch {
    notFound()
  }

  return (
    <HydrationBoundary state={dehydrate(queryClient)}>
      <CategoryDetailView slug={slug} />
    </HydrationBoundary>
  )
}
