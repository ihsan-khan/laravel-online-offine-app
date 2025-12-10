@extends('layouts.admin')

@section('content')
    <div class="container mx-auto p-4">
        <h1 class="text-2xl font-bold mb-4">Product Details</h1>
        <div class="bg-white rounded shadow p-6 max-w-lg mx-auto">
            <div class="mb-2"><strong>Name:</strong> {{ $product->name }}</div>
            <div class="mb-2"><strong>SKU:</strong> {{ $product->sku }}</div>
            <div class="mb-2"><strong>Price:</strong> {{ $product->price }}</div>
            <div class="mb-2"><strong>Stock:</strong> {{ $product->stock }}</div>
            <div class="mb-2"><strong>Description:</strong> {{ $product->description }}</div>
            <div class="mt-4">
                <a href="{{ route('products.edit', $product) }}" class="bg-yellow-500 text-white px-4 py-2 rounded">Edit</a>
                <a href="{{ route('products.index') }}" class="bg-gray-500 text-white px-4 py-2 rounded">Back to List</a>
            </div>
        </div>
    </div>
@endsection
