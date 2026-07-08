'use client'

import { useTopDiscounts } from '@/lib/hooks/use-products'
import { ProductCard } from '@/components/product-card'

export function DealsGrid() {
  const { data: products } = useTopDiscounts()
  return (
    <div className="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4">
      {products.map((product) => (
        <ProductCard key={product.id} {...product} showDiscount={true} />
      ))}
    </div>
  )
}
