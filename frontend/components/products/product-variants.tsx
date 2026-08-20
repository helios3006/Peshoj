'use client'

import Link from 'next/link'
import Image from 'next/image'
import { useTranslations } from 'next-intl'
import { ProductVariantResource } from '@/src/api/generated'
import { Badge } from '@/components/ui/badge'
import { cn, formatPrice } from '@/lib/utils'
import { ExternalLink, Package, Store } from 'lucide-react'
import { buttonVariants } from '@/components/ui/button'

interface ProductVariantsProps {
  variants: ProductVariantResource[]
}

export function ProductVariants({ variants }: ProductVariantsProps) {
  const t = useTranslations('product.variants')

  if (variants.length === 0) return null

  return (
    <div>
      <h2 className="text-sm font-medium text-muted-foreground mb-3">{t('title')}</h2>
      <div className="space-y-3">
        {variants.map((variant) => (
          <VariantRow key={variant.id} variant={variant} />
        ))}
      </div>
    </div>
  )
}

function VariantRow({ variant }: { variant: ProductVariantResource }) {
  const t = useTranslations('product.priceComparison')
  const price = variant.price
  const hasDiscount = Boolean(price.is_on_sale) && price.original_price && Number(price.original_price) > Number(price.price)
  const isAvailable = price.is_available && price.stock_status !== 'out_of_stock'

  return (
    <div className="flex items-center gap-4 rounded-lg border border-border bg-card p-4 transition-all hover:shadow-md">
      {/* Variant thumbnail + store name */}
      <Link href={`/product/${variant.slug}`} className="flex min-w-0 flex-1 items-center gap-3">
        {variant.image ? (
          <div className="relative h-12 w-12 shrink-0 overflow-hidden rounded-lg border border-border bg-background">
            <Image
              src={variant.image}
              alt={variant.name}
              fill
              className="object-contain p-1"
              sizes="48px"
            />
          </div>
        ) : (
          <div className="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg border border-border bg-muted">
            <Store className="h-6 w-6 text-muted-foreground" />
          </div>
        )}

        <div className="min-w-0 flex-1">
          <p className="truncate font-semibold text-foreground">
            {price.store?.name || t('unknownStore')}
          </p>
          <div className="mt-1 flex items-center gap-2">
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
          </div>
        </div>
      </Link>

      {/* Price */}
      <div className="shrink-0 text-right">
        <div className="flex items-baseline justify-end gap-2">
          <span className="text-2xl font-bold text-foreground">
            {formatPrice(price.price)} L
          </span>
          {hasDiscount && (
            <span className="text-sm text-muted-foreground line-through">
              {formatPrice(price.original_price)} L
            </span>
          )}
        </div>
      </div>

      {/* Go to store — same click-tracked redirect as the main price rows */}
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
