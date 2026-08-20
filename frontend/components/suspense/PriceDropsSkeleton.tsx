import React from 'react'
import { getTranslations } from 'next-intl/server'
import { TrendingDown } from 'lucide-react'
import { Card, CardContent } from '@/components/ui/card'

// Reuses the live section's keys so the skeleton and the loaded section never
// show different headings.
const PriceDropsSkeleton = async () => {
  const t = await getTranslations('home.priceDrops')

  return (
    <section className="py-10 md:py-14 bg-muted/20">
      <div className="container mx-auto px-4">
        <div className="flex items-center justify-between mb-8">
          <div>
            <div className="flex items-center gap-2 text-green-600 mb-2">
              <TrendingDown className="h-5 w-5" />
              <span className="text-sm font-medium">{t('eyebrow')}</span>
            </div>
            <h2 className="text-3xl md:text-4xl font-bold">{t('title')}</h2>
          </div>
        </div>
        <div className="flex gap-4 overflow-x-auto scrollbar-hide pb-4">
          {[...Array(4)].map((_, i) => (
            <Card key={i} className="shrink-0 w-72">
              <CardContent className="p-4">
                <div className="aspect-square rounded-xl bg-muted animate-pulse mb-4" />
                <div className="h-4 bg-muted animate-pulse rounded mb-2" />
                <div className="h-3 bg-muted animate-pulse rounded w-2/3" />
              </CardContent>
            </Card>
          ))}
        </div>
      </div>
    </section>
  )
}

export default PriceDropsSkeleton
