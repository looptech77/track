<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\HeldSale;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class HeldSalesTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $product;
    protected $customer;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create();
        $this->product = Product::factory()->create([
            'price' => 10.00,
            'stock_quantity' => 100,
            'track_stock' => true
        ]);
        $this->customer = Customer::factory()->create();
    }

    /** @test */
    public function held_sale_is_deleted_when_resumed()
    {
        // Test the core functionality without HTTP layer
        $heldSale = HeldSale::create([
            'user_id' => $this->user->id,
            'sale_data' => [
                'cart' => [
                    $this->product->id => [
                        'product_id' => $this->product->id,
                        'name' => $this->product->name,
                        'price' => $this->product->price,
                        'quantity' => 2,
                        'total' => $this->product->price * 2
                    ]
                ],
                'customer_id' => $this->customer->id,
                'discount_amount' => 0,
                'tax_amount' => 0,
                'notes' => 'Test held sale'
            ]
        ]);

        // Verify held sale exists
        $this->assertDatabaseHas('held_sales', ['id' => $heldSale->id]);

        // Authenticate the user
        $this->actingAs($this->user);
        
        // Test the controller method directly
        $controller = new \App\Http\Controllers\POSController();
        
        // Call the resumeSale method directly
        $response = $controller->resumeSale($heldSale->id);
        $responseData = $response->getData(true);
        
        // Verify the response
        $this->assertTrue($responseData['success']);
        
        // Verify held sale is deleted after resuming
        $this->assertDatabaseMissing('held_sales', ['id' => $heldSale->id]);
    }

    /** @test */
    public function processing_sale_cleans_up_matching_held_sales()
    {
        // Create a held sale that matches what we'll process
        $cartData = [
            $this->product->id => [
                'product_id' => $this->product->id,
                'name' => $this->product->name,
                'price' => $this->product->price,
                'quantity' => 2,
                'total' => $this->product->price * 2
            ]
        ];

        $heldSale = HeldSale::create([
            'user_id' => $this->user->id,
            'sale_data' => [
                'cart' => $cartData,
                'customer_id' => $this->customer->id,
                'discount_amount' => 5.00,
                'tax_amount' => 2.00,
                'notes' => 'Test held sale'
            ]
        ]);

        // Authenticate the user
        $this->actingAs($this->user);
        
        // Test the cleanup method using reflection
        $controller = new \App\Http\Controllers\POSController();
        $reflection = new \ReflectionClass($controller);
        $method = $reflection->getMethod('cleanupMatchingHeldSales');
        $method->setAccessible(true);
        
        // Call the cleanup method with matching cart data
        $method->invoke($controller, $cartData, $this->customer->id, 5.00, 2.00);
        
        // Verify the matching held sale was cleaned up
        $this->assertDatabaseMissing('held_sales', ['id' => $heldSale->id]);
    }

    /** @test */
    public function non_matching_held_sales_are_not_deleted_during_processing()
    {
        // Create a held sale with different cart data
        $heldSaleCart = [
            $this->product->id => [
                'product_id' => $this->product->id,
                'name' => $this->product->name,
                'price' => $this->product->price,
                'quantity' => 3, // Different quantity
                'total' => $this->product->price * 3
            ]
        ];

        $heldSale = HeldSale::create([
            'user_id' => $this->user->id,
            'sale_data' => [
                'cart' => $heldSaleCart,
                'customer_id' => $this->customer->id,
                'discount_amount' => 10.00,
                'tax_amount' => 3.00,
                'notes' => 'Different held sale'
            ]
        ]);

        // Authenticate the user
        $this->actingAs($this->user);

        // Test cleanup with different cart data
        $currentCart = [
            $this->product->id => [
                'product_id' => $this->product->id,
                'name' => $this->product->name,
                'price' => $this->product->price,
                'quantity' => 1, // Different quantity
                'total' => $this->product->price
            ]
        ];

        $controller = new \App\Http\Controllers\POSController();
        $reflection = new \ReflectionClass($controller);
        $method = $reflection->getMethod('cleanupMatchingHeldSales');
        $method->setAccessible(true);
        
        // Call the cleanup method with non-matching cart data (different customer and amounts)
        $method->invoke($controller, $currentCart, $this->customer->id + 1, 0.00, 0.00);
        
        // Verify the non-matching held sale was NOT deleted
        $this->assertDatabaseHas('held_sales', ['id' => $heldSale->id]);
    }
}