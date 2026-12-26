(function ($) {
  'use strict';
  // Bars refresh via WooCommerce AJAX fragments; also refresh after cart updates.
  $(document.body).on('updated_cart_totals updated_wc_div', function () {
    $(document.body).trigger('wc_fragment_refresh');
  });
})(jQuery);
