@extends('layouts.admin')

@section('title', 'Stock Adjustments')

@section('content')
<div>
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Stock Adjustments</h5>
                    <a href="{{ route('stock.adjustments.create') }}" class="btn btn-primary">
                        <i class="bi bi-plus-circle"></i> New
                    </a>
                </div>
                <div class="card-body">
                    <!-- Search and Filter Form -->
                    <form method="GET" action="{{ route('stock.adjustments.index') }}" class="mb-4">
                        <div class="row">
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <input type="text" name="search" class="form-control" placeholder="Search adjustments..." value="{{ request('search') }}">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="mb-3">
                                    <select name="reason" class="form-select">
                                        <option value="">All Reasons</option>
                                        @foreach($reasons as $key => $reason)
                                            <option value="{{ $key }}" {{ request('reason') == $key ? 'selected' : '' }}>{{ $reason }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="mb-3">
                                    <input type="date" name="date_from" class="form-control" placeholder="From Date" value="{{ request('date_from') }}">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="mb-3">
                                    <input type="date" name="date_to" class="form-control" placeholder="To Date" value="{{ request('date_to') }}">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="d-flex gap-2">
                                    <button class="btn btn-outline-secondary" type="submit">
                                        <i class="bi bi-search"></i> Search
                                    </button>
                                    @if(request()->hasAny(['search', 'reason', 'date_from', 'date_to']))
                                        <a href="{{ route('stock.adjustments.index') }}" class="btn btn-outline-secondary">Clear</a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </form>

                    <!-- Adjustments Table -->
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>DATE</th>
                                    <th>CODE</th>
                                    <th>LOCATION</th>
                                    <th>REASON</th>
                                    <th>TOTAL PRODUCTS</th>
                                    <th>ACTIONS</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($adjustments as $adjustment)
                                    <tr>
                                        <td>{{ $adjustment->id }}</td>
                                        <td>{{ $adjustment->date->format('Y-m-d') }}</td>
                                        <td>{{ $adjustment->code }}</td>
                                        <td>{{ $adjustment->location->name ?? '-' }}</td>
                                        <td>
                                            <span class="badge bg-secondary">{{ $reasons[$adjustment->reason] ?? $adjustment->reason }}</span>
                                        </td>
                                        <td>{{ $adjustment->total_products }}</td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <a href="{{ route('stock.adjustments.show', $adjustment) }}" class="btn btn-sm btn-outline-info" title="View">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                                <a href="{{ route('stock.adjustments.edit', $adjustment) }}" class="btn btn-sm btn-outline-primary" title="Edit">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <form action="{{ route('stock.adjustments.destroy', $adjustment) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this adjustment?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center">No stock adjustments found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    {{ $adjustments->links() }}
                </div>
            </div>
        </div>
    </div>
</div>
@endsection