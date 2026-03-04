'use client'

import { useState, useMemo } from 'react'
import { useRouter, useSearchParams, usePathname } from 'next/navigation'
import { ProductFilterPanel } from '@/components/products/product-filter-panel'
import { ProductCard } from '@/components/product-card'
import { useProductSearch } from '@/lib/hooks/use-products'
import { useCategories } from '@/lib/hooks/use-categories'
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Card, CardContent } from '@/components/ui/card'
import { Search, Package, ArrowRight, SlidersHorizontal } from 'lucide-react'
import { SafeSection } from '@/app/safe-section'
import { ProductApiProductSearchRequest } from '@/src/api/generated'
import Link from 'next/link'
import {
  Sheet,
  SheetContent,
  SheetHeader,
  SheetTitle,
} from '@/components/ui/sheet'
import SearchLoadingSkeleton from '@/app/search/loading'

function CategoryCard({
  name,
  slug,
  productsCount,
}: {
  name: string
  slug: string
  productsCount?: number
}) {
  return (
    <Link href={`/categories/${slug}/products`}>
      <Card className="group cursor-pointer transition-all hover:border-primary hover:shadow-md">
        <CardContent className="flex items-center justify-between p-4">
          <div className="flex items-center gap-3">
            <div className="flex h-12 w-12 items-center justify-center rounded-lg bg-primary/10">
              <Package className="h-6 w-6 text-primary" />
            </div>
            <div>
              <h3 className="font-semibold text-foreground">{name}</h3>
              {productsCount !== undefined && (
                <p className="text-sm text-muted-foreground">
                  {productsCount} products
                </p>
              )}
            </div>
          </div>
          <ArrowRight className="h-5 w-5 text-muted-foreground transition-transform group-hover:translate-x-1" />
        </CardContent>
      </Card>
    </Link>
  )
}

