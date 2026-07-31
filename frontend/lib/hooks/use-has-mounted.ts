import { useSyncExternalStore } from 'react'

const emptySubscribe = () => () => {}

/**
 * Returns false on the server and on the client's first paint, then true
 * after hydration. Gate any UI derived from client-only/user-specific query
 * state (auth, watchlist, price alerts) behind this so SSR and the initial
 * client render always agree — the personalized state swaps in after
 * hydration instead of causing a mismatch.
 */
export function useHasMounted(): boolean {
  return useSyncExternalStore(
    emptySubscribe,
    () => true,
    () => false,
  )
}
