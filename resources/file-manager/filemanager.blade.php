@extends(backpack_view('blank'))

@section('after_styles')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.2/css/all.min.css"
          integrity="sha512-HK5fgLBL+xu6dm/Ii3z4xhlSUyZgTT9tuc/hSrtw6uzJOvgRr2a9jyxxT1ely+B+xFAmJKVSTbpM/CuL7qxO8w=="
          crossorigin="anonymous" referrerpolicy="no-referrer"/>
    <link href="{{ mix('js/plugins/file-manager/css/file-manager.css', 'vendor/backend') }}" rel="stylesheet">
@endsection

@section('header')
    <section class="container-fluid">
        <h2>
            <span class="text-capitalize">File Manager</span>
            <small>Manage all media files.</small>
        </h2>
    </section>

@endsection

@section('content')
    <div id="app" class="w-100 h-100">
        <file-manager/>
    </div>
@endsection

@section('after_scripts')
    <!-- File manager -->
    <script src="{{mix("js/backend.js", "vendor/backend")}}"></script>
@endsection
