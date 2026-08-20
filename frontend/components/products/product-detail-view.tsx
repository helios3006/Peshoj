'use client'

import { useTranslations } from 'next-intl'
import { useProduct } from '@/lib/hooks/use-products'
import { resolveImageUrl } from '@/lib/utils'
import { Skeleton } from '@/components/ui/skeleton'
import { Card, CardContent } from '@/components/ui/card'
import { AlertCircle } from 'lucide-react'
import { ProductHeader } from './product-header'
import { ProductBreadcrumb } from './product-breadcrumb'
import { ProductImageGallery } from './product-image-gallery'
import { ProductPriceComparison } from './product-price-comparison'
import { ProductReviews } from './product-reviews'
import { ProductSpecifications } from './product-specifications'
import { SimilarProducts } from './similar-products'
import { ProductTabsNav } from './product-tabs-nav'
import { ProductPriceHistory } from './product-price-history'
import { AiDescription, ProductDetailsSection } from './product-details-section'

interface ProductDetailViewProps {
  slug: string
}

export function ProductDetailView({ slug }: ProductDetailViewProps) {
  const t = useTranslations('product')
  const { data: product, isLoading, error } = useProduct(slug)

  if (isLoading) {
    return <ProductDetailSkeleton />
  }

  if (error || !product) {
    return (
      <div className="container mx-auto px-4 py-12">
        <Card className="border-red-200 dark:border-red-800 bg-red-50 dark:bg-red-950/20">
          <CardContent className="flex items-start gap-3 p-6">
            <AlertCircle className="h-5 w-5 text-red-600 dark:text-red-400 shrink-0 mt-0.5" />
            <div>
              <h3 className="font-semibold text-red-800 dark:text-red-300 mb-1">
                {t('notFoundTitle')}
              </h3>
              <p className="text-sm text-red-700 dark:text-red-400">
                {t('notFoundBody')}
              </p>
            </div>
          </CardContent>
        </Card>
      </div>
    )
  }

  const lowestPrice =
    product.prices && product.prices.length > 0
      ? Math.min(...product.prices.map((p) => Number(p.price)))
      : undefined

  return (
    <div className="container mx-auto px-4 py-8">
      {/* Breadcrumb */}
      <ProductBreadcrumb
        category={product.category}
        productName={product.name}
      />

      <div className="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
        {/* Left Column - Images */}
        <ProductImageGallery
          images={product.images || []}
          name={product.name}
          productId={product.id}
          viewCount={product.view_count}
        />

        {/* Right Column - Product Info */}
        <div className="space-y-6">
          <ProductHeader
            id={product.id}
            name={product.name}
            brand={product.brand || ''}
            model={product.model || ''}
            imageUrl={resolveImageUrl(
              (product.images?.find((img) => img.is_primary) ?? product.images?.[0])?.url as unknown as string
            )}
            currentPrice={lowestPrice}
          />

          {/* Short description */}
          {product.short_description && (
            <div>
              <p className="line-clamp-4 text-base leading-relaxed text-muted-foreground">
                {product.short_description}
              </p>
              <a
                href="#product-details"
                className="text-base font-medium text-primary hover:underline"
              >
                {t('readMore')}
              </a>
            </div>
          )}
        </div>
      </div>

      <ProductTabsNav />

      <div className="space-y-12">
        {/* Prices — the store-by-store price list for this exact product */}
        <section id="prices" className="scroll-mt-32 space-y-12">
          {product.prices && product.prices.length > 0 && (
            <ProductPriceComparison
              prices={product.prices}
              variants={product.variants}
            />
          )}

          <SimilarProducts
            productName={product.name}
            categoryId={product.category?.id}
            categorySlug={product.category?.slug}
            currentProductId={product.id}
            currentBrand={product.brand}
          />
        </section>

        {/* Reviews */}
        <ProductReviews slug={product.slug} productName={product.name} />

        {/* Price history */}
        <section id="price-history" className="scroll-mt-32">
          <ProductPriceHistory slug={product.slug} currentLowestPrice={lowestPrice} />
        </section>

        {/* Product details */}
        <section id="product-details" className="scroll-mt-32">
          <ProductDetailsSection
            productName={product.name}
            description={product.description}
            shortDescription={product.short_description}
            aiDescription={product.ai_description as unknown as AiDescription | null}
            lowestPrice={lowestPrice}
            storeCount={product.prices?.length}
            categoryName={product.category?.name}
            categorySlug={product.category?.slug}
          />
        </section>

        {/* Features */}
        <ProductSpecifications
          specifications={
            product.specifications &&
            typeof product.specifications === 'object' &&
            !Array.isArray(product.specifications)
              ? product.specifications
              : {}
          }
        />
      </div>
    </div>
  )
}

function ProductDetailSkeleton() {
  return (
    <div className="container mx-auto px-4 py-8">
      <Skeleton className="h-5 w-96 mb-6" />

      <div className="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-12">
        <Skeleton className="h-125 w-full rounded-lg" />

        <div className="space-y-6">
          <Skeleton className="h-10 w-3/4" />
          <Skeleton className="h-6 w-1/2" />
          <Skeleton className="h-32 w-full" />
          <Skeleton className="h-20 w-full" />
        </div>
      </div>

      <Skeleton className="h-64 w-full" />
    </div>
  )
}
