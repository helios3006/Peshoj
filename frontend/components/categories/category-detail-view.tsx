'use client'

import { useCategory } from '@/lib/hooks/use-categories'
import { useCategoryProducts } from '@/lib/hooks/use-products'
import { Skeleton } from '@/components/ui/skeleton'
import { CategoryLayout } from './category-layout'
import { CategoryBreadcrumb } from './category-breadcrumb'
import { SubcategoryCard } from './subcategory-card'
import { HorizontalProductScroll } from '@/components/products/horizontal-product-scroll'

export function CategoryDetailView({ slug }: { slug: string }) {
  const { data: category, isLoading } = useCategory(slug)
  const { data: products, isLoading: isLoadingProducts } =
    useCategoryProducts(slug)

  if (isLoading) {
    return <CategoryDetailSkeleton />
  }

  if (!category) {
    return (
      <div className="min-h-[60vh] flex items-center justify-center">
        <div className="text-center">
          <h2 className="text-2xl font-bold mb-2">Category not found</h2>
          <p className="text-muted-foreground mb-4">
            The category you&apos;re looking for doesn&apos;t exist.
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
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-12 w-full max-w-full">
          {category.children.map((subcategory) => (
            <div key={subcategory.id} className="min-w-0">
              {' '}
              <SubcategoryCard subcategory={subcategory} />
            </div>
          ))}
        </div>
      )}

      {/* Products Section */}
      <div className="border-t pt-8">
        <h2 className="text-2xl font-bold mb-6">
          Popular products in {category.name}
        </h2>

        <HorizontalProductScroll
          products={products || []}
          isLoading={isLoadingProducts}
          showViewCount={true}
          emptyMessage="No products found in this category yet"
        />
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
