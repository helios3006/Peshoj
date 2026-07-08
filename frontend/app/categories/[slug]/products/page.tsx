import { CategoryProductsView } from '@/components/categories/category-products-view'
import { categoriesApi } from '@/src/api/client'
import { CategoryResource } from '@/src/api/generated'

interface PageProps {
  params: Promise<{
    slug: string
  }>
}

function buildAncestors(
  category: CategoryResource,
): Array<{ name: string; slug: string }> {
  const ancestors: Array<{ name: string; slug: string }> = []
  let current = category.parent
  while (current) {
    ancestors.unshift({ name: current.name ?? '', slug: current.slug ?? '' })
    current = current.parent
  }
  return ancestors
}

export const revalidate = 300

export default async function CategoryProductsPage({ params }: PageProps) {
  const { slug } = await params

  const response = await categoriesApi.categoryShow({ slug })
  const category = response.data.data
  const ancestors = buildAncestors(category)

  return (
    <CategoryProductsView
      categorySlug={slug}
      categoryName={category.name ?? slug}
      categoryId={category.id ?? 0}
      ancestors={ancestors}
    />
  )
}
