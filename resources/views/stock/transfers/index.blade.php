@extends('layouts.admin')

@section('title', 'Stock Transfers')

@section('content')
<div>
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Stock Transfers</h5>
                    <a href="{{ route('stock.transfers.create') }}" class="btn btn-primary">
                        <i class="bi bi-plus-circle"></i> New
                    </a>
                </div>
                <div class="card-body">
                    <!-- Search and Filter Form -->
                    <form method="GET" action="{{ route('stock.transfers.index') }}" class="mb-4">
                        <div class="row">
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <input type="text" name="search" class="form-control" placeholder="Search transfers..." value="{{ request('search') }}">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="mb-3">
                                    <select name="status" class="form-select">
                                        <option value="">All Status</option>
                                        <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                                        <option value="completed" {{ request('status') == 'completed' ? 'selected' : '' }}>Completed</option>
                                        <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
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
                                    @if(request()->hasAny(['search', 'status', 'date_from', 'date_to']))
                                        <a href="{{ route('stock.transfers.index') }}" class="btn btn-outline-secondary">Clear</a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </form>

                    <!-- Transfers Table -->
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>DATE</th>
                                    <th>CODE</th>
                                    <th>FROM LOCATION</th>
                                    <th>TO LOCATION</th>
                                    <th>TOTAL PRODUCTS</th>
                                    <th>STATUS</th>
                                    <th>ACTIONS</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($transfers as $transfer)
                                    <tr>
                                        <td>{{ $transfer->id }}</td>
                                        <td>{{ $transfer->date->format('Y-m-d') }}</td>
                                        <td>{{ $transfer->code }}</td>
                                        <td>{{ $transfer->fromLocation->name ?? '-' }}</td>
                                        <td>{{ $transfer->toLocation->name ?? '-' }}</td>
                                        <td>{{ $transfer->total_products }}</td>
                                        <td>
                                            @if($transfer->status == 'pending')
                                                <span class="badge bg-warning">Pending</span>
                                            @elseif($transfer->status == 'completed')
                                                <span class="badge bg-success">Completed</span>
                                            @else
                                                <span class="badge bg-danger">Cancelled</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <a href="{{ route('stock.transfers.show', $transfer) }}" class="btn btn-sm btn-outline-info" title="View">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                                @if($transfer->status == 'pending')
                                                    <a href="{{ route('stock.transfers.edit', $transfer) }}" class="btn btn-sm btn-outline-primary" title="Edit">
                                                        <i class="bi bi-pencil"></i>
                                                    </a>
                                                    <form action="{{ route('stock.transfers.complete', $transfer) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to complete this transfer?')">
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm btn-outline-success" title="Complete">
                                                            <i class="bi bi-check-circle"></i>
                                                        </button>
                                                    </form>
                                                    <form action="{{ route('stock.transfers.cancel', $transfer) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to cancel this transfer?')">
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm btn-outline-warning" title="Cancel">
                                                            <i class="bi bi-x-circle"></i>
                                                        </button>
                                                    </form>
                                                    <form action="{{ route('stock.transfers.destroy', $transfer) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this transfer?')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                                            <i class="bi bi-trash"></i>
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center">No stock transfers found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    {{ $transfers->links() }}
                </div>
            </div>
        </div>
    </div>
</div>
@endsection