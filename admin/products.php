<?php

declare(strict_types=1);
require __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/product-media.php';
require_admin();
header('X-Robots-Tag: noindex, nofollow');

$self   = url('admin/products.php');
$errors = [];
$form   = null;


/** استرجاع استعلام العودة للقائمة بعد العمليات (بعد تنقيته). */
function back_query(): string
{
    $raw = preg_replace('/[^A-Za-z0-9_=&%.\-]/', '', (string)($_POST['back'] ?? '')) ?? '';
    return $raw === '' ? '' : '?' . $raw;
}

$categories = db()->query('SELECT id, name FROM categories ORDER BY sort_order ASC, id ASC')->fetchAll();
$catIds     = array_map(static fn($c) => (int)$c['id'], $categories);

/* ============================================================
 * معالجة العمليات (POST)
 * ============================================================ */
if (is_post()) {
    csrf_check();
    $op = (string)($_POST['op'] ?? '');
    $id = (int)($_POST['id'] ?? 0);

    if ($op === 'save') {
        $existing = null;
        if ($id > 0) {
            $st = db()->prepare('SELECT * FROM products WHERE id = :id');
            $st->execute([':id' => $id]);
            $existing = $st->fetch() ?: null;
            if ($existing === null) {
                flash('error', 'المنتج غير موجود.');
                redirect($self);
            }
        }

        $name        = clean_text($_POST['name'] ?? '', 200);
        $sku         = clean_text($_POST['sku'] ?? '', 60);
        $description = trim((string)($_POST['description'] ?? ''));
        $description = mb_substr($description, 0, 5000);
        $categoryId  = (int)($_POST['category_id'] ?? 0);
        $priceRaw    = (string)($_POST['price'] ?? '');
        $oldRaw      = trim((string)($_POST['old_price'] ?? ''));
        $inStock     = (($_POST['in_stock'] ?? '1') === '1') ? 1 : 0;
        $stockRaw = trim((string)($_POST['stock_quantity'] ?? ''));
        $stockQuantity = null;

        if ($stockRaw !== '') {
            if (!preg_match('/^\d+$/D', $stockRaw)) {
                $errors['stock_quantity'] = 'أدخل كمية صحيحة أو اترك الحقل فارغًا.';
            } else {
                $normalizedStock = ltrim($stockRaw, '0');
                $normalizedStock = $normalizedStock === '' ? '0' : $normalizedStock;

                if (
                    strlen($normalizedStock) > 10 ||
                    (
                        strlen($normalizedStock) === 10 &&
                        strcmp($normalizedStock, '4294967295') > 0
                    )
                ) {
                    $errors['stock_quantity'] = 'الكمية أكبر من الحد المسموح.';
                } else {
                    $stockQuantity = (int)$normalizedStock;
                }
            }
        }
        $featured    = isset($_POST['is_featured']) ? 1 : 0;
        $active      = isset($_POST['is_active']) ? 1 : 0;
        $removeImage = isset($_POST['remove_image']);

        $price    = parse_decimal($priceRaw);
        $oldPrice = $oldRaw === '' ? null : parse_decimal($oldRaw);

        if (mb_strlen($name) < 2) {
            $errors['name'] = 'اكتب اسم المنتج.';
        }
        if (!in_array($categoryId, $catIds, true)) {
            $errors['category_id'] = 'اختر القسم.';
        }
        if ($price === null || $price < 0 || $price > 99999999.99) {
            $errors['price'] = 'اكتب سعرًا صحيحًا.';
        }
        if ($oldRaw !== '') {
            if ($oldPrice === null || $oldPrice < 0 || $oldPrice > 99999999.99) {
                $errors['old_price'] = 'اكتب سعرًا صحيحًا أو اتركه فارغًا.';
            } elseif ($price !== null && $oldPrice <= $price) {
                $errors['old_price'] = 'السعر قبل الخصم يجب أن يكون أكبر من السعر الحالي.';
            }
        }

        $uploadError = null;
        $newImage = null;
        $newGalleryImages = [];
        $newVideo = null;
        if (!$errors) {
            $newImage = handle_image_upload('image', $uploadError);
            if ($uploadError !== null) $errors['image'] = $uploadError;
        }
        if (!$errors) {
            $selectedGalleryCount = 0;
            if (!empty($_FILES['gallery_images']['name']) && is_array($_FILES['gallery_images']['name'])) {
                foreach ($_FILES['gallery_images']['name'] as $selectedName) {
                    if ((string)$selectedName !== '') $selectedGalleryCount++;
                }
            }
            $existingGalleryCount = 0;
            if ($existing) {
                $countStmt = db()->prepare("SELECT COUNT(*) FROM product_media WHERE product_id = :id AND media_type = 'image'");
                $countStmt->execute([':id' => $id]);
                $existingGalleryCount = (int)$countStmt->fetchColumn();
            }
            if ($existingGalleryCount + $selectedGalleryCount > PRODUCT_MEDIA_MAX_IMAGES) {
                $errors['gallery_images'] = 'الحد الأقصى 12 صورة إضافية للمنتج. احذف بعض الصور أولًا.';
            } else {
                $newGalleryImages = product_media_upload_images('gallery_images', $uploadError);
                if ($uploadError !== null) $errors['gallery_images'] = $uploadError;
            }
        }
        if (!$errors && isset($_FILES['product_video'])) {
            $newVideo = product_media_store($_FILES['product_video'], 'video', $uploadError);
            if ($uploadError !== null) $errors['product_video'] = $uploadError;
        }

        if ($errors) {
            delete_upload($newImage);
            product_media_delete_files($newGalleryImages);
            product_media_delete_file($newVideo);
        }

        if (!$errors) {
            $oldImage = $existing['image'] ?? null;
            $finalImage = $oldImage;
            if ($newImage !== null) $finalImage = $newImage;
            elseif ($removeImage) $finalImage = null;
            $skuValue = $sku === '' ? null : $sku;
            $savedProductId = $id;
            $oldVideo = null;

            try {
                db()->beginTransaction();
                if ($existing) {
                    $st = db()->prepare(
                        'UPDATE products SET category_id = :cat, name = :name, sku = :sku, description = :descr,
                         price = :price, old_price = :old, image = :img, in_stock = :stock,
                         stock_quantity = :stock_quantity, is_featured = :feat, is_active = :act
                         WHERE id = :id'
                    );
                    $st->execute([
                        ':cat' => $categoryId, ':name' => $name, ':sku' => $skuValue,
                        ':descr' => $description, ':price' => $price, ':old' => $oldPrice,
                        ':img' => $finalImage, ':stock' => $inStock,
                        ':stock_quantity' => $stockQuantity, ':feat' => $featured,
                        ':act' => $active, ':id' => $id,
                    ]);
                } else {
                    $st = db()->prepare(
                        'INSERT INTO products (category_id, name, sku, description, price, old_price,
                         image, in_stock, stock_quantity, is_featured, is_active)
                         VALUES (:cat, :name, :sku, :descr, :price, :old, :img, :stock, :stock_quantity, :feat, :act)'
                    );
                    $st->execute([
                        ':cat' => $categoryId, ':name' => $name, ':sku' => $skuValue,
                        ':descr' => $description, ':price' => $price, ':old' => $oldPrice,
                        ':img' => $finalImage, ':stock' => $inStock,
                        ':stock_quantity' => $stockQuantity, ':feat' => $featured, ':act' => $active,
                    ]);
                    $savedProductId = (int)db()->lastInsertId();
                }

                if ($newGalleryImages) {
                    $maxStmt = db()->prepare("SELECT COALESCE(MAX(sort_order), 0) FROM product_media WHERE product_id = :id AND media_type = 'image'");
                    $maxStmt->execute([':id' => $savedProductId]);
                    $sort = (int)$maxStmt->fetchColumn();
                    $insertMedia = db()->prepare("INSERT INTO product_media (product_id, media_type, file_name, sort_order) VALUES (:pid, 'image', :file, :sort)");
                    foreach ($newGalleryImages as $fileName) {
                        $insertMedia->execute([':pid' => $savedProductId, ':file' => $fileName, ':sort' => ++$sort]);
                    }
                }

                if ($newVideo !== null || isset($_POST['remove_video'])) {
                    $videoStmt = db()->prepare("SELECT file_name FROM product_media WHERE product_id = :id AND media_type = 'video' LIMIT 1 FOR UPDATE");
                    $videoStmt->execute([':id' => $savedProductId]);
                    $oldVideo = $videoStmt->fetchColumn() ?: null;
                    db()->prepare("DELETE FROM product_media WHERE product_id = :id AND media_type = 'video'")->execute([':id' => $savedProductId]);
                    if ($newVideo !== null) {
                        db()->prepare("INSERT INTO product_media (product_id, media_type, file_name, sort_order) VALUES (:id, 'video', :file, 0)")
                            ->execute([':id' => $savedProductId, ':file' => $newVideo]);
                    }
                }

                if (!empty($_POST['media_order']) && is_array($_POST['media_order'])) {
                    $orderStmt = db()->prepare("UPDATE product_media SET sort_order = :sort WHERE id = :media_id AND product_id = :product_id AND media_type = 'image'");
                    foreach ($_POST['media_order'] as $mediaId => $sortOrder) {
                        $mediaId = (int)$mediaId;
                        $sortOrder = max(0, min(999, (int)$sortOrder));
                        if ($mediaId > 0) $orderStmt->execute([':sort' => $sortOrder, ':media_id' => $mediaId, ':product_id' => $savedProductId]);
                    }
                }
                db()->commit();
            } catch (Throwable $ex) {
                if (db()->inTransaction()) db()->rollBack();
                delete_upload($newImage);
                product_media_delete_files($newGalleryImages);
                product_media_delete_file($newVideo);
                throw $ex;
            }

            if ($oldImage && $oldImage !== $finalImage) delete_upload($oldImage);
            if ($oldVideo) product_media_delete_file((string)$oldVideo);
            flash('success', $existing ? 'تم حفظ تعديلات المنتج ووسائطه.' : 'تمت إضافة المنتج بنجاح.');
            redirect($self . '?action=edit&id=' . $savedProductId);
        }

        // وجود أخطاء: إعادة عرض النموذج بما أُدخل
        $form = [
            'id' => $id,
            'name' => $name,
            'sku' => $sku,
            'description' => $description,
            'category_id' => $categoryId,
            'price' => $priceRaw,
            'old_price' => $oldRaw,
            'in_stock' => $inStock,
            'stock_quantity' => $stockRaw,
            'is_featured' => $featured,
            'is_active' => $active,
            'image' => $existing['image'] ?? null,
        ];
        $_GET['action'] = $id > 0 ? 'edit' : 'add';
        $_GET['id']     = $id;
    } elseif ($op === 'delete' && $id > 0) {
        $st = db()->prepare('SELECT image FROM products WHERE id = :id');
        $st->execute([':id' => $id]);
        $row = $st->fetch();
        if ($row) {
            product_media_delete_all_for_product($id);
            $del = db()->prepare('DELETE FROM products WHERE id = :id');
            $del->execute([':id' => $id]);
            delete_upload($row['image'] ?? null);
            flash('success', 'تم حذف المنتج.');
        }
        redirect($self . back_query());
    } elseif ($op === 'delete_media' && $id > 0) {
        $mediaId = (int)($_POST['media_id'] ?? 0);
        $st = db()->prepare('SELECT file_name FROM product_media WHERE id = :media_id AND product_id = :product_id LIMIT 1');
        $st->execute([':media_id' => $mediaId, ':product_id' => $id]);
        $fileName = $st->fetchColumn();
        if ($fileName !== false) {
            db()->prepare('DELETE FROM product_media WHERE id = :media_id AND product_id = :product_id')
                ->execute([':media_id' => $mediaId, ':product_id' => $id]);
            product_media_delete_file((string)$fileName);
            flash('success', 'تم حذف الوسيط بنجاح.');
        }
        redirect($self . '?action=edit&id=' . $id);
    } elseif ($op === 'toggle_active' && $id > 0) {
        $st = db()->prepare('UPDATE products SET is_active = 1 - is_active WHERE id = :id');
        $st->execute([':id' => $id]);
        flash('success', 'تم تغيير حالة النشر.');
        redirect($self . back_query());
    } elseif ($op === 'toggle_featured' && $id > 0) {
        $st = db()->prepare('UPDATE products SET is_featured = 1 - is_featured WHERE id = :id');
        $st->execute([':id' => $id]);
        flash('success', 'تم تغيير حالة التمييز.');
        redirect($self . back_query());
    } else {
        redirect($self);
    }
}

