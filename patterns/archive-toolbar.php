<?php
/**
 * Title: نوار ابزار آرشیو محصولات
 * Slug: offlineops/archive-toolbar
 * Inserter: no
 *
 * The row between the archive title and the product grid: sorting on the
 * inline-start edge, the filter button on the far side, divided by a hairline.
 *
 * The filter button is not hand-rolled: WooCommerce 11's product-filters block
 * renders its own open-overlay button plus a slide-over drawer when
 * overlayMode is "always", and the drawer carries the shop-filters pattern.
 * Keeping the real block (instead of raw HTML) is what makes the filters work —
 * the button, the drawer and the interactivity wiring all come from Woo.
 *
 * Order matters in RTL: the first flex child lands on the right, so sorting
 * comes first and the filter button ends up on the left, as in the mockup.
 */
if ( ! function_exists( 'is_woocommerce' ) ) {
	return;
}
?>
<!-- wp:group {"className":"oo-archive-toolbar","layout":{"type":"flex","flexWrap":"nowrap","justifyContent":"flex-start","verticalAlignment":"center"},"style":{"spacing":{"margin":{"top":"var:preset|spacing|50"}}}} -->
<div class="wp-block-group oo-archive-toolbar" style="margin-top:var(--wp--preset--spacing--50)">
	<!-- wp:woocommerce/catalog-sorting /-->
	<!-- wp:woocommerce/product-filters {"overlayMode":"always","overlayPosition":"right","className":"oo-toolbar-filters"} -->
	<div class="wp-block-woocommerce-product-filters oo-toolbar-filters">
		<!-- wp:pattern {"slug":"offlineops/shop-filters"} /-->
	</div>
	<!-- /wp:woocommerce/product-filters -->
</div>
<!-- /wp:group -->