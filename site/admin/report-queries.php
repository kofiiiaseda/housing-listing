<?php
function report_queries(): array
{
    return [
        'services' => [
            'title' => 'Revenue and bookings by service',
            'sql'   => 'SELECT s.title AS Service, c.name AS Category, COUNT(b.id) AS Bookings,
                               SUM(b.status = "completed") AS Completed,
                               COALESCE(SUM(CASE WHEN b.status IN ("confirmed","completed") THEN b.amount END), 0) AS Revenue,
                               COALESCE(ROUND(AVG(t.avg_rating), 1), "-") AS Rating
                        FROM services s
                        JOIN categories c ON c.id = s.category_id
                        LEFT JOIN bookings b ON b.service_id = s.id
                        LEFT JOIN (SELECT service_id, AVG(rating) AS avg_rating FROM testimonials WHERE is_approved = 1 GROUP BY service_id) t ON t.service_id = s.id
                        GROUP BY s.id, s.title, c.name
                        ORDER BY Revenue DESC',
        ],
        'customers' => [
            'title' => 'Top customers by booking value',
            'sql'   => 'SELECT u.full_name AS Customer, u.email AS Email, COUNT(b.id) AS Bookings,
                               COALESCE(SUM(CASE WHEN b.status <> "cancelled" THEN b.amount END), 0) AS Value,
                               MAX(b.created_at) AS `Last booking`
                        FROM users u
                        JOIN bookings b ON b.user_id = u.id
                        GROUP BY u.id, u.full_name, u.email
                        HAVING Bookings > 0
                        ORDER BY Value DESC
                        LIMIT 10',
        ],
        'monthly' => [
            'title' => 'Monthly summary',
            'sql'   => 'SELECT DATE_FORMAT(b.created_at, "%Y-%m") AS Month, COUNT(*) AS Bookings,
                               SUM(b.status = "cancelled") AS Cancelled,
                               COALESCE(SUM(CASE WHEN b.status IN ("confirmed","completed") THEN b.amount END), 0) AS Revenue,
                               COUNT(DISTINCT b.user_id) AS Customers
                        FROM bookings b
                        GROUP BY Month
                        ORDER BY Month DESC',
        ],
        'enquiries' => [
            'title' => 'Enquiries by service and status',
            'sql'   => 'SELECT COALESCE(s.title, "General enquiry") AS Service,
                               SUM(q.status = "new") AS New, SUM(q.status = "in_progress") AS `In progress`,
                               SUM(q.status = "resolved") AS Resolved, COUNT(*) AS Total
                        FROM enquiries q
                        LEFT JOIN services s ON s.id = q.service_id
                        GROUP BY Service
                        ORDER BY Total DESC',
        ],
        'bookings' => [
            'title' => 'All bookings',
            'sql'   => 'SELECT b.id AS ID, u.full_name AS Customer, u.email AS Email, s.title AS Service,
                               b.preferred_date AS `Preferred date`, b.amount AS Amount, b.status AS Status, b.created_at AS Created
                        FROM bookings b
                        JOIN users u ON u.id = b.user_id
                        JOIN services s ON s.id = b.service_id
                        ORDER BY b.created_at DESC',
        ],
    ];
}
