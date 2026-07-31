'use client'

import { Search, ChevronDown, ChevronUp } from 'lucide-react'
import { useState, useEffect } from 'react'
import { Input } from '@/components/ui/input'
import { Checkbox } from '@/components/ui/checkbox'
import { Label } from '@/components/ui/label'
import { Button } from '@/components/ui/button'
import { Slider } from '@/components/ui/slider'
import {
  clearAllFilters,
  formatFacetTitle,
  type SelectedFilters,
} from '@/lib/filters/filter-utils'
import { formatPrice } from '@/lib/utils'

interface FilterPanelProps {
  filters: {
    price_range: {
      min: number
      max: number
    }
  }
  facets?: Record<string, Record<string, number>>
  selectedFilters: SelectedFilters
  onFilterChange: (
    filters: Record<string, unknown> | string,
    value?: unknown,
  ) => void
  searchQuery?: string
  onSearchChange: (query: string) => void
}

interface FilterSectionProps {
  title: string
  options: unknown[]
  selectedValues: string[]
  filterKey: string
  facetCounts?: Record<string, number>
  onToggle: (key: string, value: string) => void
}

export function FilterSection({
  title,
  options,
  selectedValues,
  filterKey,
  facetCounts,
  onToggle,
}: FilterSectionProps) {
  const [isOpen, setIsOpen] = useState(true)
  const [showAll, setShowAll] = useState(false)

  if (!options || options.length === 0) return null

  // Hide options with no matching products, unless already selected
  // (keeps a selected-but-now-empty option visible so it can be deselected).
  const visibleOptions = options.filter((option) => {
    const value = String(option)
    if (selectedValues.includes(value)) return true
    return (facetCounts?.[value] ?? 0) > 0
  })

  if (visibleOptions.length === 0) return null

  // Sort options: selected ones first, then alphabetically
  const sortedOptions = [...visibleOptions].sort((a, b) => {
    const aValue = String(a)
    const bValue = String(b)
    const aSelected = selectedValues.includes(aValue)
    const bSelected = selectedValues.includes(bValue)

    // If one is selected and the other isn't, selected comes first
    if (aSelected && !bSelected) return -1
    if (!aSelected && bSelected) return 1

    // If both are selected or both are not selected, sort alphabetically
    return aValue.localeCompare(bValue, undefined, { numeric: true })
  })

  const INITIAL_DISPLAY_COUNT = 6
  const hasMore = sortedOptions.length > INITIAL_DISPLAY_COUNT
  const displayOptions = showAll
    ? sortedOptions
    : sortedOptions.slice(0, INITIAL_DISPLAY_COUNT)

  return (
    <div className="border-b border-border py-4">
      <button
        onClick={() => setIsOpen(!isOpen)}
        className="flex w-full items-center justify-between text-left"
      >
        <span className="font-medium text-foreground">{title}</span>
        {isOpen ? (
          <ChevronUp className="h-5 w-5 text-muted-foreground" />
        ) : (
          <ChevronDown className="h-5 w-5 text-muted-foreground" />
        )}
      </button>

      {isOpen && (
        <div className="mt-4 space-y-3">
          {displayOptions.map((option) => {
            const value = String(option)
            const isChecked = selectedValues.includes(value)
            const count = facetCounts?.[value]

            return (
              <div
                key={value}
                className="flex items-center justify-between space-x-2"
              >
                <div className="flex items-center space-x-2">
                  <Checkbox
                    id={`${filterKey}-${value}`}
                    checked={isChecked}
                    onCheckedChange={() => onToggle(filterKey, value)}
                    disabled={count === 0 && !isChecked}
                  />
                  <Label
                    htmlFor={`${filterKey}-${value}`}
                    className="cursor-pointer text-sm font-normal text-foreground"
                  >
                    {value}
                  </Label>
                </div>
                {count !== undefined && (
                  <span className="text-xs text-muted-foreground">
                    ({count})
                  </span>
                )}
              </div>
            )
          })}

          {hasMore && (
            <button
              onClick={() => setShowAll(!showAll)}
              className="text-sm font-medium text-primary hover:underline"
            >
              {showAll ? `Show less` : `Show all ${visibleOptions.length}`}
            </button>
          )}
        </div>
      )}
    </div>
  )
}

