'use client'

import { useState } from 'react'
import { useLocale, useTranslations } from 'next-intl'
import { MessageSquare, Star, Trash2 } from 'lucide-react'
import { Avatar, AvatarFallback } from '@/components/ui/avatar'
import { Button } from '@/components/ui/button'
import {
  Dialog,
  DialogContent,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog'
import { Skeleton } from '@/components/ui/skeleton'
import { cn } from '@/lib/utils'
import { useUser } from '@/lib/hooks/use-auth'
import { useDeleteReview, useProductReviews } from '@/lib/hooks/use-reviews'
import { useAuthModal } from '@/components/providers/auth-modal-provider'
import { ReviewForm } from './review-form'

function StarRow({ rating, className }: { rating: number; className?: string }) {
  return (
    <div className="flex items-center">
      {[1, 2, 3, 4, 5].map((star) => (
        <Star
          key={star}
          className={cn(
            'h-3.5 w-3.5',
            star <= rating ? 'fill-amber-400 text-amber-400' : 'text-muted-foreground/30',
            className
          )}
        />
      ))}
    </div>
  )
}

interface ProductReviewsProps {
  slug: string
  productName: string
}

export function ProductReviews({ slug, productName }: ProductReviewsProps) {
  const t = useTranslations('product.reviews')
  // Review dates follow the interface language, not the site's origin.
  const dateLocale = useLocale() === 'en' ? 'en-GB' : 'sq-AL'
  const { data, isLoading } = useProductReviews(slug)
  const { data: user } = useUser()
  const { open: openAuthModal } = useAuthModal()
  const deleteMutation = useDeleteReview(slug)
  const [formOpen, setFormOpen] = useState(false)

  const handleWriteReviewClick = () => {
    if (!user) {
      openAuthModal()
      return
    }
    setFormOpen(true)
  }

  if (isLoading) {
    return (
      <div className="border-t pt-8 mt-8">
        <Skeleton className="h-8 w-48 mb-6" />
        <div className="grid grid-cols-1 md:grid-cols-[280px_1fr] gap-8">
          <Skeleton className="h-48 w-full" />
          <Skeleton className="h-48 w-full" />
        </div>
      </div>
    )
  }

  const summary = data?.summary
  const reviews = data?.data ?? []
  const myReview = data?.my_review ?? null

  return (
    <div id="reviews" className="scroll-mt-32">
      <h2 className="text-2xl font-bold mb-1">{t('title')}</h2>
      <p className="text-muted-foreground mb-6">{t('subtitle')}</p>

      <div className="grid grid-cols-1 md:grid-cols-[280px_1fr] gap-8">
        {/* Summary */}
        <div>
          {summary && summary.count > 0 ? (
            <>
              <div className="flex items-center gap-2">
                <div className="h-8 w-8 rounded-full bg-amber-400 flex items-center justify-center shrink-0">
                  <Star className="h-4 w-4 fill-white text-white" />
                </div>
                <span className="text-3xl font-bold">{summary.average}</span>
              </div>
              <p className="text-sm text-muted-foreground mb-4">
                {t('fromCount', { count: summary.count })}
              </p>

              <div className="space-y-1.5">
                {summary.breakdown.map((b) => (
                  <div key={b.rating} className="flex items-center gap-2 text-sm">
                    <span className="w-2.5 text-muted-foreground">{b.rating}</span>
                    <Star className="h-3.5 w-3.5 fill-amber-400 text-amber-400 shrink-0" />
                    <div className="flex-1 h-2 rounded-full bg-muted overflow-hidden">
                      <div
                        className="h-full bg-foreground"
                        style={{ width: `${b.percentage}%` }}
                      />
                    </div>
                    <span className="w-9 text-right text-muted-foreground">
                      {b.percentage}%
                    </span>
                  </div>
                ))}
              </div>
            </>
          ) : (
            <p className="text-sm text-muted-foreground mb-4">{t('none')}</p>
          )}

          <Button
            onClick={handleWriteReviewClick}
            variant={myReview ? 'outline' : 'default'}
            className="w-full mt-6"
          >
            {myReview ? t('editYours') : t('addOne')}
          </Button>

          <Dialog open={formOpen} onOpenChange={setFormOpen}>
            <DialogContent>
              <DialogHeader>
                <DialogTitle>
                  {myReview ? t('editReview') : t('writeReview')}
                </DialogTitle>
              </DialogHeader>
              <ReviewForm
                slug={slug}
                productName={productName}
                existingReview={myReview}
                onSuccess={() => setFormOpen(false)}
              />
            </DialogContent>
          </Dialog>
        </div>

        {/* Review list */}
        <div className="space-y-6">
          {reviews.length === 0 ? (
            <div className="flex flex-col items-center justify-center py-12 text-center text-muted-foreground">
              <MessageSquare className="h-10 w-10 mb-3 opacity-30" />
              <p>{t('beFirst')}</p>
            </div>
          ) : (
            reviews.map((review) => (
              <div key={review.id} className="border-b border-border pb-6 last:border-0 last:pb-0">
                <div className="flex items-start justify-between gap-4">
                  <div className="flex items-center gap-3">
                    <Avatar>
                      <AvatarFallback>
                        {(review.user_name ?? '?').charAt(0).toUpperCase()}
                      </AvatarFallback>
                    </Avatar>
                    <div>
                      <p className="font-semibold text-sm">{review.user_name}</p>
                      <p className="text-xs text-muted-foreground">
                        {review.created_at &&
                          new Date(review.created_at).toLocaleDateString(dateLocale, {
                            year: 'numeric',
                            month: 'long',
                            day: 'numeric',
                          })}
                      </p>
                    </div>
                  </div>
                  <div className="flex items-center gap-3 shrink-0">
                    <StarRow rating={review.rating} />
                    {review.is_mine && (
                      <button
                        onClick={() => deleteMutation.mutate(review.id)}
                        disabled={deleteMutation.isPending}
                        aria-label={t('deleteReview')}
                        className="text-muted-foreground hover:text-destructive transition-colors"
                      >
                        <Trash2 className="h-4 w-4" />
                      </button>
                    )}
                  </div>
                </div>

                {review.comment && (
                  <p className="mt-3 text-sm text-foreground leading-relaxed">{review.comment}</p>
                )}

                {(review.pros || review.cons) && (
                  <div className="mt-2 space-y-1 text-sm">
                    {review.pros && (
                      <p>
                        <span className="font-medium text-emerald-600">+ </span>
                        {review.pros}
                      </p>
                    )}
                    {review.cons && (
                      <p>
                        <span className="font-medium text-rose-600">&minus; </span>
                        {review.cons}
                      </p>
                    )}
                  </div>
                )}
              </div>
            ))
          )}
        </div>
      </div>
    </div>
  )
}
