'use client'

import { useState } from 'react'
import { useTranslations } from 'next-intl'
import { Star } from 'lucide-react'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { cn, getErrorMessage } from '@/lib/utils'
import { useCreateReview } from '@/lib/hooks/use-reviews'
import type { ProductReviewIndex200ResponseDataInner } from '@/src/api/generated'

function StarRatingInput({
  value,
  onChange,
}: {
  value: number
  onChange: (value: number) => void
}) {
  const [hoverValue, setHoverValue] = useState(0)
  const displayValue = hoverValue || value

  return (
    <div className="flex items-center gap-1" onMouseLeave={() => setHoverValue(0)}>
      {[1, 2, 3, 4, 5].map((star) => (
        <button
          key={star}
          type="button"
          onClick={() => onChange(star)}
          onMouseEnter={() => setHoverValue(star)}
          aria-label={`${star} yje`}
          className="p-0.5"
        >
          <Star
            className={cn(
              'h-6 w-6 transition-colors',
              star <= displayValue
                ? 'fill-amber-400 text-amber-400'
                : 'text-muted-foreground'
            )}
          />
        </button>
      ))}
    </div>
  )
}

interface ReviewFormProps {
  slug: string
  productName: string
  existingReview?: ProductReviewIndex200ResponseDataInner | null
  onSuccess: () => void
}

export function ReviewForm({ slug, productName, existingReview, onSuccess }: ReviewFormProps) {
  const t = useTranslations('product.reviewForm')
  const [rating, setRating] = useState(existingReview?.rating ?? 0)
  const [comment, setComment] = useState(existingReview?.comment ?? '')
  const [pros, setPros] = useState(existingReview?.pros ?? '')
  const [cons, setCons] = useState(existingReview?.cons ?? '')

  const createMutation = useCreateReview(slug)

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault()
    if (rating < 1 || createMutation.isPending) return

    createMutation.mutate(
      {
        rating,
        comment: comment.trim() || undefined,
        pros: pros.trim() || undefined,
        cons: cons.trim() || undefined,
      },
      { onSuccess }
    )
  }

  return (
    <form onSubmit={handleSubmit} className="space-y-4">
      <p className="text-sm text-muted-foreground">
        {existingReview ? t('editFor') : t('beFirstToRate')}{' '}
        <span className="font-medium text-foreground">&quot;{productName}&quot;</span>
      </p>

      <div className="space-y-1.5">
        <label className="text-sm font-medium">
          {t('yourRating')} <span className="text-destructive">*</span>
        </label>
        <StarRatingInput value={rating} onChange={setRating} />
      </div>

      <div className="space-y-1.5">
        <label className="text-sm font-medium">{t('yourOpinion')}</label>
        <textarea
          value={comment}
          onChange={(e) => setComment(e.target.value)}
          rows={4}
          className="border-input flex w-full min-w-0 rounded-md border bg-transparent px-3 py-2 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px] md:text-sm resize-none"
          placeholder={t('commentPlaceholder')}
        />
      </div>

      <div className="space-y-1.5">
        <label className="text-sm font-medium">{t('pros')}</label>
        <Input value={pros} onChange={(e) => setPros(e.target.value)} placeholder={t('optional')} />
      </div>

      <div className="space-y-1.5">
        <label className="text-sm font-medium">{t('cons')}</label>
        <Input value={cons} onChange={(e) => setCons(e.target.value)} placeholder={t('optional')} />
      </div>

      {createMutation.error && (
        <p className="text-sm text-destructive">
          {getErrorMessage(createMutation.error, t('genericError'))}
        </p>
      )}

      <Button
        type="submit"
        className="w-full"
        disabled={rating < 1 || createMutation.isPending}
      >
        {existingReview ? t('saveChanges') : t('submitReview')}
      </Button>
    </form>
  )
}
