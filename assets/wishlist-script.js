// Function to update the global wishlist icon
function updateWishlistHeader() {
    // Event listener for the header wishlist icon
    const headerWishlistIcon = document.querySelector('.header-actions .wishlist');
    if (headerWishlistIcon) {
        headerWishlistIcon.addEventListener('click', function(e) {
            // Simply navigate to wishlist page
            window.location.href = 'wishlist.php';
        });
    }

    // Listen for wishlist updates
    document.addEventListener('wishlistUpdated', function(e) {
        const wishlistCount = document.querySelector('.wishlist .count');
        if (wishlistCount && e.detail && e.detail.count !== undefined) {
            wishlistCount.textContent = e.detail.count;
        }
    });
}

// Call the function when the document is loaded
document.addEventListener('DOMContentLoaded', function() {
    updateWishlistHeader();
    
    // Add event listener for wishlist buttons
    const wishlistButtons = document.querySelectorAll('.btn-wishlist');
    wishlistButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation(); // Prevent triggering parent link
            
            const productId = this.getAttribute('data-product-id');
            if (!productId) return;
            
            const isActive = this.classList.contains('active');
            
            // Send AJAX request
            fetch('toggle_wishlist.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'product_id=' + productId
            })
            .then(response => {
                // Check if response is actually JSON or if it's a redirect
                const contentType = response.headers.get('content-type');
                if (!contentType || !contentType.includes('application/json')) {
                    // Likely a redirect to login page
                    throw new Error('Session expired - redirecting to login');
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    // Toggle active class
                    this.classList.toggle('active');
                    
                    // Update wishlist count in header
                    const wishlistCount = document.querySelector('.wishlist .count');
                    if (wishlistCount) {
                        wishlistCount.textContent = data.wishlistCount;
                        
                        // Dispatch event to notify other components
                        document.dispatchEvent(new CustomEvent('wishlistUpdated', {
                            detail: { count: data.wishlistCount }
                        }));
                    }
                    
                    // Update title
                    this.title = this.classList.contains('active') ? 'Remove from Wishlist' : 'Add to Wishlist';
                    
                    // Show notification
                    showNotification(
                        data.action === 'added' 
                            ? 'Product added to wishlist' 
                            : 'Product removed from wishlist', 
                        data.action === 'added' ? 'success' : 'info'
                    );
                } else {
                    // Check if it's an authentication error
                    if (data.message && data.message.includes('Authentication required')) {
                        alert('Please log in to use the wishlist feature');
                        window.location.href = '../authentication/login.php';
                        return;
                    }
                    
                    showNotification('Error: ' + data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                
                // Check if it's a session expiry error
                if (error.message.includes('Session expired')) {
                    alert('Your session has expired. Please log in again.');
                    window.location.href = '../authentication/login.php';
                    return;
                }
                
                showNotification('An unexpected error occurred', 'error');
            });
        });
    });
});