<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Moka Café | Plataforma Web de Gestión de Cafetería</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= base_url('assets/moka-app.css') ?>">
</head>
<body>
    <div id="app"></div>
    <script>
        window.MOKA_BASE_URL = <?= json_encode(rtrim(base_url(), '/')) ?>;
    </script>
    <script type="module" src="<?= base_url('assets/moka-app.js') ?>"></script>
</body>
</html>
