<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>NEXUS</title>

    @vite([
        'resources/css/app.css',
        'resources/js/app.js'
    ])
</head>
<body class="min-h-screen flex items-center
             justify-center bg-slate-950 text-white">

    <div class="text-center p-8" x-data="{ count: 0 }">

        <h1 class="text-5xl font-bold tracking-tight">
            NEXUS
        </h1>

        <p class="mt-3 text-slate-400">
            Order & Inventory Management System
        </p>

        <button
            @click="count++"
            class="mt-8 rounded-lg bg-indigo-600
                   px-5 py-3 hover:bg-indigo-500"
        >
            Test Alpine.js
            (<span x-text="count"></span>)
        </button>

    </div>

</body>
</html>