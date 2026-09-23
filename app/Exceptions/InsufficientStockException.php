<?php

namespace App\Exceptions;

use Exception;

/**
 * Thrown by OrderService when an order would take an ingredient below zero.
 * Caught in PosController and turned into a validation-style error back to
 * the cashier — nothing is written to the database when this is thrown.
 */
class InsufficientStockException extends Exception
{
}
