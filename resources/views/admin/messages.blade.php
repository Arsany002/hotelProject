<!DOCTYPE html>
<html>
<head> 
    @include('admin.css')
    
    <style>
        .msg-text {
            max-width: 350px;
            white-space: pre-wrap; 
            word-wrap: break-word; 
            color: #b8bac1;
        }
        .table-dark-custom th {
            color: #db6574; 
            font-weight: 600;
            text-transform: uppercase;
            border-top: none !important;
            border-bottom: 2px solid #444951 !important;
        }
        .table-dark-custom td {
            color: #8a8d93;
            border-bottom: 1px solid #34373d;
            vertical-align: middle;
        }
        .table-dark-custom tr:hover td {
            background-color: #34373d; 
            color: #ffffff;
        }
        .empty-inbox {
            opacity: 0.5;
            padding: 40px 0;
        }
    </style>
</head>
<body>
    @include('admin.header')
    @include('admin.sidebar')
    
    <div class="page-content w-100">
        
        <div class="page-header mx-0">
            <div class="container-fluid">
                <h2 class="h5 no-margin-bottom">Inbox & Contact Submissions</h2>
            </div>
        </div>

        <section class="no-padding-top w-100">
            <div class="container-fluid">
                
                @if (session('message'))
                    <div class="alert alert-success border-0 bg-success bg-opacity-25 mb-4" style="border-radius: 8px; color: #4af2a1 !important;">
                        <strong style="margin-right: 5px;">Success:</strong> {{ session('message') }}
                    </div>
                @endif

                <div class="block">
                    <div class="title"><strong>All Messages</strong></div>
                    
                    <div class="table-responsive"> 
                        <table class="table table-dark-custom w-100">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Sender Name</th>
                                    <th>Email Address</th>
                                    <th>Message Content</th>
                                    <th>Received On</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($contacts as $contact)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td><strong style="color: #fff;">{{ $contact->name }}</strong></td>
                                        
                                        <td>
                                            <a href="mailto:{{ $contact->email }}" style="color: #4fbfa8; text-decoration: none;">
                                                {{ $contact->email }}
                                            </a>
                                        </td>
                                        
                                        <td class="msg-text">{{ $contact->message }}</td>
                                        
                                        <td>{{ $contact->created_at->format('M d, Y') }}</td>
                                        
                                        <td>
                                            <a href="{{ url('send_email', $contact->id) }}" class="btn btn-sm text-white" style="background-color: #db6574; border: none; text-decoration: none;">
                                                <i class="fa fa-reply me-1"></i> Reply
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center empty-inbox">
                                            <i class="fa fa-envelope-open-o fa-3x mb-3 d-block"></i>
                                            <p class="text-uppercase tracking-wider">Your inbox is currently empty.</p>
                                        </td>
                                    </tr>
                                @endforelse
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