$action = (string)($_GET['action'] ?? 'list');

/* ============================================================
 * نموذج الإضافة / التعديل
 * ============================================================ */
if ($action === 'add' || $action === 'edit') {
    $editId = (int)($_GET['id'] ?? 0);

    if ($form === null) {
        if ($action === 'edit') {
            $st = db()->prepare('SELECT * FROM products WHERE id = :id');
            $st->execute([':id' => $editId]);
            $row = $st->fetch();
            if (!$row) {
                flash('error', 'المنتج غير موجود.');
                redirect($self);
            }
            $form = $row;
            $form['price']     = format_price($row['price']);
            $form['old_price'] = $row['old_price'] !== null ? format_price($row['old_price']) : '';
            $form['price']     = str_replace(',', '', $form['price']);
            $form['old_price'] = str_replace(',', '', $form['old_price']);
        } else {
            $form = [
                'id' => 0,
                'name' => '',
                'sku' => '',
                'description' => '',
                'category_id' => (int)($_GET['cat'] ?? 0),
                'price' => '',
                'old_price' => '',
                'in_stock' => 1,
                'stock_quantity' => '',
                'is_featured' => 0,
                'is_active' => 1,
                'image' => null,
            ];
        }
    }
    $isEdit = (int)$form['id'] > 0;
    $productGallery = [];
    $productVideo = null;
    if ($isEdit) {
        $mediaStmt = db()->prepare('SELECT * FROM product_media WHERE product_id = :id ORDER BY media_type ASC, sort_order ASC, id ASC');
        $mediaStmt->execute([':id' => (int)$form['id']]);
        foreach ($mediaStmt->fetchAll() as $mediaRow) {
            if ($mediaRow['media_type'] === 'video') $productVideo = $mediaRow;
            else $productGallery[] = $mediaRow;
        }
    }

    $adminTitle  = $isEdit ? 'تعديل منتج' : 'إضافة منتج';
    $adminActive = 'products';
    require __DIR__ . '/../includes/admin-header.php';

    if (!$categories) {
        echo '<div class="adm-alert adm-alert-error">يجب إضافة قسم واحد على الأقل قبل إضافة المنتجات. '
            . '<a href="' . e(url('admin/categories.php')) . '">إضافة قسم</a></div>';
        require __DIR__ . '/../includes/admin-footer.php';
        exit;
    }
?>
    <form class="adm-card adm-form" method="post" action="<?= e($self) ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="op" value="save">
        <input type="hidden" name="id" value="<?= (int)$form['id'] ?>">

        <div class="adm-field">
            <label for="name">اسم المنتج *</label>
            <input id="name" name="name" type="text" maxlength="200" value="<?= e((string)$form['name']) ?>" required>
            <?php if (isset($errors['name'])): ?><span class="adm-err"><?= e($errors['name']) ?></span><?php endif; ?>
        </div>

        <div class="adm-grid-2">
            <div class="adm-field">
                <label for="category_id">القسم *</label>
                <select id="category_id" name="category_id" required>
                    <option value="">— اختر القسم —</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= (int)$c['id'] ?>" <?= (int)$form['category_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['category_id'])): ?><span class="adm-err"><?= e($errors['category_id']) ?></span><?php endif; ?>
            </div>
            <div class="adm-field">
                <label for="sku">كود المنتج (اختياري)</label>
                <input id="sku" name="sku" type="text" maxlength="60" dir="ltr" value="<?= e((string)$form['sku']) ?>">
            </div>
        </div>

        <div class="adm-grid-2">
            <div class="adm-field">
                <label for="price">السعر بالجنيه المصري *</label>
                <input id="price" name="price" type="text" inputmode="decimal" dir="ltr" value="<?= e((string)$form['price']) ?>" required placeholder="0.00">
                <?php if (isset($errors['price'])): ?><span class="adm-err"><?= e($errors['price']) ?></span><?php endif; ?>
            </div>
            <div class="adm-field">
                <label for="old_price">السعر قبل الخصم (اختياري)</label>
                <input id="old_price" name="old_price" type="text" inputmode="decimal" dir="ltr" value="<?= e((string)$form['old_price']) ?>" placeholder="اتركه فارغًا إن لم يوجد خصم">
                <?php if (isset($errors['old_price'])): ?><span class="adm-err"><?= e($errors['old_price']) ?></span><?php endif; ?>
                <small>إذا كان أكبر من السعر الحالي يظهر المنتج في قسم العروض والخصومات.</small>
            </div>
        </div>

        <div class="adm-field">
            <label for="description">وصف المنتج</label>
            <textarea id="description" name="description" rows="6" maxlength="5000"><?= e((string)$form['description']) ?></textarea>
        </div>

        <div class="adm-field">
            <label for="image">صورة المنتج</label>
            <div class="adm-img-box">
                <img id="image-preview" src="<?= e(upload_url($form['image'] ?? null)) ?>" alt="معاينة الصورة" width="120" height="120">
                <div>
                    <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp,image/gif">
                    <small>الصيغ المسموحة: JPG, PNG, WEBP, GIF — بحد أقصى 3 ميجابايت.</small>
                    <?php if (isset($errors['image'])): ?><div class="adm-err"><?= e($errors['image']) ?></div><?php endif; ?>
                    <?php if (!empty($form['image'])): ?>
                        <label class="adm-check" style="margin-top:6px"><input type="checkbox" name="remove_image" value="1"> حذف الصورة الحالية</label>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <section class="adm-media-section">
            <div class="adm-media-heading">
                <h3>معرض الصور الإضافية</h3>
                <small>يمكنك إضافة حتى 12 صورة إضافية، وستظهر للعميل داخل معرض صور متحرك.</small>
            </div>
            <?php if ($productGallery): ?>
                <div class="adm-media-grid">
                    <?php foreach ($productGallery as $media): ?>
                        <div class="adm-media-item">
                            <img src="<?= e(product_media_url($media['file_name'])) ?>" alt="صورة إضافية" loading="lazy">
                            <label>ترتيب العرض
                                <input type="number" name="media_order[<?= (int)$media['id'] ?>]" min="0" max="999" value="<?= (int)$media['sort_order'] ?>">
                            </label>
                            <small>#<?= (int)$media['id'] ?></small>
                            <button type="button" class="adm-btn adm-btn-sm adm-btn-danger" onclick="document.getElementById('delete-media-<?= (int)$media['id'] ?>').requestSubmit()">حذف الصورة</button>
                        </div>
                    <?php endforeach; ?>
                </div>
                <p class="adm-media-hint">لتغيير الترتيب، عدّل الأرقام ثم اضغط حفظ التعديلات.</p>
            <?php else: ?>
                <p class="adm-muted">لا توجد صور إضافية لهذا المنتج حتى الآن.</p>
            <?php endif; ?>
            <div class="adm-field">
                <label for="gallery_images">إضافة صور جديدة</label>
                <input id="gallery_images" name="gallery_images[]" type="file" accept="image/jpeg,image/png,image/webp,image/gif" multiple>
                <small>JPG / PNG / WEBP / GIF — حتى 3 ميجابايت للصورة الواحدة، وبحد أقصى 12 صورة في كل عملية.</small>
                <?php if (isset($errors['gallery_images'])): ?><span class="adm-err"><?= e($errors['gallery_images']) ?></span><?php endif; ?>
            </div>
        </section>

        <section class="adm-media-section">
            <div class="adm-media-heading">
                <h3>فيديو المنتج (اختياري)</h3>
                <small>يمكن إضافة فيديو واحد، وسيظهر في معرض الوسائط بصفحة المنتج.</small>
            </div>
            <?php if ($productVideo): ?>
                <div class="adm-current-video">
                    <video controls preload="metadata" src="<?= e(product_media_url($productVideo['file_name'])) ?>"></video>
                    <label class="adm-check"><input type="checkbox" name="remove_video" value="1"> حذف الفيديو الحالي</label>
                </div>
            <?php else: ?>
                <p class="adm-muted">لا يوجد فيديو مضاف حاليًا.</p>
            <?php endif; ?>
            <div class="adm-field">
                <label for="product_video">رفع فيديو جديد</label>
                <input id="product_video" name="product_video" type="file" accept="video/mp4,video/webm,video/quicktime,.mp4,.webm,.mov">
                <small>الصيغ: MP4 / WEBM / MOV — بحد أقصى 30 ميجابايت. رفع فيديو جديد يستبدل الفيديو الحالي.</small>
                <?php if (isset($errors['product_video'])): ?><span class="adm-err"><?= e($errors['product_video']) ?></span><?php endif; ?>
            </div>
        </section>

        <div class="adm-grid-2">
            <div class="adm-field">
                <label for="in_stock">حالة التوفر</label>
                <select id="in_stock" name="in_stock">
                    <option value="1" <?= (int)$form['in_stock'] === 1 ? 'selected' : '' ?>>متوفر</option>
                    <option value="0" <?= (int)$form['in_stock'] === 0 ? 'selected' : '' ?>>غير متوفر</option>
                </select>
            </div>

            <div class="adm-field">
                <label for="stock_quantity">الكمية المتاحة (اختياري)</label>

                <input
                    id="stock_quantity"
                    name="stock_quantity"
                    type="number"
                    min="0"
                    max="4294967295"
                    step="1"
                    dir="ltr"
                    value="<?= e((string)($form['stock_quantity'] ?? '')) ?>"
                    placeholder="اتركه فارغًا لعدم تحديد كمية">

                <small>أدخل صفرًا إذا نفدت الكمية، أو اترك الحقل فارغًا إذا كنت لا تريد متابعة المخزون.</small>

                <?php if (isset($errors['stock_quantity'])): ?>
                    <span class="adm-err"><?= e($errors['stock_quantity']) ?></span>
                <?php endif; ?>
            </div>
        </div>

        <div class="adm-field">
            <label>خيارات العرض</label>

            <div class="adm-checks">
                <label class="adm-check">
                    <input type="checkbox" name="is_active" value="1" <?= (int)$form['is_active'] ? 'checked' : '' ?>>
                    منشور في المتجر
                </label>

                <label class="adm-check">
                    <input type="checkbox" name="is_featured" value="1" <?= (int)$form['is_featured'] ? 'checked' : '' ?>>
                    منتج مميز (يظهر في الرئيسية)
                </label>
            </div>
        </div>

        <div class="adm-form-actions">
            <button type="submit" class="adm-btn"><?= $isEdit ? 'حفظ التعديلات' : 'إضافة المنتج' ?></button>
            <a class="adm-btn adm-btn-light" href="<?= e($self) ?>">إلغاء</a>
        </div>
    </form>
    <?php foreach ($productGallery as $media): ?>
        <form id="delete-media-<?= (int)$media['id'] ?>" method="post" action="<?= e($self) ?>" hidden>
            <?= csrf_field() ?>
            <input type="hidden" name="op" value="delete_media">
            <input type="hidden" name="id" value="<?= (int)$form['id'] ?>">
            <input type="hidden" name="media_id" value="<?= (int)$media['id'] ?>">
        </form>
    <?php endforeach; ?>
<?php
    require __DIR__ . '/../includes/admin-footer.php';
    exit;
}

