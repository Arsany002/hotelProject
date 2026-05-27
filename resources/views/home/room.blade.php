<div class="our_room">
    <div class="container">
        <div class="row">
            <div class="col-md-12">
                <div class="titlepage">
                    <h2>Our Rooms</h2>
                    <p>Explore our highly curated selection of premium accommodations.</p>
                </div>
            </div>
        </div>

        <div class="row">
            @foreach ($rooms as $room)
                <div class="col-md-4 col-sm-6 mb-4">
                    <div id="serv_hover" class="room">

                        <div class="room_img">
                            <figure>
                                @if ($room->image)
                                    <img src="{{ asset($room->image) }}" alt="{{ $room->room_title }}"
                                        style="height: 250px; width: 100%; object-fit: cover;" />
                                @else
                                    <img src="{{ asset('images/default_room.jpg') }}" alt="Default Room"
                                        style="height: 250px; width: 100%; object-fit: cover;" />
                                @endif
                            </figure>
                        </div>

                        <div class="bed_room">
                            <h3>
                                <a href="{{ url('room_details', $room->id) }}"
                                    style="color: inherit; text-decoration: none;">
                                    {{ $room->room_title }}
                                </a>
                            </h3>

                            <p>{{ Str::limit($room->description, 100, '...') }}</p>
                            <a href="{{ url('room_details', $room->id) }}" class="read_more">Read More</a>
                        </div>

                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
