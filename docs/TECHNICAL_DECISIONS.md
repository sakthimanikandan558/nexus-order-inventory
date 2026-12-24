# How NEXUS records a sale

[Overview](../README.md) · [API contract](API.md)

## Responsibility boundaries

Laravel serves three Blade pages. Alpine.js handles product search, cart quantities, customer lookup and pagination. All three screens use the same JSON API as the Postman collection. The checkout preview uses integer arithmetic in JavaScript. The server recalculates the bill from database values at submission.

| Component | Responsibility |
| --- | --- |
| Form Requests | Normalize email and validate the request structure, limits and filters |
| API controllers | Pass validated data to services and select response status and resources |
| `OrderService` | Merge items, lock products, coordinate writes, load receipts and dispatch confirmation |
| `CustomerService` | Resolve normalized emails and create a customer when needed |
| `OrderCalculator` and `Money` | Calculate line amounts, tax, totals and change independently of persistence |
| `InventoryService` | Apply filters and stable ordering before pagination, and calculate global stock counts |
| API Resources, `ApiResponse` and `ApiExceptionRenderer` | Shape JSON output and return consistent validation, stock and server errors |

## Data model

| Table | Relationship | Integrity rule |
| --- | --- | --- |
| `customers` | One customer has many orders | Unique email |
| `orders` | Each order belongs to one customer | Unique order number and an index on customer and creation time |
| `order_items` | Each line belongs to one order and one product | Unique order/product pair and a positive quantity |
| `products` | A product can appear on many orders | Unique code, nonnegative price and stock, and a tax rate between 0 and 100 |

The receipt stores monetary values on the order and its lines. A later price or tax change cannot change an old bill. Product names and codes are read through the current related product. They are not historical snapshots.

## Two counters, one stock balance

1. Merge duplicate product IDs and sort them numerically. Check the combined quantity limit.
2. Begin a PostgreSQL transaction. Select the requested products in ID order with `lockForUpdate()`. Every checkout follows the same lock order to reduce deadlocks.
3. Check the locked rows for missing products and shortages. A missing product fails validation. A shortage returns HTTP 409 for the entire cart.
4. Calculate the bill, validate payment and resolve the customer. Create the order and its lines, then decrement stock.
5. Commit before dispatching the email job. An exception in the transaction rolls back the customer, order, lines and stock changes together. The transaction allows up to three attempts for retriable concurrency errors.

For example, if two counters each request two units when only two remain, the second checkout must wait for the first transaction. Once the first commits, the second sees zero and returns 409. A cart does not reserve stock.

## Price, tax and cash

Prices exclude tax. One rupee is 100 paise. Money is stored as fixed-scale decimals and calculated in integer paise with tax rates expressed in basis points. Round tax half up to the nearest paisa once per merged line. Add the rounded taxes to the subtotal.

| Product | Quantity | Unit price | Tax rate | Tax | Line total |
| --- | ---: | ---: | ---: | ---: | ---: |
| Toothpaste | 2 | ₹50.00 | 8% | ₹8.00 | ₹108.00 |
| Milk 1L | 1 | ₹60.00 | 5% | ₹3.00 | ₹63.00 |
| **Total** | | | | **₹11.00** | **₹171.00** |

The subtotal is ₹160.00. Cash of ₹200.00 produces ₹29.00 change. The cashier UI requires payment. The API allows omitted payment and stores null for both payment fields. An underpayment returns 422 before the sale is written.

## Inventory and history

The default low-stock threshold is 10. Set `INVENTORY_LOW_STOCK_THRESHOLD` in the environment and clear cached configuration after a change. Negative settings are clamped to zero. At the default, 9 is low and 10 is not. A zero-stock product also appears in the low-stock count when the threshold is positive.

Catalogue and history endpoints paginate on the server. History loads the customer and line products eagerly and uses a secondary ID sort for equal timestamps. Search results and global stock counts answer different questions, so filtering never changes the card totals.

## Confirmation and failures

`SendOrderConfirmationEmail` carries the order ID and reloads the receipt in the worker. The log mailer simulates delivery. The job allows three tries and a 60-second timeout. A successful enqueue does not establish delivery. Inspect failed jobs with `php artisan queue:failed`.

An enqueue failure leaves the sale intact and returns `confirmation_queued: false`. There is a small gap between database commit and enqueue. A transactional outbox would be appropriate if guaranteed notification were required.
