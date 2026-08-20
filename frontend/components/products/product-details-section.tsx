import Link from 'next/link'
import { useTranslations } from 'next-intl'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { CheckCircle2, FileText } from 'lucide-react'
import { formatPrice } from '@/lib/utils'

export interface AiDescription {
  intro: string
  highlights: string[]
  sections: { heading: string; body: string }[]
  closing: string
}

interface ProductDetailsSectionProps {
  productName: string
  description?: string | null
  shortDescription?: string | null
  aiDescription?: AiDescription | null
  lowestPrice?: number
  storeCount?: number
  categoryName?: string
  categorySlug?: string
}

export function ProductDetailsSection({
  productName,
  description,
  shortDescription,
  aiDescription,
  lowestPrice,
  storeCount,
  categoryName,
  categorySlug,
}: ProductDetailsSectionProps) {
  const t = useTranslations('product.details')
  const fallbackBody = description?.trim() || shortDescription?.trim()

  return (
    <Card className="border-border">
      <CardHeader>
        <CardTitle className="flex items-center gap-2">
          <FileText className="h-5 w-5" />
          {t('title')}
        </CardTitle>
      </CardHeader>
      <CardContent className="space-y-4">
        {lowestPrice !== undefined && !!storeCount && (
          <p className="text-sm text-muted-foreground">
            {t.rich('lowestPriceSummary', {
              product: productName,
              price: `${formatPrice(lowestPrice)} L`,
              storeCount,
              name: (chunks) => (
                <span className="font-medium text-foreground">{chunks}</span>
              ),
              amount: (chunks) => (
                <span className="font-semibold text-foreground">{chunks}</span>
              ),
            })}
          </p>
        )}

        {aiDescription ? (
          <div className="space-y-4">
            <p className="leading-relaxed text-foreground">{aiDescription.intro}</p>

            {aiDescription.highlights.length > 0 && (
              <ul className="space-y-1.5">
                {aiDescription.highlights.map((item, i) => (
                  <li key={i} className="flex items-start gap-2 text-sm text-foreground">
                    <CheckCircle2 className="mt-0.5 h-4 w-4 shrink-0 text-primary" />
                    {item}
                  </li>
                ))}
              </ul>
            )}

            {aiDescription.sections.map((section, i) => (
              <div key={i}>
                <h3 className="mb-1 font-semibold text-foreground">{section.heading}</h3>
                <p className="leading-relaxed text-muted-foreground">{section.body}</p>
              </div>
            ))}

            <p className="leading-relaxed text-foreground">{aiDescription.closing}</p>
          </div>
        ) : fallbackBody ? (
          <p className="whitespace-pre-line leading-relaxed text-foreground">{fallbackBody}</p>
        ) : (
          <p className="text-sm text-muted-foreground">
            {t('empty')}
          </p>
        )}

        {categoryName && categorySlug && (
          <div className="border-t border-border pt-3">
            <Link
              href={`/categories/${categorySlug}`}
              className="text-sm font-medium text-primary hover:underline"
            >
              {t('compareCategory', { category: categoryName })}
            </Link>
          </div>
        )}
      </CardContent>
    </Card>
  )
}
