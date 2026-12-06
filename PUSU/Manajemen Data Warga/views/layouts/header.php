<?php
use App\Helpers\Sanitizer;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= Sanitizer::e($pageTitle ?? 'DataHub - Sistem Manajemen Data Warga') ?></title>
    
    <!-- Production Compiled Tailwind CSS -->
    <link rel="stylesheet" href="assets/css/tailwind.min.css">

    <!-- Custom Modular Enterprise CSS -->
    <link rel="stylesheet" href="assets/css/base.css">
    <link rel="stylesheet" href="assets/css/layout.css">
    <link rel="stylesheet" href="assets/css/table.css">
    <link rel="stylesheet" href="assets/css/form.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <link rel="stylesheet" href="assets/css/component.css">
    <link rel="stylesheet" href="assets/css/responsive.css">
    <link rel="stylesheet" href="assets/css/animation.css">
    <link rel="stylesheet" href="assets/css/theme.css">

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Immediate Mobile Sidebar Toggle Definition -->
    <script>
        window.toggleMobileSidebar = function (event) {
            if (event && typeof event.stopPropagation === 'function') event.stopPropagation();
            var sidebar = document.querySelector('.app-sidebar');
            var backdrop = document.getElementById('sidebar-backdrop');
            if (!sidebar) return;
            if (sidebar.classList.contains('show')) {
                sidebar.classList.remove('show');
                if (backdrop) backdrop.classList.remove('active');
            } else {
                sidebar.classList.add('show');
                if (backdrop) backdrop.classList.add('active');
            }
        };
    </script>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen">
<div class="app-container">
