<?php

namespace Database\Seeders;

use App\Models\ScoreRule;
use Illuminate\Database\Seeder;

class ScoreRuleSeeder extends Seeder
{
    public function run(): void
    {
        foreach (config('score_rules', []) as $category => $rules) {
            foreach ($rules as $rule) {
                ScoreRule::query()->updateOrCreate(
                    ['code' => $rule['code']],
                    [
                        'category' => $category,
                        'label' => $rule['label'],
                        'input_type' => $rule['input_type'],
                        'points' => $rule['points'],
                        'max_count' => $rule['max_count'],
                        'requires_file' => $rule['requires_file'],
                        'metadata_json' => $rule['metadata_json'],
                        'display_order' => $rule['display_order'],
                        'is_active' => $rule['is_active'],
                    ],
                );
            }
        }
    }
}
