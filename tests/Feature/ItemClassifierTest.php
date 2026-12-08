<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use App\Services\AnthropicItemClassifier;
use App\Services\FakeItemClassifier;
use App\Services\ItemClassifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class ItemClassifierTest extends TestCase
{
    use RefreshDatabase;

    // The real driver needs a key; the default fake is exercised in its own test
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.ai_classifier.driver' => 'anthropic',
            'services.ai_classifier.key' => 'test-key',
        ]);
    }

    // A tool_use block from the API becomes the expected JSON
    public function test_api_tool_use_returns_expected_json(): void
    {
        Category::create(['name' => 'Coffee']);

        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'content' => [[
                    'type' => 'tool_use',
                    'name' => 'classify_item',
                    'input' => [
                        'name' => 'Coffee beans',
                        'category' => 'Coffee',
                        'suggested_new_category' => null,
                        'unit' => 'kg',
                        'item_type' => 'food_ingredient',
                        'brand' => 'Kedai',
                        'description' => 'Bag of dark-roasted beans, 1 kg.',
                        'expiry_date' => null,
                        'confidence' => 0.9,
                    ],
                ]],
            ]),
        ]);

        $response = $this->actingAs(User::factory()->create())
            ->postJson(route('items.classify'), ['image' => $this->fakeImage('beans.jpg')]);

        $response->assertOk()->assertJson([
            'name' => 'Coffee beans',
            'category' => 'Coffee',
            'unit' => 'kg',
            'confidence' => 0.9,
        ]);
    }

    // An unknown unit, category and bad date are cleaned to safe values
    public function test_invalid_values_are_cleaned(): void
    {
        Category::create(['name' => 'Coffee']);

        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'content' => [[
                    'type' => 'tool_use',
                    'name' => 'classify_item',
                    'input' => [
                        'name' => '  <b>Milk</b>  ',
                        'category' => 'Space food',
                        'unit' => 'barrel',
                        'item_type' => 'spaceship',
                        'description' => 'Carton.',
                        'expiry_date' => '2026-02-31',
                        'confidence' => 7,
                    ],
                ]],
            ]),
        ]);

        $response = $this->actingAs(User::factory()->create())
            ->postJson(route('items.classify'), ['image' => $this->fakeImage('milk.jpg')]);

        $response->assertOk()->assertJson([
            'name' => 'Milk',
            'category' => null,
            'unit' => 'pcs',
            'item_type' => 'other',
            'expiry_date' => null,
            'confidence' => 1,
        ]);
    }

    // A non-image upload is rejected before any AI call
    public function test_non_image_is_rejected(): void
    {
        Http::fake();

        $this->actingAs(User::factory()->create())
            ->postJson(route('items.classify'), ['image' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')])
            ->assertStatus(422)
            ->assertJsonValidationErrors('image');

        Http::assertNothingSent();
    }

    // An API 500 gives a friendly message, never a stack trace
    public function test_api_error_gives_friendly_message(): void
    {
        Http::fake(['api.anthropic.com/*' => Http::response(['error' => 'boom'], 500)]);

        $response = $this->actingAs(User::factory()->create())
            ->postJson(route('items.classify'), ['image' => $this->fakeImage('cup.jpg')]);

        $response->assertStatus(422);
        $this->assertStringContainsString('could not be analysed', $response->json('message'));
        $this->assertArrayNotHasKey('exception', $response->json());
    }

    // The fake driver works offline, keyed off the file name
    public function test_fake_driver_works_offline(): void
    {
        Category::create(['name' => 'Packaging']);
        $this->app->instance(ItemClassifier::class, new FakeItemClassifier());

        $response = $this->actingAs(User::factory()->create())
            ->postJson(route('items.classify'), ['image' => $this->fakeImage('coffee-cup.jpg')]);

        $response->assertOk()->assertJson([
            'name' => 'Ceramic coffee cup',
            'category' => 'Packaging',
            'unit' => 'pcs',
        ]);
    }

    // With the anthropic driver set but no key, the fake one is used
    public function test_missing_key_falls_back_to_fake(): void
    {
        config(['services.ai_classifier.key' => null]);

        $this->assertInstanceOf(FakeItemClassifier::class, app(ItemClassifier::class));
    }

    // Saving an item with a photo stores the file and the path
    // Requires the items.image_path / items.notes columns (purchase-orders migration)
    public function test_saving_item_stores_photo(): void
    {
        Storage::fake('public');

        $this->actingAs(User::factory()->create())->post(route('items.store'), [
            'name' => 'Coffee cup',
            'unit' => 'pcs',
            'quantity' => 3,
            'low_stock_level' => 1,
            'notes' => 'White ceramic.',
            'image' => $this->fakeImage('cup.jpg'),
        ])->assertRedirect(route('items.index'));

        $item = Item::where('name', 'Coffee cup')->firstOrFail();

        $this->assertNotNull($item->image_path);
        $this->assertSame('White ceramic.', $item->notes);
        Storage::disk('public')->assertExists($item->image_path);
    }

    // A real 1x1 PNG keeps the image mime type through fake()
    private function fakeImage(string $name): UploadedFile
    {
        $png = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
        );

        return UploadedFile::fake()->createWithContent($name, $png);
    }
}
