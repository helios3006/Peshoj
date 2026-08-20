'use client'

import { useMemo, useState } from 'react'
import { useTranslations } from 'next-intl'
import { Loader2 } from 'lucide-react'
import { useTopDiscountsInfinite } from '@/lib/hooks/use-products'
import { ProductCard } from '@/components/product-card'
import { Button } from '@/components/ui/button'
import { DealsFilterPanel } from '@/components/products/deals-filter-panel'

export function DealsGrid() {
  const t = useTranslations('common')
  const { data, fetchNextPage, hasNextPage, isFetchingNextPage } =
    useTopDiscountsInfinite()
  const [selectedThreshold, setSelectedThreshold] = useState<number | null>(
    null,
  )

  const products = useMemo(
    () => data.pages.flatMap((page) => page.data || []),
    [data],
  )

  const filteredProducts = useMemo(() => {
    if (selectedThreshold === null) return products
    return products.filter(
      (product) =>
        Math.round(Number(product.discount_percentage) || 0) >=
        selectedThreshold,
    )
  }, [products, selectedThreshold])

  return (
    <div className="flex gap-8">
      <div className="hidden w-72 flex-shrink-0 lg:block">
        <DealsFilterPanel
          selected={selectedThreshold}
          onSelect={setSelectedThreshold}
        />
      </div>

      <div className="flex-1">
        <div className="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4">
          {filteredProducts.map((product) => (
            <ProductCard key={product.id} {...product} showDiscount={true} />
          ))}
        </div>

        {selectedThreshold === null && hasNextPage && (
          <div className="mt-12 flex flex-col items-center gap-4">
            <Button
              onClick={() => fetchNextPage()}
              disabled={isFetchingNextPage}
              variant="outline"
              size="lg"
              className="min-w-[200px]"
            >
              {isFetchingNextPage ? (
                <>
                  <Loader2 className="mr-2 h-4 w-4 animate-spin" />
                  {t('loading')}
                </>
              ) : (
                t('showMore')
              )}
            </Button>
          </div>
        )}
      </div>
    </div>
  )
}