function SearchContent() {
  const router = useRouter()
  const pathname = usePathname()
  const searchParams = useSearchParams()

  const searchQuery = searchParams.get('q') || ''
  const [localSearchQuery, setLocalSearchQuery] = useState(searchQuery)
  const [filterSearchQuery, setFilterSearchQuery] = useState('')
  const [mobileFiltersOpen, setMobileFiltersOpen] = useState(false)

  // Build search params from URL
  const buildSearchParams = (): ProductApiProductSearchRequest => {
    const params: ProductApiProductSearchRequest = {
      q: searchQuery || undefined,
      sort: searchParams.getAll('sort'),
      brand: searchParams.getAll('brand'),
      storage: searchParams.getAll('storage'),
      color: searchParams.getAll('color'),
      ram: searchParams.getAll('ram'),
      screen_size: searchParams.getAll('screen_size'),
      size: searchParams.getAll('size'),
      price_min: searchParams.get('price_min')
        ? Number(searchParams.get('price_min'))
        : undefined,
      price_max: searchParams.get('price_max')
        ? Number(searchParams.get('price_max'))
        : undefined,
      page: searchParams.get('page')
        ? Number(searchParams.get('page'))
        : undefined,
      per_page: 24,
    }

    return params
  }

  const { data: searchResults } = useProductSearch(buildSearchParams())
  const { data: categories } = useCategories()

  // Find matching categories based on search query
  const matchingCategories = useMemo(() => {
    if (!searchQuery || !categories) return []

    const query = searchQuery.toLowerCase()
    const matches: Array<{ name: string; slug: string; level: number }> = []

    interface CategoryNode {
      name: string
      slug: string
      children?: CategoryNode[]
    }

    const searchInCategory = (cat: CategoryNode, level = 0) => {
      if (cat.name.toLowerCase().includes(query)) {
        matches.push({ name: cat.name, slug: cat.slug, level })
      }

      if (cat.children && cat.children.length > 0) {
        cat.children.forEach((child) => searchInCategory(child, level + 1))
      }
    }

    categories.forEach((cat) => searchInCategory(cat))

    // Sort by level (prioritize parent categories) and name
    return matches
      .sort((a, b) => {
        if (a.level !== b.level) return a.level - b.level
        return a.name.localeCompare(b.name)
      })
      .slice(0, 4) // Show max 4 matching categories
  }, [searchQuery, categories])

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

  const selectedFilters = {
    brand: searchParams.getAll('brand'),
    storage: searchParams.getAll('storage'),
    color: searchParams.getAll('color'),
    ram: searchParams.getAll('ram'),
    screen_size: searchParams.getAll('screen_size'),
    size: searchParams.getAll('size'),
    price_min: searchParams.get('price_min')
      ? Number(searchParams.get('price_min'))
      : undefined,
    price_max: searchParams.get('price_max')
      ? Number(searchParams.get('price_max'))
      : undefined,
  }

  // Get facets from search results meta
  const facets = searchResults?.filters

  // Convert facets to filter options format
  const filterOptions = {
    brands: facets?.brand ? Object.keys(facets.brand) : [],
    storage: facets?.storage ? Object.keys(facets.storage) : [],
    colors: facets?.color ? Object.keys(facets.color) : [],
    ram: facets?.ram ? Object.keys(facets.ram) : [],
    screen_sizes: facets?.screen_size ? Object.keys(facets.screen_size) : [],
    sizes: facets?.size ? Object.keys(facets.size) : [],
    price_range: searchResults.price_ranges,
  }

  const currentSort = searchParams.get('sort') || 'popular'
  const hasActiveFilters =
    Object.values(selectedFilters).some((value) =>
      Array.isArray(value) ? value.length > 0 : value !== undefined,
    ) || searchParams.has('sort')

  return (
    <div className="container mx-auto px-4 py-8">
      {/* Header with Search */}
      <div className="mb-8">
        <h1 className="mb-4 text-3xl font-bold">
          {searchQuery ? `Search results for "${searchQuery}"` : 'Search'}
        </h1>

        <div className="relative max-w-2xl">
          <Search className="absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-muted-foreground" />
          <Input
            type="text"
            placeholder="Search for products..."
            value={localSearchQuery}
            onChange={(e) => setLocalSearchQuery(e.target.value)}
            onKeyDown={(e) => {
              if (e.key === 'Enter') {
                handleSearchSubmit()
              }
            }}
            className="h-12 pl-10 pr-4 text-base"
          />
        </div>
      </div>

      {/* Matching Categories */}
      {matchingCategories.length > 0 && (
        <div className="mb-8">
          <h2 className="mb-4 text-xl font-semibold">Related Categories</h2>
          <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            {matchingCategories.map((category) => (
              <CategoryCard
                key={category.slug}
                name={category.name}
                slug={category.slug}
              />
            ))}
          </div>
        </div>
      )}

      {/* Main Content */}
      <div className="flex gap-8">
        {/* Filter Sidebar - Desktop */}
        <div className="hidden w-80 shrink-0 lg:block">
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

        {/* Products Grid */}
        <div className="flex-1">
          {/* Header with count and sort */}
          <div className="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div className="flex items-center gap-2">
              <h2 className="text-xl font-semibold text-foreground">
                {searchResults.total
                  ? `${searchResults.total} products found`
                  : 'No products found'}
              </h2>
              {hasActiveFilters && (
                <Button
                  variant="ghost"
                  size="sm"
                  onClick={() =>
                    router.push(
                      '/search' + (searchQuery ? `?q=${searchQuery}` : ''),
                    )
                  }
                  className="text-blue-600"
                >
                  Clear filters
                </Button>
              )}
            </div>

            <div className="flex items-center gap-2">
              {/* Mobile Filter Button */}
              <Button
                variant="outline"
                size="sm"
                onClick={() => setMobileFiltersOpen(true)}
                className="lg:hidden"
              >
                <SlidersHorizontal className="mr-2 h-4 w-4" />
                Filters
              </Button>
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
                    <SelectItem value="price_asc">
                      Price: Low to High
                    </SelectItem>
                    <SelectItem value="price_desc">
                      Price: High to Low
                    </SelectItem>
                    <SelectItem value="newest">Newest</SelectItem>
                    <SelectItem value="name_asc">Name: A to Z</SelectItem>
                    <SelectItem value="name_desc">Name: Z to A</SelectItem>
                  </SelectContent>
                </Select>{' '}
              </div>{' '}
            </div>
          </div>

          {/* Products Grid */}
          {searchResults.products && searchResults.products.length > 0 ? (
            <div className="grid grid-cols-1 gap-6 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
              {searchResults.products.map((product) => (
                <ProductCard key={product.id} {...product} />
              ))}
            </div>
          ) : (
            <div className="flex flex-col items-center justify-center py-12 text-center">
              <Package className="mb-4 h-16 w-16 text-muted-foreground" />
              <h3 className="mb-2 text-xl font-semibold">No products found</h3>
              <p className="mb-4 text-muted-foreground">
                Try adjusting your search or filters
              </p>
              {hasActiveFilters && (
                <Button
                  onClick={() =>
                    router.push(
                      '/search' + (searchQuery ? `?q=${searchQuery}` : ''),
                    )
                  }
                  variant="outline"
                >
                  Clear all filters
                </Button>
              )}
            </div>
          )}

          {/* Pagination */}
          {searchResults.total > (searchResults.per_page || 24) && (
            <div className="mt-8 flex items-center justify-center gap-2">
              <Button
                variant="outline"
                disabled={searchResults.current_page === 1}
                onClick={() =>
                  updateURL('page', (searchResults.current_page || 1) - 1)
                }
              >
                Previous
              </Button>
              <span className="text-sm text-muted-foreground">
                Page {searchResults.current_page} of {searchResults.last_page}
              </span>
              <Button
                variant="outline"
                disabled={!searchResults.has_more}
                onClick={() =>
                  updateURL('page', (searchResults.current_page || 1) + 1)
                }
              >
                Next
              </Button>
            </div>
          )}
        </div>
      </div>
    </div>
  )
}

export function SearchResultsView() {
  const searchParams = useSearchParams()
  const searchQuery = searchParams.get('q') || ''

  return (
    <SafeSection fallback={<SearchLoadingSkeleton searchQuery={searchQuery} />}>
      <SearchContent />
    </SafeSection>
  )
}
