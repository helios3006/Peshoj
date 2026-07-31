'use client'

import { useState } from 'react'
import Link from 'next/link'
import { useRouter, useSearchParams, usePathname } from 'next/navigation'
import { useCategory } from '@/lib/hooks/use-categories'
import {
  useCategoryProducts,
  useCategoryBrands,
} from '@/lib/hooks/use-products'
import { Skeleton } from '@/components/ui/skeleton'
import { CategoryLayout } from './category-layout'
import { CategoryBreadcrumb } from './category-breadcrumb'
import { SubcategoryCard } from './subcategory-card'
import { HorizontalProductScroll } from '@/components/products/horizontal-product-scroll'
import { ProductsGrid } from './category-products-view'
import { DealsFilterPanel } from '@/components/products/deals-filter-panel'
import { CategoryResource } from '@/src/api/generated'
import { SafeSection } from '@/app/safe-section'

function buildAncestors(category: CategoryResource): CategoryResource[] {
  const ancestors: CategoryResource[] = []
  let current = category.parent
  while (current) {
    ancestors.unshift(current)
    current = current.parent
  }
  return ancestors
}

function leafHref(slug: string) {
  return `/categories/${slug}`
}

/** All children are leaves — show a compact chip grid */
function LeafChips({ children }: { children: CategoryResource[] }) {
  return (
    <div className="flex flex-wrap gap-2 mb-12">
      {children.map((leaf) => (
        <Link
          key={leaf.id}
          href={leafHref(leaf.slug ?? '')}
          className="text-sm px-3 py-1.5 rounded-full border border-border hover:border-primary hover:text-primary transition-colors"
        >
          {leaf.name}
        </Link>
      ))}
    </div>
  )
}

/** Children are groups whose children are leaves — show group headings + leaf chips */
function GroupSections({ children }: { children: CategoryResource[] }) {
  return (
    <div className="space-y-8 mb-12">
      {children.map((group) => (
        <div key={group.id}>
          <h3 className="text-base font-semibold uppercase tracking-wide text-muted-foreground mb-3 pb-2 border-b border-border">
            <Link
              href={`/categories/${group.slug ?? ''}`}
              className="hover:text-foreground transition-colors"
            >
              {group.name}
            </Link>
          </h3>
          <div className="flex flex-wrap gap-2">
            {group.children?.map((leaf) => (
              <Link
                key={leaf.id}
                href={leafHref(leaf.slug ?? '')}
                className="text-sm px-3 py-1.5 rounded-full border border-border hover:border-primary hover:text-primary transition-colors"
              >
                {leaf.name}
              </Link>
            ))}
          </div>
        </div>
      ))}
    </div>
  )
}

function SubcategoryGrid({ children }: { children: CategoryResource[] }) {
  return (
    <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-12 w-full max-w-full">
      {children.map((subcategory) => (
        <div key={subcategory.id} className="min-w-0">
          <SubcategoryCard subcategory={subcategory} />
        </div>
      ))}
    </div>
  )
}

function CategoryChildren({ children }: { children: CategoryResource[] }) {
  if (children.length === 0) return null

  const allLeaves = children.every((c) => (c.children?.length ?? 0) === 0)
  if (allLeaves) return <LeafChips>{children}</LeafChips>

  const allGroupsWithLeaves =
    children.every((c) => (c.children?.length ?? 0) > 0) &&
    children.every((c) =>
      c.children!.every((gc) => (gc.children?.length ?? 0) === 0),
    )
  if (allGroupsWithLeaves) return <GroupSections>{children}</GroupSections>

  return <SubcategoryGrid>{children}</SubcategoryGrid>
}

export function CategoryDetailView({ slug }: { slug: string }) {
  const { data: category, isLoading } = useCategory(slug)
  const { data: products, isLoading: isLoadingProducts } =
    useCategoryProducts(slug)
  const { data: brandFacets } = useCategoryBrands(category?.id ?? 0)
  const [selectedThreshold, setSelectedThreshold] = useState<number | null>(
    null,
  )
  const router = useRouter()
  const pathname = usePathname()
  const searchParams = useSearchParams()
  const selectedBrands = searchParams.getAll('brand')

  const handleBrandToggle = (brand: string) => {
    const params = new URLSearchParams(searchParams.toString())
    const current = params.getAll('brand')
    params.delete('brand')
    const next = current.includes(brand)
      ? current.filter((b) => b !== brand)
      : [...current, brand]
    next.forEach((b) => params.append('brand', b))
    const query = params.toString()
    router.push(query ? `${pathname}?${query}` : pathname, { scroll: false })
  }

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

  const ancestors = buildAncestors(category)
  const breadcrumbItems = [
    { label: 'Start', href: '/' },
    { label: 'All categories', href: '/categories' },
    ...ancestors.map((a) => ({
      label: a.name ?? '',
      href: `/categories/${a.slug}`,
    })),
    { label: category.name ?? '' },
  ]

  return (
    <CategoryLayout
      currentSlug={slug}
      sidebarFooter={
        <DealsFilterPanel
          selected={selectedThreshold}
          onSelect={setSelectedThreshold}
          brands={brandFacets}
          selectedBrands={selectedBrands}
          onBrandToggle={handleBrandToggle}
        />
      }
    >
      <CategoryBreadcrumb items={breadcrumbItems} />

      <h1 className="text-4xl font-bold mb-8">{category.name}</h1>

      {category.children && category.children.length > 0 && (
        <CategoryChildren>{category.children}</CategoryChildren>
      )}

      {/* Popular Products Section */}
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

      {/* All Products Section */}
      <div className="border-t pt-8 mt-8">
        <h2 className="text-2xl font-bold mb-6">
          All products in {category.name}
        </h2>

        <SafeSection fallback={<ProductsGridSkeleton />}>
          <ProductsGrid
            categorySlug={slug}
            categoryId={category.id ?? 0}
            showFilters={false}
            discountThreshold={selectedThreshold}
          />
        </SafeSection>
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

function ProductsGridSkeleton() {
  return (
    <div className="grid grid-cols-2 gap-4 md:grid-cols-3 md:gap-6 xl:grid-cols-4">
      {[...Array(8)].map((_, i) => (
        <Skeleton key={i} className="h-64 rounded-lg" />
      ))}
    </div>
  )
}
