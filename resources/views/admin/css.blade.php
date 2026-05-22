<meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Dark Bootstrap Admin </title>
    <meta name="description" content="">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="all,follow">
    <!-- Bootstrap CSS-->
    <link rel="stylesheet" href="admin/vendor/bootstrap/css/bootstrap.min.css">
    <!-- Font Awesome CSS-->
    <link rel="stylesheet" href="admin/vendor/font-awesome/css/font-awesome.min.css">
    <!-- Custom Font Icons CSS-->
    <link rel="stylesheet" href="admin/css/font.css">
    <!-- Google fonts - Muli-->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Muli:300,400,700">
    <!-- theme stylesheet-->
    <link rel="stylesheet" href="admin/css/style.default.css" id="theme-stylesheet">
    <!-- Custom stylesheet - for your changes-->
    <link rel="stylesheet" href="admin/css/custom.css">
    <!-- Favicon-->
    <link rel="shortcut icon" href="admin/admin/admin/img/favicon.ico">
    <!-- Tweaks for older IEs--><!--[if lt IE 9]>
        <script src="https://oss.maxcdn.com/html5shiv/3.7.3/html5shiv.min.js"></script>
        <script src="https://oss.maxcdn.com/respond/1.4.2/respond.min.js"></script><![endif]-->
    <style>
       /* Custom Input Elements Styling Matrix */
    .custom-dark-input {
        background-color: #2d3035 !important; /* Perfect background matching your theme's blocks */
        border: 1px solid #34373d !important; /* Muted borders matching layout lines */
        color: #ffffff !important; /* Crisp white output text */
        border-radius: 4px;
        padding: 10px 14px;
        transition: all 0.25s ease-in-out;
    }

    /* Fix dropdown option colors inside dark inputs */
    .custom-dark-input option {
        background-color: #2d3035 !important;
        color: #ffffff !important;
    }

    .custom-dark-input::placeholder {
        color: #6c757d !important; /* Muted placeholder typography */
    }

    /* Focused input frame behavior */
    .custom-dark-input:focus {
        background-color: #32353a !important;
        border-color: #db6574 !important; /* Uses your theme's red accent line color for focus */
        box-shadow: 0 0 0 0.2rem rgba(219, 101, 116, 0.15) !important;
    }

    /* Submission execution action button */
    .custom-submit-btn {
        background-color: #db6574 !important; /* Theme accent red/coral color match */
        border: none;
        border-radius: 4px;
        font-size: 0.8rem;
        letter-spacing: 0.08em;
        transition: all 0.2s ease;
    }

    .custom-submit-btn:hover {
        background-color: #b84b59 !important; /* Darkens smoothly on cursor overlap */
        transform: translateY(-1px);
    }
    </style>