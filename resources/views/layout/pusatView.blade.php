<!DOCTYPE html>
<html lang="en">

<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title>@yield('title')</title>
    <meta content='width=device-width, initial-scale=1.0, shrink-to-fit=no' name='viewport' />
    <link rel="icon" href="{{ asset('assets/img/logo_simsurat.png') }}" type="image/png" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">


    <!-- Fonts and icons -->
    <script src="../assets/js/plugin/webfont/webfont.min.js"></script>
    <script>
        WebFont.load({
            google: {
                "families": ["Lato:300,400,700,900"]
            },
            custom: {
                "families": ["Flaticon", "Font Awesome 5 Solid", "Font Awesome 5 Regular", "Font Awesome 5 Brands",
                    "simple-line-icons"
                ],
                urls: ['../assets/css/fonts.min.css']
            },
            active: function() {
                sessionStorage.fonts = true;
            }
        });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous">
    </script>

    <!-- CSS Files -->
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/atlantis.min.css">

    <!-- CSS Just for demo purpose, don't include it in your project -->
    <link rel="stylesheet" href="../assets/css/demo.css">

    <style>
        .global-loading-overlay {
            position: fixed;
            inset: 0;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
            background: rgba(241, 245, 249, 0.76);
            backdrop-filter: blur(3px);
            z-index: 3000;
        }

        body.is-submitting .global-loading-overlay {
            display: flex;
        }

        .global-loading-card {
            width: min(92vw, 320px);
            text-align: center;
            background: #ffffff;
            border-radius: 20px;
            border: 1px solid rgba(13, 110, 253, 0.14);
            box-shadow: 0 24px 60px rgba(15, 23, 42, 0.18);
            padding: 1.35rem 1.15rem;
        }

        .global-loading-card .spinner-border {
            width: 2.65rem;
            height: 2.65rem;
            border-width: 0.24rem;
        }

        body.is-submitting {
            cursor: progress;
        }

        .brand-mark {
            display: inline-flex;
            align-items: center;
            gap: 0.7rem;
            text-decoration: none;
        }

        .brand-mark img {
            height: 42px;
            width: auto;
            display: block;
        }

        .brand-mark-text {
            display: flex;
            flex-direction: column;
            line-height: 1.05;
            color: #ffffff;
        }

        .brand-mark-text strong {
            font-size: 1rem;
            font-weight: 800;
            letter-spacing: 0.08em;
        }

        .brand-mark-text span {
            font-size: 0.68rem;
            opacity: 0.82;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }
    </style>

</head>

