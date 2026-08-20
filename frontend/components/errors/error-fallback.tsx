'use client'

import { useTranslations } from 'next-intl'

export function ErrorFallback({ error, resetErrorBoundary }: { error: unknown; resetErrorBoundary: () => void }) {
  const t = useTranslations('errors')

  return (
    <div className="p-6 my-4 border-2 border-dashed border-red-200 rounded-2xl bg-red-50 text-center">
      <h3 className="text-lg font-semibold text-red-800">
        {t('somethingWentWrong')}
      </h3>
      <p className="text-sm text-red-600 mb-4">{error instanceof Error ? error.message : t('unexpected')}</p>
      <button
        onClick={resetErrorBoundary}
        className="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors"
      >
        {t('tryAgain')}
      </button>
    </div>
  )
}
