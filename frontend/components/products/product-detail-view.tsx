'use client'

import { useProduct } from '@/lib/hooks/use-products'
import { Skeleton } from '@/components/ui/skeleton'
import { Card, CardContent } from '@/components/ui/card'
import { AlertCircle } from 'lucide-react'
import { ProductHeader } from './product-header'
import { ProductBreadcrumb } from './product-breadcrumb'
import { ProductImageGallery } from './product-image-gallery'
import { ProductPriceComparison } from './product-price-comparison'
import { ProductSpecifications } from './product-specifications'
import { SimilarProducts } from './similar-products'

interface ProductDetailViewProps {
  slug: string
}

export function ProductDetailView({ slug }: ProductDetailViewProps) {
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
                Product Not Found
              </h3>
              <p className="text-sm text-red-700 dark:text-red-400">
                The product you&apos;re looking for doesn&apos;t exist or has
                been removed.
              </p>
            </div>
          </CardContent>
        </Card>
      </div>
    )
  }

  return (
    <div className="container mx-auto px-4 py-8">
      {/* Breadcrumb */}
      <ProductBreadcrumb
        category={product.category}
        productName={product.name}
      />

      <div className="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-12">
        {/* Left Column - Images */}
        <ProductImageGallery
          images={product.images || []}
          name={product.name}
        />

        {/* Right Column - Product Info */}
        <div className="space-y-6">
          <ProductHeader
            name={product.name}
            brand={product.brand || ''}
            model={product.model || ''}
            viewCount={product.view_count}
          />

          {/* Price Comparison */}
          {product.prices && product.prices.length > 0 && (
            <ProductPriceComparison prices={product.prices} />
          )}

          {/* Description */}
          {product.description && (
            <div className="border-t pt-6">
              <h2 className="text-lg font-semibold mb-3">Description</h2>
              <p className="text-muted-foreground leading-relaxed">
                {product.description}
              </p>
            </div>
          )}
        </div>
      </div>

      {/* Specifications */}
      {product.specifications &&
        typeof product.specifications === 'object' &&
        !Array.isArray(product.specifications) &&
        Object.keys(product.specifications).length > 0 && (
          <ProductSpecifications specifications={product.specifications} />
        )}

      {/* Similar Products */}
      <SimilarProducts
        productName={product.name}
        categoryId={product.category?.id}
        categorySlug={product.category?.slug}
        currentProductId={product.id}
        currentBrand={product.brand}
      />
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
