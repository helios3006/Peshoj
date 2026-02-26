import { CategoryProductsView } from '@/components/categories/category-products-view'
import { categoriesApi } from '@/src/api/client'

interface PageProps {
  params: Promise<{
    slug: string
  }>
}

export default async function CategoryProductsPage({ params }: PageProps) {
  const { slug } = await params

  // Fetch category details server-side for initial render
  const response = await categoriesApi.categoryShow({ slug })
  const category = response.data.data

  return (
    <CategoryProductsView
      categorySlug={slug}
      categoryName={category.name}
      categoryId={category.id}
    />
  )
}
