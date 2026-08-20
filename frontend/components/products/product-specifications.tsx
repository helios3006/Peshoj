'use client'

import { useTranslations } from 'next-intl'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Laptop } from 'lucide-react'

interface ProductSpecificationsProps {
  specifications: Record<string, unknown>
}

export function ProductSpecifications({ specifications }: ProductSpecificationsProps) {
  const t = useTranslations('product.specifications')

  // Convert specifications object to array of key-value pairs
  const specs = Object.entries(specifications).filter(
    ([, value]) => value !== null && value !== undefined && value !== ''
  )

  // Format the value for display
  const formatValue = (value: unknown): string => {
    if (typeof value === 'boolean') {
      return value ? t('yes') : t('no')
    }
    if (Array.isArray(value)) {
      return value.join(', ')
    }
    if (typeof value === 'object' && value !== null) {
      return JSON.stringify(value)
    }
    return String(value)
  }

  // Format the key for display (convert snake_case to Title Case)
  const formatKey = (key: string): string => {
    return key
      .split('_')
      .map((word) => word.charAt(0).toUpperCase() + word.slice(1))
      .join(' ')
  }

  return (
    <section id="features" className="scroll-mt-32">
      <Card className="border-border">
        <CardHeader>
          <CardTitle className="flex items-center gap-2">
            <Laptop className="h-5 w-5" />
            {t('title')}
          </CardTitle>
        </CardHeader>
        <CardContent>
          {specs.length === 0 ? (
            <p className="text-sm text-muted-foreground">
              {t('empty')}
            </p>
          ) : (
            <div className="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-4">
              {specs.map(([key, value]) => (
                <div
                  key={key}
                  className="flex items-start justify-between py-3 border-b border-border last:border-0"
                >
                  <span className="text-sm font-medium text-muted-foreground shrink-0 w-1/2">
                    {formatKey(key)}
                  </span>
                  <span className="text-sm text-foreground text-right w-1/2 wrap-break-word">
                    {formatValue(value)}
                  </span>
                </div>
              ))}
            </div>
          )}
        </CardContent>
      </Card>
    </section>
  )
}
