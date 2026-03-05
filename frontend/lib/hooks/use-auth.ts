import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { authApi } from '@/src/api/client'
import type {
  LoginRequest,
  RegisterRequest,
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
      const response = await authApi.authUser()
      return response.data.data as UserResource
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
