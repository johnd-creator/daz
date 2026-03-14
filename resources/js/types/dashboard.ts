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
  value_raw: number;
  value_final: number;
  waktu: string;
}