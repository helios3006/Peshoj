'use client'

import { useState } from 'react'
import Image from 'next/image'
import { useTranslations } from 'next-intl'
import { ProductPriceResource, ProductVariantResource } from '@/src/api/generated'
import { Badge } from '@/components/ui/badge'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { ExternalLink, Store, TrendingDown, Package } from 'lucide-react'
import { cn, formatPrice } from '@/lib/utils'
import { Button, buttonVariants } from '@/components/ui/button'
import { ProductVariants } from './product-variants'

interface ProductPriceComparisonProps {
  prices: ProductPriceResource[]
  variants?: ProductVariantResource[]
}

export function ProductPriceComparison({ prices, variants = [] }: ProductPriceComparisonProps) {
  const [showAll, setShowAll] = useState(false)
  const t = useTranslations('product.priceComparison')

  // Sort prices by price ascending
  const sortedPrices = [...prices].sort((a, b) => Number(a.price) - Number(b.price))
  
  // Show only first 5 by default
  const displayPrices = showAll ? sortedPrices : sortedPrices.slice(0, 5)
  
  const lowestPrice = Number(sortedPrices[0]?.price || 0)
  const highestPrice = Number(sortedPrices[sortedPrices.length - 1]?.price || 0)
  const savingsAmount = highestPrice - lowestPrice
  const savingsPercentage = highestPrice > 0
    ? Math.round((savingsAmount / highestPrice) * 100)
    : 0

  return (
    <Card className="border-border shadow-sm">
      <CardHeader>
        <div className="flex items-start justify-between">
          <div>
            <CardTitle className="text-2xl font-bold">{t('title')}</CardTitle>
            
          </div>
          
          {savingsPercentage > 0 && (
            <Badge className="bg-green-100 dark:bg-green-950/80 hover:bg-green-100 dark:hover:bg-green-950/80 text-green-600 dark:text-green-400 border-0 px-3 py-1.5">
              <TrendingDown className="h-3.5 w-3.5 mr-1" />
              {t('saveUpTo', { percentage: savingsPercentage })}
            </Badge>
          )}
        </div>
      </CardHeader>

      <CardContent className="space-y-3">
        {displayPrices.map((price, index) => (
          <PriceRow
            key={price.id}
            price={price}
            isLowest={index === 0}
            savingsFromLowest={Number(price.price) - lowestPrice}
          />
        ))}

        {/* Show More/Less Button */}
        {sortedPrices.length > 5 && (
          <Button
            variant="outline"
            className="w-full"
            onClick={() => setShowAll(!showAll)}
          >
            {showAll
              ? t('showLess')
              : t('showMoreStores', { count: sortedPrices.length - 5 })}
          </Button>
        )}

        {variants.length > 0 && (
          <div className="pt-3 border-t border-border">
            <ProductVariants variants={variants} />
          </div>
        )}
      </CardContent>
    </Card>
  )
}

interface PriceRowProps {
  price: ProductPriceResource
  isLowest: boolean
  savingsFromLowest: number
}

function PriceRow({ price, isLowest, savingsFromLowest }: PriceRowProps) {
  const t = useTranslations('product.priceComparison')
  const hasDiscount = Boolean(price.is_on_sale) && price.original_price && Number(price.original_price) > Number(price.price)
  const isAvailable = price.is_available && price.stock_status !== 'out_of_stock'


  return (
    <div
      className={cn(
        'flex items-center gap-4 p-4 rounded-lg border transition-all hover:shadow-md',
        isLowest
          ? 'border-green-500 bg-green-50 dark:bg-green-950/20'
          : 'border-border bg-card'
      )}
    >
      {/* Store Logo & Name */}
      <div className="flex items-center gap-3 flex-1 min-w-0">
        {price.store?.logo_url ? (
          <div className="relative h-12 w-12 rounded-lg border border-border bg-background shrink-0 overflow-hidden">
            <Image
              src={price.store.logo_url}
              alt={price.store.name || t('store')}
              fill
              className="object-contain p-1"
              sizes="48px"
            />
          </div>
        ) : (
          <div className="h-12 w-12 rounded-lg border border-border bg-muted flex items-center justify-center shrink-0">
            <Store className="h-6 w-6 text-muted-foreground" />
          </div>
        )}

        <div className="min-w-0 flex-1">
          <p className="font-semibold text-foreground truncate">
            {price.store?.name || t('unknownStore')}
          </p>
          <div className="flex items-center gap-2 mt-1">
            {/* Stock Status */}
            {isAvailable ? (
              <Badge variant="outline" className="text-xs bg-green-50 dark:bg-green-950/30 text-green-700 dark:text-green-400 border-green-200 dark:border-green-800">
                <Package className="h-3 w-3 mr-1" />
                {t('inStock')}
              </Badge>
            ) : (
              <Badge variant="outline" className="text-xs bg-red-50 dark:bg-red-950/30 text-red-700 dark:text-red-400 border-red-200 dark:border-red-800">
                {t('outOfStock')}
              </Badge>
            )}

            {/* Condition */}
            {price.condition && price.condition !== 'new' && (
              <Badge variant="outline" className="text-xs capitalize">
                {price.condition}
              </Badge>
            )}
          </div>
        </div>
      </div>

      {/* Price & Discount */}
      <div className="text-right shrink-0">
        <div className="flex items-baseline gap-2 justify-end">
          <span
            className={cn(
              'text-2xl font-bold',
              isLowest
                ? 'text-green-600 dark:text-green-500'
                : 'text-foreground'
            )}
          >
            {formatPrice(price.price)} L
          </span>

          {hasDiscount && (
            <span className="text-sm text-muted-foreground line-through">
              {formatPrice(price.original_price)} L
            </span>
          )}
        </div>

        {/* Savings or Discount Badge */}
        {isLowest ? (
          <Badge className="mt-1 bg-green-600 hover:bg-green-600 text-white">
            {t('lowestPrice')}
          </Badge>
        ) : savingsFromLowest > 0 ? (
          <p className="text-xs text-muted-foreground mt-1">
            {t('versusLowest', { amount: formatPrice(savingsFromLowest) })}
          </p>
        ) : null}
      </div>

      {/* Go to Store Button — routes through the backend's click-tracking
          redirect (logs the click, sets an attribution cookie, then sends
          the browser on to the store) rather than linking directly. */}
      <a
        href={`${process.env.NEXT_PUBLIC_API_URL}/go/${price.id}`}
        target="_blank"
        rel="noopener noreferrer"
        className={cn(buttonVariants(), 'shrink-0')}
      >
        {t('viewAtStore', { store: price.store?.name || t('unknownStore') })}
        <ExternalLink className="ml-2 h-4 w-4" />
      </a>
    </div>
  )
}
