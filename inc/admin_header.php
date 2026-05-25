<?php
// Admin header partial - include in admin pages: outputs <head> and beginning layout
if (session_status() == PHP_SESSION_NONE) session_start();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DVD Rental System</title>
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    
    <!-- Modern Stylesheet -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/modern.css">
    
    <style>
        body { 
            overflow-x: hidden;
            background: #f8fafc;
        }
        .sidebar { 
            background: linear-gradient(180deg, #1e293b 0%, #0f172a 100%) !important;
            border-right: 1px solid #e5e7eb;
            max-height: 100vh;
            overflow-y: auto;
            position: sticky;
            top: 0;
        }
        .content { 
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%); 
            min-height: 100vh;
            padding: 24px;
        }
        .page-fade-in { animation: slideInUp 0.6s ease-out both; }
        main.content {
            animation: slideInUp 0.5s ease-out;
        }
        @media (max-width: 768px) {
            .sidebar { 
                max-height: none;
                position: static;
                border-right: none;
                border-bottom: 1px solid #e5e7eb;
            }
            .content { padding: 16px; }
        }
    </style>
</head>
<body>
<div class="container-fluid" style="padding: 0; margin: 0;">
    <div class="row" style="margin: 0;">
        <!-- Sidebar will be included separately -->
