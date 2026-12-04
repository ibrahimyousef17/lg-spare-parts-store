/* لوحة تحكم سنيور — سلوك بسيط */
(function () {
    'use strict';

    function ready(fn) {
        if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', fn); }
        else { fn(); }
    }

    ready(function () {
        /* تأكيد الحذف */
        document.addEventListener('submit', function (ev) {
            var form = ev.target;
            var msg = form.getAttribute && form.getAttribute('data-confirm');
            if (msg && !window.confirm(msg)) { ev.preventDefault(); }
        });

        /* معاينة الصورة قبل الرفع */
        var fileInput = document.getElementById('image');
        var preview = document.getElementById('image-preview');
        if (fileInput && preview) {
            fileInput.addEventListener('change', function () {
                var f = fileInput.files && fileInput.files[0];
                if (!f) { return; }
                if (f.size > 3 * 1024 * 1024) {
                    window.alert('حجم الصورة أكبر من 3 ميجابايت. اختر صورة أصغر.');
                    fileInput.value = '';
                    return;
                }
                preview.src = URL.createObjectURL(f);
                preview.hidden = false;
            });
        }
    });
})();
