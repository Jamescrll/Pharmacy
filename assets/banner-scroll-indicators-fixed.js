/**
 * Banner scroll indicators functionality
 * This script handles the functionality for the banner scroll indicator dots
 */
document.addEventListener('DOMContentLoaded', function() {
    const bannerGrid = document.querySelector('.banner-grid');
    const dots = document.querySelectorAll('.scroll-indicator .dot');
    
    if (bannerGrid && dots.length > 0 && window.innerWidth <= 480) {
        // Set first dot active by default
        dots[0].classList.add('active');
        
        // Update dots based on scroll position
        bannerGrid.addEventListener('scroll', function() {
            if (window.innerWidth <= 480) {
                const scrollPosition = bannerGrid.scrollLeft;
                const totalWidth = bannerGrid.scrollWidth - bannerGrid.clientWidth;
                const progressPercent = (scrollPosition / totalWidth) * 100;
                
                // Remove active class from all dots
                dots.forEach(dot => dot.classList.remove('active'));
                
                // Set active dot based on scroll position
                if (progressPercent < 33) {
                    dots[0].classList.add('active');
                } else if (progressPercent < 66) {
                    dots[1].classList.add('active');
                } else {
                    dots[2].classList.add('active');
                }
            }
        });
    }
});