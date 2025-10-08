/**
 * BoostMyShop Testimonials Frontend JavaScript - Complete Implementation
 */

(function ($) {
	"use strict";

	// Initialize when DOM is ready
	$(document).ready(function () {
		initTestimonials();
		// Fallback initialization
		setTimeout(initTestimonials, 500);
	});

	// Initialize on window load as well
	$(window).on("load", function () {
		setTimeout(initTestimonials, 100);
	});

	/**
	 * Initialize testimonials functionality
	 */
	function initTestimonials() {
		// Handle read more functionality
		handleReadMore();

		// Enhance accessibility
		enhanceAccessibility();

		// Handle theme detection
		handleThemeDetection();

		// Lazy load images
		if ("IntersectionObserver" in window) {
			lazyLoadImages();
		}

		// Remove loading state
		$(".bms-testimonials-loading").removeClass("bms-testimonials-loading");

		// Debug logging
		if ($(".bms-testimonials-carousel").length > 0) {
			console.log(
				"BMS Testimonials: Found " +
					$(".bms-testimonials-carousel").length +
					" carousels"
			);
		}
	}

	/**
	 * Handle read more/less functionality
	 */
	function handleReadMore() {
		$(document)
			.off("click.bms-readmore")
			.on("click.bms-readmore", ".bms-read-more", function (e) {
				e.preventDefault();

				var $button = $(this);
				var targetId = $button.data("target");
				var $content = $("#" + targetId);

				if ($content.length) {
					if ($content.hasClass("truncated")) {
						// Expand content
						$content.removeClass("truncated").addClass("expanding");
						$button.text($button.data("less-text") || "Read less");
						$button.attr("aria-expanded", "true");

						// Store original text if not already stored
						if (!$button.data("more-text")) {
							$button.data("more-text", "Read more");
						}
					} else {
						// Collapse content
						$content.addClass("truncated").removeClass("expanding");
						$button.text($button.data("more-text") || "Read more");
						$button.attr("aria-expanded", "false");
					}
				}
			});

		// Initialize read more buttons with proper ARIA attributes
		$(".bms-read-more").each(function () {
			var $button = $(this);
			var targetId = $button.data("target");

			$button.attr("aria-expanded", "false");
			$button.attr("aria-controls", targetId);

			// Store text variants
			if (!$button.data("more-text")) {
				$button.data("more-text", $button.text());
			}
			if (!$button.data("less-text")) {
				$button.data("less-text", "Read less");
			}
		});
	}

	/**
	 * Enhanced accessibility features
	 */
	function enhanceAccessibility() {
		// Add ARIA labels to star ratings
		$(".bms-rating").each(function () {
			var $rating = $(this);
			var filledStars = $rating.find(".star-filled").length;
			var totalStars = $rating.find(".bms-star").length;

			var ariaLabel = filledStars + " out of " + totalStars + " stars";
			$rating.attr("aria-label", ariaLabel);
			$rating.attr("role", "img");
		});

		// Enhance testimonial cards for keyboard navigation
		$(".bms-testimonial-card").each(function () {
			var $card = $(this);
			if (!$card.attr("tabindex")) {
				$card.attr("tabindex", "0");
			}

			// Add card description for screen readers
			var clientName = $card.find(".bms-client-name").text();
			if (clientName) {
				$card.attr("aria-label", "Testimonial from " + clientName);
			}
		});

		// Enhance carousel accessibility
		$(".bms-testimonials-carousel").each(function () {
			var $carousel = $(this);
			$carousel.attr("role", "region");
			if (!$carousel.attr("aria-label")) {
				$carousel.attr("aria-label", "Testimonials carousel");
			}
		});

		// Add keyboard navigation for carousel
		$(".bms-testimonials-carousel").on("keydown", function (e) {
			var $carousel = $(this);
			var carouselId = $carousel.attr("id");

			if (!carouselId) return;

			switch (e.which) {
				case 37: // Left arrow
					e.preventDefault();
					$(".bms-nav-prev").first().trigger("click");
					break;
				case 39: // Right arrow
					e.preventDefault();
					$(".bms-nav-next").first().trigger("click");
					break;
				case 36: // Home
					e.preventDefault();
					$(".bms-pagination-bullet").first().trigger("click");
					break;
				case 35: // End
					e.preventDefault();
					$(".bms-pagination-bullet").last().trigger("click");
					break;
			}
		});
	}

	/**
	 * Handle theme detection and switching
	 */
	function handleThemeDetection() {
		// Auto-detect system theme preference
		if (window.matchMedia) {
			var darkModeQuery = window.matchMedia("(prefers-color-scheme: dark)");

			function handleThemeChange(e) {
				$(".bms-testimonials-container").each(function () {
					var $container = $(this);

					// Only apply auto theme if no explicit theme is set
					if (
						!$container.hasClass("light-theme") &&
						!$container.hasClass("dark-theme")
					) {
						if (e.matches) {
							$container.addClass("auto-dark-theme");
						} else {
							$container.removeClass("auto-dark-theme");
						}
					}
				});
			}

			// Initial check
			handleThemeChange(darkModeQuery);

			// Listen for changes
			if (darkModeQuery.addEventListener) {
				darkModeQuery.addEventListener("change", handleThemeChange);
			} else {
				// Fallback for older browsers
				darkModeQuery.addListener(handleThemeChange);
			}
		}

		// Check for theme switching functionality in parent theme/plugins
		$(document).on("theme-switched", function (e, theme) {
			$(".bms-testimonials-container").removeClass(
				"auto-dark-theme auto-light-theme"
			);

			if (theme === "dark") {
				$(".bms-testimonials-container")
					.not(".light-theme")
					.addClass("auto-dark-theme");
			} else if (theme === "light") {
				$(".bms-testimonials-container")
					.not(".dark-theme")
					.addClass("auto-light-theme");
			}
		});
	}

	/**
	 * Lazy load images with intersection observer
	 */
	function lazyLoadImages() {
		var imageObserver = new IntersectionObserver(
			function (entries, observer) {
				entries.forEach(function (entry) {
					if (entry.isIntersecting) {
						var img = entry.target;
						var $img = $(img);

						// Load image
						if ($img.data("src")) {
							img.src = $img.data("src");
							$img.removeAttr("data-src");
						}

						// Add loaded class for styling
						$img.addClass("loaded").removeClass("lazy");

						// Stop observing this image
						observer.unobserve(img);
					}
				});
			},
			{
				rootMargin: "50px 0px",
				threshold: 0.1,
			}
		);

		// Observe all lazy images
		$(".bms-client-image img[data-src]").each(function () {
			imageObserver.observe(this);
		});
	}

	/**
	 * Utility function for debouncing
	 */
	function debounce(func, wait, immediate) {
		var timeout;
		return function () {
			var context = this,
				args = arguments;
			var later = function () {
				timeout = null;
				if (!immediate) func.apply(context, args);
			};
			var callNow = immediate && !timeout;
			clearTimeout(timeout);
			timeout = setTimeout(later, wait);
			if (callNow) func.apply(context, args);
		};
	}

	/**
	 * Handle responsive design changes
	 */
	$(window).on(
		"resize",
		debounce(function () {
			// Recalculate carousel dimensions if needed
			$(".bms-testimonials-carousel").each(function () {
				var carousel = this;
				if (window.BMSTestimonialCarousel && carousel.bmsCarousel) {
					carousel.bmsCarousel.handleResize();
				}
			});

			// Adjust grid layouts
			$(".bms-testimonials-grid").each(function () {
				var $grid = $(this);

				// Force recalculation of grid layout
				$grid.css("display", "none");
				setTimeout(function () {
					$grid.css("display", "");
				}, 10);
			});
		}, 250)
	);

	// Fallback for environments without jQuery
	if (typeof $ !== "function") {
		// Minimal fallback functionality
		document.addEventListener("DOMContentLoaded", function () {
			console.log(
				"BMS Testimonials: jQuery not available, using fallback functionality"
			);

			// Basic read more functionality
			document.addEventListener("click", function (e) {
				if (e.target.classList.contains("bms-read-more")) {
					e.preventDefault();
					var targetId = e.target.getAttribute("data-target");
					var content = document.getElementById(targetId);

					if (content) {
						if (content.classList.contains("truncated")) {
							content.classList.remove("truncated");
							content.classList.add("expanding");
							e.target.textContent = "Read less";
							e.target.setAttribute("aria-expanded", "true");
						} else {
							content.classList.add("truncated");
							content.classList.remove("expanding");
							e.target.textContent = "Read more";
							e.target.setAttribute("aria-expanded", "false");
						}
					}
				}
			});

			// Basic accessibility enhancements
			var ratings = document.querySelectorAll(".bms-rating");
			ratings.forEach(function (rating) {
				var filledStars = rating.querySelectorAll(".star-filled").length;
				rating.setAttribute("aria-label", filledStars + " out of 5 stars");
				rating.setAttribute("role", "img");
			});
		});
	}
})(
	window.jQuery ||
		function () {
			// jQuery-like fallback object
			var fallback = function (selector) {
				return {
					ready: function (fn) {
						if (document.readyState !== "loading") {
							fn();
						} else {
							document.addEventListener("DOMContentLoaded", fn);
						}
						return this;
					},
					on: function () {
						return this;
					},
					off: function () {
						return this;
					},
					attr: function () {
						return this;
					},
					addClass: function () {
						return this;
					},
					removeClass: function () {
						return this;
					},
					hasClass: function () {
						return false;
					},
					each: function () {
						return this;
					},
					find: function () {
						return fallback();
					},
					first: function () {
						return this;
					},
					last: function () {
						return this;
					},
					text: function () {
						return "";
					},
					data: function () {
						return undefined;
					},
					length: 0,
				};
			};

			fallback.ready = function (fn) {
				if (document.readyState !== "loading") {
					fn();
				} else {
					document.addEventListener("DOMContentLoaded", fn);
				}
			};

			return fallback;
		}
);
