'use client'

import { Badge } from '@/components/ui/badge'
import { Eye, Star } from 'lucide-react'

interface ProductHeaderProps {
  name: string
  brand?: string
  model?: string
  viewCount: number
}

export function ProductHeader({ name, brand, model, viewCount }: ProductHeaderProps) {
  // Generate a deterministic rating based on name hash
  const nameHash = name.split('').reduce((acc, char) => acc + char.charCodeAt(0), 0)
  const rating = (4.0 + ((nameHash * 7) % 10) / 10).toFixed(1)
  
  return (
    <div className="space-y-4">
      {/* Title */}
      <h1 className="text-3xl md:text-4xl font-bold text-foreground leading-tight">
        {name}
      </h1>

      {/* Metadata Row */}
      <div className="flex flex-wrap items-center gap-4">
        {/* Brand & Model */}
        {brand && (
          <div className="flex items-center gap-2">
            <span className="text-sm text-muted-foreground">Brand:</span>
            <Badge variant="secondary" className="font-medium">
              {brand}
            </Badge>
          </div>
        )}
        
        {model && (
          <div className="flex items-center gap-2">
            <span className="text-sm text-muted-foreground">Model:</span>
            <Badge variant="outline" className="font-medium">
              {model}
            </Badge>
          </div>
        )}

        {/* Rating */}
        <div className="flex items-center gap-1.5 px-3 py-1.5 rounded-full border border-border bg-card">
          <Star className="h-4 w-4 fill-amber-400 text-amber-400" />
          <span className="text-sm font-semibold text-foreground">{rating}</span>
          <span className="text-sm text-muted-foreground">/5</span>
        </div>

        {/* View Count */}
        {viewCount > 0 && (
          <div className="flex items-center gap-1.5 text-sm text-muted-foreground">
            <Eye className="h-4 w-4" />
            <span>{viewCount.toLocaleString()} views</span>
          </div>
        )}
      </div>
    </div>
  )
}
