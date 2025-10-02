import apiClient from '@/services/api'
export interface ProfileData {
  fullName: string
  name: string
  email: string
  division: string
}

export const userProfileApi = {
  getProfile: async () => {
    const response = await apiClient.get('/dms/me')
    return response.data.user
  },

  updateProfile: async (data: Partial<ProfileData>) => {
    const response = await apiClient.put('/dms/profile', data)
    return response.data
  },

  updatePassword: async (data: {
    currentPassword: string
    password: string
    password_confirmation: string
  }) => {
    const response = await apiClient.put('/dms/change-password', data)
    return response.data
  }
}
