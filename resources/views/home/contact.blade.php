<style>
    .contactus, .textarea {
        width: 100%;
        border: 1px solid #cccccc;
        padding: 12px 15px;
        margin-bottom: 20px;
        border-radius: 5px;
        font-size: 16px;
        color: #333333;
        background-color: #ffffff;
        outline: none;
        transition: border-color 0.3s ease;
    }
    .contactus:focus, .textarea:focus {
        border-color: #db6574; /* Highlights the box when clicked */
    }
    .textarea {
        height: 150px;
        resize: vertical;
    }
    .send_btn {
        background-color: #db6574; /* Theme color */
        color: #ffffff;
        padding: 12px 40px;
        border: none;
        border-radius: 5px;
        cursor: pointer;
        font-size: 16px;
        font-weight: bold;
        text-transform: uppercase;
        transition: background-color 0.3s ease;
    }
    .send_btn:hover {
        background-color: #2d3035; /* Dark background on hover */
    }
</style>
<div class="contact">
    <div class="container">
        <div class="row">
            <div class="col-md-12">
                <div class="titlepage">
                    <h2>Contact Us</h2>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-md-6">
                @if (session('message'))
                    <div class="alert alert-success"
                        style="padding: 15px; margin-bottom: 20px; border-radius: 5px; color: #155724; background-color: #d4edda; border: 1px solid #c3e6cb;">
                        <strong>Success!</strong> {{ session('message') }}
                    </div>
                @endif
                <form id="request" method="POST" action="{{ url('submit_contact') }}">
                    @csrf
                    <div class="row">
                        <div class="col-md-12 ">
                            <input class="contactus" placeholder="Name" type="type" name="name">
                        </div>
                        <div class="col-md-12">
                            <input class="contactus" placeholder="Email" type="type" name="email">
                        </div>
                        <div class="col-md-12">
                            <input class="contactus" placeholder="Phone Number" type="type" name="phone">
                        </div>
                        <div class="col-md-12">
                            <textarea class="textarea" placeholder="Message" type="type" name="message"></textarea>
                        </div>
                        <div class="col-md-12">
                            <button class="send_btn">Send</button>
                        </div>
                    </div>
                </form>
            </div>
            <div class="col-md-6">
                <div class="map_main">
                    <div class="map-responsive">
                        <iframe
                            src="https://www.google.com/maps/embed/v1/place?key=AIzaSyA0s1a7phLN0iaD6-UE7m4qP-z21pH0eSc&amp;q=Eiffel+Tower+Paris+France"
                            width="600" height="400" frameborder="0" style="border:0; width: 100%;"
                            allowfullscreen=""></iframe>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
