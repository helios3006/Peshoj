'use client'

import Link from 'next/link'
import { CategoryResource } from '@/src/api/generated'

interface ProductBreadcrumbProps {
  category?: CategoryResource
  productName: string
}

export function ProductBreadcrumb({ category, productName }: ProductBreadcrumbProps) {
  return (
    <nav className="mb-6 flex items-center space-x-2 text-sm text-muted-foreground">
      <Link href="/" className="hover:text-foreground">
        Home
      </Link>
      <span>/</span>
      {category && (
        <>
          <Link
            href={`/categories/${category.slug}`}
            className="hover:text-foreground"
          >
            {category.name}
          </Link>
          <span>/</span>
        </>
      )}
      <span className="font-medium text-foreground line-clamp-1">{productName}</span>
    </nav>
  )
}
