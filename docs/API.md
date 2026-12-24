# NEXUS API reference

[Setup](../README.md) · [Postman collection](postman/NEXUS.postman_collection.json) · [Design notes](TECHNICAL_DECISIONS.md)

Use `http://127.0.0.1:8000/api` as the base URL. Send `Accept: application/json` and use `Content-Type: application/json` for POST. These local evaluation routes have no authentication. Use fictitious customer details.

## Routes

| Method | Path relative to base | Result |
| --- | --- | --- |
| GET | `/health` | Application name and status |
| GET | `/customers/lookup?email=thomas%40example.com` | Customer or null |
| GET | `/products?search=PRD-001` | Product catalogue with stock summary |
| GET | `/products/low-stock` | Products strictly below the threshold |
| POST | `/orders` | Create an order, deduct stock and queue confirmation |
| GET | `/orders/history?email=thomas%40example.com` | Customer orders, newest first |
| GET | `/orders?email=thomas%40example.com` | Compatibility alias for history |
| GET | `/orders/1` | One order by numeric database ID |

## Run the sample workflow

Import the collection and run it in order. Set `baseUrl` only if your host or port differs. Start with seeded data and at least two units of `PRD-001`. The collection finds the product ID, creates one sale for Thomas, saves its ID, reads history, exercises failures and checks the final stock. Each run consumes two units and queues a confirmation. Run without other sales during the checks.

## Create an order

`POST /orders` returns HTTP 201. For a new customer, include `customer_name`. For an existing customer the email alone is sufficient. Use the numeric product ID returned by the catalogue. This example assumes Toothpaste has ID 1.

```json
{
  "customer_email": "thomas@example.com",
  "items": [
    { "product_id": 1, "quantity": 2 }
  ],
  "amount_received": "120.00"
}
```

| Field | Validation and behaviour |
| --- | --- |
| `customer_email` | Required valid email, at most 255 characters. Whitespace is trimmed and the address is lowercased. |
| `customer_name` | Up to 255 characters. Must be nonblank when creating a customer. |
| `items` | List of 1–100 entries. Each entry accepts only `product_id` and `quantity`. |
| `items.*.product_id` | Positive integer identifying an existing product. |
| `items.*.quantity` | Integer from 1 through 1,000,000. The same upper bound applies after merging repeated IDs. |
| `amount_received` | Optional or null. Use a decimal string with up to 12 whole digits and two fractional digits. Must cover the total if supplied. |

Example response from a seeded instance. IDs, order numbers and timestamps vary.

```json
{
  "success": true,
  "message": "Order created successfully.",
  "data": {
    "id": 1,
    "order_number": "ORD-01MAMCKGT3WK4GR4964HYFGC64",
    "customer": {
      "id": 1,
      "name": "Thomas",
      "email": "thomas@example.com"
    },
    "items": [
      {
        "id": 1,
        "product_id": 1,
        "product": {
          "id": 1,
          "name": "Toothpaste",
          "code": "PRD-001"
        },
        "quantity": 2,
        "unit_price": "50.00",
        "tax_percentage": "8.00",
        "subtotal": "100.00",
        "tax_amount": "8.00",
        "line_total": "108.00"
      }
    ],
    "subtotal": "100.00",
    "tax_amount": "8.00",
    "grand_total": "108.00",
    "amount_received": "120.00",
    "change_amount": "12.00",
    "created_at": "2026-12-24T16:02:04.000000Z"
  },
  "errors": null,
  "meta": {
    "confirmation_queued": true
  }
}
```

`meta.confirmation_queued` indicates dispatch status. A false value means the order was saved but the confirmation could not be queued. Do not repeat the purchase to resend an email.

## Customers and receipts

Lookup and history require an `email` query parameter. Encode literal plus signs as `%2B`. An unknown email returns HTTP 200 and `data: null` on lookup so checkout can request a name. History returns 404 for an unknown customer and an empty list for a known customer with no orders.

History provides `meta.customer` and `meta.pagination`. It sorts by creation time and then ID, both descending. The detail route uses the numeric `data.id` from creation, not the printed `ORD-` number. It returns the same order fields, including each line's original price and tax.

## Catalogue, filters and pagination

Product lists and history accept `page` (1–1,000,000, default 1) and `per_page` (1–100, default 20). A page beyond the end returns an empty array. Start at page 1 after changing a filter.

Both product routes accept `search` (up to 100 characters, matched against name or code) and `out_of_stock=1` (exactly zero). Filters run before pagination. The catalogue sorts by name then ID. Low stock sorts first by available units. Inventory counts cover the full catalogue, even on filtered pages.

Example of `GET /products?search=PRD-001` before the first sale.

```json
{
  "success": true,
  "message": "Products retrieved successfully.",
  "data": [
    {
      "id": 1,
      "name": "Toothpaste",
      "code": "PRD-001",
      "unit_price": "50.00",
      "tax_percentage": "8.00",
      "stock_on_hand": 25,
      "is_low_stock": false
    }
  ],
  "errors": null,
  "meta": {
    "inventory": {
      "low_stock_threshold": 10,
      "total_products": 8,
      "low_stock_products": 4,
      "out_of_stock_products": 1
    },
    "pagination": {
      "current_page": 1,
      "per_page": 20,
      "total": 1,
      "last_page": 1,
      "from": 1,
      "to": 1,
      "has_more_pages": false
    }
  }
}
```

## Errors and recovery

| HTTP | Meaning | Client action |
| --- | --- | --- |
| 404 | Unknown resource or customer history | Check the numeric ID or look up the email. |
| 405 | Unsupported HTTP method | Use the method in the routes table. |
| 409 | Available stock cannot cover the complete order | Refresh the catalogue and reduce quantities. No lines were sold. |
| 422 | Input or payment failed validation | Show the relevant field messages and correct the request. |
| 500 | Unexpected failure | Check history before retrying. The endpoint has no idempotency key. |

A stock conflict after the example sale returns HTTP 409.

```json
{
  "success": false,
  "message": "Insufficient stock for one or more products.",
  "data": null,
  "errors": {
    "items": [
      "Toothpaste: requested 1000000, available 23."
    ]
  },
  "meta": null
}
```

A zero quantity returns HTTP 422. Item positions start at zero.

```json
{
  "success": false,
  "message": "Validation failed.",
  "data": null,
  "errors": {
    "items.0.quantity": [
      "The items.0.quantity field must be at least 1."
    ]
  },
  "meta": null
}
```
