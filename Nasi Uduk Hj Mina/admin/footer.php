<?php
// Buffer seluruh halaman admin agar token CSRF ditambahkan ke semua formulir POST,
// termasuk formulir yang dirender melalui echo/loop.
$html = ob_get_clean();
$html = preg_replace_callback('/<form\b([^>]*)>/i', function ($m) {
    $attrs = str_replace(array('"', "'"), '', $m[1]);
    if (preg_match('/\bmethod\s*=\s*post\b/i', $attrs)) {
        return $m[0] . csrf_field();
    }
    return $m[0];
}, $html);
echo $html;
// Data awal notifikasi dihitung setelah halaman diproses (status "dilihat/dibaca" sudah terbarui).
$nbCfg = ['data'=>admin_notif_counts($conn),'url'=>'notif.php','interval'=>10000];
?>
</div></div></div><script>window.ADMIN_NOTIF_CFG=<?=json_encode($nbCfg, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?>;</script><script src="../assets/js/app.js"></script><script src="../assets/js/admin-notif.js"></script></body></html>
