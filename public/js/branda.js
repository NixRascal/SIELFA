// Branda page interactions
document.addEventListener('DOMContentLoaded', function() {
    // Smooth scrolling for start button
    const startButton = document.querySelector('.start-button');
    if (startButton) {
        startButton.addEventListener('click', function(e) {
            e.preventDefault();
            const target = document.querySelector('#surveys');
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    }

    // Add hover effects to logo
    const logo = document.querySelector('.university-logo-image');
    if (logo) {
        logo.addEventListener('mouseenter', function() {
            this.style.transform = 'scale(1.05) rotate(5deg)';
        });

        logo.addEventListener('mouseleave', function() {
            this.style.transform = 'scale(1) rotate(0deg)';
        });
    }


    // Add typing effect to titles
    const mainTitle = document.querySelector('.main-title');
    const subTitle = document.querySelector('.sub-title');
    
    if (mainTitle && subTitle) {
        // Reset titles to empty
        const mainTitleText = mainTitle.textContent;
        const subTitleText = subTitle.textContent;
        
        mainTitle.textContent = '';
        subTitle.textContent = '';
        
        // Type main title
        let i = 0;
        const typeMainTitle = () => {
            if (i < mainTitleText.length) {
                mainTitle.textContent += mainTitleText.charAt(i);
                i++;
                setTimeout(typeMainTitle, 100);
            } else {
                // Start typing sub title
                let j = 0;
                const typeSubTitle = () => {
                    if (j < subTitleText.length) {
                        subTitle.textContent += subTitleText.charAt(j);
                        j++;
                        setTimeout(typeSubTitle, 80);
                    }
                };
                setTimeout(typeSubTitle, 500);
            }
        };
        
        // Start typing effect after a short delay
        setTimeout(typeMainTitle, 1000);
    }

    // Add parallax effect to background pattern
    const brandaContainer = document.querySelector('.branda-container');
    if (brandaContainer) {
        window.addEventListener('scroll', function() {
            const scrolled = window.pageYOffset;
            const rate = scrolled * -0.5;
            brandaContainer.style.backgroundPosition = `center ${rate}px`;
        });
    }

    // Add fade-in animation for survey cards
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };

    const observer = new IntersectionObserver(function(entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
            }
        });
    }, observerOptions);

    // Observe survey cards
    const surveyCards = document.querySelectorAll('.survey-card');
    surveyCards.forEach(card => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(30px)';
        card.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
        observer.observe(card);
    });

    // Add loading animation to start button
    if (startButton) {
        startButton.addEventListener('click', function() {
            const originalText = this.innerHTML;
            this.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Memuat...';
            this.style.pointerEvents = 'none';
            
            setTimeout(() => {
                this.innerHTML = originalText;
                this.style.pointerEvents = 'auto';
            }, 2000);
        });
    }

    // Add ripple effect to buttons
    function createRipple(event) {
        const button = event.currentTarget;
        const circle = document.createElement('span');
        const diameter = Math.max(button.clientWidth, button.clientHeight);
        const radius = diameter / 2;

        circle.style.width = circle.style.height = `${diameter}px`;
        circle.style.left = `${event.clientX - button.offsetLeft - radius}px`;
        circle.style.top = `${event.clientY - button.offsetTop - radius}px`;
        circle.classList.add('ripple');

        const ripple = button.getElementsByClassName('ripple')[0];
        if (ripple) {
            ripple.remove();
        }

        button.appendChild(circle);
    }

    // Add ripple effect to start button
    if (startButton) {
        startButton.addEventListener('click', createRipple);
    }

    // Add CSS for ripple effect
    const style = document.createElement('style');
    style.textContent = `
        .start-button {
            position: relative;
            overflow: hidden;
        }
        
        .ripple {
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.3);
            transform: scale(0);
            animation: ripple 600ms linear;
            pointer-events: none;
        }
        
        @keyframes ripple {
            to {
                transform: scale(4);
                opacity: 0;
            }
        }
    `;
    document.head.appendChild(style);
});
