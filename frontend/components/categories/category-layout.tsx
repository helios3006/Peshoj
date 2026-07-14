'use client'

import { ReactNode } from 'react'
import { CategorySidebar } from './category-sidebar'

interface CategoryLayoutProps {
  children: ReactNode
  currentSlug?: string
}

export function CategoryLayout({ children, currentSlug }: CategoryLayoutProps) {
  return (
    <div className="min-h-screen bg-background">
      <div className="container mx-auto px-4 py-8">
        <div className="flex gap-8 w-full">
          <CategorySidebar currentSlug={currentSlug} />
          <main className="flex-1 min-w-0">{children}</main>
        </div>
      </div>
    </div>
  )
}
