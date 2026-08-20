'use client'

import Link from 'next/link'
import { useTranslations } from 'next-intl'
import { ArrowRight, TrendingUp } from 'lucide-react'
import { Button } from '@/components/ui/button'
import { useTrendingProducts } from '@/lib/hooks/use-products'
import { HorizontalProductScroll } from '@/components/products/horizontal-product-scroll'

export function TrendingProductsSection() {
  const { data: products } = useTrendingProducts()
  const t = useTranslations('home.trending')

  return (
    <section className="py-10 md:py-14">
      <div className="container mx-auto px-4">
        <div className="flex items-center justify-between mb-8">
          <div>
            <div className="flex items-center gap-2 text-primary mb-2">
              <TrendingUp className="h-5 w-5" />
              <span className="text-sm font-medium">{t('eyebrow')}</span>
            </div>
            <h2 className="text-3xl md:text-4xl font-bold">{t('title')}</h2>
            <p className="text-sm font-medium text-muted-foreground mt-2">
              {t('productCount')}
            </p>
          </div>
          <Button variant="ghost" className="hidden sm:flex gap-2" asChild>
            <Link href="/trending">
              {t('viewAll')}
              <ArrowRight className="h-4 w-4" />
            </Link>
          </Button>
        </div>

        <HorizontalProductScroll products={products} showViewCount={true} />

        <div className="mt-6 sm:hidden">
          <Button variant="outline" className="w-full gap-2" asChild>
            <Link href="/trending">
              {t('viewAllMobile')}
              <ArrowRight className="h-4 w-4" />
            </Link>
          </Button>
        </div>
      </div>
    </section>
  )
}
