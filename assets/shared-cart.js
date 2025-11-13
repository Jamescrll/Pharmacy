/**
 * Shared Cart Functionality for Pharmacy System
 * This file contains common functions used across all customer pages
 */

// Global function to add item to cart
function addToCart(productId, quantity = 1) {
    if (!productId) {
        showNotification('Invalid product ID', 'error');
        return;
    }

    // Find the button for this product
    const button = document.querySelector(`[data-product-id="${productId}"].btn-add`);
    
    // Show loading state
    if (button) {
        button.disabled = true;
        button.classList.add('btn-loading');
        button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Adding...';
    }

    // Create form data
    const formData = new FormData();
    formData.append('product_id', productId);
    formData.append('quantity', quantity);

    // Send AJAX request
    fetch('add_to_cart.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Update cart counters
            updateCartCounters({
                item_count: data.cartItemCount,
                total_amount: data.cartTotal
            });

            // Show success feedback
            if (button) {
                // Store original HTML structure
                const originalHTML = button.getAttribute('data-original-html') || '<i class="fas fa-cart-plus"></i> Add to Cart';
                if (!button.hasAttribute('data-original-html')) {
                    button.setAttribute('data-original-html', button.innerHTML);
                }
                
                button.classList.remove('btn-loading');
                button.classList.add('btn-success');
                button.innerHTML = '<i class="fas fa-check"></i> Added';
                
                setTimeout(() => {
                    button.classList.remove('btn-success');
                    button.innerHTML = originalHTML;
                    button.disabled = false;
                }, 1500);
            }

            showNotification(data.message || 'Product added to cart!', 'success');
        } else {
            // Show error feedback
            if (button) {
                // Store original HTML structure
                const originalHTML = button.getAttribute('data-original-html') || '<i class="fas fa-cart-plus"></i> Add to Cart';
                if (!button.hasAttribute('data-original-html')) {
                    button.setAttribute('data-original-html', button.innerHTML);
                }
                
                button.classList.remove('btn-loading');
                button.classList.add('btn-error');
                button.innerHTML = '<i class="fas fa-exclamation"></i> Error';
                
                setTimeout(() => {
                    button.classList.remove('btn-error');
                    button.innerHTML = originalHTML;
                    button.disabled = false;
                }, 1500);
            }

            showNotification(data.message || 'Failed to add product to cart', 'error');
        }
    })
    .catch(error => {
        console.error('Error adding to cart:', error);
        
        // Reset button state
        if (button) {
            const originalHTML = button.getAttribute('data-original-html') || '<i class="fas fa-cart-plus"></i> Add to Cart';
            button.classList.remove('btn-loading', 'btn-success', 'btn-error');
            button.innerHTML = originalHTML;
            button.disabled = false;
        }

        showNotification('Network error occurred', 'error');
    });
}

// Function to update cart counters in header
function updateCartCounters(totals) {
    // Update cart item count badge
    const cartCountElement = document.querySelector('.cart .count');
    if (cartCountElement) {
        cartCountElement.textContent = totals.item_count || 0;
    }
    
    // Update cart total amount
    const cartTotalElement = document.querySelector('.cart .total');
    if (cartTotalElement) {
        cartTotalElement.textContent = '₱' + (totals.total_amount || '0.00');
    }
}

// Function to show notifications (simple toast notification)
function showNotification(message, type = 'info') {
    // Remove existing notifications
    const existingNotification = document.querySelector('.cart-notification');
    if (existingNotification) {
        existingNotification.remove();
    }
    
    // Create notification element
    const notification = document.createElement('div');
    notification.className = `cart-notification cart-notification-${type}`;
    notification.innerHTML = `
        <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
        <span>${message}</span>
    `;
    
    // Add styles
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: ${type === 'success' ? '#10b981' : type === 'error' ? '#ef4444' : '#3b82f6'};
        color: white;
        padding: 12px 16px;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        z-index: 10000;
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 14px;
        font-weight: 500;
        transform: translateX(100%);
        transition: transform 0.3s ease;
    `;
    
    document.body.appendChild(notification);
    
    // Animate in
    setTimeout(() => {
        notification.style.transform = 'translateX(0)';
    }, 100);
    
    // Remove after 3 seconds
    setTimeout(() => {
        notification.style.transform = 'translateX(100%)';
        setTimeout(() => {
            if (notification.parentNode) {
                notification.parentNode.removeChild(notification);
            }
        }, 300);
    }, 3000);
}

// Initialize add to cart buttons on page load
document.addEventListener('DOMContentLoaded', function() {
    // Handle all add to cart buttons that don't have onclick handlers
    const addButtons = document.querySelectorAll('.btn-add:not([onclick])');
    addButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            const productId = this.getAttribute('data-product-id');
            if (productId) {
                addToCart(productId);
            }
        });
    });
});