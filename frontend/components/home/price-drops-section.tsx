'use client'

import Link from 'next/link'
import {
  ArrowRight,
  TrendingDown,
  ChevronLeft,
  ChevronRight,
} from 'lucide-react'
import { Button } from '@/components/ui/button'
import { ProductCard } from '@/components/product-card'
import { usePriceDrops } from '@/lib/hooks/use-products'
import { useRef, useState, useEffect } from 'react'
import { Card, CardContent } from '../ui/card'

export function PriceDropsSection() {
  const { data: productsData, isLoading: loading } = usePriceDrops()
  const scrollRef = useRef<HTMLDivElement>(null)
  const [showLeftButton, setShowLeftButton] = useState(false)
  const [showRightButton, setShowRightButton] = useState(true)
  const [isHovered, setIsHovered] = useState(false)

  const checkScroll = () => {
    if (scrollRef.current) {
      const { scrollLeft, scrollWidth, clientWidth } = scrollRef.current
      setShowLeftButton(scrollLeft > 10)
      setShowRightButton(scrollLeft < scrollWidth - clientWidth - 10)
    }
  }

  useEffect(() => {
    const scrollContainer = scrollRef.current
    if (scrollContainer) {
      scrollContainer.addEventListener('scroll', checkScroll)
      checkScroll()
      return () => scrollContainer.removeEventListener('scroll', checkScroll)
    }
  }, [productsData])

  const scroll = (direction: 'left' | 'right') => {
    if (scrollRef.current) {
      const scrollAmount = 400
      scrollRef.current.scrollBy({
        left: direction === 'left' ? -scrollAmount : scrollAmount,
        behavior: 'smooth',
      })
    }
  }

  if (loading) {
    return (
      <section className="py-10 md:py-14 bg-muted/20">
        <div className="container mx-auto px-4">
          <div className="flex items-center justify-between mb-8">
            <div>
              <div className="flex items-center gap-2 text-green-600 mb-2">
                <TrendingDown className="h-5 w-5" />
                <span className="text-sm font-medium">Price Drops</span>
              </div>
              <h2 className="text-3xl md:text-4xl font-bold">
                Recent Price Drops
              </h2>
            </div>
          </div>
          <div className="flex gap-4 overflow-x-auto scrollbar-hide pb-4">
            {[...Array(4)].map((_, i) => (
              <Card key={i} className="shrink-0 w-72">
                <CardContent className="p-4">
                  <div className="aspect-square rounded-xl bg-muted animate-pulse mb-4" />
                  <div className="h-4 bg-muted animate-pulse rounded mb-2" />
                  <div className="h-3 bg-muted animate-pulse rounded w-2/3" />
                </CardContent>
              </Card>
            ))}
          </div>
        </div>
      </section>
    )
  }

  const products = productsData?.data || []

  return (
    <section className="py-10 md:py-14 bg-muted/20">
      <div className="container mx-auto px-4">
        <div className="flex items-center justify-between mb-8">
          <div>
            <div className="flex items-center gap-2 text-green-600 mb-2">
              <TrendingDown className="h-5 w-5" />
              <span className="text-sm font-medium">Price Drops</span>
            </div>
            <h2 className="text-3xl md:text-4xl font-bold">
              Recent Price Drops
            </h2>
          </div>
          <Button variant="ghost" className="hidden sm:flex gap-2" asChild>
            <Link href="/deals">
              View all deals
              <ArrowRight className="h-4 w-4" />
            </Link>
          </Button>
        </div>

        <div
          className="relative"
          onMouseEnter={() => setIsHovered(true)}
          onMouseLeave={() => setIsHovered(false)}
        >
          {/* Left Navigation Button */}
          {showLeftButton && isHovered && (
            <Button
              variant="outline"
              size="icon"
              className="absolute left-4 top-1/2 -translate-y-1/2 z-10 h-10 w-10 rounded-full bg-background/95 shadow-lg backdrop-blur-sm transition-opacity"
              onClick={() => scroll('left')}
            >
              <ChevronLeft className="h-5 w-5" />
            </Button>
          )}

          {/* Right Navigation Button */}
          {showRightButton && isHovered && (
            <Button
              variant="outline"
              size="icon"
              className="absolute right-4 top-1/2 -translate-y-1/2 z-10 h-10 w-10 rounded-full bg-background/95 shadow-lg backdrop-blur-sm transition-opacity"
              onClick={() => scroll('right')}
            >
              <ChevronRight className="h-5 w-5" />
            </Button>
          )}

          <div
            ref={scrollRef}
            className="flex gap-4 overflow-x-auto scrollbar-hide pb-4 scroll-smooth"
          >
            {products.map((product) => (
              <ProductCard
                key={product.id}
                {...product}
                showDiscount={true}
                showDate={true}
              />
            ))}
          </div>
        </div>

        <div className="mt-6 sm:hidden">
          <Button variant="outline" className="w-full gap-2" asChild>
            <Link href="/deals">
              View all deals
              <ArrowRight className="h-4 w-4" />
            </Link>
          </Button>
        </div>
      </div>
    </section>
  )
}
