/*
 * hieuung.js - hiệu ứng chuyển động cho toàn hệ thống (không cần thư viện).
 *  - Thẻ / bảng / khung trượt lên lần lượt khi xuất hiện trên màn hình
 *  - Số liệu đếm dần lên, thanh tiến độ chạy dần
 *  - Hàng trong bảng hiện lần lượt
 *  - Gợn sóng khi bấm nút
 *  - Thông báo thành công tự ẩn sau 6 giây
 * Người dùng bật "giảm chuyển động" trong hệ điều hành -> bỏ qua toàn bộ.
 */
(function () {
    'use strict';

    var goc = document.documentElement;
    var giamChuyenDong = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function hienTatCa() { goc.classList.add('hu-xong'); }
    if (giamChuyenDong || !('IntersectionObserver' in window)) { hienTatCa(); return; }

    var CAC_KHOI = '.page-head, .stat, .card, .hd-tab, .tq-loc, .tk-tabs, .dn-the, .resident-hero .container > *';

    // ---------- Đếm số ----------
    function dinhDang(n, mau) {
        // Giữ đúng kiểu viết của số gốc: có dấu chấm ngăn cách hàng nghìn hay không
        return mau.indexOf('.') >= 0 ? Math.round(n).toLocaleString('vi-VN') : String(Math.round(n));
    }
    function demSo(el) {
        if (el.dataset.huDem) return;
        el.dataset.huDem = '1';
        var dsNut = [];
        var walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT, null);
        while (walker.nextNode()) {
            var t = walker.currentNode, m = t.nodeValue.match(/\d{1,3}(?:\.\d{3})+|\d+/);
            // bỏ qua ngày tháng như 09/2026
            if (m && !/\d\/\d/.test(t.nodeValue)) dsNut.push({ nut: t, mau: m[0], giaTri: parseInt(m[0].replace(/\./g, ''), 10), goc: t.nodeValue });
        }
        if (!dsNut.length) return;
        var batDau = null, thoiGian = 900;
        function buoc(ts) {
            if (!batDau) batDau = ts;
            var p = Math.min(1, (ts - batDau) / thoiGian), e = 1 - Math.pow(1 - p, 3);
            dsNut.forEach(function (d) {
                d.nut.nodeValue = d.goc.replace(d.mau, dinhDang(d.giaTri * e, d.mau));
            });
            if (p < 1) requestAnimationFrame(buoc);
            else dsNut.forEach(function (d) { d.nut.nodeValue = d.goc; });
        }
        requestAnimationFrame(buoc);
    }

    // ---------- Thanh tiến độ ----------
    function chayThanh(khoi) {
        khoi.querySelectorAll('.tq-thanh > span, .progress-bar').forEach(function (t) {
            if (t.dataset.huThanh) return;
            t.dataset.huThanh = '1';
            var dich = t.style.width;
            t.style.width = '0';
            requestAnimationFrame(function () { requestAnimationFrame(function () { t.style.width = dich; }); });
        });
    }

    // ---------- Hiện khối khi cuộn tới ----------
    var hangDoi = [], henGio = null;
    var quanSat = new IntersectionObserver(function (dsMuc) {
        dsMuc.forEach(function (muc) {
            if (!muc.isIntersecting) return;
            quanSat.unobserve(muc.target);
            hangDoi.push(muc.target);
        });
        if (!henGio) henGio = requestAnimationFrame(xuLyHangDoi);
    }, { rootMargin: '0px 0px -40px 0px' });

    function xuLyHangDoi() {
        henGio = null;
        hangDoi.forEach(function (el, i) {
            el.style.setProperty('--hu-tre', Math.min(i * 70, 560) + 'ms');
            el.classList.add('hu-hien');
            setTimeout(function () {
                el.querySelectorAll('.stat .value, .tq-hero, .hd-tab .fs-4, .stat-so').forEach(demSo);
                if (el.matches('.stat')) el.querySelectorAll('.value').forEach(demSo);
                chayThanh(el);
            }, Math.min(i * 70, 560) + 120);
            // Hàng trong bảng hiện lần lượt
            el.querySelectorAll('tbody tr').forEach(function (tr, j) {
                if (j < 15) { tr.style.setProperty('--hu-tre', (Math.min(i * 70, 560) + 150 + j * 35) + 'ms'); tr.classList.add('hu-hang'); }
            });
        });
        hangDoi = [];
    }

    function batDau() {
        document.querySelectorAll(CAC_KHOI).forEach(function (el) {
            if (el.parentElement && el.parentElement.closest('.card, .stat')) return; // khối lồng trong thẻ: đi theo thẻ cha
            el.classList.add('hu-muc');
            quanSat.observe(el);
        });
        hienTatCa(); // từ đây các khối chưa tới lượt đã có class hu-muc nên vẫn ẩn chờ hiệu ứng
    }

    // ---------- Gợn sóng khi bấm nút ----------
    document.addEventListener('pointerdown', function (e) {
        var nut = e.target.closest('.btn, .chatbot-chip, .hd-tab');
        if (!nut || nut.disabled) return;
        var r = nut.getBoundingClientRect(), d = Math.max(r.width, r.height) * 2;
        var song = document.createElement('span');
        song.className = 'hu-song';
        song.style.cssText = 'width:' + d + 'px;height:' + d + 'px;left:' + (e.clientX - r.left - d / 2) + 'px;top:' + (e.clientY - r.top - d / 2) + 'px';
        nut.appendChild(song);
        setTimeout(function () { song.remove(); }, 600);
    });

    // ---------- Thông báo thành công tự ẩn ----------
    function tuAnThongBao() {
        document.querySelectorAll('.alert-success.alert-dismissible').forEach(function (a) {
            setTimeout(function () {
                a.classList.add('hu-an');
                setTimeout(function () { a.remove(); }, 450);
            }, 6000);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { batDau(); tuAnThongBao(); });
    } else { batDau(); tuAnThongBao(); }
})();
