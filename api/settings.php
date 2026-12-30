<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    file_put_contents('config/thresholds.json', 
        json_encode($_POST['thresholds']));
}

echo file_get_contents('config/thresholds.json');
?>