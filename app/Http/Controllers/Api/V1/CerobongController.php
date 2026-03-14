<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CerobongResource;
use App\Models\Cerobong;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class CerobongController extends Controller
{
    /**
     * Display a listing of cerobongs.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Cerobong::query();

        // Filter by status if provided
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Filter by send_to_klhk if provided
        if ($request->has('send_to_klhk')) {
            $query->where('send_to_klhk', filter_var($request->send_to_klhk, FILTER_VALIDATE_BOOLEAN));
        }

        $cerobongs = $query->orderBy('stack_id')->get();

        return CerobongResource::collection($cerobongs);
    }

    /**
     * Store a newly created cerobong.
     */
    public function store(Request $request): CerobongResource
    {
        $validated = $request->validate([
            'code' => 'required|string|max:50|unique:cerobongs,code',
            'name' => 'required|string|max:255',
            'stack_id' => 'required|integer|unique:cerobongs,stack_id',
            'description' => 'nullable|string|max:1000',
            'status' => 'sometimes|in:active,maintenance,broken',
            'maintenance_from' => 'nullable|date',
            'maintenance_to' => 'nullable|date|after:maintenance_from',
            'send_to_klhk' => 'sometimes|boolean',
        ]);

        $cerobong = Cerobong::create($validated);

        Log::info('Cerobong created', [
            'cerobong_id' => $cerobong->id,
            'code' => $cerobong->code,
            'user_id' => auth()->id(),
        ]);

        return new CerobongResource($cerobong);
    }

    /**
     * Display the specified cerobong.
     */
    public function show(Cerobong $cerobong): CerobongResource
    {
        return new CerobongResource($cerobong->load('parameters'));
    }

    /**
     * Update the specified cerobong.
     */
    public function update(Request $request, Cerobong $cerobong): CerobongResource
    {
        $validated = $request->validate([
            'code' => [
                'sometimes',
                'string',
                'max:50',
                Rule::unique('cerobongs')->ignore($cerobong->id),
            ],
            'name' => 'sometimes|string|max:255',
            'stack_id' => [
                'sometimes',
                'integer',
                Rule::unique('cerobongs')->ignore($cerobong->id),
            ],
            'description' => 'nullable|string|max:1000',
            'status' => 'sometimes|in:active,maintenance,broken',
            'maintenance_from' => 'nullable|date',
            'maintenance_to' => 'nullable|date|after:maintenance_from',
            'send_to_klhk' => 'sometimes|boolean',
        ]);

        $cerobong->update($validated);

        Log::info('Cerobong updated', [
            'cerobong_id' => $cerobong->id,
            'code' => $cerobong->code,
            'user_id' => auth()->id(),
        ]);

        return new CerobongResource($cerobong->load('parameters'));
    }

    /**
     * Remove the specified cerobong.
     */
    public function destroy(Cerobong $cerobong): JsonResponse
    {
        $cerobong->delete();

        Log::info('Cerobong deleted', [
            'cerobong_id' => $cerobong->id,
            'code' => $cerobong->code,
            'user_id' => auth()->id(),
        ]);

        return response()->json([
            'message' => 'Cerobong deleted successfully',
        ]);
    }

    /**
     * Update cerobong status.
     */
    public function updateStatus(Request $request, Cerobong $cerobong): CerobongResource
    {
        $validated = $request->validate([
            'status' => 'required|in:active,maintenance,broken',
        ]);

        $cerobong->update($validated);

        Log::info('Cerobong status updated', [
            'cerobong_id' => $cerobong->id,
            'status' => $validated['status'],
            'user_id' => auth()->id(),
        ]);

        return new CerobongResource($cerobong);
    }

    /**
     * Toggle maintenance mode for cerobong.
     */
    public function toggleMaintenance(Request $request, Cerobong $cerobong): CerobongResource
    {
        $validated = $request->validate([
            'maintenance_from' => 'nullable|date',
            'maintenance_to' => 'nullable|date|after:maintenance_from',
        ]);

        $currentStatus = $cerobong->status;

        // Toggle between active and maintenance
        if ($currentStatus === 'maintenance') {
            // Turn off maintenance
            $newStatus = 'active';
            $cerobong->update([
                'status' => $newStatus,
                'maintenance_from' => null,
                'maintenance_to' => null,
            ]);
        } else {
            // Turn on maintenance
            $cerobong->update([
                'status' => 'maintenance',
                'maintenance_from' => $validated['maintenance_from'] ?? now(),
                'maintenance_to' => $validated['maintenance_to'] ?? now()->addDays(7),
            ]);
        }

        Log::info('Cerobong maintenance toggled', [
            'cerobong_id' => $cerobong->id,
            'status' => $cerobong->status,
            'user_id' => auth()->id(),
        ]);

        return new CerobongResource($cerobong);
    }

    /**
     * Toggle KLHK export for cerobong.
     */
    public function toggleKlhk(Request $request, Cerobong $cerobong): CerobongResource
    {
        $validated = $request->validate([
            'send_to_klhk' => 'required|boolean',
        ]);

        $cerobong->update($validated);

        Log::info('Cerobong KLHK export toggled', [
            'cerobong_id' => $cerobong->id,
            'send_to_klhk' => $cerobong->send_to_klhk,
            'user_id' => auth()->id(),
        ]);

        return new CerobongResource($cerobong);
    }
}
