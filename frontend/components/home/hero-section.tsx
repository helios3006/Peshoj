'use client'

import { useState, useEffect, useCallback } from 'react'
import Link from 'next/link'
import { ChevronLeft, ChevronRight } from 'lucide-react'

const slides = [
  {
    id: 1,
    bg: 'bg-[#1a2b5e]',
    headline: 'KRAHASONI ÇMIMET',
    subtitle: 'Gjeni çmimin më të mirë në sekonda',
    cta: 'Filloni tani',
    href: '/categories',
    emoji: '💻',
  },
  {
    id: 2,
    bg: 'bg-[#1e4d2b]',
    headline: 'KURSENI ÇDO DITË',
    subtitle: 'Mijëra produkte me çmime të ulëta',
    cta: 'Shikoni oferta',
    href: '/deals',
    emoji: '🛍️',
  },
  {
    id: 3,
    bg: 'bg-[#7c1d1d]',
    headline: 'PRODUKTET TRENDING',
    subtitle: 'Produktet më të kërkuara sot',
    cta: 'Zbuloni tani',
    href: '/trending',
    emoji: '🔥',
  },
]

export function HeroSection() {
  const [current, setCurrent] = useState(0)

  const next = useCallback(
    () => setCurrent((c) => (c + 1) % slides.length),
    []
  )
  const prev = () =>
    setCurrent((c) => (c - 1 + slides.length) % slides.length)

  useEffect(() => {
    const timer = setInterval(next, 5000)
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
            aria-label="Slide i mëparshëm"
          >
            <ChevronLeft className="h-6 w-6" />
          </button>

          {/* Content */}
          <div className="text-center text-white px-16 space-y-4 max-w-2xl">
            <h1 className="text-3xl md:text-5xl font-extrabold tracking-tight leading-tight">
              {slide.headline}
            </h1>
            <p className="text-base md:text-xl opacity-90">{slide.subtitle}</p>
            <Link
              href={slide.href}
              className="inline-block mt-2 px-8 py-3 bg-white text-gray-900 font-semibold rounded-md hover:bg-white/90 transition-colors text-sm md:text-base"
            >
              {slide.cta}
            </Link>
          </div>

          {/* Decorative emoji */}
          <div className="hidden lg:block absolute right-20 top-1/2 -translate-y-1/2 text-[100px] select-none pointer-events-none">
            {slide.emoji}
          </div>

          {/* Next */}
          <button
            onClick={next}
            className="absolute right-2 md:right-4 z-10 flex h-10 w-10 items-center justify-center rounded-full bg-white/20 hover:bg-white/30 transition-colors text-white"
            aria-label="Slide tjetër"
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
            aria-label={`Slide ${i + 1}`}
          />
        ))}
      </div>
    </section>
  )
}
