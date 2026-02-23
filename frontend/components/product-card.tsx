'use client'

import Link from 'next/link'
import Image from 'next/image'
import { TrendingUp, Clock, Heart, Star, Store } from 'lucide-react'
import { Card, CardContent } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { cn } from '@/lib/utils'
import { useState } from 'react'
import { ProductResource } from '@/src/api/generated'
interface ProductCardProps extends ProductResource {
  showDiscount?: boolean
  showViewCount?: boolean
  showDate?: boolean
  className?: string
}

export function ProductCard({
  id,
  name,
  slug,
  image,
  category,
  lowest_price,
  highest_price,
  store_count,
  view_count,
  created_at,
  showDiscount = false,
  showViewCount = false,
  showDate = false,
  className,
}: ProductCardProps) {
  const [isFavorite, setIsFavorite] = useState(false)

  const discount =
    highest_price && lowest_price && highest_price > lowest_price
      ? Math.round(((highest_price - lowest_price) / highest_price) * 100)
      : 0

  const priceColor = showDiscount
    ? 'text-green-600 dark:text-green-500'
    : 'text-primary'

  // Generate a deterministic rating between 4.0 and 5.0 based on product ID
  const rating = (4.0 + ((id * 7) % 10) / 10).toFixed(1)

  const handleFavoriteClick = (e: React.MouseEvent) => {
    e.preventDefault()
    e.stopPropagation()
    setIsFavorite(!isFavorite)
  }

  return (
    <Link
      href={`/product/${slug}`}
      className={cn('shrink-0 w-40 sm:w-72', className)}
    >
      <Card className="group h-full transition-all duration-300 hover:shadow-lg hover:-translate-y-1 overflow-hidden border-border/50 dark:border-border bg-card dark:bg-card">
        <CardContent className="relative">
          {/* Discount badge */}
          {showDiscount && discount > 0 && (
            <div className="absolute top-3 left-3 z-10">
              <Badge className="bg-rose-100 dark:bg-rose-950/80 hover:bg-rose-100 dark:hover:bg-rose-950/80 text-rose-600 dark:text-rose-400 border-0 rounded-full px-2.5 py-1 text-xs font-semibold">
                -{discount}%
              </Badge>
            </div>
          )}

          {/* Favorite button */}
          <button
            onClick={handleFavoriteClick}
            className="absolute top-3 right-3 z-10 w-9 h-9 rounded-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 flex items-center justify-center transition-all duration-200 hover:scale-110 hover:border-rose-300 dark:hover:border-rose-700 shadow-sm"
            aria-label="Add to favorites"
          >
            <Heart
              className={cn(
                'h-4 w-4 transition-colors',
                isFavorite
                  ? 'fill-rose-500 text-rose-500'
                  : 'text-gray-600 dark:text-gray-400',
              )}
            />
          </button>

          {/* Product Image */}
          <div className="aspect-square rounded-2xl bg-gray-50 dark:bg-gray-900/50 flex items-center justify-center mb-4 overflow-hidden relative">
            {image && image !== 'no image found' ? (
              <Image
                src={image}
                alt={name}
                fill
                className="object-contain p-6 transition-transform duration-300 group-hover:scale-110"
                sizes="(max-width: 768px) 100vw, (max-width: 1200px) 50vw, 33vw"
              />
            ) : (
              <span className="text-6xl">📦</span>
            )}
          </div>

          {/* Product Info */}
          <div className="space-y-2 p-4">
            {/* Name and Rating */}
            <div className="flex items-start justify-between gap-2">
              <h3 className="font-semibold text-base line-clamp-2 group-hover:text-primary transition-colors flex-1 text-foreground dark:text-foreground">
                {name}
              </h3>
              <div className="flex items-center gap-1 shrink-0">
                <Star className="h-4 w-4 fill-amber-400 text-amber-400" />
                <span className="text-sm font-medium text-foreground dark:text-foreground">
                  {rating}
                </span>
              </div>
            </div>

            {/* Price */}
            <div className="flex items-baseline gap-2">
              <span className={cn('text-2xl font-bold', priceColor)}>
                £{lowest_price.toFixed(2)}
              </span>
              {highest_price && lowest_price !== highest_price && (
                <span className="text-base text-muted-foreground line-through">
                  £{highest_price.toFixed(2)}
                </span>
              )}
            </div>

            {/* Stores indicator */}
            <div className="flex items-center gap-1.5 text-sm text-muted-foreground pt-1">
              <div className="flex items-center gap-1 px-2.5 py-1 rounded-full border border-border dark:border-border bg-background dark:bg-background">
                <Store className="h-3.5 w-3.5" />
                <span className="font-medium">{store_count}+</span>
                <span>stores</span>
              </div>
            </div>
          </div>
        </CardContent>
      </Card>
    </Link>
  )
}
