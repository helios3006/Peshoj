import {
  dehydrate,
  HydrationBoundary,
  QueryClient,
} from '@tanstack/react-query'
import { productQueryOptions } from '@/lib/hooks/use-products'
import { ProductDetailView } from '@/components/products/product-detail-view'
import { notFound, permanentRedirect } from 'next/navigation'

export const metadata = {
  title: 'Product Details | Price Comparison',
  description: 'View detailed product information and compare prices',
}

interface ProductPageProps {
  params: Promise<{
    slug: string
  }>
}

export default async function ProductPage({ params }: ProductPageProps) {
  const { slug } = await params

  const queryClient = new QueryClient()

  let product
  try {
    product = await queryClient.fetchQuery(productQueryOptions(slug))
  } catch {
    notFound()
  }

  // The API resolves both current and retired slugs to the same product,
  // always returning its current canonical slug (see
  // ProductController::show() / ProductSlugRedirect) — a mismatch here
  // means this URL is a retired slug, so send the browser to the real one.
  if (product.slug !== slug) {
    permanentRedirect(`/product/${product.slug}`)
  }

  return (
    <HydrationBoundary state={dehydrate(queryClient)}>
      <ProductDetailView slug={slug} />
    </HydrationBoundary>
  )
}
