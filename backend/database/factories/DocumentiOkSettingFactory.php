<?php

namespace Database\Factories;

use App\Models\DocumentiOkSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DocumentiOkSetting>
 */
class DocumentiOkSettingFactory extends Factory
{
    protected $model = DocumentiOkSetting::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'base_url' => 'https://archivio.test/api/v1',
            'token' => 'as_test_token_123456',
        ];
    }
}
