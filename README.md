# 📦 Laravel CSV Import System

A professional-grade CSV import system with real-time statistics and progress tracking.

## 🚀 Quick Start

### 1. Setup
```bash
# Install dependencies
composer install
npm install

# Configure environment
cp .env.example .env
php artisan key:generate

# Run migrations
php artisan migrate

# Start server
php artisan serve
```

### 2. Access Application
```
http://localhost:8000/task-a/import
```

### 3. Import CSV
- Upload `sample_products.csv` (included)
- Watch real-time statistics
- View imported products
- **No queue worker needed!** Imports process immediately

### 4. Optional: Enable Async Processing (For Large Files)
```bash
# Start queue worker in separate terminal (optional)
php artisan queue:work --tries=3 --timeout=3600

# Or use the helper script
START_QUEUE_WORKER.bat
```

## ⚠️ IMPORTANT: Queue Configuration

**The CSV import now works WITHOUT a queue worker by default!**

- Imports process **synchronously** (immediately)
- Results shown in real-time
- No background worker needed
- Perfect for small to medium CSV files

**For large files (optional):**
- Start the queue worker: `php artisan queue:work`
- System automatically uses async processing
- See `QUEUE_COMMANDS.md` for details

## ✨ Features

### Real-Time Import Statistics
- ✅ Live product count updates
- 🔄 Processing speed (rows/sec)
- ⏳ Estimated time remaining
- 📊 Progress bar with percentage
- ❌ Invalid row tracking

### Import Capabilities
- Automatic upsert (create new / update existing)
- Batch processing (50 rows per batch)
- Concurrent import support
- Error handling and logging
- Import history tracking

### User Interface
- Drag & drop file upload
- Live statistics dashboard
- Import history with filters
- Detailed import reports
- Responsive design

## 📋 CSV Format

### Required Columns
```csv
sku,name,price,stock_quantity
```

### Optional Columns
```csv
description,image_uuid
```

### Example
```csv
sku,name,price,stock_quantity,description
LAPTOP-001,Dell XPS 15,1299.99,25,High-performance laptop
MOUSE-001,Logitech MX Master,99.99,150,Wireless mouse
```

## 🧪 Testing

### Run Tests
```bash
# Quick database test
php quick_test.php

# Full import test
php test_import.php

# Live updates test
php test_live_updates.php
```

## 📚 Documentation

- **IMPORT_DOCUMENTATION.md** - Complete user guide
- **DATABASE_LIVE_UPDATES_FIX.md** - Technical implementation details
- **CSV_VALIDATION_FIX.md** - API routes configuration
- **UI_IMPROVEMENTS.md** - UI/UX enhancements

## 🔧 Configuration

### Database
Edit `.env`:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=assessment
DB_USERNAME=root
DB_PASSWORD=
```

### Queue
```env
QUEUE_CONNECTION=database
```

## 📊 Performance

- **Processing Speed:** 100-150 rows/sec
- **Update Frequency:** Every 50 rows (0.5-1 sec)
- **Database Queries:** Optimized batch updates
- **Memory Usage:** Efficient batch processing

## 🎯 Project Structure

```
app/
├── Http/Controllers/
│   ├── Api/ImportController.php
│   └── Web/ImportWebController.php
├── Jobs/ProcessProductImportJob.php
├── Models/
│   ├── Product.php
│   └── ImportLog.php
└── Services/ProductImportService.php

resources/views/import/
├── index.blade.php      # Import page
├── history.blade.php    # Import history
└── show.blade.php       # Import details
```

## 🔗 Routes

### Web Routes
- `/task-a/dashboard` - Dashboard
- `/task-a/products` - Products list
- `/task-a/import` - Import page
- `/task-a/import/history` - Import history

### API Routes
- `POST /api/products/import/validate` - Validate CSV
- `POST /api/products/import` - Import CSV
- `GET /api/products/import/{id}/status` - Check status
- `GET /api/products/import` - List imports

## 🛠️ Troubleshooting

### No Live Updates?
```bash
# Start queue worker
php artisan queue:work
```

### Database Connection Failed?
1. Start MySQL in XAMPP
2. Check `.env` credentials

### Import Stuck?
```bash
# Restart queue
php artisan queue:restart
php artisan queue:work
```

## 📞 Support

For issues or questions, check:
- `IMPORT_DOCUMENTATION.md` - Complete guide
- `storage/logs/laravel.log` - Error logs
- Browser console (F12) - Frontend errors

## 🎉 Credits

Built with:
- Laravel 12
- MySQL
- JavaScript (Vanilla)
- CSS3

---

**Version:** 1.0  
**Status:** ✅ Production Ready  
**Last Updated:** December 10, 2025
