'use client'

import Link from 'next/link'
import { useCategories } from '@/lib/hooks/use-categories'

interface CategorySidebarProps {
  currentSlug?: string
}

export function CategorySidebar({ currentSlug }: CategorySidebarProps) {
  const { data: categories } = useCategories()

  return (
    <aside className="w-64 flex-shrink-0 hidden lg:block">
      <nav className="space-y-1">
        <Link
          href="/"
          className="text-sm text-muted-foreground hover:text-foreground transition-colors block py-2"
        >
          Start
        </Link>

        <Link
          href="/categories"
          className={`text-sm transition-colors block py-2 ${
            !currentSlug
              ? 'font-medium text-foreground'
              : 'text-muted-foreground hover:text-foreground'
          }`}
        >
          All categories
        </Link>

        <div className="pt-4 space-y-1">
          {categories?.map((category) => (
            <Link
              key={category.id}
              href={`/categories/${category.slug}`}
              className={`text-sm transition-colors block py-2 ${
                category.slug === currentSlug
                  ? 'font-semibold text-foreground'
                  : 'text-foreground hover:text-primary'
              }`}
            >
              {category.name}
            </Link>
          ))}
        </div>
      </nav>
    </aside>
  )
}
