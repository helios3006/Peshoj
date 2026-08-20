'use client'

import { useState, useEffect, useCallback } from 'react'
import Link from 'next/link'
import { useTranslations } from 'next-intl'
import { ChevronLeft, ChevronRight } from 'lucide-react'

// Headlines and CTAs come from the message catalog, keyed by slide id; only
// the presentation (colour, destination) stays here.
const slides = [
  { id: 1, bg: 'bg-[#1a2b5e]', href: '/categories' },
  { id: 2, bg: 'bg-[#1e4d2b]', href: '/deals' },
  { id: 3, bg: 'bg-[#7c1d1d]', href: '/trending' },
]

export function HeroSection() {
  const [current, setCurrent] = useState(0)
  const t = useTranslations('home.hero')

  const next = useCallback(
    () => setCurrent((c) => (c + 1) % slides.length),
    []
  )
  const prev = () =>
    setCurrent((c) => (c - 1 + slides.length) % slides.length)

  useEffect(() => {
    const timer = setInterval(next, 8000)
    return () => clearInterval(timer)
  }, [next])

  const slide = slides[current]

  return (
    <section
      className={`relative w-full overflow-hidden transition-colors duration-500 ${slide.bg}`}
    >
      <div className="container mx-auto px-4 relative">
        <div className="flex items-center justify-center min-h-[260px] md:min-h-[320px] py-10">
          {/* Prev */}
          <button
            onClick={prev}
            className="absolute left-2 md:left-4 z-10 flex h-10 w-10 items-center justify-center rounded-full bg-white/20 hover:bg-white/30 transition-colors text-white"
            aria-label={t('previousSlide')}
          >
            <ChevronLeft className="h-6 w-6" />
          </button>

          {/* Content */}
          <div className="text-center text-white px-16 space-y-4 max-w-2xl">
            <h1 className="text-3xl md:text-5xl font-extrabold tracking-tight leading-tight">
              {t(`slides.${slide.id}.headline`)}
            </h1>
            <Link
              href={slide.href}
              className="inline-block mt-2 px-8 py-3 bg-white text-gray-900 font-semibold rounded-md hover:bg-white/90 transition-colors text-sm md:text-base"
            >
              {t(`slides.${slide.id}.cta`)}
            </Link>
          </div>

          {/* Next */}
          <button
            onClick={next}
            className="absolute right-2 md:right-4 z-10 flex h-10 w-10 items-center justify-center rounded-full bg-white/20 hover:bg-white/30 transition-colors text-white"
            aria-label={t('nextSlide')}
          >
            <ChevronRight className="h-6 w-6" />
          </button>
        </div>
      </div>

      {/* Dots */}
      <div className="absolute bottom-3 left-0 right-0 flex justify-center gap-2">
        {slides.map((_, i) => (
          <button
            key={i}
            onClick={() => setCurrent(i)}
            className={`h-2 rounded-full transition-all duration-300 ${
              i === current ? 'w-6 bg-white' : 'w-2 bg-white/40'
            }`}
            aria-label={t('goToSlide', { number: i + 1 })}
          />
        ))}
      </div>
    </section>
  )
}
