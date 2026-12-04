<?php
declare(strict_types=1);
require __DIR__ . '/../includes/functions.php';
require_admin();
header('X-Robots-Tag: noindex, nofollow');

$self   = url('admin/categories.php');
$errors = [];

/* ---------- معالجة العمليات ---------- */
if (is_post()) {
    csrf_check();
    $action = (string)($_POST['action'] ?? '');
    $id     = (int)($_POST['id'] ?? 0);

    if ($action === 'save') {
        $name  = clean_text($_POST['name'] ?? '', 120);
        $icon  = clean_text($_POST['icon'] ?? '', 8);
        $sortRaw = to_latin_digits(trim((string)($_POST['sort_order'] ?? '0')));
        $sort  = preg_match('/^-?\d{1,6}$/', $sortRaw) ? (int)$sortRaw : 0;
        $active = isset($_POST['is_active']) ? 1 : 0;

        if (mb_strlen($name) < 2) {
            $errors['name'] = 'اكتب اسم القسم (حرفان على الأقل).';
        }
        if ($icon === '') {
            $icon = '🔧';
        }

        if (!$errors) {
            if ($id > 0) {
                $chk = db()->prepare('SELECT id FROM categories WHERE id = :id');
                $chk->execute([':id' => $id]);
                if (!$chk->fetch()) {
                    flash('error', 'القسم غير موجود.');
                    redirect($self);
                }
                $st = db()->prepare('UPDATE categories SET name = :n, icon = :i, sort_order = :s, is_active = :a WHERE id = :id');
                $st->execute([':n' => $name, ':i' => $icon, ':s' => $sort, ':a' => $active, ':id' => $id]);
                flash('success', 'تم تحديث القسم بنجاح.');
            } else {
                $st = db()->prepare('INSERT INTO categories (name, icon, sort_order, is_active) VALUES (:n, :i, :s, :a)');
                $st->execute([':n' => $name, ':i' => $icon, ':s' => $sort, ':a' => $active]);
                flash('success', 'تمت إضافة القسم بنجاح.');
            }
            redirect($self);
        }
        // أخطاء: نعيد عرض النموذج بالقيم المدخلة
        $form = ['id' => $id, 'name' => $name, 'icon' => $icon, 'sort_order' => $sort, 'is_active' => $active];
    } elseif ($action === 'toggle' && $id > 0) {
        $st = db()->prepare('UPDATE categories SET is_active = 1 - is_active WHERE id = :id');
        $st->execute([':id' => $id]);
        flash('success', 'تم تغيير حالة ظهور القسم.');
        redirect($self);
    } elseif ($action === 'delete' && $id > 0) {
        $cnt = db()->prepare('SELECT COUNT(*) FROM products WHERE category_id = :id');
        $cnt->execute([':id' => $id]);
        $n = (int)$cnt->fetchColumn();
        if ($n > 0) {
            flash('error', "لا يمكن حذف القسم لأنه يحتوي على $n منتج. انقل المنتجات لقسم آخر أو احذفها أولًا، أو يمكنك إخفاء القسم بدلًا من حذفه.");
        } else {
            $st = db()->prepare('DELETE FROM categories WHERE id = :id');
            $st->execute([':id' => $id]);
            flash('success', 'تم حذف القسم.');
        }
        redirect($self);
    } else {
        redirect($self);
    }
}

/* ---------- بيانات العرض ---------- */
if (!isset($form)) {
    $editId = (int)($_GET['edit'] ?? 0);
    $form   = ['id' => 0, 'name' => '', 'icon' => '🔧', 'sort_order' => 0, 'is_active' => 1];
    if ($editId > 0) {
        $st = db()->prepare('SELECT id, name, icon, sort_order, is_active FROM categories WHERE id = :id');
        $st->execute([':id' => $editId]);
        $found = $st->fetch();
        if ($found) {
            $form = $found;
        }
    } else {
        $max = (int)db()->query('SELECT COALESCE(MAX(sort_order), 0) FROM categories')->fetchColumn();
        $form['sort_order'] = $max + 1;
    }
}

