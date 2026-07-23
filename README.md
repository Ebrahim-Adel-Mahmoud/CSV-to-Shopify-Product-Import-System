# Laravel CSV to Shopify Product Import System

A production-oriented Laravel 12 application that allows users to upload CSV files containing product data, process imports asynchronously using Laravel Queues and Batches, synchronize products with Shopify through the GraphQL Admin API, and monitor import progress and results through a dedicated dashboard.

The application is designed with scalability, reliability, testability, and clean separation of responsibilities in mind.

---

## Features

### CSV Upload

* Upload CSV files through a responsive Blade interface.
* Server-side validation using Laravel Form Requests.
* Client-side validation for file type and maximum file size.
* Secure local file storage.
* Duplicate upload protection.
* Asynchronous processing through Laravel Queues.

### Asynchronous CSV Processing

* Laravel Queue-based background processing.
* Laravel Bus Batches for large CSV imports.
* CSV files are processed in configurable chunks.
* Default chunk size: `500` products.
* Import progress tracking.
* Batch-level status tracking.
* Graceful handling of failed rows.

### Shopify GraphQL Integration

* Shopify Admin GraphQL API integration.
* Product creation.
* Product updates.
* Existing Shopify product detection by handle.
* Local and Shopify product synchronization.
* Duplicate product prevention.
* Shopify GraphQL `userErrors` handling.
* API-level error handling.
* Retryable and permanent error classification.

### Import Tracking

Each uploaded CSV is tracked through the following statuses:

* `pending`
* `processing`
* `completed`
* `completed_with_errors`
* `failed`

Each product import record is tracked through:

* `pending`
* `processing`
* `successful`
* `failed`

### Error Handling and Logging

* Import-level error tracking.
* Row-level error tracking.
* Shopify API error logging.
* Exception class tracking.
* Structured JSON context.
* Retryable API failures.
* Permanent API failures.
* Failed queue job handling.

### Dashboard

The application provides a dashboard for monitoring:

* Uploaded CSV files.
* Total products.
* Processed products.
* Successful products.
* Failed products.
* Import status.
* Import start and completion times.
* Individual product import results.
* Validation errors.
* Shopify API errors.

### Testing

The application includes automated tests covering:

* CSV upload validation.
* File type validation.
* File size validation.
* CSV row validation.
* Import record creation.
* Failed row handling.
* Error logging.
* Queue job behavior.
* Cancelled batch handling.
* Shopify GraphQL requests.
* Shopify product creation.
* Shopify product updates.
* Existing Shopify product synchronization.
* Duplicate prevention.
* Retryable Shopify API errors.
* Permanent Shopify API errors.

Shopify API calls are tested using Laravel HTTP fakes and do not require a real Shopify API request during automated tests.

---

# Architecture

The application follows a service-oriented architecture with clear separation between HTTP, business logic, asynchronous processing, data transfer, and Shopify integration.

```text
app/
├── DTOs/
│   └── ProductData.php
│
├── Enums/
│   ├── ImportStatus.php
│   └── UploadStatus.php
│
├── Exceptions/
│   └── ShopifyApiException.php
│
├── Http/
│   ├── Controllers/
│   │   └── UploadController.php
│   │
│   └── Requests/
│       └── StoreUploadRequest.php
│
├── Jobs/
│   ├── ProcessCsvImportJob.php
│   ├── ProcessCsvChunkJob.php
│   └── ProcessProductImportJob.php
│
├── Models/
│   ├── Upload.php
│   ├── Product.php
│   ├── ImportRecord.php
│   └── ErrorLog.php
│
├── Services/
│   ├── Csv/
│   │   ├── CsvImportService.php
│   │   ├── CsvReader.php
│   │   └── CsvValidator.php
│   │
│   └── Shopify/
│       ├── ShopifyGraphQLClient.php
│       ├── ShopifyProductMapper.php
│       └── ShopifyProductService.php
│
└── Providers/
```

---

# Import Workflow

The import workflow is designed to keep the HTTP request lightweight and move expensive processing to the queue system.

```text
User uploads CSV
        │
        ▼
StoreUploadRequest
        │
        ▼
UploadController
        │
        ▼
Store CSV file
        │
        ▼
Create Upload record
        │
        ▼
Dispatch ProcessCsvImportJob
        │
        ▼
CsvImportService
        │
        ├── Read CSV headers
        ├── Validate CSV structure
        └── Split rows into chunks
                │
                ▼
          Laravel Bus Batch
                │
                ├── ProcessCsvChunkJob
                │       │
                │       ├── Validate row
                │       ├── Create ImportRecord
                │       └── Dispatch Product Import Jobs
                │
                ▼
        ProcessProductImportJob
                │
                ▼
       ShopifyProductService
                │
                ▼
      Shopify GraphQL Client
                │
                ├── Find existing product
                │
                ├── Create product
                │
                └── Update product
                │
                ▼
        Update ImportRecord
                │
                ▼
       Finalize Import Batch
                │
                ▼
       Update Upload Status
```

---

# Database Design

The application uses four main tables.

