@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h4 class="mb-0">Barcode Scanner</h4>
                </div>
                <div class="card-body">
                    <!-- Camera Scanner -->
                    <div class="mb-4">
                        <div id="scanner-container" class="text-center">
                            <video id="scanner-video" width="100%" height="300" style="border: 2px solid #ddd; border-radius: 8px;"></video>
                            <div class="mt-3">
                                <button id="start-scanner" class="btn btn-success">
                                    <i class="bi bi-camera"></i> Start Camera Scanner
                                </button>
                                <button id="stop-scanner" class="btn btn-danger" style="display: none;">
                                    <i class="bi bi-stop-circle"></i> Stop Scanner
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Manual Input -->
                    <div class="row">
                        <div class="col-md-8">
                            <label class="form-label">Manual Barcode Entry</label>
                            <input type="text" id="manual-barcode" class="form-control" placeholder="Scan or type barcode here..." autofocus>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">&nbsp;</label>
                            <button id="search-barcode" class="btn btn-primary w-100">
                                <i class="bi bi-search"></i> Search Product
                            </button>
                        </div>
                    </div>

                    <!-- Scanner Status -->
                    <div id="scanner-status" class="mt-3"></div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Product Information</h5>
                </div>
                <div class="card-body">
                    <div id="product-info">
                        <div class="text-center text-muted">
                            <i class="bi bi-upc-scan display-4"></i>
                            <p class="mt-2">Scan a barcode to view product details</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Scans -->
            <div class="card mt-3">
                <div class="card-header">
                    <h6 class="mb-0">Recent Scans</h6>
                </div>
                <div class="card-body">
                    <div id="recent-scans">
                        <p class="text-muted text-center">No recent scans</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- QuaggaJS for barcode scanning -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/quagga/0.12.1/quagga.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    let isScanning = false;
    let recentScans = [];

    // Manual barcode search
    document.getElementById('search-barcode').addEventListener('click', function() {
        const barcode = document.getElementById('manual-barcode').value.trim();
        if (barcode) {
            searchProduct(barcode);
        }
    });

    // Enter key for manual input
    document.getElementById('manual-barcode').addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            const barcode = this.value.trim();
            if (barcode) {
                searchProduct(barcode);
            }
        }
    });

    // Start camera scanner
    document.getElementById('start-scanner').addEventListener('click', function() {
        startScanner();
    });

    // Stop camera scanner
    document.getElementById('stop-scanner').addEventListener('click', function() {
        stopScanner();
    });

    function startScanner() {
        if (isScanning) return;

        Quagga.init({
            inputStream: {
                name: "Live",
                type: "LiveStream",
                target: document.querySelector('#scanner-video'),
                constraints: {
                    width: 640,
                    height: 480,
                    facingMode: "environment"
                }
            },
            decoder: {
                readers: [
                    "code_128_reader",
                    "ean_reader",
                    "ean_8_reader",
                    "code_39_reader",
                    "code_39_vin_reader",
                    "codabar_reader",
                    "upc_reader",
                    "upc_e_reader"
                ]
            }
        }, function(err) {
            if (err) {
                console.error('QuaggaJS initialization failed:', err);
                showStatus('Camera initialization failed: ' + err.message, 'danger');
                return;
            }
            
            isScanning = true;
            Quagga.start();
            document.getElementById('start-scanner').style.display = 'none';
            document.getElementById('stop-scanner').style.display = 'inline-block';
            showStatus('Scanner started. Point camera at barcode.', 'success');
        });

        Quagga.onDetected(function(result) {
            const barcode = result.codeResult.code;
            document.getElementById('manual-barcode').value = barcode;
            searchProduct(barcode);
            
            // Add to recent scans
            addToRecentScans(barcode);
            
            // Optional: Stop scanner after successful scan
            // stopScanner();
        });
    }

    function stopScanner() {
        if (!isScanning) return;
        
        Quagga.stop();
        isScanning = false;
        document.getElementById('start-scanner').style.display = 'inline-block';
        document.getElementById('stop-scanner').style.display = 'none';
        showStatus('Scanner stopped.', 'info');
    }

    function searchProduct(barcode) {
        showStatus('Searching for product...', 'info');
        
        fetch('/api/barcode/search', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify({ barcode: barcode })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayProductInfo(data.product);
                showStatus('Product found!', 'success');
            } else {
                showStatus('Product not found: ' + data.message, 'warning');
                displayProductNotFound(barcode);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showStatus('Error searching for product', 'danger');
        });
    }

    function displayProductInfo(product) {
        const html = `
            <div class="product-details">
                <h6 class="fw-bold">${product.name}</h6>
                <div class="row g-2 mt-2">
                    <div class="col-6"><small class="text-muted">SKU:</small></div>
                    <div class="col-6"><small>${product.sku}</small></div>
                    
                    <div class="col-6"><small class="text-muted">Barcode:</small></div>
                    <div class="col-6"><small>${product.barcode}</small></div>
                    
                    <div class="col-6"><small class="text-muted">Price:</small></div>
                    <div class="col-6"><small>$${parseFloat(product.price).toFixed(2)}</small></div>
                    
                    <div class="col-6"><small class="text-muted">Stock:</small></div>
                    <div class="col-6"><small>${product.stock_quantity}</small></div>
                    
                    <div class="col-6"><small class="text-muted">Category:</small></div>
                    <div class="col-6"><small>${product.category || 'N/A'}</small></div>
                    
                    <div class="col-6"><small class="text-muted">Status:</small></div>
                    <div class="col-6">
                        <span class="badge bg-${product.is_active ? 'success' : 'danger'}">
                            ${product.is_active ? 'Active' : 'Inactive'}
                        </span>
                    </div>
                </div>
                
                <div class="mt-3">
                    <a href="/products/${product.id}" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-eye"></i> View Details
                    </a>
                    <a href="/products/${product.id}/edit" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-pencil"></i> Edit
                    </a>
                </div>
            </div>
        `;
        document.getElementById('product-info').innerHTML = html;
    }

    function displayProductNotFound(barcode) {
        const html = `
            <div class="text-center">
                <i class="bi bi-exclamation-triangle display-4 text-warning"></i>
                <h6 class="mt-2">Product Not Found</h6>
                <p class="text-muted">Barcode: ${barcode}</p>
                <a href="/products/create?barcode=${barcode}" class="btn btn-sm btn-primary">
                    <i class="bi bi-plus-circle"></i> Create Product
                </a>
            </div>
        `;
        document.getElementById('product-info').innerHTML = html;
    }

    function addToRecentScans(barcode) {
        const timestamp = new Date().toLocaleTimeString();
        recentScans.unshift({ barcode, timestamp });
        
        // Keep only last 10 scans
        if (recentScans.length > 10) {
            recentScans = recentScans.slice(0, 10);
        }
        
        updateRecentScansDisplay();
    }

    function updateRecentScansDisplay() {
        const container = document.getElementById('recent-scans');
        
        if (recentScans.length === 0) {
            container.innerHTML = '<p class="text-muted text-center">No recent scans</p>';
            return;
        }
        
        const html = recentScans.map(scan => `
            <div class="d-flex justify-content-between align-items-center mb-2 p-2 bg-light rounded">
                <div>
                    <small class="fw-bold">${scan.barcode}</small><br>
                    <small class="text-muted">${scan.timestamp}</small>
                </div>
                <button class="btn btn-sm btn-outline-primary" onclick="searchProduct('${scan.barcode}')">
                    <i class="bi bi-search"></i>
                </button>
            </div>
        `).join('');
        
        container.innerHTML = html;
    }

    function showStatus(message, type) {
        const statusDiv = document.getElementById('scanner-status');
        statusDiv.innerHTML = `
            <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `;
        
        // Auto-dismiss after 5 seconds
        setTimeout(() => {
            const alert = statusDiv.querySelector('.alert');
            if (alert) {
                alert.remove();
            }
        }, 5000);
    }

    // Make searchProduct globally available
    window.searchProduct = searchProduct;
});
</script>
@endsection