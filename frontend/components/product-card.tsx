'use client'

import Link from 'next/link'
import Image from 'next/image'
import { TrendingUp, Clock } from 'lucide-react'
import { Card, CardContent } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { cn } from '@/lib/utils'

interface ProductCardProps {
  id: number
  name: string
  slug: string
  image: string
  category?: {
    name: string
    slug: string
  }
  lowest_price: number
  highest_price?: number
  store_count: number
  view_count: number
  created_at?: string | null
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
  const discount =
    highest_price && lowest_price && highest_price > lowest_price
      ? Math.round(((highest_price - lowest_price) / highest_price) * 100)
      : 0

  const priceColor = showDiscount ? 'text-green-600' : 'text-primary'

  return (
    <Link href={`/product/${slug}`} className={cn('shrink-0 w-72', className)}>
      <Card className="group h-full transition-all duration-300 hover:shadow-lg hover:-translate-y-1 overflow-hidden">
        <CardContent className="p-3 relative">
          {/* Discount badge */}
          {showDiscount && discount > 0 && (
            <div className="absolute top-2 left-2 z-10">
              <Badge className="bg-rose-100 hover:bg-rose-100 text-rose-600 border-0">
                -{discount}%
              </Badge>
            </div>
          )}

          {/* Product Image */}
          <div className="aspect-square rounded-xl bg-gray-100 flex items-center justify-center mb-3 overflow-hidden relative">
            {image && image !== 'no image found' ? (
              <Image
                src={image}
                alt={name}
                fill
                className="object-contain p-4 transition-transform duration-300 group-hover:scale-110"
                sizes="(max-width: 768px) 100vw, (max-width: 1200px) 50vw, 33vw"
              />
            ) : (
              <span className="text-6xl">📦</span>
            )}
          </div>

          <div className="flex items-center justify-between mb-2">
            <Badge variant="secondary" className="text-xs">
              {category?.name || 'General'}
            </Badge>
            {showViewCount && (
              <span className="text-xs text-green-600 font-medium flex items-center gap-1">
                <TrendingUp className="h-3 w-3" />
                {view_count}
              </span>
            )}
          </div>

          <h3 className="font-medium line-clamp-2 mb-2 group-hover:text-primary transition-colors">
            {name}
          </h3>

          <div className="flex items-baseline gap-2 mb-2">
            <span className={cn('text-xl font-bold', priceColor)}>
              ${lowest_price}
            </span>
            {highest_price && lowest_price !== highest_price && (
              <span className="text-sm text-muted-foreground line-through">
                ${highest_price}
              </span>
            )}
          </div>

          {showDate && created_at ? (
            <div className="flex items-center gap-1 text-xs text-muted-foreground">
              <Clock className="h-3 w-3" />
              <span>{new Date(created_at).toLocaleDateString()}</span>
            </div>
          ) : (
            <p className="text-xs text-muted-foreground">
              Compare {store_count} stores
            </p>
          )}
        </CardContent>
      </Card>
    </Link>
  )
}
