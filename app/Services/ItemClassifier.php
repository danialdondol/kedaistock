<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;

interface ItemClassifier
{
    // Suggest item details from a photo. Throws RuntimeException when the photo cannot be read.
    public function classify(UploadedFile $image, array $categoryNames): array;
}
