<!DOCTYPE html>
<html lang="en" class="@yield('html_class')">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'MEDIORA')</title>
    <link rel="stylesheet" href="{{ asset('css/app.min.css') }}?v={{ filemtime(public_path('css/app.min.css')) }}">
    @include('layouts.theme')
@stack('head')
</head>
<body {!! $__env->yieldContent('body_attributes') !!}>
@include('pages.partials.preloader')
@include('pages.partials.ambient')
@yield('content')
@stack('scripts')
</body>
</html>
