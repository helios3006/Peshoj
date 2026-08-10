import Link from 'next/link'
import Image from 'next/image'

interface LogoProps {
  iconSize?: number
  textClassName?: string
}

export function Logo({ iconSize = 32, textClassName = 'hidden text-xl font-bold sm:inline-block' }: LogoProps) {
  return (
    <Link href="/" className="flex items-center gap-2">
      <Image
        src="/brand/logo-mark.png"
        alt="Peshoj"
        width={iconSize}
        height={iconSize}
        className="shrink-0"
        priority
      />
      <span className={textClassName}>Peshoj</span>
    </Link>
  )
}
