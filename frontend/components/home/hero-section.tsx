'use client'

import { useState } from 'react'
import { useRouter } from 'next/navigation'
import { Search, TrendingUp, ShieldCheck, Zap } from 'lucide-react'
import { Input } from '@/components/ui/input'
import { Button } from '@/components/ui/button'

export function HeroSection() {
  const [searchQuery, setSearchQuery] = useState('')
  const router = useRouter()

  const handleSearch = (e: React.FormEvent) => {
    e.preventDefault()
    if (searchQuery.trim()) {
      router.push(`/search?q=${encodeURIComponent(searchQuery.trim())}`)
    }
  }

  return (
    <section className="relative overflow-hidden bg-gradient-to-b from-primary/5 via-background to-background">
      <div className="container mx-auto px-4 py-12 md:py-16">
        <div className="grid lg:grid-cols-2 gap-12 items-center">
          {/* Left: Text & Search */}
          <div className="space-y-8">
            <div className="space-y-4">
              <h1 className="text-4xl md:text-5xl lg:text-6xl font-bold tracking-tight">
                Find the <span className="text-primary">best price</span>
                <br />
                in seconds
              </h1>
              <p className="text-lg md:text-xl text-muted-foreground max-w-lg">
                Compare prices across hundreds of stores. Save money on every
                purchase with real-time price tracking.
              </p>
            </div>

            {/* Search Bar */}
            <form onSubmit={handleSearch} className="relative max-w-xl">
              <div className="relative flex items-center">
                <Search className="absolute left-4 h-5 w-5 text-muted-foreground" />
                <Input
                  type="text"
                  placeholder="Search for any product..."
                  value={searchQuery}
                  onChange={(e) => setSearchQuery(e.target.value)}
                  className="h-14 pl-12 pr-32 text-lg rounded-full border-2 border-muted focus-visible:border-primary shadow-lg"
                />
                <Button
                  type="submit"
                  size="lg"
                  className="absolute right-2 rounded-full px-6"
                >
                  Search
                </Button>
              </div>
            </form>

            {/* Trust Indicators */}
            <div className="flex flex-wrap gap-6 text-sm text-muted-foreground">
              <div className="flex items-center gap-2">
                <ShieldCheck className="h-5 w-5 text-primary" />
                <span>100% Free</span>
              </div>
              <div className="flex items-center gap-2">
                <TrendingUp className="h-5 w-5 text-primary" />
                <span>Real-time prices</span>
              </div>
              <div className="flex items-center gap-2">
                <Zap className="h-5 w-5 text-primary" />
                <span>Instant comparisons</span>
              </div>
            </div>
          </div>

          {/* Right: Illustration */}
          <div className="hidden lg:block relative">
            <div className="relative w-full aspect-square max-w-lg mx-auto">
              {/* Decorative elements */}
              <div className="absolute inset-0 bg-gradient-to-br from-primary/20 to-accent/20 rounded-3xl transform rotate-3" />
              <div className="absolute inset-0 bg-gradient-to-tl from-primary/10 to-transparent rounded-3xl transform -rotate-3" />

              {/* Floating cards */}
              <div className="absolute top-8 left-8 bg-card shadow-xl rounded-2xl p-4 animate-bounce-slow">
                <div className="flex items-center gap-3">
                  <div className="h-12 w-12 rounded-xl bg-primary/10 flex items-center justify-center">
                    <span className="text-2xl">💻</span>
                  </div>
                  <div>
                    <p className="text-xs text-muted-foreground">MacBook Pro</p>
                    <p className="font-bold text-primary">$1,299</p>
                  </div>
                </div>
              </div>

              <div className="absolute bottom-16 right-8 bg-card shadow-xl rounded-2xl p-4 animate-bounce-slow delay-150">
                <div className="flex items-center gap-3">
                  <div className="h-12 w-12 rounded-xl bg-accent/20 flex items-center justify-center">
                    <span className="text-2xl">👟</span>
                  </div>
                  <div>
                    <p className="text-xs text-muted-foreground">
                      Nike Air Max
                    </p>
                    <p className="font-bold text-primary">$89</p>
                  </div>
                </div>
              </div>

              <div className="absolute top-1/2 right-0 transform -translate-y-1/2 bg-card shadow-xl rounded-2xl p-4 animate-bounce-slow delay-300">
                <div className="flex items-center gap-3">
                  <div className="h-12 w-12 rounded-xl bg-green-100 flex items-center justify-center">
                    <span className="text-2xl">🧴</span>
                  </div>
                  <div>
                    <p className="text-xs text-muted-foreground">Face Serum</p>
                    <p className="font-bold text-green-600">-40%</p>
                  </div>
                </div>
              </div>

              {/* Center graphic */}
              <div className="absolute inset-0 flex items-center justify-center">
                <div className="h-48 w-48 rounded-full bg-gradient-to-br from-primary to-primary/50 opacity-20 blur-3xl" />
              </div>
            </div>
          </div>
        </div>
      </div>

      {/* Background decoration */}
      <div className="absolute top-0 right-0 -z-10 h-96 w-96 rounded-full bg-primary/5 blur-3xl" />
      <div className="absolute bottom-0 left-0 -z-10 h-96 w-96 rounded-full bg-accent/5 blur-3xl" />
    </section>
  )
}
