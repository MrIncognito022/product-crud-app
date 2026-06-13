<?php
/**
 * Plugin Name: Product CRUD App
 * Description: Product CRUD using shortcode, Custom Post Type, Bootstrap and AJAX.
 * Version: 1.0
 * Author: Umair
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'PCA_URL', plugin_dir_url( __FILE__ ) );
define( 'PCA_PATH', plugin_dir_path( __FILE__ ) );

/**
 * Create custom table on activation
 */
function pca_activate_plugin() {
    global $wpdb;

    $table_name = $wpdb->prefix . 'product_crud_app';
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE $table_name (
        id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        product_id BIGINT(20) UNSIGNED NOT NULL,
        price DECIMAL(10,2) NOT NULL DEFAULT 0,
        stock INT NOT NULL DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id)
    ) $charset_collate;";

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta( $sql );

    pca_register_product_post_type();
    flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'pca_activate_plugin' );

/**
 * Drop custom table on deactivation
 */
function pca_deactivate_plugin() {
    global $wpdb;

    $table_name = $wpdb->prefix . 'product_crud_app';
    $wpdb->query( "DROP TABLE IF EXISTS $table_name" );

    flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'pca_deactivate_plugin' );

/**
 * Register Product Custom Post Type
 */
function pca_register_product_post_type() {
    register_post_type( 'pca_product', array(
        'labels' => array(
            'name' => 'Products',
            'singular_name' => 'Product',
        ),
        'public' => false,
        'show_ui' => true,
        'supports' => array( 'title', 'editor', 'thumbnail' ),
        'menu_icon' => 'dashicons-cart',
    ) );
}
add_action( 'init', 'pca_register_product_post_type' );

/**
 * Enqueue Bootstrap and JS only when shortcode is used
 */
function pca_enqueue_scripts() {
    wp_enqueue_style(
        'bootstrap',
        'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css'
    );

    wp_enqueue_script(
        'pca-script',
        PCA_URL . 'assets/product-crud.js',
        array( 'jquery' ),
        '1.0',
        true
    );

    wp_localize_script( 'pca-script', 'pca_ajax', array(
        'ajax_url' => admin_url( 'admin-ajax.php' ),
        'nonce'    => wp_create_nonce( 'pca_nonce' ),
    ) );
}

/**
 * Shortcode UI
 */
function pca_product_crud_shortcode() {
    pca_enqueue_scripts();

    ob_start();
    ?>

    <div class="container my-4">
        <h2 class="mb-3">Product CRUD App</h2>

        <button class="btn btn-primary mb-3" id="pca-add-new-btn">
            Add New Product
        </button>

        <div id="pca-form-box" class="card p-3 mb-4" style="display:none;">
            <input type="hidden" id="pca-product-id">

            <div class="mb-3">
                <label>Product Name</label>
                <input type="text" id="pca-title" class="form-control">
            </div>

            <div class="mb-3">
                <label>Description</label>
                <textarea id="pca-description" class="form-control"></textarea>
            </div>

            <div class="mb-3">
                <label>Price</label>
                <input type="number" id="pca-price" class="form-control">
            </div>

            <div class="mb-3">
                <label>Stock</label>
                <input type="number" id="pca-stock" class="form-control">
            </div>

            <button class="btn btn-success" id="pca-save-product">Save Product</button>
        </div>

        <table class="table table-bordered table-striped">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Description</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th width="160">Actions</th>
                </tr>
            </thead>
            <tbody id="pca-products-list">
                <?php pca_render_products(); ?>
            </tbody>
        </table>
    </div>

    <?php
    return ob_get_clean();
}
add_shortcode( 'product_crud_app', 'pca_product_crud_shortcode' );

/**
 * Render products table rows
 */
