<!DOCTYPE html>
<html lang="en" class="@yield('html_class')">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'MEDIORA')</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <script src="{{ asset('js/tailwind-config.js') }}"></script>
@stack('head')
</head>
<body {!! $__env->yieldContent('body_attributes') !!}>
@yield('content')
@stack('scripts')
</body>
</html>
