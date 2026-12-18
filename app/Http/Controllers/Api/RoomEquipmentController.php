<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Equipment;
use App\Models\EquipmentMaintenance;
use App\Models\Room;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RoomEquipmentController extends Controller
{
    public function rooms(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Room::with(['branch:id,name', 'equipment']);

        if (! $user->hasGlobalBranchAccess()) {
            $query->whereIn('branch_id', $user->accessibleBranchIds());
        } elseif ($request->filled('branch_id')) {
            $query->where('branch_id', (int) $request->branch_id);
        }

        return response()->json($query->orderBy('room_number')->get());
    }

    public function storeRoom(Request $request): JsonResponse
    {
        $data = $request->validate([
            'branch_id' => ['required', 'exists:branches,id'],
            'name' => ['required', 'string', 'max:255'],
            'room_number' => ['required', 'string', 'max:30'],
            'type' => ['required', 'in:treatment,massage,facial,hair_station,vip,other'],
            'capacity' => ['integer', 'min:1'],
            'status' => ['in:available,occupied,maintenance'],
            'is_active' => ['boolean'],
        ]);

        return response()->json(Room::create($data), 201);
    }

    public function updateRoom(Request $request, Room $room): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'room_number' => ['sometimes', 'string', 'max:30'],
            'type' => ['sometimes', 'in:treatment,massage,facial,hair_station,vip,other'],
            'capacity' => ['integer', 'min:1'],
            'status' => ['in:available,occupied,maintenance'],
            'is_active' => ['boolean'],
        ]);

        $room->update($data);

        return response()->json($room);
    }

    public function destroyRoom(Room $room): JsonResponse
    {
        $room->delete();

        return response()->json(['message' => 'Room deleted.']);
    }

    public function equipment(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Equipment::with(['branch:id,name', 'room:id,name,room_number', 'maintenances']);

        if (! $user->hasGlobalBranchAccess()) {
            $query->whereIn('branch_id', $user->accessibleBranchIds());
        } elseif ($request->filled('branch_id')) {
            $query->where('branch_id', (int) $request->branch_id);
        }

        return response()->json($query->orderByDesc('id')->get());
    }

    public function storeEquipment(Request $request): JsonResponse
    {
        $data = $request->validate([
            'branch_id' => ['required', 'exists:branches,id'],
            'room_id' => ['nullable', 'exists:rooms,id'],
            'name' => ['required', 'string', 'max:255'],
            'serial_number' => ['nullable', 'string', 'max:100'],
            'purchase_date' => ['nullable', 'date'],
            'next_maintenance_date' => ['nullable', 'date'],
            'status' => ['in:available,in_use,maintenance,retired'],
            'notes' => ['nullable', 'string'],
        ]);

        return response()->json(Equipment::create($data), 201);
    }

    public function logMaintenance(Request $request, Equipment $equipment): JsonResponse
    {
        $data = $request->validate([
            'maintenance_date' => ['required', 'date'],
            'description' => ['required', 'string'],
            'cost' => ['numeric', 'min:0'],
            'performed_by' => ['nullable', 'string'],
            'next_due_date' => ['nullable', 'date'],
        ]);

        $log = $equipment->maintenances()->create($data);
        $equipment->update([
            'last_maintenance_date' => $data['maintenance_date'],
            'next_maintenance_date' => $data['next_due_date'] ?? $equipment->next_maintenance_date,
        ]);

        return response()->json($log, 201);
    }
}
