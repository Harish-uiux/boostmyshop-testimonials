<?php
/**
 * Carousel functionality - Complete Fixed Implementation
 */

if (!defined('ABSPATH')) {
    exit;
}

class BMS_Carousel {
    
    public function __construct() {
        add_action('wp_footer', array($this, 'carousel_init_script'));
    }
    
    /**
     * Initialize carousel script
     */
    public function carousel_init_script() {
        // Only output if we have carousels on the page
        if (!$this->has_carousel_on_page()) {
            return;
        }
        
        ?>
        <script type="text/javascript">
        (function() {
            'use strict';
            
            // Initialize when DOM is ready
            function initWhenReady() {
                if (document.readyState === 'loading') {
                    document.addEventListener('DOMContentLoaded', initCarousels);
                } else {
                    initCarousels();
                }
            }
            
            function initCarousels() {
                const carouselWrappers = document.querySelectorAll('.bms-testimonials-carousel-wrapper');
                
                carouselWrappers.forEach(function(wrapper) {
                    const carousel = wrapper.querySelector('.bms-testimonials-carousel');
                    if (carousel && !carousel.hasAttribute('data-initialized')) {
                        new BMSTestimonialCarousel(carousel, wrapper);
                        carousel.setAttribute('data-initialized', 'true');
                    }
                });
            }
            
            // Enhanced Carousel Class with Column Support
            window.BMSTestimonialCarousel = function(carouselElement, wrapperElement) {
                this.carousel = carouselElement;
                this.wrapper = wrapperElement || carouselElement.closest('.bms-testimonials-carousel-wrapper');
                this.track = this.carousel.querySelector('.bms-carousel-track');
                this.slides = this.carousel.querySelectorAll('.bms-carousel-slide');
                this.prevButton = this.wrapper.querySelector('.bms-nav-prev');
                this.nextButton = this.wrapper.querySelector('.bms-nav-next');
                this.pagination = this.wrapper.querySelector('.bms-pagination');
                this.bullets = this.pagination ? this.pagination.querySelectorAll('.bms-pagination-bullet') : [];
                
                this.currentSlide = 0;
                this.totalSlides = this.slides.length;
                this.columnsConfig = parseInt(this.wrapper.getAttribute('data-columns')) || 3;
                this.isAnimating = false;
                this.autoPlayInterval = null;
                this.touchStartX = 0;
                this.touchEndX = 0;
                this.resizeTimeout = null;
                
                this.init();
            };
            
            window.BMSTestimonialCarousel.prototype = {
                init: function() {
                    if (this.totalSlides === 0) return;
                    
                    console.log('BMS Carousel: Initializing with', this.totalSlides, 'slides and', this.columnsConfig, 'columns config');
                    
                    this.setupCarousel();
                    this.bindEvents();
                    this.updateCarousel();
                    this.startAutoPlay();
                },
                
                setupCarousel: function() {
                    // Setup track
                    this.track.style.display = 'flex';
                    this.track.style.transition = 'transform 0.5s cubic-bezier(0.4, 0, 0.2, 1)';
                    this.track.style.willChange = 'transform';
                    
                    this.updateSlideWidths();
                },
                
                updateSlideWidths: function() {
                    var slidesToShow = this.getSlidesToShow();
                    var slidePercentage = 100 / slidesToShow;
                    
                    console.log('BMS Carousel: Showing', slidesToShow, 'slides, each', slidePercentage + '%');
                    
                    for (var i = 0; i < this.slides.length; i++) {
                        this.slides[i].style.flex = '0 0 ' + slidePercentage + '%';
                        this.slides[i].style.maxWidth = slidePercentage + '%';
                        this.slides[i].style.padding = '0 0.75rem';
                        this.slides[i].style.boxSizing = 'border-box';
                    }
                },
                
                getSlidesToShow: function() {
                    var width = window.innerWidth;
                    var columns = this.columnsConfig;
                    
                    // Responsive breakpoints based on columns config
                    if (width < 600) {
                        return 1;
                    } else if (width < 900) {
                        return Math.min(columns, 2);
                    } else if (width < 1200) {
                        return Math.min(columns, 3);
                    } else {
                        return Math.min(columns, 4);
                    }
                },
                
                bindEvents: function() {
                    var self = this;
                    
                    // Navigation buttons
                    if (this.prevButton) {
                        this.prevButton.addEventListener('click', function(e) {
                            e.preventDefault();
                            self.prevSlide();
                        });
                    }
                    
                    if (this.nextButton) {
                        this.nextButton.addEventListener('click', function(e) {
                            e.preventDefault();
                            self.nextSlide();
                        });
                    }
                    
                    // Pagination bullets
                    for (var i = 0; i < this.bullets.length; i++) {
                        (function(index) {
                            self.bullets[index].addEventListener('click', function(e) {
                                e.preventDefault();
                                self.goToSlide(index);
                            });
                        })(i);
                    }
                    
                    // Touch events
                    this.track.addEventListener('touchstart', function(e) {
                        self.handleTouchStart(e);
                    }, { passive: true });
                    
                    this.track.addEventListener('touchend', function(e) {
                        self.handleTouchEnd(e);
                    }, { passive: true });
                    
                    // Mouse events
                    this.carousel.addEventListener('mouseenter', function() {
                        self.stopAutoPlay();
                    });
                    
                    this.carousel.addEventListener('mouseleave', function() {
                        self.startAutoPlay();
                    });
                    
                    // Keyboard navigation
                    this.carousel.addEventListener('keydown', function(e) {
                        self.handleKeyboard(e);
                    });
                    
                    // Resize handler with debouncing
                    window.addEventListener('resize', function() {
                        clearTimeout(self.resizeTimeout);
                        self.resizeTimeout = setTimeout(function() {
                            self.handleResize();
                        }, 250);
                    });
                },
                
                handleTouchStart: function(e) {
                    this.touchStartX = e.touches[0].clientX;
                    this.stopAutoPlay();
                },
                
                handleTouchEnd: function(e) {
                    this.touchEndX = e.changedTouches[0].clientX;
                    var diff = this.touchStartX - this.touchEndX;
                    var threshold = 50;
                    
                    if (Math.abs(diff) > threshold) {
                        if (diff > 0) {
                            this.nextSlide();
                        } else {
                            this.prevSlide();
                        }
                    }
                    
                    this.startAutoPlay();
                },
                
                handleKeyboard: function(e) {
                    switch(e.key || e.keyCode) {
                        case 'ArrowLeft':
                        case 37:
                            e.preventDefault();
                            this.prevSlide();
                            break;
                        case 'ArrowRight':
                        case 39:
                            e.preventDefault();
                            this.nextSlide();
                            break;
                        case 'Home':
                        case 36:
                            e.preventDefault();
                            this.goToSlide(0);
                            break;
                        case 'End':
                        case 35:
                            e.preventDefault();
                            this.goToSlide(this.getMaxSlide());
                            break;
                    }
                },
                
                prevSlide: function() {
                    if (this.isAnimating) return;
                    
                    if (this.currentSlide > 0) {
                        this.currentSlide--;
                    } else {
                        this.currentSlide = this.getMaxSlide();
                    }
                    
                    this.updateCarousel();
                },
                
                nextSlide: function() {
                    if (this.isAnimating) return;
                    
                    if (this.currentSlide < this.getMaxSlide()) {
                        this.currentSlide++;
                    } else {
                        this.currentSlide = 0;
                    }
                    
                    this.updateCarousel();
                },
                
                goToSlide: function(index) {
                    if (this.isAnimating || index === this.currentSlide) return;
                    
                    this.currentSlide = Math.max(0, Math.min(index, this.getMaxSlide()));
                    this.updateCarousel();
                },
                
                getMaxSlide: function() {
                    var slidesToShow = this.getSlidesToShow();
                    return Math.max(0, this.totalSlides - slidesToShow);
                },
                
                updateCarousel: function() {
                    var self = this;
                    this.isAnimating = true;
                    
                    var slidesToShow = this.getSlidesToShow();
                    var translateX = -this.currentSlide * (100 / slidesToShow);
                    
                    this.track.style.transform = 'translateX(' + translateX + '%)';
                    
                    // Update pagination
                    for (var i = 0; i < this.bullets.length; i++) {
                        var isActive = i === this.currentSlide;
                        this.bullets[i].classList.toggle('active', isActive);
                        this.bullets[i].setAttribute('aria-selected', isActive ? 'true' : 'false');
                    }
                    
                    // Update navigation buttons
                    var maxSlide = this.getMaxSlide();
                    if (this.prevButton) {
                        this.prevButton.style.opacity = '1';
                        this.prevButton.disabled = false;
                    }
                    if (this.nextButton) {
                        this.nextButton.style.opacity = '1';
                        this.nextButton.disabled = false;
                    }
                    
                    // Reset animation flag
                    setTimeout(function() {
                        self.isAnimating = false;
                    }, 500);
                },
                
                handleResize: function() {
                    console.log('BMS Carousel: Handling resize');
                    this.updateSlideWidths();
                    
                    // Adjust current slide if needed
                    var maxSlide = this.getMaxSlide();
                    if (this.currentSlide > maxSlide) {
                        this.currentSlide = maxSlide;
                    }
                    
                    this.updateCarousel();
                },
                
                startAutoPlay: function() {
                    var self = this;
                    this.stopAutoPlay();
                    
                    var maxSlide = this.getMaxSlide();
                    if (maxSlide > 0) {
                        this.autoPlayInterval = setInterval(function() {
                            self.nextSlide();
                        }, 5000);
                    }
                },
                
                stopAutoPlay: function() {
                    if (this.autoPlayInterval) {
                        clearInterval(this.autoPlayInterval);
                        this.autoPlayInterval = null;
                    }
                },
                
                destroy: function() {
                    this.stopAutoPlay();
                    if (this.resizeTimeout) {
                        clearTimeout(this.resizeTimeout);
                    }
                }
            };
            
            // Initialize
            initWhenReady();
            
            // Fallback initialization
            window.addEventListener('load', function() {
                setTimeout(function() {
                    initCarousels();
                }, 100);
            });
            
        })();
        </script>
        <?php
    }
    
    /**
     * Check if carousel is present on the page
     */
    private function has_carousel_on_page() {
        global $post;
        
        if (is_object($post) && has_shortcode($post->post_content, 'bms_testimonials')) {
            return true;
        }
        
        if (did_action('wp_footer') && isset($GLOBALS['bms_carousel_needed'])) {
            return $GLOBALS['bms_carousel_needed'];
        }
        
        return false;
    }
}
