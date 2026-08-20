import type { Metadata } from 'next'
import { Geist, Geist_Mono } from 'next/font/google'
import './globals.css'
import { QueryProvider } from '@/components/providers/query-provider'
import { ThemeProvider } from '@/components/providers/theme-provider'
import { AuthModalProvider } from '@/components/providers/auth-modal-provider'
import { Header, Footer } from '@/components/layout'
import { FloatingWidget } from '@/components/my-products/floating-widget'
import {
  dehydrate,
  HydrationBoundary,
  QueryClient,
} from '@tanstack/react-query'
import { NextIntlClientProvider } from 'next-intl'
import { getLocale } from 'next-intl/server'
import { categoriesQueryOptions } from '@/lib/hooks/use-categories'

const geistSans = Geist({
  variable: '--font-geist-sans',
  subsets: ['latin'],
})

const geistMono = Geist_Mono({
  variable: '--font-geist-mono',
  subsets: ['latin'],
})

export const metadata: Metadata = {
  title: 'Price Comparison',
  description: 'Compare prices across different platforms',
}

export const dynamic = 'force-dynamic'

export default async function RootLayout({
  children,
}: Readonly<{
  children: React.ReactNode
}>) {
  const locale = await getLocale()

  // Prefetch categories once for the entire app (used by header + pages)
  const queryClient = new QueryClient({
    defaultOptions: {
      queries: {
        staleTime: 10 * 60 * 1000, // 10 minutes
        refetchOnMount: false,
        refetchOnWindowFocus: false,
      },
    },
  })

  await queryClient.prefetchQuery(categoriesQueryOptions())

  return (
    <html lang={locale} suppressHydrationWarning>
      <body
        className={`${geistSans.variable} ${geistMono.variable} antialiased`}
      >
        <NextIntlClientProvider>
          <ThemeProvider
            attribute="class"
            defaultTheme="system"
            enableSystem
            disableTransitionOnChange
          >
            <QueryProvider>
              <AuthModalProvider>
                <HydrationBoundary state={dehydrate(queryClient)}>
                  <Header />
                </HydrationBoundary>
                <main className="flex-1">{children}</main>
                <Footer />
                <FloatingWidget />
              </AuthModalProvider>
            </QueryProvider>
          </ThemeProvider>
        </NextIntlClientProvider>
      </body>
    </html>
  )
}
