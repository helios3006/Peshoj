'use client'

import Link from 'next/link'
import { useTranslations } from 'next-intl'
import { ArrowRight } from 'lucide-react'
import { useEffect, useState } from 'react'
import { Skeleton } from '@/components/ui/skeleton'
import { ProductCard } from '@/components/product-card'
import { productsApi } from '@/src/api/client'
import { ProductResource } from '@/src/api/generated'

interface SimilarProductsProps {
  productName: string
  categoryId?: number
  categorySlug?: string
  currentProductId: number
  currentBrand?: string | null
}

export function SimilarProducts({
  productName,
  categoryId,
  categorySlug,
  currentProductId,
  currentBrand,
}: SimilarProductsProps) {
  const [products, setProducts] = useState<ProductResource[] | null>(null)
  const [loading, setLoading] = useState(true)
  const t = useTranslations('product.similar')

  const typeKeyword = (() => {
    const NOISE = [
      /^\d+(?:\.\d+)?(?:GB|TB|MB|GHz|MHz|MP|mAh|W|nm|mm|cm|["″′?])/i,
      /^\d+\/\d+(?:GB|TB)?/i,
      /^\d{3,}$/,
      /^\d+[Xx]$/,
      /^(?:GB|TB|MB|RAM|ROM|SSD|HDD)$/i,
      /^(?:5G|4G|3G|LTE|WiFi|Wi-Fi|NFC|UWB|GPS|HDMI|USB|eSIM|e-SIM|SIM-Free|Dual-SIM)$/i,
      /^(?:OLED|AMOLED|QLED|LCD|IPS|TFT|LTPO|Dynamic|Retina|4K|8K|2K|FHD|UHD|QHD|HD)$/i,
      /^(?:Black|White|Blue|Red|Silver|Gold|Gr[ae]y|Green|Purple|Pink|Yellow|Orange|Brown|Beige|Violet)$/i,
      /^(?:Midnight|Starlight|Titanium|Graphite|Coral|Cream|Phantom|Lavender|Olive|Navy|Cobalt|Teal|Lilac|Icy|Sage|Rose|Deep|Blueblack|Iceblue|Burgundy|Satin|Desert|Sand|Sierra)$/i,
      /^(?:USED|Refurbished|Renewed|Reconditioned)$/i,
      /^(?:celular|laptop|tablet|telefon(?:e|o)?)$/i,
      /^(?:Core|Intel|AMD|Snapdragon|MediaTek|Dimensity|Exynos|Helio|Kirin|Qualcomm|Bionic)$/i,
    ]

    // Variant suffixes that distinguish siblings of the same model line
    const VARIANT = /^(?:Ultra|Pro|Max|Plus|Mini|Lite|Edge|Neo|FE|SE|Go|Air|Note)$/i

    // Known brands — first token is kept as the brand filter, not the search keyword
    const KNOWN_BRANDS = /^(?:Samsung|Apple|Xiaomi|Huawei|OnePlus|Oppo|Vivo|Realme|Nokia|Sony|LG|Motorola|Google|Asus|Lenovo|HP|Dell|Acer|MSI|Toshiba|Panasonic|Philips|Bosch|Siemens|Dyson|Canon|Nikon|Bose|JBL|Logitech)$/i

    const isNoise = (w: string) => NOISE.some(r => r.test(w))

    const core = productName.replace(/\([^)]*\)/g, '').split(/[,;]/)[0]
    let tokens = core.trim().split(/\s+/).filter(w => w.length > 0 && !isNoise(w))

    // Resolve brand: prefer the prop, fall back to detecting it from the product name
    const resolvedBrand = currentBrand ?? (KNOWN_BRANDS.test(tokens[0]) ? tokens[0] : null)

    // Strip the brand token(s) from the keyword — brand alone is too broad
    if (resolvedBrand) {
      const brandWords = resolvedBrand.trim().toLowerCase().split(/\s+/)
      const lower = tokens.map(t => t.toLowerCase())
      if (brandWords.every((b, i) => lower[i] === b)) {
        tokens = tokens.slice(brandWords.length)
      }
    }

    // Drop trailing variant qualifiers so sibling models are also matched
    // e.g. "Galaxy S25 Ultra" → "Galaxy S25" finds S25+, S25 base too
    while (tokens.length > 2 && VARIANT.test(tokens[tokens.length - 1])) {
      tokens = tokens.slice(0, -1)
    }

    return tokens.slice(0, 3).join(' ') || productName.trim()
  })()

  useEffect(() => {
    if (!typeKeyword) return

    let cancelled = false
    // eslint-disable-next-line react-hooks/set-state-in-effect
    setLoading(true)

    productsApi
      .productSearch({
        q: typeKeyword,
        category_id: categoryId ? [String(categoryId)] : undefined,
        per_page: 20,
      })
      .then((res) => {
        if (cancelled) return
        const items = (res.data.products ?? [])
          .filter((p) => p.id !== currentProductId)
          .slice(0, 5)
        setProducts(items)
      })
      .catch(() => { if (!cancelled) setProducts([]) })
      .finally(() => { if (!cancelled) setLoading(false) })

    return () => { cancelled = true }
  }, [typeKeyword, categoryId, currentProductId, currentBrand])

  if (!loading && (!products || products.length === 0)) return null

  const seeAllHref = categorySlug
    ? `/categories/${categorySlug}/products?q=${encodeURIComponent(typeKeyword)}`
    : `/search?q=${encodeURIComponent(typeKeyword)}`

  return (
    <section id="similar-products" className="scroll-mt-32">
      <div className="flex items-center justify-between mb-6">
        <h2 className="text-xl font-semibold">{t('title')}</h2>
        <Link
          href={seeAllHref}
          className="flex items-center gap-1 text-sm text-primary hover:underline"
        >
          {t('seeAllResults')}
          <ArrowRight className="h-4 w-4" />
        </Link>
      </div>

      <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
        {loading
          ? Array.from({ length: 5 }).map((_, i) => (
              <div key={i} className="space-y-3">
                <Skeleton className="aspect-square rounded-2xl w-full" />
                <Skeleton className="h-4 w-3/4" />
                <Skeleton className="h-6 w-1/2" />
              </div>
            ))
          : products!.map((product) => (
              <ProductCard key={product.id} {...product} />
            ))}
      </div>
    </section>
  )
}
