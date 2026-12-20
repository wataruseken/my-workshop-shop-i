<?php
declare(strict_types=1);
require __DIR__ . '/../src/web.php';
require __DIR__ . '/../src/orders.php';
$_SESSION['cart'] ??= [];
$error = '';
if (isPost()) {
    $action = input($_POST, 'action');
    if ($action === 'coupon') {
        $_SESSION['coupon_code'] = input($_POST, 'coupon_code');
        unset($_SESSION['checkout']);
        try {
            couponDiscount([], $_SESSION['coupon_code']);
            redirect('/cart.php');
        } catch (DomainException $e) {
            $error = $e->getMessage();
        }
    } else {
        $id = integer(input($_POST, 'id')) ?? 0;
        $item = product($id);
        $quantity = integer(input($_POST, 'quantity'), 0);
        if ($action === 'remove') {
            unset($_SESSION['cart'][$id]);
        } elseif (
            !$item ||
            $quantity === null ||
            $quantity < 1 ||
            !in_array($action, ['add', 'set'], true)
        ) {
            $error = '商品と数量を確認してください。';
        } else {
            $new = $action === 'add' ? ($_SESSION['cart'][$id] ?? 0) + $quantity : $quantity;
            if ($new > $item['stock']) {
                $error = '在庫を超える数量は指定できません。';
            } elseif ($new > MAX_QUANTITY_PER_PRODUCT) {
                $error = '同じ商品は1注文につき10点までです。';
            } else {
                $_SESSION['cart'][$id] = $new;
            }
        }
    }
    if ($error === '') {
        unset($_SESSION['checkout']);
        redirect('/cart.php');
    }
}
$rows = cartRows($_SESSION['cart']);
$subtotal = 0;
foreach ($rows as $row) {
    $subtotal += $row['unit'] * $row['quantity'];
}
$couponCode = (string) ($_SESSION['coupon_code'] ?? '');
$couponValid = true;
$discount = 0;
try {
    $discount = couponDiscount($rows, $couponCode);
} catch (DomainException $e) {
    $couponValid = false;
    if ($error === '') {
        $error = $e->getMessage();
    }
}
$discountedSubtotal = $subtotal - $discount;
$shipping = shippingFee($discountedSubtotal);
$chilledFee = chilledFee($rows);
pageStart('カート');
?>
<h1>カート</h1><?php if ($error): ?>
<p class="error" role="alert"><?= h($error) ?></p>
<?php endif; ?>
<?php if (!$rows): ?><p>カートは空です。</p>
<a href="/">商品を探す</a>
<?php else: $subtotal = 0; foreach ($rows as $row):
    $unit = intdiv((int)$row['base_price'] * ($row['tax_class'] === '食品' ? 108 : 110), 100);
    $subtotal += $unit * $row['quantity']; ?>
<article class="cartrow">
    <div class="photo thumb <?= h($row['photo']) ?>"></div>
    <div>
        <a href="/product.php?id=<?= $row['id'] ?>"><?= h($row['name']) ?></a>
        <p><?= yen($unit) ?> / 点</p>
    </div>
    <form class="inline" method="post"><?= csrfField() ?>
        <input type="hidden" name="id" value="<?= $row['id'] ?>">
        <label>数量
            <input type="number" name="quantity" min="1" max="<?= min((int) $row['stock'], MAX_QUANTITY_PER_PRODUCT) ?>" value="<?= $row['quantity'] ?>" required>
        </label>
        <button name="action" value="set" class="secondary">更新</button>
        <button name="action" value="remove" class="link" formnovalidate>削除</button>
    </form>
</article>
<?php endforeach; ?>
<section class="summary">
    <form method="post"><?= csrfField() ?>
        <label>クーポンコード
            <input name="coupon_code" value="<?= h($couponCode) ?>" autocomplete="off">
        </label>
        <button name="action" value="coupon" class="secondary">クーポンを適用</button>
    </form>
    <p>商品合計 <b><?= yen($subtotal) ?></b></p>
    <?php if ($couponCode !== '' && $couponValid): ?>
    <p>クーポン値引き（<?= h($couponCode) ?>） <b>−<?= yen($discount) ?></b></p>
    <?php endif; ?>
    <p>送料 <b><?= yen($shipping) ?></b></p>
    <p>クール便料金 <b><?= yen($chilledFee) ?></b></p>
    <p>お支払い合計 <strong><?= yen($discountedSubtotal + $shipping + $chilledFee) ?></strong></p>
    <?php if ($couponValid): ?>
    <a class="button" href="/checkout.php">注文手続きへ</a>
    <?php endif; ?>
</section>
<?php endif; pageEnd(); ?>
