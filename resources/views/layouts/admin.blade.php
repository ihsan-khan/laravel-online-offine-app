<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin Panel')</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
</head>

<body class="bg-gray-100 min-h-screen">
    <nav class="bg-blue-600 text-white p-4 mb-6">
        <div class="container mx-auto flex justify-between items-center">
            <a href="/" class="font-bold text-xl">POS Admin</a>
            <div>
                <a href="{{ route('products.index') }}" class="mr-4">Products</a>
                <a href="{{ route('products.create') }}" class="mr-4">Add Product</a>
                <a href="/admin/sync-dashboard" class="mr-4">Sync Dashboard</a>
            </div>
        </div>
    </nav>
    <main>
        @yield('content')
    </main>
</body>

</html>
