@extends('layouts.admin')

@section('content')
    <div class="container mx-auto p-4">
        <h1 class="text-2xl font-bold mb-4">Product List</h1>
        @if (session('success'))
            <div class="bg-green-100 text-green-800 p-2 rounded mb-4">{{ session('success') }}</div>
        @endif
        <a href="{{ route('products.create') }}" class="bg-blue-600 text-white px-4 py-2 rounded mb-4 inline-block">Add
            Product</a>
        <table class="min-w-full bg-white rounded shadow">
            <thead>
                <tr>
                    <th class="px-2 py-1">Name</th>
                    <th class="px-2 py-1">SKU</th>
                    <th class="px-2 py-1">Price</th>
                    <th class="px-2 py-1">Stock</th>
                    <th class="px-2 py-1">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($products as $product)
                    <tr>
                        <td class="px-2 py-1">{{ $product->name }}</td>
                        <td class="px-2 py-1">{{ $product->sku }}</td>
                        <td class="px-2 py-1">{{ $product->price }}</td>
                        <td class="px-2 py-1">{{ $product->stock }}</td>
                        <td class="px-2 py-1">
                            <a href="{{ route('products.show', $product) }}" class="text-blue-600">View</a> |
                            <a href="{{ route('products.edit', $product) }}" class="text-yellow-600">Edit</a> |
                            <form action="{{ route('products.destroy', $product) }}" method="POST" style="display:inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-red-600"
                                    onclick="return confirm('Delete this product?')">Delete</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="mt-4">{{ $products->links() }}</div>
    </div>
@endsection
