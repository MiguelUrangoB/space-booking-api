<?php

namespace App\Http\Controllers;

use App\Models\Space;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SpaceController extends Controller
{
    /**
     * Display a listing of spaces.
     *
     * @OA\Get(
     *     path="/api/spaces",
     *     tags={"Spaces"},
     *     summary="List all spaces",
     *     description="Get a paginated list of spaces with optional filters",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="type",
     *         in="query",
     *         description="Filter by space type",
     *         required=false,
     *         @OA\Schema(type="string", enum={"meeting_room","auditorium","office","conference_room","training_room","event_hall"})
     *     ),
     *     @OA\Parameter(
     *         name="min_capacity",
     *         in="query",
     *         description="Minimum capacity filter",
     *         required=false,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Parameter(
     *         name="location",
     *         in="query",
     *         description="Filter by location (partial match)",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="search",
     *         in="query",
     *         description="Search by name or description",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="include_inactive",
     *         in="query",
     *         description="Include inactive spaces",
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
     *         description="List of spaces",
     *         @OA\JsonContent(ref="#/components/schemas/PaginatedSpaces")
     *     ),
     *     @OA\Response(response=401, description="Unauthorized")
     * )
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
     *
     * @OA\Post(
     *     path="/api/spaces",
     *     tags={"Spaces"},
     *     summary="Create a new space",
     *     description="Create a new space for bookings",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name","type","capacity","location"},
     *             @OA\Property(property="name", type="string", maxLength=255, example="Sala de Conferencias A"),
     *             @OA\Property(property="description", type="string", example="Sala amplia con vista panorámica"),
     *             @OA\Property(property="type", type="string", enum={"meeting_room","auditorium","office","conference_room","training_room","event_hall"}, example="conference_room"),
     *             @OA\Property(property="capacity", type="integer", minimum=1, example=20),
     *             @OA\Property(property="location", type="string", maxLength=255, example="Edificio A, Piso 3"),
     *             @OA\Property(property="price_per_hour", type="number", format="float", example=50.00),
     *             @OA\Property(property="amenities", type="array", @OA\Items(type="string"), example={"wifi","projector","whiteboard"}),
     *             @OA\Property(property="images", type="array", @OA\Items(type="string"), example={"image1.jpg"}),
     *             @OA\Property(property="is_active", type="boolean", example=true),
     *             @OA\Property(property="available_from", type="string", format="time", example="08:00"),
     *             @OA\Property(property="available_until", type="string", format="time", example="20:00")
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Space created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Space created successfully"),
     *             @OA\Property(property="data", ref="#/components/schemas/Space")
     *         )
     *     ),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ValidationErrorResponse")),
     *     @OA\Response(response=401, description="Unauthorized")
     * )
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
     *
     * @OA\Get(
     *     path="/api/spaces/{id}",
     *     tags={"Spaces"},
     *     summary="Get a space by ID",
     *     description="Retrieve detailed information about a specific space",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="Space ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Space details",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", ref="#/components/schemas/Space")
     *         )
     *     ),
     *     @OA\Response(response=404, description="Space not found"),
     *     @OA\Response(response=401, description="Unauthorized")
     * )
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
     *
     * @OA\Put(
     *     path="/api/spaces/{id}",
     *     tags={"Spaces"},
     *     summary="Update a space",
     *     description="Update an existing space",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="Space ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="name", type="string", maxLength=255),
     *             @OA\Property(property="description", type="string"),
     *             @OA\Property(property="type", type="string", enum={"meeting_room","auditorium","office","conference_room","training_room","event_hall"}),
     *             @OA\Property(property="capacity", type="integer", minimum=1),
     *             @OA\Property(property="location", type="string", maxLength=255),
     *             @OA\Property(property="price_per_hour", type="number", format="float"),
     *             @OA\Property(property="amenities", type="array", @OA\Items(type="string")),
     *             @OA\Property(property="images", type="array", @OA\Items(type="string")),
     *             @OA\Property(property="is_active", type="boolean"),
     *             @OA\Property(property="available_from", type="string", format="time"),
     *             @OA\Property(property="available_until", type="string", format="time")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Space updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Space updated successfully"),
     *             @OA\Property(property="data", ref="#/components/schemas/Space")
     *         )
     *     ),
     *     @OA\Response(response=422, description="Validation error"),
     *     @OA\Response(response=404, description="Space not found"),
     *     @OA\Response(response=401, description="Unauthorized")
     * )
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
     *
     * @OA\Delete(
     *     path="/api/spaces/{id}",
     *     tags={"Spaces"},
     *     summary="Delete a space",
     *     description="Delete a space (only if no upcoming bookings)",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="Space ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Space deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Space deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Cannot delete space with upcoming bookings",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(response=404, description="Space not found"),
     *     @OA\Response(response=401, description="Unauthorized")
     * )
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
     *
     * @OA\Get(
     *     path="/api/spaces/types",
     *     tags={"Spaces"},
     *     summary="Get available space types",
     *     description="Get list of all available space types",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="List of space types",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
     *                 @OA\Items(ref="#/components/schemas/SpaceType")
     *             )
     *         )
     *     ),
     *     @OA\Response(response=401, description="Unauthorized")
     * )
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
     *
     * @OA\Get(
     *     path="/api/spaces/{id}/availability",
     *     tags={"Spaces"},
     *     summary="Check space availability",
     *     description="Check if a space is available for a specific date and time range",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="Space ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Parameter(
     *         name="date",
     *         in="query",
     *         description="Date to check (YYYY-MM-DD)",
     *         required=true,
     *         @OA\Schema(type="string", format="date")
     *     ),
     *     @OA\Parameter(
     *         name="start_time",
     *         in="query",
     *         description="Start time (HH:MM)",
     *         required=true,
     *         @OA\Schema(type="string", format="time", example="10:00")
     *     ),
     *     @OA\Parameter(
     *         name="end_time",
     *         in="query",
     *         description="End time (HH:MM)",
     *         required=true,
     *         @OA\Schema(type="string", format="time", example="12:00")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Availability check result",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(property="is_available", type="boolean", example=true),
     *                 @OA\Property(property="space_id", type="integer", example=1),
     *                 @OA\Property(property="date", type="string", format="date"),
     *                 @OA\Property(property="start_time", type="string", format="time"),
     *                 @OA\Property(property="end_time", type="string", format="time")
     *             )
     *         )
     *     ),
     *     @OA\Response(response=422, description="Validation error"),
     *     @OA\Response(response=404, description="Space not found"),
     *     @OA\Response(response=401, description="Unauthorized")
     * )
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
     *
     * @OA\Get(
     *     path="/api/spaces/{id}/schedule",
     *     tags={"Spaces"},
     *     summary="Get space schedule",
     *     description="Get the daily schedule/bookings for a specific space",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="Space ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Parameter(
     *         name="date",
     *         in="query",
     *         description="Date to get schedule for (YYYY-MM-DD)",
     *         required=true,
     *         @OA\Schema(type="string", format="date")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Space schedule",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(property="space", ref="#/components/schemas/Space"),
     *                 @OA\Property(property="date", type="string", format="date"),
     *                 @OA\Property(
     *                     property="bookings",
     *                     type="array",
     *                     @OA\Items(
     *                         @OA\Property(property="id", type="integer"),
     *                         @OA\Property(property="title", type="string"),
     *                         @OA\Property(property="start_time", type="string", format="time"),
     *                         @OA\Property(property="end_time", type="string", format="time"),
     *                         @OA\Property(property="status", type="string"),
     *                         @OA\Property(property="user_id", type="integer")
     *                     )
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(response=422, description="Validation error"),
     *     @OA\Response(response=404, description="Space not found"),
     *     @OA\Response(response=401, description="Unauthorized")
     * )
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