/* ============================================================
 * قائمة المنتجات
 * ============================================================ */
$q      = clean_text($_GET['q'] ?? '', 100);
$catF   = (int)($_GET['cat'] ?? 0);
$page   = max(1, (int)($_GET['page'] ?? 1));

$where  = [];
$params = [];
if ($q !== '') {
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $where[] = '(p.name LIKE :q1 OR p.sku LIKE :q2)';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
}
if ($catF > 0) {
    $where[] = 'p.category_id = :cat';
    $params[':cat'] = $catF;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$cnt = db()->prepare("SELECT COUNT(*) FROM products p $whereSql");
$cnt->execute($params);
$total = (int)$cnt->fetchColumn();

$pages = max(1, (int)ceil($total / ADMIN_PER_PAGE));
$page  = min($page, $pages);

$st = db()->prepare(
    "SELECT p.*, c.name AS category_name
       FROM products p INNER JOIN categories c ON c.id = p.category_id
       $whereSql
      ORDER BY p.id DESC
      LIMIT :lim OFFSET :off"
);
foreach ($params as $k => $v) {
    $st->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$st->bindValue(':lim', ADMIN_PER_PAGE, PDO::PARAM_INT);
$st->bindValue(':off', ($page - 1) * ADMIN_PER_PAGE, PDO::PARAM_INT);
$st->execute();
$products = $st->fetchAll();

$queryParams = array_filter(['q' => $q, 'cat' => $catF ?: null, 'page' => $page > 1 ? $page : null]);
$back = http_build_query($queryParams);
$pageParams = array_filter(['q' => $q, 'cat' => $catF ?: null]);

$adminTitle  = 'إدارة المنتجات';
$adminActive = 'products';
require __DIR__ . '/../includes/admin-header.php';
?>
<div class="adm-card">
    <div class="adm-card-head">
        <h2>المنتجات (<?= $total ?>)</h2>
        <a class="adm-btn" href="<?= e($self . '?action=add') ?>">➕ إضافة منتج</a>
    </div>

    <form class="adm-filter" method="get" action="<?= e($self) ?>">
        <div class="adm-field">
            <label for="fq">بحث بالاسم أو الكود</label>
            <input id="fq" type="search" name="q" value="<?= e($q) ?>" maxlength="100">
        </div>
        <div class="adm-field">
            <label for="fcat">القسم</label>
            <select id="fcat" name="cat">
                <option value="0">كل الأقسام</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int)$c['id'] ?>" <?= $catF === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="adm-btn">بحث</button>
        <?php if ($q !== '' || $catF > 0): ?><a class="adm-btn adm-btn-light" href="<?= e($self) ?>">مسح</a><?php endif; ?>
    </form>

    <?php if (!$products): ?>
        <p class="adm-muted">لا توجد منتجات مطابقة.</p>
    <?php else: ?>
        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead>
                    <tr>
                        <th>الصورة</th>
                        <th>المنتج</th>
                        <th>القسم</th>
                        <th>السعر</th>
                        <th>الكمية المتاحة</th>
                        <th>الحالة</th>
                        <th>إجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $r): ?>
                        <tr>
                            <td><img class="adm-thumb" src="<?= e(upload_url($r['image'])) ?>" alt="" width="52" height="52" loading="lazy"></td>
                            <td>
                                <strong><?= e($r['name']) ?></strong>
                                <?php if (!empty($r['sku'])): ?><div class="adm-muted" dir="ltr" style="text-align:right"><?= e($r['sku']) ?></div><?php endif; ?>
                            </td>
                            <td><?= e($r['category_name']) ?></td>
                            <td>
                                <?= e(money($r['price'])) ?>
                                <?php if ($r['old_price'] !== null && (float)$r['old_price'] > (float)$r['price']): ?>
                                    <div class="adm-muted"><s><?= e(money($r['old_price'])) ?></s></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($r['stock_quantity'] === null): ?>
                                    <span class="adm-tag adm-tag-gray">غير محدد</span>
                                <?php elseif ((int)$r['stock_quantity'] === 0): ?>
                                    <span class="adm-tag adm-tag-red">نفد المخزون</span>
                                <?php else: ?>
                                    <span class="adm-tag adm-tag-blue">
                                        <?= number_format((int)$r['stock_quantity']) ?> قطعة
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="adm-tag <?= (int)$r['is_active'] ? 'adm-tag-green' : 'adm-tag-gray' ?>"><?= (int)$r['is_active'] ? 'منشور' : 'مخفي' ?></span>
                                <span class="adm-tag <?= (int)$r['in_stock'] ? 'adm-tag-blue' : 'adm-tag-red' ?>"><?= (int)$r['in_stock'] ? 'متوفر' : 'غير متوفر' ?></span>
                                <?php if ((int)$r['is_featured']): ?><span class="adm-tag adm-tag-blue">⭐ مميز</span><?php endif; ?>
                            </td>
                            <td>
                                <div class="adm-actions">
                                    <a class="adm-btn adm-btn-sm adm-btn-light" href="<?= e($self . '?action=edit&id=' . (int)$r['id']) ?>">تعديل</a>
                                    <form method="post" action="<?= e($self) ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="op" value="toggle_active">
                                        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                        <input type="hidden" name="back" value="<?= e($back) ?>">
                                        <button type="submit" class="adm-btn adm-btn-sm adm-btn-light"><?= (int)$r['is_active'] ? 'إخفاء' : 'نشر' ?></button>
                                    </form>
                                    <form method="post" action="<?= e($self) ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="op" value="toggle_featured">
                                        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                        <input type="hidden" name="back" value="<?= e($back) ?>">
                                        <button type="submit" class="adm-btn adm-btn-sm adm-btn-light"><?= (int)$r['is_featured'] ? 'إلغاء التمييز' : '⭐ تمييز' ?></button>
                                    </form>
                                    <form method="post" action="<?= e($self) ?>" data-confirm="هل أنت متأكد من حذف هذا المنتج نهائيًا؟">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="op" value="delete">
                                        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                        <input type="hidden" name="back" value="<?= e($back) ?>">
                                        <button type="submit" class="adm-btn adm-btn-sm adm-btn-danger">حذف</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= pagination($total, ADMIN_PER_PAGE, $page, $self, $pageParams) ?>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/admin-footer.php'; ?>