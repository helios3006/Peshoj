'use client'

import { useState } from 'react'
import { useTranslations } from 'next-intl'
import { ChevronDown, ChevronUp } from 'lucide-react'
import { Label } from '@/components/ui/label'
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group'
import { FilterSection } from '@/components/products/product-filter-panel'

const DISCOUNT_THRESHOLDS = [50, 25, 10, 5]

interface DealsFilterPanelProps {
  selected: number | null
  onSelect: (threshold: number | null) => void
  brands?: Record<string, number>
  selectedBrands?: string[]
  onBrandToggle?: (brand: string) => void
}

export function DealsFilterPanel({
  selected,
  onSelect,
  brands,
  selectedBrands,
  onBrandToggle,
}: DealsFilterPanelProps) {
  const t = useTranslations('filters')
  const [isOpen, setIsOpen] = useState(true)

  return (
    <div className="sticky top-4 h-fit w-full rounded-lg border border-border bg-card p-6">
      <h2 className="mb-6 text-lg font-semibold text-card-foreground">
        Filtro
      </h2>

      <div className="py-4">
        <button
          onClick={() => setIsOpen(!isOpen)}
          className="flex w-full items-center justify-between text-left"
        >
          <span className="font-medium text-foreground">Ulje</span>
          {isOpen ? (
            <ChevronUp className="h-5 w-5 text-muted-foreground" />
          ) : (
            <ChevronDown className="h-5 w-5 text-muted-foreground" />
          )}
        </button>

        {isOpen && (
          <RadioGroup
            className="mt-4 gap-3"
            value={selected !== null ? String(selected) : ''}
            onValueChange={(value) => {
              const threshold = Number(value)
              onSelect(threshold === selected ? null : threshold)
            }}
          >
            {DISCOUNT_THRESHOLDS.map((threshold) => (
              <div key={threshold} className="flex items-center space-x-2">
                <RadioGroupItem
                  id={`discount-${threshold}`}
                  value={String(threshold)}
                  onClick={() =>
                    selected === threshold && onSelect(null)
                  }
                />
                <Label
                  htmlFor={`discount-${threshold}`}
                  className="cursor-pointer text-sm font-normal text-foreground"
                >
                  {t('discountThreshold', { threshold })}
                </Label>
              </div>
            ))}
          </RadioGroup>
        )}
      </div>

      {brands && onBrandToggle && (
        <FilterSection
          title="Brand"
          options={Object.keys(brands)}
          selectedValues={selectedBrands || []}
          filterKey="brand"
          facetCounts={brands}
          onToggle={(_key, value) => onBrandToggle(value)}
        />
      )}
    </div>
  )
}
