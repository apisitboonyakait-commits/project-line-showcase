@props([
    'title' => config('app.name', 'Aurelia Cove'),
    'description' => 'Aurelia Cove รีสอร์ทหรูริมผาและอ่าวส่วนตัว ดูห้องพัก บทความ และแกลเลอรีบรรยากาศ พร้อมจองห้องพักผ่าน LINE OA',
    'image' => asset('images/hero/hero.jpg'),
    'robots' => 'index, follow',
])

<title>{{ $title }}</title>
<meta name="description" content="{{ $description }}">
<meta name="robots" content="{{ $robots }}">
<link rel="canonical" href="{{ url()->current() }}">
<meta property="og:type" content="website">
<meta property="og:title" content="{{ $title }}">
<meta property="og:description" content="{{ $description }}">
<meta property="og:url" content="{{ url()->current() }}">
<meta property="og:image" content="{{ $image }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $title }}">
<meta name="twitter:description" content="{{ $description }}">
