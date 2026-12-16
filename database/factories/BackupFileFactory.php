<?php

namespace Database\Factories;

use App\Enums\BackupFileStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

class BackupFileFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => $this->faker->slug().'-'.now()->format('YmdHis'),
            'size' => $this->faker->numberBetween(1000, 10000000),
            'status' => BackupFileStatus::CREATED,
        ];
    }
}
