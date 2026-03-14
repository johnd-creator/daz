import axios from 'axios'
import { ref } from 'vue'

export interface ReportFilters {
    start_date: string
    end_date: string
    stack_id?: number
    parameter_code?: string
    aggregation?: 'raw' | '5min' | 'hourly' | 'daily'
}

export interface DailyReportData {
    summary: {
        date: string
        total_readings: number
        compliant_readings: number
        violation_count: number
        compliance_percentage: number
        cerobongs_count: number
    }
    data: Array<{
        cerobong: {
            id: number
            code: string
            name: string
            stack_id: number
        }
        parameters: Array<{
            parameter_code: string
            parameter_name: string
            unit: string
            average: number
            min: number
            max: number
            count: number
            threshold: {
                warning?: number
                critical?: number
                maintenance?: number
            }
            has_violation: boolean
            compliance_status: string
        }>
    }>
    violations: Array<{
        timestamp: string
        cerobong: string
        parameter: string
        value: number
        threshold: number
        deviation: number
    }>
}

export interface MonthlyReportData {
    summary: {
        month: number
        year: number
        total_parameters: number
        total_violation_days: number
    }
    monthly_stats: Array<{
        cerobong: string
        parameter: string
        parameter_code: string
        unit: string
        monthly_average: number
        monthly_max: number
        monthly_min: number
        threshold: {
            warning?: number
            critical?: number
            maintenance?: number
        }
        violation_days: number
        compliance_percentage: number
    }>
    daily_trends: Array<{
        date: string
        cerobong: string
        parameter: string
        average: number
        max: number
        min: number
    }>
}

export interface ViolationData {
    summary: {
        start_date: string
        end_date: string
        total_violations: number
        filter_stack_id?: number
        filter_parameter_code?: string
    }
    violations: Array<{
        timestamp: string
        cerobong: {
            id?: number
            code?: string
            name: string
            stack_id: number
        }
        parameter: {
            code: string
            name: string
            unit: string
        }
        value: number
        threshold: number
        deviation: number
        severity: 'warning' | 'critical'
    }>
}

export function useReports() {
    const loading = ref(false)
    const error = ref<string | null>(null)

    const fetchDailyReport = async (date: string, stackId?: number): Promise<DailyReportData> => {
        loading.value = true
        error.value = null

        try {
            const params = new URLSearchParams()
            params.append('date', date)
            if (stackId) params.append('stack_id', String(stackId))

            const response = await axios.get(`/api/v1/reports/daily?${params}`)
            return response.data
        } catch (err: any) {
            error.value = err.response?.data?.message || 'Failed to fetch daily report'
            throw err
        } finally {
            loading.value = false
        }
    }

    const fetchMonthlyReport = async (month: number, year: number, stackId?: number): Promise<MonthlyReportData> => {
        loading.value = true
        error.value = null

        try {
            const params = new URLSearchParams()
            params.append('month', String(month))
            params.append('year', String(year))
            if (stackId) params.append('stack_id', String(stackId))

            const response = await axios.get(`/api/v1/reports/monthly?${params}`)
            return response.data
        } catch (err: any) {
            error.value = err.response?.data?.message || 'Failed to fetch monthly report'
            throw err
        } finally {
            loading.value = false
        }
    }

    const fetchViolations = async (filters: ReportFilters): Promise<ViolationData> => {
        loading.value = true
        error.value = null

        try {
            const params = new URLSearchParams()
            params.append('start_date', filters.start_date)
            params.append('end_date', filters.end_date)
            if (filters.stack_id) params.append('stack_id', String(filters.stack_id))
            if (filters.parameter_code) params.append('parameter_code', filters.parameter_code)

            const response = await axios.get(`/api/v1/reports/violations?${params}`)
            return response.data
        } catch (err: any) {
            error.value = err.response?.data?.message || 'Failed to fetch violations'
            throw err
        } finally {
            loading.value = false
        }
    }

    const exportCsv = async (filters: ReportFilters): Promise<void> => {
        loading.value = true
        error.value = null

        try {
            const params = new URLSearchParams()
            params.append('start_date', filters.start_date)
            params.append('end_date', filters.end_date)
            if (filters.stack_id) params.append('stack_id', String(filters.stack_id))
            if (filters.parameter_code) params.append('parameter_code', filters.parameter_code)
            if (filters.aggregation) params.append('aggregation', filters.aggregation)

            const response = await axios.get(`/api/v1/reports/export/csv?${params}`, {
                responseType: 'blob',
            })

            // Create download link
            const url = window.URL.createObjectURL(new Blob([response.data]))
            const link = document.createElement('a')
            link.href = url
            link.setAttribute('download', `report_${filters.start_date}_to_${filters.end_date}.csv`)
            document.body.appendChild(link)
            link.click()
            link.remove()
            window.URL.revokeObjectURL(url)
        } catch (err: any) {
            error.value = err.response?.data?.message || 'Failed to export CSV'
            throw err
        } finally {
            loading.value = false
        }
    }

    const exportExcel = async (filters: ReportFilters): Promise<void> => {
        loading.value = true
        error.value = null

        try {
            const params = new URLSearchParams()
            params.append('start_date', filters.start_date)
            params.append('end_date', filters.end_date)
            if (filters.stack_id) params.append('stack_id', String(filters.stack_id))
            if (filters.parameter_code) params.append('parameter_code', filters.parameter_code)
            if (filters.aggregation) params.append('aggregation', filters.aggregation)

            const response = await axios.get(`/api/v1/reports/export/excel?${params}`, {
                responseType: 'blob',
            })

            // Create download link
            const url = window.URL.createObjectURL(new Blob([response.data]))
            const link = document.createElement('a')
            link.href = url
            link.setAttribute('download', `report_${filters.start_date}_to_${filters.end_date}.xlsx`)
            document.body.appendChild(link)
            link.click()
            link.remove()
            window.URL.revokeObjectURL(url)
        } catch (err: any) {
            error.value = err.response?.data?.message || 'Failed to export Excel'
            throw err
        } finally {
            loading.value = false
        }
    }

    return {
        loading,
        error,
        fetchDailyReport,
        fetchMonthlyReport,
        fetchViolations,
        exportCsv,
        exportExcel,
    }
}
