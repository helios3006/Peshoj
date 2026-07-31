'use client'

import { ReactNode } from 'react'
import { CategorySidebar } from './category-sidebar'

interface CategoryLayoutProps {
  children: ReactNode
  currentSlug?: string
  sidebarFooter?: ReactNode
}

export function CategoryLayout({
  children,
  currentSlug,
  sidebarFooter,
}: CategoryLayoutProps) {
  return (
    <div className="min-h-screen bg-background">
      <div className="container mx-auto px-4 py-8">
        <div className="flex gap-8 w-full">
          <div className="w-64 flex-shrink-0 hidden lg:block space-y-6">
            <CategorySidebar currentSlug={currentSlug} />
            {sidebarFooter}
          </div>
          <main className="flex-1 min-w-0">{children}</main>
        </div>
      </div>
    </div>
  )
}
