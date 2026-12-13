<?php
require_once __DIR__ . '/functions.php';
require_login();
$page = basename($_SERVER['SCRIPT_NAME']);
$nav = [
    'index.php' => ['Dashboard', '&#9632;'],
    'inventory.php' => ['Inventory', '&#9776;'],
    'rooms.php' => ['Rooms', '&#8962;'],
    'categories.php' => ['Categories', '&#9873;'],
    'expenses.php' => ['Expenses', '&#36;'],
    'budgets.php' => ['Budgets', '&#9719;'],
    'shopping.php' => ['Shopping List', '&#9745;'],
];
$flash = flash();
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'Dashboard') ?> - Budget Smart Home Inventory Manager</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<button class="menu-btn" onclick="document.body.classList.toggle('nav-open')">&#9776; Menu</button>
<aside class="sidebar">
  <div class="brand">&#127968; Budget Smart Home<small>Inventory Manager System</small></div>
  <nav>
    <?php foreach ($nav as $file => [$label, $icon]): ?>
      <a href="<?= $file ?>" class="<?= $page === $file || ($file === 'inventory.php' && $page === 'item_form.php') ? 'active' : '' ?>"><span><?= $icon ?></span> <?= $label ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="user">
    <div><?= e($_SESSION['user_name'] ?? '') ?></div>
    <a href="logout.php">Logout</a>
  </div>
</aside>
<main class="content">
  <h1><?= e($title ?? '') ?></h1>
  <?php if ($flash): ?><div class="alert <?= e($flash[1]) ?>"><?= e($flash[0]) ?></div><?php endif; ?>