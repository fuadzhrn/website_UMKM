<?php
const WHATSAPP_TOKO = '6281264247270';
const NOMOR_TOKO = '0812-6424-7270';

function tautan_whatsapp($pesan = '')
{
    return 'https://wa.me/' . WHATSAPP_TOKO . ($pesan === '' ? '' : '?text=' . rawurlencode($pesan));
}
