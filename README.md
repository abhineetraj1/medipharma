# Medipharma - Unified Business Management Platform

## Abstract

Medipharma is a comprehensive, web-based management suite designed to streamline operations for small businesses in the healthcare and service sectors. It integrates three distinct operational modules—Pharmacy Management, Medical Practice Administration, and Restaurant Point-of-Sale—into a single, cohesive platform. Built with portability and simplicity in mind, the system eliminates the need for complex database installations or expensive subscription services, offering a lightweight solution for inventory control, financial tracking, and customer relationship management.

## The Problem

Small business owners, particularly in pharmacy, healthcare, and food services, often face a dilemma when choosing management software. Enterprise Resource Planning (ERP) systems are typically expensive, require significant technical infrastructure (servers, complex databases), and come with steep learning curves. Conversely, manual paper-based record-keeping is prone to errors and lacks analytical insight.

Medipharma bridges this gap by providing a "zero-setup" digital solution. It addresses the specific needs of:

* Pharmacies that struggle with tracking medication expiry dates and predicting stock shortages.

* Doctors who need a quick way to generate digital prescriptions and track patient history without navigating bloated hospital management systems.

* Restaurants that require a fast billing interface and immediate insight into their best-selling menu items.

## Core Algorithms

Beyond standard data storage, the platform utilizes several custom algorithms to provide predictive insights and analytical data to the user.

1. Sales Trajectory Forecasting

The system analyzes transaction history over the past seven to thirty days to establish a daily revenue baseline. It then applies a trend analysis to project estimated revenue for the upcoming week or month. This allows business owners to anticipate cash flow and plan expenditures accordingly.

2. Inventory Burn Rate & Stock-Out Prediction

Instead of simple static "low stock" alerts, the Pharmacy module calculates the "burn rate" (average daily consumption) of every item based on recent invoice data. It uses this rate to mathematically predict the exact date an item will go out of stock. This is critical for maintaining inventory of vital medicines.

3. Clinical Trend Detection

The Doctor module aggregates symptom data from patient visits over a rolling 30-day period. It ranks these symptoms by frequency to identify potential viral outbreaks or common health issues trending within the patient demographic, aiding the doctor in diagnosis and community health awareness.

4. Popularity Indexing

The Restaurant and Pharmacy modules automatically analyze line-item sales data to rank products. This algorithm sorts items into "Top Performing" and "Underperforming" categories, giving owners immediate visibility into what is selling well and what "dead stock" needs to be cleared.

## Features

### General Platform Features

* Zero-Database Architecture: Uses a portable JSON-based data structure, ensuring data is easy to back up, move, and secure without SQL servers.

* Responsive Interface: Fully functional on desktops, tablets, and mobile devices.

* Privacy Focused: All data resides locally or on the user's specific host, ensuring complete ownership of business records.

### Module: Pharmacy Manager

* Inventory Control: Detailed tracking of purchase costs, sale prices, stock quantities, and batch expiry dates.

* Smart Invoicing: Generates professional invoices with automated calculations for taxes (GST) and discounts.

* Customer Profiling: Tracks purchase history by customer phone number, allowing pharmacists to monitor chronic medication adherence.

* Expiry Alerts: Automated visual warnings for medicines approaching their expiration date.

* Financial Reporting: Exportable CSV reports for Inventory, Sales, and Financial Expenses.

### Module: Doctor Portal

* Digital Prescriptions: Create comprehensive prescriptions including diagnosis, medication dosage, timing instructions, and additional services.

* Patient Database: Auto-saves patient demographics (Age, Gender, Weight) for quick retrieval during follow-up visits.

* Revenue Dashboard: Visual tracking of income generated from consultations and services over the last 30 days.

* Public Sharing: Generates unique, shareable links for prescriptions and invoices, allowing patients to view their records remotely.

* Service Billing: Flexible billing for consultations and medical procedures with tax and discount management.

### Module: Restaurant

* Menu Management: Real-time toggling of item availability and price updates.

* Quick-Bill Interface: Designed for speed, allowing cashiers to build orders rapidly during peak hours.

* Sales Analytics: Automatic categorization of menu items into best-sellers and least popular items.

* Taxation & Discounts: On-the-fly toggles for applying GST and promotional discounts to individual bills.

* Transaction History: Searchable invoice history with options to edit or delete records if errors occur.

## Technical Note

This project is built using standard PHP for server-side logic and vanilla JavaScript/CSS for the frontend, ensuring maximum compatibility with all hosting environments. Data integrity is maintained through file locking mechanisms during write operations.

## Developer
* [Abhineet Raj](https://github.com/abhineetraj1)