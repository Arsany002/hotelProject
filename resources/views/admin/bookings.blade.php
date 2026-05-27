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
                <h2 class="h5 no-margin-bottom">Booking Management Matrix</h2>
            </div>
        </div>

        <section class="no-padding-top w-100">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-lg-12">

                        @if (session('message'))
                            <div class="alert alert-success border-0 bg-success bg-opacity-25 mb-4"
                                style="border-radius: 8px; color: #ffffff !important;">
                                <strong style="color: #4af2a1; margin-right: 5px;">System Notice:</strong>
                                {{ session('message') }}
                            </div>
                        @endif

                        <div class="block">
                            <div class="title d-flex justify-content-between align-items-center">
                                <strong>Global Reservation Queue</strong>
                                <span class="badge rounded-pill bg-dark text-muted px-3 py-1 small">REAL-TIME
                                    DATA</span>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-striped table-hover text-white mb-0"
                                    style="font-size: 0.9rem;">
                                    <thead>
                                        <tr style="border-bottom: 2px solid #34373d;">
                                            <th># ID</th>
                                            <th>Guest Details</th>
                                            <th>Allocated Room</th>
                                            <th>Arrival Date</th>
                                            <th>Departure Date</th>
                                            <th>Network Status</th>
                                            <th class="text-end">Command Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>

                                        @foreach ($bookings as $booking)
                                            <tr>
                                                <td class="align-middle fw-bold text-muted">{{ $booking->id }}</td>

                                                <td class="align-middle">
                                                    <div class="fw-bold text-white">{{ $booking->name }}</div>
                                                    <div class="text-white-50 small"><i
                                                            class="fa fa-envelope-o me-1"></i> {{ $booking->email }}
                                                    </div>
                                                    <div class="text-white-50 small"><i class="fa fa-phone me-1"></i>
                                                        {{ $booking->phone }}</div>
                                                </td>

                                                <td class="align-middle">
                                                    <span class="text-info fw-bold">
                                                        {{ $booking->room ? $booking->room->room_title : 'Room Deleted/Offline' }}
                                                    </span>
                                                </td>

                                                <td class="align-middle text-white-50">{{ $booking->start_date }}</td>
                                                <td class="align-middle text-white-50">{{ $booking->end_date }}</td>

                                                <td class="align-middle">
                                                    @if ($booking->status == 'approved')
                                                        <span
                                                            class="badge bg-success px-3 py-2 text-uppercase tracking-wider">Approved</span>
                                                    @elseif($booking->status == 'rejected')
                                                        <span
                                                            class="badge bg-danger px-3 py-2 text-uppercase tracking-wider">Rejected</span>
                                                    @else
                                                        <span
                                                            class="badge bg-warning text-dark px-3 py-2 text-uppercase tracking-wider">Pending</span>
                                                    @endif
                                                </td>

                                                <td class="align-middle text-end">
                                                    <div class="btn-group" role="group">
                                                        <a href="{{ url('approve_booking', $booking->id) }}"
                                                            class="btn btn-sm btn-outline-success" title="Approve">
                                                            <i class="fa fa-check"></i>
                                                        </a>
                                                        <a href="{{ url('reject_booking', $booking->id) }}"
                                                            class="btn btn-sm btn-outline-warning" title="Reject">
                                                            <i class="fa fa-times"></i>
                                                        </a>
                                                        <a href="{{ url('delete_booking', $booking->id) }}"
                                                            class="btn btn-sm btn-outline-danger" title="Delete Record"
                                                            onclick="return confirm('Are you sure you want to permanently delete this reservation?');">
                                                            <i class="fa fa-trash"></i>
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach

                                        @if ($bookings->isEmpty())
                                            <tr>
                                                <td colspan="7" class="text-center py-4 text-muted">
                                                    <i class="fa fa-inbox fa-3x mb-3 opacity-50 d-block"></i>
                                                    No active booking requests in the network.
                                                </td>
                                            </tr>
                                        @endif

                                    </tbody>
                                </table>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </section>
    </div>

    @include('admin.footer')
</body>

</html>
