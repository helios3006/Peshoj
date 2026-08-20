'use client'

import { useRouter } from 'next/navigation'
import { useTranslations } from 'next-intl'
import { Badge } from '@/components/ui/badge'

const popularSearches = [
  'iPhone 15',
  'MacBook Pro',
  'Samsung TV',
  'PlayStation 5',
  'Nike Air Max',
  'AirPods Pro',
  'Dyson Vacuum',
  'Nintendo Switch',
  'The Ordinary',
  "Levi's Jeans",
  'Adidas Ultraboost',
  'Sony Headphones',
]

export function PopularSearchesSection() {
  const router = useRouter()
  const t = useTranslations('home.popularSearches')

  const handleSearch = (query: string) => {
    router.push(`/search?q=${encodeURIComponent(query)}`)
  }

  return (
    <section className="py-8 md:py-10">
      <div className="container mx-auto px-4">
        <div className="text-center mb-8">
          <h2 className="text-3xl md:text-4xl font-bold mb-4">{t('title')}</h2>
          <p className="text-muted-foreground text-lg max-w-2xl mx-auto">
            {t('subtitle')}
          </p>
        </div>

        <div className="flex flex-wrap justify-center gap-3 max-w-4xl mx-auto">
          {popularSearches.map((search) => (
            <Badge
              key={search}
              variant="outline"
              className="px-4 py-2 text-sm cursor-pointer hover:bg-primary hover:text-primary-foreground hover:border-primary transition-all duration-200"
              onClick={() => handleSearch(search)}
            >
              {search}
            </Badge>
          ))}
        </div>
      </div>
    </section>
  )
}
