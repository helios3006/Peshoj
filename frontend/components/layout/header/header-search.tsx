'use client'

import { useState } from 'react'
import { useRouter } from 'next/navigation'
import { Search } from 'lucide-react'

export function HeaderSearch() {
  const [query, setQuery] = useState('')
  const router = useRouter()

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault()
    if (query.trim()) router.push(`/search?q=${encodeURIComponent(query.trim())}`)
  }

  return (
    <form onSubmit={handleSubmit} className="flex-1 max-w-[730px]">
      <div className="relative flex items-center h-10">
        <input
          type="text"
          value={query}
          onChange={(e) => setQuery(e.target.value)}
          placeholder="Kërko për produkt, kategori apo brand"
          className="w-full h-full pl-4 pr-24 rounded-md border border-input bg-background text-sm focus:outline-none focus:ring-1 focus:ring-ring placeholder:text-muted-foreground"
        />
        <button
          type="submit"
          className="absolute right-0 h-full px-4 rounded-r-md bg-primary text-primary-foreground text-sm font-medium hover:bg-primary/90 transition-colors flex items-center gap-1.5"
        >
          <Search className="h-4 w-4" />
          <span className="hidden sm:inline">Kërko</span>
        </button>
      </div>
    </form>
  )
}
