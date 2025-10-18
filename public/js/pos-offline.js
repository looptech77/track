// TrackPOS Offline Functionality
class OfflinePOS {
    constructor() {
        this.dbName = 'TrackPOSOffline';
        this.dbVersion = 1;
        this.db = null;
        this.isOnline = navigator.onLine;
        this.offlineQueue = [];
        this.syncInProgress = false;
        
        this.init();
    }
    
    async init() {
        await this.initDB();
        this.setupEventListeners();
        this.registerServiceWorker();
        this.updateConnectionStatus();
        
        // Load cached data if offline
        if (!this.isOnline) {
            await this.loadCachedData();
        }
        
        console.log('OfflinePOS initialized');
    }
    
    async initDB() {
        return new Promise((resolve, reject) => {
            const request = indexedDB.open(this.dbName, this.dbVersion);
            
            request.onerror = () => reject(request.error);
            
            request.onsuccess = () => {
                this.db = request.result;
                resolve();
            };
            
            request.onupgradeneeded = (event) => {
                const db = event.target.result;
                
                // Offline actions store
                if (!db.objectStoreNames.contains('offline_actions')) {
                    const actionsStore = db.createObjectStore('offline_actions', { 
                        keyPath: 'id', 
                        autoIncrement: true 
                    });
                    actionsStore.createIndex('timestamp', 'timestamp', { unique: false });
                    actionsStore.createIndex('type', 'type', { unique: false });
                }
                
                // Cached products store
                if (!db.objectStoreNames.contains('cached_products')) {
                    const productsStore = db.createObjectStore('cached_products', { 
                        keyPath: 'id' 
                    });
                    productsStore.createIndex('name', 'name', { unique: false });
                    productsStore.createIndex('category_id', 'category_id', { unique: false });
                }
                
                // Cached customers store
                if (!db.objectStoreNames.contains('cached_customers')) {
                    const customersStore = db.createObjectStore('cached_customers', { 
                        keyPath: 'id' 
                    });
                    customersStore.createIndex('email', 'email', { unique: false });
                }
                
                // Offline sales store
                if (!db.objectStoreNames.contains('offline_sales')) {
                    const salesStore = db.createObjectStore('offline_sales', { 
                        keyPath: 'id', 
                        autoIncrement: true 
                    });
                    salesStore.createIndex('timestamp', 'timestamp', { unique: false });
                    salesStore.createIndex('synced', 'synced', { unique: false });
                }
                
                // App settings store
                if (!db.objectStoreNames.contains('app_settings')) {
                    db.createObjectStore('app_settings', { keyPath: 'key' });
                }
            };
        });
    }
    
    setupEventListeners() {
        // Connection status listeners
        window.addEventListener('online', () => {
            this.isOnline = true;
            this.updateConnectionStatus();
            this.syncOfflineData();
        });
        
        window.addEventListener('offline', () => {
            this.isOnline = false;
            this.updateConnectionStatus();
        });
        
        // Service worker message listener
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.addEventListener('message', (event) => {
                this.handleServiceWorkerMessage(event.data);
            });
        }
    }
    
    async registerServiceWorker() {
        if ('serviceWorker' in navigator) {
            try {
                const registration = await navigator.serviceWorker.register('/sw.js');
                console.log('Service Worker registered:', registration);
                
                // Listen for service worker updates
                registration.addEventListener('updatefound', () => {
                    const newWorker = registration.installing;
                    newWorker.addEventListener('statechange', () => {
                        if (newWorker.state === 'installed' && navigator.serviceWorker.controller) {
                            this.showUpdateNotification();
                        }
                    });
                });
            } catch (error) {
                console.error('Service Worker registration failed:', error);
            }
        }
    }
    
    updateConnectionStatus() {
        // Add connection status indicator to page
        let statusElement = document.getElementById('connectionStatus');
        if (!statusElement) {
            statusElement = document.createElement('div');
            statusElement.id = 'connectionStatus';
            statusElement.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                padding: 8px 12px;
                border-radius: 20px;
                font-size: 0.9rem;
                font-weight: 500;
                z-index: 9999;
                transition: all 0.3s ease;
            `;
            document.body.appendChild(statusElement);
        }
        
        if (this.isOnline) {
            statusElement.className = 'connection-status online';
            statusElement.style.background = '#28a745';
            statusElement.style.color = 'white';
            statusElement.innerHTML = '<i class="bi bi-wifi"></i> Online';
        } else {
            statusElement.className = 'connection-status offline';
            statusElement.style.background = '#dc3545';
            statusElement.style.color = 'white';
            statusElement.innerHTML = '<i class="bi bi-wifi-off"></i> Offline';
        }
        
        // Update UI elements based on connection status
        this.updateOfflineUI();
    }
    
    updateOfflineUI() {
        const offlineIndicators = document.querySelectorAll('.offline-indicator');
        const onlineOnlyElements = document.querySelectorAll('.online-only');
        
        offlineIndicators.forEach(element => {
            element.style.display = this.isOnline ? 'none' : 'block';
        });
        
        onlineOnlyElements.forEach(element => {
            element.disabled = !this.isOnline;
            if (!this.isOnline) {
                element.title = 'This feature requires internet connection';
            }
        });
    }
    
    async saveOfflineSale(saleData) {
        const transaction = this.db.transaction(['offline_sales'], 'readwrite');
        const store = transaction.objectStore('offline_sales');
        
        const offlineSale = {
            ...saleData,
            timestamp: Date.now(),
            synced: false,
            offline_id: 'offline_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9)
        };
        
        const request = store.add(offlineSale);
        
        return new Promise((resolve, reject) => {
            request.onsuccess = () => {
                console.log('Sale saved offline:', offlineSale.offline_id);
                this.showOfflineNotification('Sale saved offline. Will sync when connection is restored.');
                resolve(offlineSale);
            };
            request.onerror = () => reject(request.error);
        });
    }
    
    showOfflineNotification(message, type = 'info') {
        const notification = document.createElement('div');
        notification.className = `alert alert-${type === 'error' ? 'danger' : type === 'success' ? 'success' : 'info'} position-fixed`;
        notification.style.cssText = 'top: 70px; right: 20px; z-index: 9999; max-width: 300px;';
        notification.innerHTML = `
            <i class="bi bi-${type === 'error' ? 'exclamation-triangle' : type === 'success' ? 'check-circle' : 'info-circle'}"></i>
            ${message}
            <button type="button" class="btn-close" onclick="this.parentElement.remove()"></button>
        `;
        
        document.body.appendChild(notification);
        
        setTimeout(() => {
            if (notification.parentElement) {
                notification.remove();
            }
        }, 5000);
    }
    
    showUpdateNotification() {
        const notification = document.createElement('div');
        notification.className = 'alert alert-primary position-fixed';
        notification.style.cssText = 'top: 70px; right: 20px; z-index: 9999; max-width: 300px;';
        notification.innerHTML = `
            <i class="bi bi-arrow-clockwise"></i>
            App update available!
            <button type="button" class="btn btn-sm btn-primary ms-2" onclick="location.reload()">Update</button>
            <button type="button" class="btn-close" onclick="this.parentElement.remove()"></button>
        `;
        
        document.body.appendChild(notification);
    }
    
    handleServiceWorkerMessage(data) {
        if (data.type === 'SYNC_COMPLETE') {
            this.showOfflineNotification(`Synced ${data.syncedCount} offline items`, 'success');
        }
    }
}

// Initialize offline POS when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.offlinePOS = new OfflinePOS();
});

// Export for use in other scripts
if (typeof module !== 'undefined' && module.exports) {
    module.exports = OfflinePOS;
}