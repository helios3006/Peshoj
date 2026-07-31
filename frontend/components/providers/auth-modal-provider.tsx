'use client'

import { createContext, useContext, useState, type ReactNode } from 'react'
import { LoginModal } from '@/components/auth/login-modal'

interface AuthModalContextValue {
  isOpen: boolean
  open: () => void
  close: () => void
}

const AuthModalContext = createContext<AuthModalContextValue | null>(null)

export function useAuthModal() {
  const ctx = useContext(AuthModalContext)
  if (!ctx) {
    throw new Error('useAuthModal must be used within an AuthModalProvider')
  }
  return ctx
}

export function AuthModalProvider({ children }: { children: ReactNode }) {
  const [isOpen, setIsOpen] = useState(false)

  return (
    <AuthModalContext.Provider
      value={{
        isOpen,
        open: () => setIsOpen(true),
        close: () => setIsOpen(false),
      }}
    >
      {children}
      <LoginModal open={isOpen} onOpenChange={setIsOpen} />
    </AuthModalContext.Provider>
  )
}
