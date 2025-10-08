/**
 * BoostMyShop Testimonials Admin JavaScript
 */

(function ($) {
	"use strict";

	$(document).ready(function () {
		initMediaUploader();
		initRatingPreview();
	});

	/**
	 * Initialize media uploader
	 */
	function initMediaUploader() {
		let mediaUploader;

		$("#bms_upload_image").on("click", function (e) {
			e.preventDefault();

			if (mediaUploader) {
				mediaUploader.open();
				return;
			}

			mediaUploader = wp.media({
				title: "Select Client Image",
				button: {
					text: "Use this image",
				},
				multiple: false,
				library: {
					type: "image",
				},
			});

			mediaUploader.on("select", function () {
				const attachment = mediaUploader
					.state()
					.get("selection")
					.first()
					.toJSON();
				$("#bms_client_image").val(attachment.url);
				$("#bms_image_preview").html(
					'<img src="' +
						attachment.url +
						'" style="max-width: 100px; height: auto;" />'
				);
			});

			mediaUploader.open();
		});

		$("#bms_remove_image").on("click", function (e) {
			e.preventDefault();
			$("#bms_client_image").val("");
			$("#bms_image_preview").empty();
		});
	}

	/**
	 * Initialize rating preview
	 */
	function initRatingPreview() {
		$("#bms_rating").on("change", function () {
			const rating = parseInt($(this).val()) || 0;
			let preview = "";

			for (let i = 1; i <= 5; i++) {
				preview += i <= rating ? "★" : "☆";
			}

			// Remove existing preview
			$(".bms-rating-preview").remove();

			if (rating > 0) {
				$(this).after(
					'<span class="bms-rating-preview"> ' + preview + "</span>"
				);
			}
		});

		// Trigger on page load if rating is already set
		$("#bms_rating").trigger("change");
	}
})(jQuery);
