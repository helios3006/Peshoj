import Link from 'next/link'
import Image from 'next/image'
import { Card, CardContent } from '@/components/ui/card'
import { CategoryResource } from '@/src/api/generated'

interface SubcategoryCardProps {
  subcategory: CategoryResource
}

export function SubcategoryCard({ subcategory }: SubcategoryCardProps) {
  const childrenCount = subcategory.children?.length || 0
  const hasChildren = childrenCount > 0
  const linkHref = hasChildren
    ? `/categories/${subcategory.slug}`
    : `/categories/${subcategory.slug}/products`

  return (
    <Card className="w-full max-w-full overflow-hidden hover:shadow-md transition-shadow border-border/50 dark:border-border bg-card dark:bg-card">
      <CardContent className="p-0">
        {/* Category Image */}
        <Link href={linkHref}>
          <div className="relative w-full aspect-video bg-gray-50 dark:bg-gray-900/50 flex items-center justify-center hover:bg-gray-100 dark:hover:bg-gray-900 transition-colors overflow-hidden">
            {subcategory.image ? (
              <Image
                src={subcategory.image}
                alt={subcategory.name}
                fill
                className="object-cover"
                sizes="(max-width: 768px) 100vw, (max-width: 1200px) 50vw, 33vw"
              />
            ) : (
              <span className="text-4xl text-muted-foreground">📦</span>
            )}
          </div>
        </Link>

        {/* Category Content */}
        <div className="p-6">
          <h3 className="font-semibold text-lg mb-4">
            <Link
              href={linkHref}
              className="hover:text-primary transition-colors"
            >
              {subcategory.name}
            </Link>
          </h3>

          {/* Subcategory Links */}
          {subcategory.children && subcategory.children.length > 0 && (
            <ul className="space-y-2.5 mb-4">
              {subcategory.children.slice(0, 5).map((child) => {
                const childHasChildren = (child.children?.length || 0) > 0
                const childLinkHref = childHasChildren
                  ? `/categories/${child.slug}`
                  : `/categories/${child.slug}/products`

                return (
                  <li key={child.id}>
                    <Link
                      href={childLinkHref}
                      className="text-sm text-foreground hover:text-primary hover:underline transition-colors"
                    >
                      {child.name}
                    </Link>
                  </li>
                )
              })}
            </ul>
          )}

          {/* Show All Link */}
          {childrenCount > 5 && (
            <Link
              href={`/categories/${subcategory.slug}`}
              className="text-sm text-primary hover:underline font-medium inline-flex items-center gap-1"
            >
              Show all ({childrenCount})
            </Link>
          )}
        </div>
      </CardContent>
    </Card>
  )
}
