# Book Store

A single-vendor online bookstore built with **Laravel 12**. The storefront is in Arabic and the admin panel is in English.

This repository is also a **refactoring case study**: I took a project that worked but where the controllers did everything, and reorganized it step by step following clean code principles. The original version is kept under the git tag `before-refactor`, and every step was merged through its own pull request, so the history shows what changed and why.

![Home page](docs/screenshots/home.png)
![Book page and cart](docs/screenshots/book-cart.png)
![Kashier checkout](docs/screenshots/checkout-kashier.png)
![Admin panel](docs/screenshots/admin-panel.png)

## Features

**Storefront**
- Browse books by category (with sub-categories), a slider with the latest books, a timer for current discounts, and best sellers
- Live search (Livewire)
- Guest cart (kept in the session) that is merged into the account after login or sign-up; logged-in users have their cart stored in the database
- Wishlist
- Checkout with **cash on delivery** or **card** (Kashier, test mode)
- "My orders" page, and cancelling an order while it is still pending
- Welcome email after sign-up, sent in the background through a queue

**Admin panel**
- Dashboard with the users (activate / deactivate) and a low-stock alert
- Manage books (with images), categories, discounts, users and orders (change the order status)

**Stack:** Laravel 12, PHP 8.2, MySQL, Livewire, Laravel Breeze (authentication), Laravel Sanctum (API tokens), Kashier payment gateway, database queue.

## How the code is organized now

| Layer | What it does | Examples |
|---|---|---|
| Controllers | Receive the request, call a service, return the response | `CartController`, `CheckoutController`, `PaymentController` |
| Form Requests | Validate the data | `AddToCartRequest`, `CheckoutRequest`, `Admin/ProductRequest` |
| Services | Business rules | `CartService`, `OrderService`, `ImageStorage`, `Payment/KashierGateway` |
| Policies | Who is allowed to do what | `OrderPolicy` (view and cancel an order) |
| Enums | Fixed lists of values | `UserType`, `OrderStatus`, `PaymentMethod`, `PaymentStatus` |
| Listeners | Reactions to events | `MergeGuestCart` (on login), `SendWelcomeMail` (on registration) |
| View composer | Data needed by the navbar | `NavComposer` |
| Lang files | Messages and labels | `lang/ar/cart.php`, `lang/ar/orders.php` |

## Before and after

Fewer lines in a controller does not mean less code overall: the logic moved into services. The point is that each class now has one job.

| File | Lines before | Lines now |
|---|---|---|
| `CartController` | 173 | 60 |
| `CheckoutController` | 180 | 112 |
| `PaymentController` | 119 | 97 |
| `AppServiceProvider` | 93 | 39 |
| `Admin/ProductController` | 144 | 118 |
| `Admin/UserController` | 142 | 143 |
| `Admin/OrderController` | 53 | 46 |

