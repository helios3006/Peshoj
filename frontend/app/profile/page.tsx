'use client'

import Link from 'next/link'
import { Heart } from 'lucide-react'
import { ProductCard } from '@/components/product-card'
import { useWatchlist } from '@/lib/hooks/use-watchlist'

export default function MyListsPage() {
  const { data: watchlist, isLoading } = useWatchlist()

  if (isLoading) {
    return (
      <div className="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4">
        {Array.from({ length: 8 }).map((_, i) => (
          <div key={i} className="aspect-square rounded-2xl bg-muted animate-pulse" />
        ))}
      </div>
    )
  }

  if (!watchlist?.length) {
    return (
      <div className="flex flex-col items-center justify-center py-24 text-center">
        <Heart className="h-16 w-16 text-muted-foreground/20 mb-6" />
        <h2 className="text-xl font-bold text-foreground mb-2">Save products to lists</h2>
        <p className="text-sm text-muted-foreground max-w-sm mb-6">
          Fill this page with your favourite products. It&apos;s easy: find a product you like,
          click the heart icon and it&apos;ll be added here.
        </p>
        <Link
          href="/"
          className="inline-flex items-center justify-center rounded-full bg-muted px-5 py-2.5 text-sm font-semibold text-foreground hover:bg-muted/80 transition-colors"
        >
          Browse products
        </Link>
      </div>
    )
  }

  return (
    <div>
      <h1 className="text-xl font-bold text-foreground mb-6">
        My lists
        <span className="ml-2 text-sm font-normal text-muted-foreground">
          ({watchlist.length})
        </span>
      </h1>
      <div className="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4">
        {watchlist.map((item) =>
          item.product ? <ProductCard key={item.id} {...item.product} /> : null
        )}
      </div>
    </div>
  )
}
