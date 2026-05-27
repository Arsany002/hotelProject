<!DOCTYPE html>
<html>

<head>
    @include('admin.css')
</head>

<body>
    @include('admin.header')
    @include('admin.sidebar')
    <div class="page-content w-100">

        <div class="page-header mx-0">
            <div class="container-fluid">
                <h2 class="h5 no-margin-bottom">Modify Asset Registry</h2>
            </div>
        </div>

        <section class="no-padding-top w-100">
            <div class="container-fluid">
                <div class="row justify-content-center">
                    <div class="col-12 col-xl-11">

                        <div class="block">
                            <div class="title d-flex justify-content-between align-items-center">
                                <strong>Update Record: #{{ $room->id }} — {{ $room->room_title }}</strong>
                                <span class="badge rounded-pill bg-dark text-muted px-3 py-1 small">MUTATION
                                    ENGINE</span>
                            </div>

                            <div class="block-body">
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

                                @if (session('message'))
                                    <div class="alert alert-success border-0 bg-success bg-opacity-25 mb-4"
                                        style="border-radius: 8px; color: #ffffff !important;">
                                        <strong style="color: #4af2a1; margin-right: 5px;">Success:</strong>
                                        {{ session('message') }}
                                    </div>
                                @endif

                                <form action="{{ url('update_room', $room->id) }}" method="POST"
                                    enctype="multipart/form-data" class="form-horizontal">
                                    @csrf
                                    @method('PUT')

                                    <div class="row">
                                        <div class="col-md-6 mb-4">
                                            <label
                                                class="form-control-label text-white-50 fw-semibold small text-uppercase">Room
                                                Title / Callsign</label>
                                            <input type="text" name="room_title"
                                                class="form-control custom-dark-input"
                                                value="{{ old('room_title', $room->room_title) }}" required>
                                        </div>

                                        <div class="col-md-6 mb-4">
                                            <label
                                                class="form-control-label text-white-50 fw-semibold small text-uppercase">Room
                                                Allocation Type</label>
                                            <select name="room_type" class="form-control custom-dark-input" required>
                                                <option value="single"
                                                    {{ old('room_type', $room->room_type) == 'single' ? 'selected' : '' }}>
                                                    Single Core</option>
                                                <option value="double"
                                                    {{ old('room_type', $room->room_type) == 'double' ? 'selected' : '' }}>
                                                    Dual Core (Double)</option>
                                                <option value="suite"
                                                    {{ old('room_type', $room->room_type) == 'suite' ? 'selected' : '' }}>
                                                    Premium Suite</option>
                                                <option value="deluxe"
                                                    {{ old('room_type', $room->room_type) == 'deluxe' ? 'selected' : '' }}>
                                                    Luxury Deluxe</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6 mb-4">
                                            <label
                                                class="form-control-label text-white-50 fw-semibold small text-uppercase">Wifi
                                                Node Broadcast</label>
                                            <select name="wifi" class="form-control custom-dark-input">
                                                <option value="yes"
                                                    {{ old('wifi', $room->wifi) == 'yes' ? 'selected' : '' }}>Active
                                                    Broadcast (Yes)</option>
                                                <option value="no"
                                                    {{ old('wifi', $room->wifi) == 'no' ? 'selected' : '' }}>Offline /
                                                    Terminated (No)</option>
                                            </select>
                                        </div>

                                        <div class="col-md-6 mb-4">
                                            <label
                                                class="form-control-label text-white-50 fw-semibold small text-uppercase">Visual
                                                Asset Media</label>
                                            <input type="file" name="image"
                                                class="form-control custom-dark-input mb-2">

                                            @if ($room->image)
                                                <div class="d-flex align-items-center gap-2 mt-2 p-2 rounded"
                                                    style="background-color: #1a1a24; border: 1px solid #34373d; width: fit-content;">
                                                    <img src="{{ asset($room->image) }}"
                                                        style="width: 50px; height: 35px; object-fit: cover; border-radius: 4px;"
                                                        alt="Current Asset">
                                                    <span class="text-muted small">Active Database Path Asset</span>
                                                </div>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="mb-4">
                                        <label
                                            class="form-control-label text-white-50 fw-semibold small text-uppercase">Structural
                                            Matrix Description</label>
                                        <textarea name="description" rows="5" class="form-control custom-dark-input">{{ old('description', $room->description) }}</textarea>
                                    </div>

                                    <div class="form-group text-end pt-2 mb-0 d-flex justify-content-end gap-2">
                                        <a href="{{ url('view_room') }}"
                                            class="btn btn-secondary px-4 py-2 fw-semibold tracking-wider text-uppercase text-white"
                                            style="border-radius: 4px; font-size: 0.8rem;">
                                            Abort Stream
                                        </a>
                                        <button type="submit"
                                            class="btn px-4 py-2 fw-semibold tracking-wider text-uppercase text-white custom-submit-btn">
                                            Commit Record Updates
                                        </button>
                                    </div>
                                </form>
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
