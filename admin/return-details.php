<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/returns.php';
$admin=require_admin();
header('X-Robots-Tag: noindex, nofollow');
$id=(int)($_GET['id']??0);
$pdo=db();
$st=$pdo->prepare('SELECT rr.*,o.order_number,o.total AS order_total,o.payment_status,o.order_status,u.name AS customer_name,u.email AS customer_email FROM return_requests rr INNER JOIN orders o ON o.id=rr.order_id INNER JOIN users u ON u.id=rr.user_id WHERE rr.id=:id LIMIT 1');
$st->execute([':id'=>$id]); $rr=$st->fetch();
if(!$rr){http_response_code(404);exit('طلب الإرجاع غير موجود.');}
$error='';
$proofPath = null;
if(is_post()){
 csrf_check();
 $action=(string)($_POST['action']??'');
 $note=trim(mb_substr((string)($_POST['admin_note']??''),0,2000));
 try{
  if($action==='review' && $rr['status']==='pending_review'){
   $decision=(string)($_POST['decision']??'');
   if(!in_array($decision,['approved','rejected'],true))throw new RuntimeException('اختيار غير صالح.');
   $up=$pdo->prepare('UPDATE return_requests SET status=:status,admin_note=:note,reviewed_by_admin_id=:admin,reviewed_at=NOW() WHERE id=:id AND status=\'pending_review\'');
   $up->execute([':status'=>$decision,':note'=>$note,':admin'=>(int)$admin['id'],':id'=>$id]);
   if($up->rowCount()!==1)throw new RuntimeException('تم تحديث الطلب بالفعل.');
   return_notify_customer((int)$rr['user_id'],'تحديث طلب الإرجاع #'.$id,'تم تحديث حالة طلب الإرجاع إلى: '.return_status_label($decision).($note!==''?("\nملاحظة المتجر: ".$note):''),$id);
   flash('success','تم تحديث طلب الإرجاع.');
  } elseif($action==='awaiting_product' && $rr['status']==='approved'){
   $up=$pdo->prepare("UPDATE return_requests SET status='awaiting_product',admin_note=:note WHERE id=:id AND status='approved'");
   $up->execute([':note'=>$note,':id'=>$id]);
   if($up->rowCount()!==1)throw new RuntimeException('تم تحديث حالة الطلب بالفعل.');
   return_notify_customer((int)$rr['user_id'],'تعليمات إرجاع الطلب #'.$id,'تمت الموافقة على الإرجاع. يرجى التنسيق مع المتجر لإرسال المنتج.',$id);
   flash('success','تم نقل الطلب إلى انتظار استلام المنتج.');
  } elseif($action==='received' && $rr['status']==='awaiting_product'){
   $up=$pdo->prepare("UPDATE return_requests SET status='received',received_at=NOW(),admin_note=:note WHERE id=:id AND status='awaiting_product'");
   $up->execute([':note'=>$note,':id'=>$id]);
   if($up->rowCount()!==1)throw new RuntimeException('تم تحديث حالة الطلب بالفعل.');
   return_notify_customer((int)$rr['user_id'],'استلام المنتجات المرتجعة #'.$id,'تم استلام المنتجات المرتجعة ومراجعتها. سيتم تنفيذ الاسترداد بعد تسجيل التحويل.',$id);
   flash('success','تم تسجيل استلام المنتجات.');
  } elseif($action==='refund' && $rr['status']==='received'){
   $amount=(float)($_POST['amount']??0);
   $reference=clean_text($_POST['transaction_reference']??'',150);
   if($amount<=0 || $reference==='')throw new RuntimeException('أدخل مبلغًا صحيحًا ورقم العملية.');
   $proofPath=return_upload_image($_FILES['proof']??[], 'return-proofs', 5_000_000);
   if(!$proofPath)throw new RuntimeException('ارفع صورة إثبات التحويل أولًا.');
   $pdo->beginTransaction();
   $orderLock=$pdo->prepare('SELECT id FROM orders WHERE id=:order_id FOR UPDATE');
   $orderLock->execute([':order_id'=>(int)$rr['order_id']]);
   $lock=$pdo->prepare("SELECT status FROM return_requests WHERE id=:id FOR UPDATE");
   $lock->execute([':id'=>$id]);
   if($lock->fetchColumn()!=='received')throw new RuntimeException('حالة الطلب تغيرت. حدّث الصفحة.');
   $capSt=$pdo->prepare('SELECT COALESCE(SUM(line_total),0) FROM return_request_items WHERE return_request_id=:id');
   $capSt->execute([':id'=>$id]); $requestCap=(float)$capSt->fetchColumn();
   $paid=return_order_paid_amount((int)$rr['order_id']);
   $otherSt=$pdo->prepare('SELECT COALESCE(SUM(amount),0) FROM refunds rf INNER JOIN return_requests r2 ON r2.id=rf.return_request_id WHERE r2.order_id=:order_id AND rf.return_request_id<>:rid');
   $otherSt->execute([':order_id'=>(int)$rr['order_id'],':rid'=>$id]); $already=(float)$otherSt->fetchColumn();
   if($amount>$requestCap+0.009 || $amount>$paid-$already+0.009)throw new RuntimeException('المبلغ يتجاوز قيمة المنتجات المقبولة أو الرصيد المتاح من المدفوع.');
   $ins=$pdo->prepare('INSERT INTO refunds (return_request_id,amount,transaction_reference,proof_path,admin_note,processed_by_admin_id) VALUES (:id,:amount,:ref,:proof,:note,:admin)');
   $ins->execute([':id'=>$id,':amount'=>number_format($amount,2,'.',''),':ref'=>$reference,':proof'=>$proofPath,':note'=>$note,':admin'=>(int)$admin['id']]);
   $up=$pdo->prepare("UPDATE return_requests SET status='refunded',refunded_at=NOW(),admin_note=:note WHERE id=:id");
   $up->execute([':note'=>$note,':id'=>$id]);
   $pdo->commit();
   $proofPath = null;
   return_notify_customer((int)$rr['user_id'],'تم رد مبلغ طلب الإرجاع #'.$id,'تم تحويل مبلغ '.number_format($amount,2).' جنيه. رقم العملية: '.$reference.'. يمكنك مشاهدة صورة إثبات التحويل داخل تفاصيل طلب الإرجاع في حسابك.',$id);
   flash('success','تم تسجيل الاسترداد وإتاحة صورة الإثبات للعميل.');
  } else { throw new RuntimeException('الإجراء غير متاح في الحالة الحالية.'); }
  redirect(url('admin/return-details.php?id='.$id));
 }catch(Throwable $e){
  if($pdo->inTransaction())$pdo->rollBack();
  if ($proofPath !== null) { @unlink(ROOT_PATH . '/storage/' . $proofPath); }
  $error=$e instanceof RuntimeException?$e->getMessage():'تعذر تحديث الطلب. راجع سجل الأخطاء.';
  if(!($e instanceof RuntimeException))error_log('Senior LG return admin error: '.$e->getMessage());
 }
}
$itemsSt=$pdo->prepare('SELECT * FROM return_request_items WHERE return_request_id=:id');$itemsSt->execute([':id'=>$id]);$items=$itemsSt->fetchAll();
$attSt=$pdo->prepare('SELECT * FROM return_attachments WHERE return_request_id=:id');$attSt->execute([':id'=>$id]);$attachments=$attSt->fetchAll();
$refundSt=$pdo->prepare('SELECT * FROM refunds WHERE return_request_id=:id');$refundSt->execute([':id'=>$id]);$refund=$refundSt->fetch();
$cap=array_sum(array_map(static fn($x)=>(float)$x['line_total'],$items));
$adminTitle='تفاصيل طلب الإرجاع #'.$id;$adminActive='returns';
require __DIR__.'/../includes/admin-header.php';
?>
<div class="adm-card">
 <div class="adm-card-head"><h2>طلب إرجاع #<?= $id ?> — <?= e(return_status_label($rr['status'])) ?></h2><a class="adm-btn adm-btn-sm adm-btn-ghost" href="<?= e(url('admin/returns.php')) ?>">كل الطلبات</a></div>
 <?php if($error): ?><div class="adm-alert adm-alert-error"><?= e($error) ?></div><?php endif; ?>
 <div class="adm-grid-2">
  <div><strong>رقم الطلب:</strong> <?= e($rr['order_number']) ?></div><div><strong>العميل:</strong> <?= e($rr['customer_name']) ?> (<?= e($rr['customer_email']) ?>)</div>
  <div><strong>السبب:</strong> <?= e(return_reason_label($rr['reason'])) ?></div><div><strong>شحن الإرجاع على:</strong> <?= $rr['return_shipping_paid_by']==='store'?'المتجر':'العميل' ?></div>
  <div><strong>طريقة الاسترداد:</strong> <?= $rr['refund_method']==='vodafone_cash'?'فودافون كاش':'تحويل بنكي' ?></div><div><strong>اسم المستفيد:</strong> <?= e($rr['recipient_name']) ?></div>
  <?php if($rr['refund_method']==='vodafone_cash'): ?><div><strong>رقم المحفظة:</strong> <?= e($rr['recipient_phone']) ?></div><?php else: ?><div><strong>البنك:</strong> <?= e($rr['bank_name']) ?></div><div><strong>الحساب / IBAN:</strong> <?= e($rr['bank_account']) ?></div><?php endif; ?>
 </div>
 <p><strong>تفاصيل العميل:</strong><br><?= nl2br(e($rr['customer_note']??'')) ?></p>
 <h3>المنتجات المطلوب إرجاعها</h3>
 <div class="adm-table-wrap"><table class="adm-table"><thead><tr><th>المنتج</th><th>سعر الوحدة</th><th>الكمية</th><th>الإجمالي</th></tr></thead><tbody>
 <?php foreach($items as $it): ?><tr><td><?= e($it['product_name']) ?></td><td><?= e(number_format((float)$it['unit_price'],2)) ?></td><td><?= (int)$it['quantity'] ?></td><td><?= e(number_format((float)$it['line_total'],2)) ?> ج.م</td></tr><?php endforeach; ?>
 </tbody></table></div>
 <p><strong>الحد الأقصى لقيمة المنتجات:</strong> <?= e(number_format($cap,2)) ?> ج.م</p>
 <?php if($attachments): ?><h3>صور العميل</h3><ul><?php foreach($attachments as $a): ?><li><a target="_blank" rel="noopener" href="<?= e(url('return-proof.php?id='.$id.'&attachment='.(int)$a['id'])) ?>"><?= e($a['original_name']) ?></a></li><?php endforeach; ?></ul><?php endif; ?>
 <?php if($rr['admin_note']): ?><p><strong>آخر ملاحظة:</strong> <?= nl2br(e($rr['admin_note'])) ?></p><?php endif; ?>
