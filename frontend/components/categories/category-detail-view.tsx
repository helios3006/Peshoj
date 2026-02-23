'use client'

import { useCategory } from '@/lib/hooks/use-categories'
import { Skeleton } from '@/components/ui/skeleton'
import { CategoryLayout } from './category-layout'
import { CategoryBreadcrumb } from './category-breadcrumb'
import { SubcategoryCard } from './subcategory-card'

export function CategoryDetailView({ slug }: { slug: string }) {
  const { data: category, isLoading } = useCategory(slug)

  if (isLoading) {
    return <CategoryDetailSkeleton />
  }

  if (!category) {
    return (
      <div className="min-h-[60vh] flex items-center justify-center">
        <div className="text-center">
          <h2 className="text-2xl font-bold mb-2">Category not found</h2>
          <p className="text-muted-foreground mb-4">
            The category you're looking for doesn't exist.
          </p>
        </div>
      </div>
    )
  }

  return (
    <CategoryLayout currentSlug={slug}>
      <CategoryBreadcrumb
        items={[
          { label: 'Start', href: '/' },
          { label: 'All categories', href: '/categories' },
          { label: category.name },
        ]}
      />

      <h1 className="text-4xl font-bold mb-8">{category.name}</h1>

      {/* Category Grid */}
      {category.children && category.children.length > 0 && (
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-12">
          {category.children.map((subcategory) => (
            <SubcategoryCard key={subcategory.id} subcategory={subcategory} />
          ))}
        </div>
      )}

      {/* Products Section (Placeholder) */}
      <div className="border-t pt-8">
        <h2 className="text-2xl font-bold mb-4">Products in {category.name}</h2>
        <div className="text-center py-12 text-muted-foreground">
          <p>Product listing will be displayed here</p>
        </div>
      </div>
    </CategoryLayout>
  )
}

function CategoryDetailSkeleton() {
  return (
    <CategoryLayout>
      <Skeleton className="h-5 w-64 mb-4" />
      <Skeleton className="h-10 w-96 mb-8" />
      <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        {[...Array(6)].map((_, i) => (
          <Skeleton key={i} className="h-64 rounded-lg" />
        ))}
      </div>
    </CategoryLayout>
  )
}
