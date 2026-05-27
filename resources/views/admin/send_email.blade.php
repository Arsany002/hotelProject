<!DOCTYPE html>
<html>
<head> 
    @include('admin.css')
    
    <style>
        .custom-dark-card {
            background-color: #2d3035;
            border: 1px solid #444951;
            border-radius: 8px;
            padding: 30px;
            margin-top: 20px;
        }
        .custom-dark-input {
            background-color: #1a1a24 !important;
            border: 1px solid #444951 !important;
            color: #ffffff !important;
            padding: 12px 15px;
            border-radius: 5px;
            transition: all 0.3s ease;
        }
        .custom-dark-input:focus {
            border-color: #db6574 !important;
            box-shadow: none !important;
            outline: none;
        }
        .custom-dark-input[readonly] {
            background-color: #25272b !important;
            color: #8a8d93 !important;
            cursor: not-allowed;
        }
        .form-label {
            color: #8a8d93;
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 1px;
            margin-bottom: 8px;
            font-weight: 600;
            display: block;
        }
        .submit-btn {
            background-color: #db6574;
            color: white;
            border: none;
            padding: 12px 30px;
            font-weight: bold;
            text-transform: uppercase;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s;
            display: inline-flex;
            align-items: center;
        }
        .submit-btn:hover {
            background-color: #c05563;
            color: white;
        }
        .cancel-btn {
            background-color: #444951;
            color: white;
            padding: 12px 30px;
            border-radius: 5px;
            text-decoration: none;
            text-transform: uppercase;
            font-weight: bold;
            transition: background-color 0.3s;
        }
        .cancel-btn:hover {
            background-color: #5a5f68;
            color: white;
            text-decoration: none;
        }
    </style>
</head>
<body>
    @include('admin.header')
    @include('admin.sidebar')
    
    <div class="page-content w-100">
        
        <div class="page-header mx-0">
            <div class="container-fluid">
                <h2 class="h5 no-margin-bottom">Compose Reply</h2>
            </div>
        </div>

        <section class="no-padding-top w-100">
            <div class="container-fluid">
                
                <div class="row justify-content-center">
                    <div class="col-lg-8">
                        <div class="custom-dark-card shadow-lg">
                            
                            <div class="d-flex align-items-center mb-4" style="border-bottom: 1px solid #444951; padding-bottom: 20px;">
                                <i class="fa fa-envelope-o fa-2x me-3" style="color: #db6574;"></i>
                                <div>
                                    <h3 class="h4 mb-0" style="color: #fff;">Reply to {{ $contact->name }}</h3>
                                    <small style="color: #8a8d93;">Original Message: "{{ Str::limit($contact->message, 50) }}"</small>
                                </div>
                            </div>

                            <form action="{{ url('mail', $contact->id) }}" method="POST">
                                @csrf

                                <div class="form-group mb-4">
                                    <label class="form-label">Recipient Email</label>
                                    <input type="email" class="form-control custom-dark-input" value="{{ $contact->email }}" readonly>
                                </div>

                                <div class="form-group mb-4">
                                    <label class="form-label">Email Subject</label>
                                    <input type="text" name="subject" class="form-control custom-dark-input" required placeholder="Enter the subject line">
                                </div>

                                <div class="form-group mb-4">
                                    <label class="form-label">Greeting</label>
                                    <input type="text" name="greeting" class="form-control custom-dark-input" required placeholder="e.g., Hello {{ $contact->name }},">
                                </div>

                                <div class="form-group mb-4">
                                    <label class="form-label">Message Body</label>
                                    <textarea name="body" class="form-control custom-dark-input" rows="8" required placeholder="Type your full message here..."></textarea>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 form-group mb-4">
                                        <label class="form-label">Action Button Text (Optional)</label>
                                        <input type="text" name="action_text" class="form-control custom-dark-input" placeholder="e.g., View Your Booking">
                                    </div>
                                    <div class="col-md-6 form-group mb-4">
                                        <label class="form-label">Action Button URL (Optional)</label>
                                        <input type="url" name="action_url" class="form-control custom-dark-input" placeholder="https://...">
                                    </div>
                                </div>

                                <div class="form-group mb-5">
                                    <label class="form-label">Closing Line</label>
                                    <input type="text" name="end_line" class="form-control custom-dark-input" required placeholder="e.g., Thank you for reaching out to us.">
                                </div>

                                <div class="text-right d-flex justify-content-end align-items-center" style="gap: 15px;">
                                    <a href="{{ url('messages') }}" class="cancel-btn">Cancel</a>
                                    <button type="submit" class="submit-btn">
                                        <i class="fa fa-paper-plane me-2"></i> Send Email
                                    </button>
                                </div>
                                
                            </form>
                        </div>
                    </div>
                </div>

            </div>
        </section>
    </div>

    @include('admin.footer')
</body>
</html>