</div>
<?php if($rr['status']==='pending_review'): ?>
<div class="adm-card"><h2>مراجعة الطلب</h2><form class="adm-form" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="review">
 <div class="adm-field"><label>ملاحظة للعميل (اختياري)</label><textarea name="admin_note" rows="3"></textarea></div>
 <div class="adm-form-actions"><button class="adm-btn" name="decision" value="approved">موافقة على الإرجاع</button><button class="adm-btn adm-btn-danger" name="decision" value="rejected">رفض الطلب</button></div>
</form></div>
<?php elseif($rr['status']==='approved'): ?>
<div class="adm-card"><h2>تأكيد تعليمات الإرجاع</h2><form class="adm-form" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="awaiting_product"><div class="adm-field"><label>تعليمات الاستلام للعميل</label><textarea name="admin_note" rows="3"></textarea></div><button class="adm-btn">إرسال تعليمات الإرجاع</button></form></div>
<?php elseif($rr['status']==='awaiting_product'): ?>
<div class="adm-card"><h2>تسجيل استلام المنتج</h2><form class="adm-form" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="received"><div class="adm-field"><label>ملاحظة الفحص</label><textarea name="admin_note" rows="3"></textarea></div><button class="adm-btn">تم استلام المنتج ومراجعته</button></form></div>
<?php elseif($rr['status']==='received'): ?>
<div class="adm-card"><h2>تسجيل التحويل اليدوي</h2><p class="adm-muted">يجب تنفيذ التحويل خارج المتجر أولًا، ثم تسجيل بياناته ورفع صورة الإثبات.</p>
<form class="adm-form" method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="action" value="refund">
 <div class="adm-field"><label>مبلغ الاسترداد (ج.م)</label><input type="number" name="amount" min="0.01" max="<?= e(number_format($cap,2,'.','')) ?>" step="0.01" required></div>
 <div class="adm-field"><label>رقم العملية</label><input name="transaction_reference" maxlength="150" required></div>
 <div class="adm-field"><label>صورة إثبات التحويل (JPG / PNG / WebP، حتى 5MB)</label><input type="file" name="proof" accept="image/jpeg,image/png,image/webp" required></div>
 <div class="adm-field"><label>ملاحظة للعميل (اختياري)</label><textarea name="admin_note" rows="3"></textarea></div><button class="adm-btn">تأكيد الاسترداد وإرسال الإشعار</button>
</form></div>
<?php elseif($refund): ?>
<div class="adm-card"><h2>بيانات الاسترداد</h2><p>المبلغ: <?= e(number_format((float)$refund['amount'],2)) ?> ج.م</p><p>رقم العملية: <?= e($refund['transaction_reference']) ?></p><a target="_blank" rel="noopener" href="<?= e(url('return-proof.php?id='.$id)) ?>">عرض إثبات التحويل</a></div>
<?php endif; ?>
<?php require __DIR__.'/../includes/admin-footer.php'; ?>