$cats = db()->query(
    'SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS products_count
       FROM categories c ORDER BY c.sort_order ASC, c.id ASC'
)->fetchAll();

$adminTitle  = 'إدارة الأقسام';
$adminActive = 'categories';
require __DIR__ . '/../includes/admin-header.php';
$isEdit = (int)$form['id'] > 0;
?>
<div class="adm-card">
    <div class="adm-card-head">
        <h2><?= $isEdit ? 'تعديل القسم' : 'إضافة قسم جديد' ?></h2>
        <?php if ($isEdit): ?><a href="<?= e($self) ?>">إلغاء التعديل</a><?php endif; ?>
    </div>
    <form class="adm-form" method="post" action="<?= e($self) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= (int)$form['id'] ?>">

        <div class="adm-grid-2">
            <div class="adm-field">
                <label for="name">اسم القسم *</label>
                <input id="name" name="name" type="text" maxlength="120" value="<?= e((string)$form['name']) ?>" required>
                <?php if (isset($errors['name'])): ?><span class="adm-err"><?= e($errors['name']) ?></span><?php endif; ?>
            </div>
            <div class="adm-field">
                <label for="icon">أيقونة (إيموجي)</label>
                <input id="icon" name="icon" type="text" maxlength="8" value="<?= e((string)$form['icon']) ?>">
                <small>مثال: 🧺 🧊 ❄️ 📺 🔌</small>
            </div>
        </div>
        <div class="adm-grid-2">
            <div class="adm-field">
                <label for="sort_order">ترتيب الظهور</label>
                <input id="sort_order" name="sort_order" type="number" value="<?= (int)$form['sort_order'] ?>">
                <small>الرقم الأصغر يظهر أولًا.</small>
            </div>
            <div class="adm-field">
                <label>الحالة</label>
                <label class="adm-check"><input type="checkbox" name="is_active" value="1" <?= (int)$form['is_active'] ? 'checked' : '' ?>> ظاهر في المتجر</label>
            </div>
        </div>
        <div class="adm-form-actions">
            <button type="submit" class="adm-btn"><?= $isEdit ? 'حفظ التعديلات' : 'إضافة القسم' ?></button>
        </div>
    </form>
</div>

<div class="adm-card">
    <div class="adm-card-head"><h2>الأقسام الحالية (<?= count($cats) ?>)</h2></div>
    <?php if (!$cats): ?>
        <p class="adm-muted">لا توجد أقسام بعد.</p>
    <?php else: ?>
        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead><tr><th>الترتيب</th><th>القسم</th><th>المنتجات</th><th>الحالة</th><th>إجراءات</th></tr></thead>
                <tbody>
                <?php foreach ($cats as $c): ?>
                    <tr>
                        <td><?= (int)$c['sort_order'] ?></td>
                        <td><?= e($c['icon']) ?> <?= e($c['name']) ?></td>
                        <td><?= (int)$c['products_count'] ?></td>
                        <td><span class="adm-tag <?= (int)$c['is_active'] ? 'adm-tag-green' : 'adm-tag-gray' ?>"><?= (int)$c['is_active'] ? 'ظاهر' : 'مخفي' ?></span></td>
                        <td>
                            <div class="adm-actions">
                                <a class="adm-btn adm-btn-sm adm-btn-light" href="<?= e($self . '?edit=' . (int)$c['id']) ?>">تعديل</a>
                                <form method="post" action="<?= e($self) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="toggle">
                                    <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                                    <button type="submit" class="adm-btn adm-btn-sm adm-btn-light"><?= (int)$c['is_active'] ? 'إخفاء' : 'إظهار' ?></button>
                                </form>
                                <form method="post" action="<?= e($self) ?>" data-confirm="هل أنت متأكد من حذف هذا القسم؟">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                                    <button type="submit" class="adm-btn adm-btn-sm adm-btn-danger">حذف</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/admin-footer.php'; ?>
