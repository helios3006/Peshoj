import { Suspense } from 'react'
import {
  dehydrate,
  HydrationBoundary,
  QueryClient,
} from '@tanstack/react-query'
import { productQueryOptions } from '@/lib/hooks/use-products'
import { ProductDetailView } from '@/components/products/product-detail-view'
import { notFound } from 'next/navigation'
import { productsApi } from '@/src/api/client'

export const metadata = {
  title: 'Product Details | Price Comparison',
  description: 'View detailed product information and compare prices',
}

// Force dynamic rendering to prevent build-time API calls
export const dynamic = 'force-dynamic'

interface ProductPageProps {
  params: Promise<{
    slug: string
  }>
}

export default async function ProductPage({ params }: ProductPageProps) {
  const { slug } = await params

  const queryClient = new QueryClient()

  try {
    // Prefetch product data
    await queryClient.prefetchQuery(productQueryOptions(slug))
  } catch (error) {
    notFound()
  }

  return (
    <HydrationBoundary state={dehydrate(queryClient)}>
      <ProductDetailView slug={slug} />
    </HydrationBoundary>
  )
}
