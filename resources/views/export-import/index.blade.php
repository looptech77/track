@extends('layouts.app')

@section('title', 'Export/Import Data')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Export/Import Data</h3>
                </div>
                <div class="card-body">
                    @if(session('success'))
                        <div class="alert alert-success">{{ session('success') }}</div>
                    @endif
                    @if(session('error'))
                        <div class="alert alert-danger">{{ session('error') }}</div>
                    @endif

                    <div class="row">
                        <!-- Export Section -->
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header bg-primary text-white">
                                    <h5 class="mb-0">Export Data</h5>
                                </div>
                                <div class="card-body">
                                    <!-- Export Products -->
                                    <div class="mb-4">
                                        <h6>Export Products</h6>
                                        <div class="btn-group" role="group">
                                            <a href="{{ route('export.products', ['format' => 'csv']) }}" class="btn btn-outline-primary btn-sm">
                                                <i class="fas fa-file-csv"></i> CSV
                                            </a>
                                            <a href="{{ route('export.products', ['format' => 'excel']) }}" class="btn btn-outline-success btn-sm">
                                                <i class="fas fa-file-excel"></i> Excel
                                            </a>
                                            <a href="{{ route('export.products', ['format' => 'pdf']) }}" class="btn btn-outline-danger btn-sm">
                                                <i class="fas fa-file-pdf"></i> PDF
                                            </a>
                                        </div>
                                    </div>

                                    <!-- Export Sales -->
                                    <div class="mb-4">
                                        <h6>Export Sales</h6>
                                        <form method="GET" action="{{ route('export.sales') }}" class="mb-2">
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <input type="date" name="start_date" class="form-control form-control-sm" placeholder="Start Date">
                                                </div>
                                                <div class="col-md-6">
                                                    <input type="date" name="end_date" class="form-control form-control-sm" placeholder="End Date">
                                                </div>
                                            </div>
                                            <div class="btn-group mt-2" role="group">
                                                <button type="submit" name="format" value="csv" class="btn btn-outline-primary btn-sm">
                                                    <i class="fas fa-file-csv"></i> CSV
                                                </button>
                                                <button type="submit" name="format" value="excel" class="btn btn-outline-success btn-sm">
                                                    <i class="fas fa-file-excel"></i> Excel
                                                </button>
                                                <button type="submit" name="format" value="pdf" class="btn btn-outline-danger btn-sm">
                                                    <i class="fas fa-file-pdf"></i> PDF
                                                </button>
                                            </div>
                                        </form>
                                    </div>

                                    <!-- Export Customers -->
                                    <div class="mb-4">
                                        <h6>Export Customers</h6>
                                        <div class="btn-group" role="group">
                                            <a href="{{ route('export.customers', ['format' => 'csv']) }}" class="btn btn-outline-primary btn-sm">
                                                <i class="fas fa-file-csv"></i> CSV
                                            </a>
                                            <a href="{{ route('export.customers', ['format' => 'excel']) }}" class="btn btn-outline-success btn-sm">
                                                <i class="fas fa-file-excel"></i> Excel
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Import Section -->
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header bg-success text-white">
                                    <h5 class="mb-0">Import Data</h5>
                                </div>
                                <div class="card-body">
                                    <!-- Import Products -->
                                    <div class="mb-4">
                                        <h6>Import Products</h6>
                                        <form method="POST" action="{{ route('import.products') }}" enctype="multipart/form-data">
                                            @csrf
                                            <div class="mb-3">
                                                <input type="file" name="file" class="form-control form-control-sm" accept=".csv,.xlsx,.xls" required>
                                                <small class="form-text text-muted">Supported formats: CSV, Excel (.xlsx, .xls)</small>
                                            </div>
                                            <button type="submit" class="btn btn-success btn-sm">
                                                <i class="fas fa-upload"></i> Import Products
                                            </button>
                                        </form>
                                    </div>

                                    <!-- Import Guidelines -->
                                    <div class="alert alert-info">
                                        <h6>Import Guidelines:</h6>
                                        <ul class="mb-0">
                                            <li>Use CSV or Excel format</li>
                                            <li>Ensure all required fields are filled</li>
                                            <li>Duplicate SKUs will be skipped</li>
                                            <li>Categories will be created if they don't exist</li>
                                            <li>Maximum file size: 10MB</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection