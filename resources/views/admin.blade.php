<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Administração | Barberia App</title>

    @vite([
        'resources/css/app.css',
        'resources/js/admin.js'
    ])
</head>
<body>
    <div id="admin-app"></div>
</body>
</html>
