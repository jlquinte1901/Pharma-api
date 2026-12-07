<?php

declare(strict_types=1);

/**
 * Curated development catalog. This is not a clinical reference or an exhaustive
 * formulary; it exists to exercise matching, search, and suggestions locally.
 *
 * @return array{medicines: array<int, array<string, mixed>>, products: array<int, array<string, mixed>>, aliases: array<int, array<string, mixed>>}
 */
$single = static fn (string $name, string $form, float $strength, string $unit, ?bool $prescription = null): array => [
    'generic_name' => $name,
    'dosage_form' => $form,
    'ingredients' => [['name' => $name, 'value' => $strength, 'unit' => $unit]],
    'is_prescription_only' => $prescription,
];

$combo = static fn (string $name, string $form, array $ingredients, ?bool $prescription = null): array => [
    'generic_name' => $name,
    'dosage_form' => $form,
    'ingredients' => $ingredients,
    'is_prescription_only' => $prescription,
];

return [
    'medicines' => [
        // Analgesics / antipyretics / NSAIDs
        $single('Paracetamol', 'tablet', 500, 'mg', false),
        $single('Paracetamol', 'tablet', 250, 'mg', false),
        $single('Paracetamol', 'syrup', 120, 'mg/5ml', false),
        $single('Paracetamol', 'drops', 100, 'mg/ml', false),
        $single('Ibuprofen', 'tablet', 200, 'mg', false),
        $single('Ibuprofen', 'tablet', 400, 'mg', false),
        $single('Ibuprofen', 'suspension', 100, 'mg/5ml', false),
        $single('Mefenamic Acid', 'tablet', 500, 'mg', true),
        $single('Mefenamic Acid', 'capsule', 250, 'mg', true),
        $single('Mefenamic Acid', 'suspension', 50, 'mg/5ml', true),
        $single('Aspirin', 'tablet', 80, 'mg', false),
        $single('Aspirin', 'tablet', 325, 'mg', false),
        $single('Diclofenac', 'tablet', 50, 'mg', true),
        $single('Diclofenac', 'gel', 1, '%', true),
        $single('Celecoxib', 'capsule', 200, 'mg', true),
        $single('Tramadol', 'capsule', 50, 'mg', true),
        $single('Ketorolac', 'injection', 30, 'mg', true),

        // Antibiotics / anti-infectives
        $single('Amoxicillin', 'capsule', 250, 'mg', true),
        $single('Amoxicillin', 'capsule', 500, 'mg', true),
        $single('Amoxicillin', 'suspension', 125, 'mg/5ml', true),
        $single('Amoxicillin', 'suspension', 250, 'mg/5ml', true),
        $combo('Amoxicillin + Clavulanic Acid', 'tablet', [
            ['name' => 'Amoxicillin', 'value' => 500, 'unit' => 'mg'],
            ['name' => 'Clavulanic Acid', 'value' => 125, 'unit' => 'mg'],
        ], true),
        $combo('Amoxicillin + Clavulanic Acid', 'suspension', [
            ['name' => 'Amoxicillin', 'value' => 250, 'unit' => 'mg/5ml'],
            ['name' => 'Clavulanic Acid', 'value' => 62.5, 'unit' => 'mg/5ml'],
        ], true),
        $single('Ampicillin', 'capsule', 500, 'mg', true),
        $single('Azithromycin', 'tablet', 250, 'mg', true),
        $single('Azithromycin', 'tablet', 500, 'mg', true),
        $single('Clarithromycin', 'tablet', 500, 'mg', true),
        $single('Cefalexin', 'capsule', 500, 'mg', true),
        $single('Cefuroxime', 'tablet', 500, 'mg', true),
        $single('Cefixime', 'capsule', 200, 'mg', true),
        $single('Ceftriaxone', 'injection', 1, 'g', true),
        $single('Cefazolin', 'injection', 1, 'g', true),
        $single('Ciprofloxacin', 'tablet', 500, 'mg', true),
        $single('Levofloxacin', 'tablet', 500, 'mg', true),
        $single('Metronidazole', 'tablet', 500, 'mg', true),
        $single('Doxycycline', 'capsule', 100, 'mg', true),
        $single('Tetracycline', 'capsule', 250, 'mg', true),
        $single('Clindamycin', 'capsule', 300, 'mg', true),
        $single('Erythromycin', 'tablet', 500, 'mg', true),
        $combo('Sulfamethoxazole + Trimethoprim', 'tablet', [
            ['name' => 'Sulfamethoxazole', 'value' => 400, 'unit' => 'mg'],
            ['name' => 'Trimethoprim', 'value' => 80, 'unit' => 'mg'],
        ], true),
        $combo('Sulfamethoxazole + Trimethoprim', 'suspension', [
            ['name' => 'Sulfamethoxazole', 'value' => 200, 'unit' => 'mg/5ml'],
            ['name' => 'Trimethoprim', 'value' => 40, 'unit' => 'mg/5ml'],
        ], true),
        $single('Gentamicin', 'injection', 80, 'mg', true),
        $single('Amikacin', 'injection', 500, 'mg', true),
        $single('Meropenem', 'injection', 500, 'mg', true),
        $single('Vancomycin', 'injection', 500, 'mg', true),
        $single('Nitrofurantoin', 'capsule', 100, 'mg', true),
        $single('Fosfomycin', 'sachet', 3, 'g', true),
        $single('Cloxacillin', 'capsule', 500, 'mg', true),

        // Antifungal / antiviral / antiparasitic
        $single('Fluconazole', 'capsule', 150, 'mg', true),
        $single('Ketoconazole', 'tablet', 200, 'mg', true),
        $single('Clotrimazole', 'cream', 1, '%', false),
        $single('Nystatin', 'suspension', 100000, 'iu/ml', true),
        $single('Acyclovir', 'tablet', 400, 'mg', true),
        $single('Oseltamivir', 'capsule', 75, 'mg', true),
        $single('Albendazole', 'tablet', 400, 'mg', false),
        $single('Mebendazole', 'tablet', 500, 'mg', false),
        $single('Permethrin', 'cream', 5, '%', true),

        // Gastrointestinal
        $single('Omeprazole', 'capsule', 20, 'mg', false),
        $single('Esomeprazole', 'tablet', 40, 'mg', true),
        $single('Pantoprazole', 'tablet', 40, 'mg', true),
        $single('Famotidine', 'tablet', 20, 'mg', false),
        $combo('Aluminum Hydroxide + Magnesium Hydroxide', 'suspension', [
            ['name' => 'Aluminum Hydroxide', 'value' => 200, 'unit' => 'mg/5ml'],
            ['name' => 'Magnesium Hydroxide', 'value' => 200, 'unit' => 'mg/5ml'],
        ], false),
        $single('Metoclopramide', 'tablet', 10, 'mg', true),
        $single('Domperidone', 'tablet', 10, 'mg', true),
        $single('Ondansetron', 'tablet', 4, 'mg', true),
        $single('Loperamide', 'capsule', 2, 'mg', false),
        $single('Bisacodyl', 'tablet', 5, 'mg', false),
        $single('Lactulose', 'syrup', 10, 'g/15ml', false),
        $single('Simethicone', 'tablet', 40, 'mg', false),
        $single('Hyoscine', 'tablet', 10, 'mg', true),
        $single('Dicyclomine', 'tablet', 10, 'mg', true),

        // Cardiovascular
        $single('Amlodipine', 'tablet', 5, 'mg', true),
        $single('Amlodipine', 'tablet', 10, 'mg', true),
        $single('Losartan', 'tablet', 50, 'mg', true),
        $single('Losartan', 'tablet', 100, 'mg', true),
        $single('Valsartan', 'tablet', 80, 'mg', true),
        $single('Telmisartan', 'tablet', 40, 'mg', true),
        $single('Metoprolol', 'tablet', 50, 'mg', true),
        $single('Bisoprolol', 'tablet', 5, 'mg', true),
        $single('Atenolol', 'tablet', 50, 'mg', true),
        $single('Carvedilol', 'tablet', 6.25, 'mg', true),
        $single('Hydrochlorothiazide', 'tablet', 25, 'mg', true),
        $single('Furosemide', 'tablet', 40, 'mg', true),
        $single('Spironolactone', 'tablet', 25, 'mg', true),
        $single('Enalapril', 'tablet', 5, 'mg', true),
        $single('Captopril', 'tablet', 25, 'mg', true),
        $single('Simvastatin', 'tablet', 20, 'mg', true),
        $single('Atorvastatin', 'tablet', 20, 'mg', true),
        $single('Rosuvastatin', 'tablet', 10, 'mg', true),
        $single('Clopidogrel', 'tablet', 75, 'mg', true),
        $single('Warfarin', 'tablet', 5, 'mg', true),
        $combo('Amlodipine + Valsartan', 'tablet', [
            ['name' => 'Amlodipine', 'value' => 5, 'unit' => 'mg'],
            ['name' => 'Valsartan', 'value' => 80, 'unit' => 'mg'],
        ], true),

        // Diabetes / endocrine
        $single('Metformin', 'tablet', 500, 'mg', true),
        $single('Metformin', 'tablet', 850, 'mg', true),
        $single('Glimepiride', 'tablet', 2, 'mg', true),
        $single('Gliclazide', 'tablet', 80, 'mg', true),
        $single('Levothyroxine', 'tablet', 50, 'mcg', true),
        $single('Prednisone', 'tablet', 5, 'mg', true),
        $single('Prednisolone', 'tablet', 5, 'mg', true),
        $single('Dexamethasone', 'tablet', 0.5, 'mg', true),

        // Respiratory / allergy
        $single('Cetirizine', 'tablet', 10, 'mg', false),
        $single('Cetirizine', 'syrup', 5, 'mg/5ml', false),
        $single('Loratadine', 'tablet', 10, 'mg', false),
        $single('Diphenhydramine', 'capsule', 25, 'mg', false),
        $single('Chlorpheniramine', 'tablet', 4, 'mg', false),
        $single('Salbutamol', 'tablet', 2, 'mg', true),
        $single('Salbutamol', 'inhaler', 100, 'mcg/dose', true),
        $single('Montelukast', 'tablet', 10, 'mg', true),
        $single('Budesonide', 'inhaler', 200, 'mcg/dose', true),
        $single('Theophylline', 'tablet', 300, 'mg', true),
        $single('Guaifenesin', 'syrup', 100, 'mg/5ml', false),
        $single('Dextromethorphan', 'syrup', 15, 'mg/5ml', false),
        $single('Carbocisteine', 'capsule', 500, 'mg', false),
        $combo('Salbutamol + Guaifenesin', 'syrup', [
            ['name' => 'Salbutamol', 'value' => 2, 'unit' => 'mg/5ml'],
            ['name' => 'Guaifenesin', 'value' => 100, 'unit' => 'mg/5ml'],
        ], true),

        // Vitamins / minerals
        $single('Ferrous Sulfate', 'tablet', 325, 'mg', false),
        $single('Folic Acid', 'tablet', 5, 'mg', false),
        $single('Folic Acid', 'tablet', 400, 'mcg', false),
        $single('Ascorbic Acid', 'tablet', 500, 'mg', false),
        $single('Cholecalciferol', 'capsule', 1000, 'iu', false),
        $single('Calcium Carbonate', 'tablet', 500, 'mg', false),
        $single('Zinc Sulfate', 'tablet', 20, 'mg', false),
        $single('Pyridoxine', 'tablet', 10, 'mg', false),
        $single('Thiamine', 'tablet', 100, 'mg', false),
        $single('Cyanocobalamin', 'tablet', 500, 'mcg', false),
        $single('Vitamin E', 'capsule', 400, 'iu', false),
        $single('Vitamin A', 'capsule', 10000, 'iu', false),
        $combo('Ferrous Sulfate + Folic Acid', 'tablet', [
            ['name' => 'Ferrous Sulfate', 'value' => 325, 'unit' => 'mg'],
            ['name' => 'Folic Acid', 'value' => 400, 'unit' => 'mcg'],
        ], false),
        $combo('Calcium Carbonate + Cholecalciferol', 'tablet', [
            ['name' => 'Calcium Carbonate', 'value' => 500, 'unit' => 'mg'],
            ['name' => 'Cholecalciferol', 'value' => 200, 'unit' => 'iu'],
        ], false),

        // Topical / dermatology
        $single('Betamethasone', 'cream', 0.1, '%', true),
        $single('Mupirocin', 'ointment', 2, '%', true),
        $single('Fusidic Acid', 'cream', 2, '%', true),
        $single('Hydrocortisone', 'cream', 1, '%', false),
        $combo('Calamine + Zinc Oxide', 'lotion', [
            ['name' => 'Calamine', 'value' => 8, 'unit' => '%'],
            ['name' => 'Zinc Oxide', 'value' => 8, 'unit' => '%'],
        ], false),
        $single('Benzoyl Peroxide', 'gel', 5, '%', false),
        $single('Tretinoin', 'cream', 0.05, '%', true),

        // Neurology / psychiatry
        $single('Gabapentin', 'capsule', 300, 'mg', true),
        $single('Pregabalin', 'capsule', 75, 'mg', true),
        $single('Amitriptyline', 'tablet', 25, 'mg', true),
        $single('Sertraline', 'tablet', 50, 'mg', true),
        $single('Fluoxetine', 'capsule', 20, 'mg', true),
        $single('Risperidone', 'tablet', 2, 'mg', true),
        $single('Quetiapine', 'tablet', 25, 'mg', true),
        $single('Carbamazepine', 'tablet', 200, 'mg', true),
        $single('Valproic Acid', 'tablet', 500, 'mg', true),
        $single('Phenytoin', 'tablet', 100, 'mg', true),
        $single('Levetiracetam', 'tablet', 500, 'mg', true),
        $single('Donepezil', 'tablet', 5, 'mg', true),

        // Urology / rheumatology / other
        $single('Tamsulosin', 'capsule', 0.4, 'mg', true),
        $single('Finasteride', 'tablet', 5, 'mg', true),
        $single('Sildenafil', 'tablet', 50, 'mg', true),
        $single('Allopurinol', 'tablet', 100, 'mg', true),
        $single('Allopurinol', 'tablet', 300, 'mg', true),
        $single('Colchicine', 'tablet', 0.5, 'mg', true),
        $single('Methotrexate', 'tablet', 2.5, 'mg', true),
        $single('Hydroxychloroquine', 'tablet', 200, 'mg', true),
        $single('Tranexamic Acid', 'tablet', 500, 'mg', true),
        $single('Oxytocin', 'injection', 10, 'iu', true),
        $single('Enoxaparin', 'injection', 40, 'mg', true),
        $single('Heparin', 'injection', 5000, 'iu', true),
        $combo('Artemether + Lumefantrine', 'tablet', [
            ['name' => 'Artemether', 'value' => 20, 'unit' => 'mg'],
            ['name' => 'Lumefantrine', 'value' => 120, 'unit' => 'mg'],
        ], true),
        $single('Isoniazid', 'tablet', 400, 'mg', true),
        $single('Rifampicin', 'capsule', 600, 'mg', true),
        $single('Pyrazinamide', 'tablet', 500, 'mg', true),
        $single('Ethambutol', 'tablet', 400, 'mg', true),
    ],

    'products' => [
        [
            'medicine' => ['generic_name' => 'Paracetamol', 'dosage_form' => 'tablet', 'ingredients' => [['name' => 'Paracetamol', 'value' => 500, 'unit' => 'mg']]],
            'brand_name' => 'Biogesic',
            'pack_size' => 100,
            'pack_unit' => 'tablet',
        ],
        [
            'medicine' => ['generic_name' => 'Paracetamol', 'dosage_form' => 'syrup', 'ingredients' => [['name' => 'Paracetamol', 'value' => 120, 'unit' => 'mg/5ml']]],
            'brand_name' => 'Tempra',
            'pack_size' => 60,
            'pack_unit' => 'ml',
        ],
        [
            'medicine' => ['generic_name' => 'Ibuprofen', 'dosage_form' => 'tablet', 'ingredients' => [['name' => 'Ibuprofen', 'value' => 200, 'unit' => 'mg']]],
            'brand_name' => 'Medicol',
            'pack_size' => 100,
            'pack_unit' => 'tablet',
        ],
        [
            'medicine' => ['generic_name' => 'Mefenamic Acid', 'dosage_form' => 'tablet', 'ingredients' => [['name' => 'Mefenamic Acid', 'value' => 500, 'unit' => 'mg']]],
            'brand_name' => 'Dolfenal',
            'pack_size' => 100,
            'pack_unit' => 'tablet',
        ],
        [
            'medicine' => ['generic_name' => 'Amoxicillin', 'dosage_form' => 'capsule', 'ingredients' => [['name' => 'Amoxicillin', 'value' => 500, 'unit' => 'mg']]],
            'brand_name' => 'Amoxil',
            'pack_size' => 100,
            'pack_unit' => 'capsule',
        ],
        [
            'medicine' => ['generic_name' => 'Amoxicillin + Clavulanic Acid', 'dosage_form' => 'tablet', 'ingredients' => [['name' => 'Amoxicillin', 'value' => 500, 'unit' => 'mg'], ['name' => 'Clavulanic Acid', 'value' => 125, 'unit' => 'mg']]],
            'brand_name' => 'Augmentin',
            'pack_size' => 14,
            'pack_unit' => 'tablet',
        ],
        [
            'medicine' => ['generic_name' => 'Cetirizine', 'dosage_form' => 'tablet', 'ingredients' => [['name' => 'Cetirizine', 'value' => 10, 'unit' => 'mg']]],
            'brand_name' => 'Zyrtec',
            'pack_size' => 30,
            'pack_unit' => 'tablet',
        ],
        [
            'medicine' => ['generic_name' => 'Omeprazole', 'dosage_form' => 'capsule', 'ingredients' => [['name' => 'Omeprazole', 'value' => 20, 'unit' => 'mg']]],
            'brand_name' => 'Losec',
            'pack_size' => 28,
            'pack_unit' => 'capsule',
        ],
        [
            'medicine' => ['generic_name' => 'Salbutamol', 'dosage_form' => 'inhaler', 'ingredients' => [['name' => 'Salbutamol', 'value' => 100, 'unit' => 'mcg/dose']]],
            'brand_name' => 'Ventolin',
            'pack_size' => 200,
            'pack_unit' => 'dose',
        ],
        [
            'medicine' => ['generic_name' => 'Losartan', 'dosage_form' => 'tablet', 'ingredients' => [['name' => 'Losartan', 'value' => 50, 'unit' => 'mg']]],
            'brand_name' => 'Cozaar',
            'pack_size' => 30,
            'pack_unit' => 'tablet',
        ],
        [
            'medicine' => ['generic_name' => 'Metformin', 'dosage_form' => 'tablet', 'ingredients' => [['name' => 'Metformin', 'value' => 500, 'unit' => 'mg']]],
            'brand_name' => 'Glucophage',
            'pack_size' => 100,
            'pack_unit' => 'tablet',
        ],
    ],

    'aliases' => [
        [
            'medicine' => ['generic_name' => 'Paracetamol', 'dosage_form' => 'tablet', 'ingredients' => [['name' => 'Paracetamol', 'value' => 500, 'unit' => 'mg']]],
            'alias' => 'Acetaminophen',
        ],
        [
            'medicine' => ['generic_name' => 'Amoxicillin + Clavulanic Acid', 'dosage_form' => 'tablet', 'ingredients' => [['name' => 'Amoxicillin', 'value' => 500, 'unit' => 'mg'], ['name' => 'Clavulanic Acid', 'value' => 125, 'unit' => 'mg']]],
            'alias' => 'Co-amoxiclav',
        ],
        [
            'medicine' => ['generic_name' => 'Amoxicillin + Clavulanic Acid', 'dosage_form' => 'tablet', 'ingredients' => [['name' => 'Amoxicillin', 'value' => 500, 'unit' => 'mg'], ['name' => 'Clavulanic Acid', 'value' => 125, 'unit' => 'mg']]],
            'alias' => 'Amoxiclav',
        ],
        [
            'medicine' => ['generic_name' => 'Sulfamethoxazole + Trimethoprim', 'dosage_form' => 'tablet', 'ingredients' => [['name' => 'Sulfamethoxazole', 'value' => 400, 'unit' => 'mg'], ['name' => 'Trimethoprim', 'value' => 80, 'unit' => 'mg']]],
            'alias' => 'Cotrimoxazole',
        ],
        [
            'medicine' => ['generic_name' => 'Salbutamol', 'dosage_form' => 'tablet', 'ingredients' => [['name' => 'Salbutamol', 'value' => 2, 'unit' => 'mg']]],
            'alias' => 'Albuterol',
        ],
        [
            'medicine' => ['generic_name' => 'Furosemide', 'dosage_form' => 'tablet', 'ingredients' => [['name' => 'Furosemide', 'value' => 40, 'unit' => 'mg']]],
            'alias' => 'Frusemide',
        ],
        [
            'medicine' => ['generic_name' => 'Ascorbic Acid', 'dosage_form' => 'tablet', 'ingredients' => [['name' => 'Ascorbic Acid', 'value' => 500, 'unit' => 'mg']]],
            'alias' => 'Vitamin C',
        ],
        [
            'medicine' => ['generic_name' => 'Ferrous Sulfate', 'dosage_form' => 'tablet', 'ingredients' => [['name' => 'Ferrous Sulfate', 'value' => 325, 'unit' => 'mg']]],
            'alias' => 'Iron supplement',
        ],
    ],
];
