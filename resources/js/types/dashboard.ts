export interface DashboardSummary {
    total_cerobongs: number;
    active_cerobongs: number;
    maintenance_cerobongs: number;
    broken_cerobongs: number;
    total_parameters: number;
    alerts: Alert[];
    latest_readings: Record<string, Record<string, SensorReading | null>>;
    cerobongs: Record<string, CerobongInfo>;
}

export interface DashboardMetadata {
    total_cerobongs: number;
    total_parameters: number;
    cerobongs: Record<string, CerobongInfo>;
}

export interface DashboardLiveData {
    active_cerobongs: number;
    maintenance_cerobongs: number;
    broken_cerobongs: number;
    alerts: Alert[];
    latest_readings: Record<string, Record<string, SensorReading | null>>;
    sensor_status_by_cerobong: Record<string, SensorConnectionInfo>;
    collector_diagnostics_by_cerobong: Record<string, CollectorDiagnostics>;
    last_updated: string;
    meta: DashboardLiveMeta;
}

export interface DashboardLiveMeta {
    data_status: 'ok' | 'degraded';
    error_code?: 'qdb_unavailable' | 'pipeline_unavailable';
    last_successful_at?: string | null;
}

export type SensorConnectionStatus = 'connected' | 'disconnected' | 'unknown';

export interface SensorConnectionInfo {
    sensor_status: SensorConnectionStatus;
    last_sensor_reading_at: string | null;
    sensor_stale_seconds: number | null;
    transformation_status?: 'ok' | 'failed' | 'unknown';
}

export interface CollectorDiagnostics {
    has_recent_instability: boolean;
    unstable_parameters: CollectorDiagnosticParameter[];
}

export interface CollectorDiagnosticParameter {
    parameter_code: string;
    latest_status: 'ok' | 'failed' | 'unknown';
    stability: 'recovering' | 'failing' | 'unstable';
    recent_failed_count: number;
    recent_ok_count: number;
    latest_event_at: string | null;
    latest_ok_at: string | null;
    latest_failed_at: string | null;
}

export type DashboardPriorityLevel = 'critical' | 'warning' | 'normal';
export type DashboardCardVariant = 'compact' | 'expanded';
export type DashboardSurfaceVariant = 'instrument' | 'hero' | 'panel';
export type DashboardMetricVariant = 'default' | 'top-metric';

export interface Alert {
    cerobong: string;
    message: string;
    type: 'maintenance' | 'warning' | 'error';
}

export interface SensorReading {
    value: number;
    waktu: string;
}

export interface ParameterData {
    code: string;
    name: string;
    value: number;
    unit: string;
    threshold: number;
    waktu: string;
    status: 'normal' | 'warning' | 'exceeded';
}

export interface CerobongStatus {
    code: string;
    name: string;
    stack_id: string;
    status: 'active' | 'maintenance' | 'broken';
    send_to_klhk: boolean;
    is_under_maintenance: boolean;
    collector_diagnostics: CollectorDiagnostics;
    parameters: ParameterStatus[];
}

export interface ParameterStatus {
    code: string;
    name: string;
    status: string;
    threshold: number;
    unit: string;
    latest_value: number | null;
    latest_waktu: string | null;
    is_exceeded: boolean;
}

export interface DashboardRealtime {
    cerobongs: CerobongStatus[];
    system_health: SystemHealth;
}

export interface SystemHealth {
    database_pgsql: string;
    database_mariadb: string;
    redis: string;
    last_data_update: string | null;
}

export const PARAMETER_COLORS: Record<string, string> = {
    SO2: '#FF6B6B',
    NOx: '#4ECDC4',
    O2: '#45B7D1',
    PM: '#FFA07A',
    Hg: '#98D8C8',
    CO2: '#F7DC6F',
    Laju_alir: '#BB8FCE',
    NO: '#FF69B4',
    NO2: '#FF7F50',
    CO: '#708090',
    Flow: '#00CED1',
    Temp: '#A0522D',
    Humidity: '#ADD8E6',
    Pressure: '#4B0082',
};

export const DASHBOARD_PARAMETER_ORDER = [
    'SO2',
    'NOx',
    'NO',
    'NO2',
    'CO',
    'CO2',
    'O2',
    'PM',
    'Hg',
    'Flow',
    'Laju_alir',
    'Temp',
    'Humidity',
    'Pressure',
] as const;

export interface RawDashboardSummary {
    cerobongs: CerobongInfo[];
    readings: Record<string, Record<string, RawParameterValue | null>>;
}

export interface CerobongInfo {
    code: string;
    name: string;
    status: string;
    stack_id: string;
    parameters: ParameterInfo[];
}

export interface ParameterInfo {
    code: string;
    name: string;
    threshold: number;
    unit: string;
}

export interface SparklineData {
    values: number[];
    timestamps: string[];
}

export interface RawParameterValue {
    value_raw: number | null;
    value_normalisasi?: number | null;
    value_correction?: number | null;
    value_final: number | null;
    transformation_status?: 'ok' | 'failed';
    waktu: string;
}
