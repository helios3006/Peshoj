'use client'

import { useState } from 'react'
import Image from 'next/image'
import { ProductImageResource } from '@/src/api/generated'
import { cn, resolveImageUrl } from '@/lib/utils'
import { ChevronLeft, ChevronRight } from 'lucide-react'
import { Button } from '@/components/ui/button'

interface ProductImageGalleryProps {
  images: ProductImageResource[]
  name: string
}

export function ProductImageGallery({ images, name }: ProductImageGalleryProps) {
  const [selectedIndex, setSelectedIndex] = useState(0)
  const [failedUrls, setFailedUrls] = useState<Set<string>>(new Set())

  const validImages = images
    .map(img => ({ ...img, url: resolveImageUrl(img.url as unknown as string) }))
    .filter(img => img.url !== '')

  const handleError = (url: string) => {
    setFailedUrls(prev => new Set(prev).add(url))
  }

  const hasImages = validImages.length > 0

  const goToPrevious = () => {
    setSelectedIndex((prev) => 
      prev === 0 ? validImages.length - 1 : prev - 1
    )
  }

  const goToNext = () => {
    setSelectedIndex((prev) => 
      prev === validImages.length - 1 ? 0 : prev + 1
    )
  }

  if (!hasImages) {
    return (
      <div className="aspect-square rounded-2xl bg-gray-50 dark:bg-gray-900/50 flex items-center justify-center border border-border">
        <span className="text-8xl">📦</span>
      </div>
    )
  }

  return (
    <div className="space-y-4">
      {/* Main Image */}
      <div className="relative aspect-square rounded-2xl bg-gray-50 dark:bg-gray-900/50 border border-border overflow-hidden group">
        {failedUrls.has(validImages[selectedIndex].url) ? (
          <div className="w-full h-full flex items-center justify-center">
            <span className="text-8xl">📦</span>
          </div>
        ) : (
          <Image
            src={validImages[selectedIndex].url || ''}
            alt={`${name} - Image ${selectedIndex + 1}`}
            fill
            className="object-contain p-8"
            priority={selectedIndex === 0}
            sizes="(max-width: 768px) 100vw, (max-width: 1200px) 50vw, 40vw"
            onError={() => handleError(validImages[selectedIndex].url)}
          />
        )}

        {/* Navigation Arrows (only show if multiple images) */}
        {validImages.length > 1 && (
          <>
            <Button
              variant="ghost"
              size="icon"
              className="absolute left-4 top-1/2 -translate-y-1/2 opacity-0 group-hover:opacity-100 transition-opacity bg-background/95 backdrop-blur-sm shadow-lg hover:bg-background"
              onClick={goToPrevious}
            >
              <ChevronLeft className="h-5 w-5" />
            </Button>
            <Button
              variant="ghost"
              size="icon"
              className="absolute right-4 top-1/2 -translate-y-1/2 opacity-0 group-hover:opacity-100 transition-opacity bg-background/95 backdrop-blur-sm shadow-lg hover:bg-background"
              onClick={goToNext}
            >
              <ChevronRight className="h-5 w-5" />
            </Button>
          </>
        )}

        {/* Image Counter */}
        {validImages.length > 1 && (
          <div className="absolute bottom-4 right-4 px-3 py-1.5 rounded-full bg-background/95 backdrop-blur-sm shadow-lg text-sm font-medium">
            {selectedIndex + 1} / {validImages.length}
          </div>
        )}
      </div>

      {/* Thumbnail Grid (only show if multiple images) */}
      {validImages.length > 1 && (
        <div className="grid grid-cols-4 md:grid-cols-5 gap-3">
          {validImages.map((image, index) => (
            <button
              key={image.id || index}
              onClick={() => setSelectedIndex(index)}
              className={cn(
                'relative aspect-square rounded-lg border-2 overflow-hidden transition-all hover:border-primary',
                selectedIndex === index
                  ? 'border-primary ring-2 ring-primary/20'
                  : 'border-border'
              )}
            >
              {failedUrls.has(image.url) ? (
                <div className="w-full h-full flex items-center justify-center bg-gray-50 dark:bg-gray-900/50">
                  <span className="text-2xl">📦</span>
                </div>
              ) : (
                <Image
                  src={image.url || ''}
                  alt={`${name} - Thumbnail ${index + 1}`}
                  fill
                  className="object-contain p-2 bg-gray-50 dark:bg-gray-900/50"
                  sizes="100px"
                  onError={() => handleError(image.url)}
                />
              )}
            </button>
          ))}
        </div>
      )}
    </div>
  )
}
