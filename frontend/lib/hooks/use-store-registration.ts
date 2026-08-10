import { useMutation } from '@tanstack/react-query'
import { storeRegistrationApi } from '@/src/api/client'
import type { StoreRegistrationRequest } from '@/src/api/generated'

export function useCreateStoreRegistration() {
  return useMutation({
    mutationFn: (data: StoreRegistrationRequest) =>
      storeRegistrationApi.storeRegistrationStore({ store_registration_request: data }),
  })
}
