jQuery(document).ready(function ($) {

    $('#pca-add-new-btn').on('click', function () {
        $('#pca-product-id').val('');
        $('#pca-title').val('');
        $('#pca-description').val('');
        $('#pca-price').val('');
        $('#pca-stock').val('');

        $('#pca-form-box').slideDown();
    });

    $('#pca-save-product').on('click', function () {
        let data = {
            action: 'pca_save_product',
            nonce: pca_ajax.nonce,
            product_id: $('#pca-product-id').val(),
            title: $('#pca-title').val(),
            description: $('#pca-description').val(),
            price: $('#pca-price').val(),
            stock: $('#pca-stock').val()
        };

        $.post(pca_ajax.ajax_url, data, function (response) {
            if (response.success) {
                $('#pca-products-list').html(response.data);
                $('#pca-form-box').slideUp();
            } else {
                alert(response.data);
            }
        });
    });

    $(document).on('click', '.pca-edit', function () {
        $('#pca-product-id').val($(this).data('id'));
        $('#pca-title').val($(this).data('title'));
        $('#pca-description').val($(this).data('description'));
        $('#pca-price').val($(this).data('price'));
        $('#pca-stock').val($(this).data('stock'));

        $('#pca-form-box').slideDown();
    });

    $(document).on('click', '.pca-delete', function () {
        if (!confirm('Are you sure you want to delete this product?')) {
            return;
        }

        let data = {
            action: 'pca_delete_product',
            nonce: pca_ajax.nonce,
            product_id: $(this).data('id')
        };

        $.post(pca_ajax.ajax_url, data, function (response) {
            if (response.success) {
                $('#pca-products-list').html(response.data);
            }
        });
    });

});