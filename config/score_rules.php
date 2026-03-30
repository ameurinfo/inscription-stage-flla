<?php

use App\Enums\CandidateCategory;
use App\Enums\ScoreRuleInputType;

return [
    CandidateCategory::Professors->value => [
        [
            'code' => 'professors_research_publications',
            'label' => 'Research publications',
            'input_type' => ScoreRuleInputType::Number->value,
            'points' => 4,
            'max_count' => 5,
            'requires_file' => true,
            'metadata_json' => [
                'description' => 'Count of eligible research publications supported by evidence.',
                'unit' => 'publication',
            ],
            'display_order' => 10,
            'is_active' => true,
        ],
        [
            'code' => 'professors_international_supervision',
            'label' => 'International academic supervision',
            'input_type' => ScoreRuleInputType::Boolean->value,
            'points' => 6,
            'max_count' => 1,
            'requires_file' => true,
            'metadata_json' => [
                'description' => 'Candidate has supervised or coordinated international academic activity.',
            ],
            'display_order' => 20,
            'is_active' => true,
        ],
        [
            'code' => 'professors_language_level',
            'label' => 'Language proficiency level',
            'input_type' => ScoreRuleInputType::Select->value,
            'points' => 0,
            'max_count' => 1,
            'requires_file' => true,
            'metadata_json' => [
                'description' => 'Initial placeholder scale for language level scoring.',
                'options' => [
                    'b1' => ['label' => 'B1', 'points' => 2],
                    'b2' => ['label' => 'B2', 'points' => 4],
                    'c1' => ['label' => 'C1', 'points' => 6],
                    'c2' => ['label' => 'C2', 'points' => 8],
                ],
            ],
            'display_order' => 30,
            'is_active' => true,
        ],
    ],
    CandidateCategory::Assistants->value => [
        [
            'code' => 'assistants_training_relevance',
            'label' => 'Training relevance',
            'input_type' => ScoreRuleInputType::Boolean->value,
            'points' => 5,
            'max_count' => 1,
            'requires_file' => true,
            'metadata_json' => [
                'description' => 'Planned mobility clearly matches the assistant profile and institutional needs.',
            ],
            'display_order' => 10,
            'is_active' => true,
        ],
        [
            'code' => 'assistants_certifications_count',
            'label' => 'Relevant certifications',
            'input_type' => ScoreRuleInputType::Number->value,
            'points' => 3,
            'max_count' => 4,
            'requires_file' => true,
            'metadata_json' => [
                'description' => 'Count of relevant certifications or prior development activities.',
                'unit' => 'certification',
            ],
            'display_order' => 20,
            'is_active' => true,
        ],
        [
            'code' => 'assistants_language_level',
            'label' => 'Language proficiency level',
            'input_type' => ScoreRuleInputType::Select->value,
            'points' => 0,
            'max_count' => 1,
            'requires_file' => true,
            'metadata_json' => [
                'description' => 'Initial placeholder scale for language level scoring.',
                'options' => [
                    'a2' => ['label' => 'A2', 'points' => 1],
                    'b1' => ['label' => 'B1', 'points' => 3],
                    'b2' => ['label' => 'B2', 'points' => 5],
                    'c1' => ['label' => 'C1', 'points' => 7],
                ],
            ],
            'display_order' => 30,
            'is_active' => true,
        ],
    ],
    CandidateCategory::Admins->value => [
        [
            'code' => 'admins_service_seniority',
            'label' => 'Service seniority',
            'input_type' => ScoreRuleInputType::Number->value,
            'points' => 2,
            'max_count' => 10,
            'requires_file' => false,
            'metadata_json' => [
                'description' => 'Years of relevant administrative service.',
                'unit' => 'year',
            ],
            'display_order' => 10,
            'is_active' => true,
        ],
        [
            'code' => 'admins_role_alignment',
            'label' => 'Role alignment with mobility plan',
            'input_type' => ScoreRuleInputType::Boolean->value,
            'points' => 5,
            'max_count' => 1,
            'requires_file' => true,
            'metadata_json' => [
                'description' => 'Planned mobility is directly aligned with the applicant administrative role.',
            ],
            'display_order' => 20,
            'is_active' => true,
        ],
        [
            'code' => 'admins_language_level',
            'label' => 'Language proficiency level',
            'input_type' => ScoreRuleInputType::Select->value,
            'points' => 0,
            'max_count' => 1,
            'requires_file' => true,
            'metadata_json' => [
                'description' => 'Initial placeholder scale for language level scoring.',
                'options' => [
                    'a2' => ['label' => 'A2', 'points' => 1],
                    'b1' => ['label' => 'B1', 'points' => 2],
                    'b2' => ['label' => 'B2', 'points' => 4],
                    'c1' => ['label' => 'C1', 'points' => 6],
                ],
            ],
            'display_order' => 30,
            'is_active' => true,
        ],
    ],
];