Line counts include comments and blank lines. `Admin/UserController` is one line longer than before because it gained behavior that did not exist (delete guards and protection of the admin's own account).

Overall: **56 files changed, 1,615 lines added and 1,039 removed** (`git diff --stat before-refactor master`). The project has more code than before, mostly in the new services, requests, policies and enums.

### What was wrong and how it was fixed

| Problem | Fix |
|---|---|
| Cart logic was written twice (guest and logged-in user) in four controller methods | `CartService` |
| The code that merges the guest cart was copied in the login and the registration controllers | One `MergeGuestCart` listener |
| The cart was loaded for every single view (`View::composer('*')`) | `NavComposer`, only for the navbar |
| Roles, statuses and payment methods were plain strings, and Arabic labels lived inside the models | Enums and lang files |
| Creating an order was written twice (cash and card) | `OrderService::placeOrder`, one database transaction |
| Stock was checked and then reduced without a lock, so two customers could buy the last copy | Row locks (`lockForUpdate`) in a fixed order |
| The card callback trusted `?paymentStatus=SUCCESS` from the URL, so anyone could create a paid order by typing the URL | `KashierGateway` verifies Kashier's signature, the order id and the amount |
| Stock logic was copied in the customer cancel and the admin status change | `OrderService::changeStatus` |
| Ownership checks were written by hand in several controllers | `OrderPolicy` |
| The best-selling scope had a quoted variable (`'$minSold'`), so any book with one sale qualified, and cancelled orders were counted | Fixed |
| Creating a user did not check the type of the uploaded picture (the validation rules were split wrongly) | Fixed |
| Foreign keys use `ON DELETE CASCADE`, so deleting a category, a book or a user from the admin panel could erase sales history | Delete guards with clear messages |
| Image upload and delete code was repeated | `ImageStorage` |
| Validation lived in the controllers and was not the same for create and edit | Form Requests |

### Decisions and trade-offs

- **Stock is checked twice on purpose.** An early check runs before the customer is sent to the payment page, so nobody pays for a book that is already gone. The check with a lock runs when the order is saved, and it protects against two customers buying the last copy.
- **Delete protection is in the application code, not in the database.** The stronger solution is `RESTRICT` foreign keys plus soft deletes for books. I listed it as future work instead of adding migrations to a project with existing data.
- **`PaymentStatus` has only two values** (`pending` and `paid`) because a failed payment never creates an order, so there is nothing to store.
- **Kashier's own status word is not saved.** The app saves its own values, so changing the payment gateway later does not change the database.
- **The admin panel UI and controller messages are in English**, while validation messages are in Arabic due to the `ar` locale.

## Getting started

Requirements: PHP 8.2+, Composer, MySQL.

```bash
git clone https://github.com/NourhanCoder/E-Commerce.git
cd E-Commerce
composer install
cp .env.example .env
php artisan key:generate
```

Set the database in `.env`, then:

```bash
php artisan migrate
php artisan serve
```

```bash
php artisan storage:link
npm install
npm run build
```

The welcome email is sent through the queue, so keep a worker running in a second terminal:

```bash
php artisan queue:work
```

### Environment variables

- Database: `DB_*`
- Mail: `MAIL_*` (I used Mailtrap)
- Queue: `QUEUE_CONNECTION=database`
- Kashier (test mode): `KASHIER_MERCHANT_ID`, `KASHIER_API_KEY`, `KASHIER_MODE` (defaults to `test`)

### Create an admin account

```bash
php artisan tinker
```

```php
App\Models\User::create([
    'name' => 'Admin',
    'email' => 'admin@example.com',
    'password' => 'change-this-password',
    'type' => 'admin',
    'active' => true,
]);
```

The password is hashed by the model.

### Test payments

Card payments run in Kashier's test mode. In Kashier's form, the **"use test data"** button fills a test card. Then choose `(Y) Authentication/Account Verification Successful` in the 3-D Secure simulator.

## Upgrading an existing database

Older rows stored Kashier's own status word (`SUCCESS`). If your database has payments created before the `PaymentStatus` change, run this once:

```sql
UPDATE payments SET status = 'paid' WHERE status IN ('SUCCESS', 'success');
```

## Known limitations

- **The API controllers are not part of this refactoring.** They still contain the old duplicated code, they do not verify the payment signature and they are not compatible with `PaymentStatus`. Do not expose them as they are.
- If a book runs out while the customer is paying by card, the order is rejected after the payment and the customer is told to contact support. A complete fix needs stock reservation or automatic refunds.
- Delete protection exists only in the application code (see the decisions above).
- There are no automated tests yet. Every change was checked by hand.
- Sending the welcome email was not verified from my development network, which blocks the Mailtrap port. The email is queued and the worker is the part that reaches the mail server.
- The admin panel UI and controller messages are in English, while validation messages are in Arabic due to the `ar` locale.

## Roadmap

- Refactor the API to use the same services
- Tests for `CartService` and `OrderService`
- `RESTRICT` foreign keys and soft deletes for books
- Reserve stock while the customer is paying by card
