@extends('layouts.admin')

@section('title', 'Store Management')

@section('content')
<div>
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        <i class="bi bi-shop me-2"></i>Store Management
                    </h5>
                    <a href="{{ route('stores.create') }}" class="btn btn-primary">
                        <i class="bi bi-plus-circle me-1"></i>Add New Store
                    </a>
                </div>
                <div class="card-body">
                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    @if(session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th>Code</th>
                                    <th>Name</th>
                                    <th>Manager</th>
                                    <th>Location</th>
                                    <th>Phone</th>
                                    <th>Status</th>
                                    <th>Default</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($stores as $store)
                                    <tr>
                                        <td>
                                            <span class="badge bg-secondary">{{ $store->code }}</span>
                                        </td>
                                        <td>
                                            <strong>{{ $store->name }}</strong>
                                        </td>
                                        <td>{{ $store->manager_name ?? 'Not assigned' }}</td>
                                        <td>
                                            @if($store->city || $store->state)
                                                {{ $store->city }}@if($store->city && $store->state), @endif{{ $store->state }}
                                            @else
                                                <span class="text-muted">Not specified</span>
                                            @endif
                                        </td>
                                        <td>{{ $store->phone ?? 'Not specified' }}</td>
                                        <td>
                                            @if($store->is_active)
                                                <span class="badge bg-success">Active</span>
                                            @else
                                                <span class="badge bg-danger">Inactive</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($store->is_default)
                                                <span class="badge bg-primary">Default</span>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <a href="{{ route('stores.show', $store) }}" class="btn btn-sm btn-outline-info" title="View">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                                <a href="{{ route('stores.edit', $store) }}" class="btn btn-sm btn-outline-primary" title="Edit">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <form action="{{ route('stores.toggle-status', $store) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-outline-{{ $store->is_active ? 'warning' : 'success' }}" title="{{ $store->is_active ? 'Deactivate' : 'Activate' }}">
                                                        <i class="bi bi-{{ $store->is_active ? 'pause' : 'play' }}"></i>
                                                    </button>
                                                </form>
                                                @if(!$store->is_default)
                                                    <form action="{{ route('stores.destroy', $store) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this store?')">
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
                                        <td colspan="8" class="text-center py-4">
                                            <div class="text-muted">
                                                <i class="bi bi-shop fs-1 d-block mb-2"></i>
                                                No stores found
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($stores->hasPages())
                        <div class="d-flex justify-content-center">
                            {{ $stores->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection