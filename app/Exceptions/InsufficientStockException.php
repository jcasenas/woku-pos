<?php

namespace App\Exceptions;

use Exception;

/**
 * Thrown by OrderService when one or more ingredients don't have enough
 * quantity_on_hand to cover an order. Caught in PosController and shown
 * back to the cashier so the sale never oversells stock.
 */
class InsufficientStockException extends Exception
{
    //
}
