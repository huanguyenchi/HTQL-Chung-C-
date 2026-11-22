{{-- Trợ lý ảo cho cư dân: nút nổi góc phải + khung chat --}}
<div id="chatbot" class="chatbot no-print"
     data-url-batdau="{{ route('cudan.chatbot.batdau') }}"
     data-url-hoi="{{ route('cudan.chatbot.hoi') }}"
     data-url-xoa="{{ route('cudan.chatbot.xoa') }}"
     data-user="{{ auth()->id() }}">
    <button type="button" class="chatbot-fab" id="chatbot-mo" aria-label="Mở trợ lý ảo" aria-expanded="false">
        <i class="bi bi-chat-dots-fill"></i>
        <span class="chatbot-cham" id="chatbot-cham" hidden></span>
    </button>

    <section class="chatbot-khung" id="chatbot-khung" role="dialog" aria-label="Trợ lý ảo Ocean" hidden>
        <header class="chatbot-dau">
            <span class="chatbot-avatar"><i class="bi bi-robot"></i></span>
            <div class="flex-grow-1 lh-sm">
                <div class="fw-semibold">Trợ lý Ocean</div>
                <small class="chatbot-tt"><span class="chatbot-den"></span>Luôn sẵn sàng hỗ trợ</small>
            </div>
            <button type="button" class="chatbot-nut-dau" id="chatbot-xoa" title="Bắt đầu lại cuộc trò chuyện"><i class="bi bi-arrow-counterclockwise"></i></button>
            <button type="button" class="chatbot-nut-dau" id="chatbot-dong" title="Thu nhỏ"><i class="bi bi-dash-lg"></i></button>
        </header>

        <div class="chatbot-noidung" id="chatbot-noidung" aria-live="polite"></div>

        <div class="chatbot-goiy" id="chatbot-goiy"></div>

        <form class="chatbot-nhap" id="chatbot-form" autocomplete="off">
            <input type="text" id="chatbot-o" maxlength="500" placeholder="Hỏi về hóa đơn, điện nước, hợp đồng..." aria-label="Nhập câu hỏi">
            <button type="submit" id="chatbot-gui" aria-label="Gửi"><i class="bi bi-send-fill"></i></button>
        </form>
    </section>
</div>

