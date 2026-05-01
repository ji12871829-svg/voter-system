<?php
function save_image_upload($field, $prefix, &$error) {
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
        $error = 'Upload failed. Please try again.';
        return false;
    }

    if ($_FILES[$field]['size'] > 2 * 1024 * 1024) {
        $error = 'Image must be 2MB or smaller.';
        return false;
    }

    $tmp = $_FILES[$field]['tmp_name'];
    $info = @getimagesize($tmp);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    ];

    if (!$info || empty($allowed[$info['mime']])) {
        $error = 'Only valid JPG or PNG images are allowed.';
        return false;
    }

    $uploadDir = __DIR__.'/../uploads';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $filename = $prefix.'_'.bin2hex(random_bytes(8)).'.'.$allowed[$info['mime']];
    $target = $uploadDir.'/'.$filename;

    if (!move_uploaded_file($tmp, $target)) {
        $error = 'Could not save uploaded image.';
        return false;
    }

    return 'uploads/'.$filename;
}
