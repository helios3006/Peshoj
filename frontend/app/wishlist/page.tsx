'use client'

import { useEffect } from 'react'
import { useRouter } from 'next/navigation'
import Link from 'next/link'
import { useTranslations } from 'next-intl'
import { Heart } from 'lucide-react'
import { ProductCard } from '@/components/product-card'
import { useWatchlist } from '@/lib/hooks/use-watchlist'
import { useUser } from '@/lib/hooks/use-auth'

export default function WishlistPage() {
  const t = useTranslations('wishlist')
  const router = useRouter()
  const { data: user, isLoading: userLoading } = useUser()
  const { data: watchlist, isLoading: watchlistLoading } = useWatchlist()

  useEffect(() => {
    if (!userLoading && !user) {
      router.push('/login')
    }
  }, [user, userLoading, router])

  if (userLoading || watchlistLoading) {
    return (
      <div className="container mx-auto px-4 py-8">
        <div className="h-8 w-32 bg-muted rounded animate-pulse mb-6" />
        <div className="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4">
          {Array.from({ length: 10 }).map((_, i) => (
            <div key={i} className="aspect-square rounded-2xl bg-muted animate-pulse" />
          ))}
        </div>
      </div>
    )
  }

  if (!user) return null

  return (
    <div className="container mx-auto px-4 py-8">
      <h1 className="text-2xl font-bold mb-6">
        {t('pageTitle')}
        {!!watchlist?.length && (
          <span className="ml-2 text-base font-normal text-muted-foreground">
            {t('productCount', { count: watchlist.length })}
          </span>
        )}
      </h1>

      {!watchlist?.length ? (
        <div className="flex flex-col items-center justify-center py-24 text-center">
          <Heart className="h-16 w-16 text-muted-foreground/20 mb-4" />
          <p className="text-lg font-medium text-muted-foreground mb-2">
            {t('empty')}
          </p>
          <p className="text-sm text-muted-foreground mb-6">{t('emptyHint')}</p>
          <Link href="/" className="text-sm text-primary font-medium hover:underline">
            {t('browseProducts')}
          </Link>
        </div>
      ) : (
        <div className="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4">
          {watchlist.map((item) =>
            item.product ? <ProductCard key={item.id} {...item.product} /> : null
          )}
        </div>
      )}
    </div>
  )
}
