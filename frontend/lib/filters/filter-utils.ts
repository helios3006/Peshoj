/**
 * Dynamic filter utilities that adapt to backend facets
 * No hardcoded filter keys - everything is derived from API response
 */

export type SelectedFilters = {
  [key: string]: string[] | number | undefined
  price_min?: number
  price_max?: number
}

/**
 * Extract selected filters from URL search params dynamically
 * Uses facets from backend to know which filters exist
 */
export function getSelectedFiltersFromURL(
  searchParams: URLSearchParams,
  facets?: Record<string, Record<string, number>>,
): SelectedFilters {
  const filters: Record<string, string[]> = {}

  // Dynamically read all facet keys from backend response
  if (facets) {
    Object.keys(facets).forEach((key) => {
      const values = searchParams.getAll(key)
      if (values.length > 0) {
        filters[key] = values
      }
    })
  }

  // Handle price range separately (not a facet)
  const priceMin = searchParams.get('price_min')
  const priceMax = searchParams.get('price_max')

  return {
    ...filters,
    price_min: priceMin ? Number(priceMin) : undefined,
    price_max: priceMax ? Number(priceMax) : undefined,
  }
}

/**
 * Build search params object from URL dynamically
 * Includes all facet filters found in URL
 */
export function buildSearchParamsFromURL(
  searchParams: URLSearchParams,
  facets?: Record<string, Record<string, number>>,
  additionalParams?: Record<string, unknown>,
): Record<string, unknown> {
  const params: Record<string, unknown> = {
    ...additionalParams,
  }

  // Dynamically add all facet filters
  // If facets available, use them to know which keys to read
  // Otherwise, read all filter-like params from URL
  if (facets) {
    Object.keys(facets).forEach((key) => {
      const values = searchParams.getAll(key)
      if (values.length > 0) {
        params[key] = values
      }
    })
  } else {
    // Fallback: read common filter keys from URL when facets not available yet
    const commonFilters = [
      'brand',
      'storage',
      'color',
      'ram',
      'screen_size',
      'size',
    ]
    commonFilters.forEach((key) => {
      const values = searchParams.getAll(key)
      if (values.length > 0) {
        params[key] = values
      }
    })
  }

  // Add price range
  const priceMin = searchParams.get('price_min')
  const priceMax = searchParams.get('price_max')
  if (priceMin) params.price_min = Number(priceMin)
  if (priceMax) params.price_max = Number(priceMax)

  return params
}

/**
 * Clear all filters dynamically
 * Clears all facet keys plus price range
 */
export function clearAllFilters(
  updateURL: (updates: Record<string, unknown>) => void,
  facets?: Record<string, Record<string, number>>,
  resetSearchQuery?: () => void,
): void {
  const updates: Record<string, undefined> = {}

  // Dynamically clear all facet keys
  if (facets) {
    Object.keys(facets).forEach((key) => {
      updates[key] = undefined
    })
  }

  // Clear price range
  updates.price_min = undefined
  updates.price_max = undefined

  updateURL(updates)

  // Clear search query if callback provided
  if (resetSearchQuery) {
    resetSearchQuery()
  }
}

/**
 * Check if any filters are active
 */
export function hasActiveFilters(
  selectedFilters: SelectedFilters,
  searchQuery?: string,
): boolean {
  // Check if any facet filters are active
  const hasFacetFilters = Object.entries(selectedFilters).some(
    ([key, value]) => {
      // Skip price range
      if (key === 'price_min' || key === 'price_max') return false
      return Array.isArray(value) && value.length > 0
    },
  )

  // Check if price range is set
  const hasPriceFilter =
    selectedFilters.price_min !== undefined ||
    selectedFilters.price_max !== undefined

  // Check if search query exists
  const hasSearch = searchQuery !== undefined && searchQuery.trim() !== ''

  return hasFacetFilters || hasPriceFilter || hasSearch
}

/**
 * Format facet key for display (e.g., "screen_size" -> "Screen Size")
 */
export function formatFacetTitle(key: string): string {
  return key
    .split('_')
    .map((word) => word.charAt(0).toUpperCase() + word.slice(1))
    .join(' ')
}
