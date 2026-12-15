<?php

namespace Database\Factories;

use App\Enums\DocumentType;
use App\Models\Application;
use App\Models\ApplicationDocument;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ApplicationDocument>
 */
class ApplicationDocumentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $type = fake()->randomElement(DocumentType::cases());

        return [
            'application_id' => Application::factory(),
            'type' => $type,
            'path' => 'berkas/'.Str::lower((string) Str::ulid()).'/'.$type->value.'.jpg',
            'original_name' => $type->value.'.jpg',
            'mime' => 'image/jpeg',
            'size_bytes' => fake()->numberBetween(80_000, 900_000),
        ];
    }
}
