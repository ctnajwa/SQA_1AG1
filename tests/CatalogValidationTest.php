<?php

use PHPUnit\Framework\TestCase;

final class CatalogValidationTest extends TestCase
{
    /**
     * Validate cake catalog input data before saving to the database.
     * Returns an associative array of field => error message (empty if valid).
     */
    private function validateCakeInput(array $data): array
    {
        $errors = [];

        $name = trim((string) ($data['product_name'] ?? ''));
        if ($name === '') {
            $errors['product_name'] = 'Cake name is required.';
        }

        $category = trim((string) ($data['category'] ?? ''));
        if ($category === '') {
            $errors['category'] = 'Category is required.';
        }

        $price = $data['price'] ?? null;
        if ($price === null || $price === '' || !is_numeric($price) || (float) $price <= 0) {
            $errors['price'] = 'Price must be a valid number greater than 0.';
        }

        $stock = $data['stock_quantity'] ?? null;
        if ($stock === null || $stock === '' || filter_var($stock, FILTER_VALIDATE_INT) === false || (int) $stock < 0) {
            $errors['stock_quantity'] = 'Stock quantity must be a whole number of 0 or more.';
        }

        $imageName = strtolower(trim((string) ($data['image_name'] ?? '')));
        if ($imageName !== '') {
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
            $extension = pathinfo($imageName, PATHINFO_EXTENSION);
            if (!in_array($extension, $allowedExtensions, true)) {
                $errors['image_name'] = 'Only JPG, JPEG, PNG, and WEBP images are allowed.';
            }
        }

        return $errors;
    }

    public function testValidCakeProductPassesValidation(): void
    {
        $input = [
            'product_name'   => 'Pandan Cheese Cake',
            'category'       => 'Cheesecake',
            'price'          => '20.00',
            'stock_quantity' => 25,
            'image_name'     => 'pandan_cheese.jpeg',
        ];

        $errors = $this->validateCakeInput($input);

        $this->assertEmpty($errors);
    }

    public function testMissingStockQuantityFailsValidation(): void
    {
        $input = [
            'product_name'   => 'Pandan Cheese Cake',
            'category'       => 'Cheesecake',
            'price'          => '20.00',
            'stock_quantity' => '',
            'image_name'     => 'pandan_cheese.jpeg',
        ];

        $errors = $this->validateCakeInput($input);

        $this->assertArrayHasKey('stock_quantity', $errors);
    }

    public function testNegativeOrNonNumericPriceFailsValidation(): void
    {
        $negativeInput = [
            'product_name'   => 'Chocolate Fudge Cake',
            'category'       => 'Birthday Cake',
            'price'          => '-15.00',
            'stock_quantity' => 3,
            'image_name'     => 'choco_fudge.jpg',
        ];

        $nonNumericInput = [
            'product_name'   => 'Chocolate Fudge Cake',
            'category'       => 'Birthday Cake',
            'price'          => 'abc',
            'stock_quantity' => 3,
            'image_name'     => 'choco_fudge.jpg',
        ];

        $this->assertArrayHasKey('price', $this->validateCakeInput($negativeInput));
        $this->assertArrayHasKey('price', $this->validateCakeInput($nonNumericInput));
    }

    public function testDisallowedImageExtensionFailsValidation(): void
    {
        $input = [
            'product_name'   => 'Strawberry Cheesecake',
            'category'       => 'Cheesecake',
            'price'          => '120.00',
            'stock_quantity' => 5,
            'image_name'     => 'payload.php',
        ];

        $errors = $this->validateCakeInput($input);

        $this->assertArrayHasKey('image_name', $errors);
    }
}