import axios from 'axios'
import { ref } from 'vue'

export interface Cerobong {
    id: number
    code: string
    name: string
    stack_id: number
    description: string | null
    status: 'active' | 'maintenance' | 'broken'
    send_to_klhk: boolean
    maintenance_from: string | null
    maintenance_to: string | null
    is_under_maintenance: boolean
    created_at: string
    updated_at: string
}

export interface ParameterThreshold {
    id: number
    parameter_code: string
    parameter_name: string
    unit: string
    thresholds: {
        warning: number | null
        critical: number | null
        maintenance: number | null
    }
}

export interface CerobongFormData {
    code?: string
    name?: string
    stack_id?: number
    description?: string
    status?: 'active' | 'maintenance' | 'broken'
    maintenance_from?: string
    maintenance_to?: string
    send_to_klhk?: boolean
}

export interface ThresholdData {
    parameter_code: string
    warning?: number | null
    critical?: number | null
    maintenance?: number | null
}

type ValidationErrors = Record<string, string[]>

export function useSettings() {
    const loading = ref(false)
    const error = ref<string | null>(null)
    const validationErrors = ref<ValidationErrors>({})

    const normalizeError = (err: any, fallbackMessage: string) => {
        const responseData = err.response?.data
        const errors = (responseData?.errors ?? {}) as ValidationErrors
        const firstMessage = Object.values(errors).flat()[0]

        return {
            message: firstMessage || responseData?.message || fallbackMessage,
            errors,
        }
    }

    // Cerobong Management
    const cerobongs = ref<Cerobong[]>([])

    const fetchCerobongs = async (filters?: { status?: string; send_to_klhk?: boolean }) => {
        loading.value = true
        error.value = null

        try {
            const params = new URLSearchParams()
            if (filters?.status) params.append('status', filters.status)
            if (filters?.send_to_klhk !== undefined) params.append('send_to_klhk', String(filters.send_to_klhk))

            const response = await axios.get(`/api/v1/cerobongs${params.toString() ? `?${params}` : ''}`)
            cerobongs.value = response.data.data
            return response.data.data
        } catch (err: any) {
            error.value = normalizeError(err, 'Failed to fetch cerobongs').message
            throw err
        } finally {
            loading.value = false
        }
    }

    const getCerobong = async (id: number) => {
        loading.value = true
        error.value = null

        try {
            const response = await axios.get(`/api/v1/cerobongs/${id}`)
            return response.data.data
        } catch (err: any) {
            error.value = normalizeError(err, 'Failed to fetch cerobong').message
            throw err
        } finally {
            loading.value = false
        }
    }

    const createCerobong = async (data: CerobongFormData) => {
        loading.value = true
        error.value = null

        try {
            const response = await axios.post('/api/v1/cerobongs', data)
            await fetchCerobongs() // Refresh list
            return response.data.data
        } catch (err: any) {
            const normalized = normalizeError(err, 'Failed to create cerobong')
            error.value = normalized.message
            validationErrors.value = normalized.errors
            throw err
        } finally {
            loading.value = false
        }
    }

    const updateCerobong = async (id: number, data: CerobongFormData) => {
        loading.value = true
        error.value = null

        try {
            const response = await axios.put(`/api/v1/cerobongs/${id}`, data)
            await fetchCerobongs() // Refresh list
            return response.data.data
        } catch (err: any) {
            const normalized = normalizeError(err, 'Failed to update cerobong')
            error.value = normalized.message
            validationErrors.value = normalized.errors
            throw err
        } finally {
            loading.value = false
        }
    }

    const deleteCerobong = async (id: number) => {
        loading.value = true
        error.value = null

        try {
            await axios.delete(`/api/v1/cerobongs/${id}`)
            await fetchCerobongs() // Refresh list
        } catch (err: any) {
            error.value = normalizeError(err, 'Failed to delete cerobong').message
            throw err
        } finally {
            loading.value = false
        }
    }

    const updateCerobongStatus = async (id: number, status: 'active' | 'maintenance' | 'broken') => {
        loading.value = true
        error.value = null

        try {
            const response = await axios.patch(`/api/v1/cerobongs/${id}/status`, { status })
            await fetchCerobongs() // Refresh list
            return response.data.data
        } catch (err: any) {
            const normalized = normalizeError(err, 'Failed to update cerobong status')
            error.value = normalized.message
            validationErrors.value = normalized.errors
            throw err
        } finally {
            loading.value = false
        }
    }

    const toggleMaintenance = async (id: number, maintenanceFrom?: string, maintenanceTo?: string) => {
        loading.value = true
        error.value = null

        try {
            const response = await axios.patch(`/api/v1/cerobongs/${id}/toggle-maintenance`, {
                maintenance_from: maintenanceFrom,
                maintenance_to: maintenanceTo,
            })
            await fetchCerobongs() // Refresh list
            return response.data.data
        } catch (err: any) {
            const normalized = normalizeError(err, 'Failed to toggle maintenance')
            error.value = normalized.message
            validationErrors.value = normalized.errors
            throw err
        } finally {
            loading.value = false
        }
    }

    const toggleKlhk = async (id: number, sendToKlhk: boolean) => {
        loading.value = true
        error.value = null

        try {
            const response = await axios.patch(`/api/v1/cerobongs/${id}/toggle-klhk`, {
                send_to_klhk: sendToKlhk,
            })
            await fetchCerobongs() // Refresh list
            return response.data.data
        } catch (err: any) {
            const normalized = normalizeError(err, 'Failed to toggle KLHK export')
            error.value = normalized.message
            validationErrors.value = normalized.errors
            throw err
        } finally {
            loading.value = false
        }
    }

    // Threshold Management
    const parameters = ref<ParameterThreshold[]>([])

    const fetchThresholds = async (filters?: { cerobong_id?: number; status?: string }) => {
        loading.value = true
        error.value = null
        validationErrors.value = {}

        try {
            const params = new URLSearchParams()
            if (filters?.cerobong_id) params.append('cerobong_id', String(filters.cerobong_id))
            if (filters?.status) params.append('status', filters.status)

            const response = await axios.get(`/api/v1/thresholds${params.toString() ? `?${params}` : ''}`)
            parameters.value = response.data.data
            return response.data.data
        } catch (err: any) {
            error.value = normalizeError(err, 'Failed to fetch thresholds').message
            throw err
        } finally {
            loading.value = false
        }
    }

    const getThreshold = async (parameterCode: string) => {
        loading.value = true
        error.value = null
        validationErrors.value = {}

        try {
            const response = await axios.get(`/api/v1/thresholds/${parameterCode}`)
            return response.data.data
        } catch (err: any) {
            error.value = normalizeError(err, 'Failed to fetch threshold').message
            throw err
        } finally {
            loading.value = false
        }
    }

    const updateThreshold = async (parameterCode: string, data: Omit<ThresholdData, 'parameter_code'>) => {
        loading.value = true
        error.value = null
        validationErrors.value = {}

        try {
            const response = await axios.put(`/api/v1/thresholds/${parameterCode}`, data)
            await fetchThresholds() // Refresh list
            return response.data.data
        } catch (err: any) {
            const normalized = normalizeError(err, 'Failed to update threshold')
            error.value = normalized.message
            validationErrors.value = normalized.errors
            throw err
        } finally {
            loading.value = false
        }
    }

    const batchUpdateThresholds = async (thresholds: ThresholdData[]) => {
        loading.value = true
        error.value = null
        validationErrors.value = {}

        try {
            const response = await axios.post('/api/v1/thresholds/batch', { thresholds })
            await fetchThresholds() // Refresh list
            return response.data
        } catch (err: any) {
            const normalized = normalizeError(err, 'Failed to batch update thresholds')
            error.value = normalized.message
            validationErrors.value = normalized.errors
            throw err
        } finally {
            loading.value = false
        }
    }

    return {
        loading,
        error,
        validationErrors,
        cerobongs,
        parameters,
        fetchCerobongs,
        getCerobong,
        createCerobong,
        updateCerobong,
        deleteCerobong,
        updateCerobongStatus,
        toggleMaintenance,
        toggleKlhk,
        fetchThresholds,
        getThreshold,
        updateThreshold,
        batchUpdateThresholds,
    }
}
