import Link from 'next/link'

interface BreadcrumbItem {
  label: string
  href?: string
}

interface CategoryBreadcrumbProps {
  items: BreadcrumbItem[]
}

export function CategoryBreadcrumb({ items }: CategoryBreadcrumbProps) {
  return (
    <div className="text-sm text-muted-foreground mb-4">
      {items.map((item, index) => (
        <span key={index}>
          {item.href ? (
            <Link href={item.href} className="hover:text-foreground">
              {item.label}
            </Link>
          ) : (
            <span className="text-foreground">{item.label}</span>
          )}
          {index < items.length - 1 && ' / '}
        </span>
      ))}
    </div>
  )
}
