import {
  dehydrate,
  HydrationBoundary,
  QueryClient,
} from '@tanstack/react-query'
import { productQueryOptions } from '@/lib/hooks/use-products'
import { ProductDetailView } from '@/components/products/product-detail-view'
import { notFound } from 'next/navigation'

export const metadata = {
  title: 'Product Details | Price Comparison',
  description: 'View detailed product information and compare prices',
}

export const revalidate = 60

interface ProductPageProps {
  params: Promise<{
    slug: string
  }>
}

export default async function ProductPage({ params }: ProductPageProps) {
  const { slug } = await params

  const queryClient = new QueryClient()

  try {
    await queryClient.prefetchQuery(productQueryOptions(slug))
  } catch {
    notFound()
  }

  return (
    <HydrationBoundary state={dehydrate(queryClient)}>
      <ProductDetailView slug={slug} />
    </HydrationBoundary>
  )
}
