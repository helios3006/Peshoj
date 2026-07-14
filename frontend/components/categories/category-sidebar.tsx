'use client'

import Link from 'next/link'
import { useCategories } from '@/lib/hooks/use-categories'
import { CategoryResource } from '@/src/api/generated'

interface CategorySidebarProps {
  currentSlug?: string
}

function containsSlug(category: CategoryResource, slug: string): boolean {
  if (category.slug === slug) return true
  return category.children?.some((c) => containsSlug(c, slug)) ?? false
}

function CategoryTreeItem({
  category,
  currentSlug,
  depth = 0,
}: {
  category: CategoryResource
  currentSlug?: string
  depth?: number
}) {
  const isActive = category.slug === currentSlug
  const isExpanded =
    currentSlug != null && containsSlug(category, currentSlug)
  const hasChildren = (category.children?.length ?? 0) > 0
  const href = `/categories/${category.slug}`
  const isTopLevel = depth === 0

  return (
    <div>
      <Link
        href={href}
        className={`text-sm transition-colors block capitalize ${isTopLevel ? 'py-2' : 'py-1.5'} ${
          isActive
            ? 'font-semibold text-foreground'
            : isTopLevel
              ? 'text-foreground hover:text-primary'
              : 'text-muted-foreground hover:text-foreground'
        }`}
      >
        {category.name}
      </Link>

      {isExpanded && hasChildren && (
        <div className="ml-3 border-l border-border pl-3 space-y-0.5">
          {category.children!.map((child) => (
            <CategoryTreeItem
              key={child.id}
              category={child}
              currentSlug={currentSlug}
              depth={depth + 1}
            />
          ))}
        </div>
      )}
    </div>
  )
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
            <CategoryTreeItem
              key={category.id}
              category={category}
              currentSlug={currentSlug}
              depth={0}
            />
          ))}
        </div>
      </nav>
    </aside>
  )
}
