import React from 'react'

const CategoriesSkeleton = () => {
  return (
    <section className="py-10 md:py-14">
      <div className="container mx-auto px-4">
        <h2 className="text-3xl md:text-4xl font-bold mb-8">
          Browse by Category
        </h2>
        <div className="flex items-center gap-4 overflow-x-auto scrollbar-hide pb-4">
          {[...Array(6)].map((_, i) => (
            <div
              key={i}
              className="flex-shrink-0 w-28 h-28 rounded-2xl bg-muted animate-pulse"
            />
          ))}
        </div>
      </div>
    </section>
  )
}

export default CategoriesSkeleton
