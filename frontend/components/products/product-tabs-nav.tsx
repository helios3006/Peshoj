'use client'

import { useEffect, useRef, useState } from 'react'
import { cn } from '@/lib/utils'

const TABS = [
  { id: 'prices', label: 'Çmimet' },
  { id: 'reviews', label: 'Vlerësimet' },
  { id: 'price-history', label: 'Historiku i çmimit' },
  { id: 'product-details', label: 'Detajet e produktit' },
  { id: 'features', label: 'Veçoritë' },
] as const

export function ProductTabsNav() {
  const [activeId, setActiveId] = useState<string>(TABS[0].id)
  const isClickScrolling = useRef(false)
  const clickTimeoutRef = useRef<ReturnType<typeof setTimeout> | undefined>(undefined)

  useEffect(() => {
    const sections = TABS
      .map((tab) => document.getElementById(tab.id))
      .filter((el): el is HTMLElement => el !== null)

    if (sections.length === 0) return

    const observer = new IntersectionObserver(
      (entries) => {
        if (isClickScrolling.current) return

        const visible = entries.filter((entry) => entry.isIntersecting)
        if (visible.length === 0) return

        const topMost = visible.reduce((a, b) =>
          a.boundingClientRect.top < b.boundingClientRect.top ? a : b
        )
        setActiveId(topMost.target.id)
      },
      { rootMargin: '-140px 0px -60% 0px', threshold: 0 }
    )

    sections.forEach((el) => observer.observe(el))
    return () => observer.disconnect()
  }, [])

  useEffect(() => () => clearTimeout(clickTimeoutRef.current), [])

  const handleClick = (id: string) => {
    const el = document.getElementById(id)
    if (!el) return

    isClickScrolling.current = true
    setActiveId(id)
    el.scrollIntoView({ behavior: 'smooth', block: 'start' })

    clearTimeout(clickTimeoutRef.current)
    clickTimeoutRef.current = setTimeout(() => {
      isClickScrolling.current = false
    }, 800)
  }

  return (
    <nav className="sticky top-16 z-40 mb-8 border-b border-border bg-background/95 backdrop-blur supports-[backdrop-filter]:bg-background/80">
      <div className="flex gap-6 overflow-x-auto">
        {TABS.map((tab) => (
          <button
            key={tab.id}
            type="button"
            onClick={() => handleClick(tab.id)}
            className={cn(
              'relative shrink-0 py-4 text-sm font-medium whitespace-nowrap transition-colors',
              activeId === tab.id
                ? 'text-foreground'
                : 'text-muted-foreground hover:text-foreground'
            )}
          >
            {tab.label}
            {activeId === tab.id && (
              <span className="absolute inset-x-0 -bottom-px h-0.5 bg-foreground" />
            )}
          </button>
        ))}
      </div>
    </nav>
  )
}
