<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>File Manager</title>

    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.2/css/all.min.css"
          integrity="sha512-HK5fgLBL+xu6dm/Ii3z4xhlSUyZgTT9tuc/hSrtw6uzJOvgRr2a9jyxxT1ely+B+xFAmJKVSTbpM/CuL7qxO8w=="
          crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link href="{{ mix('js/plugins/file-manager/css/file-manager.css', 'vendor/backend') }}" rel="stylesheet">
</head>
<body>
<div id="app" class="w-100 h-100">
    <file-manager-popup input_id="{{ $inputId }}" :is_multiple="{{ $isMultiple }}" :options='@json($options)'/>
</div>
<script src="{{mix("js/backend.js", "vendor/backend")}}"></script>
</body>
</html>
