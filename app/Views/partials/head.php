<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="<?= csrf_hash() ?>">
<title><?= $title ?? 'TapPark Admin' ?></title>

<!-- jQuery (load early for inline scripts) -->
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>

<!-- Bootstrap 5 CSS -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<!-- Font Awesome -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<!-- Custom Theme CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/theme.css') ?>">

<!-- Chart.js (loaded once) -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>

<!-- Layout CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/layout.css') ?>">

