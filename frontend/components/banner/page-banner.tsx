'use client'

import Image from 'next/image'
import Link from 'next/link'
import { useBanner } from '@/lib/hooks/use-banners'

export function PageBanner({ page }: { page: string }) {
  const { data: banner } = useBanner(page)

  if (!banner) return null

  const hasOverlayText = Boolean(banner.title || banner.subtitle || banner.cta_label)

  const media = (
    <div className="relative w-full aspect-[21/6] md:aspect-[24/5] overflow-hidden rounded-xl">
      <Image
        src={banner.image_url}
        alt={banner.title ?? ''}
        fill
        className="object-cover"
        priority
      />
      {hasOverlayText && (
        <div className="absolute inset-0 flex flex-col justify-center gap-2 bg-gradient-to-r from-black/60 via-black/20 to-transparent px-6 md:px-10">
          {banner.title && (
            <h2 className="text-xl md:text-3xl font-bold text-white">{banner.title}</h2>
          )}
          {banner.subtitle && (
            <p className="text-sm md:text-base text-white/90 max-w-lg">{banner.subtitle}</p>
          )}
          {banner.cta_label && (
            <span className="inline-block w-fit mt-1 px-5 py-2 bg-white text-gray-900 font-semibold rounded-md text-sm">
              {banner.cta_label}
            </span>
          )}
        </div>
      )}
    </div>
  )

  return (
    <div className="mb-8">
      {banner.cta_link ? <Link href={banner.cta_link}>{media}</Link> : media}
    </div>
  )
}
