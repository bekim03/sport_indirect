<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ContactInquiry;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class ContactController extends Controller
{
    /**
     * Display all contact inquiries
     */
    public function index(Request $request)
    {
        try {
            $query = ContactInquiry::query();

            // Search filter
            if ($search = $request->query('search_query')) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', '%' . $search . '%')
                      ->orWhere('email', 'like', '%' . $search . '%')
                      ->orWhere('subject', 'like', '%' . $search . '%');
                });
            }

            // Fetch all inquiries for AJAX, or paginate for Blade
            if ($request->ajax()) {
                $inquiries = $query->latest()->get();
                return response()->json($inquiries);
            }

            $inquiries = $query->latest()->get(); // Use get() for simplicity
            return view('admininquiry', compact('inquiries'));
        } catch (\Exception $e) {
            Log::error('Error fetching inquiries: ' . $e->getMessage());
            return view('admininquiry', [
                'inquiries' => collect(),
            ])->with('error', 'Failed to load inquiries.');
        }
    }

    /**
     * Show a single inquiry as JSON
     */
    public function show($id)
    {
        try {
            $inquiry = ContactInquiry::findOrFail($id);
            return response()->json([
                'id' => $inquiry->id,
                'name' => $inquiry->name,
                'email' => $inquiry->email,
                'subject' => $inquiry->subject,
                'message' => $inquiry->message,
                'created_at' => $inquiry->created_at->format('d M Y H:i'),
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching inquiry: ' . $e->getMessage());
            return response()->json([
                'message' => 'Inquiry not found',
                'error' => $e->getMessage()
            ], 404);
        }
    }

    /**
     * Delete an inquiry
     */
    public function destroy($id)
    {
        try {
            $inquiry = ContactInquiry::findOrFail($id);
            $inquiry->delete();
            Log::info('Inquiry deleted', ['id' => $id]);
            return response()->json(['message' => 'Inquiry deleted successfully']);
        } catch (\Exception $e) {
            Log::error('Error deleting inquiry: ' . $e->getMessage());
            return response()->json([
                'message' => 'Failed to delete inquiry',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Store a new contact inquiry
     */
    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:100',
            'subject' => 'required|string|max:150',
            'message' => 'required|string',
        ]);

        try {
            DB::beginTransaction();

            $inquiry = ContactInquiry::create([
                'name' => $validatedData['name'],
                'email' => $validatedData['email'],
                'subject' => $validatedData['subject'],
                'message' => $validatedData['message'],
            ]);

            Log::info('Contact inquiry created', ['id' => $inquiry->id]);

            DB::commit();

            return response()->json([
                'message' => 'Your inquiry has been submitted successfully!',
                'inquiry' => $inquiry
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            Log::error('Validation error in contact inquiry: ' . json_encode($e->errors()));
            return response()->json([
                'message' => 'Validation error',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error creating contact inquiry: ' . $e->getMessage());
            return response()->json([
                'message' => 'Failed to submit inquiry',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}