<div class="gallery">
    <div class="container">
        <div class="row">
            <div class="col-md-12">
                <div class="titlepage">
                    <h2>gallery</h2>
                </div>
            </div>
        </div>
        <div class="row">
            
            @foreach($galleries as $gallery)
                <div class="col-md-3 col-sm-6">
                    <div class="gallery_img">
                        <figure>
                            <img src="{{ asset($gallery->image) }}" alt="Gallery Image" style="width: 100%; height: 250px; object-fit: cover;"/>
                        </figure>
                    </div>
                </div>
            @endforeach

            @if($galleries->isEmpty())
                <div class="col-md-12 text-center">
                    <p>No images have been uploaded to the gallery yet.</p>
                </div>
            @endif

        </div>
    </div>
</div>