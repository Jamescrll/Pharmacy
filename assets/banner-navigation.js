document.addEventListener('DOMContentLoaded', function() {
    // Get the promo banners container
    const bannerContainer = document.querySelector('.banner-grid');
    
    if (!bannerContainer) return;
    
    // Get the container div for positioning the buttons
    const containerDiv = bannerContainer.parentElement;
    
    if (!containerDiv) return;
    
    // Create navigation buttons
    const prevButton = document.createElement('button');
    prevButton.className = 'banner-nav banner-prev';
    prevButton.setAttribute('aria-label', 'Previous banner');
    prevButton.innerHTML = '<i class="fas fa-chevron-left"></i>';
    
    const nextButton = document.createElement('button');
    nextButton.className = 'banner-nav banner-next';
    nextButton.setAttribute('aria-label', 'Next banner');
    nextButton.innerHTML = '<i class="fas fa-chevron-right"></i>';
    
    // Add buttons to the container
    containerDiv.appendChild(prevButton);
    containerDiv.appendChild(nextButton);
    
    // Get all banner items
    const bannerItems = bannerContainer.querySelectorAll('.banner');
    
    if (bannerItems.length <= 1) {
        // Hide navigation if there's only one banner
        prevButton.style.display = 'none';
        nextButton.style.display = 'none';
        return;
    }
    
    // Calculate how much to scroll for each button click
    const getScrollAmount = () => {
        const bannerWidth = bannerItems[0].offsetWidth;
        const gap = 12; // From CSS gap property
        return bannerWidth + gap;
    };
    
    // Handle button clicks
    prevButton.addEventListener('click', function() {
        const scrollPosition = bannerContainer.scrollLeft;
        const bannerWidth = getScrollAmount();
        const currentIndex = Math.round(scrollPosition / bannerWidth);
        const targetIndex = Math.max(0, currentIndex - 1);
        
        if (window.scrollToBanner) {
            // Use the shared function if available
            window.scrollToBanner(targetIndex);
        } else {
            // Fallback to regular scrolling
            bannerContainer.scrollBy({
                left: -bannerWidth,
                behavior: 'smooth'
            });
        }
    });
    
    nextButton.addEventListener('click', function() {
        const scrollPosition = bannerContainer.scrollLeft;
        const bannerWidth = getScrollAmount();
        const currentIndex = Math.round(scrollPosition / bannerWidth);
        const targetIndex = Math.min(bannerItems.length - 1, currentIndex + 1);
        
        if (window.scrollToBanner) {
            // Use the shared function if available
            window.scrollToBanner(targetIndex);
        } else {
            // Fallback to regular scrolling
            bannerContainer.scrollBy({
                left: bannerWidth,
                behavior: 'smooth'
            });
        }
    });
    
    // Hide/show buttons based on scroll position
    const updateButtonVisibility = () => {
        const isAtStart = bannerContainer.scrollLeft <= 10;
        const isAtEnd = bannerContainer.scrollLeft + bannerContainer.offsetWidth >= bannerContainer.scrollWidth - 10;
        
        // Option 1: Fade buttons at ends
        prevButton.style.opacity = isAtStart ? '0.5' : '1';
        nextButton.style.opacity = isAtEnd ? '0.5' : '1';
        
        // Option 2: Disable buttons at ends (uncomment if preferred)
        // prevButton.disabled = isAtStart;
        // nextButton.disabled = isAtEnd;
    };
    
    // Update button visibility on scroll
    bannerContainer.addEventListener('scroll', updateButtonVisibility);
    
    // Initial visibility check
    updateButtonVisibility();
});