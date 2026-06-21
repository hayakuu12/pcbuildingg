<?php
session_start();

if (empty($_SESSION['builder_cart'])) {
    header("Location: pc_builder.php");
    exit;
}

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

foreach ($_SESSION['builder_cart'] as $productId) {
    if (isset($_SESSION['cart'][$productId])) {
        $_SESSION['cart'][$productId]++;
    } else {
        $_SESSION['cart'][$productId] = 1;
    }
}

unset($_SESSION['builder_cart']);

header("Location: cart.php");
exit;