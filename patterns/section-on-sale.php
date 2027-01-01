<?php
/**
 * Title: بخش — تخفیف‌ها
 * Slug: offlineops/section-on-sale
 * Categories: offlineops-sections
 * Description: Products currently on sale, pulled automatically.
 */
if ( ! function_exists( 'wc_get_page_permalink' ) ) {
	return;
}
?>
<!-- wp:group {"align":"full","templateLock":"contentOnly","style":{"spacing":{"padding":{"top":"var:preset|spacing|70","bottom":"var:preset|spacing|70"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull" style="padding-top:var(--wp--preset--spacing--70);padding-bottom:var(--wp--preset--spacing--70)">
<!-- wp:group {"align":"wide","style":{"spacing":{"margin":{"bottom":"var:preset|spacing|50"}}},"layout":{"type":"flex","justifyContent":"space-between","verticalAlignment":"bottom","flexWrap":"wrap"}} -->
<div class="wp-block-group alignwide" style="margin-bottom:var(--wp--preset--spacing--50)">
<!-- wp:group {"layout":{"type":"constrained"}} -->
<div class="wp-block-group">
<!-- wp:heading {"fontSize":"2xl","className":"oo-reveal"} -->
<h2 class="wp-block-heading has-2xl-font-size oo-reveal">تخفیف‌های ویژه</h2>
<!-- /wp:heading -->
<!-- wp:paragraph {"fontSize":"sm","textColor":"muted","className":"oo-reveal","style":{"spacing":{"margin":{"bottom":"0"}}}} -->
<p class="has-muted-color has-text-color has-sm-font-size oo-reveal" style="margin-bottom:0">محصولاتی که هم‌اکنون با قیمت ویژه عرضه می‌شوند</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
<!-- wp:buttons -->
<div class="wp-block-buttons">
<!-- wp:button {"className":"is-style-outline","fontSize":"xs"} -->
<div class="wp-block-button has-custom-font-size is-style-outline has-xs-font-size"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( add_query_arg( 'on_sale', '1', wc_get_page_permalink( 'shop' ) ) ); ?>">مشاهده همه</a></div>
<!-- /wp:button -->
</div>
<!-- /wp:buttons -->
</div>
<!-- /wp:group -->

<!-- wp:woocommerce/product-collection {"className":"oo-row","queryId":2,"query":{"perPage":12,"pages":1,"offset":0,"postType":"product","order":"desc","orderBy":"date","inherit":false,"woocommerceOnSale":true,"woocommerceStockStatus":["instock","onbackorder"],"woocommerceAttributes":[],"isProductCollectionBlock":true,"taxQuery":{}},"collection":"woocommerce/product-collection/on-sale","tagName":"div","displayLayout":{"type":"flex","columns":4,"shrinkColumns":true},"align":"wide"} -->
<div class="wp-block-woocommerce-product-collection oo-row alignwide">
<!-- wp:woocommerce/product-template {"offlineopsCards":true} /-->
<!-- wp:woocommerce/product-collection-no-results -->
<!-- wp:paragraph {"align":"center","textColor":"muted"} -->
<p class="has-muted-color has-text-color">در حال حاضر محصول تخفیف‌داری موجود نیست.</p>
<!-- /wp:paragraph -->
<!-- /wp:woocommerce/product-collection-no-results -->
</div>
<!-- /wp:woocommerce/product-collection -->
</div>
<!-- /wp:group -->
