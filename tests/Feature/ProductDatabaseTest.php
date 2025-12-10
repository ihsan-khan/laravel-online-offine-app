<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use App\Models\Product;

class ProductDatabaseTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_stores_and_reads_product_in_mysql()
    {
        // Set connection to mysql
        config(['database.default' => 'mysql']);
        $product = Product::create([
            'name' => 'Online Product',
            'sku' => 'ONLINE123',
            'price' => 100,
            'stock' => 10,
            'description' => 'Test online',
        ]);
        $this->assertDatabaseHas('products', [
            'sku' => 'ONLINE123',
            'name' => 'Online Product',
        ], 'mysql');
    }

    /** @test */
    public function it_stores_and_reads_product_in_sqlite()
    {
        // Set connection to sqlite
        config(['database.default' => 'sqlite']);
        $product = Product::create([
            'name' => 'Offline Product',
            'sku' => 'OFFLINE123',
            'price' => 50,
            'stock' => 5,
            'description' => 'Test offline',
        ]);
        $this->assertDatabaseHas('products', [
            'sku' => 'OFFLINE123',
            'name' => 'Offline Product',
        ], 'sqlite');
    }
}
