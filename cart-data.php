<?php

/**
 * نقطة بيانات للسلة: تُرجع الأسعار والتوفر الحالي للمنتجات الموجودة في سلة الزائر
 * حتى لا يعتمد الطلب على أسعار قديمة مخزنة في المتصفح.
 */

declare(strict_types=1);
require __DIR__ . '/includes/functions.php';

while (ob_get_level() > 0) {
    ob_end_clean();
}
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$ids = [];
foreach (explode(',', (string)($_GET['ids'] ?? '')) as $raw) {
    $n = (int)$raw;
    if ($n > 0) {
        $ids[$n] = $n;
    }
    if (count($ids) >= 60) {
        break;
    }
}

$out = [];
if ($ids) {
    $ids = array_values($ids);
    $ph  = implode(',', array_fill(0, count($ids), '?'));
    $stmt = db()->prepare(
        "SELECT
    p.id,
    p.name,
    p.sku,
    p.price,
    p.image,
    p.in_stock,
    p.stock_quantity
           FROM products p
           INNER JOIN categories c ON c.id = p.category_id
          WHERE p.is_active = 1 AND c.is_active = 1 AND p.id IN ($ph)"
    );
    $stmt->execute($ids);
    foreach ($stmt->fetchAll() as $r) {
        $out[(string)$r['id']] = [
            'id'       => (int)$r['id'],
            'name'     => $r['name'],
            'sku'      => (string)($r['sku'] ?? ''),
            'price'    => (float)$r['price'],
            'image'    => upload_url($r['image'] ?? null),
            'in_stock' => (
                (int)$r['in_stock'] === 1 &&
                (
                    $r['stock_quantity'] === null ||
                    (int)$r['stock_quantity'] > 0
                )
            ),
            'stock_quantity' => $r['stock_quantity'] !== null
                ? (int)$r['stock_quantity']
                : null,
        ];
    }
}

echo json_encode(['products' => (object)$out], JSON_UNESCAPED_UNICODE);
