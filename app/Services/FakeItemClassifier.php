<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;

class FakeItemClassifier implements ItemClassifier
{
    // Pick a plausible answer from the file name so offline demos and tests work
    public function classify(UploadedFile $image, array $categoryNames): array
    {
        $filename = strtolower($image->getClientOriginalName());

        if (str_contains($filename, 'cup')) {
            return $this->result([
                'name' => 'Ceramic coffee cup',
                'category' => $this->pick($categoryNames, 'Packaging'),
                'unit' => 'pcs',
                'item_type' => 'equipment',
                'brand' => null,
                'description' => 'White glazed ceramic cup with a curved handle, roughly 250 ml.',
                'expiry_date' => null,
                'confidence' => 0.87,
            ]);
        }

        if (str_contains($filename, 'bean')) {
            return $this->result([
                'name' => 'Coffee beans',
                'category' => $this->pick($categoryNames, 'Coffee'),
                'unit' => 'kg',
                'item_type' => 'food_ingredient',
                'brand' => null,
                'description' => 'Bag of dark-roasted whole coffee beans, 1 kg.',
                'expiry_date' => null,
                'confidence' => 0.82,
            ]);
        }

        if (str_contains($filename, 'milk') || str_contains($filename, 'carton')) {
            return $this->result([
                'name' => 'Milk carton',
                'category' => $this->pick($categoryNames, 'Dairy'),
                'unit' => 'litre',
                'item_type' => 'beverage',
                'brand' => null,
                'description' => 'One-litre carton of fresh milk.',
                'expiry_date' => null,
                'confidence' => 0.8,
            ]);
        }

        return $this->result([
            'name' => 'Café item',
            'category' => null,
            'unit' => 'pcs',
            'item_type' => 'other',
            'brand' => null,
            'description' => 'An item used in the café.',
            'expiry_date' => null,
            'confidence' => 0.4,
        ]);
    }

    // Return the category name if it exists, otherwise suggest it as a new one
    private function pick(array $names, string $preferred): ?string
    {
        return in_array($preferred, $names, true) ? $preferred : null;
    }

    // Shape the answer the same way the real driver does
    private function result(array $data): array
    {
        return $data + ['suggested_new_category' => null];
    }
}
