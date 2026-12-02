<?php

echo "PHP Version: " . PHP_VERSION . "<br>";
echo "Loaded INI: " . php_ini_loaded_file() . "<br>";
echo "Upload Temp Dir: " . ini_get('upload_tmp_dir') . "<br>";
echo "System Temp Dir: " . sys_get_temp_dir() . "<br>";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "<pre>";
    print_r($_FILES);
    echo "</pre>";
}
?>

<form method="POST" enctype="multipart/form-data">
    <input type="file" name="f">
    <button type="submit">Upload</button>
</form>
