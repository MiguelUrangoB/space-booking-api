<?php

namespace Database\Seeders;

use App\Models\Space;
use Illuminate\Database\Seeder;

class SpaceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $spaces = [
            [
                'name' => 'Sala de Reuniones A',
                'description' => 'Sala de reuniones moderna con capacidad para 10 personas. Equipada con pizarra y proyector.',
                'type' => 'meeting_room',
                'capacity' => 10,
                'location' => 'Piso 1, Edificio Principal',
                'price_per_hour' => 50.00,
                'amenities' => ['wifi', 'projector', 'whiteboard', 'air_conditioning', 'video_conference'],
                'images' => ['meeting-room-a-1.jpg', 'meeting-room-a-2.jpg'],
                'is_active' => true,
                'available_from' => '08:00:00',
                'available_until' => '20:00:00',
            ],
            [
                'name' => 'Sala de Reuniones B',
                'description' => 'Sala pequeña ideal para reuniones de equipos reducidos.',
                'type' => 'meeting_room',
                'capacity' => 6,
                'location' => 'Piso 1, Edificio Principal',
                'price_per_hour' => 35.00,
                'amenities' => ['wifi', 'whiteboard', 'air_conditioning'],
                'images' => ['meeting-room-b-1.jpg'],
                'is_active' => true,
                'available_from' => '08:00:00',
                'available_until' => '20:00:00',
            ],
            [
                'name' => 'Auditorio Principal',
                'description' => 'Auditorio con capacidad para 100 personas. Ideal para conferencias y presentaciones corporativas.',
                'type' => 'auditorium',
                'capacity' => 100,
                'location' => 'Planta Baja, Edificio Eventos',
                'price_per_hour' => 200.00,
                'amenities' => ['wifi', 'projector', 'microphone', 'sound_system', 'air_conditioning', 'stage', 'recording_equipment'],
                'images' => ['auditorium-1.jpg', 'auditorium-2.jpg', 'auditorium-3.jpg'],
                'is_active' => true,
                'available_from' => '07:00:00',
                'available_until' => '22:00:00',
            ],
            [
                'name' => 'Sala de Conferencias',
                'description' => 'Amplia sala de conferencias con sistema de videoconferencia de última generación.',
                'type' => 'conference_room',
                'capacity' => 25,
                'location' => 'Piso 3, Edificio Principal',
                'price_per_hour' => 100.00,
                'amenities' => ['wifi', 'projector', 'video_conference', 'whiteboard', 'air_conditioning', 'coffee_service'],
                'images' => ['conference-room-1.jpg', 'conference-room-2.jpg'],
                'is_active' => true,
                'available_from' => '08:00:00',
                'available_until' => '20:00:00',
            ],
            [
                'name' => 'Sala de Capacitación',
                'description' => 'Sala equipada con computadoras para capacitaciones y talleres.',
                'type' => 'training_room',
                'capacity' => 20,
                'location' => 'Piso 2, Edificio Formación',
                'price_per_hour' => 80.00,
                'amenities' => ['wifi', 'computers', 'projector', 'whiteboard', 'air_conditioning'],
                'images' => ['training-room-1.jpg'],
                'is_active' => true,
                'available_from' => '08:00:00',
                'available_until' => '18:00:00',
            ],
            [
                'name' => 'Salón de Eventos',
                'description' => 'Gran salón para eventos corporativos, celebraciones y reuniones masivas.',
                'type' => 'event_hall',
                'capacity' => 200,
                'location' => 'Planta Baja, Edificio Eventos',
                'price_per_hour' => 350.00,
                'amenities' => ['wifi', 'sound_system', 'stage', 'catering_area', 'air_conditioning', 'parking'],
                'images' => ['event-hall-1.jpg', 'event-hall-2.jpg', 'event-hall-3.jpg'],
                'is_active' => true,
                'available_from' => '06:00:00',
                'available_until' => '23:00:00',
            ],
            [
                'name' => 'Oficina Temporal 1',
                'description' => 'Oficina privada para trabajo temporal o reuniones confidenciales.',
                'type' => 'office',
                'capacity' => 4,
                'location' => 'Piso 4, Edificio Principal',
                'price_per_hour' => 40.00,
                'amenities' => ['wifi', 'desk', 'phone', 'air_conditioning', 'coffee_service'],
                'images' => ['office-1.jpg'],
                'is_active' => true,
                'available_from' => '08:00:00',
                'available_until' => '20:00:00',
            ],
            [
                'name' => 'Sala Creativa',
                'description' => 'Espacio diseñado para sesiones de brainstorming y trabajo creativo.',
                'type' => 'meeting_room',
                'capacity' => 12,
                'location' => 'Piso 2, Edificio Innovación',
                'price_per_hour' => 60.00,
                'amenities' => ['wifi', 'whiteboard', 'post_it_wall', 'bean_bags', 'air_conditioning'],
                'images' => ['creative-room-1.jpg', 'creative-room-2.jpg'],
                'is_active' => true,
                'available_from' => '09:00:00',
                'available_until' => '19:00:00',
            ],
        ];

        foreach ($spaces as $space) {
            Space::create($space);
        }
    }
}
