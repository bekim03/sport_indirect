<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\StoreLocation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class StoreController extends Controller
{
    public function index()
    {
        try {
            $stores = StoreLocation::all();
            return response()->json($stores);
        } catch (\Exception $e) {
            Log::error('Error fetching stores: ' . $e->getMessage());
            return response()->json(['message' => 'Failed to fetch stores', 'error' => $e->getMessage()], 500);
        }
    }

    public function show($id)
    {
        try {
            $store = StoreLocation::find($id);
            if (!$store) {
                return response()->json(['message' => 'Store not found'], 404);
            }
            return response()->json($store);
        } catch (\Exception $e) {
            Log::error('Error fetching store: ' . $e->getMessage());
            return response()->json(['message' => 'Failed to fetch store', 'error' => $e->getMessage()], 500);
        }
    }

    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'storeName' => 'required|string|max:50|unique:store_locations,storeName',
            'address' => 'required|string',
            'operationHour' => 'required|string',
            'phoneNo' => 'nullable|string|max:20',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
        ]);

        try {
            DB::beginTransaction();

            Log::info('Starting store creation', $request->all());

            // Create store record
            $store = StoreLocation::create([
                'storeName' => $validatedData['storeName'],
                'address' => $validatedData['address'],
                'operationHour' => $validatedData['operationHour'],
                'phoneNo' => $validatedData['phoneNo'],
                'latitude' => $validatedData['latitude'] ?? null,
                'longitude' => $validatedData['longitude'] ?? null,
            ]);
            Log::info('Store created', ['id' => $store->id]);

            DB::commit();

            return response()->json([
                'message' => 'Store created successfully!',
                'store' => $store
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            Log::error('Validation error in store creation: ' . json_encode($e->errors()));
            return response()->json([
                'message' => 'Validation error',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error creating store: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
            return response()->json([
                'message' => 'Failed to create store',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $store = StoreLocation::findOrFail($id);

            $validatedData = $request->validate([
                'storeName' => 'required|string|max:50|unique:store_locations,storeName,' . $id,
                'address' => 'required|string',
                'operationHour' => 'required|string',
                'phoneNo' => 'nullable|string|max:20',
                'latitude' => 'nullable|numeric|between:-90,90',
                'longitude' => 'nullable|numeric|between:-180,180',
            ]);

            DB::beginTransaction();

            // Update store record
            $store->update([
                'storeName' => $validatedData['storeName'],
                'address' => $validatedData['address'],
                'operationHour' => $validatedData['operationHour'],
                'phoneNo' => $validatedData['phoneNo'],
                'latitude' => $validatedData['latitude'] ?? null,
                'longitude' => $validatedData['longitude'] ?? null,
            ]);
            Log::info('Store updated', ['id' => $store->id]);

            DB::commit();

            return response()->json([
                'message' => 'Store updated successfully!',
                'store' => $store
            ], 200);
        } catch (\Illuminate\Validation\ValidationException $e) {
            Log::error('Validation error in store update: ' . json_encode($e->errors()));
            return response()->json([
                'message' => 'Validation error',
                'errors' => $e->errors()
            ], 422);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['message' => 'Store not found'], 404);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating store: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
            return response()->json([
                'message' => 'Failed to update store',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function destroy($id)
    {
        try {
            $store = StoreLocation::findOrFail($id);

            $store->delete();
            Log::info('Store deleted', ['id' => $id]);

            return response()->json([
                'message' => 'Store deleted successfully!'
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['message' => 'Store not found'], 404);
        } catch (\Exception $e) {
            Log::error('Error deleting store: ' . $e->getMessage());
            return response()->json([
                'message' => 'Failed to delete store',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}