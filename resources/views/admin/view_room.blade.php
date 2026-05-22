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
            <div class="container-fluid d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="h5 no-margin-bottom">Active Room Inventory</h2>
                    <p class="text-muted mb-0 small text-uppercase" style="letter-spacing: 0.05em;">Database Cluster:
                        rooms</p>
                </div>
                <a href="{{ url('create_room') }}"
                    class="btn custom-submit-btn px-3 py-2 fw-semibold text-uppercase text-white">
                    <i class="fa fa-plus me-2"></i> Add New Room
                </a>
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

                <div class="block">
                    <div class="title d-flex justify-content-between align-items-center">
                        <strong>Datatable Mapping Matrix</strong>
                        <span class="badge rounded-pill bg-dark text-muted px-3 py-2 small">
                            Total Records: {{ $rooms->count() }}
                        </span>
                    </div>

                    <div class="table-responsive">
                        <table class="table custom-dark-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th style="width: 70px;">ID</th>
                                    <th style="width: 100px;">Media</th>
                                    <th>Room Title</th>
                                    <th>Room Type</th>
                                    <th>Wifi Availability</th>
                                    <th>Description</th>
                                    <th class="text-end" style="width: 260px;">Operations</th>
                                </tr>
                            </thead>
                            <tbody>

                                @foreach ($rooms as $room)
                                    <tr>
                                        <td class="text-white fw-bold">#{{ $room->id }}</td>

                                        <td>
                                            <div class="custom-table-media-frame">
                                                @if ($room->image)
                                                    <img src="{{ asset($room->image) }}"
                                                        class="img-fluid rounded object-cover h-100 w-100"
                                                        alt="Room Layout Preview">
                                                @else
                                                    <div class="d-flex align-items-center justify-content-center h-100 text-muted"
                                                        style="background-color: #1a1a24;">
                                                        <i class="fa fa-picture-o"></i>
                                                    </div>
                                                @endif
                                            </div>
                                        </td>

                                        <td>
                                            <span class="text-white fw-semibold d-block">{{ $room->room_title }}</span>
                                        </td>

                                        <td>
                                            @if (strtolower($room->room_type) == 'suite' || strtolower($room->room_type) == 'deluxe')
                                                <span
                                                    class="badge custom-table-badge badge-suite">{{ ucfirst($room->room_type) }}</span>
                                            @else
                                                <span
                                                    class="badge custom-table-badge badge-single">{{ ucfirst($room->room_type) }}</span>
                                            @endif
                                        </td>

                                        <td>
                                            @if (strtolower($room->wifi) == 'yes')
                                                <span class="text-success small fw-semibold">
                                                    <i class="fa fa-wifi me-1"></i> Available
                                                </span>
                                            @else
                                                <span class="text-danger small fw-semibold">
                                                    <i class="fa fa-times me-1"></i> Disconnected
                                                </span>
                                            @endif
                                        </td>

                                        <td>
                                            <p class="text-muted mb-0 small text-truncate-custom"
                                                title="{{ $room->description }}">
                                                {{ $room->description ?? 'No description registered.' }}
                                            </p>
                                        </td>

                                        <td class="text-end">
                                            <div class="d-flex justify-content-end gap-2">
                                                <a href="{{ url('room_details', $room->id) }}"
                                                    class="btn btn-sm custom-btn-show">
                                                    <i class="fa fa-eye me-1"></i> Show
                                                </a>

                                                <a href="{{ url('edit_room', $room->id) }}"
                                                    class="btn btn-sm custom-btn-edit">
                                                    <i class="fa fa-edit me-1"></i> Edit
                                                </a>

                                                <a href="{{ url('delete_room', $room->id) }}"
                                                    class="btn btn-sm custom-btn-delete"
                                                    onclick="return confirm('Are you certain you want to purge this record entry out of the live database database streams?')">
                                                    <i class="fa fa-trash me-1"></i> Delete
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach

                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </section>
    </div>
    @include('admin.footer')
</body>

</html>
