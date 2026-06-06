# Simple Inventory Control Application

## Project Overview
A simple, mobile-first inventory management system built to handle suppliers, products, Goods Received Notes (GRN), invoicing, and stock tracking. The application is designed to be fully responsive, prioritizing a mobile-app-like experience for on-the-go usage while remaining fully functional on desktop and tablet screens.

## Tech Stack
* **Backend:** Laravel (PHP)
* **Database:** MySQL
* **Frontend:** Laravel Blade + Alpine.js + Tailwind CSS (TALL stack lite) OR Vue/React (Inertia.js) 
* **Styling:** Tailwind CSS (crucial for the mobile-first responsive design)

---

## 1. Database Schema & Models

### `suppliers`
* `id` (Primary Key)
* `name` (String)
* `contact_number` (String)
* `description` (Text, Nullable)
* `timestamps`

### `products`
* `id` (Primary Key)
* `name` (String)
* `category` (String)
* `description` (Text, Nullable)
* `timestamps`

### `grns` (Goods Received Notes)
* `id` (Primary Key)
* `grn_number` (String, Unique) - *Auto-generated 4-digit format (e.g., 0001)*
* `supplier_id` (Foreign Key -> suppliers.id)
* `grn_date` (Date)
* `timestamps`

### `grn_items`
* `id` (Primary Key)
* `grn_id` (Foreign Key -> grns.id)
* `product_id` (Foreign Key -> products.id)
* `cost_price` (Decimal, 8,2)
* `selling_price` (Decimal, 8,2)
* `quantity` (Integer)
* `timestamps`

### `invoices`
* `id` (Primary Key)
* `invoice_number` (String, Unique)
* `invoice_date` (Date)
* `customer_name` (String, Nullable)
* `description` (Text, Nullable)
* `timestamps`

### `invoice_items`
* `id` (Primary Key)
* `invoice_id` (Foreign Key -> invoices.id)
* `product_id` (Foreign Key -> products.id)
* `selling_price` (Decimal, 8,2)
* `quantity` (Integer)
* `timestamps`

### `stock_transactions`
* `id` (Primary Key)
* `product_id` (Foreign Key -> products.id)
* `reference_type` (String) - *e.g., 'App\Models\Grn' or 'App\Models\Invoice'*
* `reference_id` (Unsigned Big Integer) - *ID of the GRN or Invoice*
* `type` (Enum: 'in', 'out')
* `cost_price` (Decimal, 8,2, Nullable)
* `selling_price` (Decimal, 8,2)
* `quantity` (Integer)
* `timestamps`

---

## 2. Core Business Logic Requirements

### GRN Processing
1.  **Reference Generation:** Upon creation, query the latest GRN, extract the number, increment by 1, and format with `str_pad($number, 4, '0', STR_PAD_LEFT)` to ensure the 4-digit format (e.g., 0042).
2.  **Database Transaction:** The creation of the `grn`, `grn_items`, and the resulting `stock_transactions` MUST be wrapped in a `DB::transaction()` to ensure data integrity.
3.  **Stock Impact:** For every item added to a GRN, a corresponding record is inserted into `stock_transactions` with `type = 'in'`.

### Invoice Processing
1.  **Database Transaction:** Similar to GRN, the creation of `invoices`, `invoice_items`, and `stock_transactions` must use a database transaction.
2.  **Stock Impact:** For every item added to an invoice, a corresponding record is inserted into `stock_transactions` with `type = 'out'`. 
3.  **Validation:** Ensure sufficient stock exists (by summing transaction 'ins' and subtracting 'outs' for a specific `product_id`) before allowing an invoice item to be saved.

---

## 3. UI / UX Guidelines (Mobile-First)

Because the primary use case is mobile, standard wide data tables will not work well. 

* **Layout:** * Use a bottom navigation bar for mobile screens (Home, Products, GRN, Invoices, Suppliers).
    * Transition to a side sidebar layout for desktop/laptop screens using Tailwind's `md:` or `lg:` breakpoints.
* **Lists / Index Pages:** * Instead of standard HTML `<table>`, use **Card-based layouts** for listings. E.g., a product card showing Name as the title, Category as a badge, and current stock level.
* **Forms:**
    * Inputs should be full-width on mobile with large, easy-to-tap touch targets.
    * For Master-Detail forms (GRN and Invoices), use a modal or a dynamic list to add multiple items seamlessly without leaving the page.
* **Typography & Spacing:** Use generous padding (e.g., `p-4` or `p-5` in Tailwind) to ensure buttons and links are easy to tap with a thumb.

---

## 4. Development Milestones

### Phase 1: Inventory & Stock In *(Current)*
1.  **Foundation.** Setup Laravel, configure MySQL database, and create all Migrations, Models, and Relationships.
2.  **Supplier Management.** Implement full CRUD for Suppliers (create, view, edit, delete).
3.  **Product Management.** Implement full CRUD for Products (create, view, edit, delete).
4.  **GRN (Goods Received Notes).** Implement GRN creation with dynamic item rows and stock transaction auto-generation (`type = 'in'`).
5.  **Stock Dashboard.** Create a dashboard/home page to view current stock levels (calculated dynamically from the `stock_transactions` table).

### Phase 2: Invoicing & Stock Out *(Deferred — Do Not Develop Yet)*
1.  **Invoice Creation.** Implement Invoice creation with dynamic item rows, stock validation, and transaction auto-generation (`type = 'out'`).
2.  **Invoice Listing & Details.** View and manage created invoices.
3.  **Enhanced Reporting.** Extend the dashboard with sales and profit reports.