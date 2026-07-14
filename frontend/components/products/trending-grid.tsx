'use client'

import { useTrendingProducts } from '@/lib/hooks/use-products'
import { ProductCard } from '@/components/product-card'

export function TrendingGrid() {
  const { data: products } = useTrendingProducts()
  return (
    <div className="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4">
      {products.map((product) => (
        <ProductCard key={product.id} {...product} showViewCount={true} />
      ))}
    </div>
  )
}
