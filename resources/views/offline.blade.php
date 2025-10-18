<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TrackPOS - Offline</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .offline-container {
            background: white;
            border-radius: 20px;
            padding: 3rem;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            text-align: center;
            max-width: 500px;
            width: 90%;
        }
        
        .offline-icon {
            font-size: 5rem;
            color: #6c757d;
            margin-bottom: 1.5rem;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.5; }
            100% { opacity: 1; }
        }
        
        .offline-title {
            color: #495057;
            font-weight: 600;
            margin-bottom: 1rem;
        }
        
        .offline-message {
            color: #6c757d;
            margin-bottom: 2rem;
            line-height: 1.6;
        }
        
        .retry-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 50px;
            padding: 12px 30px;
            color: white;
            font-weight: 500;
            transition: transform 0.2s;
        }
        
        .retry-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.2);
        }
        
        .offline-features {
            background: #f8f9fa;
            border-radius: 15px;
            padding: 1.5rem;
            margin-top: 2rem;
        }
        
        .feature-item {
            display: flex;
            align-items: center;
            margin-bottom: 0.5rem;
            color: #495057;
        }
        
        .feature-item:last-child {
            margin-bottom: 0;
        }
        
        .feature-icon {
            color: #28a745;
            margin-right: 0.5rem;
        }
        
        .connection-status {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 10px 15px;
            border-radius: 25px;
            font-size: 0.9rem;
            font-weight: 500;
        }
        
        .status-offline {
            background: #dc3545;
            color: white;
        }
        
        .status-online {
            background: #28a745;
            color: white;
        }
        
        @media (max-width: 768px) {
            .offline-container {
                padding: 2rem;
                margin: 1rem;
            }
            
            .offline-icon {
                font-size: 4rem;
            }
        }
    </style>
</head>
<body>
    <div class="connection-status status-offline" id="connectionStatus">
        <i class="bi bi-wifi-off"></i> Offline
    </div>

    <div class="offline-container">
        <div class="offline-icon">
            <i class="bi bi-wifi-off"></i>
        </div>
        
        <h1 class="offline-title">You're Currently Offline</h1>
        
        <p class="offline-message">
            Don't worry! TrackPOS works offline too. You can continue using the POS system, 
            and your data will sync automatically when your connection is restored.
        </p>
        
        <button class="btn retry-btn" onclick="checkConnection()">
            <i class="bi bi-arrow-clockwise"></i> Try Again
        </button>
        
        <div class="offline-features">
            <h6 class="mb-3">Available Offline Features:</h6>
            <div class="feature-item">
                <i class="bi bi-check-circle feature-icon"></i>
                <span>Process sales and payments</span>
            </div>
            <div class="feature-item">
                <i class="bi bi-check-circle feature-icon"></i>
                <span>Add products to cart</span>
            </div>
            <div class="feature-item">
                <i class="bi bi-check-circle feature-icon"></i>
                <span>View cached inventory</span>
            </div>
            <div class="feature-item">
                <i class="bi bi-check-circle feature-icon"></i>
                <span>Generate receipts</span>
            </div>
            <div class="feature-item">
                <i class="bi bi-check-circle feature-icon"></i>
                <span>Auto-sync when online</span>
            </div>
        </div>
        
        <div class="mt-3">
            <small class="text-muted">
                <i class="bi bi-info-circle"></i>
                All offline actions will be synchronized when connection is restored
            </small>
        </div>
    </div>

    <script>
        // Check connection status
        function updateConnectionStatus() {
            const statusElement = document.getElementById('connectionStatus');
            
            if (navigator.onLine) {
                statusElement.className = 'connection-status status-online';
                statusElement.innerHTML = '<i class="bi bi-wifi"></i> Online';
                
                // Redirect to POS if online
                setTimeout(() => {
                    window.location.href = '/pos';
                }, 1000);
            } else {
                statusElement.className = 'connection-status status-offline';
                statusElement.innerHTML = '<i class="bi bi-wifi-off"></i> Offline';
            }
        }
        
        function checkConnection() {
            if (navigator.onLine) {
                window.location.href = '/pos';
            } else {
                // Show feedback that we're still offline
                const btn = document.querySelector('.retry-btn');
                const originalText = btn.innerHTML;
                btn.innerHTML = '<i class="bi bi-x-circle"></i> Still Offline';
                btn.classList.add('btn-outline-danger');
                
                setTimeout(() => {
                    btn.innerHTML = originalText;
                    btn.classList.remove('btn-outline-danger');
                }, 2000);
            }
        }
        
        // Listen for connection changes
        window.addEventListener('online', updateConnectionStatus);
        window.addEventListener('offline', updateConnectionStatus);
        
        // Initial status check
        updateConnectionStatus();
        
        // Register service worker message listener
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.addEventListener('message', event => {
                if (event.data && event.data.type === 'SYNC_COMPLETE') {
                    console.log('Offline data synced:', event.data.syncedCount, 'items');
                    
                    // Show sync notification
                    if (event.data.syncedCount > 0) {
                        const notification = document.createElement('div');
                        notification.className = 'alert alert-success position-fixed';
                        notification.style.cssText = 'top: 70px; right: 20px; z-index: 9999;';
                        notification.innerHTML = `
                            <i class="bi bi-check-circle"></i>
                            Synced ${event.data.syncedCount} offline actions
                        `;
                        document.body.appendChild(notification);
                        
                        setTimeout(() => {
                            notification.remove();
                        }, 5000);
                    }
                }
            });
        }
    </script>
</body>
</html>