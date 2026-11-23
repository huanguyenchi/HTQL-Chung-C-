/*
 * matkhau.js - thêm nút con mắt vào mọi ô mật khẩu để hiện / ẩn mật khẩu.
 * Không cần sửa từng trang: tự tìm tất cả input[type=password].
 */
(function () {
    'use strict';

    function ganNut(o) {
        if (o.dataset.coMat) return;
        o.dataset.coMat = '1';

        var boc = document.createElement('div');
        boc.className = 'o-matkhau';
        o.parentNode.insertBefore(boc, o);
        boc.appendChild(o);

        var nut = document.createElement('button');
        nut.type = 'button';
        nut.className = 'nut-mat';
        nut.tabIndex = -1;
        nut.setAttribute('aria-label', 'Hiện mật khẩu');
        nut.innerHTML = '<i class="bi bi-eye"></i>';
        boc.appendChild(nut);

        nut.addEventListener('click', function () {
            var dangAn = o.type === 'password';
            o.type = dangAn ? 'text' : 'password';
            nut.innerHTML = dangAn ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
            nut.setAttribute('aria-label', dangAn ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
            o.focus();
        });
    }

    function batDau() { document.querySelectorAll('input[type="password"]').forEach(ganNut); }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', batDau);
    else batDau();
})();
