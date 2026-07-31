'use client'

import React, { useState, useEffect, useMemo } from 'react'
import { useRouter, useSearchParams, usePathname } from 'next/navigation'
import Link from 'next/link'
import { ProductFilterPanel } from '@/components/products/product-filter-panel'
import { ProductCard } from '@/components/product-card'
import {
  getSelectedFiltersFromURL,
  buildSearchParamsFromURL,
} from '@/lib/filters/filter-utils'
import { useProductSearchInfinite } from '@/lib/hooks/use-products'
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Search, SlidersHorizontal, Loader2, ArrowUp } from 'lucide-react'
import { ProductApiProductSearchRequest } from '@/src/api/generated'
import {
  Sheet,
  SheetContent,
  SheetHeader,
  SheetTitle,
} from '@/components/ui/sheet'
import { SafeSection } from '@/app/safe-section'
import CategoryProductsSkeleton from '../suspense/CategoryProductsSkeleton'

interface CategoryProductsViewProps {
  categorySlug: string
  categoryName: string
  categoryId: number
  ancestors?: Array<{ name: string; slug: string }>
}

export function ProductsGrid({
  categoryId,
  showFilters = true,
  discountThreshold = null,
}: {
  categorySlug: string
  categoryId: number
  showFilters?: boolean
  discountThreshold?: number | null
}) {
  const router = useRouter()
  const pathname = usePathname()
  const searchParams = useSearchParams()

  // Build search params from URL — memoized so the query key stays
  // referentially/structurally stable across renders that don't actually
  // change the URL (an unstable object here caused a refetch-loop).
  const searchParamsString = searchParams.toString()
  const searchParamsForQuery = useMemo((): Omit<
    ProductApiProductSearchRequest,
    'page'
  > => {
    return buildSearchParamsFromURL(searchParams, undefined, {
      q: searchParams.get('q') || undefined,
      category_id: [String(categoryId)],
      sort: [searchParams.get('sort') || 'popular'],
      per_page: 24,
    }) as Omit<ProductApiProductSearchRequest, 'page'>
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [searchParamsString, categoryId])

  const { data, fetchNextPage, hasNextPage, isFetchingNextPage } =
    useProductSearchInfinite(searchParamsForQuery)

  // Flatten all products from all pages
  const allProducts = data?.pages.flatMap((page) => page.products || []) || []

  // Use first page for filters and metadata
  const firstPage = data?.pages[0]
  const displayProducts =
    discountThreshold === null
      ? allProducts
      : allProducts.filter(
          (product) =>
            Math.round(Number(product.discount_percentage) || 0) >=
            discountThreshold,
        )
  const searchResults = {
    products: displayProducts,
    filters: firstPage?.filters || {},
    price_ranges: firstPage?.price_ranges || { min: 0, max: 0 },
    total: firstPage?.total || 0,
  }

  const [localSearchQuery, setLocalSearchQuery] = useState(
    searchParams.get('q') || '',
  )
  const [filterSearchQuery, setFilterSearchQuery] = useState('')
  const [mobileFiltersOpen, setMobileFiltersOpen] = useState(false)
  const [showScrollTop, setShowScrollTop] = useState(false)

  // Track scroll position for "scroll to top" button
  useEffect(() => {
    const handleScroll = () => {
      setShowScrollTop(window.scrollY > 400)
    }

    window.addEventListener('scroll', handleScroll)
    return () => window.removeEventListener('scroll', handleScroll)
  }, [])

  const scrollToTop = () => {
    window.scrollTo({ top: 0, behavior: 'smooth' })
  }

  const updateURL = (
    updates: Record<string, unknown> | string,
    singleValue?: unknown,
  ) => {
    const params = new URLSearchParams(searchParams.toString())

    // Convert single call style to object style for consistency
    const finalUpdates =
      typeof updates === 'string' ? { [updates]: singleValue } : updates

    Object.entries(finalUpdates).forEach(([key, value]) => {
      if (value === undefined || value === null || value === '') {
        params.delete(key)
      } else if (Array.isArray(value)) {
        params.delete(key)
        value.forEach((v) => params.append(key, String(v)))
      } else {
        params.set(key, String(value))
      }
    })

    router.push(`${pathname}?${params.toString()}`, { scroll: false })
  }

  const handleSearchSubmit = () => {
    updateURL('q', localSearchQuery)
  }

  // Get facets from search results meta
  const facets = searchResults?.filters

  // Dynamically extract selected filters from URL based on facets
  const selectedFilters = getSelectedFiltersFromURL(searchParams, facets)

  // Filter options only need price range now (facets are passed directly)
  const filterOptions = {
    price_range: searchResults.price_ranges,
  }

  const currentSort = searchParams.get('sort') || 'popular'

  return (
    <div className="flex gap-8">
      {showFilters && (
        <>
          {/* Filter Sidebar - Desktop */}
          <div className="hidden w-80 flex-shrink-0 lg:block">
            <div className="sticky top-4 max-h-[calc(100vh-2rem)] overflow-y-auto">
              <ProductFilterPanel
                filters={filterOptions}
                facets={facets}
                selectedFilters={selectedFilters}
                onFilterChange={updateURL}
                searchQuery={filterSearchQuery}
                onSearchChange={setFilterSearchQuery}
              />
            </div>
          </div>

          {/* Filter Sheet - Mobile */}
          <Sheet open={mobileFiltersOpen} onOpenChange={setMobileFiltersOpen}>
            <SheetContent side="bottom" className="h-[85vh] overflow-y-auto">
              <SheetHeader>
                <SheetTitle>Filters</SheetTitle>
              </SheetHeader>
              <div className="mt-4">
                <ProductFilterPanel
                  filters={filterOptions}
                  facets={facets}
                  selectedFilters={selectedFilters}
                  onFilterChange={(filters, value) => {
                    updateURL(filters, value)
                  }}
                  searchQuery={filterSearchQuery}
                  onSearchChange={setFilterSearchQuery}
                />
              </div>
            </SheetContent>
          </Sheet>
        </>
      )}

      {/* Products Grid */}
      <div className="flex-1">
        {/* Search Bar */}
        <div className="mb-6">
          <div className="relative">
            <Search className="absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-muted-foreground" />
            <Input
              type="text"
              placeholder="Search products..."
              value={localSearchQuery}
              onChange={(e) => setLocalSearchQuery(e.target.value)}
              onKeyDown={(e) => {
                if (e.key === 'Enter') {
                  handleSearchSubmit()
                }
              }}
              className="pl-10 pr-4"
            />
          </div>
        </div>

        {/* Header with count and sort */}
        <div className="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
          <div className="flex items-center gap-2">
            <span className="text-sm font-medium text-muted-foreground">
              1000+ produkte
            </span>
            {searchParams.toString() && (
              <Button
                variant="ghost"
                size="sm"
                onClick={() => router.push(pathname)}
                className="text-blue-600"
              >
                Clear filters
              </Button>
            )}
          </div>

          <div className="flex items-center gap-2">
            {/* Mobile Filter Button */}
            {showFilters && (
              <Button
                variant="outline"
                size="sm"
                onClick={() => setMobileFiltersOpen(true)}
                className="lg:hidden"
              >
                <SlidersHorizontal className="mr-2 h-4 w-4" />
                Filters
              </Button>
            )}

            <div className="flex items-center gap-2">
              <span className="hidden text-sm text-muted-foreground sm:inline">
                Sort by
              </span>
              <Select
                value={currentSort}
                onValueChange={(v) => updateURL('sort', v)}
              >
                <SelectTrigger className="w-full sm:w-48">
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="popular">Popularity</SelectItem>
                  <SelectItem value="price_asc">Price: Low to High</SelectItem>
                  <SelectItem value="price_desc">Price: High to Low</SelectItem>
                  <SelectItem value="newest">Newest</SelectItem>
                  <SelectItem value="name_asc">Name: A to Z</SelectItem>
                  <SelectItem value="name_desc">Name: Z to A</SelectItem>
                </SelectContent>
              </Select>
            </div>
          </div>
        </div>

        {/* Product Grid */}
        {searchResults.products && searchResults.products.length > 0 ? (
          <>
            <div className="grid grid-cols-2 gap-4 md:grid-cols-3 md:gap-6 xl:grid-cols-4">
              {searchResults.products.map((product) => (
                <ProductCard key={product.id} {...product} />
              ))}
            </div>

            {/* Load more section */}
            {discountThreshold === null && hasNextPage && (
              <div className="mt-12 flex flex-col items-center gap-4">
                <p className="text-sm text-muted-foreground">
                  You&apos;ve viewed {allProducts.length} out of{' '}
                  {searchResults.total} products
                </p>
                <Button
                  onClick={() => fetchNextPage()}
                  disabled={isFetchingNextPage}
                  variant="outline"
                  size="lg"
                  className="min-w-[200px]"
                >
                  {isFetchingNextPage ? (
                    <>
                      <Loader2 className="mr-2 h-4 w-4 animate-spin" />
                      Loading...
                    </>
                  ) : (
                    'Show more'
                  )}
                </Button>
              </div>
            )}
          </>
        ) : (
          <div className="flex min-h-[400px] items-center justify-center rounded-lg border-2 border-dashed border-border">
            <div className="text-center">
              <h3 className="text-lg font-medium text-foreground">
                No products found
              </h3>
              <p className="mt-2 text-sm text-muted-foreground">
                Try adjusting your filters or search query
              </p>
            </div>
          </div>
        )}

        {/* Scroll to top button */}
        {showScrollTop && (
          <Button
            onClick={scrollToTop}
            size="icon"
            className="fixed bottom-24 right-8 z-50 h-12 w-12 rounded-full shadow-lg"
            aria-label="Scroll to top"
          >
            <ArrowUp className="h-5 w-5" />
          </Button>
        )}

        {/* Pagination info (removed since meta not available yet) */}
      </div>
    </div>
  )
}

export function CategoryProductsView({
  categorySlug,
  categoryName,
  categoryId,
  ancestors = [],
}: CategoryProductsViewProps) {
  return (
    <SafeSection
      fallback={<CategoryProductsSkeleton categoryName={categoryName} />}
    >
      <div className="container mx-auto px-4 py-8">
        {/* Breadcrumb */}
        <nav className="mb-6 flex items-center space-x-2 text-sm text-muted-foreground">
          <Link href="/" className="hover:text-foreground">
            Home
          </Link>
          <span>/</span>
          <Link href="/categories" className="hover:text-foreground">
            Categories
          </Link>
          {ancestors.map((ancestor) => (
            <React.Fragment key={ancestor.slug}>
              <span>/</span>
              <Link
                href={`/categories/${ancestor.slug}`}
                className="hover:text-foreground"
              >
                {ancestor.name}
              </Link>
            </React.Fragment>
          ))}
          <span>/</span>
          <span className="font-medium text-foreground">{categoryName}</span>
        </nav>

        {/* Title */}
        <h1 className="mb-8 text-3xl font-bold text-foreground">
          {categoryName}
        </h1>

        {/* Products with filters */}
        <ProductsGrid categorySlug={categorySlug} categoryId={categoryId} />
      </div>
    </SafeSection>
  )
}
