// Carousel (auto-detects when more than 3 testimonials)
echo do_shortcode('[bms_testimonials]');

// Force grid layout
echo do_shortcode('[bms_testimonials display="grid" columns="3"]');

// Force carousel
echo do_shortcode('[bms_testimonials display="carousel"]');

// Filter by category
echo do_shortcode('[bms_testimonials category="retail"]');
