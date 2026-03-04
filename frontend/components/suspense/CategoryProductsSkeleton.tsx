import React from 'react'
import { Skeleton } from '@/components/ui/skeleton'
import Link from 'next/link'

const CategoryProductsSkeleton = ({
  categoryName,
}: {
  categoryName: string
}) => {
  return (
    <div className="container mx-auto px-4 py-8">
      {/* Breadcrumb Skeleton */}
      <nav className="mb-6 flex items-center space-x-2 text-sm text-muted-foreground">
        <Link href="/" className="hover:text-foreground">
          Home
        </Link>
        <span>/</span>
        <Link href="/categories" className="hover:text-foreground">
          Categories
        </Link>
        <span>/</span>
        <span className="font-medium text-foreground">{categoryName}</span>
      </nav>

      {/* Title Skeleton */}
      <h1 className="mb-8 text-3xl font-bold text-foreground">
        {categoryName}
      </h1>

      {/* Main Content */}
      <div className="flex gap-8">
        {/* Filter Sidebar - Desktop */}
        <div className="hidden w-80 shrink-0 lg:block">
          <div className="space-y-6">
            {/* Filter sections */}
            {[...Array(5)].map((_, i) => (
              <div key={i} className="space-y-3">
                <Skeleton className="h-5 w-24" />
                <div className="space-y-2">
                  <Skeleton className="h-9 w-full" />
                  <Skeleton className="h-9 w-full" />
                  <Skeleton className="h-9 w-full" />
                </div>
              </div>
            ))}
          </div>
        </div>

        {/* Products Grid */}
        <div className="flex-1">
          {/* Search Bar Skeleton */}
          <div className="mb-6">
            <Skeleton className="h-10 w-full" />
          </div>

          {/* Header with count and sort */}
          <div className="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <Skeleton className="h-7 w-32" />
            <div className="flex items-center gap-2">
              <Skeleton className="h-10 w-24 lg:hidden" />
              <Skeleton className="h-10 w-full sm:w-48" />
            </div>
          </div>

          {/* Product Grid Skeleton */}
          <div className="grid grid-cols-2 gap-4 md:grid-cols-3 md:gap-6 xl:grid-cols-4">
            {[...Array(12)].map((_, i) => (
              <div key={i} className="space-y-3">
                <Skeleton className="aspect-square w-full rounded-lg" />
                <Skeleton className="h-4 w-3/4" />
                <Skeleton className="h-4 w-1/2" />
                <Skeleton className="h-6 w-20" />
              </div>
            ))}
          </div>
        </div>
      </div>
    </div>
  )
}

export default CategoryProductsSkeleton