export function ProductFilterPanel({
  filters,
  facets,
  selectedFilters,
  onFilterChange,
  searchQuery,
  onSearchChange,
}: FilterPanelProps) {
  const priceMin = Number(filters.price_range?.min) ?? 0
  const priceMax = Number(filters.price_range?.max) ?? 10000

  // Pending (not-yet-applied) selections — only pushed to the parent
  // via onFilterChange when "Apliko Filtrat" is pressed.
  const [pendingFilters, setPendingFilters] = useState<
    Record<string, string[]>
  >(() => extractFacetSelections(selectedFilters))
  const [priceRange, setPriceRange] = useState<number[]>([
    selectedFilters.price_min ?? priceMin,
    selectedFilters.price_max ?? priceMax,
  ])

  // Keep pending state in sync when the applied filters change from
  // outside this component (e.g. browser back/forward, or after Clear).
  useEffect(() => {
    setPendingFilters(extractFacetSelections(selectedFilters))
    setPriceRange([
      selectedFilters.price_min ?? priceMin,
      selectedFilters.price_max ?? priceMax,
    ])
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [selectedFilters])

  const handleFilterToggle = (key: string, value: string) => {
    setPendingFilters((prev) => {
      const currentValues = prev[key] || []
      const newValues = currentValues.includes(value)
        ? currentValues.filter((v) => v !== value)
        : [...currentValues, value]
      return { ...prev, [key]: newValues }
    })
  }

  const handlePriceChange = (values: number[]) => {
    setPriceRange(values)
  }

  const handleApplyFilters = () => {
    const updates: Record<string, unknown> = {
      price_min: priceRange[0],
      price_max: priceRange[1],
    }

    if (facets) {
      Object.keys(facets).forEach((key) => {
        const values = pendingFilters[key]
        updates[key] = values && values.length > 0 ? values : undefined
      })
    }

    onFilterChange(updates)
  }

  const handleClearFilters = () => {
    setPendingFilters({})
    setPriceRange([priceMin, priceMax])

    clearAllFilters(
      (updates) => {
        onFilterChange(updates)
      },
      facets,
      () => onSearchChange(''),
    )
  }

  return (
    <div className="sticky top-4 h-fit w-full rounded-lg border border-border bg-card p-6">
      <div className="mb-6 flex items-center justify-between">
        <h2 className="text-lg font-semibold text-card-foreground">Filter</h2>
        <Button variant="ghost" size="sm" onClick={handleClearFilters}>
          Fshi Filtrat
        </Button>
      </div>

      {/* Search */}
      <div className="mb-6">
        <div className="relative">
          <Search className="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
          <Input
            type="text"
            placeholder="Find filter"
            value={searchQuery || ''}
            onChange={(e) => onSearchChange(e.target.value)}
            className="pl-9"
          />
        </div>
      </div>

      {/* Price Range */}
      {filters.price_range && (
        <div className="border-b border-border py-4">
          <div className="mb-4">
            <span className="font-medium text-foreground">Price</span>
          </div>
          <div className="space-y-4">
            <Slider
              min={Number(filters.price_range?.min) ?? 0}
              max={Number(filters.price_range?.max) ?? 10000}
              step={10}
              value={priceRange}
              onValueChange={handlePriceChange}
              className="w-full"
            />
            <div className="flex items-center justify-between text-sm text-muted-foreground">
              <span>{formatPrice(priceRange[0])} L</span>
              <span>-</span>
              <span>{formatPrice(priceRange[1])} L</span>
            </div>
          </div>
        </div>
      )}

      {facets &&
        Object.entries(facets)
          .filter(([facetKey]) => {
            // Filter facets based on search query
            if (!searchQuery || searchQuery.trim() === '') return true
            const facetTitle = facetKey.replace('_', ' ').toLowerCase()
            const query = searchQuery.toLowerCase()
            return facetTitle.includes(query)
          })
          .map(([facetKey, facetOptions]) => {
            // Transform the Meilisearch object { "Apple": 5, "Samsung": 2 }
            // into an array of keys ["Apple", "Samsung"] for the options prop
            const options = Object.keys(facetOptions)

            return (
              <FilterSection
                key={facetKey}
                title={formatFacetTitle(facetKey)}
                options={options}
                selectedValues={pendingFilters[facetKey] || []}
                filterKey={facetKey}
                facetCounts={facetOptions}
                onToggle={handleFilterToggle}
              />
            )
          })}

      <Button className="mt-4 w-full" onClick={handleApplyFilters}>
        Apliko Filtrat
      </Button>
    </div>
  )
}

function extractFacetSelections(
  selectedFilters: SelectedFilters,
): Record<string, string[]> {
  const result: Record<string, string[]> = {}
  Object.entries(selectedFilters).forEach(([key, value]) => {
    if (key === 'price_min' || key === 'price_max') return
    if (Array.isArray(value)) {
      result[key] = value
    }
  })
  return result
}
