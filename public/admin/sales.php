<?php
declare(strict_types=1);
require __DIR__ . '/../../src/web.php';
requireMember(true);
$rows = query(
    "SELECT DATE_FORMAT(ordered_at, '%Y-%m') AS order_month,
            COUNT(*) AS order_count,
            SUM(subtotal) AS subtotal,
            SUM(shipping) AS shipping,
            SUM(chilled_fee) AS chilled_fee,
            SUM(gift_fee) AS gift_fee,
            SUM(coupon_discount) AS coupon_discount,
            SUM(subtotal + shipping + chilled_fee + gift_fee - coupon_discount) AS total
     FROM orders
     GROUP BY order_month
     ORDER BY order_month DESC",
)->fetchAll();
pageStart('月別売上集計');
?>
<a class="back" href="/admin/index.php">← 商品管理</a>
<h1>月別売上集計</h1>
<?php if (!$rows): ?><p>注文はありません。</p>
<?php else: ?>
<div class="tablewrap">
    <table>
        <thead>
            <tr>
                <th>注文月</th>
                <th>注文件数</th>
                <th>商品合計（税込）</th>
                <th>送料合計（税込）</th>
                <th>クール便料金合計（税込）</th>
                <th>包装料合計（税込）</th>
                <th>クーポン値引き（税込）</th>
                <th>お支払い合計（税込）</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $row): ?>
            <tr>
                <th scope="row"><?= h($row['order_month']) ?></th>
                <td><?= (int) $row['order_count'] ?>件</td>
                <td><?= yen((int) $row['subtotal']) ?></td>
                <td><?= yen((int) $row['shipping']) ?></td>
                <td><?= yen((int) $row['chilled_fee']) ?></td>
                <td><?= yen((int) $row['gift_fee']) ?></td>
                <td>−<?= yen((int) $row['coupon_discount']) ?></td>
                <td><?= yen((int) $row['total']) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>
<?php pageEnd(); ?>
