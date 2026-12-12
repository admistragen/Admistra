<?php
/* Taruh berkas ini di public_html/ dengan nama index.php
   agar https://domainanda/ langsung membuka https://domainanda/admistra/ */
header('Location: admistra/', true, 301);
exit;
