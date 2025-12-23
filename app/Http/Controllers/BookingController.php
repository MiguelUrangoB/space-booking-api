<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Space;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class BookingController extends Controller
{
    /**
     * Display a listing of bookings for the authenticated user.
     *
     * @OA\Get(
     *     path="/api/bookings",
     *     tags={"Bookings"},
     *     summary="List user's bookings",
     *     description="Get a paginated list of bookings for the authenticated user",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="status",
     *         in="query",
     *         description="Filter by booking status",
     *         required=false,
     *         @OA\Schema(type="string", enum={"pending","confirmed","cancelled","completed"})
     *     ),
     *     @OA\Parameter(
     *         name="start_date",
     *         in="query",
     *         description="Filter by start date (YYYY-MM-DD)",
     *         required=false,
     *         @OA\Schema(type="string", format="date")
     *     ),
     *     @OA\Parameter(
     *         name="end_date",
     *         in="query",
     *         description="Filter by end date (YYYY-MM-DD)",
     *         required=false,
     *         @OA\Schema(type="string", format="date")
     *     ),
     *     @OA\Parameter(
     *         name="upcoming",
     *         in="query",
     *         description="Show only upcoming bookings",
     *         required=false,
     *         @OA\Schema(type="boolean")
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         description="Items per page",
     *         required=false,
     *         @OA\Schema(type="integer", default=15)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="List of bookings",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Booking")),
     *                 @OA\Property(property="current_page", type="integer"),
     *                 @OA\Property(property="last_page", type="integer"),
     *                 @OA\Property(property="per_page", type="integer"),
     *                 @OA\Property(property="total", type="integer")
     *             )
     *         )
     *     ),
     *     @OA\Response(response=401, description="Unauthorized")
     * )
     */
    public function index(Request $request)
    {
        $userId = $request->get('auth_user_id');

        $query = Booking::with('space')->byUser($userId);

        // Filter by status
        if ($request->has('status')) {
            $query->byStatus($request->status);
        }

        // Filter by date range
        if ($request->has('start_date') && $request->has('end_date')) {
            $query->byDateRange($request->start_date, $request->end_date);
        }

        // Show only upcoming
        if ($request->has('upcoming') && $request->upcoming) {
            $query->upcoming();
        }

        $bookings = $query->orderBy('booking_date', 'desc')
            ->orderBy('start_time', 'desc')
            ->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $bookings
        ]);
    }

    /**
     * Store a newly created booking.
     *
     * @OA\Post(
     *     path="/api/bookings",
     *     tags={"Bookings"},
     *     summary="Create a new booking",
     *     description="Create a new booking for a space",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"space_id","title","booking_date","start_time","end_time"},
     *             @OA\Property(property="space_id", type="integer", example=1),
     *             @OA\Property(property="title", type="string", maxLength=255, example="Reunión de equipo"),
     *             @OA\Property(property="description", type="string", example="Reunión semanal del equipo"),
     *             @OA\Property(property="booking_date", type="string", format="date", example="2025-12-26"),
     *             @OA\Property(property="start_time", type="string", format="time", example="10:00"),
     *             @OA\Property(property="end_time", type="string", format="time", example="11:30"),
     *             @OA\Property(property="attendees", type="integer", minimum=1, example=8),
     *             @OA\Property(property="notes", type="string", example="Necesitamos café")
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Booking created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Booking created successfully"),
     *             @OA\Property(property="data", ref="#/components/schemas/Booking")
     *         )
     *     ),
     *     @OA\Response(response=400, description="Space not available or capacity exceeded"),
     *     @OA\Response(response=409, description="Time slot not available"),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ValidationErrorResponse")),
     *     @OA\Response(response=401, description="Unauthorized")
     * )
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'space_id' => 'required|exists:spaces,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'booking_date' => 'required|date|after_or_equal:today',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'attendees' => 'nullable|integer|min:1',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $space = Space::findOrFail($request->space_id);

        // Check if space is active
        if (!$space->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'This space is not available for booking'
            ], 400);
        }

        // Check capacity
        $attendees = $request->attendees ?? 1;
        if ($attendees > $space->capacity) {
            return response()->json([
                'success' => false,
                'message' => 'Number of attendees exceeds space capacity'
            ], 400);
        }

        // Check availability
        if (!$space->isAvailable($request->booking_date, $request->start_time, $request->end_time)) {
            return response()->json([
                'success' => false,
                'message' => 'Space is not available for the selected time slot'
            ], 409);
        }

        // Check if booking time is within space operating hours
        $startTime = Carbon::createFromFormat('H:i', $request->start_time);
        $endTime = Carbon::createFromFormat('H:i', $request->end_time);
        $availableFrom = Carbon::createFromFormat('H:i:s', $space->available_from);
        $availableUntil = Carbon::createFromFormat('H:i:s', $space->available_until);

        if ($startTime->lt($availableFrom) || $endTime->gt($availableUntil)) {
            return response()->json([
                'success' => false,
                'message' => 'Booking time must be within space operating hours (' .
                    $space->available_from . ' - ' . $space->available_until . ')'
            ], 400);
        }

        // Calculate total price
        $hours = $startTime->diffInMinutes($endTime) / 60;
        $totalPrice = $hours * $space->price_per_hour;

        $booking = Booking::create([
            'space_id' => $request->space_id,
            'user_id' => $request->get('auth_user_id'),
            'title' => $request->title,
            'description' => $request->description,
            'booking_date' => $request->booking_date,
            'start_time' => $request->start_time,
            'end_time' => $request->end_time,
            'attendees' => $attendees,
            'notes' => $request->notes,
            'total_price' => $totalPrice,
            'status' => 'confirmed',
        ]);

        $booking->load('space');

        return response()->json([
            'success' => true,
            'message' => 'Booking created successfully',
            'data' => $booking
        ], 201);
    }

    /**
     * Display the specified booking.
     *
     * @OA\Get(
     *     path="/api/bookings/{id}",
     *     tags={"Bookings"},
     *     summary="Get a booking by ID",
     *     description="Retrieve detailed information about a specific booking",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="Booking ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Booking details",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", ref="#/components/schemas/Booking")
     *         )
     *     ),
     *     @OA\Response(response=403, description="Unauthorized - booking belongs to another user"),
     *     @OA\Response(response=404, description="Booking not found"),
     *     @OA\Response(response=401, description="Unauthorized")
     * )
     */
    public function show(Request $request, Booking $booking)
    {
        $userId = $request->get('auth_user_id');

        // Check if the booking belongs to the user
        if ($booking->user_id != $userId) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 403);
        }

        $booking->load('space');

        return response()->json([
            'success' => true,
            'data' => $booking
        ]);
    }

    /**
     * Update the specified booking.
     *
     * @OA\Put(
     *     path="/api/bookings/{id}",
     *     tags={"Bookings"},
     *     summary="Update a booking",
     *     description="Update an existing booking (cannot update cancelled or completed bookings)",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="Booking ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="title", type="string", maxLength=255),
     *             @OA\Property(property="description", type="string"),
     *             @OA\Property(property="booking_date", type="string", format="date"),
     *             @OA\Property(property="start_time", type="string", format="time"),
     *             @OA\Property(property="end_time", type="string", format="time"),
     *             @OA\Property(property="attendees", type="integer", minimum=1),
     *             @OA\Property(property="notes", type="string")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Booking updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Booking updated successfully"),
     *             @OA\Property(property="data", ref="#/components/schemas/Booking")
     *         )
     *     ),
     *     @OA\Response(response=400, description="Cannot update cancelled or completed booking"),
     *     @OA\Response(response=409, description="Time slot not available"),
     *     @OA\Response(response=422, description="Validation error"),
     *     @OA\Response(response=403, description="Unauthorized - booking belongs to another user"),
     *     @OA\Response(response=404, description="Booking not found"),
     *     @OA\Response(response=401, description="Unauthorized")
     * )
     */
    public function update(Request $request, Booking $booking)
    {
        $userId = $request->get('auth_user_id');

        // Check if the booking belongs to the user
        if ($booking->user_id != $userId) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 403);
        }

        // Cannot update cancelled or completed bookings
        if (in_array($booking->status, ['cancelled', 'completed'])) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot update a ' . $booking->status . ' booking'
            ], 400);
        }

        $validator = Validator::make($request->all(), [
            'title' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'booking_date' => 'sometimes|date|after_or_equal:today',
            'start_time' => 'sometimes|date_format:H:i',
            'end_time' => 'sometimes|date_format:H:i|after:start_time',
            'attendees' => 'nullable|integer|min:1',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        // If date or time is being changed, check availability
        if ($request->has('booking_date') || $request->has('start_time') || $request->has('end_time')) {
            $date = $request->booking_date ?? $booking->booking_date->format('Y-m-d');
            $startTime = $request->start_time ?? $booking->start_time;
            $endTime = $request->end_time ?? $booking->end_time;

            // Check if the new time slot is available (excluding current booking)
            $conflictExists = Booking::where('space_id', $booking->space_id)
                ->where('id', '!=', $booking->id)
                ->where('booking_date', $date)
                ->where('status', '!=', 'cancelled')
                ->where(function ($query) use ($startTime, $endTime) {
                    $query->whereBetween('start_time', [$startTime, $endTime])
                        ->orWhereBetween('end_time', [$startTime, $endTime])
                        ->orWhere(function ($q) use ($startTime, $endTime) {
                            $q->where('start_time', '<=', $startTime)
                                ->where('end_time', '>=', $endTime);
                        });
                })
                ->exists();

            if ($conflictExists) {
                return response()->json([
                    'success' => false,
                    'message' => 'Space is not available for the selected time slot'
                ], 409);
            }

            // Recalculate price if time changed
            if ($request->has('start_time') || $request->has('end_time')) {
                $start = Carbon::createFromFormat('H:i', $startTime);
                $end = Carbon::createFromFormat('H:i', $endTime);
                $hours = $start->diffInMinutes($end) / 60;
                $request->merge(['total_price' => $hours * $booking->space->price_per_hour]);
            }
        }

        $booking->update($request->only([
            'title', 'description', 'booking_date', 'start_time',
            'end_time', 'attendees', 'notes', 'total_price'
        ]));

        $booking->load('space');

        return response()->json([
            'success' => true,
            'message' => 'Booking updated successfully',
            'data' => $booking
        ]);
    }

    /**
     * Cancel the specified booking.
     *
     * @OA\Patch(
     *     path="/api/bookings/{id}/cancel",
     *     tags={"Bookings"},
     *     summary="Cancel a booking",
     *     description="Cancel an existing booking (cannot cancel already cancelled or completed bookings)",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="Booking ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Booking cancelled successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Booking cancelled successfully"),
     *             @OA\Property(property="data", ref="#/components/schemas/Booking")
     *         )
     *     ),
     *     @OA\Response(response=400, description="Booking is already cancelled or completed"),
     *     @OA\Response(response=403, description="Unauthorized - booking belongs to another user"),
     *     @OA\Response(response=404, description="Booking not found"),
     *     @OA\Response(response=401, description="Unauthorized")
     * )
     */
    public function cancel(Request $request, Booking $booking)
    {
        $userId = $request->get('auth_user_id');

        // Check if the booking belongs to the user
        if ($booking->user_id != $userId) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 403);
        }

        if ($booking->status === 'cancelled') {
            return response()->json([
                'success' => false,
                'message' => 'Booking is already cancelled'
            ], 400);
        }

        if ($booking->status === 'completed') {
            return response()->json([
                'success' => false,
                'message' => 'Cannot cancel a completed booking'
            ], 400);
        }

        $booking->update(['status' => 'cancelled']);

        return response()->json([
            'success' => true,
            'message' => 'Booking cancelled successfully',
            'data' => $booking
        ]);
    }

    /**
     * Remove the specified booking.
     *
     * @OA\Delete(
     *     path="/api/bookings/{id}",
     *     tags={"Bookings"},
     *     summary="Delete a booking",
     *     description="Permanently delete a booking",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="Booking ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Booking deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Booking deleted successfully")
     *         )
     *     ),
     *     @OA\Response(response=403, description="Unauthorized - booking belongs to another user"),
     *     @OA\Response(response=404, description="Booking not found"),
     *     @OA\Response(response=401, description="Unauthorized")
     * )
     */
    public function destroy(Request $request, Booking $booking)
    {
        $userId = $request->get('auth_user_id');

        // Check if the booking belongs to the user
        if ($booking->user_id != $userId) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 403);
        }

        $booking->delete();

        return response()->json([
            'success' => true,
            'message' => 'Booking deleted successfully'
        ]);
    }

    /**
     * Get booking statistics for the user.
     *
     * @OA\Get(
     *     path="/api/bookings/statistics",
     *     tags={"Bookings"},
     *     summary="Get booking statistics",
     *     description="Get booking statistics for the authenticated user",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="User booking statistics",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", ref="#/components/schemas/BookingStatistics")
     *         )
     *     ),
     *     @OA\Response(response=401, description="Unauthorized")
     * )
     */
    public function statistics(Request $request)
    {
        $userId = $request->get('auth_user_id');

        $stats = [
            'total_bookings' => Booking::byUser($userId)->count(),
            'upcoming_bookings' => Booking::byUser($userId)->upcoming()->count(),
            'completed_bookings' => Booking::byUser($userId)->byStatus('completed')->count(),
            'cancelled_bookings' => Booking::byUser($userId)->byStatus('cancelled')->count(),
            'total_spent' => Booking::byUser($userId)
                ->whereIn('status', ['confirmed', 'completed'])
                ->sum('total_price'),
        ];

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }
}
