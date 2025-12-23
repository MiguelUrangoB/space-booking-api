<?php

namespace App\Http\Controllers;

use App\Models\Space;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SpaceController extends Controller
{
    /**
     * Display a listing of spaces.
     */
    public function index(Request $request)
    {
        $query = Space::query();

        // Filter by type
        if ($request->has('type')) {
            $query->byType($request->type);
        }

        // Filter by capacity
        if ($request->has('min_capacity')) {
            $query->where('capacity', '>=', $request->min_capacity);
        }

        // Filter by location
        if ($request->has('location')) {
            $query->where('location', 'like', '%' . $request->location . '%');
        }

        // Filter active only (default)
        if (!$request->has('include_inactive')) {
            $query->active();
        }

        // Search by name or description
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                    ->orWhere('description', 'like', '%' . $search . '%');
            });
        }

        $spaces = $query->orderBy('name')->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $spaces
        ]);
    }

    /**
     * Store a newly created space.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'type' => 'required|string|in:meeting_room,auditorium,office,conference_room,training_room,event_hall',
            'capacity' => 'required|integer|min:1',
            'location' => 'required|string|max:255',
            'price_per_hour' => 'nullable|numeric|min:0',
            'amenities' => 'nullable|array',
            'images' => 'nullable|array',
            'is_active' => 'nullable|boolean',
            'available_from' => 'nullable|date_format:H:i',
            'available_until' => 'nullable|date_format:H:i|after:available_from',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $space = Space::create($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Space created successfully',
            'data' => $space
        ], 201);
    }

    /**
     * Display the specified space.
     */
    public function show(Space $space)
    {
        return response()->json([
            'success' => true,
            'data' => $space
        ]);
    }

    /**
     * Update the specified space.
     */
    public function update(Request $request, Space $space)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'type' => 'sometimes|string|in:meeting_room,auditorium,office,conference_room,training_room,event_hall',
            'capacity' => 'sometimes|integer|min:1',
            'location' => 'sometimes|string|max:255',
            'price_per_hour' => 'nullable|numeric|min:0',
            'amenities' => 'nullable|array',
            'images' => 'nullable|array',
            'is_active' => 'nullable|boolean',
            'available_from' => 'nullable|date_format:H:i',
            'available_until' => 'nullable|date_format:H:i',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $space->update($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Space updated successfully',
            'data' => $space
        ]);
    }

    /**
     * Remove the specified space.
     */
    public function destroy(Space $space)
    {
        // Check if space has upcoming bookings
        $upcomingBookings = $space->bookings()
            ->where('booking_date', '>=', now()->toDateString())
            ->where('status', '!=', 'cancelled')
            ->count();

        if ($upcomingBookings > 0) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete space with upcoming bookings'
            ], 400);
        }

        $space->delete();

        return response()->json([
            'success' => true,
            'message' => 'Space deleted successfully'
        ]);
    }

    /**
     * Get space types.
     */
    public function types()
    {
        return response()->json([
            'success' => true,
            'data' => [
                ['value' => 'meeting_room', 'label' => 'Meeting Room'],
                ['value' => 'auditorium', 'label' => 'Auditorium'],
                ['value' => 'office', 'label' => 'Office'],
                ['value' => 'conference_room', 'label' => 'Conference Room'],
                ['value' => 'training_room', 'label' => 'Training Room'],
                ['value' => 'event_hall', 'label' => 'Event Hall'],
            ]
        ]);
    }

    /**
     * Check space availability.
     */
    public function checkAvailability(Request $request, Space $space)
    {
        $validator = Validator::make($request->all(), [
            'date' => 'required|date|after_or_equal:today',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $isAvailable = $space->isAvailable(
            $request->date,
            $request->start_time,
            $request->end_time
        );

        return response()->json([
            'success' => true,
            'data' => [
                'is_available' => $isAvailable,
                'space_id' => $space->id,
                'date' => $request->date,
                'start_time' => $request->start_time,
                'end_time' => $request->end_time,
            ]
        ]);
    }

    /**
     * Get daily schedule for a space.
     */
    public function schedule(Request $request, Space $space)
    {
        $validator = Validator::make($request->all(), [
            'date' => 'required|date',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $bookings = $space->bookings()
            ->where('booking_date', $request->date)
            ->where('status', '!=', 'cancelled')
            ->orderBy('start_time')
            ->get(['id', 'title', 'start_time', 'end_time', 'status', 'user_id']);

        return response()->json([
            'success' => true,
            'data' => [
                'space' => $space,
                'date' => $request->date,
                'bookings' => $bookings
            ]
        ]);
    }
}