function pca_render_products() {
    $products = get_posts( array(
        'post_type'      => 'pca_product',
        'posts_per_page' => -1,
        'post_status'    => 'publish',
    ) );

    if ( empty( $products ) ) {
        echo '<tr><td colspan="5">No products found.</td></tr>';
        return;
    }

    foreach ( $products as $product ) {
        $price = get_post_meta( $product->ID, '_pca_price', true );
        $stock = get_post_meta( $product->ID, '_pca_stock', true );
        ?>
        <tr>
            <td><?php echo esc_html( $product->post_title ); ?></td>
            <td><?php echo esc_html( $product->post_content ); ?></td>
            <td><?php echo esc_html( $price ); ?></td>
            <td><?php echo esc_html( $stock ); ?></td>
            <td>
                <button 
                    class="btn btn-sm btn-warning pca-edit"
                    data-id="<?php echo esc_attr( $product->ID ); ?>"
                    data-title="<?php echo esc_attr( $product->post_title ); ?>"
                    data-description="<?php echo esc_attr( $product->post_content ); ?>"
                    data-price="<?php echo esc_attr( $price ); ?>"
                    data-stock="<?php echo esc_attr( $stock ); ?>"
                >
                    Edit
                </button>

                <button 
                    class="btn btn-sm btn-danger pca-delete"
                    data-id="<?php echo esc_attr( $product->ID ); ?>"
                >
                    Delete
                </button>
            </td>
        </tr>
        <?php
    }
}

/**
 * Save product AJAX
 */
function pca_save_product() {
    check_ajax_referer( 'pca_nonce', 'nonce' );

    $product_id  = intval( $_POST['product_id'] );
    $title       = sanitize_text_field( $_POST['title'] );
    $description = sanitize_textarea_field( $_POST['description'] );
    $price       = floatval( $_POST['price'] );
    $stock       = intval( $_POST['stock'] );

    if ( empty( $title ) ) {
        wp_send_json_error( 'Product name is required.' );
    }

    $post_data = array(
        'post_title'   => $title,
        'post_content' => $description,
        'post_type'    => 'pca_product',
        'post_status'  => 'publish',
    );

    if ( $product_id > 0 ) {
        $post_data['ID'] = $product_id;
        wp_update_post( $post_data );
    } else {
        $product_id = wp_insert_post( $post_data );
    }

    update_post_meta( $product_id, '_pca_price', $price );
    update_post_meta( $product_id, '_pca_stock', $stock );

    global $wpdb;
    $table_name = $wpdb->prefix . 'product_crud_app';

    $exists = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT id FROM $table_name WHERE product_id = %d",
            $product_id
        )
    );

    if ( $exists ) {
        $wpdb->update(
            $table_name,
            array(
                'price' => $price,
                'stock' => $stock,
            ),
            array(
                'product_id' => $product_id,
            )
        );
    } else {
        $wpdb->insert(
            $table_name,
            array(
                'product_id' => $product_id,
                'price'      => $price,
                'stock'      => $stock,
            )
        );
    }

    ob_start();
    pca_render_products();
    $html = ob_get_clean();

    wp_send_json_success( $html );
}
add_action( 'wp_ajax_pca_save_product', 'pca_save_product' );
add_action( 'wp_ajax_nopriv_pca_save_product', 'pca_save_product' );

/**
 * Delete product AJAX
 */
function pca_delete_product() {
    check_ajax_referer( 'pca_nonce', 'nonce' );

    $product_id = intval( $_POST['product_id'] );

    wp_delete_post( $product_id, true );

    global $wpdb;
    $table_name = $wpdb->prefix . 'product_crud_app';

    $wpdb->delete(
        $table_name,
        array(
            'product_id' => $product_id,
        )
    );

    ob_start();
    pca_render_products();
    $html = ob_get_clean();

    wp_send_json_success( $html );
}
add_action( 'wp_ajax_pca_delete_product', 'pca_delete_product' );
add_action( 'wp_ajax_nopriv_pca_delete_product', 'pca_delete_product' );