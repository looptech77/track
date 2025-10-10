<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Product;
use App\Models\Category;
use App\Models\HeldSale;
use App\Http\Controllers\POSController;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;

class CartSyncTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $product;
    protected $category;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create();
        $this->category = Category::factory()->create();
        $this->product = Product::factory()->create([
            'category_id' => $this->category->id,
            'track_stock' => false
        ]);
    }

    /** @test */
    public function cart_is_restored_to_session_when_sale_is_resumed()
    {
        // Create a held sale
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
                'customer_id' => null,
                'discount_amount' => 0,
                'tax_amount' => 0,
                'notes' => 'Test held sale'
            ]
        ]);

        // Authenticate the user
        $this->actingAs($this->user);

        // Resume the held sale
        $controller = new POSController();
        $response = $controller->resumeSale($heldSale->id);
        $responseData = $response->getData(true);

        // Verify the response
        $this->assertTrue($responseData['success']);
        $this->assertEquals($cartData, $responseData['sale_data']['cart']);

        // Verify cart is restored to session
        $sessionCart = session('cart', []);
        $this->assertNotEmpty($sessionCart);
        $this->assertEquals($cartData, $sessionCart);
    }

    /** @test */
    public function get_cart_method_returns_session_cart()
    {
        // Set up cart in session
        $cartData = [
            $this->product->id => [
                'product_id' => $this->product->id,
                'name' => $this->product->name,
                'price' => $this->product->price,
                'quantity' => 1,
                'total' => $this->product->price
            ]
        ];

        session(['cart' => $cartData]);

        // Authenticate the user
        $this->actingAs($this->user);

        // Test getCart method
        $controller = new POSController();
        $response = $controller->getCart();
        $responseData = $response->getData(true);

        // Verify the response
        $this->assertTrue($responseData['success']);
        $this->assertEquals($cartData, $responseData['cart']);
        $this->assertEquals($this->product->price, $responseData['cart_total']);
    }

    /** @test */
    public function items_can_be_added_to_resumed_cart()
    {
        // Create a held sale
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
                'customer_id' => null,
                'discount_amount' => 0,
                'tax_amount' => 0,
                'notes' => 'Test held sale'
            ]
        ]);

        // Authenticate the user
        $this->actingAs($this->user);

        // Resume the held sale
        $controller = new POSController();
        $resumeResponse = $controller->resumeSale($heldSale->id);
        $this->assertTrue($resumeResponse->getData(true)['success']);

        // Add item to the resumed cart
        $request = new Request([
            'product_id' => $this->product->id,
            'quantity' => 1
        ]);

        $addResponse = $controller->addItem($request);
        $addData = $addResponse->getData(true);

        // Verify the item was added successfully
        $this->assertTrue($addData['success']);
        $this->assertEquals(3, $addData['cart'][$this->product->id]['quantity']); // 2 + 1
        $this->assertEquals($this->product->price * 3, $addData['cart'][$this->product->id]['total']);
    }
}