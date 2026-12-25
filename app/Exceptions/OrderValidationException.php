<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Error validasi bisnis pada transaksi order (mis. stok tidak cukup).
 * Pesannya aman untuk ditampilkan kembali ke user.
 */
class OrderValidationException extends RuntimeException
{
}
