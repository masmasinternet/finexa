<?php

namespace App\Http\Controllers;

abstract class Controller
{
    /** Halaman per perusahaan tidak berlaku saat perusahaan aktif = induk (MSA). */
    protected function holdingRedirect()
    {
        return \App\Support\Access::activeIsHolding() ? redirect()->route(\App\Support\Access::canViewConsolidation() ? 'consolidation.daily' : 'dashboard') : null;
    }

    //
}
