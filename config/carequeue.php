<?php

return [
    'frontend_url' => env('CAREQUEUE_FRONTEND_URL', env('APP_URL')),

    'admin_invite' => [
        'expires_hours' => (int) env('CAREQUEUE_ADMIN_INVITE_EXPIRES_HOURS', 48),
    ],

    'chat' => [
        'persona_name' => env('CAREQUEUE_CHAT_PERSONA_NAME', 'Baymax'),
        'fallback_reply' => 'I can help collect your symptoms to find an appropriate doctor. What symptoms are you experiencing?',
        'non_medical_reply' => 'I can only help with health-related concerns and finding an appropriate doctor. What symptoms or health issue are you experiencing?',
        'history_limit' => (int) env('CAREQUEUE_CHAT_HISTORY_LIMIT', 20),
        'timeout_seconds' => (int) env('CAREQUEUE_CHAT_TIMEOUT_SECONDS', 20),
        'temperature' => (float) env('CAREQUEUE_CHAT_TEMPERATURE', 0.4),
        'medical_keywords' => [
            'pain', 'fever', 'cough', 'sore throat', 'headache', 'dizzy', 'nausea', 'vomit',
            'diarrhea', 'rash', 'itch', 'shortness of breath', 'breathing', 'chest', 'stomach',
            'injury', 'bleeding', 'burn', 'swelling', 'infection',
        ],
    ],

    'triage' => [
        'auto_min_symptoms' => (int) env('CAREQUEUE_TRIAGE_AUTO_MIN_SYMPTOMS', 3),
        'auto_confidence_threshold' => (float) env('CAREQUEUE_TRIAGE_AUTO_CONFIDENCE_THRESHOLD', 0.70),
        'max_specialties' => (int) env('CAREQUEUE_TRIAGE_MAX_SPECIALTIES', 3),
        // Fallback depends on age: adults use fallback_specialization_name, minors use fallback_specialization_name_child.
        // child_age_max is aligned with guardian-contact rules (<= 17 treated as a child/minor for routing).
        'child_age_max' => (int) env('CAREQUEUE_CHILD_AGE_MAX', 17),
        'fallback_specialization_name' => env('CAREQUEUE_TRIAGE_FALLBACK_SPECIALIZATION', 'Internal Medicine'),
        'fallback_specialization_name_child' => env('CAREQUEUE_TRIAGE_FALLBACK_SPECIALIZATION_CHILD', 'Pediatrics'),

        // If deterministic keyword matching yields no specialties, optionally ask the LLM to
        // pick from the DB specialization list. Deterministic routing remains the default.
        'enable_llm_specialty_fallback' => (bool) env('CAREQUEUE_TRIAGE_ENABLE_LLM_SPECIALTY_FALLBACK', false),
        'llm_specialty_min_confidence' => (float) env('CAREQUEUE_TRIAGE_LLM_SPECIALTY_MIN_CONFIDENCE', 0.60),
        'symptom_synonyms' => [
            'sob'                 => 'shortness of breath',
            'breathlessness'      => 'shortness of breath',
            'tummy ache'          => 'abdominal pain',
            'stomach ache'        => 'abdominal pain',
            'high temperature'    => 'fever',
            'emotional heartache' => 'emotional distress',
            'heartbreak'          => 'emotional distress',
            'broken heart'        => 'emotional distress',
        ],
        'specialty_keywords' => [
            'Cardiology' => [
                'chest pain', 'chest tightness', 'chest pressure', 'palpitations',
                'heart', 'irregular heartbeat', 'racing heart', 'shortness of breath',
                'swollen ankles',
            ],
            'Pulmonology' => [
                'shortness of breath', 'difficulty breathing', 'cough', 'wheezing',
                'asthma', 'phlegm', 'sputum', 'tuberculosis',
            ],
            'Neurology' => [
                'headache', 'migraine', 'seizure', 'numbness', 'tremor',
                'dizziness', 'memory loss', 'confusion', 'fainting',
            ],
            'Dermatology' => [
                'rash', 'itch', 'hives', 'skin lesion', 'acne', 'eczema',
                'blisters', 'peeling', 'skin redness',
            ],
            'Gastroenterology' => [
                'abdominal pain', 'stomach pain', 'vomiting', 'nausea', 'diarrhea',
                'constipation', 'bloating', 'heartburn', 'acid reflux', 'blood in stool',
                'indigestion',
            ],
            'Internal Medicine' => [
                'fever', 'chills', 'body ache', 'fatigue', 'general weakness',
                'headache', 'diarrhea', 'nausea', 'vomiting', 'loss of appetite',
                'weight loss', 'night sweats',
            ],
            'Ear, Nose & Throat' => [
                'ear pain', 'earache', 'hearing loss', 'ringing in ear', 'sore throat',
                'hoarseness', 'runny nose', 'nasal congestion', 'loss of smell',
                'tonsil', 'snoring', 'nosebleed',
            ],
            'Orthopedic Surgery' => [
                'joint pain', 'knee pain', 'back pain', 'bone pain', 'fracture',
                'sprain', 'muscle pain', 'shoulder pain', 'hip pain', 'neck pain',
                'swollen joint', 'stiffness',
            ],
            'Urology' => [
                'painful urination', 'burning urination', 'frequent urination',
                'blood in urine', 'kidney stone', 'bladder pain', 'prostate',
                'difficulty urinating',
            ],
            'Psychiatry' => [
                'anxiety', 'depression', 'panic attack', 'insomnia', 'hallucination',
                'mood swings', 'suicidal', 'stress', 'trauma', 'mental health',
                'bipolar', 'psychosis', 'self harm',
                'emotional distress', 'grief', 'heartbreak', 'emotional pain',
                'sadness', 'loneliness', 'emotional heartache',
            ],
            'Ophthalmology' => [
                'eye pain', 'red eye', 'blurred vision', 'double vision', 'eye discharge',
                'itchy eyes', 'watery eyes', 'eye swelling', 'loss of vision',
            ],
            'Obstetrics & Gynecology' => [
                'menstrual pain', 'irregular period', 'missed period', 'vaginal discharge',
                'pelvic pain', 'pregnancy', 'breast pain', 'abnormal bleeding',
            ],
            'Family Medicine' => [
                'routine checkup', 'general checkup', 'annual physical', 'wellness',
                'vaccination', 'immunization', 'cold', 'flu', 'minor illness',
            ],
            'Pediatrics' => [
                'child', 'infant', 'baby', 'toddler', 'newborn', 'pediatric',
            ],
            'Dentistry' => [
                'toothache', 'tooth pain', 'gum pain', 'gum bleeding', 'dental',
                'tooth decay', 'cavity', 'jaw pain',
            ],
            'General Surgery' => [
                'appendix pain', 'hernia', 'gallbladder', 'abdominal mass',
                'lump', 'abscess', 'wound infection',
            ],
            'Im - Endocrinology' => [
                'diabetes', 'high blood sugar', 'thyroid', 'goiter', 'hormone imbalance',
                'weight gain', 'excessive thirst',
            ],
            'Im - Nephrology' => [
                'kidney pain', 'kidney stone', 'swollen legs', 'swollen feet',
                'foamy urine', 'decreased urine',
            ],
            'Infectious Specialist' => [
                'dengue', 'malaria', 'tuberculosis', 'hepatitis', 'hiv',
                'fever', 'infection', 'tropical disease',
            ],
            'Physical Medicine & Rehabilitation' => [
                'rehabilitation', 'stroke recovery', 'physical therapy', 'paralysis',
                'mobility', 'post surgery recovery',
            ],
        ],

        'specialty_name_aliases' => [
            'General Doctor'       => 'Gen Doctor',
            'General Practitioner' => 'Gen Doctor',
            'GP'                   => 'Gen Doctor',
        ],
    ],

    'routing' => [
        'max_doctors' => (int) env('CAREQUEUE_ROUTING_MAX_DOCTORS', 5),
    ],
];
