/**
 * Enhanced Add to Cart with Better Button State Management
 * This approach uses text content manipulation instead of innerHTML replacement
 */

// Global function to add item to cart with better state management
function addToCartEnhanced(productId, quantity = 1) {
    if (!productId) {
        showNotification('Invalid product ID', 'error');
        return;
    }

    // Find the button for this product
    const button = document.querySelector(`[data-product-id="${productId}"].btn-add`);
    
    if (!button) {
        console.error('Button not found for product ID:', productId);
        return;
    }

    // Store original state
    const originalContent = button.innerHTML;
    const originalDisabled = button.disabled;
    
    // Show loading state
    button.disabled = true;
    button.classList.add('btn-loading');
    
    // Find icon and text elements
    const icon = button.querySelector('i');
    const textNode = button.childNodes[button.childNodes.length - 1];
    
    if (icon) {
        icon.className = 'fas fa-spinner fa-spin';
    }
    if (textNode && textNode.nodeType === Node.TEXT_NODE) {
        textNode.textContent = ' Adding...';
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

            // Show success state
            button.classList.remove('btn-loading');
            button.classList.add('btn-success');
            
            if (icon) {
                icon.className = 'fas fa-check';
            }
            if (textNode && textNode.nodeType === Node.TEXT_NODE) {
                textNode.textContent = ' Added';
            }

            showNotification(data.message || 'Product added to cart!', 'success');
            
            // Reset after delay
            setTimeout(() => {
                button.classList.remove('btn-success');
                button.innerHTML = originalContent;
                button.disabled = originalDisabled;
            }, 1500);
        } else {
            // Show error state
            button.classList.remove('btn-loading');
            button.classList.add('btn-error');
            
            if (icon) {
                icon.className = 'fas fa-exclamation';
            }
            if (textNode && textNode.nodeType === Node.TEXT_NODE) {
                textNode.textContent = ' Error';
            }

            showNotification(data.message || 'Failed to add product to cart', 'error');
            
            // Reset after delay
            setTimeout(() => {
                button.classList.remove('btn-error');
                button.innerHTML = originalContent;
                button.disabled = originalDisabled;
            }, 1500);
        }
    })
    .catch(error => {
        console.error('Error adding to cart:', error);
        
        // Reset button state
        button.classList.remove('btn-loading', 'btn-success', 'btn-error');
        button.innerHTML = originalContent;
        button.disabled = originalDisabled;

        showNotification('Network error occurred', 'error');
    });
}

// Override the original addToCart function
window.addToCart = addToCartEnhanced;