## uploads

Stores information about each uploaded CSV file.

Main fields include:

* File name.
* File path.
* Total product count.
* Processed product count.
* Successful product count.
* Failed product count.
* Import status.
* Processing timestamps.
* Batch ID.

---

## products

Stores locally synchronized Shopify products.

Main fields include:

* Shopify product ID.
* Product handle.
* Product title.
* Body HTML.
* Vendor.
* Product type.
* Tags.
* Published status.

The product handle is used as a unique business identifier to help prevent duplicate products.

---

## import_records

Tracks the processing status of every product row within an upload.

Relationships:

```text
Upload
  │
  └── hasMany ImportRecords

ImportRecord
  │
  ├── belongsTo Upload
  │
  └── belongsTo Product
```

Each record stores:

* CSV row number.
* Processing status.
* Imported local product.
* Error message.

---

## error_logs

Stores structured errors generated during the import process.

Each error can be associated with:

* Upload.
* Import record.
* Exception class.
* Error level.
* Error message.
* Additional JSON context.

This allows errors to be inspected without relying exclusively on application logs.

---

# Shopify Integration

The application uses the Shopify Admin GraphQL API instead of REST.

The Shopify integration is separated into three responsibilities.

### ShopifyGraphQLClient

Responsible for:

* Sending GraphQL requests.
* Authentication.
* HTTP communication.
* Shopify response handling.
* Rate limit detection.
* Server error detection.
* Connection error handling.
* GraphQL error handling.

### ShopifyProductMapper

Responsible for mapping the internal `ProductData` DTO to Shopify GraphQL product input.

### ShopifyProductService

Responsible for product business logic:

1. Search for an existing local product by handle.
2. If a local product is already synchronized, update Shopify.
3. If no local product exists, search Shopify by handle.
4. If the product exists on Shopify, synchronize it locally and update it.
5. If no product exists, create a new Shopify product.
6. Persist the Shopify product ID locally.

This approach prevents duplicate Shopify products and keeps the local database synchronized with Shopify.

---

# Error Handling Strategy

Shopify API exceptions are classified into two categories.

## Retryable Errors

Examples:

* HTTP `429` Rate Limit.
* HTTP `5xx` Shopify server errors.
* Connection failures.

These exceptions are re-thrown from the product import job so Laravel's queue system can retry them.

The job uses multiple attempts with exponential-style backoff intervals.

```text
Attempt 1
    │
    └── Retryable error
            │
            ▼
        Wait 10 sec

Attempt 2
    │
    └── Retryable error
            │
            ▼
        Wait 30 sec

Attempt 3
    │
    └── Retryable error
            │
            ▼
        Job marked as failed
```

## Permanent Errors

Examples:

* HTTP `422`.
* Shopify GraphQL `userErrors`.
* Invalid product data.

These errors are not retried.

Instead:

```text
ImportRecord
    ↓
FAILED

ErrorLog
    ↓
Created
```

This prevents wasting queue attempts on errors that cannot succeed without changing the input.

---

# Requirements

Before installing the project, make sure you have:

* PHP `8.3+`
* Composer
* Laravel `12`
* MySQL `8+` or compatible database
* Node.js `20+`
* NPM
* Shopify Partner or Development Store
* Shopify Admin API access token

---

# Installation

Clone the repository:

```bash
git clone https://github.com/Ebrahim-Adel-Mahmoud/CSV-to-Shopify-Product-Import-System.git

cd shopify-csv-importer
```

Install PHP dependencies:

```bash
composer install
```

Install frontend dependencies:

```bash
npm install
```

Create the environment file:

```bash
cp .env.example .env
```

Generate the application key:

```bash
php artisan key:generate
```

---

# Environment Configuration

Configure your database in `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=shopify_csv_importer
DB_USERNAME=root
DB_PASSWORD=
```

Configure Shopify:

```env
SHOPIFY_STORE_DOMAIN=your-store.myshopify.com
SHOPIFY_API_VERSION=2026-04
SHOPIFY_ACCESS_TOKEN=your-shopify-admin-api-access-token
```

The Shopify credentials should never be committed to Git.

Make sure `.env` is included in `.gitignore`.

---

# Configuration

The Shopify configuration is stored in:

```text
config/services.php
```

Example:

```php
'shopify' => [
    'store_domain' =>
        env('SHOPIFY_STORE_DOMAIN'),

    'api_version' =>
        env('SHOPIFY_API_VERSION'),

    'access_token' =>
        env('SHOPIFY_ACCESS_TOKEN'),
],
```

---

# Database Setup

Run migrations:

```bash
php artisan migrate
```

If you want to reset the database during development:

```bash
php artisan migrate:fresh
```

---

# Queue Configuration

The import process is asynchronous and requires a queue worker.

For local development, configure the database queue:

```env
QUEUE_CONNECTION=database
```

Create the queue tables if required:

```bash
php artisan queue:table
```

Then run:

```bash
php artisan migrate
```

Start the queue worker:

```bash
php artisan queue:work
```

The application uses Laravel Jobs and Bus Batches to process CSV imports in the background.

