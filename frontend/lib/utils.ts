import { clsx, type ClassValue } from "clsx"
import { twMerge } from "tailwind-merge"
import { isAxiosError } from "axios"

export function cn(...inputs: ClassValue[]) {
  return twMerge(clsx(inputs))
}

export function getErrorMessage(error: unknown, fallback: string): string {
  if (isAxiosError<{ message?: string }>(error)) {
    return error.response?.data?.message ?? fallback
  }
  return fallback
}

export function resolveImageUrl(url: string | null | undefined): string {
  if (!url || url === 'no image found') return ''
  if (url.startsWith('/')) return `${process.env.NEXT_PUBLIC_API_URL}${url}`
  return url
}

export function formatPrice(amount: number | string | null | undefined): string {
  const num = Number(amount)
  if (isNaN(num)) return '—'
  return new Intl.NumberFormat('en-US', { maximumFractionDigits: 0 }).format(Math.round(num))
}
