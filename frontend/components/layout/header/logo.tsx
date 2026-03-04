import Link from 'next/link'

export function Logo() {
  return (
    <Link href="/" className="flex items-center gap-2">
      <div className="flex h-8 w-8 items-center justify-center rounded-lg bg-primary">
        <span className="text-lg font-bold text-primary-foreground">P</span>
      </div>
      <span className="hidden text-xl font-bold sm:inline-block">
        PriceFind
      </span>
    </Link>
  )
}
