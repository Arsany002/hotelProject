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
                <h2 class="h5 no-margin-bottom">System Room Matrix</h2>
            </div>
        </div>

        <section class="no-padding-top w-100">
            <div class="container-fluid">
                <div class="row justify-content-center">
                    <div class="col-12 col-xl-11">
                        
                        <div class="block">
                            <div class="title">
                                <strong>Initialize New Asset Record</strong>
                            </div>
                            
                            <div class="block-body">
                                @if ($errors->any())
                                    <div class="alert alert-danger border-0 bg-danger bg-opacity-10 text-danger mb-4" style="border-radius: 8px;">
                                        <ul class="mb-0">
                                            @foreach ($errors->all() as $error)
                                                <li>{{ $error }}</li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif

                                @if(session('message'))
                                    <div class="alert alert-success border-0 bg-success bg-opacity-25 mb-4" style="border-radius: 8px; color: #ffffff !important;">
                                        <strong style="color: #4af2a1; margin-right: 5px;">Success:</strong> {{ session('message') }}
                                    </div>
                                @endif

                                <form action="{{ url('add_room') }}" method="POST" enctype="multipart/form-data" class="form-horizontal">
                                    @csrf

                                    <div class="row">
                                        <div class="col-md-6 mb-4">
                                            <label class="form-control-label text-white-50 fw-semibold small text-uppercase">Room Title / Callsign</label>
                                            <input type="text" name="room_title" class="form-control custom-dark-input" placeholder="e.g. Imperial Suite Delta" required>
                                        </div>

                                        <div class="col-md-6 mb-4">
                                            <label class="form-control-label text-white-50 fw-semibold small text-uppercase">Room Allocation Type</label>
                                            <select name="room_type" class="form-control custom-dark-input" required>
                                                <option value="" disabled selected hidden>Select schema mapping...</option>
                                                <option value="single">Single Core</option>
                                                <option value="double">Dual Core (Double)</option>
                                                <option value="suite">Premium Suite</option>
                                                <option value="deluxe">Luxury Deluxe</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6 mb-4">
                                            <label class="form-control-label text-white-50 fw-semibold small text-uppercase">Wifi Node Broadcast</label>
                                            <select name="wifi" class="form-control custom-dark-input">
                                                <option value="yes" selected>Active Broadcast (Yes)</option>
                                                <option value="no">Offline / Terminated (No)</option>
                                            </select>
                                        </div>

                                        <div class="col-md-6 mb-4">
                                            <label class="form-control-label text-white-50 fw-semibold small text-uppercase">Visual Asset Media (Image)</label>
                                            <input type="file" name="image" class="form-control custom-dark-input">
                                        </div>
                                    </div>

                                    <div class="mb-4">
                                        <label class="form-control-label text-white-50 fw-semibold small text-uppercase">Structural Matrix Description</label>
                                        <textarea name="description" rows="5" class="form-control custom-dark-input" placeholder="Provide complete database specification block..."></textarea>
                                    </div>

                                    <div class="form-group text-end pt-2 mb-0">
                                        <button type="submit" class="btn px-4 py-2 fw-semibold tracking-wider text-uppercase text-white custom-submit-btn">
                                            Execute Stream Store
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
        </section>
</div>
            
            


        @include('admin.footer')
  </body>
</html>