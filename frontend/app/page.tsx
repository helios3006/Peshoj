import { Header, Footer } from '@/components/layout'
import {
  HeroSection,
  CategoriesSection,
  HowItWorksSection,
  StatisticsSection,
  TrendingProductsSection,
  PriceDropsSection,
  PopularSearchesSection,
} from '@/components/home'

export default function HomePage() {
  return (
    <div className="flex min-h-screen flex-col">
      <Header />
      <main className="flex-1">
        <HeroSection />
        <CategoriesSection />
        <StatisticsSection />
        <TrendingProductsSection />
        <PriceDropsSection />
        <HowItWorksSection />
        <PopularSearchesSection />
      </main>
      <Footer />
    </div>
  )
}
