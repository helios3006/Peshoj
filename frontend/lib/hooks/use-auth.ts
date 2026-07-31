import axios from 'axios'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { authApi } from '@/src/api/client'
import type {
  ForgotPasswordRequest,
  LoginRequest,
  RegisterRequest,
  ResetPasswordRequest,
  UpdateEmailRequest,
  UpdatePasswordRequest,
  UpdatePhoneRequest,
  UserResource,
} from '@/src/api/generated'

// Query keys
const authKeys = {
  user: ['user'] as const,
}

// Hook to get current user
export function useUser() {
  return useQuery({
    queryKey: authKeys.user,
    queryFn: async () => {
      try {
        const response = await authApi.authUser()
        return response.data.data as UserResource
      } catch (error) {
        // Session expired — treat as logged out instead of retaining stale data
        if (axios.isAxiosError(error) && error.response?.status === 401) {
          return null
        }
        throw error
      }
    },
    retry: false,
    staleTime: 5 * 60 * 1000, // 5 minutes
  })
}

// Hook to login
export function useLogin() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: async (credentials: LoginRequest) => {
      const response = await authApi.authLogin({ login_request: credentials })
      return response.data
    },
    onSuccess: (data) => {
      queryClient.setQueryData(authKeys.user, data.user)
    },
  })
}

// Hook to register
export function useRegister() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: async (credentials: RegisterRequest) => {
      const response = await authApi.authRegister({
        register_request: credentials,
      })
      return response.data
    },
    onSuccess: (data) => {
      queryClient.setQueryData(authKeys.user, data.user)
    },
  })
}

// Hook to request a password reset link
export function useForgotPassword() {
  return useMutation({
    mutationFn: async (data: ForgotPasswordRequest) => {
      const response = await authApi.authForgotPassword({ forgot_password_request: data })
      return response.data
    },
  })
}

// Hook to reset password using a token from the reset email
export function useResetPassword() {
  return useMutation({
    mutationFn: async (data: ResetPasswordRequest) => {
      const response = await authApi.authResetPassword({ reset_password_request: data })
      return response.data
    },
  })
}

// Hook to update phone number
export function useUpdatePhone() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: async (data: UpdatePhoneRequest) => {
      const response = await authApi.authUpdatePhone({ update_phone_request: data })
      return response.data.data as UserResource
    },
    onSuccess: (user) => {
      queryClient.setQueryData(authKeys.user, user)
    },
  })
}

// Hook to update email
export function useUpdateEmail() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: async (data: UpdateEmailRequest) => {
      const response = await authApi.authUpdateEmail({ update_email_request: data })
      return response.data.data as UserResource
    },
    onSuccess: (user) => {
      queryClient.setQueryData(authKeys.user, user)
    },
  })
}

// Hook to update password
export function useUpdatePassword() {
  return useMutation({
    mutationFn: async (data: UpdatePasswordRequest) => {
      const response = await authApi.authUpdatePassword({ update_password_request: data })
      return response.data
    },
  })
}

// Hook to logout
export function useLogout() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: async () => {
      const response = await authApi.authLogout()
      return response.data
    },
    onSuccess: () => {
      queryClient.setQueryData(authKeys.user, null)
      //   queryClient.invalidateQueries({ queryKey: authKeys.user })
    },
  })
}
