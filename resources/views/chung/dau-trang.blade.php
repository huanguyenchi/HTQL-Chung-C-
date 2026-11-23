<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'Trang chủ') · Chung cư Ocean</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="{{ asset('css/giaodien.css') }}?v={{ filemtime(public_path('css/giaodien.css')) }}" rel="stylesheet">
{{-- Hiệu ứng: ẩn các khối chờ hiệu ứng trượt lên; tự hiện lại sau 2,5 giây nếu JS lỗi --}}
<script>document.documentElement.classList.add('hu-js');setTimeout(function(){document.documentElement.classList.add('hu-xong')},2500);</script>
<script src="{{ asset('js/hieuung.js') }}?v={{ filemtime(public_path('js/hieuung.js')) }}" defer></script>
<script src="{{ asset('js/matkhau.js') }}?v={{ filemtime(public_path('js/matkhau.js')) }}" defer></script>
