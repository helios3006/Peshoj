import React from 'react'
import { TrendingUp } from 'lucide-react'
import { Card, CardContent } from '@/components/ui/card'

const TrendingProductsSkeleton = () => {
  return (
    <section className="py-10 md:py-14">
      <div className="container mx-auto px-4">
        <div className="flex items-center justify-between mb-8">
          <div>
            <div className="flex items-center gap-2 text-primary mb-2">
              <TrendingUp className="h-5 w-5" />
              <span className="text-sm font-medium">Trending Now</span>
            </div>
            <h2 className="text-3xl md:text-4xl font-bold">
              Most Searched Products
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

export default TrendingProductsSkeleton
