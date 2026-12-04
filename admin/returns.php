<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/returns.php';
require_admin();
header('X-Robots-Tag: noindex, nofollow');
$filter=(string)($_GET['status']??'');
$allowed=['pending_review','approved','rejected','awaiting_product','received','refunded'];
$where=''; $params=[];
if (in_array($filter,$allowed,true)) { $where='WHERE rr.status=:status'; $params[':status']=$filter; }
$st=db()->prepare(
 'SELECT rr.id,rr.reason,rr.status,rr.created_at,o.order_number,o.customer_name,o.customer_email,
  (SELECT COALESCE(SUM(line_total),0) FROM return_request_items WHERE return_request_id=rr.id) AS amount
  FROM return_requests rr INNER JOIN orders o ON o.id=rr.order_id '.$where.' ORDER BY rr.created_at DESC LIMIT 200'
);
$st->execute($params); $rows=$st->fetchAll();
$adminTitle='طلبات الإرجاع'; $adminActive='returns';
require __DIR__.'/../includes/admin-header.php';
?>
<div class="adm-card">
 <div class="adm-card-head"><h2>طلبات الإرجاع والاسترداد</h2><span class="adm-muted"><?= count($rows) ?> طلب</span></div>
 <form method="get" class="adm-form" style="max-width:360px">
  <div class="adm-field"><label for="status">تصفية الحالة</label><select name="status" id="status"><option value="">كل الحالات</option>
  <?php foreach($allowed as $s): ?><option value="<?= e($s) ?>" <?= $filter===$s?'selected':'' ?>><?= e(return_status_label($s)) ?></option><?php endforeach; ?>
  </select></div><button class="adm-btn" type="submit">تطبيق</button>
 </form>
 <div class="adm-table-wrap"><table class="adm-table"><thead><tr><th>رقم الإرجاع</th><th>الطلب</th><th>العميل</th><th>السبب</th><th>القيمة القصوى</th><th>الحالة</th><th>التاريخ</th><th></th></tr></thead><tbody>
 <?php foreach($rows as $r): ?><tr>
  <td>#<?= (int)$r['id'] ?></td><td><?= e($r['order_number']) ?></td><td><?= e($r['customer_name']) ?><br><small><?= e($r['customer_email']) ?></small></td>
  <td><?= e(return_reason_label($r['reason'])) ?></td><td><?= e(number_format((float)$r['amount'],2)) ?> ج.م</td>
  <td><?= e(return_status_label($r['status'])) ?></td><td><?= e(date('Y-m-d',strtotime($r['created_at']))) ?></td>
  <td><a class="adm-btn adm-btn-sm" href="<?= e(url('admin/return-details.php?id='.(int)$r['id'])) ?>">التفاصيل</a></td>
 </tr><?php endforeach; ?>
 <?php if(!$rows): ?><tr><td colspan="8">لا توجد طلبات إرجاع.</td></tr><?php endif; ?>
 </tbody></table></div>
</div>
<?php require __DIR__.'/../includes/admin-footer.php'; ?>
