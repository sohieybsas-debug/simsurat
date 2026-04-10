@extends('layout.pusatView')
@section('title', 'Dashboard Admin')


@section('content')
    <style>
        .big-number {
            font-size: 2.5rem;
            font-weight: 800;
            font-size: 3cm;
            color: #34495e;
            margin: 10px 0;
        }

        .big-number-sub {
            font-size: 0.95rem;
            color: #6c757d;
        }
    </style>

    <div class="panel-header bg-primary-gradient">
        <div class="page-inner py-5">
            <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
                <div>
                    <h2 class="text-white pb-2 fw-bold">Dashboard</h2>
                    <h5 class="text-white op-7 mb-2">Aplikasi Arsip Surat</h5>
                </div>

            </div>
        </div>
    </div>
    <div class="page-inner mt--5">
        <div class="row">
            <div class="col-sm-6 col-md-3">
                <div class="card card-stats card-round">
                    <div class="card-body ">
                        <div class="row align-items-center">
                            <div class="col-icon">
                                <div class="icon-big text-center icon-primary bubble-shadow-small">
                                    <i class="fas fa-file-download"></i>
                                </div>
                            </div>
                            <div class="col col-stats ml-3 ml-sm-0">
                                <div class="numbers">
                                    <p class="card-category">Surat Masuk</p>
                                    <h4 class="card-title">{{ $totalSuratMasuk }}</h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-md-3">
                <div class="card card-stats card-round">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-icon">
                                <div class="icon-big text-center icon-danger bubble-shadow-small">
                                    <i class="fas fa-file-upload"></i>
                                </div>
                            </div>
                            <div class="col col-stats ml-3 ml-sm-0">
                                <div class="numbers">
                                    <p class="card-category">Surat Keluar</p>
                                    <h4 class="card-title">{{ $totalSuratKeluar }}</h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-md-3">
                <div class="card card-stats card-round">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-icon">
                                <div class="icon-big text-center icon-warning bubble-shadow-small">
                                    <i class="fas fa-paper-plane"></i>
                                </div>
                            </div>
                            <div class="col col-stats ml-3 ml-sm-0">
                                <div class="numbers">
                                    <p class="card-category">Disposisi Belum Disetujui</p>
                                    <h4 class="card-title">{{ $totalBelumDisposisi }}</h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-md-3">
                <div class="card card-stats card-round">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-icon">
                                <div class="icon-big text-center icon-success bubble-shadow-small">
                                    <i class="fas fa-users"></i>
                                </div>
                            </div>
                            <div class="col col-stats ml-3 ml-sm-0">
                                <div class="numbers">
                                    <p class="card-category">Pengguna Terdaftar</p>
                                    <h4 class="card-title">{{ $totalPengguna }}</h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>


        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <div class="card-head-row">
                            <div class="card-title">
                                📊 Statistik Surat Masuk & Keluar
                            </div>

                            <div class="card-tools">
                                <select class="form-control form-control-sm" id="filterTahun">
                                    @for ($i = date('Y'); $i >= 2026; $i--)
                                        <option value="{{ $i }}">{{ $i }}</option>
                                    @endfor
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="card-body">
                        <!-- Info Ringkas -->
                        <div class="row text-center mb-4">
                            <div class="col-md-6">
                                <h4 class="text-primary">{{ $totalSuratMasuk }}</h4>
                                <p class="mb-0">Total Surat Masuk</p>
                            </div>
                            <div class="col-md-6">
                                <h4 class="text-danger">{{ $totalSuratKeluar }}</h4>
                                <p class="mb-0">Total Surat Keluar</p>
                            </div>
                        </div>

                        <!-- Chart -->
                        <div class="chart-container" style="min-height: 360px">
                            <canvas id="statistic"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @endsection

    @push('scripts')
        <script>
            var ctx = document.getElementById('statistic').getContext('2d');

            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: [
                        "Jan", "Feb", "Mar", "Apr", "Mei", "Jun",
                        "Jul", "Agu", "Sep", "Okt", "Nov", "Des"
                    ],
                    datasets: [{
                        label: "Surat Masuk",
                        borderColor: "#1572E8",
                        backgroundColor: "rgba(21,114,232,0.1)",
                        data: {!! json_encode($dataMasuk) !!}
                    }, {
                        label: "Surat Keluar",
                        borderColor: "#F25961",
                        backgroundColor: "rgba(242,89,97,0.1)",
                        data: {!! json_encode($dataKeluar) !!}
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false
                }
            });
        </script>
    @endpush
