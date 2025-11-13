/**
 * Banner scroll indicators functionality
 * This script handles updating the scroll indicator dots for the banner carousel
 */
document.addEventListener('DOMContentLoaded', function() {
    // Get the promo banners container
    const bannerContainer = document.querySelector('.banner-grid');
    
    if (!bannerContainer) return;
    
    // Get all banner items
    const bannerItems = bannerContainer.querySelectorAll('.banner');
    
    if (bannerItems.length <= 1) return;
    
    // Find the existing scroll indicator (it's already in the HTML)
    const scrollIndicator = document.querySelector('.scroll-indicator');
    
    if (!scrollIndicator) return;
    
    // Get all dots
    const allDots = scrollIndicator.querySelectorAll('.dot');
    
    if (allDots.length !== bannerItems.length) {
        console.warn('Number of dots does not match number of banners.');
        return;
    }
    
    // Set first dot as active initially
    updateActiveDot(0);
    
    // Update active dot based on scroll position
    bannerContainer.addEventListener('scroll', function() {
        // Get scroll position
        const scrollPosition = bannerContainer.scrollLeft;
        
        // Calculate which banner is most visible
        // Method 1: Using the percentage approach (for fixed number of banners)
        const totalWidth = bannerContainer.scrollWidth - bannerContainer.clientWidth;
        const progressPercent = (scrollPosition / totalWidth) * 100;
        let activeIndex = 0;
        
        if (allDots.length === 3) {
            // Fixed approach for exactly 3 banners
            if (progressPercent < 33) {
                activeIndex = 0;
            } else if (progressPercent < 66) {
                activeIndex = 1;
            } else {
                activeIndex = 2;
            }
        } else {
            // Method 2: Dynamic calculation for any number of banners
            const bannerWidth = bannerItems[0].offsetWidth;
            const gap = 12; // From CSS gap property
            const totalItemWidth = bannerWidth + gap;
            
            activeIndex = Math.round(scrollPosition / totalItemWidth);
            
            // Ensure index is within bounds
            activeIndex = Math.max(0, Math.min(activeIndex, allDots.length - 1));
        }
        
        // Update dot classes
        updateActiveDot(activeIndex);
    });
    
    // Helper function to update dots
    function updateActiveDot(activeIndex) {
        allDots.forEach((dot, index) => {
            if (index === activeIndex) {
                dot.classList.add('active');
            } else {
                dot.classList.remove('active');
            }
        });
    }
    
    // Make dots clickable to navigate between banners
    allDots.forEach((dot, index) => {
        dot.addEventListener('click', function() {
            // Calculate position to scroll to
            const bannerWidth = bannerItems[0].offsetWidth;
            const gap = 12; // From CSS gap property
            const scrollTo = index * (bannerWidth + gap);
            
            // Scroll to the selected banner
            bannerContainer.scrollTo({
                left: scrollTo,
                behavior: 'smooth'
            });
            
            // Update active dot
            updateActiveDot(index);
        });
    });
});