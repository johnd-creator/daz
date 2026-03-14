export type TrendingResolution = 'raw' | '5min' | '1hour' | '1day';
export type TrendingDataSource = 'qdb_raw_formula' | 'sensor_data';

export interface TrendingOptionParameter {
    code: string;
    name: string;
    unit: string;
    color: string;
    threshold: number | null;
}

export interface TrendingOptionCerobong {
    id: number;
    code: string;
    name: string;
    stack_id: string;
    status: string;
    parameters: TrendingOptionParameter[];
}

export interface TrendingOptionsResponse {
    data: {
        cerobongs: TrendingOptionCerobong[];
        default_stack_id: string | null;
    };
}

export interface TrendingDataRequest {
    stack_id: string;
    parameters: string[];
    from: string;
    to: string;
    resolution?: TrendingResolution;
    cache?: boolean;
}

export interface TrendPoint {
    timestamp: string;
    value: number;
}

export interface TrendSeries {
    parameter_code: string;
    name: string;
    unit: string;
    color: string;
    threshold: number | null;
    points: TrendPoint[];
}

export interface TrendingMeta {
    stack_id: string;
    parameters: string[];
    from: string;
    to: string;
    resolution: TrendingResolution;
    total_points: number;
    data_mode: 'adjusted';
    data_source: TrendingDataSource;
    execution_time_ms: number;
}

export interface TrendingDataResponse {
    data: TrendSeries[];
    meta: TrendingMeta;
}

export interface TrendingStatisticsRequest {
    stack_id: string;
    parameters: string[];
    from: string;
    to: string;
    resolution?: TrendingResolution;
}

export interface TrendingStatisticsResponse {
    data: {
        [parameterCode: string]: ParameterStatistics;
    };
    meta: {
        stack_id: string;
        parameters: string[];
        from: string;
        to: string;
        resolution: TrendingResolution;
        data_mode: 'adjusted';
        data_source: TrendingDataSource;
        execution_time_ms: number;
    };
}

export interface ParameterStatistics {
    count: number;
    avg: number | null;
    min: number | null;
    max: number | null;
    stddev: number | null;
    percentile: {
        p25: number | null;
        p50: number | null;
        p75: number | null;
        p90: number | null;
        p95: number | null;
    };
}

export interface TrendingCompareRequest {
    stack_id: string;
    parameters: string[];
    period1_start: string;
    period1_end: string;
    period2_start: string;
    period2_end: string;
    resolution?: TrendingResolution;
}

export interface TrendingCompareResponse {
    data: {
        [parameterCode: string]: PeriodComparison;
    };
    meta: {
        stack_id: string;
        parameters: string[];
        period1: {
            from: string;
            to: string;
        };
        period2: {
            from: string;
            to: string;
        };
        resolution: TrendingResolution;
        data_mode: 'adjusted';
        data_source: TrendingDataSource;
        execution_time_ms: number;
    };
}

export interface PeriodComparison {
    period1: PeriodStats;
    period2: PeriodStats;
    difference: {
        avg: number;
        min: number;
        max: number;
        percentage: string;
    };
}

export interface PeriodStats {
    avg: number;
    min: number;
    max: number;
    count: number;
}

export type Parameter = TrendingOptionParameter;
