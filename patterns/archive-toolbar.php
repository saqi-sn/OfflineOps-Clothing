<?php
/**
 * Title: نوار ابزار آرشیو محصولات
 * Slug: offlineops/archive-toolbar
 * Inserter: no
 *
 * The row between the archive title and the product grid: the two controls
 * sit on opposite edges of the page, as on the reference storefront — the
 * filter trigger on the inline-start edge (right in RTL), the borderless
 * sort select on the inline-end edge (left in RTL), nothing between them.
 * Aligned wide like the archive title: the template's constrained <main>
 * would otherwise hold both in the 720px reading column.
 *
 * The filter button is not hand-rolled: WooCommerce 11's product-filters block
 * renders its own open-overlay button plus a slide-over drawer when
 * overlayMode is "always", and the drawer carries the shop-filters pattern.
 * Keeping the real block (instead of raw HTML) is what makes the filters work —
 * the button, the drawer and the interactivity wiring all come from Woo.
 *
 * Order matters in RTL: the first flex child lands on the right, so the
 * filter button comes first and sorting lands on the far (left) edge.
 */
if ( ! function_exists( 'is_woocommerce' ) ) {
	return;
}
?>
<!-- wp:group {"className":"oo-archive-toolbar","align":"wide","layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between","verticalAlignment":"center"},"style":{"spacing":{"margin":{"top":"var:preset|spacing|50"}}}} -->
<div class="wp-block-group oo-archive-toolbar alignwide" style="margin-top:var(--wp--preset--spacing--50)">
	<!-- wp:woocommerce/product-filters {"overlayMode":"always","overlayPosition":"right","className":"oo-toolbar-filters"} -->
	<div class="wp-block-woocommerce-product-filters oo-toolbar-filters">
		<!-- wp:pattern {"slug":"offlineops/shop-filters"} /-->
	</div>
	<!-- /wp:woocommerce/product-filters -->
	<!-- wp:woocommerce/catalog-sorting /-->
</div>
<!-- /wp:group -->