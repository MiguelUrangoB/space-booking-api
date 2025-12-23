<?php

namespace App\Http\Controllers;

/**
 * @OA\Info(
 *     version="1.0.0",
 *     title="Booking API - Space Booking System",
 *     description="API para la gestión de espacios y reservas",
 *     @OA\Contact(
 *         email="admin@example.com",
 *         name="API Support"
 *     ),
 *     @OA\License(
 *         name="MIT",
 *         url="https://opensource.org/licenses/MIT"
 *     )
 * )
 *
 * @OA\Server(
 *     url="http://localhost:8001",
 *     description="Servidor de desarrollo"
 * )
 *
 * @OA\SecurityScheme(
 *     securityScheme="bearerAuth",
 *     type="http",
 *     scheme="bearer",
 *     bearerFormat="JWT",
 *     description="Token JWT obtenido de Auth API (localhost:8000)"
 * )
 *
 * @OA\Tag(
 *     name="Spaces",
 *     description="Gestión de espacios"
 * )
 *
 * @OA\Tag(
 *     name="Bookings",
 *     description="Gestión de reservas"
 * )
 *
 * @OA\Schema(
 *     schema="Space",
 *     type="object",
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="name", type="string", example="Sala de Conferencias A"),
 *     @OA\Property(property="description", type="string", example="Sala amplia con vista panorámica"),
 *     @OA\Property(property="type", type="string", enum={"meeting_room","auditorium","office","conference_room","training_room","event_hall"}, example="conference_room"),
 *     @OA\Property(property="capacity", type="integer", example=20),
 *     @OA\Property(property="location", type="string", example="Edificio A, Piso 3"),
 *     @OA\Property(property="price_per_hour", type="number", format="float", example=50.00),
 *     @OA\Property(property="amenities", type="array", @OA\Items(type="string"), example={"wifi","projector","whiteboard"}),
 *     @OA\Property(property="images", type="array", @OA\Items(type="string"), example={"image1.jpg","image2.jpg"}),
 *     @OA\Property(property="is_active", type="boolean", example=true),
 *     @OA\Property(property="available_from", type="string", format="time", example="08:00"),
 *     @OA\Property(property="available_until", type="string", format="time", example="20:00"),
 *     @OA\Property(property="created_at", type="string", format="date-time"),
 *     @OA\Property(property="updated_at", type="string", format="date-time")
 * )
 *
 * @OA\Schema(
 *     schema="Booking",
 *     type="object",
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="user_id", type="integer", example=1),
 *     @OA\Property(property="space_id", type="integer", example=1),
 *     @OA\Property(property="title", type="string", example="Reunión de equipo"),
 *     @OA\Property(property="description", type="string", example="Reunión semanal del equipo de desarrollo"),
 *     @OA\Property(property="booking_date", type="string", format="date", example="2025-12-26"),
 *     @OA\Property(property="start_time", type="string", format="time", example="10:00"),
 *     @OA\Property(property="end_time", type="string", format="time", example="11:30"),
 *     @OA\Property(property="attendees", type="integer", example=8),
 *     @OA\Property(property="status", type="string", enum={"pending","confirmed","cancelled","completed"}, example="confirmed"),
 *     @OA\Property(property="total_price", type="number", format="float", example=75.00),
 *     @OA\Property(property="notes", type="string", example="Necesitamos café"),
 *     @OA\Property(property="space", ref="#/components/schemas/Space"),
 *     @OA\Property(property="created_at", type="string", format="date-time"),
 *     @OA\Property(property="updated_at", type="string", format="date-time")
 * )
 *
 * @OA\Schema(
 *     schema="SpaceType",
 *     type="object",
 *     @OA\Property(property="value", type="string", example="meeting_room"),
 *     @OA\Property(property="label", type="string", example="Meeting Room")
 * )
 *
 * @OA\Schema(
 *     schema="PaginatedSpaces",
 *     type="object",
 *     @OA\Property(property="success", type="boolean", example=true),
 *     @OA\Property(
 *         property="data",
 *         type="object",
 *         @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Space")),
 *         @OA\Property(property="current_page", type="integer", example=1),
 *         @OA\Property(property="last_page", type="integer", example=3),
 *         @OA\Property(property="per_page", type="integer", example=15),
 *         @OA\Property(property="total", type="integer", example=42)
 *     )
 * )
 *
 * @OA\Schema(
 *     schema="ErrorResponse",
 *     type="object",
 *     @OA\Property(property="success", type="boolean", example=false),
 *     @OA\Property(property="message", type="string", example="Error message")
 * )
 *
 * @OA\Schema(
 *     schema="ValidationErrorResponse",
 *     type="object",
 *     @OA\Property(property="success", type="boolean", example=false),
 *     @OA\Property(property="message", type="string", example="Validation errors"),
 *     @OA\Property(
 *         property="errors",
 *         type="object",
 *         example={"title": {"The title field is required."}}
 *     )
 * )
 *
 * @OA\Schema(
 *     schema="BookingStatistics",
 *     type="object",
 *     @OA\Property(property="total_bookings", type="integer", example=25),
 *     @OA\Property(property="upcoming_bookings", type="integer", example=5),
 *     @OA\Property(property="completed_bookings", type="integer", example=18),
 *     @OA\Property(property="cancelled_bookings", type="integer", example=2),
 *     @OA\Property(property="total_spent", type="number", format="float", example=1250.00)
 * )
 */
class SwaggerController extends Controller
{
    //
}
