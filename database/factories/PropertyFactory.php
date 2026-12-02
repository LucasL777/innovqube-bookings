<?php

namespace Database\Factories;

use App\Models\Property;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Property>
 */
class PropertyFactory extends Factory
{
    protected $model = Property::class;

    public function definition(): array
    {
        $types = ['Villa', 'Loft', 'Studio', 'Appartement', 'Maison de ville', 'Chalet'];
        $amenities = [
            'vue mer', 'piscine privée', 'jardin arboré', 'terrasse plein sud',
            'proche des pistes', 'centre historique', 'calme absolu', 'poêle à bois',
        ];

        return [
            'name' => sprintf(
                '%s %s — %s',
                fake()->randomElement($types),
                fake('fr_FR')->lastName(),
                fake('fr_FR')->city()
            ),
            'description' => sprintf(
                'Logement de %d m² avec %s et %s. Idéal pour un séjour calme et confortable.',
                fake()->numberBetween(25, 180),
                fake()->randomElement($amenities),
                fake()->randomElement($amenities),
            ),
            'price_per_night' => fake()->numberBetween(6000, 35000) / 100,
            'capacity' => fake()->numberBetween(1, 8),
        ];
    }
}
