@extends('layouts.admin')

@section('content')
    <div class="container mx-auto p-4">
        <h1 class="text-2xl font-bold mb-4">Add New Product</h1>
        <form method="POST" action="{{ route('products.store') }}" class="bg-white rounded shadow p-6 max-w-lg mx-auto">
            @csrf
            <div class="mb-4">
                <label class="block mb-1 font-semibold">Product Name</label>
                <input type="text" name="name" class="border rounded px-3 py-2 w-full" required>
            </div>
            <div class="mb-4">
                <label class="block mb-1 font-semibold">SKU</label>
                <input type="text" name="sku" class="border rounded px-3 py-2 w-full" required>
            </div>
            <div class="mb-4">
                <label class="block mb-1 font-semibold">Price</label>
                <input type="number" name="price" step="0.01" class="border rounded px-3 py-2 w-full" required>
            </div>
            <div class="mb-4">
                <label class="block mb-1 font-semibold">Stock</label>
                <input type="number" name="stock" class="border rounded px-3 py-2 w-full" required>
            </div>
            <div class="mb-4">
                <label class="block mb-1 font-semibold">Description</label>
                <textarea name="description" class="border rounded px-3 py-2 w-full" rows="3"></textarea>
            </div>
            <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded">Save Product</button>
        </form>
    </div>
@endsection
