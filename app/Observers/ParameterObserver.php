<?php

namespace App\Observers;

use App\Models\Parameter;
use App\Models\ParameterFormulaHistory;
use App\Services\TrendingService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Request;

/**
 * Parameter Observer
 *
 * KONSEP: Automatic audit trail untuk perubahan formula parameter.
 * Use case:
 * - Log semua perubahan formula secara otomatis
 * - Track user yang melakukan perubahan
 * - IP address dan user agent untuk security audit
 * - Support rollback functionality
 */
class ParameterObserver
{
    /**
     * Handle the Parameter "updating" event.
     *
     * KONSEP: Sebelum update dilakukan, simpan OLD values ke history.
     * Ini penting untuk rollback dan audit trail.
     */
    public function updating(Parameter $parameter): void
    {
        $formulaFields = ['normalize', 'adjust', 'constant', 'correction', 'formula'];
        $isFormulaChanged = false;

        foreach ($formulaFields as $field) {
            if ($parameter->isDirty($field)) {
                $isFormulaChanged = true;
                break;
            }
        }

        // Jika tidak ada perubahan formula, skip
        if (! $isFormulaChanged) {
            return;
        }

        // Simpan OLD values ke history
        ParameterFormulaHistory::create([
            'parameter_id' => $parameter->id,
            'user_id' => Auth::id(), // null jika diubah oleh system/scheduler
            'normalize' => $parameter->getOriginal('normalize'),
            'adjust' => $parameter->getOriginal('adjust'),
            'constant' => $parameter->getOriginal('constant'),
            'correction' => $parameter->getOriginal('correction'),
            'formula' => $parameter->getOriginal('formula'),
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
        ]);
    }

    /**
     * Handle the Parameter "updated" event.
     *
     * Optional: Log setelah update berhasil.
     * Bisa digunakan untuk notifikasi atau caching invalidation.
     */
    public function updated(Parameter $parameter): void
    {
        $formulaFields = [
            'normalize',
            'adjust',
            'constant',
            'correction',
            'formula',
            'legacy_normalization_enabled',
            'legacy_normalize_formula',
            'legacy_maintenance_enabled',
        ];
        $isFormulaChanged = false;

        foreach ($formulaFields as $field) {
            if ($parameter->isDirty($field)) {
                $isFormulaChanged = true;
                break;
            }
        }

        // Jika tidak ada perubahan formula, skip
        if (! $isFormulaChanged) {
            return;
        }

        // Log perubahan untuk debugging
        // Note: Gunakan Laravel Log facade, bukan echo/print
        Log::info('Parameter formula updated', [
            'parameter_id' => $parameter->id,
            'parameter_code' => $parameter->code,
            'user_id' => Auth::id(),
            'changes' => $parameter->getDirty(),
        ]);

        $stackId = $parameter->cerobong()->value('stack_id');

        if ($stackId) {
            app(TrendingService::class)->clearTrendingCache($stackId);
        }
    }
}
