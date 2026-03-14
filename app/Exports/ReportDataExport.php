<?php

namespace App\Exports;

use App\Models\Cerobong;
use App\Models\Parameter;
use App\Models\SensorData;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;

class ReportDataExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping, WithTitle
{
    use Exportable;

    private array $filters;

    public function __construct(array $filters)
    {
        $this->filters = $filters;
    }

    public function query()
    {
        $startDate = $this->filters['start_date'];
        $endDate = $this->filters['end_date'];
        $stackId = $this->filters['stack_id'] ?? null;
        $parameterCode = $this->filters['parameter_code'] ?? null;
        $aggregation = $this->filters['aggregation'] ?? 'raw';

        // Based on aggregation level, query from different tables
        if ($aggregation === 'daily') {
            $query = SensorData::query()
                ->select(
                    'stack_id',
                    'parameter_code',
                    DB::raw('DATE(waktu) as waktu'),
                    DB::raw('AVG(avg_value) as value_final'),
                    DB::raw('MAX(max_value) as max_value'),
                    DB::raw('MIN(min_value) as min_value'),
                    DB::raw('SUM(count) as count')
                )
                ->whereBetween('waktu', [$startDate, $endDate])
                ->groupBy('stack_id', 'parameter_code', DB::raw('DATE(waktu)'))
                ->orderBy('waktu');
        } elseif ($aggregation === 'hourly') {
            $query = SensorData::query()
                ->select(
                    'stack_id',
                    'parameter_code',
                    DB::raw("DATE_FORMAT(waktu, '%Y-%m-%d %H:00:00') as waktu"),
                    DB::raw('AVG(avg_value) as value_final'),
                    DB::raw('MAX(max_value) as max_value'),
                    DB::raw('MIN(min_value) as min_value'),
                    DB::raw('SUM(count) as count')
                )
                ->whereBetween('waktu', [$startDate, $endDate])
                ->groupBy('stack_id', 'parameter_code', DB::raw("DATE_FORMAT(waktu, '%Y-%m-%d %H:00:00')"))
                ->orderBy('waktu');
        } elseif ($aggregation === '5min') {
            $query = SensorData::query()
                ->select(
                    'stack_id',
                    'parameter_code',
                    'waktu',
                    DB::raw('avg_value as value_final')
                )
                ->whereBetween('waktu', [$startDate, $endDate])
                ->orderBy('waktu');
        } else {
            // Raw data from data_realtime
            $query = DB::connection('pgsql_qdb')
                ->table('data_realtime')
                ->select(
                    'stack_id',
                    'parameter_code',
                    'waktu',
                    'value_final'
                )
                ->whereBetween('waktu', [$startDate, $endDate])
                ->where('transformation_status', 'ok')
                ->whereNotNull('value_final')
                ->orderBy('waktu');
        }

        // Apply filters
        if ($stackId) {
            $query->where('stack_id', $stackId);
        }

        if ($parameterCode) {
            $query->where('parameter_code', $parameterCode);
        }

        return $query;
    }

    public function headings(): array
    {
        $aggregation = $this->filters['aggregation'] ?? 'raw';

        if ($aggregation === 'daily' || $aggregation === 'hourly') {
            return [
                'Stack ID',
                'Cerobong Name',
                'Parameter Code',
                'Parameter Name',
                'Unit',
                'Timestamp',
                'Average Value',
                'Max Value',
                'Min Value',
                'Count',
            ];
        }

        return [
            'Stack ID',
            'Cerobong Name',
            'Parameter Code',
            'Parameter Name',
            'Unit',
            'Timestamp',
            'Value',
        ];
    }

    public function map($row): array
    {
        $aggregation = $this->filters['aggregation'] ?? 'raw';

        // Get cerobong info
        $cerobong = Cerobong::where('stack_id', $row->stack_id)->first();
        $cerobongName = $cerobong ? $cerobong->name : 'Unknown';

        // Get parameter info
        $parameter = Parameter::where('code', $row->parameter_code)->first();
        $parameterName = $parameter ? $parameter->name : 'Unknown';
        $unit = $parameter ? $parameter->unit : '';

        if ($aggregation === 'daily' || $aggregation === 'hourly') {
            return [
                $row->stack_id,
                $cerobongName,
                $row->parameter_code,
                $parameterName,
                $unit,
                $row->waktu,
                round($row->value_final, 2),
                round($row->max_value, 2),
                round($row->min_value, 2),
                $row->count,
            ];
        }

        return [
            $row->stack_id,
            $cerobongName,
            $row->parameter_code,
            $parameterName,
            $unit,
            $row->waktu,
            round($row->value_final, 2),
        ];
    }

    public function title(): string
    {
        return 'Sensor Data Report';
    }
}
