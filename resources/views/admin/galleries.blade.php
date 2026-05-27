<!DOCTYPE html>
<html>

<head>
    @include('admin.css')
</head>

<body>
    @include('admin.header')
    @include('admin.sidebar')
    <!-- Sidebar Navigation end-->
    <div class="page-content w-100">

        <div class="page-header mx-0">
            <div class="container-fluid">
                <h2 class="h5 no-margin-bottom">Public Gallery Matrix</h2>
            </div>
        </div>

        <section class="no-padding-top w-100">
            <div class="container-fluid">

                @if (session('message'))
                    <div class="alert alert-success border-0 bg-success bg-opacity-25 mb-4"
                        style="border-radius: 8px; color: #ffffff !important;">
                        <strong style="color: #4af2a1; margin-right: 5px;">Success:</strong> {{ session('message') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger border-0 bg-danger bg-opacity-10 text-danger mb-4"
                        style="border-radius: 8px;">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="row mb-4">
                    <div class="col-lg-12">
                        <div class="block">
                            <div class="title d-flex justify-content-between align-items-center">
                                <strong>Ingest New Media Asset</strong>
                                <span class="badge rounded-pill bg-dark text-muted px-3 py-1 small">UPLOAD NODE</span>
                            </div>

                            <div class="block-body">
                                <form action="{{ url('add_gallery') }}" method="POST" enctype="multipart/form-data"
                                    class="d-flex align-items-end gap-3">
                                    @csrf

                                    <div class="flex-grow-1">
                                        <label
                                            class="form-control-label text-white-50 fw-semibold small text-uppercase">Select
                                            Image File</label>
                                        <input type="file" name="image" class="form-control custom-dark-input"
                                            required>
                                    </div>

                                    <div>
                                        <button type="submit"
                                            class="btn px-4 fw-semibold tracking-wider text-uppercase text-white custom-submit-btn"
                                            style="padding-top: 11px; padding-bottom: 11px;">
                                            <i class="fa fa-cloud-upload me-2"></i> Deploy to Gallery
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-lg-12">
                        <div class="block">
                            <div class="title mb-4">
                                <strong>Active Asset Grid</strong>
                            </div>

                            <div class="block-body">
                                <div class="row g-4">

                                    @foreach ($galleries as $gallery)
                                        <div class="col-6 col-md-4 col-lg-3 mb-4">
                                            <div class="position-relative overflow-hidden rounded shadow-sm group-hover-matrix"
                                                style="border: 1px solid #34373d; background-color: #1a1a24; height: 200px;">

                                                <img src="{{ asset($gallery->image) }}" class="w-100 h-100"
                                                    style="object-fit: cover; transition: transform 0.3s ease;"
                                                    alt="Gallery Asset">

                                                <div style="position: absolute; top: 10px; right: 10px; z-index: 9999;">
                                                    <form action="{{ url('delete_gallery', $gallery->id) }}"
                                                        method="POST"
                                                        onsubmit="return confirm('Are you sure you want to permanently delete this image from the public gallery?');"
                                                        style="margin: 0;">

                                                        @csrf
                                                        @method('POST')

                                                        <button type="submit" title="Delete Asset"
                                                            style="background-color: #dc3545 !important; color: #ffffff !important; border-radius: 50%; width: 35px; height: 35px; display: flex !important; align-items: center; justify-content: center; border: none; cursor: pointer; box-shadow: 0 4px 6px rgba(0,0,0,0.5);">
                                                            <i class="fa fa-trash"
                                                                style="color: #ffffff !important; font-size: 14px;"></i>
                                                        </button>
                                                    </form>
                                                </div>

                                            </div>
                                        </div>
                                    @endforeach

                                    @if ($galleries->isEmpty())
                                        <div class="col-12 text-center py-5 text-muted">
                                            <i class="fa fa-camera-retro fa-4x mb-3 opacity-25 d-block"></i>
                                            <p class="text-uppercase tracking-wider small">No visual assets detected in
                                                the primary database.</p>
                                        </div>
                                    @endif

                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </section>
    </div>

    <style>
        .group-hover-matrix:hover img {
            transform: scale(1.05);
        }
    </style>

    @include('admin.footer')
</body>

</html>