---

# Running the Application

Start the Laravel development server:

```bash
php artisan serve
```

In another terminal, start the queue worker:

```bash
php artisan queue:work
```

For frontend assets:

```bash
npm run dev
```

Open the application in your browser:

```text
http://127.0.0.1:8000
```

---

# Running Tests

Run the complete test suite:

```bash
php artisan test
```

Run tests with PHPUnit:

```bash
vendor/bin/phpunit
```

Run a specific test suite:

```bash
php artisan test tests/Unit/Services/Shopify
```

Run the upload feature tests:

```bash
php artisan test tests/Feature/UploadCsvTest.php
```

The Shopify tests use HTTP fakes and mocked services, so they do not require a live Shopify API connection.

---

# Testing Strategy

The project uses multiple testing layers.

## Feature Tests

Feature tests cover:

* CSV upload.
* File validation.
* File size restrictions.
* Invalid file types.
* Upload workflow.

## Unit Tests

Unit tests cover:

* Shopify GraphQL client.
* Shopify product creation.
* Shopify product updates.
* Existing Shopify product synchronization.
* Duplicate prevention.
* Retryable Shopify errors.
* Permanent Shopify errors.
* CSV row validation.
* Chunk processing.
* Failed imports.
* Error logging.
* Queue job behavior.

---

# Assumptions and Design Decisions

### CSV Format

The application expects CSV files containing product information such as:

```text
Handle
Title
Body (HTML)
Vendor
Type
Tags
Published
```

The CSV parser preserves the original CSV row number to make error tracking and debugging easier.

### Product Uniqueness

The product `handle` is treated as the business-level unique identifier.

This allows the application to:

* Detect existing local products.
* Detect products already existing on Shopify.
* Prevent duplicate local records.
* Update existing Shopify products.

### Asynchronous Processing

CSV imports are processed asynchronously to avoid long-running HTTP requests and improve scalability.

Large CSV files are divided into chunks before processing.

The default chunk size is:

```text
500 rows
```

This value can be adjusted according to infrastructure and workload requirements.

### Error Handling

A failed product should not stop the entire CSV import.

Individual product failures are recorded in `import_records` and `error_logs`, while other valid products continue processing.

### Shopify API Failures

Temporary Shopify failures are retried automatically.

Permanent validation failures are recorded immediately without retrying.

---

# Security Considerations

* Shopify credentials are stored in environment variables.
* Sensitive credentials are never hardcoded.
* Uploaded files are validated before processing.
* Server-side validation is enforced.
* CSV files are stored outside the public directory.
* Shopify API communication uses HTTPS.
* Database records use foreign key constraints.
* Failed imports are logged without exposing credentials.

---

# Scalability Considerations

The application is designed to support larger CSV files by:

* Using queue workers.
* Processing records asynchronously.
* Splitting CSV data into chunks.
* Using Laravel Bus Batches.
* Processing individual products independently.
* Retrying temporary Shopify API failures.
* Avoiding duplicate Shopify products.
* Tracking individual row-level progress.

For production environments, the queue can be moved from the database driver to Redis and monitored using Laravel Horizon.

---

# Possible Future Improvements

Potential improvements for a production deployment include:

* Laravel Horizon for queue monitoring.
* Redis-based queues.
* Scheduled cleanup of old uploaded CSV files.
* Shopify webhook synchronization.
* Import cancellation from the dashboard.
* Import resume functionality.
* Real-time dashboard progress using Laravel Reverb or WebSockets.
* CSV export of failed records.
* Email or Slack notifications for completed imports.
* Rate-limit aware Shopify throttling based on GraphQL cost.
* Role-based access control.
* Audit logging.
* Automated CI/CD pipeline.

---

# Project Structure

The application follows Laravel conventions while keeping business logic separated from controllers and jobs.

```text
Controller
    │
    ▼
Form Request
    │
    ▼
Job
    │
    ▼
Service
    │
    ├── DTO
    ├── Validator
    └── External API Client
            │
            ▼
          Shopify
```

This design makes the application easier to:

* Test.
* Maintain.
* Extend.
* Debug.
* Scale.

---

# Technical Stack

* PHP 8.3+
* Laravel 12
* MySQL
* Blade
* Laravel Queues
* Laravel Bus Batches
* Shopify Admin GraphQL API
* PHPUnit / Laravel Testing
* Mockery
* Laravel HTTP Client
* Vite
* NPM

---

# Submission

This project was developed as part of a Laravel Technical Assessment for a CSV-to-Shopify product import system.

The implementation focuses on:

* Clean architecture.
* Asynchronous processing.
* Shopify GraphQL integration.
* Reliable error handling.
* Retryable API failures.
* Duplicate prevention.
* Product synchronization.
* Automated testing.
* Maintainable Laravel code.

---

# Author

**Ebrahim Adel Mahmoud**

Backend PHP / Laravel Developer

GitHub:
https://github.com/Ebrahim-Adel-Mahmoud

LinkedIn:
https://www.linkedin.com/in/ebrahim-adel-mahmoud/