@push('scripts')
<script>
(function () {
    var goc = document.getElementById('chatbot');
    if (!goc) return;

    var fab = document.getElementById('chatbot-mo'),
        khung = document.getElementById('chatbot-khung'),
        noiDung = document.getElementById('chatbot-noidung'),
        goiY = document.getElementById('chatbot-goiy'),
        form = document.getElementById('chatbot-form'),
        o = document.getElementById('chatbot-o'),
        nutGui = document.getElementById('chatbot-gui'),
        cham = document.getElementById('chatbot-cham'),
        csrf = document.querySelector('meta[name="csrf-token"]').content,
        khoa = 'ocean-chatbot-' + goc.dataset.user,   // lịch sử chat riêng cho từng tài khoản
        tinNhan = [], dangGui = false;

    // Giữ cuộc trò chuyện khi chuyển trang (chỉ trong tab hiện tại)
    function luu() { try { sessionStorage.setItem(khoa, JSON.stringify({ tin: tinNhan.slice(-40), mo: !khung.hidden })); } catch (e) {} }
    function doc() { try { return JSON.parse(sessionStorage.getItem(khoa)) || null; } catch (e) { return null; } }

    function thoat(s) {
        return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; });
    }
    function dinhDang(s) {
        return thoat(s)
            .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
            .replace(/`(.+?)`/g, '<code>$1</code>')
            .replace(/\n/g, '<br>');
    }

    function veTin(t) {
        var div = document.createElement('div');
        div.className = 'chatbot-tin ' + (t.ai ? 'bot' : 'toi');
        var html = '<div class="chatbot-bong">' + dinhDang(t.text) + '</div>';
        if (t.links && t.links.length) {
            html += '<div class="chatbot-links">' + t.links.map(function (l) {
                return '<a href="' + thoat(l.url) + '" class="chatbot-link"><i class="bi bi-arrow-right-circle me-1"></i>' + thoat(l.label) + '</a>';
            }).join('') + '</div>';
        }
        div.innerHTML = html;
        noiDung.appendChild(div);
        noiDung.scrollTop = noiDung.scrollHeight;
    }

    function veGoiY(ds) {
        goiY.innerHTML = '';
        (ds || []).forEach(function (g) {
            var b = document.createElement('button');
            b.type = 'button'; b.className = 'chatbot-chip'; b.textContent = g;
            b.addEventListener('click', function () { gui(g); });
            goiY.appendChild(b);
        });
    }

    function themTin(t) { tinNhan.push(t); veTin(t); luu(); }

    function dangGo(bat) {
        var cu = document.getElementById('chatbot-dang-go');
        if (bat && !cu) {
            var d = document.createElement('div');
            d.id = 'chatbot-dang-go'; d.className = 'chatbot-tin bot';
            d.innerHTML = '<div class="chatbot-bong chatbot-cho"><span></span><span></span><span></span></div>';
            noiDung.appendChild(d); noiDung.scrollTop = noiDung.scrollHeight;
        } else if (!bat && cu) { cu.remove(); }
    }

    function goiApi(url, method, body) {
        return fetch(url, {
            method: method,
            headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
            body: body ? JSON.stringify(body) : undefined,
            credentials: 'same-origin'
        }).then(function (r) {
            if (r.status === 429) throw new Error('Bạn hỏi hơi nhanh, chờ một chút rồi hỏi tiếp nhé.');
            if (r.status === 419 || r.status === 401) throw new Error('Phiên đăng nhập đã hết hạn, hãy tải lại trang.');
            if (!r.ok) throw new Error('Trợ lý đang gặp sự cố, bạn thử lại sau nhé.');
            return r.json();
        });
    }

    function gui(cauHoi) {
        cauHoi = (cauHoi || '').trim();
        if (!cauHoi || dangGui) return;
        dangGui = true; nutGui.disabled = true; o.value = '';
        themTin({ ai: false, text: cauHoi });
        veGoiY([]);
        dangGo(true);
        goiApi(goc.dataset.urlHoi, 'POST', { cauhoi: cauHoi })
            .then(function (d) { dangGo(false); themTin({ ai: true, text: d.text, links: d.links }); veGoiY(d.goiY); })
            .catch(function (e) { dangGo(false); themTin({ ai: true, text: '⚠️ ' + e.message }); })
            .finally(function () { dangGui = false; nutGui.disabled = false; o.focus(); });
    }

    function batDau() {
        dangGo(true);
        goiApi(goc.dataset.urlBatdau, 'GET')
            .then(function (d) {
                dangGo(false); themTin({ ai: true, text: d.text, links: d.links }); veGoiY(d.goiY);
                if (khung.hidden && /⚠️|📄/.test(d.text)) cham.hidden = false; // có việc cần chú ý -> chấm đỏ
            })
            .catch(function (e) { dangGo(false); themTin({ ai: true, text: '⚠️ ' + e.message }); });
    }

    function moDong(mo) {
        khung.hidden = !mo;
        fab.classList.toggle('dang-mo', mo);
        fab.setAttribute('aria-expanded', mo ? 'true' : 'false');
        fab.innerHTML = mo ? '<i class="bi bi-x-lg"></i>' : '<i class="bi bi-chat-dots-fill"></i>';
        if (mo) { cham.hidden = true; noiDung.scrollTop = noiDung.scrollHeight; setTimeout(function () { o.focus(); }, 50); }
        else { fab.appendChild(cham); }
        luu();
    }

    fab.addEventListener('click', function () { moDong(khung.hidden); });
    document.getElementById('chatbot-dong').addEventListener('click', function () { moDong(false); });
    document.getElementById('chatbot-xoa').addEventListener('click', function () {
        goiApi(goc.dataset.urlXoa, 'DELETE').catch(function () {});
        tinNhan = []; noiDung.innerHTML = ''; luu(); batDau();
    });
    form.addEventListener('submit', function (e) { e.preventDefault(); gui(o.value); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !khung.hidden) moDong(false); });

    // Khôi phục cuộc trò chuyện cũ hoặc chào mới
    var cu = doc();
    if (cu && cu.tin && cu.tin.length) {
        tinNhan = cu.tin; tinNhan.forEach(veTin);
        veGoiY(['Tôi còn nợ bao nhiêu?', 'Tiền điện tháng này?', 'SĐT ban quản lý']);
        if (cu.mo) moDong(true);
    } else {
        batDau();
    }
})();
</script>
@endpush
