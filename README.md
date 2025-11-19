# Medipharma
The MediPharma Integrated Healthcare Platform is a lightweight, digital-first solution built in **PHP** for small, independent owner-operator businesses, providing a single user account access to two highly functional, sandboxed systems.

| Module | Primary Business Use | Target User |
| :--- | :--- | :--- |
| **MediCare (Doctor Module)** | **Patient Care and Prescription Management:** Streamlines consultation-to-prescription workflow, enhances patient history tracking, and facilitates secure communication. | Doctor / Clinic Owner |
| **Pharma+ (Pharmacy Module)** | **Inventory Control and Profit Optimization:** Provides comprehensive stock management, accurate Point-of-Sale (POS) tracking, and business intelligence to prevent stock-outs and identify profitable items. | Pharmacist / Store Owner |

---

## 2. MediCare (Doctor Module) Features and Workflows

This module is designed to manage clinic operations, focusing on efficient patient consultation and record keeping.

### Core Workflow: Invoice/Prescription Creation

* **Complex Dynamic Form:** Uses a dynamic, JavaScript-driven form within a modal to capture all consultation details. Users can add/remove multiple entries for **symptoms**, **medicines** (name, quantity, timing), and **services** (name, price) within a single invoice.
* **Unique Business Rule:** The system enforces a specific financial logic: all prescribed **medicines are priced at $0$** in the final invoice calculation. The grand total is derived solely from the cost of services, plus any applicable tax or discount.
* **Patient Database:** The act of creating an invoice implicitly builds and updates the patient database (`patients.json`). Patient records are identified by their **phone number** (acting as a primary key).

### Patient Management and Communication

* **Patient History View:** A dedicated modal allows the doctor to look up a patient (via phone number) and immediately see a consolidated view of **all past visits and prescriptions** for that individual.
* **Public Sharing:** The doctor can generate a **secure, read-only public URL** for any invoice. This link can be easily shared with the patient, allowing them to view their prescription and diagnosis without needing to log in.

### Insights and Business Intelligence

* **Insights Dashboard:** Provides crucial clinic analytics, including 7-day revenue tracking and analysis of **top-reported symptoms**.
* **Critical Patient List:** Features an algorithm that identifies and flags patients based on the presence of specific keywords (e.g., "chest pain") in the symptoms field, aiding in proactive care management.

---

## 3. Pharma+ (Pharmacy Module) Features and Workflows

This module provides a full suite of tools for managing a retail pharmacy, designed to improve profitability and stock health.

### Core Workflow: Point-of-Sale (POS) Transaction

* **Stock Check Pre-Commit:** When a customer submits a sale (`action add_invoice`), the system first iterates through the ordered items and checks the `inventory.json` file. It **verifies that stock\_quantity $\ge$ requested\_quantity** for every single item before proceeding.
* **Automatic Stock Control:** If the stock check is passed, the system automatically **deducts the sold quantity** from the corresponding items in `inventory.json`.
* **Profit Tracking Algorithm:** The system calculates and stores the **exact profit** for every sale. It compares the items' `price_per_unit` (sale price) against their original `purchase_cost` to calculate the difference.
* **Customer History Update:** The transaction updates the customer's record (`customers.json`), tracking their `total_spent` and `order_count`.

### Inventory and Financial Management

* **Inventory Management:** Full CRUD (Create, Read, Update, Delete) functionality for all stock, tracking cost, sale price, and expiry date.
* **Stock-Out Prediction:** A predictive algorithm runs continuously. It calculates an **average daily usage** for each item (based on 30 days of sales) and then calculates **days\_until\_empty** (current stock $\div$ average daily usage). Items with less than 14 days of stock are flagged as "at risk."
* **Sales Forecasting:** Uses a simple linear trend extrapolation over the last 7 days of sales to provide a **sales prediction** for the next 7-day period.
* **Expense Tracking:** A dedicated simple ledger (`expenses.json`) for recording all miscellaneous business expenses.
* **Data Export:** Allows the user to export inventory, sales, and financial (expense) data to **CSV files** for external analysis or accounting.

### Customer Loyalty and Analytics

* **Customer Management:** Lists all customers, sortable by **Purchasing Power** (based on `total_spent` and `order_count`).
* **Dashboard Visuals:** Includes a rich dashboard with stats cards, alerts for low-stock and expiring items, and a Chart.js **7-day sales graph**.