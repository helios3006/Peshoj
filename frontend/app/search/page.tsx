import { SearchResultsView } from '@/components/search/search-results-view'
import { Metadata } from 'next'

export const metadata: Metadata = {
  title: 'Search Products',
  description: 'Search and compare prices across hundreds of stores',
}

export default function SearchPage() {
  return <SearchResultsView />
}
