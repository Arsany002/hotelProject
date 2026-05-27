<!DOCTYPE html>
<html>

<head>
    @include('admin.css')
</head>

<body>
    @include('admin.header')
    @include('admin.sidebar')
    

    <body> 
            <div class="page-content w-100">

                <div class="page-header mx-0">
                    <div class="container-fluid d-flex justify-content-between align-items-center">
                        <div>
                            <h2 class="h5 no-margin-bottom">Asset Detail Profile</h2>
                        </div>
                        <a href="{{ url('view_room') }}" class="btn btn-sm btn-outline-secondary px-3 py-2 text-uppercase"
                            style="border-color: #4b4b63; color: #a1a5b7;">
                            <i class="fa fa-arrow-left me-1"></i> Return to Stream
                        </a>
                    </div>
                </div>

                <section class="no-padding-top w-100">
                    <div class="container-fluid">
                        <div class="row justify-content-center">
                            <div class="col-12 col-xl-10">

                                <div class="block">
                                    <div class="title d-flex justify-content-between align-items-center">
                                        <strong>Record: #{{ $room->id }} — {{ $room->room_title }}</strong>
                                        <span class="badge rounded-pill bg-dark text-muted px-3 py-1 small"
                                            style="border: 1px solid #34373d;">READ-ONLY NODE</span>
                                    </div>

                                    <div class="block-body">
                                        <div class="row align-items-start">

                                            <div class="col-md-5 mb-4 mb-md-0">
                                                <div class="position-relative overflow-hidden rounded shadow-sm"
                                                    style="border: 1px solid #34373d; background-color: #1a1a24; min-height: 350px;">
                                                    @if ($room->image)
                                                        <img src="{{ asset($room->image) }}"
                                                            class="img-fluid w-100 h-100 position-absolute top-0 start-0"
                                                            style="object-fit: cover;" alt="Room Asset">
                                                    @else
                                                        <div
                                                            class="d-flex align-items-center justify-content-center h-100 text-muted position-absolute top-0 start-0 w-100">
                                                            <div class="text-center">
                                                                <i
                                                                    class="fa fa-picture-o fa-3x mb-2 text-muted opacity-50"></i>
                                                                <p class="small text-uppercase">Visual Asset Offline</p>
                                                            </div>
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>

                                            <div class="col-md-7">
                                                <div class="p-4 rounded shadow-sm"
                                                    style="background-color: #25272c; border: 1px solid #34373d;">

                                                    <h3 class="text-white fw-bold mb-1">{{ $room->room_title }}</h3>
                                                    <p class="text-muted small text-uppercase mb-4"
                                                        style="letter-spacing: 0.08em;">System ID Allocation:
                                                        {{ $room->id }}</p>

                                                    <div class="row mb-4">
                                                        <div class="col-6">
                                                            <span
                                                                class="d-block text-white-50 small text-uppercase mb-1">Room
                                                                Architecture</span>
                                                            <span
                                                                class="text-white fw-semibold text-capitalize fs-5">{{ $room->room_type }}</span>
                                                        </div>
                                                        <div class="col-6">
                                                            <span
                                                                class="d-block text-white-50 small text-uppercase mb-1">Network
                                                                Node</span>
                                                            @if (strtolower($room->wifi) == 'yes')
                                                                <span class="text-success fw-semibold fs-5"><i
                                                                        class="fa fa-wifi me-2"></i> Active</span>
                                                            @else
                                                                <span class="text-danger fw-semibold fs-5"><i
                                                                        class="fa fa-times me-2"></i> Offline</span>
                                                            @endif
                                                        </div>
                                                    </div>

                                                    <hr style="border-color: #34373d; margin: 1.5rem 0;">

                                                    <div class="mb-4">
                                                        <span
                                                            class="d-block text-white-50 small text-uppercase mb-2">Structural
                                                            Details</span>
                                                        <p class="text-white" style="line-height: 1.7; font-size: 0.95rem;">
                                                            {{ $room->description ?? 'No structural description recorded in the current database matrix.' }}
                                                        </p>
                                                    </div>

                                                    <div class="row text-muted small mt-4 pt-3"
                                                        style="border-top: 1px dashed #34373d;">
                                                        <div class="col-6">
                                                            <i class="fa fa-plus-square-o me-1"></i> Created:
                                                            {{ $room->created_at ? $room->created_at->format('M d, Y') : 'N/A' }}
                                                        </div>
                                                        <div class="col-6 text-end">
                                                            <i class="fa fa-refresh me-1"></i> Last Sync:
                                                            {{ $room->updated_at ? $room->updated_at->diffForHumans() : 'N/A' }}
                                                        </div>
                                                    </div>

                                                </div>

                                                <div class="d-flex justify-content-end mt-4">
                                                    <a href="{{ url('edit_room', $room->id) }}"
                                                        class="btn custom-submit-btn px-4 py-2 fw-semibold text-uppercase text-white shadow-sm">
                                                        <i class="fa fa-edit me-2"></i> Modify Asset Parameters
                                                    </a>
                                                </div>

                                            </div>
                                        </div>
                                    </div>
                                </div>

                            </div>
                        </div>
                    </div>
                </section>
            </div>
            <!-- Sidebar Navigation end-->
            @include('admin.footer')
        </body>

    </html>
