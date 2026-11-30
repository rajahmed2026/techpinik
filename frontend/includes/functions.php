<?php
// includes/functions.php

function getProductImageUrl($product_id, $image_path = null) {
    $site_url = 'https://techpinik.com';
    
    // যদি ইমেজ পাথ দেওয়া থাকে
    if(!empty($image_path)) {
        // যদি ইতিমধ্যে full URL হয়
        if(filter_var($image_path, FILTER_VALIDATE_URL)) {
            return $image_path;
        }
        // যদি /uploads/ দিয়ে শুরু হয়
        if(strpos($image_path, '/uploads/') === 0) {
            return $site_url . $image_path;
        }
        // যদি শুধু ফাইলের নাম হয়
        return $site_url . '/uploads/products/' . $image_path;
    }
    
    // ডাটাবেজ থেকে প্রাইমারি ইমেজ খোঁজা
    global $conn;
    $img_query = $conn->query("SELECT image_path FROM product_images WHERE product_id = " . intval($product_id) . " AND is_primary = 1 LIMIT 1");
    if($img_query && $img_query->num_rows > 0) {
        $img = $img_query->fetch_assoc();
        $img_path = $img['image_path'];
        if(strpos($img_path, '/uploads/') === 0) {
            return $site_url . $img_path;
        }
        return $site_url . '/uploads/products/' . $img_path;
    }
    
    return $site_url . '/assets/images/no-image.png';
}

function getProductGalleryImages($product_id) {
    global $conn;
    $images = [];
    $img_query = $conn->query("SELECT image_path FROM product_images WHERE product_id = " . intval($product_id) . " ORDER BY is_primary DESC, order_position ASC");
    if($img_query) {
        while($img = $img_query->fetch_assoc()) {
            $img_path = $img['image_path'];
            if(strpos($img_path, '/uploads/') === 0) {
                $images[] = 'https://techpinik.com' . $img_path;
            } else {
                $images[] = 'https://techpinik.com/uploads/products/' . $img_path;
            }
        }
    }
    return $images;
}
?>