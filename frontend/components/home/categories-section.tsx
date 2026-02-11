'use client'

import Link from 'next/link'
import {
  Monitor,
  Shirt,
  Sparkles,
  Heart,
  Home,
  Refrigerator,
  LucideIcon,
} from 'lucide-react'
import { useCategories } from '@/lib/hooks/use-categories'

// Map icon names to Lucide icons
const iconMap: Record<string, LucideIcon> = {
  home: Home,
  monitor: Monitor,
  refrigerator: Refrigerator,
  shirt: Shirt,
  heart: Heart,
  sparkles: Sparkles,
}

export function CategoriesSection() {
  const { data: categoriesData, isLoading: loading } = useCategories()

  if (loading) {
    return (
      <section className="py-10 md:py-14">
        <div className="container mx-auto px-4">
          <h2 className="text-3xl md:text-4xl font-bold mb-8">
            Browse by Category
          </h2>
          <div className="flex items-center gap-4 overflow-x-auto scrollbar-hide pb-4">
            {[...Array(6)].map((_, i) => (
              <div
                key={i}
                className="flex-shrink-0 w-28 h-28 rounded-2xl bg-muted animate-pulse"
              />
            ))}
          </div>
        </div>
      </section>
    )
  }

  const categories = categoriesData?.data || []

  return (
    <section className="py-10 md:py-14">
      <div className="container mx-auto px-4">
        <h2 className="text-3xl md:text-4xl font-bold mb-8">
          Browse by Category
        </h2>
        <div className="flex items-center gap-4 overflow-x-auto scrollbar-hide pb-4 justify-center">
          {categories.map((category) => {
            const Icon = iconMap[category.icon?.toLowerCase() || 'home'] || Home
            return (
              <Link
                key={category.id}
                href={`/category/${category.slug}`}
                className="group flex-shrink-0 w-28"
              >
                <div className="flex flex-col items-center gap-3 p-4 rounded-2xl transition-all duration-300 hover:scale-110">
                  <div className="w-16 h-16 rounded-full flex items-center justify-center transition-all duration-300 bg-muted/50 text-slate-700 dark:text-slate-300 group-hover:text-primary group-hover:bg-primary/10">
                    <Icon className="h-8 w-8" />
                  </div>
                  <span className="text-sm font-medium text-center">
                    {category.name}
                  </span>
                </div>
              </Link>
            )
          })}
        </div>
      </div>
    </section>
  )
}
