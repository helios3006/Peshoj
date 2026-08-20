'use client'

import Link from 'next/link'
import Image from 'next/image'
import { useTranslations } from 'next-intl'
import { Heart } from 'lucide-react'
import { Button } from '@/components/ui/button'
import { formatPrice, resolveImageUrl } from '@/lib/utils'
import { useUser } from '@/lib/hooks/use-auth'
import { useWatchlist } from '@/lib/hooks/use-watchlist'
import { useAuthModal } from '@/components/providers/auth-modal-provider'

const PREVIEW_COUNT = 4

export function WishlistTab({ onClose }: { onClose: () => void }) {
  const { data: user } = useUser()
  const { data: watchlist, isLoading } = useWatchlist()
  const { open: openAuthModal } = useAuthModal()
  const t = useTranslations('wishlist')

  if (!user) {
    return (
      <div className="flex flex-col items-center justify-center gap-3 py-10 text-center">
        <Heart className="h-10 w-10 text-muted-foreground/30" />
        <p className="text-sm text-muted-foreground">
          {t('loginToView')}
        </p>
        <Button size="sm" onClick={openAuthModal}>
          {t('login')}
        </Button>
      </div>
    )
  }

  if (isLoading) {
    return (
      <div className="space-y-3 py-2">
        {Array.from({ length: 3 }).map((_, i) => (
          <div key={i} className="h-14 rounded-lg bg-muted animate-pulse" />
        ))}
      </div>
    )
  }

  if (!watchlist?.length) {
    return (
      <div className="flex flex-col items-center justify-center gap-3 py-10 text-center">
        <Heart className="h-10 w-10 text-muted-foreground/30" />
        <p className="text-sm text-muted-foreground">{t('empty')}</p>
        <Link
          href="/wishlist"
          onClick={onClose}
          className="text-sm font-medium text-primary hover:underline"
        >
          {t('goToWishlistPage')}
        </Link>
      </div>
    )
  }

  const preview = watchlist.slice(0, PREVIEW_COUNT)

  return (
    <div>
      <div className="space-y-2">
        {preview.map((item) =>
          item.product ? (
            <Link
              key={item.id}
              href={`/product/${item.product.slug}`}
              onClick={onClose}
              className="flex items-center gap-3 rounded-lg p-2 hover:bg-accent transition-colors"
            >
              <div className="relative h-10 w-10 shrink-0 rounded-md bg-muted overflow-hidden">
                {resolveImageUrl(item.product.image) && (
                  <Image
                    src={resolveImageUrl(item.product.image)}
                    alt={item.product.name}
                    fill
                    className="object-contain p-1"
                    sizes="40px"
                  />
                )}
              </div>
              <div className="min-w-0 flex-1">
                <p className="truncate text-sm font-medium">{item.product.name}</p>
                <p className="text-sm text-muted-foreground">
                  {formatPrice(item.product.lowest_price)} L
                </p>
              </div>
            </Link>
          ) : null
        )}
      </div>

      <Link
        href="/wishlist"
        onClick={onClose}
        className="mt-3 flex items-center justify-center text-sm font-medium text-primary hover:underline"
      >
        {t('viewAllCount', { count: watchlist.length })}
      </Link>
    </div>
  )
}
