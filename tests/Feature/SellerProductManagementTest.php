<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SellerProductManagementTest extends TestCase
{
    use RefreshDatabase;

    private function makeSeller(string $email): User
    {
        $user = User::create([
            'name' => 'Seller '.$email,
            'email' => $email,
            'password' => Hash::make('password'),
            'role' => 'seller',
        ]);
        $user->sellerProfile()->create([
            'seller_type' => 'individual',
            'legal_name' => $user->name,
            'display_name' => $user->name,
            'contact_email' => $user->email,
            'status' => 'verified',
            'verification_source' => 'manual_review',
            'verified_at' => now(),
        ]);
        return $user;
    }

    private function makeProduct(User $seller, array $attrs = []): Product
    {
        return Product::create(array_merge([
            'seller_id' => $seller->id,
            'title' => 'Original Title',
            'description' => 'Original description',
            'price' => 100,
            'condition' => 'new',
            'image' => null,
        ], $attrs));
    }

    public function test_owner_can_open_edit_page_with_current_values(): void
    {
        $seller = $this->makeSeller('owner@test.test');
        $product = $this->makeProduct($seller, ['price' => 250]);

        $this->actingAs($seller)->get(route('products.edit', $product))
            ->assertOk()
            ->assertSee('Original Title')
            ->assertSee('250');
    }

    public function test_owner_edit_without_new_image_preserves_existing_image(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('products/old.jpg', 'old-image-bytes');
        $seller = $this->makeSeller('owner@test.test');
        $product = $this->makeProduct($seller, ['image' => 'products/old.jpg']);

        $this->actingAs($seller)->put(route('products.update', $product), [
            'title' => 'Updated Title',
            'description' => 'Updated description',
            'price' => 300,
            'condition' => 'used',
        ])->assertRedirect();

        $product->refresh();
        $this->assertSame('Updated Title', $product->title);
        $this->assertSame('Updated description', $product->description);
        $this->assertEquals(300.0, (float) $product->price);
        $this->assertSame('used', $product->condition);
        $this->assertSame('products/old.jpg', $product->image, 'Existing image must be preserved when no new image is uploaded');
        Storage::disk('public')->assertExists('products/old.jpg');
    }

    public function test_owner_edit_with_new_image_replaces_and_deletes_old(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('products/old.jpg', 'old-image-bytes');
        $seller = $this->makeSeller('owner@test.test');
        $product = $this->makeProduct($seller, ['image' => 'products/old.jpg']);

        $this->actingAs($seller)->put(route('products.update', $product), [
            'title' => 'With New Image',
            'description' => 'Desc',
            'price' => 42,
            'condition' => 'new',
            'image' => UploadedFile::fake()->create('new.jpg', 12, 'image/jpeg'),
        ])->assertRedirect();

        $product->refresh();
        $this->assertSame('With New Image', $product->title);
        $this->assertNotSame('products/old.jpg', $product->image);
        Storage::disk('public')->assertExists($product->image);
        Storage::disk('public')->assertMissing('products/old.jpg');
    }

    public function test_other_seller_cannot_view_or_update_product(): void
    {
        $owner = $this->makeSeller('owner@test.test');
        $other = $this->makeSeller('other@test.test');
        $product = $this->makeProduct($owner);

        $this->actingAs($other)->get(route('products.edit', $product))->assertForbidden();
        $this->actingAs($other)->put(route('products.update', $product), [
            'title' => 'Hijacked',
            'description' => 'Hijacked',
            'price' => 1,
            'condition' => 'new',
        ])->assertForbidden();

        $this->assertSame('Original Title', $product->fresh()->title);
    }

    public function test_buyer_cannot_view_edit_page(): void
    {
        $seller = $this->makeSeller('owner@test.test');
        $buyer = User::create([
            'name' => 'Buyer', 'email' => 'buyer@test.test',
            'password' => Hash::make('password'), 'role' => 'buyer',
        ]);
        $product = $this->makeProduct($seller);

        $this->actingAs($buyer)->get(route('products.edit', $product))->assertForbidden();
    }

    public function test_my_products_index_shows_edit_and_delete_only_for_owner_products(): void
    {
        $seller = $this->makeSeller('owner@test.test');
        $product = $this->makeProduct($seller);

        $response = $this->actingAs($seller)->get(route('products.index'))->assertOk();
        $response->assertSee(route('products.edit', $product), false);
        $response->assertSee('data-confirm', false);
        $response->assertSee('Original Title');
    }

    public function test_sample_product_cannot_be_edited_even_by_its_seller(): void
    {
        $seller = $this->makeSeller('owner@test.test');
        $product = $this->makeProduct($seller, ['is_sample' => true, 'title' => 'Sample P']);

        $this->actingAs($seller)->get(route('products.edit', $product))->assertForbidden();
    }

    public function test_owner_can_edit_category_and_quantity(): void
    {
        $seller = $this->makeSeller('owner@test.test');
        $product = $this->makeProduct($seller, ['category' => 'Old Category', 'quantity' => 3]);

        $this->actingAs($seller)->put(route('products.update', $product), [
            'title' => 'Original Title',
            'description' => 'Original description',
            'price' => 100,
            'condition' => 'new',
            'category' => 'Skincare',
            'quantity' => 7,
        ])->assertRedirect();

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'category' => 'Skincare',
            'quantity' => 7,
        ]);

        $this->actingAs($seller)->get(route('products.index'))
            ->assertOk()
            ->assertSee('Skincare')
            ->assertSee('Quantity: 7');

        $this->actingAs($seller)->get(route('products.edit', $product))
            ->assertOk()
            ->assertSee('Skincare')
            ->assertSee('value="7"', false);
    }

    public function test_quantity_must_be_zero_or_positive(): void
    {
        $seller = $this->makeSeller('owner@test.test');
        $product = $this->makeProduct($seller, ['quantity' => 5]);

        $this->actingAs($seller)->put(route('products.update', $product), [
            'title' => 'Original Title',
            'description' => 'Original description',
            'price' => 100,
            'condition' => 'new',
            'quantity' => -1,
        ])->assertSessionHasErrors('quantity');

        $this->assertSame(5, $product->fresh()->quantity);
    }

    public function test_store_still_creates_product(): void
    {
        $seller = $this->makeSeller('owner@test.test');

        $this->actingAs($seller)->post(route('products.store'), [
            'title' => 'Brand New',
            'description' => 'Fresh product',
            'price' => 99,
            'condition' => 'new',
            'category' => 'Makeup',
            'quantity' => 12,
        ])->assertRedirect();

        $this->assertDatabaseHas('products', [
            'seller_id' => $seller->id,
            'title' => 'Brand New',
            'price' => 99,
            'category' => 'Makeup',
            'quantity' => 12,
        ]);
    }
}