<body>
    <div class="global-loading-overlay" aria-hidden="true">
        <div class="global-loading-card">
            <div class="spinner-border text-primary mb-3" role="status" aria-hidden="true"></div>
            <div class="font-weight-bold mb-1">Sedang memproses</div>
            <div class="text-muted small">Mohon tunggu sebentar, data sedang dikirim.</div>
        </div>
    </div>
    <div class="wrapper">
        <div class="main-header">
            <!-- Logo Header -->
            <div class="logo-header" data-background-color="blue">

                <a href="{{ route(auth()->user()->dashboardRouteName()) }}"
                    class="logo brand-mark">
                    <img src="{{ asset('assets/img/logo_simsurat.png') }}" alt="Logo SIMSURAT" class="navbar-brand">
                    <span class="brand-mark-text">
                        <strong>SIMSURAT</strong>
                        <span>Sistem Persuratan</span>
                    </span>
                </a>
                <button class="navbar-toggler sidenav-toggler ml-auto" type="button" data-toggle="collapse"
                    data-target="collapse" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon">
                        <i class="icon-menu"></i>
                    </span>
                </button>
                <button class="topbar-toggler more"><i class="icon-options-vertical"></i></button>
                <div class="nav-toggle">
                    <button class="btn btn-toggle toggle-sidebar">
                        <i class="icon-menu"></i>
                    </button>
                </div>
            </div>
            <!-- End Logo Header -->

            <!-- Navbar Header -->
            <nav class="navbar navbar-header navbar-expand-lg" data-background-color="blue2">

                <div class="container-fluid">
                    <div class="collapse" id="search-nav">
                        <form class="navbar-left navbar-form nav-search mr-md-3">
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <button type="submit" class="btn btn-search pr-1">
                                        <i class="fa fa-search search-icon"></i>
                                    </button>
                                </div>
                                <input type="text" placeholder="Search ..." class="form-control">
                            </div>
                        </form>
                    </div>
                    <ul class="navbar-nav topbar-nav ml-md-auto align-items-center">
                        <li class="nav-item toggle-nav-search hidden-caret">
                            <a class="nav-link" data-toggle="collapse" href="#search-nav" role="button"
                                aria-expanded="false" aria-controls="search-nav">
                                <i class="fa fa-search"></i>
                            </a>
                        </li>
                        {{-- nontifikasi --}}

                        {{-- <li class="nav-item dropdown hidden-caret">
                            <a class="nav-link dropdown-toggle" href="#" id="notifDropdown" role="button"
                                data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <i class="fa fa-bell"></i>
                                <span class="notification">
                                    {{ auth()->user()->unreadNotifications->count() }}
                                </span>
                            </a>

                            <ul class="dropdown-menu notif-box animated fadeIn" aria-labelledby="notifDropdown"
                                style="max-height:300px; overflow-y:auto;">

                                <li>
                                    <div class="dropdown-title">
                                        You have {{ auth()->user()->unreadNotifications->count() }} new notification
                                    </div>
                                </li>

                                <li>
                                    <div class="notif-center">
                                        
                                        @foreach (auth()->user()->unreadNotifications as $notif)
                                            <a href="{{ route('notif.read', $notif->id) }}">
                                                <div class="notif-icon notif-warning">
                                                    <i class="fa fa-exclamation-circle"></i>
                                                </div>
                                                <div class="notif-content">
                                                    <span class="block">
                                                        {{ $notif->data['message'] }}
                                                    </span>
                                                    <span class="time">
                                                        {{ $notif->created_at->diffForHumans() }}
                                                    </span>
                                                </div>
                                            </a>
                                        @endforeach
                                    </div>
                                </li>

                            </ul>
                        </li> --}}


                        <li class="nav-item dropdown hidden-caret">
                            <a class="dropdown-toggle profile-pic d-flex align-items-center" data-toggle="dropdown"
                                href="#" aria-expanded="false">
                                <span class="profile-username text-white">
                                    {{ auth()->user()->name }}
                                </span>

                                <div class="avatar-sm mr-2">
                                    <img src="{{ auth()->user()->gambar ? asset('profile_images/' . auth()->user()->gambar) : asset('assets/img/profile.jpg') }}"
                                        class="avatar-img rounded-circle">
                                </div>


                            </a>

                            <ul class="dropdown-menu dropdown-user animated fadeIn">
                                <li>
                                    <a class="dropdown-item" href="{{ route('profile.index') }}">Profile</a>
                                </li>
                                <li>
                                    <button class="btn btn-danger btn-sm ml-3" data-bs-toggle="modal"
                                        data-bs-target="#logoutModal">
                                        LogOut
                                    </button>
                                </li>
                            </ul>
                        </li>

                    </ul>
                </div>
            </nav>
            <!-- End Navbar -->
        </div>

        <!-- Sidebar -->
        <div class="sidebar sidebar-style-2">
            <div class="sidebar-wrapper scrollbar scrollbar-inner">
                <div class="sidebar-content">
                    <div class="user">
                        <div class="avatar-sm float-left mr-2">
                            <img src="{{ auth()->user()->gambar ? asset('profile_images/' . auth()->user()->gambar) : asset('assets/img/profile.jpg') }}"
                                class="avatar-img rounded-circle">
                        </div>
                        <div class="info">
                            <a data-toggle="collapse" href="#collapseExample" aria-expanded="true">
                                <span>
                                    {{ auth()->user()->name }}
                                    <span class="user-level">
                                        {{ auth()->user()->role }}
                                    </span>
                                    <span class="caret"></span>
                                </span>
                            </a>
                            <div class="clearfix"></div>

                            <div class="collapse in" id="collapseExample">
                                <ul class="nav">
                                    <li>
                                        <a href="{{ route('profile.index') }}">
                                            <span class="link-collapse">My Profile</span>
                                        </a>
                                    </li>
                                    <li>
                                        <button class="btn btn-danger btn-sm " data-bs-toggle="modal"
                                            data-bs-target="#logoutModal">
                                            LogOut
                                        </button>
                                        <form id="logout-form" action="{{ route('logout') }}" method="POST"
                                            class="d-none">
                                            @csrf
                                        </form>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <ul class="nav nav-primary">
                        <li class="nav-item active">
                            <a href="{{ route('dashboard') }}">
                                <i class="fas fa-home"></i>
                                <p>Dashboard</p>
                            </a>
                        </li>
                        <li class="nav-section">
                            <span class="sidebar-mini-icon">
                                <i class="fa fa-ellipsis-h"></i>
                            </span>
                            <h4 class="text-section">Master Data</h4>
                        </li>
                        @if (auth()->user()->isAdmin())
                            <li class="nav-item">
                                <a href="{{ route('User.index') }}">
                                    <i class="fas fa-users"></i>
                                    <p>Pengguna</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a data-toggle="collapse" href="#pengguna">
                                    <i class="fas fa-file-alt"></i>
                                    <p>Persuratan</p>
                                    <span class="caret"></span>
                                </a>
                                <div class="collapse" id="pengguna">
                                    <ul class="nav nav-collapse">
                                        <li>
                                            <a href="{{ route('SuratMasuk.index') }}">
                                                <i class="fas fa-file-download"></i>
                                                <p>Surat Masuk</p>
                                            </a>
                                        </li>
                                        <li>
                                            <a href="{{ route('SuratKeluar.index') }}">
                                                <i class="fas fa-file-upload"></i>
                                                <p>Surat Keluar</p>
                                            </a>
                                        </li>
                                        <li>
                                            <a href="{{ route('Penarikan.index') }}">
                                                <i class="fas fa-money-check-alt"></i>
                                                <p>Penarikan</p>
                                            </a>
                                        </li>
                                    </ul>
                                </div>
                            </li>
                        @endif


                        <li class="nav-item">
                            <a data-toggle="collapse" href="#disposisi">
                                <i class="fas fa-paper-plane"></i>
                                <p>Disposisi</p>
                                <span class="caret"></span>
                            </a>
                            <div class="collapse" id="disposisi">
                                <ul class="nav nav-collapse">
                                    <li>
                                        <a href="{{ route('Disposisi_SM.index') }}">
                                            <i class="fas fa-arrow-alt-circle-down"></i>
                                            <p>Disposisi Surat Masuk</p>
                                        </a>
                                    </li>
                                    <li>
                                        <a href="{{ route('Disposisi_SK.index') }}">
                                            <i class="fas fa-arrow-alt-circle-up"></i>
                                            <p>Disposisi Surat Keluar</p>
                                        </a>
                                    </li>
                                    <li>
                                        <a href="{{ route('DisposisiPenarikan.index') }}">
                                            <i class="fas fa-money-check-alt"></i>
                                            <p>Disposisi Penarikan</p>
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </li>


                    </ul>
                </div>
            </div>

        </div>
        @include('layout.logoutModal')
        <!-- End Sidebar -->

        <div class="main-panel">
            <div class="content">

                <!-- Custom template -->
                @yield('content')
                <!-- End Custom template -->
            </div>
        </div>
        <!-- End Custom template -->
    </div>
    <!--   Core JS Files   -->
    <script src="../assets/js/core/jquery.3.2.1.min.js"></script>
    <script src="../assets/js/core/popper.min.js"></script>
    <script src="../assets/js/core/bootstrap.min.js"></script>

    <!-- jQuery UI -->
    <script src="../assets/js/plugin/jquery-ui-1.12.1.custom/jquery-ui.min.js"></script>
    <script src="../assets/js/plugin/jquery-ui-touch-punch/jquery.ui.touch-punch.min.js"></script>

    <!-- jQuery Scrollbar -->
    <script src="../assets/js/plugin/jquery-scrollbar/jquery.scrollbar.min.js"></script>


    <!-- Chart JS -->
    <script src="../assets/js/plugin/chart.js/chart.min.js"></script>

    <!-- jQuery Sparkline -->
    <script src="../assets/js/plugin/jquery.sparkline/jquery.sparkline.min.js"></script>

    <!-- Chart Circle -->
    <script src="../assets/js/plugin/chart-circle/circles.min.js"></script>

    <!-- Datatables -->
    <script src="../assets/js/plugin/datatables/datatables.min.js"></script>

    <!-- Bootstrap Notify -->
    <script src="../assets/js/plugin/bootstrap-notify/bootstrap-notify.min.js"></script>

    <!-- Sweet Alert -->
    <script src="../assets/js/plugin/sweetalert/sweetalert.min.js"></script>

    <!-- Atlantis JS -->
    <script src="../assets/js/atlantis.min.js"></script>
    <script>
        Circles.create({
            id: 'circles-1',
            radius: 45,
            value: 60,
            maxValue: 100,
            width: 7,
            text: 5,
            colors: ['#f1f1f1', '#FF9E27'],
            duration: 400,
            wrpClass: 'circles-wrp',
            textClass: 'circles-text',
            styleWrapper: true,
            styleText: true
        })

        Circles.create({
            id: 'circles-2',
            radius: 45,
            value: 70,
            maxValue: 100,
            width: 7,
            text: 36,
            colors: ['#f1f1f1', '#2BB930'],
            duration: 400,
            wrpClass: 'circles-wrp',
            textClass: 'circles-text',
            styleWrapper: true,
            styleText: true
        })

        Circles.create({
            id: 'circles-3',
            radius: 45,
            value: 40,
            maxValue: 100,
            width: 7,
            text: 12,
            colors: ['#f1f1f1', '#F25961'],
            duration: 400,
            wrpClass: 'circles-wrp',
            textClass: 'circles-text',
            styleWrapper: true,
            styleText: true
        })

        var totalIncomeChart = document.getElementById('totalIncomeChart').getContext('2d');

        var mytotalIncomeChart = new Chart(totalIncomeChart, {
            type: 'bar',
            data: {
                labels: ["S", "M", "T", "W", "T", "F", "S", "S", "M", "T"],
                datasets: [{
                    label: "Total Income",
                    backgroundColor: '#ff9e27',
                    borderColor: 'rgb(23, 125, 255)',
                    data: [6, 4, 9, 5, 4, 6, 4, 3, 8, 10],
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                legend: {
                    display: false,
                },
                scales: {
                    yAxes: [{
                        ticks: {
                            display: false //this will remove only the label
                        },
                        gridLines: {
                            drawBorder: false,
                            display: false
                        }
                    }],
                    xAxes: [{
                        gridLines: {
                            drawBorder: false,
                            display: false
                        }
                    }]
                },
            }
        });

        $('#lineChart').sparkline([105, 103, 123, 100, 95, 105, 115], {
            type: 'line',
            height: '70',
            width: '100%',
            lineWidth: '2',
            lineColor: '#ffa534',
            fillColor: 'rgba(255, 165, 52, .14)'
        });
    </script>

    <!-- Datatables -->
    <script src="../../assets/js/plugin/datatables/datatables.min.js"></script>
    <script src="../../assets/js/atlantis.min.js"></script>
    <!-- Atlantis DEMO methods, don't include it in your project! -->
    <script src="../../assets/js/setting-demo2.js"></script>

    <script>
        $(document).ready(function() {
            $('#basic-datatables').DataTable({});

            $('#multi-filter-select').DataTable({
                "pageLength": 5,
                initComplete: function() {
                    this.api().columns().every(function() {
                        var column = this;
                        var select = $(
                                '<select class="form-control"><option value=""></option></select>'
                            )
                            .appendTo($(column.footer()).empty())
                            .on('change', function() {
                                var val = $.fn.dataTable.util.escapeRegex(
                                    $(this).val()
                                );

                                column
                                    .search(val ? '^' + val + '$' : '', true, false)
                                    .draw();
                            });

                        column.data().unique().sort().each(function(d, j) {
                            select.append('<option value="' + d + '">' + d +
                                '</option>')
                        });
                    });
                }
            });

            // Add Row
            $('#add-row').DataTable({
                "pageLength": 5,
            });

            var action =
                '<td> <div class="form-button-action"> <button type="button" data-toggle="tooltip" title="" class="btn btn-link btn-primary btn-lg" data-original-title="Edit Task"> <i class="fa fa-edit"></i> </button> <button type="button" data-toggle="tooltip" title="" class="btn btn-link btn-danger" data-original-title="Remove"> <i class="fa fa-times"></i> </button> </div> </td>';

            $('#addRowButton').click(function() {
                $('#add-row').dataTable().fnAddData([
                    $("#addName").val(),
                    $("#addPosition").val(),
                    $("#addOffice").val(),
                    action
                ]);
                $('#addRowModal').modal('hide');

            });
        });
    </script>

    @if (session('success'))
        <script>
            $.notify({
                icon: 'flaticon-success',
                message: "{{ session('success') }}"
            }, {
                type: 'success',
                placement: {
                    from: "top",
                    align: "right"
                },
                delay: 3000
            });
        </script>
    @endif

    @if (session('error'))
        <script>
            $.notify({
                icon: 'flaticon-error',
                message: "{{ session('error') }}"
            }, {
                type: 'danger',
                placement: {
                    from: "top",
                    align: "right"
                },
                delay: 4000
            });
        </script>
    @endif

    @if (session('warning'))
        <script>
            $.notify({
                icon: 'flaticon-warning',
                message: "{{ session('warning') }}"
            }, {
                type: 'warning',
                placement: {
                    from: "top",
                    align: "right"
                },
                delay: 3500
            });
        </script>
    @endif

    @if (session('info'))
        <script>
            $.notify({
                icon: 'flaticon-alarm-1',
                message: "{{ session('info') }}"
            }, {
                type: 'info',
                placement: {
                    from: "top",
                    align: "right"
                },
                delay: 3000
            });
        </script>
    @endif

    @stack('scripts')

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const body = document.body;
            const overlay = document.querySelector('.global-loading-overlay');
            const overlayTitle = overlay ? overlay.querySelector('.font-weight-bold') : null;
            let locked = false;

            function showGlobalLoading(customText) {
                body.classList.add('is-submitting');

                if (overlay) {
                    overlay.setAttribute('aria-hidden', 'false');
                }

                if (overlayTitle && customText) {
                    overlayTitle.textContent = customText;
                }
            }

            function hideGlobalLoading() {
                body.classList.remove('is-submitting');

                if (overlay) {
                    overlay.setAttribute('aria-hidden', 'true');
                }

                if (overlayTitle) {
                    overlayTitle.textContent = 'Sedang memproses';
                }
            }

            document.querySelectorAll('form').forEach(function(form) {
                form.addEventListener('submit', function(event) {
                    if (form.hasAttribute('data-no-loading')) {
                        return;
                    }

                    const formMethod = (form.getAttribute('method') || 'GET').toUpperCase();
                    const spoofedMethodInput = form.querySelector('input[name=\"_method\"]');
                    const effectiveMethod = spoofedMethodInput ? spoofedMethodInput.value.toUpperCase() : formMethod;

                    if (effectiveMethod === 'GET') {
                        return;
                    }

                    if (locked || form.dataset.loadingLocked === '1') {
                        event.preventDefault();
                        return;
                    }

                    locked = true;
                    form.dataset.loadingLocked = '1';
                    showGlobalLoading(form.dataset.loadingText || '');

                    const submitter = event.submitter;
                    if (submitter) {
                        submitter.disabled = true;
                    }
                });
            });

            document.querySelectorAll('[data-loading-link]').forEach(function(link) {
                link.addEventListener('click', function() {
                    const customText = link.dataset.loadingText || '';
                    showGlobalLoading(customText);

                    if (link.target === '_blank' || link.hasAttribute('download')) {
                        window.setTimeout(function() {
                            hideGlobalLoading();
                        }, 1200);
                    }
                });
            });
        });
    </script>





</body>

</html>
