<!DOCTYPE html>
<html lang="en">

<head>
    @include('home.css')
    <style>
        /* Custom Frontend Styles for the Room Details Page */
        .room-detail-hero {
            width: 100%;
            height: 60vh;
            min-height: 400px;
            object-fit: cover;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .detail-card {
            background: #fff;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
            margin-top: -80px;
            /* Pulls the text card up over the image slightly */
            position: relative;
            z-index: 10;
        }

        .feature-badge {
            display: inline-block;
            padding: 8px 16px;
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 50px;
            font-size: 14px;
            font-weight: 600;
            color: #495057;
            margin-right: 10px;
            margin-bottom: 15px;
        }

        .feature-badge i {
            color: #db6574;
            /* Matching your hotel's accent color */
            margin-right: 5px;
        }

        .booking-box {
            background: #fdfdfd;
            border: 2px solid #f1f2f6;
            border-radius: 12px;
            padding: 30px;
        }

        .btn-book-now {
            background-color: #db6574;
            color: #fff;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1px;
            padding: 15px;
            border-radius: 6px;
            width: 100%;
            transition: 0.3s;
        }

        .btn-book-now:hover {
            background-color: #b84b59;
            color: #fff;
        }
    </style>
</head>

<body class="main-layout">

    <header>
        @include('home.header')
    </header>

    <div class="our_room" style="padding-bottom: 80px; padding-top: 40px;">
        <div class="container">

            <div class="row mb-4">
                <div class="col-12">
                    <a href="{{ url('/') }}" class="text-muted text-decoration-none fw-bold">
                        <i class="fa fa-arrow-left me-2"></i> Back to Home
                    </a>
                </div>
            </div>

            <div class="row">
                <div class="col-12 text-center">
                    @if ($room->image)
                        <img src="{{ asset($room->image) }}" class="room-detail-hero" alt="{{ $room->room_title }}">
                    @else
                        <img src="{{ asset('images/default_room.jpg') }}" class="room-detail-hero"
                            alt="Default Room View">
                    @endif
                </div>
            </div>

            <div class="row justify-content-center">
                <div class="col-lg-10">
                    <div class="detail-card">
                        <div class="row">

                            <div class="col-md-8 pe-md-5">
                                <h1 class="fw-bold mb-3" style="color: #2d3035;">{{ $room->room_title }}</h1>

                                <div class="mb-4">
                                    <span class="feature-badge">
                                        <i class="fa fa-bed"></i> {{ ucfirst($room->room_type) }} Class
                                    </span>
                                    @if (strtolower($room->wifi) == 'yes')
                                        <span class="feature-badge">
                                            <i class="fa fa-wifi"></i> High-Speed Wi-Fi
                                        </span>
                                    @endif
                                </div>

                                <h4 class="mb-3 fw-bold" style="color: #2d3035;">Room Overview</h4>
                                <p style="line-height: 1.8; color: #6c757d; font-size: 16px;">
                                    {{ $room->description }}
                                </p>
                            </div>

                            <div class="col-md-4 mt-5 mt-md-0">
                                <div class="booking-box text-center">
                                    <h4 class="fw-bold mb-2">Reserve This Room</h4>
                                    <p class="text-muted small mb-4">Secure your stay instantly.</p>

                                    @if ($errors->any())
                                        <div class="alert alert-danger p-2 small text-start">
                                            <ul class="mb-0">
                                                @foreach ($errors->all() as $error)
                                                    <li>{{ $error }}</li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    @endif

                                    @if (session('message'))
                                        <div class="alert alert-success p-2 small fw-bold">
                                            {{ session('message') }}
                                        </div>
                                    @endif

                                    <form action="{{ url('add_booking', $room->id) }}" method="POST" enctype="multipart/form-data">
                                        @csrf

                                        <div class="mb-3 text-start">
                                            <label class="small fw-bold text-muted">Full Name</label>
                                            <input type="text" class="form-control" name="name"
                                                value="{{ Auth::check() ? Auth::user()->name : '' }}" required>
                                        </div>

                                        <div class="mb-3 text-start">
                                            <label class="small fw-bold text-muted">Email Address</label>
                                            <input type="email" class="form-control" name="email"
                                                value="{{ Auth::check() ? Auth::user()->email : '' }}" required>
                                        </div>

                                        <div class="mb-3 text-start">
                                            <label class="small fw-bold text-muted">Phone Number</label>
                                            <input type="number" class="form-control" name="phone"
                                                value="{{ Auth::check() ? Auth::user()->phone : '' }}" required>
                                        </div>

                                        <div class="mb-3 text-start">
                                            <label class="small fw-bold text-muted">Check-in Date</label>
                                            <input type="date" class="form-control" name="startDate" required>
                                        </div>

                                        <div class="mb-4 text-start">
                                            <label class="small fw-bold text-muted">Check-out Date</label>
                                            <input type="date" class="form-control" name="endDate" required>
                                        </div>

                                        <button type="submit" class="btn btn-book-now">
                                            Confirm Booking
                                        </button>
                                    </form>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <footer>
        @include('home.footer')
    </footer>

</body>

</html>
