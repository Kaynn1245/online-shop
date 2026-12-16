# X-Mas Tech Store (PHP + MySQL)

A complete technology e-commerce website built with plain HTML, CSS, JavaScript, PHP (MySQLi) and MySQL.
No frameworks. Every file has comments, so it is easy to read and edit.

**Logins (from `database.sql`)**

| Role     | Email               | Password      |
|----------|---------------------|---------------|
| Admin    | admin@X-Mas.test     | admin123      |
| Customer | customer@X-Mas.test  | customer123   |

Change the admin password after your first login (see "Change the admin password" below).

---

## 1. Install on WAMP (Windows)

1. **Extract the ZIP.** You get a folder called `tech-store`.
2. **Copy the folder to** `C:\wamp64\www\` so you have `C:\wamp64\www\tech-store\index.php`.
3. **Start WAMP** and wait until the tray icon is **green**.
4. **Import the database**
   1. Open <http://localhost/phpmyadmin> (user `root`, password empty).
   2. Click the **Import** tab, choose `database.sql` from the project folder, then click **Import** at the bottom.
   3. A database called `tech_store` appears with all tables and sample data.
   (The file creates the database for you, so you do not need to create it first.)
5. **Check the database connection.** Open `config/db.php`. WAMP defaults already work:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   define('DB_NAME', 'tech_store');
   ```
   Only change these if you set a MySQL password or use another database name.
6. **Open the website:** <http://localhost/tech-store/>

Open the folder in VS Code with **File > Open Folder** and choose `tech-store`.

### If links, CSS or images look broken
The site detects its own folder automatically. If your folder has another name or location, open
`config/db.php` and set `$BASE_URL_MANUAL = '/tech-store';` (use your folder's URL path).

---

## 2. Log in as admin

1. Go to <http://localhost/tech-store/login.php>.
2. Log in with `admin@X-Mas.test` / `admin123`.
3. You land on the **Admin Dashboard** (`/admin/`). It shows Total Products, Customers, Orders and Sales.

The admin navbar shows **Admin Dashboard, Logout, Register**. Register lets the admin create customer accounts.
Normal customers only see **Logout**, and visiting `/admin/` as a customer sends them to the login page.

---

## 3. Add products and paste image URLs

1. Admin Dashboard > **Products** > **Add product**.
2. Fill in name, category, type, price, stock, description and specifications.
3. **Paste an image link into "Image URL"**, for example `https://example.com/iphone16.jpg`.
   A live preview appears under the field. Click **Save product**.
4. The website shows that image straight away. No upload and no PHP editing.
   To change an image later: **Products > Edit**, paste a new URL, save.

If an URL is empty or broken, a grey placeholder picture is shown instead.

**Specifications:** one per line as `Label: value` (for example `Chip: A18 Pro`). They appear as a table on the product page.
This is how you manage specs for Android, Windows and Mac products.

---

## 4. Manage iPhone storage capacities, prices and stock

Storage options belong **only to iPhones** (iOS category, Phone type). Android, Windows and Mac products never show them.

**Make a new iPhone with storage options**
1. **Products > Add product**: choose category **iOS Products**, type **Phone**, and tick
   *"This is an iPhone with storage options"*.
2. Save. The site creates the five standard options (128GB, 256GB, 512GB, 1TB, 2TB) and opens the storage page.
3. Set the **price** and **stock** for each option and click **Save** on each row.

**Edit existing iPhones:** **Products**, then click **Manage storage** next to an iPhone.
On that page you can change a capacity, its price and its stock, **delete** an option, or **add** an option that is missing.

How it behaves for customers:
- Storage buttons appear on the product card and the product page, with the selected one highlighted.
- Choosing a storage updates the price and stock message instantly.
- The cart and checkout show the chosen storage (for example "Storage: 256GB") and its price.
- Stock is tracked per storage option and reduced when an order is placed. Cancelling an order in the admin puts the stock back.

The price on the product row (`products.price`) is only a base price for iPhones; the real prices are in `product_variants`.

---

## 5. Other admin tools

| Page        | What you can do                                                         |
|-------------|--------------------------------------------------------------------------|
| Categories  | Add, rename and delete categories (a category with products can't be deleted) |
| Orders      | See orders, view items, change status (Pending, Processing, Shipped, Delivered, Cancelled) |
| Customers   | See customers with order counts and total spent, delete a customer       |
| Messages    | Read messages sent from the Contact page                                 |

**Discounts:** set "Discount (%)" on a product. Cards show the old price, the new price and a badge.
**Home page sections:** tick *Show in Featured products* or *Show in Best sellers* in the product form.

---

## 6. Change the admin password

1. Create a new hash: make a file `hash.php` in the project folder containing
   `<?php echo password_hash('YourNewPassword', PASSWORD_DEFAULT);` and open it in the browser.
2. Copy the long text it prints, delete `hash.php`.
3. In phpMyAdmin open table `users`, edit the admin row and paste the text into the `password` column.

---

## 7. Project structure

```
tech-store/
├── index.php            Home page (hero carousel, featured, new arrivals slider, offers...)
├── products.php         iOS / Android / Windows / Mac sections, search and price sort
├── product_details.php  Product page with specs and iPhone storage selection
├── cart.php             Shopping cart (session based)
├── cart_action.php      Add / change / remove cart items
├── checkout.php         Checkout (cash on delivery) + order_success.php
├── login.php  register.php  logout.php
├── about.php  contact.php  newsletter.php
├── admin/               Dashboard, products, product_form, variants, categories, orders, customers, messages
├── config/db.php        Database connection
├── includes/            header.php, footer.php, functions.php (shared helpers)
├── assets/css, js, images
└── database.sql         Tables + sample data (import in phpMyAdmin)
```

Security notes: passwords use `password_hash()` / `password_verify()`, every query uses prepared statements,
output is escaped, forms use CSRF tokens, admin pages check the admin role, and logout destroys the session.

## 8. Troubleshooting

- **"Database connection failed":** WAMP is not green, `database.sql` was not imported, or the values in `config/db.php` are wrong.
- **Blank page / PHP error:** use PHP 7.4 or newer (WAMP default is fine). MySQLi with mysqlnd is needed (included in WAMP).
- **Product images don't show:** open the image URL in a browser tab. Some sites block hotlinking; use a direct image link.
- **Sample images look empty:** sample products use Unsplash links, which need internet access. Replace any of them from the admin.
