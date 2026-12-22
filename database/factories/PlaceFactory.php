<?php

namespace Database\Factories;

use App\Enums\Area;
use App\Enums\Category;
use App\Enums\PriceLevel;
use App\Models\Place;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Fake places for automatic tests only (never shown to real users).
 *
 * @extends Factory<Place>
 */
class PlaceFactory extends Factory
{
    public function definition(): array
    {
        $name = 'Test Place '.$this->faker->unique()->numberBetween(1, 99999);

        return [
            'slug' => str($name)->slug()->toString(),
            'category' => Category::Historic,
            'area' => Area::Fatih,
            'lat' => 41.0,
            'lng' => 28.97,
            'price_level' => PriceLevel::Low,
            'visit_minutes' => 60,
            'family_friendly' => false,
            'indoor' => false,
            'featured' => false,
            'name_ar' => 'مكان '.$name,
            'name_tr' => 'Mekan '.$name,
            'name_en' => $name,
            'summary_ar' => 'ملخص', 'summary_tr' => 'Özet', 'summary_en' => 'Summary',
            'description_ar' => 'وصف', 'description_tr' => 'Açıklama', 'description_en' => 'Description',
            'tip_ar' => 'نصيحة', 'tip_tr' => 'İpucu', 'tip_en' => 'Tip',
        ];
    }
}
