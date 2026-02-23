'use client'

import { useCategories } from '@/lib/hooks/use-categories'
import { CategoryLayout } from './category-layout'
import { CategoryBreadcrumb } from './category-breadcrumb'
import { SubcategoryCard } from './subcategory-card'

export function AllCategoriesView() {
  const { data: categories } = useCategories()

  return (
    <CategoryLayout>
      <CategoryBreadcrumb
        items={[{ label: 'Start', href: '/' }, { label: 'All categories' }]}
      />

      <h1 className="text-4xl font-bold mb-8">All Categories</h1>

      {/* Category Grid */}
      <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        {categories?.map((category) =>
          category.children?.map((subcategory) => (
            <SubcategoryCard key={subcategory.id} subcategory={subcategory} />
          )),
        )}
      </div>
    </CategoryLayout>
  )
}
