'use client'

import Link from 'next/link'
import Image from 'next/image'
import { Bell, Heart, Star, Store } from 'lucide-react'
import { Card, CardContent } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import {
  Popover,
  PopoverContent,
  PopoverTrigger,
} from '@/components/ui/popover'
import { cn, formatPrice, resolveImageUrl } from '@/lib/utils'
import { useState } from 'react'
import { ProductResource } from '@/src/api/generated'
import { useUser } from '@/lib/hooks/use-auth'
import { useToggleWatchlist } from '@/lib/hooks/use-watchlist'
import { useProductPriceAlert } from '@/lib/hooks/use-price-alerts'
import { useAuthModal } from '@/components/providers/auth-modal-provider'
import { useHasMounted } from '@/lib/hooks/use-has-mounted'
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
  lowest_price,
  highest_price,
  discount_percentage,
  store_count,
  showDiscount = true,
  className,
}: ProductCardProps) {
  const { data: user } = useUser()
  const { open: openAuthModal } = useAuthModal()
  const { isInWatchlist, toggle, isPending } = useToggleWatchlist(id)
  const { hasAlert, createAlert, isPending: isAlertPending } = useProductPriceAlert(id)
  const hasMounted = useHasMounted()
  const [imgError, setImgError] = useState(false)
  const [alertOpen, setAlertOpen] = useState(false)
  const [targetPrice, setTargetPrice] = useState('')

  const discount = discount_percentage ? Math.round(Number(discount_percentage)) : 0

  const priceColor = 'text-foreground'

  // Generate a deterministic rating between 4.0 and 5.0 based on product ID
  const rating = (4.0 + ((id * 7) % 10) / 10).toFixed(1)

  const handleFavoriteClick = (e: React.MouseEvent) => {
    e.preventDefault()
    e.stopPropagation()
    if (!user) {
      openAuthModal()
      return
    }
    if (!isPending) toggle()
  }

  const handleAlertTriggerClick = (e: React.MouseEvent) => {
    // No preventDefault here: Radix's PopoverTrigger checks
    // event.defaultPrevented to decide whether to toggle itself open,
    // so calling it would silently stop the popover from ever opening.
    e.stopPropagation()
    if (!user) {
      e.preventDefault()
      openAuthModal()
    }
  }

  const handleAlertSubmit = (e: React.FormEvent) => {
    e.preventDefault()
    const price = Number(targetPrice)
    if (!price || price <= 0 || isAlertPending) return
    createAlert(price)
    setTargetPrice('')
    setAlertOpen(false)
  }

  return (
    <Link href={`/product/${slug}`} className={cn('', className)}>
      <Card className="group h-full transition-all duration-300 hover:shadow-lg hover:-translate-y-1 overflow-hidden border-0 bg-card dark:bg-card">
        <CardContent className="relative p-0">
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
                hasMounted && isInWatchlist
                  ? 'fill-rose-500 text-rose-500'
                  : 'text-gray-600 dark:text-gray-400',
              )}
            />
          </button>

          {/* Price alert button */}
          <Popover open={alertOpen} onOpenChange={setAlertOpen}>
            <PopoverTrigger asChild>
              <button
                onClick={handleAlertTriggerClick}
                className="absolute top-14 right-3 z-10 w-9 h-9 rounded-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 flex items-center justify-center transition-all duration-200 hover:scale-110 hover:border-amber-300 dark:hover:border-amber-700 shadow-sm"
                aria-label="Vendos alarm çmimi"
              >
                <Bell
                  className={cn(
                    'h-4 w-4 transition-colors',
                    hasMounted && hasAlert
                      ? 'fill-amber-400 text-amber-500'
                      : 'text-gray-600 dark:text-gray-400',
                  )}
                />
              </button>
            </PopoverTrigger>
            {user && (
              <PopoverContent
                className="w-64"
                onClick={(e) => e.stopPropagation()}
              >
                <form onSubmit={handleAlertSubmit} className="space-y-3">
                  <p className="text-sm font-medium">
                    Vendos çmimin që dëshiron
                  </p>
                  <Input
                    type="number"
                    min={1}
                    step="1"
                    placeholder="p.sh. 5000"
                    value={targetPrice}
                    onChange={(e) => setTargetPrice(e.target.value)}
                    autoFocus
                  />
                  <Button type="submit" size="sm" className="w-full" disabled={isAlertPending}>
                    Vendos alarm
                  </Button>
                </form>
              </PopoverContent>
            )}
          </Popover>

          {/* Product Image */}
          <div className="aspect-square rounded-2xl bg-[rgba(102,102,153,0.05)] dark:bg-gray-900/50 flex items-center justify-center overflow-hidden relative">
            {resolveImageUrl(image) && !imgError ? (
              <Image
                src={resolveImageUrl(image)}
                alt={name}
                fill
                className="object-contain p-6 transition-transform duration-300 group-hover:scale-110"
                sizes="(max-width: 768px) 100vw, (max-width: 1200px) 50vw, 33vw"
                onError={() => setImgError(true)}
              />
            ) : (
              <span className="text-6xl">📦</span>
            )}
          </div>

          {/* Product Info */}
          <div className="space-y-2 p-4">
            {/* Name and Rating */}
            <div className="flex items-start justify-between gap-2">
              <h3 className="font-semibold text-base line-clamp-2 flex-1 text-foreground dark:text-foreground">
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
                {formatPrice(lowest_price)} L
              </span>
              {highest_price && lowest_price !== highest_price && (
                <span className="text-base text-muted-foreground line-through">
                  {formatPrice(highest_price)} L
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
