<?php
declare(strict_types=1);

final class OrderReporting
{
    public const REPORTABLE = "(orders.deleted_at IS NULL OR orders.status = 'annulee')";

    public const LOCAL_DAY = "date(
        CASE WHEN orders.status = 'servie' THEN orders.served_at
             ELSE orders.created_at END,
        '+3 hours'
    )";

    public const ORDER_TOTAL = 'COALESCE((
        SELECT SUM(order_lines.quantity * order_lines.unit_price)
        FROM order_lines
        WHERE order_lines.order_id = orders.id
    ), 0)';
}