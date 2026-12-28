<?php

namespace App\Legacy;

/**
 * Identitas user legacy IBS untuk penulisan dari webapp.
 * Pengguna aplikasi bersifat dedicated di btm_core — tidak ada pemetaan per-user.
 */
final class LegacyUsers
{
    /** USER_ID 'DEWI' di ussi_sys.sys_daftar_user — distempel ke semua penulisan DB legacy. */
    public const TELLER_USER_ID = 20025;
}
