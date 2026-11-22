/*
 * bieudo.js - vẽ biểu đồ SVG nhỏ gọn cho trang Tổng quan (không cần thư viện ngoài).
 *
 * Dùng:  <div class="bieudo" data-bieudo='{"loai":"cot", ...}'></div>
 *   loai: "cot"   - cột đứng (chongCot: true = cột chồng)
 *         "duong" - đường (giá trị null = tháng chưa có số liệu, đường bị ngắt)
 *         "ngang" - thanh ngang (chongCot: true = thanh chồng)
 *   nhan:  ["09/2026", ...]                       nhãn trục / hạng mục
 *   dayso: [{ "ten": "Đã thu", "mau": "#2a78d6", "giatri": [..] }, ...]
 *   donvi: "vnd" | "kWh" | "m³" | "phòng" ...
 *
 * Mỗi biểu đồ có: chú thích (khi >= 2 dãy số), ô xem chi tiết khi rê chuột / Tab,
 * và nút "Xem dạng bảng" để đọc số liệu không cần nhìn màu.
 */
(function () {
    'use strict';

    var NS = 'http://www.w3.org/2000/svg';
    var MAU_LUOI = '#e3edf3', MAU_CHU = '#5b6b8c', MAU_CHU_DAM = '#0b1b3f', MAU_NEN = '#ffffff';

    function svg(tag, attrs, cha) {
        var e = document.createElementNS(NS, tag);
        for (var k in attrs) e.setAttribute(k, attrs[k]);
        if (cha) cha.appendChild(e);
        return e;
    }

    function html(tag, cls, cha, text) {
        var e = document.createElement(tag);
        if (cls) e.className = cls;
        if (text != null) e.textContent = text;
        if (cha) cha.appendChild(e);
        return e;
    }

    // ---------- Định dạng số ----------
    function soVN(v, le) {
        return Number(v).toLocaleString('vi-VN', { maximumFractionDigits: le || 0 });
    }
    function dayDu(v, donvi) {
        if (v == null) return 'chưa có số liệu';
        return donvi === 'vnd' ? soVN(v) + ' đ' : soVN(v) + (donvi ? ' ' + donvi : '');
    }
    function gonTrucY(v, donvi) {
        if (donvi !== 'vnd') return soVN(v);
        if (v >= 1e9) return soVN(v / 1e9, 1) + ' tỷ';
        if (v >= 1e6) return soVN(v / 1e6, 1) + ' tr';
        if (v >= 1e3) return soVN(v / 1e3) + 'k';
        return soVN(v);
    }
    // Đỉnh trục = 4 x bước "tròn" (1, 2, 2.5, 5 x 10^k) để các mốc chia đều, dễ đọc
    function maxDep(m) {
        if (!(m > 0)) return 4;
        var buoc = m / 4, p = Math.pow(10, Math.floor(Math.log10(buoc))), n = buoc / p;
        buoc = (n <= 1 ? 1 : n <= 2 ? 2 : n <= 2.5 ? 2.5 : n <= 5 ? 5 : 10) * p;
        if (buoc < 1) buoc = 1;
        return buoc * 4;
    }

    // Cột / thanh bo 4px ở đầu (phía xa trục)
    function duongBo(x, y, w, h, r, huong) {
        r = Math.min(r, w / 2, h);
        if (huong === 'len') {
            return 'M' + x + ',' + (y + h) + 'V' + (y + r) + 'Q' + x + ',' + y + ' ' + (x + r) + ',' + y +
                'H' + (x + w - r) + 'Q' + (x + w) + ',' + y + ' ' + (x + w) + ',' + (y + r) + 'V' + (y + h) + 'Z';
        }
        return 'M' + x + ',' + y + 'H' + (x + w - r) + 'Q' + (x + w) + ',' + y + ' ' + (x + w) + ',' + (y + r) +
            'V' + (y + h - r) + 'Q' + (x + w) + ',' + (y + h) + ' ' + (x + w - r) + ',' + (y + h) + 'H' + x + 'Z';
    }

    // ---------- Ô chi tiết (tooltip) ----------
    function taoTooltip(khung) {
        var t = html('div', 'bd-tooltip', khung);
        t.setAttribute('role', 'status');
        t.hidden = true;
        return t;
    }
    function hienTooltip(t, khung, x, y, tieuDe, dong) {
        t.innerHTML = '';
        html('div', 'bd-tt-tieude', t, tieuDe);
        dong.forEach(function (d) {
            var r = html('div', 'bd-tt-dong', t);
            if (d.mau) { var c = html('span', 'bd-cham', r); c.style.background = d.mau; }
            html('span', 'bd-tt-ten', r, d.ten);
            html('strong', null, r, d.giatri);
        });
        t.hidden = false;
        var w = khung.clientWidth, tw = t.offsetWidth;
        var left = x + 14;
        if (left + tw > w) left = x - tw - 14;
        t.style.left = Math.max(0, left) + 'px';
        t.style.top = Math.max(0, y - t.offsetHeight / 2) + 'px';
    }

    // ---------- Chú thích & bảng ----------
    function chuThich(khung, cfg) {
        if (cfg.dayso.length < 2) return;
        var l = html('div', 'bd-chuthich', khung);
        cfg.dayso.forEach(function (d) {
            var m = html('span', 'bd-ct-muc', l);
            var c = html('span', 'bd-cham', m); c.style.background = d.mau;
            m.appendChild(document.createTextNode(d.ten));
        });
    }
    function bangSoLieu(goc, cfg) {
        var det = html('details', 'bd-bang', goc);
        html('summary', null, det, 'Xem dạng bảng');
        var wrap = html('div', 'table-responsive', det);
        var tb = html('table', 'table table-sm mb-0', wrap);
        var tr = html('tr', null, html('thead', null, tb));
        html('th', null, tr, cfg.tenNhan || '');
        cfg.dayso.forEach(function (d) { html('th', 'text-end', tr, d.ten); });
        if (cfg.dayso.length > 1 && cfg.loai !== 'duong') html('th', 'text-end', tr, 'Tổng');
        var body = html('tbody', null, tb);
        cfg.nhan.forEach(function (n, i) {
            var r = html('tr', null, body), tong = 0;
            html('td', null, r, n);
            cfg.dayso.forEach(function (d) { tong += d.giatri[i] || 0; html('td', 'text-end', r, dayDu(d.giatri[i], cfg.donvi)); });
            if (cfg.dayso.length > 1 && cfg.loai !== 'duong') html('td', 'text-end fw-semibold', r, dayDu(tong, cfg.donvi));
        });
    }

    // ---------- Cột đứng ----------
    function veCot(khung, cfg, W) {
        var H = cfg.cao || 260, m = { t: 14, r: 8, b: 30, l: 52 };
        var pw = W - m.l - m.r, ph = H - m.t - m.b, n = cfg.nhan.length;
        var tongCot = cfg.nhan.map(function (_, i) {
            return cfg.chongCot
                ? cfg.dayso.reduce(function (s, d) { return s + (d.giatri[i] || 0); }, 0)
                : Math.max.apply(null, cfg.dayso.map(function (d) { return d.giatri[i] || 0; }));
        });
        var ymax = maxDep(Math.max.apply(null, tongCot.concat([0])));
        var s = svg('svg', { width: W, height: H, viewBox: '0 0 ' + W + ' ' + H, role: 'img', 'aria-label': cfg.moTa || '' }, khung);

        for (var k = 0; k <= 4; k++) {
            var gy = m.t + ph - ph * k / 4;
            svg('line', { x1: m.l, x2: W - m.r, y1: gy, y2: gy, stroke: k === 0 ? '#c9d6e2' : MAU_LUOI, 'stroke-width': 1 }, s);
            var tx = svg('text', { x: m.l - 8, y: gy + 4, 'text-anchor': 'end', 'font-size': 11, fill: MAU_CHU }, s);
            tx.textContent = gonTrucY(ymax * k / 4, cfg.donvi);
        }

        var band = pw / n, nhom = cfg.chongCot ? 1 : cfg.dayso.length;
        var bw = Math.min(34, band * 0.62), bwCon = nhom > 1 ? (bw - 2 * (nhom - 1)) / nhom : bw;
        var buoc = n > 12 ? Math.ceil(n / 12) : 1;
        var nen = svg('g', {}, s), lop = svg('g', {}, s), cham = svg('g', {}, s);
        var tt = taoTooltip(khung);

        cfg.nhan.forEach(function (nhan, i) {
            var cx = m.l + band * i + band / 2, x0 = cx - bw / 2;
            if (i % buoc === 0 || i === n - 1) {
                var lx = svg('text', { x: cx, y: H - 10, 'text-anchor': 'middle', 'font-size': 11, fill: MAU_CHU }, s);
                lx.textContent = cfg.nhanNgan ? cfg.nhanNgan[i] : nhan;
            }
            var dinh = m.t + ph, dsDoan = [];
            cfg.dayso.forEach(function (d, j) {
                var v = d.giatri[i] || 0;
                if (v > 0) dsDoan.push({ j: j, v: v });
            });
            dsDoan.forEach(function (doan, idx) {
                var d = cfg.dayso[doan.j], h = ph * doan.v / ymax;
                if (cfg.chongCot) {
                    var y = dinh - h, laTren = idx === dsDoan.length - 1;
                    var hVe = laTren ? h : Math.max(0, h - 2); // khe 2px giữa các đoạn
                    svg('path', { d: laTren ? duongBo(x0, y, bw, hVe, 4, 'len') : 'M' + x0 + ',' + (y + 2) + 'h' + bw + 'v' + hVe + 'h' + (-bw) + 'Z', fill: d.mau, class: 'bd-cot', style: '--hu-tre:' + (i * 45) + 'ms' }, lop);
                    dinh = y;
                } else {
                    var xx = x0 + doan.j * (bwCon + 2);
                    svg('path', { d: duongBo(xx, m.t + ph - h, bwCon, h, 4, 'len'), fill: d.mau, class: 'bd-cot', style: '--hu-tre:' + (i * 45) + 'ms' }, lop);
                }
            });

            // Vùng rê chuột rộng bằng cả cột (dễ trỏ hơn thanh mảnh)
            var hit = svg('rect', { x: m.l + band * i, y: m.t, width: band, height: ph, fill: 'transparent', tabindex: 0, class: 'bd-hit' }, cham);
            hit.setAttribute('aria-label', nhan + ': ' + cfg.dayso.map(function (d) { return d.ten + ' ' + dayDu(d.giatri[i], cfg.donvi); }).join(', '));
            var nenCot = svg('rect', { x: m.l + band * i + 2, y: m.t, width: band - 4, height: ph, fill: '#eef6fb', rx: 6, opacity: 0 }, nen);
            function vao() {
                nenCot.setAttribute('opacity', 1);
                var dong = cfg.dayso.map(function (d) { return { mau: d.mau, ten: d.ten, giatri: dayDu(d.giatri[i] || 0, cfg.donvi) }; });
                if (cfg.chongCot && cfg.dayso.length > 1) dong.push({ ten: 'Tổng', giatri: dayDu(tongCot[i], cfg.donvi) });
                hienTooltip(tt, khung, cx, m.t + ph / 2, (cfg.tienToNhan || '') + nhan, dong);
            }
            function ra() { nenCot.setAttribute('opacity', 0); tt.hidden = true; }
            hit.addEventListener('mouseenter', vao); hit.addEventListener('focus', vao);
            hit.addEventListener('mouseleave', ra); hit.addEventListener('blur', ra);
        });

        // Nhãn trực tiếp chọn lọc: chỉ ghi tổng ở cột cao nhất
        var iMax = tongCot.indexOf(Math.max.apply(null, tongCot));
        if (tongCot[iMax] > 0) {
            var lb = svg('text', { x: m.l + band * iMax + band / 2, y: m.t + ph - ph * tongCot[iMax] / ymax - 6, 'text-anchor': 'middle', 'font-size': 11, 'font-weight': 600, fill: MAU_CHU_DAM, class: 'bd-chu', style: '--hu-tre:' + (n * 45 + 500) + 'ms' }, s);
            lb.textContent = gonTrucY(tongCot[iMax], cfg.donvi);
        }
    }

    // ---------- Đường ----------
    function veDuong(khung, cfg, W) {
        var H = cfg.cao || 220, m = { t: 18, r: 46, b: 30, l: 46 };
        var pw = W - m.l - m.r, ph = H - m.t - m.b, n = cfg.nhan.length;
        var tatCa = [];
        cfg.dayso.forEach(function (d) { d.giatri.forEach(function (v) { if (v != null) tatCa.push(v); }); });
        var ymax = maxDep(Math.max.apply(null, tatCa.concat([0])));
        var s = svg('svg', { width: W, height: H, viewBox: '0 0 ' + W + ' ' + H, role: 'img', 'aria-label': cfg.moTa || '' }, khung);
        var X = function (i) { return m.l + (n === 1 ? pw / 2 : pw * i / (n - 1)); };
        var Y = function (v) { return m.t + ph - ph * v / ymax; };

        for (var k = 0; k <= 4; k++) {
            var gy = m.t + ph - ph * k / 4;
            svg('line', { x1: m.l, x2: W - m.r, y1: gy, y2: gy, stroke: k === 0 ? '#c9d6e2' : MAU_LUOI, 'stroke-width': 1 }, s);
            var tx = svg('text', { x: m.l - 8, y: gy + 4, 'text-anchor': 'end', 'font-size': 11, fill: MAU_CHU }, s);
            tx.textContent = gonTrucY(ymax * k / 4, cfg.donvi);
        }
        var buoc = n > 12 ? Math.ceil(n / 12) : 1;
        cfg.nhan.forEach(function (nhan, i) {
            if (i % buoc === 0 || i === n - 1) {
                var lx = svg('text', { x: X(i), y: H - 10, 'text-anchor': 'middle', 'font-size': 11, fill: MAU_CHU }, s);
                lx.textContent = cfg.nhanNgan ? cfg.nhanNgan[i] : nhan;
            }
        });

        var doc = svg('line', { y1: m.t, y2: m.t + ph, stroke: '#9fb3c8', 'stroke-width': 1, opacity: 0 }, s);
        cfg.dayso.forEach(function (d) {
            var p = '', dangVe = false;
            d.giatri.forEach(function (v, i) {
                if (v == null) { dangVe = false; return; }
                p += (dangVe ? 'L' : 'M') + X(i) + ',' + Y(v);
                dangVe = true;
            });
            var duong = svg('path', { d: p, fill: 'none', stroke: d.mau, 'stroke-width': 2, 'stroke-linejoin': 'round', 'stroke-linecap': 'round', class: 'bd-duong' }, s);
            try { var dai = Math.ceil(duong.getTotalLength()) + 2; duong.style.strokeDasharray = dai; duong.style.setProperty('--dai', dai); } catch (e) {}
            d.giatri.forEach(function (v, i) {
                if (v != null) svg('circle', { cx: X(i), cy: Y(v), r: 4, fill: d.mau, stroke: MAU_NEN, 'stroke-width': 2, class: 'bd-diem', style: '--hu-tre:' + Math.round(200 + 1100 * i / Math.max(1, n - 1)) + 'ms' }, s);
            });
            // Nhãn trực tiếp ở điểm cuối có số liệu
            for (var i = d.giatri.length - 1; i >= 0; i--) {
                if (d.giatri[i] != null) {
                    var t = svg('text', { x: X(i) + 8, y: Y(d.giatri[i]) + 4, 'font-size': 11, 'font-weight': 600, fill: MAU_CHU_DAM, class: 'bd-chu', style: '--hu-tre:1300ms' }, s);
                    t.textContent = soVN(d.giatri[i]);
                    break;
                }
            }
        });

        var tt = taoTooltip(khung), band = n > 1 ? pw / (n - 1) : pw;
        cfg.nhan.forEach(function (nhan, i) {
            var hit = svg('rect', { x: X(i) - band / 2, y: m.t, width: band, height: ph, fill: 'transparent', tabindex: 0, class: 'bd-hit' }, s);
            hit.setAttribute('aria-label', nhan + ': ' + cfg.dayso.map(function (d) { return d.ten + ' ' + dayDu(d.giatri[i], cfg.donvi); }).join(', '));
            function vao() {
                doc.setAttribute('x1', X(i)); doc.setAttribute('x2', X(i)); doc.setAttribute('opacity', 1);
                hienTooltip(tt, khung, X(i), m.t + ph / 2, (cfg.tienToNhan || '') + nhan,
                    cfg.dayso.map(function (d) { return { mau: d.mau, ten: d.ten, giatri: dayDu(d.giatri[i], cfg.donvi) }; }));
            }
            function ra() { doc.setAttribute('opacity', 0); tt.hidden = true; }
            hit.addEventListener('mouseenter', vao); hit.addEventListener('focus', vao);
            hit.addEventListener('mouseleave', ra); hit.addEventListener('blur', ra);
        });
    }

    // ---------- Thanh ngang ----------
    function veNgang(khung, cfg, W) {
        var n = cfg.nhan.length, hang = 34, m = { t: 6, r: 96, b: 6, l: cfg.rongNhan || 92 };
        var H = m.t + m.b + hang * n, pw = W - m.l - m.r;
        var tong = cfg.nhan.map(function (_, i) {
            return cfg.dayso.reduce(function (s, d) { return s + (d.giatri[i] || 0); }, 0);
        });
        var xmax = cfg.chongCot ? Math.max.apply(null, tong.concat([1])) : Math.max.apply(null, cfg.dayso[0].giatri.concat([1]));
        var s = svg('svg', { width: W, height: H, viewBox: '0 0 ' + W + ' ' + H, role: 'img', 'aria-label': cfg.moTa || '' }, khung);
        var tt = taoTooltip(khung);
        svg('line', { x1: m.l, x2: m.l, y1: m.t, y2: H - m.b, stroke: '#c9d6e2', 'stroke-width': 1 }, s);

        cfg.nhan.forEach(function (nhan, i) {
            var y = m.t + hang * i + 8, bh = hang - 16, x = m.l;
            var ln = svg('text', { x: m.l - 10, y: y + bh / 2 + 4, 'text-anchor': 'end', 'font-size': 12, fill: MAU_CHU_DAM }, s);
            ln.textContent = nhan;
            var ds = cfg.chongCot ? cfg.dayso : [cfg.dayso[0]];
            var conLai = ds.filter(function (d) { return (d.giatri[i] || 0) > 0; });
            conLai.forEach(function (d, idx) {
                var w = pw * (d.giatri[i] || 0) / xmax, cuoi = idx === conLai.length - 1;
                var wVe = cuoi ? w : Math.max(0, w - 2);
                svg('path', { d: cuoi ? duongBo(x, y, wVe, bh, 4, 'phai') : 'M' + x + ',' + y + 'h' + wVe + 'v' + bh + 'h' + (-wVe) + 'Z', fill: d.mau, class: 'bd-thanh', style: '--hu-tre:' + (i * 90 + idx * 60) + 'ms' }, s);
                x += w;
            });
            var giaTriCuoi = cfg.chongCot ? tong[i] : (cfg.dayso[0].giatri[i] || 0);
            var nv = svg('text', { x: x + 8, y: y + bh / 2 + 4, 'font-size': 12, 'font-weight': 600, fill: MAU_CHU_DAM, class: 'bd-chu', style: '--hu-tre:' + (i * 90 + 700) + 'ms' }, s);
            nv.textContent = cfg.nhanGiaTri ? cfg.nhanGiaTri[i] : (cfg.donvi === 'vnd' ? gonTrucY(giaTriCuoi, 'vnd') : soVN(giaTriCuoi) + ' ' + (cfg.donvi || ''));

            var hit = svg('rect', { x: 0, y: m.t + hang * i, width: W, height: hang, fill: 'transparent', tabindex: 0, class: 'bd-hit' }, s);
            hit.setAttribute('aria-label', nhan + ': ' + ds.map(function (d) { return d.ten + ' ' + dayDu(d.giatri[i], cfg.donvi); }).join(', '));
            function vao() {
                hienTooltip(tt, khung, Math.min(x, W - 60), y + bh / 2, nhan,
                    ds.map(function (d) { return { mau: d.mau, ten: d.ten, giatri: dayDu(d.giatri[i] || 0, cfg.donvi) }; }));
            }
            function ra() { tt.hidden = true; }
            hit.addEventListener('mouseenter', vao); hit.addEventListener('focus', vao);
            hit.addEventListener('mouseleave', ra); hit.addEventListener('blur', ra);
        });
    }

    function ve(goc) {
        var cfg;
        try { cfg = JSON.parse(goc.getAttribute('data-bieudo')); } catch (e) { return; }
        goc.innerHTML = '';
        chuThich(goc, cfg);
        var khung = html('div', 'bd-khung', goc);
        var W = Math.max(260, khung.clientWidth || goc.clientWidth || 600);
        if (cfg.loai === 'cot') veCot(khung, cfg, W);
        else if (cfg.loai === 'duong') veDuong(khung, cfg, W);
        else veNgang(khung, cfg, W);
        bangSoLieu(goc, cfg);
        hieuUng(goc, khung);
    }

    // Chạy hiệu ứng vẽ khi biểu đồ cuộn vào màn hình (chỉ lần đầu; vẽ lại do đổi kích thước thì hiện ngay)
    function hieuUng(goc, khung) {
        var giam = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (goc._daChay || giam || !('IntersectionObserver' in window)) return;
        khung.classList.add('bd-cho');
        var qs = new IntersectionObserver(function (ds) {
            if (!ds[0].isIntersecting) return;
            qs.disconnect();
            goc._daChay = true;
            setTimeout(function () { khung.classList.remove('bd-cho'); khung.classList.add('bd-chay'); }, 250);
        }, { threshold: 0.3 });
        qs.observe(khung);
    }

    // Chỉ vẽ lại khi bề rộng khung thật sự đổi (tránh mất ô chi tiết / bảng đang mở)
    function veTatCa() {
        document.querySelectorAll('.bieudo').forEach(function (goc) {
            var w = goc.clientWidth;
            if (goc._rong === w) return;
            goc._rong = w;
            ve(goc);
        });
    }

    var hen;
    window.addEventListener('resize', function () { clearTimeout(hen); hen = setTimeout(veTatCa, 150); });
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', veTatCa);
    else veTatCa();
})();
